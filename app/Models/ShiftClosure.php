<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShiftClosure extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['summary' => 'array', 'created_at' => 'datetime'];
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
    //
}
