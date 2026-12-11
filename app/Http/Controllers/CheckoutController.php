<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Services\CheckoutService;
use App\Services\PayPalService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __invoke(Request $request, CheckoutService $checkout, PayPalService $paypal): JsonResponse
    {
        $data = $request->validate([
            'cart_token' => ['required', 'string']
        ]);

        $cart = Cart::where('token', $data['cart_token'])->firstOrFail();

        try {
            $order = $checkout->checkout($cart);
        } catch (InsufficientStockException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // Fuori dalla transazione del checkout: nessun lock tenuto durante la chiamata esterna.
        $payment = $paypal->createPayment($order);

        return response()->json([
            'order_id'    => $order->id,
            'status'      => $order->status,
            'total_cents' => $order->total_cents,
            'approve_url' => $payment['approve_url'],
        ]);
    }
}
