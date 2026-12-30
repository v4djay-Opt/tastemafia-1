<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PrintJob extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['payload' => 'array', 'claimed_at' => 'datetime', 'acked_at' => 'datetime'];
    }

    public function printer()
    {
        return $this->belongsTo(Printer::class);
    }

    public function ticket()
    {
        return $this->belongsTo(KitchenTicket::class, 'kitchen_ticket_id');
    }

    public static function newClaimToken(): string
    {
        return Str::random(32);
    }
}
