<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\BusinessHours;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\VisitService;
use Illuminate\Http\Request;

class TableController extends Controller
{
    public function __construct(private VisitService $visits, private PricingService $pricing, private BusinessHours $hours) {}

    public function show(string $token)
    {
        $table = $this->visits->tableForToken($token);
        abort_unless($table && $table->is_active, 404);
        $visit = $table->activeVisit;
        $categories = Category::with(['products' => fn ($q) => $q->with(['variants', 'modifierGroups.modifiers'])->where('is_active', true)->orderBy('sort_order')])
            ->where('is_active', true)->whereNull('paused_at')->orderBy('sort_order')->get();

        return view('guest.menu', [
            'table' => $table, 'visit' => $visit, 'token' => $token,
            'categories' => $categories,
            'dishesJson' => $this->dishesJson($categories),
            'dishesJson' => $this->dishesJson($categories ?? collect()),
            'device' => request()->cookie('tm_device') ? $this->visits->deviceByToken(request()->cookie('tm_device')) : null,
        ]);
    }

    public function join(Request $r, string $token)
    {
        $table = $this->visits->tableForToken($token);
        abort_unless($table && $table->is_active, 404);
        $visit = $table->activeVisit;
        abort_unless($visit, 403, 'Table is not open — please ask the counter');
        [$device, $raw, $pending] = $this->visits->joinDevice($visit, $r->input('code'), $r->input('label'));

        return response()->json([
            'approved' => ! $pending, 'device' => $device->id,
            'message' => $pending ? 'Waiting for counter approval' : 'Joined',
        ])->cookie(cookie('tm_device', $raw, 60 * 12, '/', null, false, true));
    }

    public function cart(Request $r, string $token)
    {
        $device = $r->attributes->get('visitDevice');
        $cart = Cart::firstOrCreate(['visit_id' => $device->visit_id, 'device_token' => hash('sha256', $r->cookie('tm_device') ?? ''), 'channel' => 'dinein']);
        $priced = $this->pricing->priceCart($cart);

        return response()->json(['cart' => [
            'items' => collect($priced['lines'])->map(fn ($l, $i) => [
                'id' => $cart->items[$i]->id ?? null, 'name' => $l['product']->name,
                'variant' => $l['variant']?->name, 'qty' => $l['qty'],
                'unit_paise' => $l['unit_price_paise'], 'total_paise' => $l['line_total_paise'],
                'available' => $l['product']->isAvailable() && ! ($l['variant']?->is_sold_out),
                'options' => $l['options'], 'instructions' => $l['instructions'],
                'image' => $l['product']->imageUrl(),
            ])->all(),
            'subtotal' => $priced['subtotal'], 'discount' => $priced['discount'],
            'charges' => $priced['charges'], 'tax' => $priced['tax'], 'rounding' => $priced['rounding'],
            'total' => $priced['total'], 'offer_error' => $priced['offer_error'],
        ]]);
    }

    public function cartAdd(Request $r, string $token)
    {
        $r->validate(['product_id' => 'required|exists:products,id', 'variant_id' => 'nullable|exists:product_variants,id', 'qty' => 'integer|min:1|max:20', 'modifier_ids' => 'array', 'instructions' => 'nullable|string|max:200']);
        $device = $r->attributes->get('visitDevice');
        $product = Product::with('modifierGroups.modifiers')->findOrFail($r->product_id);
        abort_unless($product->isAvailable(), 422, 'Item is sold out');
        $variant = $r->variant_id ? ProductVariant::findOrFail($r->variant_id) : $product->defaultVariant();
        abort_if($variant?->is_sold_out, 422, 'Variant sold out');
        // enforce modifier group rules
        foreach ($product->modifierGroups as $g) {
            $chosen = collect($r->modifier_ids ?? [])->intersect($g->modifiers->pluck('id'))->count();
            abort_if($g->is_required && $chosen < $g->min_select, 422, "Select at least {$g->min_select} {$g->name}");
            abort_if($chosen > $g->max_select, 422, "Max {$g->max_select} {$g->name}");
        }
        $cart = Cart::firstOrCreate(['visit_id' => $device->visit_id, 'device_token' => hash('sha256', $r->cookie('tm_device') ?? ''), 'channel' => 'dinein']);
        $cart->items()->create([
            'product_id' => $product->id, 'product_variant_id' => $variant?->id,
            'qty' => $r->qty ?? 1, 'options' => collect($r->modifier_ids ?? [])->map(fn ($id) => ['id' => $id])->all(),
            'instructions' => $r->instructions,
        ]);

        return $this->cart($r, $token);
    }

    public function cartUpdate(Request $r, string $token, CartItem $item)
    {
        $r->validate(['qty' => 'required|integer|min:0|max:20']);
        $device = $r->attributes->get('visitDevice');
        abort_unless($item->cart->visit_id === $device->visit_id && $item->cart->device_token === hash('sha256', $r->cookie('tm_device') ?? ''), 403);
        $r->qty == 0 ? $item->delete() : $item->update(['qty' => $r->qty]);

        return $this->cart($r, $token);
    }

    public function submitOrder(Request $r, string $token)
    {
        $r->validate(['request_key' => 'required|string|max:80', 'payment_mode' => 'nullable|in:counter,online']);
        $device = $r->attributes->get('visitDevice');
        $cart = Cart::where('visit_id', $device->visit_id)->where('device_token', hash('sha256', $r->cookie('tm_device') ?? ''))->firstOrFail();
        abort_if($cart->items()->count() === 0, 422, 'Cart is empty');
        $priced = $this->pricing->priceCart($cart);
        foreach ($priced['lines'] as $l) {
            abort_unless($l['product']->isAvailable() && ! ($l['variant']?->is_sold_out), 422, $l['product']->name.' is no longer available');
        }
        $order = app(OrderService::class)->submit($r->request_key, 'dinein', $priced, [
            'visit_id' => $device->visit_id, 'visit_device_id' => $device->id,
            'payment_mode' => $r->input('payment_mode', 'counter'),
        ]);
        $cart->items()->delete();

        return response()->json(['order' => ['id' => $order->id, 'reference' => $order->reference, 'status' => $order->status, 'total' => $order->total_paise]]);
    }

    public function status(Request $r, string $token)
    {
        $device = $r->attributes->get('visitDevice');
        $visit = $device->visit->fresh(['orders.lines', 'serviceRequests', 'bill']);

        return response()->json([
            'bill' => $visit->bill ? ['total' => $visit->bill->total_paise, 'due' => $visit->bill->due_paise, 'status' => $visit->bill->status, 'lines' => $visit->bill->lines->map(fn ($l) => ['label' => $l->label, 'qty' => $l->qty, 'total' => $l->total_paise])] : null,
            'orders' => $visit->orders()->where('visit_device_id', $device->id)->latest()->get()->map(fn ($o) => [
                'reference' => $o->reference, 'status' => $o->status, 'total' => $o->total_paise,
                'reject_reason' => $o->reject_reason,
                'lines' => $o->lines->map(fn ($l) => ['name' => $l->name, 'variant' => $l->variant_name, 'qty' => $l->qty]),
            ]),
            'requests' => $visit->serviceRequests->map(fn ($s) => ['type' => $s->type, 'status' => $s->status]),
        ]);
    }

    private function dishesJson($categories): string
    {
        return $categories->flatMap->products->mapWithKeys(fn ($p) => [$p->id => [
            'id' => $p->id, 'name' => $p->name, 'description' => $p->description, 'diet' => $p->diet,
            'is_sold_out' => $p->is_sold_out, 'image_path' => $p->image_path,
            'variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'price_paise' => $v->price_paise, 'is_sold_out' => $v->is_sold_out])->values(),
            'modifier_groups' => $p->modifierGroups->map(fn ($g) => ['id' => $g->id, 'name' => $g->name, 'max_select' => $g->max_select, 'required' => $g->is_required,
                'options' => $g->modifiers->where('is_active')->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'price_paise' => $m->price_paise])->values()])->values(),
        ]])->toJson();
    }

    public function serviceRequest(Request $r, string $token)
    {
        $r->validate(['type' => 'required|in:waiter,water,bill']);
        $device = $r->attributes->get('visitDevice');
        $sr = $this->visits->requestService($device->visit, $r->type, $device);

        return response()->json(['type' => $sr->type, 'status' => $sr->status]);
    }
}

// appended helper
