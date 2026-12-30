<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean', 'eligible' => 'array'];
    }

    public function redemptions()
    {
        return $this->hasMany(OfferRedemption::class);
    }

    public function isLive(?string $channel = null): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->starts_at && now()->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && now()->gt($this->ends_at)) {
            return false;
        }
        if ($this->usage_cap && $this->used_count >= $this->usage_cap) {
            return false;
        }
        if ($channel && $this->channel !== 'all' && $this->channel !== $channel) {
            return false;
        }

        return true;
    }
}
