# Decisioni progettuali

## 1. Carrello nel DB, identificato da un token
Cosa: il carrello è salvato nel DB (tabelle carts e cart_items) ed è identificato da un token UUID casuale, che serve per identificare il carrello senza basarsi solo sul cart id.
Perché: l'endpoint /api/checkout non ha sessione né login, quindi il client manda il cart_token e il server ritrova il carrello. Il carrello resta valido tra richieste e dispositivi diversi. Essendo un UUID non è indovinabile: con l'id numerico (1, 2, 3...) chiunque potrebbe provare i numeri ed eseguire il checkout del carrello di un altro. L'id resta solo per le relazioni interne nel DB.
Alternativa scartata: carrello in sessione PHP, più semplice ma legato al browser e poco adatto a un'API.

## 2. Prezzi IVA inclusa, sconto sul lordo e poi scorporo
Cosa: i prezzi a catalogo sono IVA inclusa, in modo che il cliente paghi quello che vede. Il totale lordo delle righe viene scontato, e da quel totale scontato si scorporano IVA e netto.
Perché: in questo modo lo sconto si applica al totale che viene mostrato a carrello e, una volta applicato, si scorporano dal totale scontato IVA e netto. L'IVA si arrotonda una volta sola e il netto si ricava per differenza (totale meno IVA), così netto + IVA è sempre uguale al totale, senza scarti di un centesimo. L'aliquota è in config (shop.vat_rate) e gli importi sono in centesimi.

## 3. Coupon solo percentuale
Cosa: il coupon è in percentuale, si può impostare la data di scadenza e il massimo delle volte che può essere utilizzato. È valido solo se attivo, non scaduto e non esaurito (isUsable()). Alla creazione dell'ordine il codice viene salvato sull'ordine e used_count aumenta di 1.
Perché: per semplicità ho scelto di farlo solo in percentuale e si applica sul prezzo lordo, prima dello scorporo dell'IVA. La validità viene ricontrollata dentro la transazione, con il coupon bloccato, così due checkout simultanei non superano il massimo degli utilizzi.
Evoluzione possibile: coupon a valore fisso o uso ibrido di entrambe.

## 4. Snapshot dei dati nell'ordine
Cosa: alla creazione dell'ordine vengono copiate nelle righe di order_items SKU, nome e prezzo, mentre su orders il codice dell'eventuale coupon e sconto, totale, IVA e netto.
Perché: l'ordine riflette il momento in cui il prodotto è stato acquistato, così se prezzo o nome cambiano, lo storico resta corretto e il totale delle righe è sempre uguale al totale salvato dell'ordine (meno eventuale sconto).

## 5. Un solo ordine pending per carrello, con lock sul carrello
Cosa: se viene trovato un ordine pending con lo stesso cart_id viene riutilizzato, senza crearne un altro. Con il lock si protegge la duplicazione dello stesso carrello.
Perché: se ci fossero più click di uno stesso utente al checkout si rischierebbe di creare più ordini, andando così a scalare lo stock più volte. Con il lock la seconda richiesta aspetta il commit della prima, poi trova l'ordine già creato e lo restituisce. Inoltre il carrello viene chiuso (active = 0) dopo la creazione dell'ordine in modo che non possa essere modificato.
Alternativa scartata: per semplicità mi sono basato su cart_id e stato del carrello; l'alternativa poteva essere usare una Idempotency key unica generata dal cliente e salvata sull'ordine dopo ogni clic su paga; se arriva una seconda chiamata con la stessa chiave restituisce lo stesso ordine. Resta come evoluzione possibile.

## 6. Lock sulle varianti per lo stock
Cosa: prima di controllare lo stock, le varianti del carrello vengono rilette con lockForUpdate(), ordinate per id; poi lo stock si scala con decrement(). Il lock sulle varianti evita concorrenza sullo stesso prodotto tra carrelli diversi.
Perché: nel caso di ultimo pezzo sullo stock il lockForUpdate() sulle varianti evita che 2 carrelli contemporanei vadano ad acquistare lo stesso prodotto: il secondo checkout aspetta il commit del primo, poi legge lo stock già scalato e riceve un errore di stock insufficiente (409).

## 7. PayPal simulato e chiamato fuori dalla transazione
Cosa: PayPal è simulato con un servizio che restituisce un finto paypal_order_id e un URL di approvazione. Viene chiamato dal controller dopo il checkout, non dentro la transazione. Se l'ordine ha già un paypal_order_id viene riutilizzato.
Perché: dentro DB::transaction i lock su carrello e varianti restano attivi fino al commit, quindi se PayPal fosse lento gli altri checkout sulle stesse varianti rimarrebbero in coda fino al timeout. Chiamandolo dopo, la transazione si chiude subito e i lock vengono rilasciati. L'ordine pending con lo stock già scalato tiene la merce prenotata mentre si aspetta il pagamento. Riutilizzare il paypal_order_id evita di creare due pagamenti per lo stesso ordine.

## Limiti noti ed evoluzioni
- I coupon non sono legati a un cliente: il massimo degli utilizzi è globale e non si può limitare l'uso per singolo cliente. Evoluzione: collegare ordini e utenti e tracciare gli utilizzi in una tabella dedicata.
- Il coupon viene consumato (used_count) già alla creazione dell'ordine pending: se l'ordine non viene mai pagato, l'utilizzo risulta comunque conteggiato.
- Gli ordini pending non hanno scadenza, quindi non vengono annullati dopo un tot di tempo e tengono lo stock bloccato. Evoluzione: un job che annulla i pending scaduti.
- PayPal è solo un mock e non viene gestito nessun webhook. Nel caso di pagamento fallito o non andato a buon fine, l'ordine dovrebbe essere annullato, la merce tornare in stock e il carrello essere riaperto (active = 1): oggi questo flusso non c'è.
- Mancano i clienti collegati all'ordine.
- Il token è l'unica protezione del carrello: chi lo conosce può fare il checkout. Evoluzione: autenticazione.
