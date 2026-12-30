<?php

namespace App\Services;

use App\Models\OfflineSale;
use App\Models\Order;
use App\Models\OrderLine;
use Illuminate\Support\Facades\DB;

/** Exactly-once replay of counter cash sales made while offline. */
class OfflineSyncService
{
    public function replay(string $deviceId, int $localSeq, array $payload): array
    {
        return DB::transaction(function () use ($deviceId, $localSeq, $payload) {
            if ($existing = OfflineSale::where('device_id', $deviceId)->where('local_seq', $localSeq)->first()) {
                return ['status' => $existing->status, 'order_id' => $existing->order_id, 'duplicate' => true];
            }
            $sale = OfflineSale::create(['device_id' => $deviceId, 'local_seq' => $localSeq, 'payload' => $payload,
                'total_paise' => $payload['total_paise'] ?? 0, 'status' => 'pending']);
            try {
                $order = Order::create([
                    'reference' => app(OrderService::class)->nextReference(), 'channel' => 'counter',
                    'status' => 'accepted', 'request_key' => "offline:{$deviceId}:{$localSeq}",
                    'subtotal_paise' => $payload['subtotal_paise'] ?? $sale->total_paise,
                    'total_paise' => $sale->total_paise, 'payment_mode' => 'cash',
                    'notes' => 'Offline sale '.$deviceId.'#'.$localSeq,
                ]);
                foreach ($payload['lines'] ?? [] as $l) {
                    OrderLine::create(['order_id' => $order->id, 'product_id' => $l['product_id'] ?? null,
                        'product_variant_id' => $l['variant_id'] ?? null, 'name' => $l['name'], 'variant_name' => $l['variant_name'] ?? null,
                        'unit_price_paise' => $l['unit_price_paise'], 'qty' => $l['qty'], 'line_total_paise' => $l['line_total_paise']]);
                }
                $sale->update(['status' => 'synced', 'order_id' => $order->id]);

                return ['status' => 'synced', 'order_id' => $order->id, 'reference' => $order->reference];
            } catch (\Throwable $e) {
                $sale->update(['status' => 'conflict', 'conflict_note' => $e->getMessage()]);

                return ['status' => 'conflict', 'error' => $e->getMessage()];
            }
        });
    }
}
