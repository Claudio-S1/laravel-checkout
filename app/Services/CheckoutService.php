<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use DomainException;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(private CartService $cartService)
    {        
    }

    public function checkout(Cart $cart): Order
    {
        return DB::transaction(function() use ($cart){
            // Lock sulla riga del carrello: una seconda richiesta
            // simultanea resta in attesa finché questa transazione finisce.
            $cart = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();

            // Anti-duplicazione: se c'è già un ordine pending, lo riusiamo.
            $existing = Order::where('cart_id', $cart->id)
                ->where('status', 'pending')
                ->first();

            if($existing) {
                return $existing;
            }

            if(!$cart->active){
                throw new DomainException('Il carrello è già stato chiuso.');
            }

            $cart->load('items.variant');

            if ($cart->items->isEmpty()) {
                throw new DomainException('Il carrello è vuoto.');
            }

            $variants = ProductVariant::with('product')
                ->whereIn('id', $cart->items->pluck('variant.id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach($cart->items as $item) {
                $variant = $variants[$item->variant->id];

                if ($variant->stock < $item->quantity) {
                    throw new InsufficientStockException(
                        "Stock insufficiente per la variante {$variant->id}."
                    );
                }
            }

            // Coupon: lo rileggo con lock e ricontrollo la validità,
            // così due checkout simultanei non superano max_uses.
            $coupon = null;
            if ($cart->coupon_id) {
                $coupon = Coupon::whereKey($cart->coupon_id)->lockForUpdate()->first();

                if (!$coupon || !$coupon->isUsable()) {
                    $coupon = null;
                }
            }

            $totals = $this->cartService->totals($cart->fresh());

            $order = Order::create([
                'cart_id' => $cart->id,
                'status' => 'pending',
                'coupon_code' => $coupon?->code,
                'discount_cents' => $totals['discount_cents'],
                'net_cents'      => $totals['net_cents'],
                'vat_cents'      => $totals['vat_cents'],
                'total_cents'    => $totals['total_cents'],
            ]);

            foreach($cart->items as $item) {
                $variant = $variants[$item->variant->id];

                $order->items()->create([
                    'product_variant_id' => $variant->id,
                    'sku'                => $variant->sku,
                    'name'               => $variant->product->name,
                    'unit_price_cents'   => $variant->price_cents,
                    'quantity'           => $item->quantity,
                ]);

                $variant->decrement('stock', $item->quantity);
            }

            if($coupon) {
                $coupon->increment('used_count');
            }

            $cart->update(['active' => 0]);

            return $order;
        });
    }
}