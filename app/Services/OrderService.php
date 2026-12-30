<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Bill;
use App\Models\Offer;
use App\Models\OfferRedemption;
use App\Models\Order;
use App\Models\OrderLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(private PricingService $pricing, private TicketService $tickets) {}

    /** Idempotent submission: same request_key returns existing order. */
    public function submit(string $requestKey, string $channel, array $priced, array $attrs = []): Order
    {
        return DB::transaction(function () use ($requestKey, $channel, $priced, $attrs) {
            if ($existing = Order::where('request_key', $requestKey)->first()) {
                return $existing;
            }
            $order = Order::create(array_merge([
                'reference' => $this->nextReference(), 'channel' => $channel,
                'request_key' => $requestKey, 'status' => 'pending',
                'subtotal_paise' => $priced['subtotal'], 'discount_paise' => $priced['discount'],
                'charges_paise' => $priced['charges'], 'tax_paise' => $priced['tax'],
                'rounding_paise' => $priced['rounding'], 'total_paise' => $priced['total'],
                'offer_id' => $priced['offer']?->id,
            ], $attrs));
            foreach ($priced['lines'] as $l) {
                OrderLine::create([
                    'order_id' => $order->id, 'product_id' => $l['product']->id,
                    'product_variant_id' => $l['variant']?->id, 'name' => $l['product']->name,
                    'variant_name' => $l['variant']?->name, 'unit_price_paise' => $l['unit_price_paise'],
                    'qty' => $l['qty'], 'line_total_paise' => $l['line_total_paise'],
                    'options' => $l['options'], 'instructions' => $l['instructions'],
                    'discount_paise' => $priced['discount'] ? (int) round($priced['discount'] * $l['line_total_paise'] / max(1, $priced['subtotal'])) : 0,
                ]);
            }
            if ($priced['offer']) {
                Offer::where('id', $priced['offer']->id)->increment('used_count');
                OfferRedemption::create(['offer_id' => $priced['offer']->id, 'order_id' => $order->id, 'code' => $priced['offer']->coupon_code, 'discount_paise' => $priced['discount']]);
            }

            return $order;
        });
    }

    /** Accept a pending order. Version check prevents double-accept. Atomic with KOT. */
    public function accept(Order $order, int $expectedVersion, ?int $staffId = null): Order
    {
        return DB::transaction(function () use ($order, $expectedVersion) {
            $order = Order::lockForUpdate()->find($order->id);
            abort_if($order->version !== $expectedVersion, 409, 'Order changed — refresh and retry');
            abort_if($order->status !== 'pending' && $order->status !== 'awaiting_payment', 422, 'Order already decided');
            $order->status = 'accepted';
            $order->version++;
            $order->save();

            // pay-online pickup: KOT released only after verified capture
            $holdKot = $order->channel === 'pickup' && $order->payment_mode === 'online';
            if (! $holdKot) {
                $this->tickets->issue($order, $order->lines->map(fn ($l) => [
                    'name' => $l->name, 'variant_name' => $l->variant_name, 'qty' => $l->qty,
                    'options' => $l->options, 'instructions' => $l->instructions,
                ])->all(), 'NEW');
            }
            if ($order->visit_id) {
                app(BillingService::class)->syncBill($order->visit->bill);
            } else {
                $bill = Bill::firstOrCreate(['order_id' => $order->id], ['status' => 'open']);
                app(BillingService::class)->syncBill($bill);
            }
            AuditEvent::record('order.accepted', $order);

            return $order->fresh();
        });
    }

    public function reject(Order $order, string $reason, int $expectedVersion): Order
    {
        return DB::transaction(function () use ($order, $reason, $expectedVersion) {
            $order = Order::lockForUpdate()->find($order->id);
            abort_if($order->version !== $expectedVersion, 409, 'Order changed — refresh and retry');
            abort_if($order->status !== 'pending' && $order->status !== 'awaiting_payment', 422, 'Order already decided');
            $order->update(['status' => 'rejected', 'reject_reason' => $reason, 'version' => $order->version + 1]);
            AuditEvent::record('order.rejected', $order, null, null, $reason);

            return $order;
        });
    }

    public function advance(Order $order, string $to): Order
    {
        abort_unless(in_array($to, ['preparing', 'ready', 'served', 'completed', 'cancelled']), 422);
        $order->update(['status' => $to, 'version' => $order->version + 1]);
        AuditEvent::record('order.'.$to, $order);

        return $order;
    }

    /** Release held KOT after verified online payment capture. */
    public function releaseKotAfterCapture(Order $order): void
    {
        if (! $order->tickets()->exists()) {
            $this->tickets->issue($order, $order->lines->map(fn ($l) => [
                'name' => $l->name, 'variant_name' => $l->variant_name, 'qty' => $l->qty,
                'options' => $l->options, 'instructions' => $l->instructions,
            ])->all(), 'NEW');
        }
    }

    public function nextReference(): string
    {
        return 'TM-'.now()->format('d').'-'.strtoupper(Str::random(5));
    }
}
