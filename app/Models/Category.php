<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $guarded = [];

    public function products()
    {
        return $this->hasMany(Product::class)->orderBy('sort_order');
    }

    public function image()
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }
    //
}
