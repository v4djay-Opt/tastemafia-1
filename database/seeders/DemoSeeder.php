<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\ModifierGroup;
use App\Models\Offer;
use App\Models\OpeningHour;
use App\Models\Permission;
use App\Models\Printer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SitePage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** DEMO DATA ONLY — run with: php artisan db:seed --class=DemoSeeder. Never seed in production. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(['email' => env('DEMO_OWNER_EMAIL', 'owner@demo.test')],
            ['name' => 'Demo Owner', 'password' => Hash::make(env('DEMO_OWNER_PASSWORD', 'change-me-immediately')), 'role' => 'owner']);
        User::firstOrCreate(['email' => 'cashier@demo.test'],
            ['name' => 'Demo Cashier', 'password' => Hash::make(env('DEMO_CASHIER_PASSWORD', 'change-me-immediately')), 'role' => 'cashier', 'pin_hash' => Hash::make('1234')]);

        foreach (['catalogue.edit', 'offers.manage', 'cms.manage', 'staff.manage', 'reports.all', 'refunds.approve'] as $k) {
            Permission::firstOrCreate(['key' => $k], ['label' => ucwords(str_replace(['.', '_'], ' ', $k))]);
        }

        Setting::put('site.name', 'Taste Mafiaa');
        Setting::put('site.phone', '+91 98XXXXXXXX');
        Setting::put('site.address', 'Demo address — replace before launch');
        Setting::put('ops.pickup_eta_min', 25);
        Setting::put('ops.busy_mode', false);
        Setting::put('charges.packaging_paise', 1000);
        Setting::put('print.connector_token', env('PRINT_CONNECTOR_TOKEN', 'demo-connector-token'));

        foreach (range(0, 6) as $d) {
            OpeningHour::updateOrCreate(['weekday' => $d], ['open_time' => '11:00', 'close_time' => '23:00', 'is_closed' => false]);
        }

        $cats = collect(['Burgers', 'Pizza', 'Momos', 'Sides', 'Beverages'])->map(fn ($n, $i) => Category::firstOrCreate(['slug' => Str::slug($n)], ['name' => $n, 'sort_order' => $i]));
        $img = fn (string $f) => 'seed/'.$f.'.jpg';
        $mk = function (Category $c, string $name, string $desc, string $diet, array $variants, ?string $imgPath, array $badges = []) {
            $p = Product::firstOrCreate(['slug' => Str::slug($name).'-'.Str::random(4), 'category_id' => $c->id],
                ['name' => $name, 'description' => $desc, 'diet' => $diet, 'badges' => $badges, 'image_path' => $imgPath, 'sort_order' => 0]);
            if ($p->variants()->count() === 0) {
                foreach ($variants as $i => $v) {
                    $p->variants()->create(['name' => $v[0], 'price_paise' => $v[1] * 100, 'is_default' => $i === 0, 'sort_order' => $i]);
                }
            }

            return $p;
        };
        $mk($cats[0], 'Crunch Boss', 'Signature crispy fried chicken burger with cheddar, pickles, fresh lettuce, onions and house mafia sauce.', 'nonveg', [['Regular', 179]], $img('burger-crunch'), ['bestseller', 'spicy']);
        $mk($cats[0], 'Veg Classic', 'Crispy veg patty, creamy sauce, fresh onion & tomato.', 'veg', [['Regular', 119]], $img('burger-veg'));
        $mk($cats[1], 'Paneer Pizza', 'Loaded paneer tikka pizza with peppers and onions.', 'veg', [['Medium', 249], ['Large', 349]], $img('pizza-paneer'), ['bestseller']);
        $mk($cats[1], 'BBQ Chicken Pizza', 'Smoky BBQ chicken, onions and herbs.', 'nonveg', [['Medium', 299], ['Large', 399]], $img('pizza-bbq'), ['special']);
        $mk($cats[2], 'Tandoori Momos', 'Charred tandoori momos with mint chutney.', 'veg', [['6 pc', 149], ['12 pc', 249]], $img('momos-tandoori'), ['bestseller', 'spicy']);
        $mk($cats[2], 'Steamed Momos', 'Classic steamed momos with spicy red chutney.', 'veg', [['6 pc', 99], ['12 pc', 179]], $img('momos-steam'));
        $mk($cats[3], 'Masala Fries', 'Crispy fries dusted with house masala.', 'veg', [['Regular', 99]], $img('fries-masala'), ['recommended']);
        $mk($cats[4], 'Chocolate Shake', 'Thick chocolate shake with whipped cream.', 'veg', [['Regular', 149]], $img('shake-choco'));
        $mk($cats[4], 'Virgin Mojito', 'Fresh mint and lime cooler.', 'veg', [['Regular', 99]], $img('drink-mojito'));

        $extras = ModifierGroup::firstOrCreate(['name' => 'Extras'], ['min_select' => 0, 'max_select' => 4]);
        foreach ([['Extra cheese', 30], ['Spicy mayo', 20], ['Double patty', 80], ['Jalapeños', 25]] as [$n,$pr]) {
            $extras->modifiers()->firstOrCreate(['name' => $n], ['price_paise' => $pr * 100]);
        }
        Product::whereIn('name', ['Crunch Boss', 'Veg Classic'])->each(fn ($p) => $p->modifierGroups()->syncWithoutDetaching([$extras->id => ['sort_order' => 0]]));

        Offer::firstOrCreate(['coupon_code' => 'MAFIAA10'], ['name' => '10% off', 'type' => 'percentage', 'value' => 10, 'channel' => 'all', 'max_discount_paise' => 15000, 'is_active' => true]);

        foreach (range(1, 8) as $i) {
            $t = DiningTable::firstOrCreate(['name' => 'Table '.str_pad($i, 2, '0', STR_PAD_LEFT)], ['seats' => 4, 'zone' => 'Floor 1', 'qr_token' => Str::random(32), 'qr_token_hash' => '']);
            if (! $t->qr_token_hash) {
                $t->qr_token_hash = hash('sha256', $t->qr_token);
                $t->save();
            }
        }
        Printer::firstOrCreate(['name' => 'Kitchen 80mm'], ['kind' => 'kitchen', 'destination' => 'mock']);
        Printer::firstOrCreate(['name' => 'Counter receipt'], ['kind' => 'receipt', 'destination' => 'mock']);

        $home = SitePage::firstOrCreate(['slug' => 'home'], ['title' => 'Home', 'status' => 'published']);
        $home->sections()->firstOrCreate(['key' => 'hero'], ['type' => 'hero', 'title' => 'Hero', 'is_visible' => true, 'sort_order' => 0,
            'content' => ['headline' => 'Crunch Boss.', 'sub' => 'Signature crispy fried chicken, molten cheddar, house mafia sauce.']]);
        $home->sections()->firstOrCreate(['key' => 'story'], ['type' => 'story', 'title' => 'Our story', 'is_visible' => true, 'sort_order' => 5,
            'content' => ['body' => 'Born in a small kitchen with one rule: big flavour, no apologies. Every patty smashed to order, every sauce made in-house.']]);
        foreach (['about', 'offers', 'gallery', 'contact', 'privacy', 'terms', 'refund-policy'] as $slug) {
            SitePage::firstOrCreate(['slug' => $slug],['title' => ucfirst(str_replace('-',' ',$slug)), 'status' => 'published']);
        }

        $this->command?->warn('Demo data seeded — labelled demo, replace before launch.');
    }
}
