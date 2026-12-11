<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'sku', 'size', 'color', 'price_cents', 'stock'];
    
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
