<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogueController extends Controller
{
    public function index()
    {
        return view('admin.catalogue', [
            'categories' => Category::withCount('products')->orderBy('sort_order')->get(),
            'products' => Product::with('category', 'variants')->orderBy('category_id')->orderBy('sort_order')->get(),
            'modifierGroups' => ModifierGroup::with('modifiers')->get(),
        ]);
    }

    public function storeCategory(Request $r)
    {
        $r->validate(['name' => 'required|max:60', 'sort_order' => 'integer']);
        Category::create($r->only('name', 'sort_order') + ['slug' => Str::slug($r->name).'-'.Str::random(4)]);

        return back()->with('ok', 'Category added');
    }

    public function updateCategory(Request $r, Category $category)
    {
        $r->validate(['name' => 'required|max:60']);
        $category->update($r->only('name', 'sort_order', 'is_active'));
        AuditEvent::record('category.updated', $category);

        return back()->with('ok', 'Category updated');
    }

    public function pauseCategory(Category $category)
    {
        $category->update(['paused_at' => $category->paused_at ? null : now()]);
        AuditEvent::record('category.'.($category->paused_at ? 'paused' : 'resumed'), $category);

        return back()->with('ok', $category->paused_at ? 'Category paused — checkout blocked' : 'Category resumed');
    }

    public function storeProduct(Request $r)
    {
        $data = $r->validate([
            'category_id' => 'required|exists:categories,id', 'name' => 'required|max:120',
            'description' => 'nullable|string|max:1000', 'diet' => 'required|in:veg,nonveg,egg',
            'badges' => 'array', 'sort_order' => 'integer', 'image' => 'nullable|image|max:4096',
            'variants' => 'required|array|min:1', 'variants.*.name' => 'required|max:40',
            'variants.*.price' => 'required|numeric|min:0',
        ]);
        $product = Product::create([
            'category_id' => $data['category_id'], 'name' => $data['name'],
            'slug' => Str::slug($data['name']).'-'.Str::random(4), 'description' => $data['description'] ?? null,
            'diet' => $data['diet'], 'badges' => $data['badges'] ?? [], 'sort_order' => $data['sort_order'] ?? 0,
            'image_path' => $r->hasFile('image') ? $r->file('image')->store('products', 'public') : null,
        ]);
        foreach ($data['variants'] as $i => $v) {
            $product->variants()->create(['name' => $v['name'], 'price_paise' => (int) round($v['price'] * 100), 'is_default' => $i === 0, 'sort_order' => $i]);
        }
        AuditEvent::record('product.created', $product);

        return back()->with('ok', 'Product added');
    }

    public function updateProduct(Request $r, Product $product)
    {
        $data = $r->validate([
            'name' => 'required|max:120', 'description' => 'nullable|string|max:1000',
            'diet' => 'required|in:veg,nonveg,egg', 'badges' => 'array', 'is_active' => 'boolean',
            'image' => 'nullable|image|max:4096',
        ]);
        $data['badges'] = $data['badges'] ?? [];
        if ($r->hasFile('image')) {
            $data['image_path'] = $r->file('image')->store('products', 'public');
        }
        $product->update($data);
        if ($r->filled('variants')) {
            $product->variants()->delete();
            foreach ($r->variants as $i => $v) {
                $product->variants()->create(['name' => $v['name'], 'price_paise' => (int) round($v['price'] * 100), 'is_default' => $i === 0, 'sort_order' => $i]);
            }
        }
        AuditEvent::record('product.updated', $product);

        return back()->with('ok', 'Product updated');
    }

    public function toggleSoldOut(Product $product)
    {
        $product->update(['is_sold_out' => ! $product->is_sold_out]);
        AuditEvent::record('product.'.($product->is_sold_out ? 'sold_out' : 'restocked'), $product);

        return back()->with('ok', $product->name.($product->is_sold_out ? ' marked sold out' : ' back in stock'));
    }

    public function storeModifierGroup(Request $r)
    {
        $r->validate(['name' => 'required|max:60', 'min_select' => 'integer|min:0', 'max_select' => 'integer|min:1']);
        ModifierGroup::create($r->only('name', 'min_select', 'max_select') + ['is_required' => $r->boolean('is_required')]);

        return back()->with('ok', 'Modifier group added');
    }

    public function storeModifier(Request $r, ModifierGroup $group)
    {
        $r->validate(['name' => 'required|max:60', 'price' => 'required|numeric|min:0']);
        $group->modifiers()->create(['name' => $r->name, 'price_paise' => (int) round($r->price * 100)]);

        return back()->with('ok', 'Option added');
    }

    public function attachGroup(Request $r, Product $product)
    {
        $r->validate(['group_id' => 'required|exists:modifier_groups,id']);
        $product->modifierGroups()->syncWithoutDetaching([$r->group_id => ['sort_order' => 0]]);

        return back()->with('ok', 'Modifier group attached');
    }
}
