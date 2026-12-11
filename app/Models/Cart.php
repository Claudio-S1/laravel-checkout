<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Override;

class Cart extends Model
{
    protected $fillable = ['token', 'coupon_id', 'active'];

    protected $attributes = [
        'active' => 1,
    ];

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (Cart $cart){
            $cart->token ??= (string) Str::uuid();
        });
    }

    public function items(): HasMany
    {        
        return $this->hasMany(CartItem::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }
}
