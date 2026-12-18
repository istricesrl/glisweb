<?php

    /**
     * libreria per l'invio di SMS tramite Ehiweb
     *
     * Questa libreria raccoglie le funzioni che mandano SMS attraverso l'API HTTP di Ehiweb ( apisms.it ). Le funzioni
     * comuni a tutti i provider ( normalizzazione dei numeri, coda sms_out, template ) stanno in _src/_lib/_sms.tools.php:
     * qui c'è solo la chiamata specifica, che il task di invio della coda sceglie in base al tipo di server.
     *
     * introduzione
     * ============
     * Ehiweb riceve l'SMS con una POST multipart/form-data all'indirizzo https://secure.apisms.it/http/send_sms, con le
     * credenziali dell'account ( authlogin e authpasswd ), l'identificativo dell'API ( id_api ), il numero del
     * destinatario in forma internazionale senza il più, e il testo e il mittente codificati in base64. Risponde in
     * testo semplice, con una stringa che comincia con il più se l'invio è stato accettato.
     *
     * Le credenziali e l'id_api stanno nella configurazione del server SMS ( modulo _SM000.sms ), quindi nello shadow
     * del progetto e non nei config.* versionati; il task _mod/_SM000.sms/_src/_api/_task/_sms.queue.send.php le legge da
     * lì e chiama ehiwebSend() per ogni SMS della coda.
     *
     * costanti
     * ========
     * Questa libreria non definisce costanti; usa METHOD_POST definita dal framework e le costanti LOG_* di PHP.
     *
     * funzioni
     * ========
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * ehiwebSend()                     | manda un SMS a uno o più destinatari tramite Ehiweb
     *
     * dipendenze
     * ==========
     * Questa libreria usa restCall() di _src/_lib/_rest.tools.php per la chiamata HTTP, string2smsNumber() di
     * _src/_lib/_sms.tools.php per normalizzare il destinatario e logWrite() per il log ehiweb.
     *
     * @file
     *
     */

    /**
     * manda un SMS a uno o più destinatari tramite Ehiweb
     *
     * Questa funzione normalizza il destinatario con string2smsNumber(), toglie il più iniziale come vuole Ehiweb,
     * traslittera il testo in ASCII e lo manda con una POST multipart; scrive nel log ehiweb l'invio e il suo esito.
     * Se i destinatari sono un array chiama se stessa per ciascuno, e basta un invio fallito perché il risultato
     * complessivo sia false; un array vuoto è un errore, perché un risultato NULL il task di invio lo leggerebbe come
     * un successo.
     *
     * Il mittente può essere una stringa o un array nome => numero come quelli della coda sms_out: in quel caso si usa
     * il primo valore.
     *
     * @param       string      $testo      il testo del messaggio
     * @param       mixed       $to         il destinatario, o un array di destinatari
     * @param       string      $user       il login dell'account Ehiweb
     * @param       string      $pasw       la password dell'account Ehiweb
     * @param       mixed       $from       il mittente, stringa o array nome => numero
     * @param       string      $id_api     l'identificativo dell'API Ehiweb
     * @param       string      $url        l'indirizzo dell'API di invio
     *
     * @return      boolean                 true se Ehiweb ha accettato tutti gli invii, false altrimenti
     *
     */
    function ehiwebSend( $testo, $to, $user = NULL, $pasw = NULL, $from = NULL, $id_api = NULL, $url = 'https://secure.apisms.it/http/send_sms' ) {

        // risultato
        $result = NULL;

        // destinatari multipli
        if( is_array( $to ) ) {

            // NOTA senza destinatari il risultato resterebbe NULL, che il task di invio legge come un successo
            if( empty( $to ) ) {
                logWrite( 'invio senza destinatari', 'ehiweb', LOG_WARNING );
                return false;
            }

            // invio multiplo
            foreach( $to as $ds ) {
                $rs = ehiwebSend( $testo, $ds, $user, $pasw, $from, $id_api, $url );
                if( $result !== false ) { $result = $rs; }
            }

        } else {

            // se il mittente è un array
            // NOTA $sender ( il nome, cioè la prima chiave ) non è usato: a Ehiweb arriva il primo valore
            if( is_array( $from ) ) {
                $keys = array_keys( $from );
                $sender = array_shift( $keys );
                $from = array_shift( $from );
            }

            // pulizia destinatario
            // NOTA Ehiweb vuole il numero internazionale senza il +; fino al 2026-09-30 qui si toglievano gli zeri iniziali e si
            // aggiungeva 39 solo se mancava, quindi un cellulare italiano 39x restava senza prefisso e uno fisso perdeva lo 0
            $to = string2smsNumber( $to );

            // destinatario senza cifre
            if( $to === false ) {
                logWrite( 'destinatario senza cifre', 'ehiweb', LOG_WARNING );
                return false;
            }

            // tolgo il +
            $to = ltrim( $to, '+' );

            // pulisco il body
            // $testo = filter_var( $testo, FILTER_SANITIZE_FULL_SPECIAL_CHARS );
            $testo = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $testo);

            // log
            logWrite( 'invio a ' . $to . ' da ' . $from . ': ' . $testo, 'ehiweb' );

            // invio
            $result = restCall(
                $url,
                METHOD_POST,
                array(
                    'authlogin' => $user,
                    'authpasswd' => $pasw,
                    'body' => base64_encode( $testo ),
                    'destination' => $to,
                    'id_api' => $id_api,
                    'sender' => base64_encode( $from )
                ),
                'multipart/form-data',
                'text/plain',
                $status
            );

            // debug
            // var_dump( $status );
            // var_dump( $result );

            // risultato
            if( substr( $result, 0, 1 ) == '+' ) {
                logWrite( 'SMS inviato: ' . $result, 'ehiweb', LOG_NOTICE );
                return true;
            } else {
                logWrite( 'fallito invio a ' . $to . ': ' . $result, 'ehiweb', LOG_ERR );
                return false;
            }

        }

        // risultato
        return $result;

    }
