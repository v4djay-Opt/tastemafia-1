<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;

/** All amounts are integer paise. Single authoritative pricing source for web, QR and POS. */
class PricingService
{
    public function taxConfig(): array
    {
        return [
            'enabled' => (bool) Setting::get('tax.enabled', false),
            'rate_bps' => (int) Setting::get('tax.rate_bps', 0),      // e.g. 500 = 5.00%
            'inclusive' => (bool) Setting::get('tax.inclusive', false), // price already includes tax
            'label' => (string) Setting::get('tax.label', 'GST'),
        ];
    }

    public function packagingPaise(string $channel): int
    {
        return $channel === 'pickup' ? (int) Setting::get('charges.packaging_paise', 0) : 0;
    }

    /** Price one line: variant + selected modifiers. Returns [unit_paise, options_snapshot]. */
    public function priceSelection(Product $product, ?ProductVariant $variant, array $modifierIds = []): array
    {
        $unit = $variant?->price_paise ?? 0;
        $options = [];
        if ($modifierIds) {
            $allowed = $product->modifierGroups()->with('modifiers')->get()
                ->flatMap->modifiers->where('is_active', true)->keyBy('id');
            foreach ($modifierIds as $mid) {
                if (isset($allowed[$mid])) {
                    $m = $allowed[$mid];
                    $unit += $m->price_paise;
                    $options[] = ['id' => $m->id, 'name' => $m->name, 'price_paise' => $m->price_paise];
                }
            }
        }

        return [$unit, $options];
    }

    /**
     * Evaluate a priced basket.
     * $lines: array of ['product'=>Product,'variant'=>?ProductVariant,'qty'=>int,'modifier_ids'=>[],'instructions'=>?string]
     * Returns ['lines'=>[..],'subtotal','discount','charges','tax','rounding','total','offer'=>?Offer,'offer_error'=>?string]
     */
    public function priceBasket(array $lines, ?string $offerCode, string $channel): array
    {
        $out = [];
        $subtotal = 0;
        foreach ($lines as $l) {
            [$unit, $opts] = $this->priceSelection($l['product'], $l['variant'] ?? null, $l['modifier_ids'] ?? []);
            $lineTotal = $unit * $l['qty'];
            $subtotal += $lineTotal;
            $out[] = [
                'product' => $l['product'], 'variant' => $l['variant'] ?? null,
                'qty' => $l['qty'], 'unit_price_paise' => $unit, 'line_total_paise' => $lineTotal,
                'options' => $opts, 'instructions' => $l['instructions'] ?? null,
            ];
        }

        [$discount, $offer, $offerErr] = $this->discountFor($subtotal, $offerCode, $channel);
        $charges = $this->packagingPaise($channel);
        $taxCfg = $this->taxConfig();
        $taxable = $subtotal - $discount + $charges;
        if ($taxCfg['enabled'] && $taxCfg['rate_bps'] > 0) {
            if ($taxCfg['inclusive']) {
                $tax = (int) round($taxable - ($taxable * 10000 / (10000 + $taxCfg['rate_bps'])));
                $preTax = $taxable; // inclusive: total unchanged
                $total = $taxable;
            } else {
                $tax = (int) round($taxable * $taxCfg['rate_bps'] / 10000);
                $total = $taxable + $tax;
            }
        } else {
            $tax = 0;
            $total = $taxable;
        }

        $rounding = (int) round($total / 100) * 100 - $total; // round to nearest rupee
        $total += $rounding;

        return ['lines' => $out, 'subtotal' => $subtotal, 'discount' => $discount,
            'charges' => $charges, 'tax' => $tax, 'rounding' => $rounding, 'total' => $total,
            'offer' => $offer, 'offer_error' => $offerErr, 'tax_label' => $taxCfg['label']];
    }

    /** @return array{0:int,1:?Offer,2:?string} */
    public function discountFor(int $subtotal, ?string $code, string $channel): array
    {
        $offer = null;
        if ($code) {
            $offer = Offer::where('coupon_code', $code)->first();
            if (! $offer) {
                return [0, null, 'Unknown coupon code'];
            }
            if (! $offer->isLive($channel)) {
                return [0, null, 'This offer is not currently valid'];
            }
            if ($subtotal < $offer->min_basket_paise) {
                return [0, null, 'Minimum order of ₹'.number_format($offer->min_basket_paise / 100, 0).' required'];
            }
        } else {
            $offer = Offer::where('is_active', true)->whereNull('coupon_code')
                ->whereIn('channel', ['all', $channel])
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                ->where(fn ($q) => $q->whereNull('usage_cap')->orWhereColumn('used_count', '<', 'usage_cap'))
                ->where('min_basket_paise', '<=', $subtotal)->orderByDesc('value')->first();
        }
        if (! $offer) {
            return [0, null, null];
        }
        $discount = match ($offer->type) {
            'fixed' => (int) $offer->value,
            'combo' => (int) $offer->value,
            default => (int) round($subtotal * $offer->value / 100),
        };
        if ($offer->max_discount_paise) {
            $discount = min($discount, (int) $offer->max_discount_paise);
        }

        return [min($discount, $subtotal), $offer, null];
    }

    public function priceCart(Cart $cart): array
    {
        $cart->loadMissing('items.product.category', 'items.product.modifierGroups.modifiers', 'items.variant');
        $lines = $cart->items->map(fn (CartItem $i) => [
            'product' => $i->product, 'variant' => $i->variant, 'qty' => $i->qty,
            'modifier_ids' => collect($i->options)->pluck('id')->all(), 'instructions' => $i->instructions,
        ])->all();

        return $this->priceBasket($lines, $cart->offer_code, $cart->channel);
    }
}
