<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['cart_id', 'status', 'coupon_code', 'discount_cents', 'net_cents', 'vat_cents', 'total_cents', 'paypal_order_id'];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
