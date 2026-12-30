<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function refundablePaise(): int
    {
        $refunded = $this->refunds()->where('status', 'successful')->sum('amount_paise');

        return max(0, $this->amount_paise - $refunded);
    }
}
