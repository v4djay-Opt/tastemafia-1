<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Feedback;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SitePage;
use App\Services\BusinessHours;

class SiteController extends Controller
{
    public function __construct(private BusinessHours $hours) {}

    private function data(): array
    {
        return [
            'hours' => $this->hours->state(),
            'brand' => [
                'name' => Setting::get('site.name', 'Taste Mafiaa'),
                'phone' => Setting::get('site.phone', ''),
                'address' => Setting::get('site.address', ''),
                'instagram' => Setting::get('site.instagram', ''),
                'map_embed' => Setting::get('site.map_embed', ''),
                'whatsapp' => Setting::get('site.whatsapp', ''),
            ],
        ];
    }

    public function home()
    {
        $page = SitePage::where('slug', 'home')->where('status', 'published')->first();

        return view('public.home', $this->data() + [
            'page' => $page,
            'sections' => $page?->visibleSections ?? collect(),
            'categories' => Category::where('is_active', true)->whereNull('paused_at')->orderBy('sort_order')->get(),
            'bestsellers' => Product::with('variants')->where('is_active', true)->where('is_sold_out', false)
                ->whereJsonContains('badges', 'bestseller')->take(4)->get(),
            'specials' => Product::with('variants')->where('is_active', true)->where('is_sold_out', false)
                ->whereJsonContains('badges', 'special')->take(4)->get(),
            'reviews' => Feedback::where('rating', '>=', 4)->latest()->take(6)->get(),
        ]);
    }

    public function menu()
    {
        return view('public.menu', $this->data() + [
            'categories' => Category::with(['products' => fn ($q) => $q->with('variants')->where('is_active', true)->orderBy('sort_order')])
                ->where('is_active', true)->whereNull('paused_at')->orderBy('sort_order')->get(),
        ]);
    }

    public function page(string $slug)
    {
        abort_unless(in_array($slug, ['about', 'offers', 'gallery', 'contact', 'privacy', 'terms', 'refund-policy']), 404);
        $page = SitePage::where('slug', $slug)->where('status', 'published')->first();

        return view('public.page', $this->data() + [
            'slug' => $slug, 'page' => $page,
            'sections' => $page?->visibleSections ?? collect(),
            'offers' => $slug === 'offers' ? Offer::where('is_active', true)->get() : collect(),
        ]);
    }

    public function order()
    {
        $categories = Category::with(['products' => fn ($q) => $q->with(['variants', 'modifierGroups.modifiers'])->where('is_active', true)->orderBy('sort_order')])
            ->where('is_active', true)->whereNull('paused_at')->orderBy('sort_order')->get();
        $dishes = $categories->flatMap->products->mapWithKeys(fn ($p) => [$p->id => [
            'id' => $p->id, 'name' => $p->name, 'description' => $p->description, 'diet' => $p->diet,
            'is_sold_out' => $p->is_sold_out, 'image_path' => $p->image_path,
            'variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'price_paise' => $v->price_paise, 'is_sold_out' => $v->is_sold_out])->values(),
            'modifier_groups' => $p->modifierGroups->map(fn ($g) => ['id' => $g->id, 'name' => $g->name, 'max_select' => $g->max_select, 'required' => $g->is_required,
                'options' => $g->modifiers->where('is_active')->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'price_paise' => $m->price_paise])->values()])->values(),
        ]]);

        return view('public.order', $this->data() + ['categories' => $categories, 'dishesJson' => $dishes->toJson()]);
    }
}
