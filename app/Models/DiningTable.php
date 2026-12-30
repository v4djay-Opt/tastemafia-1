<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DiningTable extends Model
{
    protected $guarded = [];

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function activeVisit()
    {
        return $this->hasOne(Visit::class)->where('status', 'active');
    }

    public function qrUrl(): string
    {
        return url('/t/'.$this->qr_token);
    }

    public function state(): string
    {
        $v = $this->activeVisit;
        if (! $v) {
            return 'available';
        }
        if ($v->devices()->where('approved', false)->whereNull('revoked_at')->exists()) {
            return 'approval_pending';
        }
        if ($v->serviceRequests()->where('type', 'bill')->whereIn('status', ['open', 'ack'])->exists()) {
            return 'bill_requested';
        }
        if ($v->bill && in_array($v->bill->status, ['frozen'])) {
            return 'checkout';
        }

        return 'occupied';
    }

    public static function rotateToken(self $t): string
    {
        $t->qr_token = Str::random(32);
        $t->qr_token_hash = hash('sha256', $t->qr_token);
        $t->save();

        return $t->qr_token;
    }
}
