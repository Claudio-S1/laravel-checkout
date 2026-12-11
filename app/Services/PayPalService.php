<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PayPalService
{
    /**
     * Mock: simula la creazione di un ordine PayPal e restituisce
     * id e URL di redirect, con la stessa forma di una risposta vera.
     */
    public function createPayment(Order $order): array
    {
        return DB::transaction(function() use ($order) {
            // Lock sull'ordine: due richieste simultanee non creano
            // due pagamenti PayPal per lo stesso ordine.
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if(!$order->paypal_order_id) {
                $order->paypal_order_id = 'MOCK-'.Str::upper(Str::random(12));
                $order->save();
            }

            return [
                'paypal_order_id' => $order->paypal_order_id,
                'approve_url' => $this->approveUrl($order->paypal_order_id),
            ];
        });
    }

    private function approveUrl(string $paypalOrderId): string
    {
        return 'https://www.sandbox.paypal.com/checkoutnow?token='.$paypalOrderId;
    }
}