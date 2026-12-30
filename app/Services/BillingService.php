<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Bill;
use App\Models\CashMovement;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Payment;
use App\Models\Shift;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingService
{
    /** Rebuild open bill lines from all accepted order lines of the visit (or single order). */
    public function syncBill(Bill $bill): Bill
    {
        return DB::transaction(function () use ($bill) {
            $bill = Bill::lockForUpdate()->find($bill->id);
            if (in_array($bill->status, ['paid', 'void'])) {
                return $bill;
            }
            abort_if($bill->locked_at, 423, 'Bill is locked during payment');

            $orders = $bill->visit_id
                ? Order::where('visit_id', $bill->visit_id)->whereIn('status', ['accepted', 'preparing', 'ready', 'served'])->pluck('id')
                : collect([$bill->order_id]);

            $lines = OrderLine::whereIn('order_id', $orders)->where('status', 'active')->get();
            $bill->lines()->whereNotIn('order_line_id', $lines->pluck('id'))->whereNotNull('order_line_id')->delete();
            $existing = $bill->lines()->whereNotNull('order_line_id')->get()->keyBy('order_line_id');
            $subtotal = 0;
            $discount = 0;
            $charges = 0;
            $tax = 0;
            foreach ($lines as $ol) {
                $row = $existing->get($ol->id);
                $data = ['order_line_id' => $ol->id, 'label' => $ol->name.($ol->variant_name ? " ({$ol->variant_name})" : ''),
                    'qty' => $ol->qty, 'unit_paise' => $ol->unit_price_paise, 'total_paise' => $ol->line_total_paise];
                $row ? $row->update($data) : $bill->lines()->create($data);
                $subtotal += $ol->line_total_paise;
                $discount += $ol->discount_paise;
                $tax += $ol->tax_paise;
            }
            foreach (Order::whereIn('id', $orders)->get() as $o) {
                $charges += $o->charges_paise;
            }
            $total = $subtotal - $discount + $charges + $tax;
            $rounding = (int) round($total / 100) * 100 - $total;
            $total += $rounding;
            $bill->fill(['subtotal_paise' => $subtotal, 'discount_paise' => $discount, 'charges_paise' => $charges, 'tax_paise' => $tax, 'rounding_paise' => $rounding, 'total_paise' => $total]);
            $bill->due_paise = max(0, $total - $bill->paid_paise);
            $bill->lines_version++;
            $bill->save();

            return $bill;
        });
    }

    public function lockForPayment(Bill $bill): void
    {
        abort_if($bill->locked_at, 423, 'Bill already locked');
        $bill->locked_at = now();
        $bill->save();
    }

    public function unlock(Bill $bill): void
    {
        $bill->locked_at = null;
        $bill->save();
    }

    /** Record a payment against a bill. $validated amount in paise. */
    public function settle(Bill $bill, string $method, int $amount, array $meta = []): Payment
    {
        return DB::transaction(function () use ($bill, $method, $amount, $meta) {
            $bill = Bill::lockForUpdate()->find($bill->id);
            abort_if($bill->status === 'paid', 422, 'Bill already paid');
            abort_if($bill->status === 'void', 422, 'Bill void');
            abort_if($amount <= 0, 422, 'Invalid amount');
            $paid = $bill->confirmedPayments()->sum('amount_paise');
            abort_if($paid + $amount > $bill->total_paise + 1, 422, 'Overpayment — flag for owner review');

            $payment = $bill->payments()->create([
                'method' => $method, 'amount_paise' => $amount,
                'tendered_paise' => $meta['tendered'] ?? null,
                'change_paise' => isset($meta['tendered']) ? max(0, $meta['tendered'] - $amount) : null,
                'reference' => $meta['reference'] ?? null,
                'status' => $meta['pending'] ?? false ? 'pending' : 'confirmed',
                'recorded_by' => $meta['staff_id'] ?? auth()->id(),
                'razorpay_order_id' => $meta['razorpay_order_id'] ?? null,
                'razorpay_payment_id' => $meta['razorpay_payment_id'] ?? null,
            ]);
            if (($meta['pending'] ?? false) === false) {
                $this->applyPayment($bill, $payment);
            }
            AuditEvent::record('payment.recorded', $payment, null, ['method' => $method, 'amount' => $amount]);

            return $payment;
        });
    }

    public function applyPayment(Bill $bill, Payment $payment): void
    {
        $payment->status = 'confirmed';
        $payment->save();
        $paid = $bill->confirmedPayments()->sum('amount_paise');
        $bill->paid_paise = $paid;
        $bill->due_paise = max(0, $bill->total_paise - $paid);
        if ($bill->due_paise <= 0 && $bill->total_paise > 0) {
            $bill->status = 'paid';
            $bill->paid_at = now();
            $bill->invoice_no ??= $this->nextInvoiceNo();
            $bill->receipt_token ??= Str::random(40);
            // cash movement for drawer
            if ($payment->method === 'cash') {
                CashMovement::firstOrCreate(
                    ['type' => 'sale', 'source_type' => Payment::class, 'source_id' => $payment->id],
                    ['shift_id' => Shift::where('status', 'open')->latest()->value('id'),
                        'amount_paise' => $payment->amount_paise, 'created_by' => $payment->recorded_by]
                );
            }
        }
        $bill->save();
    }

    public function nextInvoiceNo(): string
    {
        $prefix = 'INV-'.now()->format('ym').'-';
        $last = Bill::where('invoice_no', 'like', $prefix.'%')->max('invoice_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
