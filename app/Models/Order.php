<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['pickup_at' => 'datetime', 'handed_over_at' => 'datetime'];
    }

    public const STATUSES = ['pending', 'accepted', 'rejected', 'preparing', 'ready', 'served', 'completed', 'cancelled', 'awaiting_payment'];

    public function lines()
    {
        return $this->hasMany(OrderLine::class);
    }

    public function activeLines()
    {
        return $this->hasMany(OrderLine::class)->where('status', 'active');
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function device()
    {
        return $this->belongsTo(VisitDevice::class, 'visit_device_id');
    }

    public function bill()
    {
        return $this->hasOne(Bill::class);
    }

    public function tickets()
    {
        return $this->hasMany(KitchenTicket::class);
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }
}
