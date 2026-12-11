# Architettura

## Panoramica
Il progetto è la base di un piccolo ecommerce fatto con Laravel come framework, MySQL come database e utilizzando Sail/Docker.
Viene esposto un solo endpoint per creare un ordine di test, POST /api/checkout.

## Flusso di una richiesta
I vari step di una chiamata a /api/checkout:
1. route -> CheckoutController: valida il cart_token, cerca il carrello (404 se non esiste) e passa il carrello a CheckoutService. Trasforma gli errori del servizio in risposte HTTP: 409 se lo stock è insufficiente, 422 se il carrello è vuoto o chiuso.
2. CheckoutService::checkout() avvia la transazione a db, fa il lock sul carrello per evitare richieste doppie e, se esiste già un ordine pending per quel carrello, lo restituisce. Altrimenti controlla che il carrello sia aperto e non vuoto, fa il lock sulle varianti per gestire i carrelli concorrenti, controlla lo stock e l'eventuale coupon, crea l'ordine con le sue righe, scala lo stock, aggiorna used_count del coupon e chiude il carrello.
3. PayPalService::createPayment() viene chiamato dal controller dopo la fine della transazione. Restituisce paypal_order_id e URL di approvazione (vedi DECISIONS.md, punto 7).
4. risposta JSON con order_id, status, total_cents, approve_url.


## Servizi (app/Services)
- CartService -> aggiunge i prodotti al carrello (rifiutando i carrelli già chiusi), calcola i totali compresi IVA, netto ed eventuale sconto, tutto in centesimi.
- CheckoutService -> con il lock evita ordini doppi e problemi di stock nel caso di carrelli concorrenti, riutilizza l'ordine pending se richiamato, verifica lo stock, crea l'ordine e le relative righe, scala lo stock, gestisce l'eventuale coupon, disattiva il carrello.
- PayPalService -> genera il paypal_order_id e l'url per la successiva approvazione, riutilizza quello eventualmente già esistente.

## Modelli e tabelle
<!-- Una riga per modello: cosa rappresenta e con chi è in relazione.
     Cart, CartItem, Coupon, Product, ProductVariant, Order, OrderItem. -->

## Modelli e tabelle
- **Cart** (`carts`) -> il carrello, identificato da un token e chiuso dopo il checkout (`active`). Ha molte righe e un coupon opzionale.
- **CartItem** (`cart_items`) -> una riga per ogni variante del carrello con la sua quantità.
- **Coupon** (`coupons`) -> lo sconto in percentuale, con flag active, scadenza e massimo utilizzi.
- **Product** (`products`) -> il prodotto del catalogo (nome). Ha molte varianti.
- **ProductVariant** (`product_variants`) -> la variante vendibile, con SKU, prezzo e stock. Appartiene a un prodotto.
- **Order** (`orders`) -> l'ordine creato dal checkout, con stato, totali e coupon usato. Ha molte righe.
- **OrderItem** (`order_items`) -> una riga per ogni variante dell'ordine, con SKU, nome, prezzo e quantità copiati al momento dell'acquisto.

## Gestione degli errori
- `cart_token` mancante | 422 |
- Carrello inesistente | 404 |
- Carrello vuoto o già chiuso (`DomainException`) | 422 |
- Stock insufficiente (`InsufficientStockException`) | 409 |


## Dati di prova
Il seeder crea l'utente di prova, il catalogo (`ProductSeeder`) e un carrello demo
(`DemoCartSeeder`) con token fisso `11111111-1111-4111-8111-111111111111`, due righe e
il coupon `PROVA10` (10%).