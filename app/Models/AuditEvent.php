<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'created_at' => 'datetime'];
    }

    public static function record(string $action, $auditable = null, ?array $before = null, ?array $after = null, ?string $reason = null): self
    {
        return static::create([
            'user_id' => auth()->id(), 'action' => $action,
            'auditable_type' => $auditable ? get_class($auditable) : null,
            'auditable_id' => $auditable?->id,
            'before' => $before, 'after' => $after, 'reason' => $reason,
            'ip' => request()?->ip(), 'created_at' => now(),
        ]);
    }
}
