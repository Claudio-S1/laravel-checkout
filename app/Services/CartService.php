<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\ProductVariant;
use DomainException;

class CartService
{
    public function addItem(Cart $cart, ProductVariant $variant, int $qty): void
    {
        if(!$cart->active) {
            throw new DomainException('Il carrello è già stato chiuso.');
        }

        $item = $cart->items()->firstOrNew([
            'product_variant_id' => $variant->id,
        ]);

        $item->quantity = ($item->quantity ?? 0) + $qty;
        $item->save();
    }

    public function totals(Cart $cart): array
    {
        /** @var Cart $cart **/
        $cart->load('items.variant', 'coupon');

        $gross = $cart->items->sum(
            fn ($item) => $item->variant->price_cents * $item->quantity
        );

        $discount = 0;
        if ($cart->coupon && $cart->coupon->isUsable()) {
            $discount = (int) round($gross * $cart->coupon->percent / 100);
        }

        $total = $gross - $discount;

        $rate = config('shop.vat_rate');
        $vat = (int) round($total * $rate/ (100 + $rate));
        $net = $total - $vat;

        return [
            'discount_cents' => $discount,
            'net_cents' => $net,
            'vat_cents' => $vat,
            'total_cents' => $total,
        ];
    }
}