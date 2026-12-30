<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SitePage extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['seo' => 'array'];
    }

    public function sections()
    {
        return $this->hasMany(SiteSection::class)->orderBy('sort_order');
    }

    public function visibleSections()
    {
        return $this->hasMany(SiteSection::class)->where('is_visible', true)->orderBy('sort_order');
    }
}
