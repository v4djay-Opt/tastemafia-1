<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\Setting;
use App\Models\Shift;
use App\Services\BillingService;
use App\Services\BusinessHours;
use App\Services\OfflineSyncService;
use App\Services\PaymentService;
use App\Services\ShiftService;
use App\Services\TicketService;
use App\Services\VisitService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiController extends Controller
{
    public function menu(BusinessHours $hours)
    {
        return response()->json([
            'version' => (string) Category::max('updated_at'),
            'hours' => $hours->state(),
            'ordering' => $hours->state()['state'] !== 'closed',
            'categories' => Category::with(['products' => fn ($q) => $q->with('variants', 'modifierGroups.modifiers')->where('is_active', true)->orderBy('sort_order')])
                ->where('is_active', true)->whereNull('paused_at')->orderBy('sort_order')->get()
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'products' => $c->products->map(fn ($p) => [
                    'id' => $p->id, 'name' => $p->name, 'diet' => $p->diet, 'sold_out' => $p->is_sold_out, 'badges' => $p->badges,
                    'description' => $p->description, 'image' => $p->imageUrl(),
                    'variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'price_paise' => $v->price_paise, 'sold_out' => $v->is_sold_out]),
                    'modifier_groups' => $p->modifierGroups->map(fn ($g) => ['id' => $g->id, 'name' => $g->name, 'min' => $g->min_select, 'max' => $g->max_select, 'required' => $g->is_required, 'options' => $g->modifiers->where('is_active')->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'price_paise' => $m->price_paise])->values()]),
                ])]),
        ]);
    }

    public function joinVisit(Request $r, VisitService $visits)
    {
        $r->validate(['table_token' => 'required|string', 'code' => 'nullable|string|max:8']);
        $table = $visits->tableForToken($r->table_token);
        abort_unless($table, 404, 'Invalid table link');
        $visit = $table->activeVisit;
        abort_unless($visit, 403, 'No active visit');
        [$device, $raw, $pending] = $visits->joinDevice($visit, $r->code, $r->input('label'));

        return response()->json(['device_token' => $raw, 'approved' => ! $pending], $pending ? 202 : 200);
    }

    /** Guest pay-online for an accepted pickup order (track token = sha256(request_key)). */
    public function guestPayStart(string $token, PaymentService $pay)
    {
        $order = Order::whereRaw('SHA2(request_key,256) = ?', [$token])->firstOrFail();
        abort_unless($order->channel === 'pickup' && $order->payment_mode === 'online', 403);
        abort_unless($order->status === 'accepted' || $order->status === 'awaiting_payment', 422, 'Not ready for payment');
        $bill = $order->bill ?? Bill::create(['order_id' => $order->id, 'status' => 'open']);
        app(BillingService::class)->syncBill($bill);

        return response()->json($pay->startOnlinePayment($bill->fresh()));
    }

    public function paymentsStart(Request $r, PaymentService $pay)
    {
        $r->validate(['bill_id' => 'required|exists:bills,id']);

        return response()->json($pay->startOnlinePayment(Bill::findOrFail($r->bill_id)));
    }

    public function paymentsWebhook(Request $r, PaymentService $pay)
    {
        return response()->json($pay->handleWebhook($r->getContent(), $r->header('X-Razorpay-Signature')));
    }

    public function paymentReconcile(Payment $payment, PaymentService $pay)
    {
        return response()->json(['result' => $pay->reconcile($payment)]);
    }

    /** Paired print connector endpoints — bearer token auth. */
    private function authConnector(Request $r): void
    {
        $token = Setting::get('print.connector_token') ?: config('services.print_connector.token');
        abort_unless($token && hash_equals($token, (string) $r->bearerToken()), 401, 'Unpaired connector');
    }

    public function printHeartbeat(Request $r)
    {
        $this->authConnector($r);
        if ($r->printer_id) {
            Printer::where('id', $r->printer_id)->update(['last_heartbeat_at' => now()]);
        }

        return response()->json(['ok' => true, 'server_time' => now()->toIso8601String()]);
    }

    public function printClaim(Request $r, TicketService $tickets)
    {
        $this->authConnector($r);
        $claimToken = Str::random(32);
        $job = $tickets->claim($r->input('kind'), $claimToken);

        return $job ? response()->json(['job' => ['id' => $job->id, 'kind' => $job->kind, 'payload' => $job->payload, 'claim_token' => $claimToken, 'type' => $job->ticket?->type, 'reprint' => (bool) $job->reprint_of_id]])
                    : response()->json(['job' => null]);
    }

    public function printAck(Request $r, PrintJob $job, TicketService $tickets)
    {
        $this->authConnector($r);
        $r->validate(['claim_token' => 'required', 'ok' => 'required|boolean', 'error' => 'nullable|string', 'uncertain' => 'boolean']);
        if ($r->boolean('uncertain')) {
            $tickets->markUncertain($job, $r->claim_token);
        } else {
            $tickets->ack($job, $r->claim_token, $r->boolean('ok'), $r->input('error'));
        }

        return response()->json(['ok' => true]);
    }

    public function offlineSync(Request $r, OfflineSyncService $sync)
    {
        $r->validate(['device_id' => 'required|string', 'sales' => 'required|array',
            'sales.*.local_seq' => 'required|integer', 'sales.*.total_paise' => 'required|integer']);
        $results = collect($r->sales)->map(fn ($s) => ['local_seq' => $s['local_seq']] + $sync->replay($r->device_id, $s['local_seq'], $s));

        return response()->json(['results' => $results]);
    }

    public function shiftClose(Request $r, Shift $shift, ShiftService $svc)
    {
        $r->validate(['counted' => 'required|numeric|min:0', 'reason' => 'nullable|string']);
        $closure = $svc->close($shift, (int) round($r->counted * 100), $r->reason, $r->user()->id);

        return response()->json(['closure' => $closure]);
    }
}
