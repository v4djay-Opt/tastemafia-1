<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function index()
    {
        return view('admin.offers', ['offers' => Offer::latest()->get()]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|max:80', 'type' => 'required|in:fixed,percentage,combo',
            'value' => 'required|numeric|min:0', 'coupon_code' => 'nullable|alpha_dash|max:40|unique:offers,coupon_code',
            'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after:starts_at',
            'channel' => 'required|in:all,dinein,pickup', 'min_basket' => 'numeric|min:0',
            'usage_cap' => 'nullable|integer|min:1', 'max_discount' => 'nullable|numeric|min:0',
        ]);
        Offer::create([
            'name' => $data['name'], 'type' => $data['type'], 'value' => $data['type'] === 'percentage' ? (int) $data['value'] : (int) round($data['value'] * 100),
            'coupon_code' => $data['coupon_code'] ? strtoupper($data['coupon_code']) : null,
            'starts_at' => $data['starts_at'] ?? null, 'ends_at' => $data['ends_at'] ?? null,
            'channel' => $data['channel'], 'min_basket_paise' => (int) round(($data['min_basket'] ?? 0) * 100),
            'usage_cap' => $data['usage_cap'] ?? null, 'max_discount_paise' => isset($data['max_discount']) ? (int) round($data['max_discount'] * 100) : null,
        ]);

        return back()->with('ok', 'Offer created');
    }

    public function toggle(Offer $offer)
    {
        $offer->update(['is_active' => ! $offer->is_active]);

        return back()->with('ok', 'Offer '.($offer->is_active ? 'enabled' : 'disabled'));
    }
}
