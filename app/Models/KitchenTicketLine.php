<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KitchenTicketLine extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['options' => 'array'];
    }
}
