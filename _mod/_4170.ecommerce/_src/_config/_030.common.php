<?php

    /**
     * server e profili ecommerce
     *
     *
     *
     *
     *
     *
     *
     *
     * @todo documentare
     *
     * @file
     *
     */

    // debug
    // print_r( $_REQUEST['__pagamenti__'] );
    // die( print_r( $_REQUEST['__carrello__'], true ) );

    // pagine di default
    $cf['ecommerce']['pages']['acquisto']		    = 'carrello';			                            // pagina di visualizzazione articoli aggiunti, gestisce anche l'aggiunta vera e propria
    $cf['ecommerce']['pages']['dettagli']		    = 'carrello';			                            // usare carrello_dettagli per two-step checkout
    $cf['ecommerce']['pages']['riepilogo']		    = 'carrello.riepilogo';		                        // gestisce i dettagli inserendoli nel carrello e prepara il pacchetto dati per il perfezionamento
    $cf['ecommerce']['pages']['esito']			    = 'carrello.esito';		                            // gestisce il perfezionamento dell'ordine e presenta il risultato all'utente
    $cf['ecommerce']['pages']['successo']			= 'carrello.successo';		                        // pagina di atterraggio per il pagamento avvenuto con successo presso provider esterni di pagamento
    $cf['ecommerce']['pages']['errore']			    = 'carrello.fallimento';		                    // pagina di atterraggio per gli errori dei provider esterni di pagamento

    // antispam del carrello
    // Con false ( default ) una richiesta priva di token reCAPTCHA passa: non è una prova di bot
    // e bloccarla interrompe gli acquisti veri che arrivano da form non protetti. Con true la
    // richiesta senza token viene respinta, ma SOLO se reCAPTCHA è configurato sul sito e solo
    // per gli utenti non abilitati a scrivere sui carrelli ( il gestionale resta sempre escluso ).
    // Da attivare unicamente dopo aver verificato nei log ( var/log/cart.err.* ) che le richieste
    // con status "token non ricevuto" siano sparite: lo snippet _inc/_recaptcha.carrello garantisce
    // il token su ogni form che spedisce campi __carrello__.
    $cf['ecommerce']['antispam']['richiedi_token']   = false;

    // configurazioni di default
    // NOTA i default per i campi del carrello sono in 035 commons

    // politica delle spese di spedizione: 'articolo' le calcola riga per riga ( modalita_spedizione per articolo,
    // prodotto, categoria o zona, a lotti ) e le somma al prezzo finale di ogni riga; 'ordine' le calcola una volta per
    // carrello, dalla modalita_spedizione della zona senza articolo, prodotto né categoria, in carrelli.costo_spedizione_*;
    // in tutti e due i casi i documenti del checkout le scrivono in una riga a parte
    $cf['ecommerce']['spedizione']                  = 'articolo';

    // listini che il sito può scegliere dalla richiesta ( codici o id ); tutti gli altri, come gli sconti e i coupon di
    // riga, solo chi ha il privilegio GESTIONE_ECOMMERCE ( vedi filtraRichiestaCarrello() )
    $cf['ecommerce']['listini']['dal_sito']         = array();

    // scelta automatica del listino per i carrelli del sito: il listino del cliente ( listini_clienti ), poi quello della
    // zona ( listini_zone ), poi il default ( vedi trovaListinoCarrello() ); spenta di default, prima di accenderla su un
    // deploy si controlla quali clienti hanno un listino assegnato
    $cf['ecommerce']['listini']['automatico']       = false;
    // $cf['ecommerce']['defaults']['cassa']['id_tipologia_documento']     = 8;                         // tipologia di documento da generare di default in cassa
    // $cf['ecommerce']['defaults']['cassa']['strategia_fatturazione']     = 'SINGOLA';                 // strategia di generazione dei documenti da usare di default in cassa

    // profilo di funzionamento per DEV
        $cf['ecommerce']['profiles'][ DEVELOPEMENT ]	= array(
        'fatturazione' => array(
            'merchant' => NULL,                                                                         // ID dell'anagrafica merchant (per l'emissione dei documenti)
            'magazzino' => NULL,                                                                        // ID del mastro dal quale scaricare la merce (per l'emissione dei documenti)
            'cassa' => NULL,                                                                            // ID del mastro sul quale caricare gli incassi (per l'emissione dei documenti)
            'documento' => NULL,                                                                        // ID della tipologia di documento di default (per l'emissione dei documenti)
            'strategia' => NULL                                                                         // strategia di fatturazione di default (per l'emissione dei documenti)
        ),
        'provider' => array(
            'contanti' => array(
                'id'            => 'contanti',                                                          // ID del provider per le tendine
                'available'     => true,                                                                // disponibilità del provider
                'modalita'      => 1,                                                                   // ID della modalità di pagamento (per l'emissione dei documenti)
                'action'        => 'carrello.checkout',                                                 // pagina per l'action del form di riepilogo
                'method'        => 'post',                                                              // metodo per il form di riepilogo
                'autosubmit'    => false,                                                               // autosubmit del modulo di riepilogo
                '__label__'     => 'contanti'                                                           // etichetta del provider per le tendine
            ),
            'contrassegno' => array(
                'id'            => 'contrassegno',                                                      // ID del provider per le tendine
                'available'     => true,                                                                // disponibilità del provider
                'modalita'      => 1,                                                                   // ID della modalità di pagamento (per l'emissione dei documenti)
                'action'        => 'carrello.checkout',                                                 // pagina per l'action del form di riepilogo
                'method'        => 'post',                                                              // metodo per il form di riepilogo
                'autosubmit'    => false,                                                               // autosubmit del modulo di riepilogo
                '__label__'     => 'contrassegno'                                                       // etichetta del provider per le tendine
            ),
            'bonifico' => array(
                'id'            => 'bonifico',                                                          // ID del provider per le tendine
                'available'     => true,                                                                // disponibilità del provider
                'modalita'      => 5,                                                                   // ID della modalità di pagamento (per l'emissione dei documenti)
                'action'        => 'carrello.checkout',                                                 // pagina per l'action del form di riepilogo
                'method'        => 'post',                                                              // metodo per il form di riepilogo
                'autosubmit'    => false,                                                               // autosubmit del modulo di riepilogo
                '__label__'     => 'bonifico anticipato'                                                // etichetta del provider per le tendine
            ),
            'nexi' => array(
                'id'            => 'nexi',                                                              // ID del provider per le tendine
                'available'     => true,                                                                // disponibilità del provider
                'modalita'      => 8,                                                                   // ID della modalità di pagamento (per l'emissione dei documenti)
                'key'           => NULL,                                                                // 
                'terminale'     => '93000086',                                                          //
                'api_key'       => '2e570a58-9914-477a-9ede-35baff23a376',                              // 
                'init_api'      => 'https://xpaysandbox.nexigroup.com/api/phoenix-0.0/psp/api/v1/orders/hpp', // API che restituisce i dettagli per il pagamento
                'order_api'     => 'https://xpaysandbox.nexigroup.com/api/phoenix-0.0/psp/api/v1/orders/', // API che restituisce i dettagli dell'ordine
                'method'        => 'post',                                                              // metodo per il form di riepilogo
                'autosubmit'    => false,                                                               // autosubmit del modulo di riepilogo
                'success'       => 'carrello.esito',                                                    // pagina di ritorno in caso di pagamento effettuato con successo
                'error'         => 'carrello',                                                          // pagina di ritorno in caso di interruzione della procedura di pagamento
                'listener'      => '_mod/_4170.ecommerce/_src/_api/_nexi.listener.php',                 // listener per la conferma di pagamento in background
                '__label__'     => 'Nexi'                                                               // etichetta del provider per le tendine
            ),
            'nexi-semplice' => array(
                'id'            => 'nexi-semplice',                                                              // ID del provider per le tendine
                'available'     => true,                                                                // disponibilità del provider
                'modalita'      => 8,                                                                   // ID della modalità di pagamento (per l'emissione dei documenti)
                'alias'         => 'ALIAS_WEB_00012722',                                                                // 
                'key'           => 'AKCFASZOH3OL7RZ3UHB08A69FL674CM9',                                                                // 
                'terminale'     => '97509395',                                                          //
                'action_url'    => 'https://int-ecommerce.nexi.it/ecomm/ecomm/DispatcherServlet',       // pagina per l'action del form di riepilogo
                'method'        => 'post',                                                              // metodo per il form di riepilogo
                'autosubmit'    => false,                                                               // autosubmit del modulo di riepilogo
                'success'       => 'carrello.esito',                                                    // pagina di ritorno in caso di pagamento effettuato con successo
                'error'         => 'carrello',                                                          // pagina di ritorno in caso di interruzione della procedura di pagamento
                'listener'      => '_mod/_4170.ecommerce/_src/_api/_nexi.listener.php',                 // listener per la conferma di pagamento in background
                '__label__'     => 'Nexi semplice'                                                               // etichetta del provider per le tendine
            ),
            'monetaweb' => array(
                'id'            => 'monetaweb',                                                         // ID del provider per le tendine
                'available'     => true,                                                                // disponibilità del provider
                'modalita'      => 8,                                                                   // ID della modalità di pagamento (per l'emissione dei documenti)
                // 'init_api'      => 'https://www.monetaonline.it/MPI2/servlet/PaymentInitHTTPServlet',   // API che restituisce orderId:paymentUrl
                // 'init_api'      => 'https://test.monetaonline.it/monetaweb/payment/2/xml',              // API che restituisce orderId:paymentUrl
                // 'init_api'      => 'https://217.220.17.40/payment/2/xml',                // API che restituisce orderId:paymentUrl
                // 'init_api'      => 'https://www.monetaonline.it/monetaweb/hosted/init/http',              // API che restituisce orderId:paymentUrl
                // 'init_api'      => 'https://stg-ta.nexigroup.com/monetaweb/payment/2/xml',              // API che restituisce orderId:paymentUrl
                'init_api'      => 'https://ngwecomm-stg.nexi.it/monetaweb/payment/2/xml',              // API che restituisce orderId:paymentUrl
                'merchant_id'   => '004400001',                                                                // ID del commerciante
                'term_id'       => '44000001',                                                                // ID del terminale
                'term_passwd'   => 'Password1',                                                                // password del terminale
                'ssl_verify'    => true,                                                                // verifica del certificato di init_api ( false solo in DEV/TEST )
                'success'       => 'carrello.esito',                                                    // pagina di ritorno in caso di pagamento effettuato con successo
                'error'         => 'carrello',                                                          // pagina di ritorno in caso di interruzione della procedura di pagamento
                'listener'      => '_mod/_4170.ecommerce/_src/_api/_monetaweb.listener.php',            // listener per la conferma di pagamento in background
                'method'        => 'post',                                                              // metodo per il form di riepilogo
                'autosubmit'    => false,                                                               // autosubmit del modulo di riepilogo
                '__label__'     => 'Monetaweb'                                                          // etichetta del provider per le tendine
            ),
            'paypal' => array(
                'id'            => 'paypal',                                                            // ID del provider per le tendine
                'available'     => true,                                                                // disponibilità del provider
                'modalita'      => 24,                                                                  // ID della modalità di pagamento (per l'emissione dei documenti)
                'business'      => NULL,                                                                // conto PayPal che riceve i pagamenti ( senza, il listener rifiuta ogni notifica )
                'action_url'    => 'https://www.sandbox.paypal.com/cgi-bin/webscr',                     // pagina per l'action del form di riepilogo
                'ipn_url'       => NULL,                                                                // verifica delle notifiche IPN ( NULL: si ricava da action_url, vedi paypalUrlVerifica() )
                'method'        => 'post',                                                              // metodo per il form di riepilogo
                'autosubmit'    => false,                                                               // autosubmit del modulo di riepilogo
                'return'        => 'carrello.esito',                                                    // pagina di ritorno in caso di pagamento completato con successo o fallito
                'cancel'        => 'carrello',                                                          // pagina di ritorno in caso di interruzione della procedura di pagamento
                'listener'      => '_mod/_4170.ecommerce/_src/_api/_paypal.listener.php',               // listener per la conferma di pagamento in background
                '__label__'     => 'PayPal'                                                             // etichetta del provider per le tendine
            ),
            'paypal-advanced' => array(
                'id'            => 'paypal-advanced',                                                   // ID del provider per le tendine
                'available'     => true,                                                                // disponibilità del provider
                'modalita'      => 24,                                                                  // ID della modalità di pagamento (per l'emissione dei documenti)
                'advanced'      => false,                                                               // impostare a true per consentire il pagamento con carta dal sito
                'business'      => NULL,                                                                // conto PayPal che riceve i pagamenti ( senza, il listener rifiuta ogni notifica )
                'client_id'     => NULL,                                                                // 
                'client_secret' => NULL,                                                                // 
                'auth_api'      => 'https://api-m.sandbox.paypal.com/v1/oauth2/token',                  // API alla quale richiedere l'Access Token
                'token_api'     => 'https://api-m.sandbox.paypal.com/v1/identity/generate-token',       // API alla quale richiedere il Client Token
                'order_api'     => 'https://api-m.sandbox.paypal.com/v2/checkout/orders',               // API alla quale richiedere l'Order ID
                'return'        => 'carrello.esito',                                                    // pagina di ritorno in caso di pagamento completato con successo o fallito
                'cancel'        => 'carrello',                                                          // pagina di ritorno in caso di interruzione della procedura di pagamento
                'error'         => 'carrello',                                                          // pagina di ritorno in caso di interruzione della procedura di pagamento
                '__label__'     => 'PayPal Advanced'                                                    // etichetta del provider per le tendine
            ),
            'buy-now' => array(
                'id'            => 'buy-now',                                                           // ID del provider per le tendine
                'available'     => true,                                                                // disponibilità del provider
                'modalita'      => 8,                                                                   // ID della modalità di pagamento (per l'emissione dei documenti)
                '__label__'     => 'Buy Now'                                                            // etichetta del provider per le tendine
            )
        )
    );

    // profili di funzionamento per TEST e STABLE
	$cf['ecommerce']['profiles'][ TESTING ]		    =
	$cf['ecommerce']['profiles'][ PRODUCTION ]	    =     array();

    /**
     * NOTA
     * nei parametri dei provider, per quanto riguarda le pagine di ritorno, si intende:
     * 
     * - return è una pagina neutra, che determina in base ai dati ricevuti se c'è stato un successo o un fallimento nel pagamento
     * - success è una pagina di successo nel pagamento
     * - error è una pagina di errore nel pagamento
     * - cancel è la pagina per l'annullamento del pagamento da parte dell'utente
     * 
     * per quanto riguarda la pagina action, nel caso dei provider esterni punta al provider stesso, altrimenti è la pagina di chiusura del
     * carrello per modalità di pagamento offline (contrassegno, bonifico, e simili) la cui macro si occupa della chiusura del carrello; la chiusura
     * del carrello viene fatta invece dai listener per le modalità di pagamento online (PayPal, Nexi e simili)
     * 
     */

    /**
     * NOTA SU NEXI
     * per avere i dati di test (alias, key, e numeri di carte fittizie) registrarsi su https://ecommerce.nexi.it/area-test
     * per i test con Nexi bisogna utilizzare un importo prefissato (vedi https://developer.nexi.it/it/servizio-ecommerce)
     * 
     * PROD https://xpay.nexigroup.com/api/phoenix-0.0/psp/api/v1/orders/hpp
     * TEST https://xpaysandbox.nexigroup.com/api/phoenix-0.0/psp/api/v1/orders/hpp
     * 
     * PROD https://xpay.nexigroup.com/api/phoenix-0.0/psp/api/v1/orders/{orderId}
     * TEST https://xpaysandbox.nexigroup.com/api/phoenix-0.0/psp/api/v1/orders/{orderId}
     * 
     * Anche Nexi come PayPal ha varie modalità di integrazione:
     * 
     * - form submission classica (https://ecommerce.nexi.it/specifiche-tecniche/codicebase/avviopagamento.html)
     * - hosted page con scambio dati API (https://developer.nexi.it/it/modalita-di-integrazione/hosted-payment-page)
     * 
     * Per la modalità integrazione semplice con form submission classica i dati sono:
     * 
     * PROD https://ecommerce.nexi.it/ecomm/ecomm/DispatcherServlet
     * TEST https://int-ecommerce.nexi.it/ecomm/ecomm/DispatcherServlet
     * 
     * vedi https://developer.nexi.it/it/area-test/introduzione
     * 
     * NOTA SU PAYPAL
     * per avere i dati di test (business e account clienti fittizi) registrarsi su https://developer.paypal.com/developer/accounts/
     * i dati sono nella pagina https://developer.paypal.com/developer/applications/
     * 
     * NOTA SU PAYPAL
     * l'URL delle API di produzione è https://api-m.paypal.com anziché https://api-m.sandbox.paypal.com
     * 
     * NOTA SU MONETAWEB
     * l'URL delle API di produzione è https://www.monetaonline.it/monetaweb/hosted/init/http
     * oppure https://www.monetaonline.it/monetaweb/payment/2/xml (verificare)
     * 
     * NOTA SU MONETAWEB
     * la chiamata a init_api verifica il certificato del server; se un ambiente di test del gateway ha un certificato
     * non valido, nel profilo DEVELOPEMENT o TESTING del deploy che lo usa si mette la chiave ssl_verify del provider
     * a false; in PRODUCTION la chiave si ignora (vedi monetawebGetPaymentDetails() in _src/_lib/_monetaweb.tools.php)
     * 
     * 
     */

    /**
     * link per il recupero del carrello
     * =================================
     * La scheda del carrello nel backend espone un link che consente di riaprire quel carrello sul sito
     * che lo ha generato: il link punta alla pagina del carrello e porta in querystring l'ID del carrello
     * e il suo timestamp di inserimento, che al runlevel 710 vengono usati per riprendere in sessione il
     * carrello abbandonato, più una firma HMAC dei due ( carrelloFirmaRecupero() ) calcolata con la chiave
     * $cf['auth']['jwt']['key']: il runlevel 710 riapre il carrello solo se la firma corrisponde e se il
     * carrello non è ancora stato pagato. Senza auth.jwt.secret nello shadow il link non viene esposto e
     * il recupero non è attivo.
     *
     * L'URL della pagina viene risolto in cascata:
     *
     * 1. dal metadato del carrello indicato in $cf['ecommerce']['recovery']['metadata'], quando presente:
     *    è la pagina esatta dalla quale il carrello è nato, quindi è la fonte più precisa e non richiede
     *    alcuna configurazione;
     * 2. dalla pagina configurata per il sito del carrello in $cf['ecommerce']['recovery']['pages'],
     *    montata sull'URL del sito nell'ambiente corrente ricavato da $cf['sites'].
     *
     * Se nessuna delle due strade produce un URL il link non viene esposto e la scheda riporta il motivo.
     * Si noti che la seconda strada funziona solo per i carrelli che hanno un sito associato: il campo
     * id_sito viene valorizzato in automatico per i carrelli creati dal front end (runlevel 750), mentre
     * per quelli creati dal backend va scelto nella scheda.
     *
     */

    // metadato del carrello che contiene l'URL della pagina di provenienza
    $cf['ecommerce']['recovery']['metadata']    = 'url_pagina';

    // pagina del carrello per sito, come path relativo alla radice del sito: id_sito => path
    $cf['ecommerce']['recovery']['pages']       = array();

    // nomi dei parametri di querystring letti al runlevel 710
    $cf['ecommerce']['recovery']['parameters']  = array(
        'cart'                                  => 'rc',
        'timestamp'                             => 'ti',
        'signature'                             => 'rf'
    );

    // campi di base del carrello
    // TODO aggiungere $cf['utm']['fields'] ai campi del carrello
    // TODO aggiungere campi per i coupon
    $cf['ecommerce']['fields']['carrello']      = array(
        'id'                                    => array( 'tipe' => 'int',      'default' => NULL ),
        // 'id_iva'                             => array( 'tipe' => 'int',      'default' => NULL ),
        'id_listino'                            => array( 'tipe' => 'int',      'default' => 1 ),
        'id_zona'                               => array( 'tipe' => 'int',      'default' => 1 ),
        'session'                               => array( 'type' => 'string',   'default' => NULL ),
        'destinatario_id_anagrafica'            => array( 'type' => 'string',   'default' => NULL ),
        'destinatario_id_tipologia_anagrafica'  => array( 'type' => 'string',   'default' => NULL ),
        'destinatario_id_account'               => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_id_anagrafica'            => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_id_tipologia_anagrafica'  => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_id_account'               => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_nome'                     => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_cognome'                  => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_denominazione'            => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_sdi'                      => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_pec'                      => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_codice_fiscale'           => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_partita_iva'              => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_indirizzo'                => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_cap'                      => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_citta'                    => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_id_provincia'             => array( 'tipe' => 'int',      'default' => NULL ),
        'intestazione_id_stato'                 => array( 'tipe' => 'int',      'default' => 1 ),
        'intestazione_telefono'                 => array( 'type' => 'string',   'default' => NULL ),
        'intestazione_mail'                     => array( 'type' => 'string',   'default' => NULL ),
        'provider_pagamento'                    => array( 'type' => 'string',   'default' => NULL ),
        'fatturazione_id_tipologia_documento'   => array( 'type' => 'string',   'default' => 8 ),
        'fatturazione_sezionale'                => array( 'type' => 'string',   'default' => 'E' ),
        'fatturazione_strategia'                => array( 'type' => 'string',   'default' => 'SINGOLA', 'values' => array( 'SINGOLA', 'MULTIPLA', NULL ) ),
        // 'spam_check'                            => array( 'type' => 'float',    'default' => NULL ),
        // 'spam_score'                            => array( 'tipe' => 'int',      'default' => NULL ),
        // 'note_fatturazione'                         => array( 'type' => 'string',   'default' => NULL ),
        'codice_coupon'                         => array( 'type' => 'string',   'default' => NULL ),
        'timestamp_checkout'                    => array( 'tipe' => 'int',      'default' => NULL ),
    );

    // TODO occhio la timestamp_checkout dev'essere modificabile solo se l'utente ha i privilegi giusti (aggiuntere un campo all'array?)

    // metadati del carrello accettati da __carrello__[__metadati__]
    // NOTA lo standard non ne accetta nessuno: ogni progetto dichiara i suoi nel custom, con la stessa forma degli altri
    // campi, e quelli non dichiarati vengono ignorati per non lasciar scrivere al visitatore righe arbitrarie in metadati
    $cf['ecommerce']['fields']['metadati']      = array(
    );

    // TODO aggiungere campi per i coupon id_coupon, coupon_percentuale e coupon_valore
    $cf['ecommerce']['fields']['articoli']      = array(
        'id'                            => array( 'tipe' => 'int',      'default' => NULL ),
        'id_articolo'                   => array( 'tipe' => 'string',   'default' => NULL ),
        'id_listino'                    => array( 'tipe' => 'int',      'default' => NULL ),
        'id_iva'                        => array( 'tipe' => 'int',      'default' => NULL ),
        'destinatario_id_anagrafica'    => array( 'type' => 'string',   'default' => NULL ),
        'id_mastro_provenienza'         => array( 'type' => 'int',      'default' => NULL ),
        'id_rinnovo'                    => array( 'type' => 'int',      'default' => NULL ),
        'id_progetto'                   => array( 'type' => 'string',   'default' => NULL ),
        'quantita'                      => array( 'tipe' => 'int',      'default' => NULL ),
        'id_coupon'                     => array( 'type' => 'int',      'default' => NULL ),
        'coupon_percentuale'            => array( 'tipe' => 'int',      'default' => NULL ),
        'coupon_valore'                 => array( 'tipe' => 'int',      'default' => NULL ),
        'sconto_percentuale'            => array( 'tipe' => 'int',      'default' => NULL ),
        'sconto_valore'                 => array( 'tipe' => 'int',      'default' => NULL ),
    );

    // TODO occhio le colonne degli sconti devono essere modificabili solo se l'utente ha i privilegi giusti (aggiuntere un campo all'array?)

    // TODO i database critici da tenere aggiornati per le tabelle del carrello sono gimbe DEV e PROD, glisweb master, northwall DEV e PROD, berni DEV, gmservizi DEV
