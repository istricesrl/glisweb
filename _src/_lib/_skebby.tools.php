<?php

    /**
     * libreria per l'invio di SMS tramite Skebby
     *
     * Questa libreria raccoglie le funzioni che mandano SMS attraverso l'API REST di Skebby
     * ( https://developers.skebby.it/ ). Le funzioni comuni a tutti i provider ( normalizzazione dei numeri, coda
     * sms_out, template ) stanno in _src/_lib/_sms.tools.php: qui c'è solo la chiamata specifica, che il task di invio
     * della coda sceglie in base al tipo di server.
     *
     * introduzione
     * ============
     * L'invio con Skebby si fa in due chiamate. La prima è una GET a <url>login con le credenziali dell'account in HTTP
     * Basic, a cui Skebby risponde in testo semplice con due chiavi separate da punto e virgola, la user_key e la
     * session_key; la seconda è una POST a <url>sms con quelle due chiavi negli header e il messaggio in JSON
     * ( destinatari, testo, tipo di messaggio, mittente ), a cui Skebby risponde in JSON con result OK se l'invio è
     * stato accettato.
     *
     * Le credenziali stanno nella configurazione del server SMS ( modulo _SM000.sms ), quindi nello shadow del progetto
     * e non nei config.* versionati; il task _mod/_SM000.sms/_src/_api/_task/_sms.queue.send.php le legge da lì e
     * chiama skebbySend() per ogni SMS della coda.
     *
     * Skebby rifiuta con un 403 le chiamate fatte con lo user agent di default di PHP o di Python: restCall() passa da
     * curl, e così va bene, ma una prova a mano con un altro client deve presentarsi come curl.
     *
     * costanti
     * ========
     * Questa libreria non definisce costanti; usa METHOD_GET e METHOD_POST definite dal framework e le costanti LOG_*
     * di PHP.
     *
     * funzioni
     * ========
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * skebbySend()                     | manda un SMS a uno o più destinatari tramite Skebby
     *
     * dipendenze
     * ==========
     * Questa libreria usa restCall() di _src/_lib/_rest.tools.php per le chiamate HTTP, string2smsNumber() di
     * _src/_lib/_sms.tools.php per normalizzare i destinatari e logWrite() per il log skebby.
     *
     * @file
     *
     */

    /**
     * manda un SMS a uno o più destinatari tramite Skebby
     *
     * Questa funzione si autentica su Skebby, normalizza i destinatari con string2smsNumber() scartando quelli senza
     * cifre, e manda il messaggio a tutti con una sola chiamata; scrive nel log skebby l'autenticazione, l'invio e il
     * suo esito. Un destinatario singolo può essere passato come stringa. Se l'autenticazione non riesce, o se non
     * resta nessun destinatario valido, non manda niente e restituisce false.
     *
     * Il mittente può essere una stringa o un array nome => numero come quelli della coda sms_out: in quel caso si usa
     * il primo valore, o la prima chiave se il valore è vuoto.
     *
     * @param       string      $testo      il testo del messaggio
     * @param       mixed       $to         il destinatario, o un array di destinatari
     * @param       string      $user       lo username dell'account Skebby
     * @param       string      $pasw       la password dell'account Skebby
     * @param       mixed       $from       il mittente, stringa o array nome => numero
     * @param       string      $type       il tipo di messaggio di Skebby ( message_type )
     * @param       string      $url        l'indirizzo base dell'API REST, con la barra finale
     *
     * @return      boolean                 true se Skebby ha accettato l'invio, false altrimenti
     *
     */
    function skebbySend($testo, $to, $user = NULL, $pasw = NULL, $from = NULL, $type = 'TI', $url = 'https://api.skebby.it/API/v1.0/REST/') {

        // risultato
        $result = false;

        // autenticazione
        $auth = restCall(
            // $url . 'login?username=' . $user . '&password=' . $pasw,
            $url . 'login',
            METHOD_GET,
            NULL,
            'application/json',
            'text/plain',
            $status,
            array(),
            $user,
            $pasw
        );

        // ricavo i parametri per l'autenticazione
        $auths = explode(';', $auth);

        // debug
        // print_r($from);

        // se il mittente è in formato [ nome => numero ] prendo solo il numero
        if (is_array($from)) {
            $sender = reset($from);
            if( empty( $sender ) ) {
                $keys = array_keys( $from );
                $sender = reset($keys);
            }
        } else {
            $sender = $from;
        }

        // debug
        // var_dump( $status );
        // var_dump( $auth );
        // echo $url . PHP_EOL;
        // print_r( $auths );
        // var_dump( $user );
        // var_dump( $pasw );

        // se ho l'autenticazione
        if ($status == 200) {

            // log
            logWrite('autenticazione su Skebby effettuata con successo: ' . $auth, 'skebby');

            // NOTA un destinatario singolo passato come stringa diventa un array di un elemento: senza, il foreach qui sotto
            // e array_values() fermavano il task di invio con la riga ancora marcata dal token
            if (! is_array($to)) {
                $to = array($to);
            }

            // porto i destinatari in formato internazionale
            // NOTA fino al 2026-09-30 qui si toglieva il + e si rimetteva +39 davanti a tutto quello che non cominciava con +39,
            // e +39 333 1234567 diventava +39393331234567; la regola ora sta in string2smsNumber() ( _src/_lib/_sms.tools.php )
            foreach ($to as $key => $value) {
                $to[$key] = string2smsNumber($value);
                if ($to[$key] === false) {
                    logWrite('destinatario senza cifre scartato: ' . print_r($value, true), 'skebby', LOG_WARNING);
                    unset($to[$key]);
                }
            }

            // NOTA senza destinatari validi non c'è niente da inviare, e l'invio è fallito
            if (empty($to)) {
                logWrite('invio senza destinatari validi', 'skebby', LOG_WARNING);
                return false;
            }

            $recipient = array_values($to);

            // dati
            $dati = array(
                'returnCredits' => true,
                'recipient' => $recipient,
                'message' => $testo,
                'message_type' => $type,
                'sender' => $sender
            );

            // print_r($dati);

            // headers
            // NOTA se la risposta del login non contiene il punto e virgola $auths[ 1 ] non esiste e PHP scrive un notice;
            // la chiamata parte lo stesso, e Skebby la rifiuta per la session_key mancante
            $headers = array(
                'user_key' => $auths[0],
                'Session_key' => $auths[1]
            );

            // log
            logWrite('invio SMS a: ' . implode(',', $to) . ' da: ' . $sender . PHP_EOL . print_r($dati, true), 'skebby');

            // invio
            $result = restCall(
                $url . 'sms',
                METHOD_POST,
                $dati,
                'application/json',
                'application/json',
                $status,
                $headers
            );

            // log
            logWrite('esito invio: ' . print_r($result, true), 'skebby');

            // debug
            // var_dump( json_decode( $status, true ) );
            // var_dump($status);
            // var_dump($result);

            // risultato
            if (isset( $result['result']) && $result['result'] == 'OK') {
                return true;
            } else {
                logWrite('fallito invio: ' . print_r($result, true), 'skebby', LOG_ERR);
                return false;
            }
        } else {

            // log
            logWrite('errore di autenticazione su Skebby: ' . $auth, 'skebby', LOG_CRIT);

            // risultato
            return false;
        }

        // risultato
        return $result;

    }
