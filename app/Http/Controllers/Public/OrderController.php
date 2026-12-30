<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\BusinessHours;
use App\Services\OrderService;
use App\Services\PricingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function __construct(private PricingService $pricing, private BusinessHours $hours) {}

    private function pickupCart(Request $r): Cart
    {
        $token = $r->cookie('tm_pickup') ?: Str::random(40);
        $cart = Cart::firstOrCreate(['device_token' => hash('sha256', $token), 'channel' => 'pickup', 'visit_id' => null]);
        if (! $r->cookie('tm_pickup')) {
            cookie()->queue(cookie('tm_pickup', $token, 60 * 24, '/', null, false, true));
        }

        return $cart;
    }

    public function add(Request $r)
    {
        $r->validate(['product_id' => 'required|exists:products,id', 'variant_id' => 'nullable|exists:product_variants,id', 'qty' => 'integer|min:1|max:20']);
        $product = Product::with('modifierGroups.modifiers')->findOrFail($r->product_id);
        abort_unless($product->isAvailable(), 422, 'Item is sold out');
        $variant = $r->variant_id ? ProductVariant::findOrFail($r->variant_id) : $product->defaultVariant();
        abort_if($variant?->is_sold_out, 422, 'Variant sold out');
        $cart = $this->pickupCart($r);
        $cart->items()->create(['product_id' => $product->id, 'product_variant_id' => $variant?->id,
            'qty' => $r->qty ?? 1, 'options' => collect($r->modifier_ids ?? [])->map(fn ($id) => ['id' => $id])->all(), 'instructions' => $r->instructions]);

        return $this->show($r);
    }

    public function update(Request $r, CartItem $item)
    {
        $r->validate(['qty' => 'required|integer|min:0|max:20']);
        $cart = $this->pickupCart($r);
        abort_unless($item->cart_id === $cart->id, 403);
        $r->qty == 0 ? $item->delete() : $item->update(['qty' => $r->qty]);

        return $this->show($r);
    }

    public function applyOffer(Request $r)
    {
        $cart = $this->pickupCart($r);
        $cart->update(['offer_code' => $r->input('code')]);

        return $this->show($r);
    }

    public function show(Request $r)
    {
        $cart = $this->pickupCart($r);
        $priced = $this->pricing->priceCart($cart);

        return response()->json(['cart' => [
            'items' => collect($priced['lines'])->map(fn ($l, $i) => [
                'id' => $cart->items[$i]->id ?? null, 'name' => $l['product']->name,
                'variant' => $l['variant']?->name, 'qty' => $l['qty'],
                'unit_paise' => $l['unit_price_paise'], 'total_paise' => $l['line_total_paise'],
                'available' => $l['product']->isAvailable() && ! ($l['variant']?->is_sold_out),
            ])->all(),
            'subtotal' => $priced['subtotal'], 'discount' => $priced['discount'], 'charges' => $priced['charges'],
            'tax' => $priced['tax'], 'rounding' => $priced['rounding'], 'total' => $priced['total'],
            'offer_error' => $priced['offer_error'],
        ]]);
    }

    public function submit(Request $r)
    {
        $r->validate([
            'name' => 'required|string|max:80', 'phone' => 'required|string|max:15',
            'request_key' => 'required|string|max:80', 'payment_mode' => 'required|in:counter,online',
        ]);
        abort_if($this->hours->state()['state'] === 'closed', 422, 'We are currently closed');
        $cart = $this->pickupCart($r);
        abort_if($cart->items()->count() === 0, 422, 'Cart is empty');
        $priced = $this->pricing->priceCart($cart);
        foreach ($priced['lines'] as $l) {
            abort_unless($l['product']->isAvailable() && ! ($l['variant']?->is_sold_out), 422, $l['product']->name.' is no longer available');
        }
        $order = app(OrderService::class)->submit($r->request_key, 'pickup', $priced, [
            'pickup_name' => $r->name, 'pickup_phone' => $r->phone,
            'pickup_at' => now()->addMinutes((int) Setting::get('ops.pickup_eta_min', 25)),
            'payment_mode' => $r->payment_mode,
            'status' => $r->payment_mode === 'online' ? 'awaiting_payment' : 'pending',
        ]);
        $cart->items()->delete();

        return response()->json(['order' => ['id' => $order->id, 'reference' => $order->reference,
            'status' => $order->status, 'total' => $order->total_paise,
            'track' => url('/track/'.hash('sha256', $order->request_key))]]);
    }

    public function track(string $token)
    {
        $order = Order::whereRaw('SHA2(request_key,256) = ?', [$token])->firstOrFail();

        return view('public.track', ['order' => $order->load('lines')]);
    }

    public function receipt(string $token)
    {
        $bill = Bill::where('receipt_token', $token)->firstOrFail();
        abort_if($bill->created_at->lt(now()->subDays(7)) && $bill->status !== 'paid', 403);

        return view('public.receipt', ['bill' => $bill->load('lines', 'confirmedPayments')]);
    }

    public function receiptPdf(string $token)
    {
        $bill = Bill::where('receipt_token', $token)->firstOrFail();
        $pdf = Pdf::loadView('public.receipt-pdf', ['bill' => $bill->load('lines', 'confirmedPayments')]);

        return $pdf->download('invoice-'.$bill->invoice_no.'.pdf');
    }
}
