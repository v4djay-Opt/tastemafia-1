<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Bill;
use App\Models\DiningTable;
use App\Models\ServiceRequest;
use App\Models\Visit;
use App\Models\VisitDevice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VisitService
{
    public function tableForToken(string $token): ?DiningTable
    {
        return DiningTable::where('qr_token_hash', hash('sha256', $token))->first();
    }

    public function openVisit(DiningTable $table, ?int $userId = null): Visit
    {
        return DB::transaction(function () use ($table, $userId) {
            $existing = $table->activeVisit()->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }
            $visit = Visit::create([
                'dining_table_id' => $table->id, 'code' => Visit::generateCode(),
                'status' => 'active', 'active_key' => $table->id, 'opened_by' => $userId,
            ]);
            Bill::create(['visit_id' => $visit->id, 'status' => 'open']);
            AuditEvent::record('visit.opened', $visit);

            return $visit;
        });
    }

    /** Join a device to a visit. Requires visit code or staff approval. Returns [device, pending?] */
    public function joinDevice(Visit $visit, ?string $code, ?string $label = null, ?int $approverId = null): array
    {
        return DB::transaction(function () use ($visit, $code, $label, $approverId) {
            $token = Str::random(40);
            $approved = ($code && hash_equals($visit->code, strtoupper(trim($code)))) || $approverId !== null;
            $device = VisitDevice::create([
                'visit_id' => $visit->id, 'device_token_hash' => hash('sha256', $token),
                'label' => $label, 'approved' => $approved, 'approved_by' => $approverId,
                'expires_at' => now()->addHours(12), 'last_seen_at' => now(),
            ]);
            if (! $approved) {
                AuditEvent::record('visit.device_pending', $visit);
            }

            return [$device, $token, ! $approved];
        });
    }

    public function deviceByToken(string $token): ?VisitDevice
    {
        $d = VisitDevice::where('device_token_hash', hash('sha256', $token))->first();
        if ($d && $d->isUsable() && $d->visit->isActive()) {
            $d->last_seen_at = now();
            $d->save();

            return $d;
        }

        return null;
    }

    public function requestService(Visit $visit, string $type, ?VisitDevice $device = null): ServiceRequest
    {
        return ServiceRequest::firstOrCreate(
            ['dedupe_key' => "{$visit->id}:{$type}:open"],
            ['visit_id' => $visit->id, 'visit_device_id' => $device?->id, 'type' => $type, 'status' => 'open']
        );
    }

    public function transfer(Visit $visit, DiningTable $target, int $userId): Visit
    {
        return DB::transaction(function () use ($visit, $target) {
            $visit->lockForUpdate();
            abort_if($visit->bill && $visit->bill->locked_at, 422, 'Payment in progress — cannot move table');
            abort_if($target->activeVisit()->exists(), 422, 'Target table is occupied');
            $visit->update(['dining_table_id' => $target->id, 'active_key' => $target->id]);
            AuditEvent::record('visit.transfer', $visit, null, ['to' => $target->name]);

            return $visit;
        });
    }

    public function merge(Visit $source, Visit $target, int $userId): void
    {
        DB::transaction(function () use ($source, $target) {
            $source->lockForUpdate();
            $target->lockForUpdate();
            abort_if($source->bill?->locked_at || $target->bill?->locked_at, 422, 'Payment in progress — cannot merge');
            $source->orders()->update(['visit_id' => $target->id]);
            $source->devices()->update(['visit_id' => $target->id, 'approved' => false]);
            $source->serviceRequests()->update(['visit_id' => $target->id]);
            $sourceBill = $source->bill;
            $targetBill = $target->bill;
            if ($sourceBill && $targetBill) {
                $sourceBill->lines()->update(['bill_id' => $targetBill->id]);
                $sourceBill->update(['status' => 'void']);
            }
            $source->update(['status' => 'closed', 'closed_at' => now(), 'active_key' => null, 'merged_into_id' => $target->id]);
            app(BillingService::class)->syncBill($targetBill?->fresh() ?? Bill::create(['visit_id' => $target->id, 'status' => 'open']));
            AuditEvent::record('visit.merged', $target, null, ['from' => $source->id]);
        });
    }

    public function close(Visit $visit, int $userId): void
    {
        DB::transaction(function () use ($visit) {
            $visit->lockForUpdate();
            abort_if($visit->orders()->where('status', 'pending')->exists(), 422, 'Pending orders must be resolved');
            $bill = $visit->bill;
            abort_if($bill && $bill->due_paise > 0 && $bill->status !== 'void', 422, 'Bill has an outstanding balance');
            abort_if($bill && ! in_array($bill->status, ['paid', 'void']) && $bill->total_paise > 0, 422, 'Bill not settled');
            $visit->devices()->update(['revoked_at' => now()]);
            $visit->serviceRequests()->where('status', '!=', 'resolved')->update(['status' => 'resolved', 'resolved_at' => now()]);
            $visit->update(['status' => 'closed', 'closed_at' => now(), 'active_key' => null]);
            if ($visit->customer_id) {
                // count a visit once per closed session
                $visit->customer?->touch();
            }
            AuditEvent::record('visit.closed', $visit);
        });
    }
}
