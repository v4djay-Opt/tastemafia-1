<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\BillingService;
use App\Services\OfflineSyncService;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\ShiftService;
use App\Services\VisitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MandatoryScenarioTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    private Product $burger;

    private Product $fries;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cashier = User::create(['name' => 'C', 'email' => 'c@t.test', 'password' => Hash::make('password123'), 'role' => 'cashier', 'is_active' => true]);
        $cat = Category::create(['name' => 'Burgers', 'slug' => 'b']);
        $this->burger = Product::create(['category_id' => $cat->id, 'name' => 'Crunch Boss', 'slug' => 'cb', 'diet' => 'nonveg']);
        $this->burger->variants()->create(['name' => 'Regular', 'price_paise' => 17900, 'is_default' => true]);
        $this->fries = Product::create(['category_id' => $cat->id, 'name' => 'Masala Fries', 'slug' => 'mf', 'diet' => 'veg']);
        $this->fries->variants()->create(['name' => 'Regular', 'price_paise' => 9900, 'is_default' => true]);
    }

    /** PRD mandatory: two devices, double submit, concurrent accept, ₹278 bill, split settle, reset. */
    public function test_two_devices_one_visit_idempotent_orders_and_split_settlement(): void
    {
        $table = DiningTable::create(['name' => 'Table 07', 'seats' => 4, 'qr_token' => 'tok1', 'qr_token_hash' => hash('sha256', 'tok1')]);
        $visit = app(VisitService::class)->openVisit($table, $this->cashier->id);

        // two devices join with visit code
        [$d1, $t1] = app(VisitService::class)->joinDevice($visit, $visit->code);
        [$d2, $t2] = app(VisitService::class)->joinDevice($visit, $visit->code);
        $this->assertTrue($d1->approved && $d2->approved);

        // device 1 double-submits same request_key
        $key = 'rk-'.uniqid();
        $priced = app(PricingService::class)->priceBasket(
            [['product' => $this->burger->load('modifierGroups.modifiers'), 'variant' => $this->burger->defaultVariant(), 'qty' => 1]], null, 'dinein');
        $svc = app(OrderService::class);
        $o1 = $svc->submit($key, 'dinein', $priced, ['visit_id' => $visit->id, 'visit_device_id' => $d1->id]);
        $o1b = $svc->submit($key, 'dinein', $priced, ['visit_id' => $visit->id, 'visit_device_id' => $d1->id]);
        $this->assertSame($o1->id, $o1b->id, 'idempotent request_key must return same order');
        $this->assertEquals(1, Order::where('request_key', $key)->count());

        // device 2 submits fries (addition round)
        $priced2 = app(PricingService::class)->priceBasket(
            [['product' => $this->fries, 'variant' => $this->fries->defaultVariant(), 'qty' => 1]], null, 'dinein');
        $o2 = $svc->submit('rk2-'.uniqid(), 'dinein', $priced2, ['visit_id' => $visit->id, 'visit_device_id' => $d2->id]);

        // concurrent acceptance: two staff accept o1 — second gets 409
        $svc->accept($o1, $o1->fresh()->version, $this->cashier->id);
        try {
            $svc->accept($o1->fresh(), $o1->fresh()->version, $this->cashier->id);
            $this->fail('double accept allowed');
        } catch (HttpException $e) {
            $this->assertEquals(422, $e->getStatusCode());
        }
        $svc->accept($o2, $o2->fresh()->version, $this->cashier->id);

        // two distinct rounds → two non-duplicated KOTs
        $this->assertEquals(2, KitchenTicket::count());
        $this->assertEquals(1, KitchenTicket::where('order_id', $o1->id)->count());

        // ₹278 running bill, zero extra charges
        $bill = $visit->fresh()->bill;
        app(BillingService::class)->syncBill($bill);
        $this->assertEquals(27800, $bill->fresh()->total_paise);
        $this->assertEquals(0, $bill->charges_paise);

        // settle ₹100 cash + ₹178 UPI
        app(BillingService::class)->settle($bill, 'cash', 10000, ['staff_id' => $this->cashier->id]);
        app(BillingService::class)->settle($bill, 'upi', 17800, ['staff_id' => $this->cashier->id]);
        $bill->refresh();
        $this->assertEquals('paid', $bill->status);
        $this->assertEquals(0, $bill->due_paise);
        $this->assertEquals(2, Payment::where('bill_id', $bill->id)->where('status', 'confirmed')->count());
        $this->assertNotNull($bill->invoice_no);

        // close visit — guest access expires
        app(VisitService::class)->close($visit->fresh(), $this->cashier->id);
        $this->assertFalse($d1->fresh()->isUsable());
        $this->assertEquals('closed', $visit->fresh()->status);
        $this->assertNull($table->fresh()->activeVisit);
    }

    public function test_photographed_qr_cannot_order_without_visit_code(): void
    {
        $table = DiningTable::create(['name' => 'T1', 'seats' => 2, 'qr_token' => 'abc', 'qr_token_hash' => hash('sha256', 'abc')]);
        app(VisitService::class)->openVisit($table, $this->cashier->id);
        [$device, $token, $pending] = app(VisitService::class)->joinDevice($table->activeVisit, 'WRONG');
        $this->assertTrue($pending, 'wrong code must not approve');
        $this->assertFalse($device->isUsable());
    }

    public function test_expected_cash_worked_example(): void
    {
        // ₹500 float + ₹100 cash sale − ₹40 cash expense = ₹560
        $svc = app(ShiftService::class);
        $shift = $svc->open($this->cashier->id, 50000);
        $bill = Bill::create(['status' => 'open', 'subtotal_paise' => 10000, 'total_paise' => 10000, 'due_paise' => 10000]);
        app(BillingService::class)->settle($bill, 'cash', 10000, ['staff_id' => $this->cashier->id]);
        $svc->recordExpense(['category' => 'supplies', 'amount_paise' => 4000, 'spent_on' => today(), 'mode' => 'cash'], $this->cashier->id);
        $this->assertEquals(56000, $svc->expectedCash($shift->fresh()));
        // counted 550 → ₹10 shortage, reason required
        try {
            $svc->close($shift->fresh(), 55000, null, $this->cashier->id);
            $this->fail();
        } catch (HttpException $e) {
            $this->assertEquals(422, $e->getStatusCode());
        }
        $closure = $svc->close($shift->fresh(), 55000, 'miscount', $this->cashier->id);
        $this->assertEquals(-1000, $closure->discrepancy_paise);
    }

    public function test_offline_sale_syncs_once(): void
    {
        $svc = app(OfflineSyncService::class);
        $payload = ['lines' => [['name' => 'Crunch Boss', 'variant_name' => 'Regular', 'unit_price_paise' => 17900, 'qty' => 1, 'line_total_paise' => 17900, 'product_id' => $this->burger->id]], 'subtotal_paise' => 17900, 'total_paise' => 17900];
        $r1 = $svc->replay('counter-01', 1, $payload);
        $r2 = $svc->replay('counter-01', 1, $payload);
        $this->assertEquals('synced', $r1['status']);
        $this->assertTrue($r2['duplicate'] ?? false);
        $this->assertEquals(1, Order::where('request_key', 'offline:counter-01:1')->count());
        $this->assertEquals(0, KitchenTicket::count(), 'offline replay must not reprint KOT');
    }

    public function test_cashier_cannot_reach_owner_routes(): void
    {
        $this->actingAs($this->cashier);
        $this->get('/admin/staff')->assertForbidden();
        $this->get('/admin/cms')->assertForbidden();
        $this->get('/admin')->assertOk();
    }

    public function test_rejected_order_adds_no_balance(): void
    {
        $table = DiningTable::create(['name' => 'T9', 'seats' => 2, 'qr_token' => 'x9', 'qr_token_hash' => hash('sha256', 'x9')]);
        $visit = app(VisitService::class)->openVisit($table, $this->cashier->id);
        $priced = app(PricingService::class)->priceBasket(
            [['product' => $this->burger, 'variant' => $this->burger->defaultVariant(), 'qty' => 1]], null, 'dinein');
        $order = app(OrderService::class)->submit('rj-1', 'dinein', $priced, ['visit_id' => $visit->id]);
        app(OrderService::class)->reject($order, 'sold out', $order->fresh()->version);
        app(BillingService::class)->syncBill($visit->fresh()->bill);
        $this->assertEquals(0, $visit->fresh()->bill->total_paise);
        $this->assertEquals(0, KitchenTicket::count());
    }
}
