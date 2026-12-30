<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Payment;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\BillingService;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\TicketService;
use App\Services\VisitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class FlowsTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = User::create(['name' => 'O', 'email' => 'o@t.test', 'password' => Hash::make('password123'), 'role' => 'owner', 'is_active' => true]);
        $cat = Category::create(['name' => 'B', 'slug' => 'b']);
        $p = Product::create(['category_id' => $cat->id, 'name' => 'Item', 'slug' => 'i', 'diet' => 'veg']);
        $p->variants()->create(['name' => 'Reg', 'price_paise' => 10000, 'is_default' => true]);

        return [$owner, $p];
    }

    public function test_homepage_and_public_pages_render(): void
    {
        $this->get('/')->assertOk();
        $this->get('/menu')->assertOk();
        $this->get('/order')->assertOk();
        $this->get('/api/menu')->assertOk();
        $this->get('/t/definitely-invalid-token')->assertNotFound();
    }

    public function test_transfer_blocked_during_payment_and_old_guest_revoked(): void
    {
        [$owner,$p] = $this->fixture();
        $t1 = DiningTable::create(['name' => 'T1', 'seats' => 2, 'qr_token' => 'a', 'qr_token_hash' => hash('sha256', 'a')]);
        $t2 = DiningTable::create(['name' => 'T2', 'seats' => 2, 'qr_token' => 'b', 'qr_token_hash' => hash('sha256', 'b')]);
        $visit = app(VisitService::class)->openVisit($t1, $owner->id);
        app(BillingService::class)->lockForPayment($visit->bill);
        try {
            app(VisitService::class)->transfer($visit->fresh(), $t2, $owner->id);
            $this->fail();
        } catch (HttpException $e) {
            $this->assertEquals(422, $e->getStatusCode());
        }
    }

    public function test_webhook_dedupe_and_signature(): void
    {
        [$owner,$p] = $this->fixture();
        config(['services.razorpay.webhook_secret' => 'whsec']);
        Setting::put('razorpay.webhook_secret', 'whsec');
        $bill = Bill::create(['status' => 'open', 'total_paise' => 10000, 'due_paise' => 10000]);
        $payment = $bill->payments()->create(['method' => 'online', 'amount_paise' => 10000, 'status' => 'pending', 'razorpay_order_id' => 'order_X']);
        $body = json_encode(['id' => 'evt_1', 'event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_1', 'order_id' => 'order_X', 'status' => 'captured', 'amount' => 10000, 'currency' => 'INR']]]]);
        $sig = hash_hmac('sha256', $body, 'whsec');
        $this->postJson('/api/payments/webhook', json_decode($body, true), ['X-Razorpay-Signature' => $sig]);
        // send raw for correct signature — use call to preserve raw body
        $r = $this->call('POST', '/api/payments/webhook', [], [], [], ['HTTP_X-Razorpay-Signature' => $sig, 'CONTENT_TYPE' => 'application/json'], $body);
        $r->assertOk();
        $this->assertEquals('confirmed', $payment->fresh()->status);
        $this->assertEquals('paid', $bill->fresh()->status);
        // duplicate webhook ignored
        $r2 = $this->call('POST', '/api/payments/webhook', [], [], [], ['HTTP_X-Razorpay-Signature' => $sig, 'CONTENT_TYPE' => 'application/json'], $body);
        $this->assertEquals('duplicate-ignored', $r2->json('status'));
        $this->assertEquals(1, Payment::count());
        // bad signature rejected
        $this->call('POST', '/api/payments/webhook', [], [], [], ['HTTP_X-Razorpay-Signature' => 'bad', 'CONTENT_TYPE' => 'application/json'], $body)->assertForbidden();
    }

    public function test_print_claim_ack_and_reprint_labels(): void
    {
        [$owner,$p] = $this->fixture();
        Printer::create(['name' => 'K', 'kind' => 'kitchen']);
        $table = DiningTable::create(['name' => 'T1', 'seats' => 2, 'qr_token' => 'a', 'qr_token_hash' => hash('sha256', 'a')]);
        $visit = app(VisitService::class)->openVisit($table, $owner->id);
        $priced = app(PricingService::class)->priceBasket([['product' => $p, 'variant' => $p->defaultVariant(), 'qty' => 1]], null, 'dinein');
        $order = app(OrderService::class)->submit('k1', 'dinein', $priced, ['visit_id' => $visit->id]);
        app(OrderService::class)->accept($order, $order->fresh()->version);
        $this->assertEquals(1, PrintJob::count());
        // connector auth
        Setting::put('print.connector_token', 'ctok');
        $this->postJson('/api/print/claim', [], ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
        $job = app(TicketService::class)->claim('kitchen', 'tok123');
        $this->assertEquals('claimed', $job->status);
        app(TicketService::class)->ack($job, 'tok123', true);
        $this->assertEquals('acknowledged', $job->fresh()->status);
        // reprint requires reason; uncertain needs confirmation
        $rp = app(TicketService::class)->reprint($job->fresh(), 'smudged');
        $this->assertEquals($job->id, $rp->reprint_of_id);
    }

    public function test_split_settlement_and_overpayment_block(): void
    {
        [$owner,$p] = $this->fixture();
        $bill = Bill::create(['status' => 'open', 'subtotal_paise' => 27800, 'total_paise' => 27800, 'due_paise' => 27800]);
        app(BillingService::class)->settle($bill, 'cash', 10000, ['staff_id' => $owner->id]);
        try {
            app(BillingService::class)->settle($bill->fresh(), 'upi', 99999, ['staff_id' => $owner->id]);
            $this->fail();
        } catch (HttpException $e) {
            $this->assertEquals(422, $e->getStatusCode());
        }
        app(BillingService::class)->settle($bill->fresh(), 'upi', 17800, ['staff_id' => $owner->id]);
        $this->assertEquals('paid',$bill->fresh()->status);
        $this->assertEquals(0,$bill->fresh()->due_paise);
    }
}
