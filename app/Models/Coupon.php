<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['code', 'percent', 'active', 'expires_at', 'max_uses', 'used_count'];

    protected $casts = [
        'active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function isUsable(): bool
    {
        return $this->active
            && (! $this->expires_at || $this->expires_at->isFuture())
            && (is_null($this->max_uses) || $this->used_count < $this->max_uses);
    }
}
