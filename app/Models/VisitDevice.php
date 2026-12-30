<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitDevice extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['approved' => 'boolean', 'expires_at' => 'datetime', 'last_seen_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function isUsable(): bool
    {
        return $this->approved && ! $this->revoked_at && (! $this->expires_at || $this->expires_at->isFuture());
    }
}
