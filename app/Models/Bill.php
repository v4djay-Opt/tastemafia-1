<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bill extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['locked_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function lines()
    {
        return $this->hasMany(BillLine::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function confirmedPayments()
    {
        return $this->hasMany(Payment::class)->where('status', 'confirmed');
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
