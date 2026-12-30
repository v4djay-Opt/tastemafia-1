<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['badges' => 'array', 'is_active' => 'boolean', 'is_sold_out' => 'boolean', 'paused_at' => 'datetime'];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function modifierGroups()
    {
        return $this->belongsToMany(ModifierGroup::class, 'product_modifiers')->withPivot('sort_order')->orderBy('product_modifiers.sort_order');
    }

    public function image()
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : ($this->image ? asset('storage/'.$this->image->path) : null);
    }

    public function defaultVariant(): ?ProductVariant
    {
        return $this->variants->firstWhere('is_default', true) ?? $this->variants->first();
    }

    public function isAvailable(): bool
    {
        return $this->is_active && ! $this->is_sold_out && $this->category?->is_active && ! $this->category?->paused_at;
    }
}
