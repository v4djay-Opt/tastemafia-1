<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Bill;
use App\Models\CashMovement;
use App\Models\Expense;
use App\Models\OfflineSale;
use App\Models\Refund;
use App\Models\Shift;
use App\Models\ShiftClosure;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    public function open(int $userId, int $floatPaise): Shift
    {
        abort_if(Shift::where('status', 'open')->exists(), 422, 'A shift is already open');
        $shift = Shift::create(['user_id' => $userId, 'opening_float_paise' => $floatPaise, 'status' => 'open']);
        if ($floatPaise > 0) {
            CashMovement::create(['shift_id' => $shift->id, 'type' => 'float', 'amount_paise' => $floatPaise, 'created_by' => $userId]);
        }
        AuditEvent::record('shift.opened', $shift);

        return $shift;
    }

    /** expected = float + net cash sales + cash-ins - cash refunds - cash expenses - cash-outs */
    public function expectedCash(Shift $shift): int
    {
        return (int) CashMovement::where('shift_id', $shift->id)->sum('amount_paise');
    }

    public function close(Shift $shift, int $counted, ?string $reason, int $userId): ShiftClosure
    {
        return DB::transaction(function () use ($shift, $counted, $reason, $userId) {
            $shift = Shift::lockForUpdate()->find($shift->id);
            abort_if($shift->status !== 'open', 422, 'Shift already closed');
            $expected = $this->expectedCash($shift);
            $discrepancy = $counted - $expected;
            abort_if($discrepancy !== 0 && ! $reason, 422, 'Discrepancy reason required');
            $summary = [
                'cash_sales' => (int) CashMovement::where('shift_id', $shift->id)->where('type', 'sale')->sum('amount_paise'),
                'cash_expenses' => (int) Expense::where('mode', 'cash')->whereBetween('spent_on', [$shift->opened_at->toDateString(), now()->toDateString()])->sum('amount_paise'),
                'unpaid_orders' => Bill::where('status', 'open')->where('due_paise', '>', 0)->count(),
                'pending_refunds' => Refund::whereIn('status', ['requested', 'processing'])->count(),
                'offline_conflicts' => OfflineSale::where('status', 'conflict')->count(),
            ];
            abort_if($summary['offline_conflicts'] > 0, 422, 'Resolve offline sync conflicts first');
            $closure = ShiftClosure::create([
                'shift_id' => $shift->id, 'expected_cash_paise' => $expected, 'counted_cash_paise' => $counted,
                'discrepancy_paise' => $discrepancy, 'reason' => $reason, 'summary' => $summary, 'closed_by' => $userId,
            ]);
            $shift->update(['status' => 'closed', 'closed_at' => now()]);
            AuditEvent::record('shift.closed', $shift, null, $summary, $reason);

            return $closure;
        });
    }

    public function recordExpense(array $data, int $userId): Expense
    {
        return DB::transaction(function () use ($data, $userId) {
            $expense = Expense::create($data + ['created_by' => $userId]);
            if (($data['mode'] ?? 'cash') === 'cash') {
                $shift = Shift::where('status', 'open')->latest()->first();
                if ($shift) {
                    CashMovement::firstOrCreate(
                        ['type' => 'expense', 'source_type' => Expense::class, 'source_id' => $expense->id],
                        ['shift_id' => $shift->id, 'amount_paise' => -$expense->amount_paise, 'created_by' => $userId]
                    );
                }
            }
            AuditEvent::record('expense.created', $expense);

            return $expense;
        });
    }
}
