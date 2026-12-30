<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketLine;
use App\Models\Order;
use App\Models\Printer;
use App\Models\PrintJob;
use Illuminate\Support\Facades\DB;

class TicketService
{
    private static int $seq = 0;

    public function nextKotNo(): string
    {
        return 'KOT-'.now()->format('ymd').'-'.str_pad((string) ((KitchenTicket::whereDate('created_at', today())->max('id') ?? 0) + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Create ticket + print job atomically with the order state change.
     * $type: NEW|ADDITION|CANCEL|MOVE|REPRINT
     */
    public function issue(Order $order, array $lines, string $type = 'NEW'): KitchenTicket
    {
        return DB::transaction(function () use ($order, $lines, $type) {
            $ticket = KitchenTicket::create([
                'kot_no' => $this->nextKotNo(), 'order_id' => $order->id,
                'visit_id' => $order->visit_id, 'type' => $type, 'status' => 'queued',
            ]);
            foreach ($lines as $l) {
                KitchenTicketLine::create([
                    'kitchen_ticket_id' => $ticket->id, 'product_name' => $l['name'],
                    'variant_name' => $l['variant_name'] ?? null, 'qty' => $l['qty'],
                    'options' => $l['options'] ?? null, 'instructions' => $l['instructions'] ?? null,
                ]);
            }
            $this->enqueue($ticket, 'kot');

            return $ticket;
        });
    }

    public function enqueue(KitchenTicket $ticket, string $kind, ?int $reprintOf = null, ?string $reason = null): PrintJob
    {
        $printer = Printer::where('kind', $kind === 'receipt' ? 'receipt' : 'kitchen')->where('is_active', true)->first();

        return PrintJob::create([
            'printer_id' => $printer?->id, 'kitchen_ticket_id' => $ticket->id, 'kind' => $kind,
            'payload' => $this->render($ticket, $kind), 'status' => 'queued',
            'reprint_of_id' => $reprintOf, 'reason' => $reason,
        ]);
    }

    public function enqueueReceipt(Bill $bill, ?int $reprintOf = null, ?string $reason = null): PrintJob
    {
        $printer = Printer::where('kind', 'receipt')->where('is_active', true)->first();

        return PrintJob::create([
            'printer_id' => $printer?->id, 'kind' => 'receipt',
            'payload' => ['bill_id' => $bill->id, 'invoice_no' => $bill->invoice_no,
                'lines' => $bill->lines->map(fn ($l) => ['label' => $l->label, 'qty' => $l->qty, 'total' => $l->total_paise])->all(),
                'total_paise' => $bill->total_paise, 'paid_paise' => $bill->paid_paise,
                'payments' => $bill->confirmedPayments->map(fn ($p) => ['method' => $p->method, 'amount' => $p->amount_paise])->all()],
            'status' => 'queued', 'reprint_of_id' => $reprintOf, 'reason' => $reason,
        ]);
    }

    /** Atomic claim for the paired connector. */
    public function claim(?string $printerKind, string $token): ?PrintJob
    {
        return DB::transaction(function () use ($printerKind, $token) {
            $job = PrintJob::where('status', 'queued')
                ->when($printerKind, fn ($q) => $q->whereHas('printer', fn ($p) => $p->where('kind', $printerKind))->orWhere('kind', $printerKind))
                ->orderBy('id')->lockForUpdate()->first();
            if (! $job) {
                return null;
            }
            $job->update(['status' => 'claimed', 'claim_token' => hash('sha256', $token), 'claimed_at' => now(), 'attempts' => $job->attempts + 1]);

            return $job;
        });
    }

    public function ack(PrintJob $job, string $token, bool $ok, ?string $error = null): void
    {
        abort_unless(hash_equals((string) $job->claim_token, hash('sha256', $token)), 403);
        $job->update(['status' => $ok ? 'acknowledged' : 'failed', 'acked_at' => now(), 'last_error' => $error]);
        if (! $ok && $job->attempts < 3) {
            $job->update(['status' => 'queued']);
        }
        if ($job->kitchen_ticket_id) {
            $job->ticket?->update(['status' => $ok ? 'printed' : 'failed']);
        }
    }

    public function markUncertain(PrintJob $job, string $token): void
    {
        abort_unless(hash_equals((string) $job->claim_token, hash('sha256', $token)), 403);
        $job->update(['status' => 'uncertain']); // requires operator verification before reprint
    }

    public function reprint(PrintJob $job, string $reason, bool $confirmedUncertain = false): PrintJob
    {
        abort_if($job->status === 'uncertain' && ! $confirmedUncertain, 422, 'Confirm the ticket did not print before reprinting');

        return PrintJob::create([
            'printer_id' => $job->printer_id, 'kitchen_ticket_id' => $job->kitchen_ticket_id,
            'kind' => $job->kind, 'payload' => $job->payload, 'status' => 'queued',
            'reprint_of_id' => $job->id, 'reason' => $reason,
        ]);
    }

    private function render(KitchenTicket $t, string $kind): array
    {
        $order = $t->order;

        return [
            'kot_no' => $t->kot_no, 'type' => $t->type,
            'table' => $order->visit?->table?->name, 'pickup' => $order->pickup_name,
            'reference' => $order->reference, 'time' => $t->created_at->format('H:i'),
            'lines' => $t->lines->map(fn ($l) => [
                'name' => $l->product_name, 'variant' => $l->variant_name, 'qty' => $l->qty,
                'options' => collect($l->options)->pluck('name')->all(), 'instructions' => $l->instructions,
            ])->all(),
        ];
    }
}
