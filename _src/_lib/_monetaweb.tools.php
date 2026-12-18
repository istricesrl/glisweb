<?php

    /**
     * libreria per i pagamenti con il gateway MonetaWeb
     *
     * Questa libreria contiene la funzione con cui il framework avvia un pagamento sul gateway MonetaWeb ( Nexi, già
     * Setefi ): chiede al gateway un PaymentID e l'URL della pagina di pagamento ospitata, sulla quale poi si manda
     * l'utente a inserire la carta.
     *
     * introduzione
     * ============
     * Il funzionamento di Monetaweb è appena più complicato di quello di Nexi o PayPal classico: al checkout il server
     * fa una chiamata a Monetaweb per ottenere un ID di pagamento e un URL, poi dalla pagina di riepilogo l'utente viene
     * mandato a quell'URL con l'ID di pagamento in querystring. Il pagamento vero e proprio lo registra il listener, che
     * Monetaweb chiama in background a transazione conclusa. Questa libreria si occupa solo del primo passo; il resto
     * del flusso sta nel modulo `_mod/_4170.ecommerce/`, ed è descritto qui sotto perché senza di esso la funzione
     * non si capisce.
     *
     * configurazione
     * --------------
     * La funzione non legge la configurazione da sola: riceve dal chiamante, nel parametro $k, il profilo del provider
     * monetaweb, cioè $cf['ecommerce']['profile']['provider']['monetaweb']. Il profilo corrente è un riferimento a
     * $cf['ecommerce']['profiles'][ $cf['site']['status'] ] ( runlevel `_mod/_4170.ecommerce/_src/_config/_035.common.php` );
     * i default sono dichiarati in `_mod/_4170.ecommerce/_src/_config/_030.common.php` e si sovrascrivono dai file di
     * configurazione del deploy sotto la chiave ecommerce ( `src/config.yaml` / `src/config.json` ), con le credenziali
     * del terminale nel file shadow corrispondente ( `src/shadow.yaml` / `src/shadow.json` ). Le chiavi lette sono:
     *
     * chiave           | dettagli
     * -----------------|-----------------------------------------------------------------------
     * init_api         | l'endpoint XML del gateway a cui si fa la POST di inizializzazione
     * term_id          | l'ID del terminale ( parametro id della chiamata )
     * term_passwd      | la password del terminale ( parametro password ), da tenere nello shadow
     * merchant_id      | l'identificativo dell'esercente, mandato come tenantId
     * ssl_verify       | false per non verificare il certificato di init_api, ignorata in PRODUCTION
     * error_url        | l'URL di ritorno in caso di annullamento o errore ( recoveryUrl ), risolto dal chiamante
     * listener_url     | l'URL del listener ( responseToMerchantUrl ), risolto dal chiamante
     *
     * Le chiavi error_url e listener_url non stanno nella configurazione: il chiamante le ricava dalle chiavi error
     * ( id della pagina ) e listener ( percorso dell'API ) del profilo prima di chiamare la funzione. Del carrello passato
     * in $c servono solo id e prezzo_lordo_finale.
     *
     * flusso di pagamento
     * -------------------
     * Il pagamento con Monetaweb si svolge in quattro passi:
     *
     * -# inizializzazione: alla pagina di riepilogo del carrello la macro
     *    `_mod/_4170.ecommerce/_src/_inc/_macro/_carrello.riepilogo.php` risolve success_url ed error_url dalle pagine
     *    indicate in success ( carrello.esito ) ed error ( carrello ), costruisce listener_url come $cf['site']['url']
     *    seguito dal percorso in listener ( `_mod/_4170.ecommerce/_src/_api/_monetaweb.listener.php` ) e chiama
     *    monetawebGetPaymentDetails(); la funzione fa la POST initialize a init_api e restituisce paymentid,
     *    hostedpageurl, securitytoken e il redirecturl già montato;
     * -# redirect: la macro mette redirecturl ( hostedpageurl?PaymentID=paymentid ) come action del form di riepilogo,
     *    e l'utente viene mandato sulla pagina ospitata dal gateway; se redirecturl manca l'action resta vuota, il
     *    template mostra l'errore pagamento_non_disponibile e la cosa finisce nel log monetaweb. Dalla cassa del back
     *    end lo stesso passo lo fa l'API `_mod/_4170.ecommerce/_src/_api/_cassa.monetaweb.init.php`, che restituisce
     *    redirecturl in JSON e usa come error_url la pagina della cassa da cui l'operatore è partito;
     * -# notifica: a transazione conclusa Monetaweb fa una POST a listener_url ( responseToMerchantUrl ); il listener
     *    ritrova il carrello da merchantorderid, scrive esito, codice di autorizzazione e PaymentID nel carrello e
     *    include le controller `_checkout.finally.success.php` o `_checkout.finally.failure.php` a seconda del
     *    responsecode ( 00 e 000 sono i pagamenti riusciti ); come risposta stampa l'URL a cui il gateway deve
     *    rimandare l'utente, cioè la pagina success con ?PaymentID=<id del carrello>;
     * -# esito: la macro `_mod/_4170.ecommerce/_src/_inc/_macro/_carrello.esito.php`, quando trova PaymentID in
     *    querystring, rilegge il carrello con quell'id e considera riuscito il pagamento se status_pagamento è
     *    APPROVED, CAPTURED o EXECUTED. Se l'utente annulla sulla pagina del gateway, Monetaweb lo rimanda a error_url
     *    ( recoveryUrl ).
     *
     * URL usati, in sintesi: init_api ( chiamata server-server di inizializzazione ), hostedpageurl ( pagina del gateway
     * su cui va l'utente ), listener_url ( notifica server-server ), error_url ( ritorno in caso di annullamento ) e la
     * pagina success, che non si passa al gateway ma la restituisce il listener nella sua risposta. Il success_url che la
     * macro di riepilogo calcola non viene usato da questa funzione.
     *
     * NOTA nella funzione restano commentate due versioni precedenti dei parametri ( il vecchio protocollo HTTP con
     * action, amt, trackid, udf1 e l'esempio della documentazione Nexi ): sono storia e non vanno riattivate.
     *
     * ambiente di test
     * ----------------
     * Per i pagamenti standard il sistema simula una richiesta di autorizzazione senza verificare la data scadenza e il cvv;
     * l’esito della transazione viene determinato sulla base dell’importo valorizzato:
     * 
     * - se importo = 9999 -> transazione negata
     * - se importo <> 9999 -> transazione autorizzata
     * 
     * Per i pagamenti ricorrenti e per l'utilizzo di MonetaWallet, il sistema effettua una richiesta di autorizzazione in
     * ambiente di test verificando tutti i dati carta.
     * 
     * Il nome titolare carta può essere qualsiasi.
     * 
     * Nell'ottica di garantire una maggiore segregazione tra gli ambienti di TEST e PRODUZIONE, l'ambiente di TEST accetta
     * solo il set di carte di credito sotto riportate. Tutte le altre carte riceveranno l'esito NOT APPROVED con response
     * code 111 – Numero Carta non Valido.
     * 
     * circuito     | numero carta              | data scadenza | CVV   | verifica 3Ds      | password 3Ds      | esito
     * -------------|---------------------------|---------------|-------|-------------------|-------------------|------------
     * VISA         | 4830540099991310          | 01/2016       | 557   | ENROLLED          | valid             | OK
     * VISA         | 4830540099991294          | 01/2016       | 952   | ENROLLED          | valid             | OK
     * VISA         | 4943319600654566          | 02/2016       | 904   | NOT ENROLLED      |                   | OK
     * VISA         | 4943319600664524          | 02/2016       | 714   | NOT ENROLLED      |                   | OK
     * MC           | 5533890199999896          | 02/2018       | 670   | ENROLLED          | valid             | OK
     * MC           | 5398320199991093          | 01/2017       | 295   | ENROLLED          | valid             | OK
     * MC           | 5533890199999870          | 02/2018       | 145   | ENROLLED          | valid             | OK
     * MC           | 5209569603682990          | 02/2016       | 411   | NOT ENROLLED      |                   | OK
     * AMEX         | 375200000000003           | 12/2018       | 5861  | NOT SUPPORTED     |                   | OK
     * DINERS       | 36961903000009            | 11/2018       | 553   | NOT SUPPORTED     |                   | OK
     * 
     * Queste carte sono testate nel 2025:
     * 
     * CIRCUITO	NUMERO CARTA	DATA SCADENZA	CVV	VERIFICA 3D SECURE	CODICE PIN/OTP SMS
     * VISA	4349942499990906	12/30	034	ENROLLED	ok
     * MC	5398322499900998	12/30	234	ENROLLED	ok
     * 
     * vedi https://developer.nexi.it/it/Area-di-Test/Carte-di-Credito
     * vedi https://developer.nexi.it/it/Area-di-Test/area-test
     * vedi https://developer.nexi.it/it/gateway-di-pagamento-e-commerce/specifiche-di-utilizzo-del-servizio
     * 
     * Url di produzione	https://xpay.nexigroup.com/monetaweb/payment/2/xml
     * Url di test	https://stg-ta.nexigroup.com/monetaweb/payment/2/xml
     * 
     * 
     * TODO nella libreria tools di ogni metodo di pagamento bisognerebbe riportare la spiegazione di come funziona
     * quello specifico metodo di pagamento, questo andrebbe fatto per tutti i metodi
     *
     * costanti
     * ========
     * Questa libreria non definisce costanti.
     *
     * funzioni
     * ========
     * Le funzioni di questa libreria sono divise in gruppi in base al lavoro che svolgono; nei paragrafi successivi le
     * analizzeremo nel dettaglio.
     *
     * funzioni di inizializzazione del pagamento
     * ------------------------------------------
     * Le funzioni in questo gruppo servono per avviare un pagamento sul gateway.
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * monetawebGetPaymentDetails()     | chiede a Monetaweb il PaymentID e l'URL della pagina di pagamento ospitata
     *
     * dipendenze
     * ==========
     * Questa libreria ha alcune dipendenze che devono essere soddisfatte per funzionare correttamente. In particolare
     * sono richieste le seguenti funzioni e costanti:
     *
     * funzione                         | libreria di appartenenza
     * ---------------------------------|---------------------------------------------------------------
     * logger()                         | core
     * xml2array()                      | _src/_lib/_xml.tools.php
     * SITE_STATUS, PRODUCTION          | core
     * curl_*()                         | estensione PHP cURL
     *
     * changelog
     * =========
     * Questa sezione riporta la storia delle modifiche più significative apportate alla libreria.
     *
     * data             | autore                   | descrizione
     * -----------------|--------------------------|---------------------------------------------------------------
     * 2024-07-22       | Team Produzione Istrice  | creazione della libreria
     * 2024-07-26       | Team Produzione Istrice  | debug dell'integrazione con il gateway
     * 2024-12-13       | SDF                      | importo da prezzo_lordo_finale invece che da prezzo_lordo_totale ( sconti )
     * 2025-02-10       | Team Produzione Istrice  | debug dell'integrazione con il gateway
     * 2026-09-29       | Claude                   | verifica SSL accesa di default, errori cURL nel log, via il codice morto
     * 2026-09-30       | Claude                   | verifica SSL regolata dalla chiave ssl_verify del profilo
     * 2026-10-21       | Fabio Mosti              | è di produzione ogni stato che comincia per PROD
     * 2026-12-14       | Claude                   | documentazione della libreria
     *
     * licenza
     * =======
     * Questa libreria fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed è distribuita
     * sotto licenza Open Source. Fare riferimento alla pagina GitHub del progetto per i dettagli.
     *
     */

    /**
     * FUNZIONI DI INIZIALIZZAZIONE DEL PAGAMENTO
     */

    /**
     * chiede a Monetaweb il PaymentID e l'URL della pagina di pagamento ospitata
     *
     * Questa funzione fa la POST initialize ( form urlencoded ) all'endpoint init_api del profilo, con le credenziali
     * del terminale ( term_id, term_passwd, merchant_id come tenantId ), l'ID del carrello come merchantOrderId, il suo
     * prezzo_lordo_finale formattato con due decimali e il punto come importo in euro ( currencycode 978 ), la lingua
     * italiana, error_url come recoveryUrl e listener_url come URL di notifica. La risposta XML del gateway viene
     * convertita con xml2array() e scritta nel log monetaweb. Gli URL error_url e listener_url devono essere già stati
     * scritti in $k dal chiamante; la funzione non scrive niente nel database.
     *
     * Il certificato del server viene verificato, a meno che il profilo non abbia la chiave ssl_verify a false, cosa che
     * vale solo fuori da PRODUCTION ( si veda il commento nel corpo ). Un errore cURL ( certificato non valido, gateway
     * irraggiungibile ) viene scritto nel log monetaweb con livello LOG_ERR, e in quel caso come in quello di una
     * risposta senza paymentid o senza hostedpageurl ( per esempio credenziali sbagliate ) la funzione restituisce un
     * array vuoto: i chiamanti controllano la presenza di redirecturl.
     *
     * NOTA la chiamata cURL ha un timeout di connessione di 10 secondi e uno complessivo di 30 ( dal 14/12/2026; prima
     * non ne aveva, e un gateway che non rispondeva teneva appesa la pagina di riepilogo ).
     *
     * NOTA il `securitytoken` restituito dal gateway si aggiunge in fondo a `var/spool/payment/monetaweb/<id carrello a 8
     * cifre>.token`, un token per riga: il listener registra il pagamento solo se il `securitytoken` della notifica è uno
     * di quelli ( dal 14/12/2026; prima la notifica non era verificata ).
     *
     * @param       array       $c          il carrello ( servono id e prezzo_lordo_finale )
     * @param       array       $k          il profilo del provider monetaweb, con error_url e listener_url già risolti
     *
     * @return      array                   response ( hostedpageurl, paymentid, securitytoken ) e redirecturl, cioè
     *                                      hostedpageurl?PaymentID=paymentid, oppure un array vuoto se il gateway non ha
     *                                      restituito paymentid e hostedpageurl
     *
     */
    function monetawebGetPaymentDetails( $c, $k ) {

        
    /*        
        $merchantDomain = 'http://127.0.0.1';
        $PaymentGatewayDomain = 'https://ngwecomm-stg.nexi.it';
        $terminalId = '44000001';
        $terminalPassword = 'Password1';
        $tenantId = '10';
        
          $params = array(
              'id' => $terminalId,
              'password' => $terminalPassword,
                  'tenantId' => $tenantId, // Nel caso in cui si tratti di un esercente convenzionato con Intesa inserire "10", altrimenti inserire "20"
              'operationType' => 'initialize',
              'amount' => '1.00',	  
              'language' => 'ITA',
              'responseToMerchantUrl' => $merchantDomain.'/notify.php',
                  'merchantOrderId' => 'TRCK0001',
                  'currencyCode' => '978',
              'recoveryUrl' => $merchantDomain.'/recovery.php',
                  'description' => 'Descrizione',
                  'cardHolderName' => 'Tom Smith',
                  'cardHolderEmail'  => 'tom.smith@test.com',
                  'customField' => 'Custom Field'
          );
*/
          $params = array(
            'id'            => $k['term_id'],                                   // ID del terminale
            'password'      => $k['term_passwd'],                               // password del terminale
            'tenantId'      => $k['merchant_id'],                                 // tenant ID
            // 'action'        => 4,                                               // richiesta di autorizzazione
            'operationType' => 'initialize',                                    // tipo di operazione
            // 'amt'           => str_replace( ',', '.', sprintf( '%0.2f', $c['prezzo_lordo_totale'] ) ),   // totale lordo del carrello
        
            // SDF 13-12-2024 sostituito prezzo_lordo_totale con prezzo_lordo_finale altrimenti se ci sono sconti si manda al pagamento del prezzo non scontato
        #    'amount'        => str_replace( ',', '.', sprintf( '%0.2f', $c['prezzo_lordo_totale'] ) ),   // totale lordo del carrello
            'amount'        => str_replace( ',', '.', sprintf( '%0.2f', $c['prezzo_lordo_finale'] ) ),   // totale lordo del carrello
        
            'currencycode'  => 978,                                             // euro
            // 'langid'        => 'ITA',                                           // lingua della pagina di pagamento (ITA, USA, SPA, FRA, DEU)
            'language'      => 'ITA',                                           // lingua della pagina di pagamento (ITA, USA, SPA, FRA, DEU, RUS)
            // 'responseurl'   => $k['success_url'],                               // URL di ritorno in caso di successo
            // 'errorurl'      => $k['error_url'],                                 // URL di ritorno in caso di errore
             'recoveryUrl'      => $k['error_url'],                                 // URL di ritorno in caso di errore
            // 'responseTomerchantUrl' => $k['success_url'],                       // URL di ritorno in caso di successo
            'responseTomerchantUrl' => $k['listener_url'],                       // URL di ritorno in caso di successo
            //'recoveryUrl'   => $k['error_url'],                                 // URL di ritorno in caso di errore
            // 'trackid'       => $c['id'],                                        // ID del carrello
            'merchantOrderId' => $c['id'],                                      // ID del carrello
            // 'udf1'          => 'pagamento Monetaweb'                            // descrizione del pagamento
        );


          // verifica del certificato del server
          //
          // Fino al 2026-09-29 CURLOPT_SSL_VERIFYPEER era a false, per cui la chiamata che manda ID e password del
          // terminale non proteggeva da un server che si spacciasse per il gateway. Adesso il certificato si verifica
          // sempre, e il deploy che ha bisogno di non farlo ( ad esempio contro un ambiente di test del gateway con un
          // certificato non valido ) lo dice esplicitamente con la chiave ssl_verify a false nel profilo del provider
          // ( $cf['ecommerce']['profiles'][ DEVELOPEMENT | TESTING ]['provider']['monetaweb']['ssl_verify'] ); in
          // PRODUCTION la chiave si ignora e il certificato si verifica comunque.
          $sslVerify = ( isset( $k['ssl_verify'] ) && $k['ssl_verify'] === false && substr( SITE_STATUS, 0, strlen( PRODUCTION ) ) !== PRODUCTION ) ? false : true;

          $ch = curl_init();
          curl_setopt($ch, CURLOPT_URL, $k['init_api']);
          curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, $sslVerify );
          curl_setopt( $ch, CURLOPT_SSL_VERIFYHOST, ( $sslVerify ) ? 2 : 0 );
          curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
          curl_setopt($ch, CURLOPT_POST, true);
          curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
          curl_setopt( $ch, CURLOPT_CONNECTTIMEOUT, 10 );
          curl_setopt( $ch, CURLOPT_TIMEOUT, 30 );
          $result = curl_exec($ch);

          // con la verifica accesa un certificato non valido fa fallire la chiamata: lo scrivo nel log
          if( curl_errno( $ch ) ) {
              logger( 'errore curl per carrello ' . $c['id'] . ': ' . curl_error( $ch ), 'monetaweb', LOG_ERR );
          }

          curl_close($ch);

//          $response = new SimpleXMLElement($xmlResponse);
//          $paymentId = $response->paymentid;
//          $paymentUrl = $response->hostedpageurl;
//          $securityToken = $response->securitytoken;
//          $PaymentPageUrl = "$paymentUrl?PaymentID=$paymentId";

$dettagli = xml2array( $result, false );

            // logger( 'richiesta a Monetaweb per carrello '. $c['id'] . ' (' . $k['init_api'] . ') risposta: ' . $result, 'monetaweb' );
            logger( 'richiesta a Monetaweb per carrello '. $c['id'] . ' (' . $k['init_api'] . ') risposta: ' . print_r( $dettagli, true ), 'monetaweb' );


          // valore di ritorno, vuoto se il gateway non ha restituito paymentid e hostedpageurl ( i chiamanti
          // controllano redirecturl )
          $info = array();

          if( ! empty( $dettagli['response']['paymentid']['#'] ) && ! empty( $dettagli['response']['hostedpageurl']['#'] ) ) {

            $info['response']['hostedpageurl'] = $dettagli['response']['hostedpageurl']['#'];
            $info['response']['paymentid'] = $dettagli['response']['paymentid']['#'];
            $info['response']['securitytoken'] = $dettagli['response']['securitytoken']['#'];

            // salvo il securitytoken, che il listener confronta con quello della notifica
            if( ! empty( $info['response']['securitytoken'] ) ) {
                appendToFile( $info['response']['securitytoken'] . PHP_EOL, DIR_VAR_SPOOL_PAYMENT . 'monetaweb/' . sprintf( '%08d', $c['id'] ) . '.token' );
            }

            // $dettagli[3] = $dettagli[1] . ':' . $dettagli[2] . '?PaymentID=' . $dettagli[0];
            $info['redirecturl'] = $dettagli['response']['hostedpageurl']['#'] . '?PaymentID=' . $dettagli['response']['paymentid']['#'];

        }

        return $info;
          
    }
