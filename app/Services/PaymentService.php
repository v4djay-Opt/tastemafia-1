<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Bill;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Api;

/** Razorpay: server-created orders, signature + webhook verification. Never trust client flags. */
class PaymentService
{
    public function gatewayConfigured(): bool
    {
        return (bool) (Setting::get('razorpay.key_id') ?: config('services.razorpay.key_id'));
    }

    private function api(): Api
    {
        return new Api(
            Setting::get('razorpay.key_id') ?: config('services.razorpay.key_id'),
            Setting::get('razorpay.key_secret') ?: config('services.razorpay.key_secret')
        );
    }

    /** Create gateway order for the outstanding bill amount. */
    public function startOnlinePayment(Bill $bill): array
    {
        abort_if($bill->due_paise <= 0, 422, 'Nothing due');
        $rzpOrder = $this->api()->order->create([
            'amount' => $bill->due_paise, 'currency' => 'INR',
            'receipt' => 'bill-'.$bill->id, 'payment_capture' => 1,
            'notes' => ['bill_id' => $bill->id],
        ]);
        $payment = $bill->payments()->create([
            'method' => 'online', 'amount_paise' => $bill->due_paise, 'status' => 'pending',
            'razorpay_order_id' => $rzpOrder->id, 'recorded_by' => auth()->id(),
        ]);

        return ['razorpay_order_id' => $rzpOrder->id, 'payment_id' => $payment->id,
            'key_id' => Setting::get('razorpay.key_id') ?: config('services.razorpay.key_id'),
            'amount' => $bill->due_paise, 'currency' => 'INR'];
    }

    /** Verify checkout callback signature (razorpay_order_id|razorpay_payment_id). */
    public function verifyCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId,
            Setting::get('razorpay.key_secret') ?: config('services.razorpay.key_secret'));

        return hash_equals($expected, $signature);
    }

    /** Idempotent webhook handler. Raw body verified with webhook secret. */
    public function handleWebhook(string $rawBody, ?string $signature): array
    {
        $secret = Setting::get('razorpay.webhook_secret') ?: config('services.razorpay.webhook_secret');
        if ($secret) {
            $expected = hash_hmac('sha256', $rawBody, $secret);
            abort_unless($signature && hash_equals($expected, $signature), 403, 'Bad webhook signature');
        }
        $payload = json_decode($rawBody, true);
        $eventId = $payload['id'] ?? null;
        abort_unless($eventId, 422);
        $event = PaymentEvent::firstOrCreate(['provider' => 'razorpay', 'event_id' => $eventId], ['payload' => $payload]);
        if ($event->processed_at) {
            return ['status' => 'duplicate-ignored'];
        }

        $entity = $payload['payload']['payment']['entity'] ?? null;
        if ($entity && in_array($payload['event'] ?? '', ['payment.captured', 'payment.failed'])) {
            $payment = Payment::where('razorpay_order_id', $entity['order_id'] ?? '')->first();
            if ($payment) {
                DB::transaction(function () use ($payment, $entity, $payload) {
                    $payment->lockForUpdate();
                    if (($payload['event'] === 'payment.captured') && $entity['status'] === 'captured'
                        && (int) $entity['amount'] === (int) $payment->amount_paise
                        && ($entity['currency'] ?? 'INR') === 'INR') {
                        $payment->razorpay_payment_id = $entity['id'];
                        app(BillingService::class)->applyPayment($payment->bill, $payment);
                        $order = $payment->bill->order;
                        if ($order && $order->channel === 'pickup' && $order->status === 'awaiting_payment') {
                            $order->update(['status' => 'accepted', 'version' => $order->version + 1]);
                            app(OrderService::class)->releaseKotAfterCapture($order);
                        }
                    } elseif ($payload['event'] === 'payment.failed') {
                        $payment->update(['status' => 'failed']);
                    }
                    AuditEvent::record('payment.webhook', $payment, null, ['event' => $payload['event']]);
                });
            }
        }
        $event->update(['processed_at' => now(), 'payment_id' => $payment->id ?? null]);

        return ['status' => 'processed'];
    }

    /** Reconcile a pending online payment against the provider (delayed events). */
    public function reconcile(Payment $payment): string
    {
        if (! $payment->razorpay_order_id) {
            return 'no-gateway-ref';
        }
        $payments = $this->api()->order->fetch($payment->razorpay_order_id)->payments();
        foreach ($payments['items'] ?? [] as $p) {
            if ($p['status'] === 'captured' && (int) $p['amount'] === (int) $payment->amount_paise) {
                DB::transaction(function () use ($payment, $p) {
                    $payment = Payment::lockForUpdate()->find($payment->id);
                    if ($payment->status !== 'confirmed') {
                        $payment->razorpay_payment_id = $p['id'];
                        app(BillingService::class)->applyPayment($payment->bill, $payment);
                    }
                });

                return 'captured';
            }
        }

        return 'still-pending';
    }
}
