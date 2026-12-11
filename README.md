# Mini checkout con Laravel

Checkout per un piccolo ecommerce: carrello nel DB, IVA scorporata, coupon
percentuale, controllo stock, ordine `pending` e redirect a PayPal (simulato).


## Avvio

Serve Docker. Composer è opzionale (vedi sotto).

```bash
git clone https://github.com/Claudio-S1/laravel-checkout.git
cd laravel-checkout
cp .env.example .env
composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate:fresh --seed
```

Senza Composer in locale, sostituisci `composer install` con:

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install --ignore-platform-reqs
```


L'app risponde su `http://localhost:8080`.
Il seeder crea il catalogo e un carrello demo con il coupon `PROVA10` (10%).

## Provare il checkout

```bash
curl -X POST http://localhost:8080/api/checkout \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"cart_token": "11111111-1111-4111-8111-111111111111"}'
```

Risposta: `order_id`, `status`, `total_cents` e `approve_url` (PayPal mock).

Esempio di risposta:

```json
{
  "order_id": 1,
  "status": "pending",
  "total_cents": 5373,
  "approve_url": "https://www.sandbox.paypal.com/checkoutnow?token=MOCK-CTYLV3UXJG4I"
}
```


| Codice | Significato |
|--------|-------------|
| 200 | Ordine creato (o già esistente per quel carrello) |
| 404 | Carrello non trovato |
| 409 | Stock insufficiente |
| 422 | Carrello vuoto o dati mancanti |

Ripetere la chiamata restituisce lo stesso ordine, senza duplicarlo.
Per ripartire da zero: `./vendor/bin/sail artisan migrate:fresh --seed`.

## Note

- Importi in centesimi, prezzi IVA inclusa.
- PayPal è simulato (`PayPalService`).