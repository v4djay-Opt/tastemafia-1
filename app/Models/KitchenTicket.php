<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KitchenTicket extends Model
{
    protected $guarded = [];

    public function lines()
    {
        return $this->hasMany(KitchenTicketLine::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function printJobs()
    {
        return $this->hasMany(PrintJob::class);
    }
}
