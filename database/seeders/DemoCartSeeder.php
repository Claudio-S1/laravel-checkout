<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoCartSeeder extends Seeder
{
    public const TOKEN = '11111111-1111-4111-8111-111111111111';

    public function run(CartService $cartService): void
    {
        $coupon = Coupon::firstOrCreate(
            ['code' => 'PROVA10'],
            ['percent' => 10]
        );

        $cart = Cart::firstOrCreate(['token' => self::TOKEN]);

        if($cart->wasRecentlyCreated) {
            $variants = ProductVariant::orderBy('id')->take(2)->get();

            foreach ($variants as $index => $variant) {
                $cartService->addItem($cart, $variant, $index + 1);
            }

            $cart->coupon()->associate($coupon)->save();
        }
    }
}
