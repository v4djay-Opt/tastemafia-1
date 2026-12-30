<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferRedemption extends Model
{
    const UPDATED_AT = null;

    protected $guarded = [];

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }
    //
}
