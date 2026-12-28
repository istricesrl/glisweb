# modulo e-commerce del framework

> **nota** — capitolo travasato il 2026-09-08 dalla documentazione Doxygen `.dox`, ferma al
> 2024. I riferimenti sono stati verificati contro il codice e il database di oggi;
> dove il testo non e' stato riverificato riga per riga, va letto come una traccia da confermare,
> non come una descrizione garantita.


  Panoramica del modulo e-commerce del framework.

  introduzione
  ============

  tabelle
  -------

  gestione dei dati in ingresso
  -----------------------------
  Come già visto per il modulo contatti, anche il modulo e-commerce dovendo gestire dati provenienti dal front-end ha una propria controller
  specializzata. Questa controller, implementata nel file _mod/_4170.ecommerce/_src/_config/_750.controller.php, viene attivata dalla chiave
  __carrello__ e si occupa di gestire sia la testata che le righe del carrello.

  Prima di leggere __carrello__ la controller ripulisce la sessione da ciò che nel database non c'è più ( step 0, 0.1 e 0.2 ):
  il carrello già chiuso o cancellato ( dall'elenco dei carrelli o dalla pulizia di quelli abbandonati ) viene staccato
  dalla sessione, e le righe il cui rinnovo è stato cancellato vengono tolte dalla sessione e dal database, perché lo step 5
  le riscrive a ogni richiesta e fallirebbe sulle foreign key. Le righe con un pagamento incassato o documentato, o con un
  documento emesso, restano e perdono solo l'id_rinnovo. Le righe tolte sono elencate in $ct['etc']['rinnovi_cancellati']
  ( id_rinnovo e descrizione ), che il template può usare per avvisare l'operatore; ogni intervento finisce nel log cart
  a LOG_WARNING.

  Dallo step 2 allo step 9 la controller tiene un lock MySQL per sessione ( GET_LOCK, rilasciato dopo la copia di
  sicurezza dello step 9 ): con le sessioni su Redis PHP non serializza le richieste della stessa sessione, e due
  richieste identiche nello stesso secondo creavano o cancellavano il carrello a vicenda ( 1452 su carrelli_articoli ).
  Se il lock non arriva entro dieci secondi la richiesta prosegue lo stesso, con un LOG_WARNING nel log cart. Preso il
  lock, la controller riguarda se il carrello della sessione esiste ancora ( step 1.2 ): la sessione è quella letta
  all'inizio della richiesta, e nell'attesa una richiesta sorella può averlo cancellato; in quel caso lo stacca come lo
  step 0.1, tenendo intestazione, zona, listino e sito della richiesta. Se invece la sessione non ha un carrello ma a
  database ce n'è uno aperto con la sua session, l'ha creato una richiesta sorella arrivata prima al lock: la controller
  lo adotta ( step 1.3, caricato come il recupero dei carrelli abbandonati in _710.session.php ) e prosegue allo step 3,
  invece di cancellarlo e crearne uno nuovo; coi tocchi ripetuti dall'app i carrelli non si rincorrono più.

  il recupero dei carrelli abbandonati
  ====================================
  La scheda del carrello nel back end e il riepilogo del carrello espongono un link che riapre il carrello sul sito che
  l'ha generato: porta l'id del carrello, il suo timestamp di inserimento e una firma HMAC dei due ( parametri rc, ti
  e rf, configurabili in $cf['ecommerce']['recovery']['parameters'] ), calcolata da carrelloFirmaRecupero() con la
  chiave $cf['auth']['jwt']['key']. Il runlevel 710 ( _710.session.php ) riapre in sessione il carrello solo se la firma
  corrisponde e se non è ancora stato pagato, e lo rende di nuovo modificabile azzerandone timestamp_checkout. Senza
  auth.jwt.secret nello shadow il link non si compone e il recupero è spento. Test:
  _usr/_test/_tests/frontend/carrelloRecuperoCest.php.

  il flusso di acquisto
  =====================
  Il caso più comune di flusso di acquisto è quello che prevede l'aggiunta di prodotti al carrello, la conferma dei dati, la chiusura del carrello;
  tale chiusura può avvenire in diversi modi secondo la modalità di pagamento selezionata, e principalmente i casi qui sono due ovvero la chiusura
  diretta, utilizzata per modalità quali il contrassegno e il bonifico, e quella tramite provider di pagamento esterno, usata per PayPal, carte di
  credito, e simili. Esistono e-commerce semplificati in cui vari passaggi sono riassunti in uno solo ma in tutti i casi è al minimo presente una
  pagina per l'inserimento dei dati e una pagina di riepilogo che prepara la chiusura dell'ordine.

  Fra gli esempi del framework è presente una struttura elementare che riproduce questo schema, costituita dai file:

  - _usr/_examples/_mod/_4170.ecommerce/_acquisto.01.php che simula una pagina prodotto tramite la quale è possibile aggiungere un prodotto al carrello
  - _usr/_examples/_mod/_4170.ecommerce/_acquisto.02.php che simula la pagina di inserimento dati del carrello
  - _usr/_examples/_mod/_4170.ecommerce/_acquisto.03.php che simula la pagina di riepilogo del carrello che prepara la chiusura dell'ordine
  - _usr/_examples/_mod/_4170.ecommerce/_esito.php che simula la pagina di esito generico del pagamento, che deve capire se c'è stato un successo o un fallimento
  - _usr/_examples/_mod/_4170.ecommerce/_esito.ck.php che simula la pagina di chiusura diretta del carrello
  - _usr/_examples/_mod/_4170.ecommerce/_esito.php che simula la pagina di esito generico del pagamento

  Il processo standard si può quindi sintetizzare in uno schema:

                                                                                              +---------------------+
                                                                   +------------------------> |   pagina checkout   |
                                                                   |                          +---------------------+
                                                                   |
  +---------------------+    +---------------------+    +----------------------+    +------------------------+    +------------------+
  |   pagina prodotto   | -> |   pagina carrello   | -> |   pagina riepilogo   | -> |   provider pagamento   | -> |   pagina esito   |
  +---------------------+    +---------------------+    +----------------------+    +------------------------+    +------------------+
                                                                                                  |
                                                                                                  |      +-------------------------+
                                                                                                  +----> |   API esito pagamento   |
                                                                                                         +-------------------------+

  le pagine di prodotto
  ---------------------

  [...] lo step 01 del processo di acquisto.

  L'articolo si aggiunge con *__carrello__[__articolo__][id_articolo]*, che è l'id numerico dell'articolo. Un valore che
  non è un numero si prende per il codice ( *articoli.codice* ) e si traduce nell'id, per i link e i moduli scritti
  quando l'id dell'articolo era il codice ( prima del 02/03/2026 ); un codice che non esiste non aggiunge niente. Le
  righe del carrello in sessione hanno anche *codice_articolo*, che il template del carrello mostra al posto dell'id e
  che va ad Analytics come item_id.

  la pagina di inserimento dati del carrello
  ------------------------------------------

  [...] lo step 02 del processo di acquisto.

  [...] fra le altre cose, deve inviare allo step 03 la modalità da utilizzare per il pagamento tramite il campo __carrello__[provider_pagamento]. Il valore
  di questo campo dev'essere una delle chiavi dell'array $cf['ecommerce']['profiles'][<STATUS>]['provider']. La selezione del provider di acquisto può essere
  fatta ad esempio con una tendina:
```html
  <select id="carrelloProviderPagamento" name="__carrello__[provider_pagamento]">
    {% for provider,details in ecommerce.profile.provider %}
      <option value="{{ provider }}">{{ details.__label__ }}</option>
    {% endfor %}
```
  Oppure con dei pulsanti:
```html
  <input type="hidden" id="carrelloProviderPagamento" name="__carrello__[provider_pagamento]" value="">
  <script>
    function setProviderCheckAndSubmit( provider ) {
      var carrelloForm = document.getElementById('{{ form }}');
      document.getElementById('carrelloProviderPagamento').value = provider;
if( carrelloForm.checkValidity() ) {
	carrelloForm.submit();
} else {
          carrelloForm.reportValidity();
      } 
    }
  </script>
  {% for provider,details in ecommerce.profile.provider %}
  <button type="button" onclick="setProviderCheckAndSubmit('{{ provider }}');">{{ details.__label__ }}</button>
  {% endfor %}
```
  la pagina di riepilogo del carrello
  -----------------------------------

  [...] _mod/_4170.ecommerce/_src/_inc/_macro/_carrello.riepilogo.php

  [...] lo step 03 del processo di acquisto.

  [...] volendo saltare la pagina di riepilogo è possibile inserire un submit() del form all'onload della pagina direttamente nello schema Twig.

  [...] si noti che per PayPal Advanced Checkout non è possibile saltare la pagina di riepilogo, in quanto è necessario che l'utente inserisca i dati
  della carta di credito se lo desidera.

  la pagina di esito generico di pagamento
  ----------------------------------------

  [...] macro _mod/_4170.ecommerce/_src/_inc/_macro/_carrello.esito.php

  [...] visualizza un contenuto diverso secondo se rileva un successo o un fallimento nel pagamento
  [...] imposta la timestamp_checkout solo in caso di esito positivo (è comunque reimpostata dal listener)
  [...] non chiama le macro di successo (vengono chiamate dal listener)
  [...] scrive sul log del carrello

  la pagina di chiusura diretta del carrello
  ------------------------------------------

  [...] macro _mod/_4170.ecommerce/_src/_inc/_macro/_carrello.checkout.php

  [...] chiude solo i carrelli con un metodo di pagamento offline disponibile ( action carrello.checkout ) e non ancora pagati
  [...] imposta la timestamp_checkout
  [...] chiama le macro di successo
  [...] scrive sul log del carrello

  il carrello
  ===========

  struttura del carrello
  ----------------------

  calcolo del costo totale degli articoli
  ---------------------------------------

  [...] l'aliquota IVA applicata agli articoli dipende in prima istanza dall'aliquota IVA associata agli articoli stessi, e in subordine
  all'aliquota applicabile all'utente (ad es. utenti che beneficiano di esenzioni specifiche) oppure dal paese di spedizione degli articoli
  acquistati (ad es. spedizione all'estero).

  Il listino utilizzato per il calcolo dei prezzi è quello impostato nel carrello ( *carrelli.id_listino*, default 1, o quello della
  riga ). Con `$cf['ecommerce']['listini']['automatico']` acceso ( spento di default ) la controller lo sceglie a ogni richiesta che
  non ne porta uno scelto apposta, con trovaListinoCarrello(): il primo listino del cliente ( *listini_clienti*, per *ordine*,
  dell'anagrafica intestataria o di quella dell'account collegato ), poi il primo della zona del carrello ( *listini_zone* ), poi il
  default; i listini archiviati non si scelgono, e il cambio va nel log cart. Un listino scelto da un operatore nella scheda del
  carrello resta, perché la scheda lo manda a ogni salvataggio. Prima di accenderla su un deploy si controlla quali clienti hanno un
  listino assegnato. Fino al 2026-10-01 *listini_clienti* non si leggeva e il controllo per zona non scattava mai.

  Chi può cambiare listino, sconti e coupon di riga: filtraRichiestaCarrello() ( _src/_lib/_mysql.utils.add.php ), chiamata in testa
  alla controller, toglie dalla richiesta il listino del carrello e delle righe, lo sconto ( *sconto_percentuale*, *sconto_valore* ) e i
  coupon delle righe ( *id_coupon*, *coupon_percentuale*, *coupon_valore* ) quando chi la manda non ha il privilegio GESTIONE_ECOMMERCE,
  e lo scrive nel log cart. I listini che il sito può scegliere apposta ( per esempio un selettore privati / aziende ) si elencano, per
  codice o id, in `$cf['ecommerce']['listini']['dal_sito']`. Il codice coupon del carrello ( *codice_coupon* ) resta aperto a tutti:
  lo verifica verificaValiditaCoupon(). Fino al 2026-10-01 questi campi si accettavano da chiunque. L'id del coupon del carrello
  ( *id_coupon* a livello di carrello ) invece si toglie sempre a chi non ha il privilegio: il coupon del carrello si applica solo
  col codice, che la controller traduce in *coupon.id*. Fino al 2026-12-28 l'id si accettava dalla richiesta.

  Allo stesso modo si tolgono *id* e *session* del carrello, che decide la controller. *carrelli.session* è chiave unica e
  mysqlInsertRow() fa INSERT ... ON DUPLICATE KEY UPDATE: un carrello nuovo che nascesse con la session o l'id di un altro
  ne riscriverebbe la riga. Per questo il carrello nuovo nasce sempre senza id, e prima di scriverlo la controller toglie la
  session della richiesta dai carrelli vecchi; un carrello vecchio ancora aperto con la stessa session si cancella, uno già
  chiuso ( *timestamp_checkout* valorizzata ) si lascia com'è. Fino al 2026-10-12 un carrello nuovo poteva riscrivere o
  cancellare un carrello già pagato dallo stesso browser.

  Il prezzo di una riga lo calcola il motore di _mod/_4000.catalogo/_src/_lib/_mysql.tools.add.php. calcolaPrezzoArticolo() raccoglie i
  candidati sul listino: il prezzo del prodotto dell'articolo ( per la quantità del prodotto nel carrello ), quello dell'articolo ( per
  la sua quantità ) e, per ogni paniere di cui l'articolo fa parte ( *relazioni_articoli* con ruolo 6, quantità del paniere da
  contaQuantitaArticoliCarrello() ), il prezzo del paniere, il suo *sconto_articoli* e, se il paniere ha il metadato *conf_rif_sconto*,
  il prezzo dell'articolo sul listino di riferimento con quel codice; fra più panieri vale quello che dà il netto più basso. Vince il
  candidato positivo più basso e lo sconto del paniere scelto si applica al prezzo vincente. Ogni riga di *prezzi* vale per la data
  ( giorno di inizio e di fine compresi ) e per la quantità ( *qta_min* e *qta_max* compresi ), e una riga con il solo sconto non
  nasconde il prezzo. calcolaPrezzoNettoArticolo() ne restituisce il netto, calcolaPrezzoLordoArticolo() lo stesso netto con l'aliquota
  della riga vincente ( o dell'IVA della riga del carrello ), calcolaProvvigioneArticolo() la provvigione più bassa fra prodotto,
  articolo e panieri; le versioni ...Carrello() di _mysql.utils.add.php le chiamano con le quantità del carrello. I risultati stanno in
  memcache senza scadenza, con una chiave che porta la versione del motore: dopo una correzione dei prezzi va svuotata.

  Fino al 2026-10-01 il giorno di fine di un prezzo era escluso nel netto e ignorato nel lordo, vinceva l'ultimo paniere del ciclo
  invece del più conveniente, la query del listino di riferimento falliva sempre e il lordo aveva una copia sua del calcolo: netto e
  lordo potevano non corrispondere. Le correzioni vengono dal progetto berni; *qta_max* prima non si leggeva, e da allora una quantità
  oltre l'ultima fascia con *qta_max* torna al prezzo senza fascia.

  La quantità di una riga è un numero intero di pezzi, come la colonna *carrelli_articoli.quantita*: lo step 5 della controller
  riconduce la quantità richiesta all'intero inferiore ( e a zero se è negativa ) prima di calcolare il prezzo, e lo scrive nel log
  cart; sotto il pezzo intero la riga non entra a carrello, o ne esce. Fino al 2026-12-28 il prezzo si calcolava sulla quantità
  richiesta e il database la arrotondava, quindi prezzo e quantità della riga potevano non corrispondere.

  calcolo dei coupon
  ------------------
  Il cliente digita il codice del coupon nel campo *codice_coupon* del carrello. Nello step 6 di _src/_config/_750.controller.php
  il codice si cerca in *coupon.codice*, l'id trovato va in *carrelli.id_coupon* e il codice digitato resta in
  *carrelli.codice_coupon*, che il template rimostra; un codice vuoto toglie il coupon. verificaValiditaCoupon()
  ( _src/_lib/_mysql.utils.add.php ) controlla esistenza, date di validità, uso singolo per persona e articoli vincolati
  confrontando *carrelli.id_coupon* e *coupon_articoli.id_coupon* con l'id del coupon; un coupon respinto si toglie dal
  carrello e il motivo va in `$_SESSION['coupon']['errore']`. Fino al 2026-09-30 il codice digitato finiva direttamente in
  *id_coupon*, che dal 02/03/2026 è numerico: nessun coupon veniva mai trovato. I coupon per riga ( *carrelli_articoli.id_coupon* )
  e quelli dei pagamenti si scelgono da elenchi e usano già l'id.

  calcolo dei costi di spedizione
  -------------------------------
  La politica la sceglie `$cf['ecommerce']['spedizione']` ( _src/_config/_030.common.php del modulo ), perché ogni
  ecommerce fa pagare la spedizione a modo suo:

  - `'articolo'` ( il default ): il costo si calcola riga per riga con calcolaCostoSpedizioneNettoArticolo() e
    calcolaCostoSpedizioneLordoArticolo(), dalla riga di *modalita_spedizione* più specifica per la zona del carrello
    ( articolo, prodotto, categoria del prodotto, o la riga generica della zona ), moltiplicata per i lotti di
    *lotto_spedizione*; va in *carrelli_articoli.costo_spedizione_netto* e *costo_spedizione_lordo* e nel prezzo finale
    della riga;
  - `'ordine'`: le righe non hanno spedizione, e il costo si calcola una volta per carrello con
    calcolaCostoSpedizioneOrdine(), dalla riga generica della zona ( senza articolo, prodotto né categoria, senza lotti );
    va in *carrelli.costo_spedizione_netto* e *costo_spedizione_lordo* e si somma al prezzo finale del carrello dopo il
    coupon, che non si applica alla spedizione.

  Nei documenti che il checkout genera ( `_740.controller.php` e il checkout diretto di `_ecommerce.pagamento.php` ) le
  righe degli articoli hanno il prezzo senza spedizione, e la spedizione va in una riga a parte "spese di spedizione"
  ( aggiungiRigaSpedizioneDocumento(), col reparto dell'articolo per l'aliquota ): quella delle righe nel loro documento,
  quella dell'ordine nel primo documento. Gli importi che manda la cassa non si toccano. Fino al 2026-10-01 la spedizione
  stava dentro le righe degli articoli, e nel checkout diretto le righe nascevano a importo zero nella fatturazione
  SINGOLA e si scartavano nella MULTIPLA, perché leggevano colonne *importo_** che *carrelli_articoli* non ha.


  il checkout
  ===========
  Il checkout è propriamente la chiusura dell'ordine, che può essere contestuale al pagamento, ad esempio nei pagamenti online tramite
  Nexi, PayPal o simili, oppure precedente, nel caso si utilizzino sistemi di pagamento offline quali contrassegno, bonifico bancario o simili;
  in quest'ultimo caso, il pagamento andrà registrato manualmente una volta che sia effettivamente avvenuto.

  Il ruolo del checkout è quello di concludere le operazioni di ordine e liberare la sessione per l'apertura di un nuovo carrello; questo avviene
  nel file _src/_config/_710.session.php del modulo e-commerce. Una volta che la timestamp_checkout è stata valorizzata, l'ordine si considera
  inviato ed è possibile procedere con un nuovo ordine.

  Nel caso di pagamenti online quali PayPal, Nexi, eccetera, la timestamp_checkout è valorizzata nei rispettivi listener collocati nella cartella
  _src/_api/ del modulo e-commerce e, per maggiore sicurezza, nelle macro di pagina _src/_inc/_macro/_carrello.esito.php;
  nel caso invece dei pagamenti offline, la valorizzazione della timestamp_checkout è effettuata nella macro di pagina _src/_inc/_macro/_carrello.checkout.php.
  Dal 28/12/2026 quella macro legge dal database il metodo di pagamento del carrello e lo chiude solo se nel profilo il provider
  è disponibile e ha come action la pagina carrello.checkout, e se il carrello non risulta già pagato; negli altri casi scrive un
  warning nel log ecommerce e non chiama le controller post checkout. Un carrello da pagare online si chiude solo dal listener.
  Il motivo per cui nel caso dei pagamenti online la timestamp_checkout viene valorizzata nella macro di pagina oltre che nel listener è che può verificarsi
  un'apprezzabile latenza fra la chiusura dell'ordine, con relativo ritorno dell'utente al sito, e la chiamata in background al listener da parte del provider
  di pagamento. Per evitare che in questa finestra di tempo l'utente possa volontariamente o accidentalmente modificare il carrello, la timestamp_checkout
  viene valorizzata non appena l'utente stesso ritorna al sito, così da minimizzare il rischio di manomissioni o errori.

  il processo di pagamento
  ========================

  pagamento in contrassegno
  -------------------------

  pagamento tramite bonifico bancario
  -----------------------------------

  pagamento tramite PayPal Payments Standard
  ------------------------------------------
  Il pagamento tramite PayPal (tecnicamente PayPal Payments Standard tramite HTML form) avviene inviando un pacchetto dati POST all'endpoint PayPal
  predisposto alla gestione dei pagamenti, che si occuperà di interagire con l'utente per finalizzare la transazione. Una volta concluso con successo
  il pagamento, PayPal rimanderà l'utente sulla pagina del sito specificata fra i parametri del form, e in background effettuerà una chiamata all'API
  del sito predisposta per la gestione delle informazioni di conferma di PayPal (_src/_api/_paypal.listener.php), il cui compito è resistrare sul
  carrello l'avvenuto pagamento; per ulteriori dettagli si rimanda ai commenti al codice dell'API stessa.

  Il lavoro del framework relativamente a questa forma di pagamento si riassume quindi nella compilazione del form con i dati corretti (compito svolto
  dalla pagina di riepilogo del carrello), al suo invio a PayPal, e alla gestione delle informazioni di ritorno tramite l'API vista sopra.

  Verifica delle notifiche ( dal 28/12/2026 ). Il listener legge solo i campi in POST e, prima di toccare il carrello, rimanda la notifica a
  PayPal con cmd=_notify-validate: registra qualcosa solo se PayPal risponde VERIFIED. L'indirizzo della verifica lo ricava paypalUrlVerifica()
  da action_url ( www.sandbox.paypal.com diventa ipnpb.sandbox.paypal.com, www.paypal.com diventa ipnpb.paypal.com ), oppure lo si indica in
  ipn_url. Poi paypalControllaNotifica() ( _src/_lib/_ecommerce.tools.php ) controlla che il destinatario sia il conto configurato in
  business e, per i pagamenti completati, che valuta ed importo tornino con importoOrdineCarrello(); una notifica per un carrello già pagato
  riceve 200 e non scrive niente, così PayPal non la ritenta. Le notifiche rifiutate ricevono 403 e finiscono nel log paypal. Senza business
  configurato il listener rifiuta ogni notifica: chi usa PayPal Payments Standard deve impostarlo in src/config.json. Il test è
  _usr/_test/_tests/frontend/paypalListenerCest.php del modulo; durante i test il postback va al finto REST ( _src/_config/_590.rest.php ).

  pagamento tramite PayPal Advanced Checkout
  ------------------------------------------
  Il pagamento tramite PayPal Advanced Checkout avviene tramite alcuni passaggi, più complessi rispetto a quanto visto per PayPal Payments Standard;
  vengono effettuati diversi scambi dati fra il sito e PayPal durante il flusso di pagamento, ed è importante comprenderli per poter gestire correttamente
  l'integrazione. Innanzitutto ci si sinceri di aver correttamente inserito i dati per la connessione a PayPal nel file src/config.json:
```json
  "ecommerce": {
    "profiles": {
      "DEV": {
        "provider": {
        "paypal-advanced": {
          "advanced": true,
          "business": "BUSINESS_ID",
          "client_id": "CLIENT_ID",
          "client_secret": "CLIENT_SECRET"
          }
        }
      }
    }
  }
```
  Per procurarsi i dati necessari occorre creare un account sviluppatore su PayPal (vedi https://developer.paypal.com/dashboard/). Per abilitare i pagamenti
  avanzati, sempre dalla dashboard sviluppatore selezionare il nome dell'app che si intende usare per il sito, andare su "Features > Accept payments"
  dopodiché spuntare "Advanced Credit and Debit Card Payments" e salvare le modifiche.

  L'integrazione con PayPal Advanced Checkout avviene da un punto di vista pratico tutta a livello di step 03 (riepilogo), in quanto la macro di questa pagina
  in combinazione con il codice HTML e JavaScript del front-end svolgono tutte le attività necessarie.

  [...] il form seguente in base alla presenza del token di connessione a PayPal o meno:
```html
  {% if etc.client_token %}
  <!-- PAGAMENTO TRAMITE PAYPAL STANDARD O ADVANCED CHECKOUT -->

  <!-- variabile per l'URL di ritorno -->
  {% if ecommerce.profile.provider['paypal-advanced'].return_url %}
  <script> var return_url = "{{ ecommerce.profile.provider['paypal-advanced'].return_url }}";</script>
  {% endif %}

  <!-- inclusione dello script di PayPal -->
  <script src="https://www.paypal.com/sdk/js?components=buttons,hosted-fields&amp;currency=EUR&amp;disable-funding=sofort,mybank&amp;client-id={{ ecommerce.profile.provider['paypal-advanced'].client_id }}" data-client-token="{{ etc.client_token }}"></script>

  <!-- div per la creazione del bottone PayPal Standard Checkout e Advanced Checkout --> 
  <div id="paypal-button-container" class="paypal-button-container"></div>

  <!-- form per il pagamento tramite PayPal Advanced Checkout -->
  {% if ecommerce.profile.provider['paypal-advanced'].advanced %}
  <style>
    div.card_field {
      height: 1em;
      margin-bottom: .5em;
    }
  </style>
  <div class="card_container">
      <form id="card-form">
          <label for="card-number">Card Number</label>
          <div id="card-number" class="card_field"></div>
      <div>
          <label for="expiration-date">Expiration Date</label>
          <div id="expiration-date" class="card_field"></div>
      </div>
      <div>
          <label for="cvv">CVV</label>
          <div id="cvv" class="card_field"></div>
      </div>
      <div>
          <label for="card-holder-name">Name on Card</label>
          <input type="text" id="card-holder-name" name="card-holder-name" autocomplete="off" placeholder="card holder name"/>
      </div>
      <div>
          <label for="card-billing-address-street">Billing Address</label>
          <input type="text" id="card-billing-address-street" name="card-billing-address-street" autocomplete="off" placeholder="street address"/>
      </div>
      <div>
          <label for="card-billing-address-unit">&nbsp;</label>
          <input type="text" id="card-billing-address-unit" name="card-billing-address-unit" autocomplete="off" placeholder="unit"/>
      </div>
      <div>
          <label for="card-billing-address-city">&nbsp;</label>
          <input type="text" id="card-billing-address-city" name="card-billing-address-city" autocomplete="off" placeholder="city"/>
      </div>
      <div>
          <label for="card-billing-address-state">&nbsp;</label>
          <input type="text" id="card-billing-address-state" name="card-billing-address-state" autocomplete="off" placeholder="state"/>
      </div>
      <div>
          <label for="card-billing-address-zip">&nbsp;</label>
          <input type="text" id="card-billing-address-zip" name="card-billing-address-zip" autocomplete="off" placeholder="zip / postal code"/>
      </div>
      <div>
          <label for="card-billing-address-country">&nbsp;</label>
          <input type="text" id="card-billing-address-country" name="card-billing-address-country" autocomplete="off" placeholder="country code" />
      </div>
      <button value="submit" id="submit" class="btn">Pay</button>
      </form>
  </div>
  {% endif %}

  {% elseif etc.meta.action and etc.meta.method %}
  <!-- PAGAMENTO TRAMITE PAYPAL PAYMENTS STANDARD, NEXI, E SIMILI -->

  <!-- form per il pagamento -->
  <form action="{{ etc.meta.action }}" method="{{ etc.meta.method }}">
    {% for field, value in etc.fields %}
    <input type="hidden" name="{{ field }}" value="{{ value }}" />
    {% endfor %}
    <button type="submit">PAGA</button>
  </form>

  {% endif %}
```
  [...] le attività del back-end della pagina di riepilogo sono:

  - la creazione del token di connessione a PayPal [...]

  Il processo per il pagamento con PayPal Advanced Checkout si può quindi sintetizzare in uno schema:

  +---------------------+    +---------------------+    +----------------------+    +------------------------+    +------------------+
  |   pagina prodotto   | -> |   pagina carrello   | -> |   pagina riepilogo   | -> |   provider pagamento   | -> |   pagina esito   |
  +---------------------+    +---------------------+    +----------------------+    +------------------------+    +------------------+
                                                                                                  |
                                                                                                  |      +-------------------------+
                                                                                                  +----> |   API esito pagamento   |
                                                                                                         +-------------------------+

  Importo dell'ordine e verifica alla cattura ( dal 05/11/2026 ). L'API dell'ordine ( _src/_api/_paypal.advanced.order.php ) manda a
  PayPal quello che il carrello vale nel database, cioè importoOrdineCarrello() ( _src/_lib/_mysql.tools.add.php ): somma delle righe di
  carrelli_articoli, meno il coupon, più la spedizione d'ordine; non più la testata in sessione. La cifra va in carrelli.importo_pagamento
  insieme a ordine_pagamento. L'API di cattura ( _src/_api/_paypal.advanced.capture.php ), prima di chiamare PayPal, rifà il conto con
  verificaImportoOrdineCarrello(): se il carrello non vale più l'importo dell'ordine ( una riga entrata o cancellata fuori sessione, uno
  sconto ricalcolato ), o se l'ordine non è quello del carrello, non cattura e risponde con un errore; l'ordine resta approvato e scade, e
  chi paga lo rifà sul carrello di adesso. Così PayPal incassa sempre quello che i post-hook registrano dalle righe. Il test è
  _usr/_test/_tests/backend/paypalOrdineImportoRigheCest.php del modulo.

  pagamento tramite Nexi
  ----------------------

  [...] vedi https://ecommerce.nexi.it/sviluppatori

  [...] Nexi si comporta come PayPal per esito e annullamento (vedi https://ecommerce.nexi.it/specifiche-tecniche/codicebase.html)

  pagamento tramite Soisy
  -----------------------

  [...] vedi https://www.soisy.it/integrazione/api-ordine-crea/

  pagamento tramite Satispay
  --------------------------

  [...] vedi anche https://developers.satispay.com/docs/welcome

  pagamento tramite Monetaweb

  note sull'implementazione di nuove forme di pagamento
  -----------------------------------------------------

  [...] aggiungere un elemento all'array delle forme di pagamento in _mod/_4170.ecommerce/_src/_config/_030.common.php

  [...] implementare le logiche necessarie in _mod/_4170.ecommerce/_src/_inc/_macro/_carrello.riepilogo.php

  [...] creare i listener necessari in _mod/_4170.ecommerce/_src/_api/

  [...] se necessario aggiungere un ramo in _mod/_4170.ecommerce/_src/_inc/_macro/_carrello.esito.php

  la gestione dei carrelli nel back end
  =====================================

  la vista dei carrelli
  ---------------------
  La vista ( pagina *carrelli.view*, macro _mod/_4170.ecommerce/_src/_inc/_macro/_carrelli.view.php ) mostra per ogni carrello il
  cliente ( *cliente_nome*, *cliente_cognome*, *cliente_mail* di carrelli_view, cioè l'intestatario o, se manca, il destinatario ),
  le date di inserimento, conferma, pagamento ed evasione, l'esito del pagamento ( *status_pagamento* ), il totale e il sito, ed è
  ordinata dal carrello più recente. I filtri di default mostrano solo i carrelli confermati e non ancora evasi.

  Un deploy che vuole altri filtri di default, o altre colonne, copia la macro in mod/4170.ecommerce/src/inc/macro/carrelli.view.alt.php
  e la modifica: la versione .alt.php viene eseguita al posto dello standard, che quindi non gira due volte. Le linguette della vista
  e della scheda si cambiano dal file delle pagine del deploy, reimpostando $p['carrelli.view']['etc']['tabs'] e
  $p['carrelli.form']['etc']['tabs'].

  la scheda del carrello
  ----------------------
  La scheda ( pagina *carrelli.form*, template _mod/_4170.ecommerce/_src/_templates/_athena/carrelli.form.html ) mostra, oltre ai
  dati anagrafici e di contatto, quelli che il front end raccoglie: codice fiscale, partita IVA, PEC e codice SDI dell'intestatario,
  codice fiscale, partita IVA, data e luogo di nascita del destinatario, comune e stato di entrambi, e il coupon applicato. I metadati
  del carrello stanno nella sezione *dati aggiuntivi*.

  Il template deve usare solo colonne della tabella carrelli: un campo che non c'è fa fallire con l'errore 1054 l'intero salvataggio,
  in silenzio. Fino al 2026-10-19 la scheda mostrava *note_pagamento*, che è una colonna di pagamenti, e nessun salvataggio andava a buon
  fine; le note di fatturazione, che il front end raccoglie, sono un metadato e non una colonna.

  correlazioni fra il modulo e-commerce e gli altri moduli
  ========================================================

  correlazione con il modulo 0530.crediti
  ---------------------------------------

  correlazione con il modulo 3500.risorse
  ---------------------------------------

  [...] affinché un articolo metta una data risorsa in disponibilità dell'account che effettua l'acquisto, è necessario specificare i metadati:
  - risorse|acquisto per indicare l'ID della risorsa da mettere disponibile all'account che ha effettuato l'acquisto
  - se_login per indicare che è necessario aver effettuato il login per completare l'acquisto (diversamente non sarebbe possibile associare la risorsa)

  correlazione con il modulo 0920.corsi
  -------------------------------------

  [...] 

  correlazione con il modulo 0400.documenti
  -----------------------------------------

  [...] affinché un articolo incrementi il numero di crediti SAAS dell'account che effettua l'acquisto, è necessario specificare i metadati:
  - crediti|incremento per indicare il numero di crediti da incrementare
  - crediti|mastro per indicare l'ID del mastro su cui incrementare i crediti
  - se_login per indicare che è necessario aver effettuato il login per completare l'acquisto (diversamente non sarebbe possibile attribuire i crediti)

  personalizzazione dell'aspetto dell'e-commerce
  ==============================================

  note sul template Lydia
  -----------------------

  personalizzazione delle pagine del carrello specifica per sito
  --------------------------------------------------------------
```json
  "sites": {
    "1": {
      [...]
      "contents": {
        "pages": {
          "carrello_successo": {
            "template": "path/per/il/template/",
            "schema": "schema.custom.html",
            "theme": "tema.custom.css"
          },
          [...]
        }
      },
      [...]
    }
  }
```
  tracciatura delle conversioni
  =============================

  [...] https://developers.google.com/analytics/devguides/collection/protocol/v1/parameters#ecomm
  [...] https://developers.google.com/analytics/devguides/collection/protocol/ga4/reference/events#purchase

  domande frequenti
  =================

  In questa sezione sono state radunate le domande poste più di frequente sul modulo e-commerce.

  come posso emettere automaticamente una fattura quando un carrello viene pagato?
  --------------------------------------------------------------------------------

  [...] creare una controller custom in mod/0400.documenti/src/inc/controllers/checkout.finally.success.php e inserire lì le logiche necessarie alla creazione
  e all'invio della fattura.
