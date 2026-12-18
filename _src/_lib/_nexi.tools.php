<?php

    /**
     * libreria per i pagamenti con il gateway Nexi XPay
     *
     * Questa libreria contiene le funzioni che il modulo e-commerce usa per avviare un pagamento con carta sul gateway
     * Nexi XPay nella modalità a pagina ospitata ( hosted payment page ): il framework chiede a Nexi di aprire un ordine,
     * riceve l'indirizzo della pagina di pagamento e ci manda il cliente.
     *
     * introduzione
     * ============
     * Nel modulo e-commerce ( `_mod/_4170.ecommerce/` ) Nexi compare come due provider di pagamento distinti, che
     * condividono il listener ma funzionano in modo diverso:
     *
     * provider                 | come funziona
     * -------------------------|-------------------------------------------------------------------------------------
     * nexi                     | API REST di XPay con pagina ospitata: è il flusso che passa da questa libreria
     * nexi-semplice            | vecchio pagamento semplice a form ( codTrans, importo, alias, mac ): non usa questa
     *                          | libreria, il form e il MAC li costruisce direttamente `_carrello.riepilogo.php`
     *
     * NOTA nel flusso a pagina ospitata non c'è un MAC da calcolare: la richiesta a Nexi è autenticata dalla chiave API
     * nell'intestazione `X-Api-Key`, e la risposta porta un `securityToken` che Nexi rimanda poi nella notifica. Il MAC
     * ( SHA1 di `codTrans`, `divisa`, `importo` e della chiave MAC del profilo ) esiste solo nel ramo `nexi-semplice` di
     * `_carrello.riepilogo.php`, che per questo non ha bisogno di nessuna funzione di questa libreria.
     *
     * configurazione
     * --------------
     * La libreria non legge `$cf` direttamente: riceve dal chiamante il profilo del provider, cioè
     * `$cf['ecommerce']['profile']['provider']['nexi']`. I valori di default stanno nel profilo di sviluppo dichiarato in
     * `_mod/_4170.ecommerce/_src/_config/_030.common.php`; il runlevel `_035.common.php` dello stesso modulo li fonde con
     * la chiave `ecommerce` dei file di configurazione ( `src/config.*` e `src/shadow.*`, tramite `$cx['ecommerce']` ) e
     * con `$cf['site']['ecommerce']`, poi punta `$cf['ecommerce']['profile']` al profilo dello stato del sito ( DEV, TEST,
     * PROD ). La chiave API è un segreto, e come tutte le credenziali va scritta nello shadow, mai in un `config.*`. Le
     * chiavi del profilo che servono a questa libreria sono:
     *
     * chiave                   | dettagli
     * -------------------------|-------------------------------------------------------------------------------------
     * init_api                 | l'endpoint di XPay che apre l'ordine e restituisce la pagina ospitata
     * api_key                  | la chiave API del commerciante, mandata nell'intestazione `X-Api-Key` ( shadow )
     * success_url              | l'URL di ritorno a pagamento riuscito; il chiamante lo ricava dalla pagina `success`
     * error_url                | l'URL di ritorno a pagamento annullato; il chiamante lo ricava dalla pagina `error`
     * listener_url             | l'URL della notifica server to server; il chiamante lo compone con `$cf['site']['url']`
     *                          | e la chiave `listener`
     *
     * Il profilo dichiara anche altre chiavi ( `order_api`, `key`, `terminale`, `method`, `autosubmit` ) che questa
     * libreria non usa; `order_api` è pensata per la verifica dell'ordine presso Nexi, che non è ancora scritta ( si veda
     * il `TODO` in `_carrello.esito.php` ).
     *
     * il flusso di pagamento
     * ----------------------
     * Il pagamento passa per quattro tappe, tutte nel modulo e-commerce:
     *
     * -# **richiesta**: la macro `_mod/_4170.ecommerce/_src/_inc/_macro/_carrello.riepilogo.php`, nel ramo `nexi`, risolve
     *    `success_url`, `error_url` e `listener_url` nel profilo e chiama nexiGetSecurityKey(), che manda a `init_api`
     *    l'ID del carrello come `orderId`, il `prezzo_lordo_finale` in centesimi, la divisa e la lingua ( fisse a EUR e
     *    ITA ) e i tre URL; la macro salva il `paymentId` restituito nella colonna `carrelli.ordine_pagamento`;
     * -# **redirect al gateway**: la macro mette `hostedPage` in `$ct['etc']['meta']['action']`, e il template del
     *    riepilogo ( p.es. `_src/_templates/_lydia/carrello.riepilogo.html` del modulo ) costruisce il form che porta il
     *    cliente alla pagina ospitata di Nexi, dove inserisce la carta e fa il 3D Secure;
     * -# **notifica**: a pagamento concluso Nexi chiama in POST, con un corpo JSON, `notificationUrl`, cioè
     *    `_mod/_4170.ecommerce/_src/_api/_nexi.listener.php`; il listener riporta i campi di XPay sui nomi del vecchio
     *    pagamento semplice ( `codTrans`, `esito`, `importo`… ), e con esito `OK` o `EXECUTED` registra il pagamento
     *    sul carrello ( `codice_pagamento`, `importo_pagamento` diviso per 100, `status_pagamento` ) e include le
     *    controller `_checkout.finally.success.php` dei moduli attivi, altrimenti registra lo stato e include le
     *    `_checkout.finally.failure.php`; la ricevuta della comunicazione finisce in `var/spool/payment/nexi/`;
     * -# **ritorno del cliente**: Nexi riporta il browser su `resultUrl` ( la pagina `carrello.esito` ) o, se il cliente
     *    annulla, su `cancelUrl` ( la pagina `carrello` ); la macro `_carrello.esito.php` cerca il carrello per
     *    `paymentid` in `carrelli.ordine_pagamento` e mostra l'esito in base allo `status_pagamento` scritto dal listener
     *    ( `APPROVED`, `CAPTURED` o `EXECUTED` ). La pagina di esito è solo informativa: chi registra il pagamento è il
     *    listener.
     *
     * NOTA l'esito vero è quello che arriva al listener, e dal 14/12/2026 il listener lo verifica: nexiGetSecurityKey()
     * salva il `securityToken` restituito da Nexi in `var/spool/payment/nexi/<id carrello a 8 cifre>.token`, e il listener
     * registra il pagamento solo se il `securityToken` della notifica è uno di quelli; altrimenti la rifiuta con un 403,
     * la scrive nel log e non tocca il carrello. Il file tiene un token per riga, perché ogni visita al riepilogo avvia un
     * pagamento nuovo e il cliente può pagare da una pagina aperta prima. L'ordine non viene riletto presso Nexi con
     * `order_api`.
     *
     * ambiente di test
     * ----------------
     * Nell'ambiente di test di Nexi ( sandbox ) si possono usare le carte seguenti; per il 3D Secure, quando viene
     * richiesto, il codice da inserire è `123456`.
     *
     * Carte per la pagina ospitata ( provider `nexi` ), con esito positivo:
     *
     * circuito     | numero carta         | scadenza   | CVV  | SCA-3DSECURE
     * -------------|----------------------|------------|------|-------------
     * VISA         | 4999340261977289     | 12/30      | 663  | no
     * VISA         | 4349940199004549     | 05/26      | 396  | sì
     * VISA         | 4513532658051267     | 12/30      | 729  | no
     * MASTERCARD   | 5593497948332903     | 12/30      | 399  | no
     * MASTERCARD   | 5472886984585836     | 12/30      | 125  | sì
     *
     * Carte per la pagina ospitata ( provider `nexi` ), con esito negativo:
     *
     * circuito     | numero carta         | scadenza   | CVV  | SCA-3DSECURE | operationResult
     * -------------|----------------------|------------|------|--------------|----------------
     * VISA         | 4349940199997007     | 12/28      | 829  | no           | THREEDS_FAILED
     * VISA         | 4742158750987704     | 12/30      | 861  | no           | THREEDS_FAILED
     * MASTERCARD   | 5515931855858729     | 12/30      | 015  | no           | DECLINED
     * MASTERCARD   | 5311082291191543     | 12/30      | 555  | no           | THREEDS_FAILED
     *
     * Carte per il pagamento semplice ( provider `nexi-semplice` ), tutte in EUR con scadenza 12/2030 e un CVV2
     * qualsiasi di tre cifre:
     *
     * circuito     | numero carta         | esito atteso         | messaggio
     * -------------|----------------------|----------------------|--------------------------
     * VISA         | 4539970000000006     | pagamento accettato  | Message Ok
     * VISA         | 4539970000000014     | pagamento rifiutato  | Auth. Denied
     * VISA         | 4539970000101010     | pagamento rifiutato  | expired card
     * VISA         | 4539970000104014     | pagamento rifiutato  | restricted card
     * VISA         | 4539970000109013     | pagamento rifiutato  | invalid merchant
     * VISA         | 4539970000110011     | pagamento rifiutato  | transaction not permitted
     * VISA         | 4539970000116018     | pagamento rifiutato  | not sufficient funds
     * VISA         | 4539970000117016     | pagamento rifiutato  | incorret PIN
     * VISA         | 4539970000118014     | pagamento rifiutato  | no card record
     * VISA         | 4539970000902011     | pagamento rifiutato  | Technical problem
     * VISA         | 4539970000907010     | pagamento rifiutato  | Host not found
     * MASTERCARD   | 5255000000000001     | pagamento accettato  | Message Ok
     * MASTERCARD   | 5255000000000019     | pagamento rifiutato  | Auth. Denied
     * MASTERCARD   | 5255000000101015     | pagamento rifiutato  | expired card
     * MASTERCARD   | 5255000000104019     | pagamento rifiutato  | restricted card
     * MASTERCARD   | 5255000000109018     | pagamento rifiutato  | invalid merchant
     * MASTERCARD   | 5255000000110016     | pagamento rifiutato  | transaction not permitted
     * MASTERCARD   | 5255000000116013     | pagamento rifiutato  | not sufficient funds
     * MASTERCARD   | 5255000000117011     | pagamento rifiutato  | incorret PIN
     * MASTERCARD   | 5255000000118019     | pagamento rifiutato  | no card record
     * MASTERCARD   | 5255000000902016     | pagamento rifiutato  | Technical problem
     * MASTERCARD   | 5255000000907015     | pagamento rifiutato  | Host not found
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
     * funzioni di avvio del pagamento
     * -------------------------------
     * Le funzioni in questo gruppo servono per aprire un pagamento presso Nexi.
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * nexiGetSecurityKey()             | avvia un pagamento XPay con la pagina ospitata e ne restituisce i dati
     *
     * funzioni di supporto
     * --------------------
     * Le funzioni in questo gruppo sono di servizio.
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * nexiuuidv4()                     | genera un UUID versione 4 casuale
     *
     * dipendenze
     * ==========
     * Questa libreria ha alcune dipendenze che devono essere soddisfatte per funzionare correttamente. In particolare
     * sono richieste le seguenti funzioni ed estensioni:
     *
     * funzione                         | libreria di appartenenza
     * ---------------------------------|---------------------------------------------------------------
     * logger()                         | core
     * curl_init() e simili             | estensione PHP curl
     * openssl_random_pseudo_bytes()    | estensione PHP openssl
     * json_encode(), json_decode()     | estensione PHP json
     *
     * changelog
     * =========
     * Questa sezione riporta la storia delle modifiche più significative apportate alla libreria.
     *
     * data             | autore                    | descrizione
     * -----------------|---------------------------|---------------------------------------------------------------
     * 2024-07-24       | Team Produzione Istrice   | creazione della libreria
     * 2024-07-25       | Team Produzione Istrice   | debug e refactoring
     * 2024-08-06       | Team Produzione Istrice   | debug del modulo e-commerce
     * 2026-09-29       | Claude                    | l'importo viene dal carrello, in centesimi, invece dei 10 fissi
     * 2026-12-14       | Fabio Mosti               | documentazione
     *
     * licenza
     * =======
     * Questa libreria fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed è distribuita
     * sotto licenza Open Source. Fare riferimento alla pagina GitHub del progetto per i dettagli.
     *
     */

    /**
     * FUNZIONI DI AVVIO DEL PAGAMENTO
     */

    /**
     * avvia un pagamento XPay con la pagina ospitata e ne restituisce i dati
     *
     * Questa funzione fa la POST all'endpoint `init_api` del profilo, con la chiave API nell'intestazione `X-Api-Key` e
     * un `Correlation-Id` generato al volo, mandando come codice ordine l'ID del carrello e come importo il suo
     * `prezzo_lordo_finale` convertito in centesimi; divisa e lingua sono fisse a EUR e ITA. Gli URL di ritorno
     * ( `success_url`, `error_url` ) e della notifica ( `listener_url` ) devono essere già stati scritti in `$k` dal
     * chiamante, che è il ramo `nexi` di `_mod/_4170.ecommerce/_src/_inc/_macro/_carrello.riepilogo.php`. Richiesta e
     * risposta finiscono nel log `nexi`.
     *
     * Se Nexi non restituisce il `paymentId`, la funzione lo ricava dalla query dell'URL di `hostedPage`, prendendo
     * quello che segue il primo `=`. Un errore di cURL o un codice HTTP diverso da 200 vengono scritti nel log con
     * `LOG_ERR`, ma la funzione non si ferma e non segnala l'errore al chiamante: senza una risposta valida restituisce
     * l'array con le chiavi di Nexi vuote ( NULL ), e il `correlationId` comunque valorizzato.
     *
     * NOTA nel log `nexi` le intestazioni della richiesta si scrivono senza la prima, che porta la chiave API: fino al
     * 14/12/2026 la chiave finiva nel log in chiaro.
     *
     * NOTA il `securityToken` restituito da Nexi si aggiunge in fondo a `var/spool/payment/nexi/<id a 8 cifre>.token`, da
     * cui lo rilegge il listener per autenticare la notifica. La chiamata ha un timeout di connessione di 10 secondi e uno
     * complessivo di 30, così un gateway che non risponde non tiene ferma la pagina di riepilogo.
     *
     * NOTA il `Correlation-Id` ha la forma di un UUID ( 8-4-4-4-12 cifre esadecimali ) ma è fatto di cifre casuali senza i
     * bit di versione; nexiuuidv4(), che genera un UUID versione 4 vero, qui non viene usata.
     *
     * @todo il chiamante non controlla l'esito: con una risposta vuota salva un `paymentId` NULL sul carrello e manda il
     * form verso una destinazione vuota ( il ramo `monetaweb` della stessa macro gestisce invece il caso )
     *
     * @param       array       $c          il carrello ( servono `id` e `prezzo_lordo_finale` )
     * @param       array       $k          il profilo del provider `nexi`, con gli URL di ritorno già risolti
     *
     * @return      array                   `paymentId`, `hostedPage`, `securityToken` e `correlationId`
     *
     */
    function nexiGetSecurityKey( $c, $k ) {

        $apiUrl = $k['init_api'];
        $apiKey = $k['api_key'];
        $orderId = $c['id'];

        // importo in centesimi
        //
        // XPay vuole l'importo in centesimi, come stringa di sole cifre ( 12,34 euro diventano "1234" ): è
        // la stessa unità che il listener ( _mod/_4170.ecommerce/_src/_api/_nexi.listener.php ) riceve in
        // operationAmount e divide per 100, e che il ramo nexi-semplice di _carrello.riepilogo.php manda nel
        // campo importo, con la stessa espressione. Fino al 2026-09-29 qui l'importo era scritto fisso a 10,
        // per cui ogni ordine veniva addebitato 10 centesimi qualunque fosse il totale del carrello. Si parte
        // da prezzo_lordo_finale e non da prezzo_lordo_totale per le ragioni scritte in _monetaweb.tools.php
        // ( il totale prima degli sconti ). Si tolgono sia il punto sia la virgola perché %f di sprintf()
        // segue il locale corrente, e si passa per un intero per non mandare uno zero iniziale ( "030" per 0,30 euro ).
        $amount = (string) intval( str_replace( array( '.', ',' ), '', sprintf( '%01.2f', $c['prezzo_lordo_finale'] ) ) );

        // TODO la divisa e la lingua sono fisse come negli altri provider ( valuta e lingua del carrello )
        $params = array(
            "order" => array(
                "orderId" => $orderId,
                "amount" => $amount,
                "currency" => "EUR",
            ),
            "paymentSession" => array(
                "actionType" => "PAY",
                "amount" => $amount,
                "recurrence" => array(
                  "action" => "NO_RECURRING",
                ),
                "language" => "ITA",
                'resultUrl' => $k['success_url'],
                'cancelUrl' => $k['error_url'],
                'notificationUrl' => $k['listener_url'],
            ),
        );
        
        $rawCorrelationId = bin2hex(openssl_random_pseudo_bytes(16));
        
        $correlationId =  substr($rawCorrelationId, 0, 8);
        $correlationId .= "-";
        $correlationId .=  substr($rawCorrelationId, 8, 4);
        $correlationId .= "-";
        $correlationId .=  substr($rawCorrelationId, 12, 4);
        $correlationId .= "-";
        $correlationId .=  substr($rawCorrelationId, 16, 4);
        $correlationId .= "-";
        $correlationId .=  substr($rawCorrelationId, 20);
        
        $headers = array(
            "X-Api-Key: " . $apiKey,
            "Content-Type: application/json",
            "Correlation-Id: " . $correlationId,
        );
        
        logger( 'richiesta a Nexi per carrello '. $c['id'] . ' (' . $k['init_api'] . ') invio: ' . print_r( array_slice( $headers, 1 ), true ), 'nexi' );
        logger( 'richiesta a Nexi per carrello '. $c['id'] . ' (' . $k['init_api'] . ') invio: ' . print_r( $params, true ), 'nexi' );
        
        $ch = curl_init($apiUrl);
        $payload = json_encode($params);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt( $ch, CURLOPT_CONNECTTIMEOUT, 10 );
        curl_setopt( $ch, CURLOPT_TIMEOUT, 30 );
        $resultJson = curl_exec($ch);
        
        if (curl_errno($ch)) {
            // die("curl error: " . curl_error($ch));
            logger( 'errore curl: ' . curl_error($ch), 'nexi', LOG_ERR );
        }
        
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if ($http_code != 200) {
            // die("invalid http status code: ".print_r($http_code, true));
            logger( 'errore http: ' . print_r($http_code, true), 'nexi', LOG_ERR );
        }
        
        curl_close($ch);
        
        $resultData = json_decode($resultJson);
        
        // echo "Hosted Page: " . $resultData->hostedPage . "\n";
        // echo "Security Token: " . $resultData->securityToken . "\n";

        logger( 'risposta per carrello ' . $c['id'] . ': ' . print_r( $resultData, true ), 'nexi' );

        // salvo il securityToken, che il listener confronta con quello della notifica
        if( ! empty( $resultData->securityToken ) ) {
            appendToFile( $resultData->securityToken . PHP_EOL, DIR_VAR_SPOOL_PAYMENT . 'nexi/' . sprintf( '%08d', $c['id'] ) . '.token' );
        }

        if( empty( $resultData->paymentId ) ) {
            $paymentTks = explode( '=', $resultData->hostedPage );
            $paymentId = $paymentTks[1];
        } else {
            $paymentId = $resultData->paymentId;
        }

        return array(
            'paymentId' => $paymentId,
            'hostedPage' => $resultData->hostedPage,
            'securityToken' => $resultData->securityToken,
            'correlationId' => $correlationId,
        );

    }

    /**
     * FUNZIONI DI SUPPORTO
     */

    /**
     * genera un UUID versione 4 casuale
     *
     * Questa funzione prende sedici byte casuali da random_bytes(), imposta i bit di versione ( 4 ) e di variante
     * ( RFC 4122 ) e li restituisce nella forma canonica di 36 caratteri, 8-4-4-4-12 cifre esadecimali minuscole
     * separate da trattini. Se il sistema non ha una sorgente casuale adeguata random_bytes() lancia un'eccezione,
     * che la funzione non intercetta.
     *
     * NOTA oggi nessuno la chiama: il Correlation-Id di nexiGetSecurityKey() viene costruito a parte.
     *
     * @return      string                  l'UUID generato
     *
     */
    function nexiuuidv4() {

        $data = random_bytes(16);
    
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10
        
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));

    }
