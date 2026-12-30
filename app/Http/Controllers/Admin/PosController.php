<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ServiceRequest;
use App\Models\Shift;
use App\Services\BillingService;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\TicketService;
use App\Services\VisitService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function __construct(private OrderService $orders, private BillingService $billing, private TicketService $tickets, private VisitService $visits) {}

    public function index()
    {
        return view('admin.pos', [
            'tables' => DiningTable::with('activeVisit.bill.lines')->orderBy('name')->get(),
            'queue' => [
                'new' => Order::where('status', 'pending')->with('visit.table', 'lines')->orderBy('created_at')->get(),
                'accepted' => Order::whereIn('status', ['accepted', 'preparing'])->with('visit.table')->orderBy('created_at')->get(),
                'ready' => Order::where('status', 'ready')->with('visit.table')->orderBy('created_at')->get(),
                'done' => Order::whereIn('status', ['served', 'completed', 'rejected', 'cancelled'])->latest()->take(15)->get(),
            ],
            'requests' => ServiceRequest::whereIn('status', ['open', 'ack'])->with('visit.table')->latest()->get(),
            'products' => Product::with('variants', 'category')->where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'shift' => Shift::where('status', 'open')->latest()->first(),
            'printIssues' => PrintJob::whereIn('status', ['failed', 'uncertain'])->with('ticket')->latest()->take(10)->get(),
        ]);
    }

    public function accept(Request $r, Order $order)
    {
        $r->validate(['version' => 'required|integer']);
        $o = $this->orders->accept($order, (int) $r->version);

        return response()->json(['status' => $o->status, 'reference' => $o->reference, 'version' => $o->version]);
    }

    public function reject(Request $r, Order $order)
    {
        $r->validate(['version' => 'required|integer', 'reason' => 'required|string|max:200']);
        $o = $this->orders->reject($order, $r->reason, (int) $r->version);

        return response()->json(['status' => $o->status]);
    }

    public function advance(Request $r, Order $order)
    {
        $r->validate(['to' => 'required|in:preparing,ready,served,completed,cancelled']);
        $o = $this->orders->advance($order, $r->to);

        return response()->json(['status' => $o->status]);
    }

    /** Manual POS order: counter takeaway or add to open table. */
    public function manualOrder(Request $r)
    {
        $r->validate([
            'visit_id' => 'nullable|exists:visits,id', 'channel' => 'required|in:counter,dinein',
            'items' => 'required|array|min:1', 'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.qty' => 'required|integer|min:1|max:20', 'items.*.modifier_ids' => 'array',
            'items.*.instructions' => 'nullable|string|max:200',
        ]);
        $pricing = app(PricingService::class);
        $lines = collect($r->items)->map(function ($i) {
            $variant = ProductVariant::with('product.modifierGroups.modifiers')->findOrFail($i['variant_id']);
            abort_unless($variant->product->isAvailable() && ! $variant->is_sold_out, 422, $variant->product->name.' unavailable');

            return ['product' => $variant->product, 'variant' => $variant, 'qty' => $i['qty'],
                'modifier_ids' => $i['modifier_ids'] ?? [], 'instructions' => $i['instructions'] ?? null];
        })->all();
        $channel = $r->channel;
        $priced = $pricing->priceBasket($lines, null, $channel === 'counter' ? 'pickup' : 'dinein');
        $attrs = ['payment_mode' => 'counter', 'pickup_name' => $r->input('pickup_name')];
        if ($channel === 'dinein') {
            $attrs['visit_id'] = $r->visit_id;
        }
        $order = $this->orders->submit($r->input('request_key', 'pos-'.uniqid()), $channel, $priced, $attrs);
        $order = $this->orders->accept($order, $order->version, $r->user()->id);

        return response()->json(['order' => ['id' => $order->id, 'reference' => $order->reference, 'total' => $order->total_paise]]);
    }

    public function settle(Request $r, Bill $bill)
    {
        $r->validate(['payments' => 'required|array|min:1', 'payments.*.method' => 'required|in:cash,upi,card,online',
            'payments.*.amount' => 'required|integer|min:1', 'payments.*.tendered' => 'nullable|integer',
            'payments.*.reference' => 'nullable|string|max:80']);
        $this->billing->syncBill($bill);
        $bill->refresh();
        $total = collect($r->payments)->sum('amount');
        abort_if($total < $bill->due_paise, 422, 'Payments do not cover the balance');
        abort_if($total > $bill->due_paise + 1, 422, 'Overpayment — flag for owner review');
        foreach ($r->payments as $p) {
            $this->billing->settle($bill, $p['method'], $p['amount'],
                ['tendered' => $p['tendered'] ?? null, 'reference' => $p['reference'] ?? null, 'staff_id' => $r->user()->id]);
        }
        $bill->refresh();
        if ($bill->status === 'paid') {
            $this->tickets->enqueueReceipt($bill);
        }

        return response()->json(['status' => $bill->status, 'due' => $bill->due_paise, 'invoice' => $bill->invoice_no, 'receipt' => $bill->receipt_token ? url('/receipt/'.$bill->receipt_token) : null]);
    }

    public function lockBill(Bill $bill)
    {
        $this->billing->lockForPayment($bill);

        return response()->json(['locked' => true]);
    }

    public function unlockBill(Bill $bill)
    {
        $this->billing->unlock($bill);

        return response()->json(['locked' => false]);
    }

    public function tables()
    {
        return response()->json(['tables' => DiningTable::with('activeVisit.bill')->orderBy('name')->get()->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name, 'state' => $t->state(),
            'visit' => $t->activeVisit ? ['id' => $t->activeVisit->id, 'code' => $t->activeVisit->code,
                'opened_at' => $t->activeVisit->opened_at->diffForHumans(),
                'bill_total' => $t->activeVisit->bill?->total_paise, 'bill_due' => $t->activeVisit->bill?->due_paise,
                'bill_status' => $t->activeVisit->bill?->status] : null,
        ])]);
    }
}
