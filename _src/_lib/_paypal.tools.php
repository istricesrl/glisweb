<?php

    /**
     * libreria per l'autenticazione verso le API di PayPal Advanced Checkout
     *
     * Questa libreria contiene le funzioni che ottengono da PayPal i token necessari al pagamento con PayPal Advanced
     * Checkout ( bottoni PayPal e campi carta ospitati, Hosted Fields ): l'access token OAuth2 che il server usa per
     * parlare con le API REST di PayPal, e il client token che il browser passa all'SDK JavaScript per rendere i campi
     * carta.
     *
     * introduzione
     * ============
     * Il pagamento con PayPal Advanced si svolge in quattro tempi, divisi fra server e browser:
     *
     * 1. **preparazione della pagina** ( server ): la macro della pagina di riepilogo chiama paypalAdvancedGetClientToken()
     *    e mette il risultato in $ct['etc']['client_token'] ( modulo 4170 ) o in $ct['etc']['pagamento']['client_token']
     *    ( modulo F030 ); il template carica l'SDK di PayPal passandogli client-id e client token, e poi _src/_js/_lib/_paypal.js;
     * 2. **creazione dell'ordine** ( browser → server → PayPal ): al clic sul bottone, o all'invio del form carta, lo script
     *    chiama l'API paypal.advanced.order del modulo, che con l'access token di paypalAdvancedGetAccessToken() crea
     *    l'ordine su PayPal ( intent CAPTURE ) e restituisce al browser l'id dell'ordine;
     * 3. **approvazione** ( browser ↔ PayPal ): l'acquirente approva il pagamento nella finestra di PayPal, o inserisce
     *    la carta nei campi ospitati e supera il 3D Secure; il server qui non interviene;
     * 4. **capture ed esito** ( browser → server → PayPal ): lo script chiama l'API paypal.advanced.capture con l'id
     *    dell'ordine; l'API, sempre con l'access token, incassa l'ordine su PayPal, registra l'esito, esegue i controller
     *    di successo o di fallimento e restituisce al browser l'URL di ritorno, verso cui lo script fa il redirect.
     *
     * Le due funzioni di questa libreria servono quindi ai passi 1, 2 e 4; il resto del flusso sta nelle API e nelle
     * macro dei moduli che le usano ( vedi sotto ).
     *
     * configurazione e credenziali
     * ----------------------------
     * Le funzioni non leggono direttamente $cf: ricevono in $k il profilo PayPal già risolto dal chiamante, che è
     * $cf['ecommerce']['profile']['provider']['paypal-advanced'] per il modulo 4170.ecommerce oppure $cf['paypal']['profile']
     * per il modulo F030.pagamenti ( costruito dai runlevel _src/_config/_610.paypal.php e _615.paypal.php ). Da $k si leggono:
     *
     * chiave                           | uso
     * ---------------------------------|------------------------------------------------------------------------------
     * auth_api                         | URL dell'endpoint OAuth2 di PayPal ( /v1/oauth2/token )
     * token_api                        | URL dell'endpoint che genera il client token ( /v1/identity/generate-token )
     * client_id                        | client id dell'applicazione PayPal, usato come utente della Basic auth
     * client_secret                    | secret dell'applicazione PayPal, usato come password della Basic auth
     *
     * Il secret va tenuto solo nei file shadow ( src/shadow.yaml o src/shadow.json ), mai nei config.* versionati.
     * Le API dei moduli leggono dallo stesso profilo anche order_api ( endpoint degli ordini ) e, nel modulo 4170,
     * return ed error ( pagine di ritorno ), che queste funzioni non usano.
     *
     * chi usa questa libreria
     * -----------------------
     * - _mod/_4170.ecommerce/_src/_api/_paypal.advanced.order.php e _paypal.advanced.capture.php ( access token );
     * - _mod/_4170.ecommerce/_src/_inc/_macro/_carrello.riepilogo.php e _ecommerce.carrello.php ( client token );
     * - _mod/_F030.pagamenti/_src/_api/_paypal.advanced.order.php e _paypal.advanced.capture.php ( access token );
     * - _mod/_F030.pagamenti/_src/_inc/_macro/_pagamento.riepilogo.php ( client token ).
     *
     * costanti
     * ========
     * Questa libreria non definisce costanti.
     *
     * funzioni
     * ========
     * Le funzioni sono raggruppate nel solo gruppo dei token.
     *
     * funzioni per i token
     * --------------------
     * funzione                         | descrizione
     * ---------------------------------|------------------------------------------------------------------------------
     * paypalAdvancedGetAccessToken()   | ottiene l'access token OAuth2 con le credenziali dell'applicazione
     * paypalAdvancedGetClientToken()   | ottiene il client token da passare all'SDK JavaScript per i campi carta
     *
     * dipendenze
     * ==========
     * - restCall() di _src/_lib/_rest.tools.php per le chiamate HTTP;
     * - logWrite() del framework per il log degli errori ( canale 'paypal' );
     * - le costanti METHOD_POST, MIME_X_WWW_FORM_URLENCODED e MIME_APPLICATION_JSON del framework.
     *
     * TODO nella libreria tools di ogni metodo di pagamento bisognerebbe riportare la spiegazione di come funziona
     * quello specifico metodo di pagamento, questo andrebbe fatto per tutti i metodi
     *
     * changelog
     * =========
     * data             | autore               | descrizione
     * -----------------|----------------------|-----------------------------------------------------------------------
     * 2022-07-22       | Fabio Mosti          | base dell'implementazione di PayPal Advanced
     * 2022-08-12       | Fabio Mosti          | debug, refactoring e migliorie ai moduli ecommerce e registrazione
     * 2024-04-28       | Team Produzione      | lavoro sul modulo pagamenti e sull'ecommerce
     * 2024-07-22       | Team Produzione      | riallineamenti
     * 2026-12-14       | Claude               | documentazione completa nei commenti
     *
     * licenza
     * =======
     * Questa libreria fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed è distribuita
     * sotto licenza Open Source. Fare riferimento alla pagina GitHub del progetto per i dettagli.
     *
     */

    /**
     * FUNZIONI PER I TOKEN
     *
     * Queste funzioni ottengono da PayPal i token con cui il server e il browser si autenticano verso le API e l'SDK.
     *
     */

    /**
     * ottiene da PayPal l'access token OAuth2 dell'applicazione
     *
     * Questa funzione chiama in POST l'endpoint $k['auth_api'] con grant_type=client_credentials, autenticandosi in
     * Basic auth con $k['client_id'] e $k['client_secret'], e restituisce l'access token che le API del modulo usano
     * poi come Bearer per creare e incassare gli ordini. Il token non viene messo in cache: ogni chiamata ne chiede
     * uno nuovo a PayPal. Se la risposta non contiene access_token ( credenziali errate, endpoint irraggiungibile,
     * chiavi mancanti in $k ) scrive un errore nel log 'paypal' e restituisce NULL.
     *
     * NOTA nel log finisce solo $result: $status ed $error di restCall() non vengono riportati, quindi su un errore
     * di rete ( $result vuoto ) il messaggio non dice la causa.
     *
     * @param       array       $k          il profilo PayPal ( chiavi auth_api, client_id, client_secret )
     *
     * @return      string|null             l'access token, oppure NULL in caso di errore
     *
     */
    function paypalAdvancedGetAccessToken( $k ) {

        // debug
        // die( print_r( $k, true ) );

        // TODO ottengo l'Access Token
        // curl -v -X POST "https://api-m.sandbox.paypal.com/v1/oauth2/token" -u "<CLIENT_ID>:<CLIENT_SECRET>" -H "Content-Type: application/x-www-form-urlencoded"-d "grant_type=client_credentials"
        $result = restCall(
            $k['auth_api'],
            METHOD_POST,
            array( 'grant_type' => 'client_credentials' ),
            MIME_X_WWW_FORM_URLENCODED,
            MIME_APPLICATION_JSON,
            $status,
            array(),
            $k['client_id'],
            $k['client_secret'],
            $error
        );

        // debug
        // die( print_r( $result, true ) );
        // die( print_r( $error, true ) );

        // recupero l'access token o l'errore
        if( isset( $result['access_token'] ) ) {

            return $result['access_token'];

        } else {

            logWrite( 'errore nella generazione dell\'access token: ' . print_r( $result, true ), 'paypal', LOG_ERR );

            return NULL;

        }

    }

    /**
     * ottiene da PayPal il client token per l'SDK JavaScript
     *
     * Questa funzione ottiene prima un access token con paypalAdvancedGetAccessToken(), poi chiama in POST
     * l'endpoint $k['token_api'] usando quel token come Bearer, e restituisce il client token che il template passa
     * all'SDK di PayPal nell'attributo data-client-token: senza di esso i campi carta ospitati ( Hosted Fields ) non
     * si rendono. Il client token ha una scadenza breve decisa da PayPal, per questo lo si genera a ogni caricamento
     * della pagina di riepilogo. Se la risposta non contiene client_token scrive un errore nel log 'paypal' e
     * restituisce NULL; i template _lydia e _minerva del modulo 4170 in quel caso non caricano l'SDK.
     *
     * NOTA se paypalAdvancedGetAccessToken() restituisce NULL la funzione non si ferma e chiama comunque l'endpoint
     * senza token, ottenendo un errore di PayPal: nel log compaiono quindi due errori per la stessa causa.
     *
     * @param       array       $k          il profilo PayPal ( chiavi auth_api, token_api, client_id, client_secret )
     *
     * @return      string|null             il client token, oppure NULL in caso di errore
     *
     */
    function paypalAdvancedGetClientToken( $k ) {

        $tk = paypalAdvancedGetAccessToken( $k );

        // TODO ottengo il Client Token
        // curl -X POST https://api-m.sandbox.paypal.com/v1/identity/generate-token -H 'Content-Type: application/json' -H 'Authorization: Bearer <ACCESS-TOKEN>' -H 'Accept-Language: en_US' 
        $result = restCall(
            $k['token_api'],
            METHOD_POST,
            NULL,
            MIME_APPLICATION_JSON,
            MIME_APPLICATION_JSON,
            $status,
            array(),
            NULL,
            NULL,
            $error,
            $tk
        );

    // recupero il client token o l'errore
        if( isset( $result['client_token'] ) ) {

            return $result['client_token'];

        } else {

            logWrite( 'errore nella generazione del client token: ' . print_r( $result, true ), 'paypal', LOG_ERR );

            return NULL;

        }

    }
