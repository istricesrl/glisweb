<?php

    /**
     * libreria di funzioni per l'e-commerce
     *
     * Questa libreria contiene le funzioni del modulo e-commerce che non dipendono da $cf e $ct.
     *
     * funzioni
     * ========
     * Questa libreria è molto semplice e le sue funzioni non sono divise in gruppi.
     *
     * funzione                     | descrizione
     * -----------------------------|---------------------------------------------------------------
     * carrelloFirmaRecupero()      | calcola la firma del link di recupero di un carrello
     * paypalUrlVerifica()          | indirizzo a cui si chiede a PayPal di confermare una notifica IPN
     * paypalControllaNotifica()    | controlla destinatario, valuta e importo di una notifica IPN confermata
     *
     * il link di recupero
     * ===================
     * Il link con cui si riapre un carrello abbandonato porta l'id del carrello, il suo timestamp di inserimento e una
     * firma HMAC dei due, calcolata con una chiave che resta sul server; il runlevel 710 riapre il carrello solo se la
     * firma corrisponde. Senza chiave la funzione restituisce NULL: il link non si compone e non si accetta.
     *
     * le notifiche IPN di PayPal
     * ==========================
     * Il listener di PayPal ( _src/_api/_paypal.listener.php ) accetta una notifica solo se PayPal la conferma: la
     * rimanda tale e quale a paypalUrlVerifica() con cmd=_notify-validate, e prosegue solo se la risposta è VERIFIED.
     * Poi paypalControllaNotifica() verifica che il pagamento sia arrivato al conto del deploy e, per un pagamento
     * completato, che valuta e importo siano quelli del carrello.
     *
     * @file
     *
     */

    /**
     * calcola la firma del link di recupero di un carrello
     *
     * @param   $id     l'id del carrello
     * @param   $ts     il timestamp di inserimento del carrello
     * @param   $k      la chiave di firma
     *
     * @return  la firma in esadecimale, o NULL se manca uno dei parametri
     *
     */
    function carrelloFirmaRecupero( $id, $ts, $k ) {

        if( empty( $id ) || empty( $ts ) || empty( $k ) || ! is_scalar( $id ) || ! is_scalar( $ts ) ) {
            return NULL;
        }

        return hash_hmac( 'sha256', 'carrello.recupero|' . $id . '|' . $ts, $k );

    }

    /**
     * indirizzo a cui si chiede a PayPal di confermare una notifica IPN
     *
     * Se la configurazione non lo indica lo ricava dall'host di action_url, sostituendo www. con ipnpb.: così un deploy
     * che ha portato action_url in produzione verifica in produzione, e uno rimasto in sandbox verifica in sandbox.
     *
     * @param   $actionUrl  la pagina di pagamento di PayPal ( action_url del provider )
     * @param   $ipnUrl     l'indirizzo di verifica configurato ( ipn_url del provider ), se c'è
     *
     * @return  l'indirizzo di verifica, o NULL se non si ricava
     *
     */
    function paypalUrlVerifica( $actionUrl, $ipnUrl = NULL ) {

        if( ! empty( $ipnUrl ) ) {
            return $ipnUrl;
        }

        $host = parse_url( (string) $actionUrl, PHP_URL_HOST );

        if( empty( $host ) ) {
            return NULL;
        }

        return 'https://' . preg_replace( '/^www\./', 'ipnpb.', $host ) . '/cgi-bin/webscr';

    }

    /**
     * controlla destinatario, valuta e importo di una notifica IPN confermata
     *
     * Il destinatario ( receiver_email o business ) deve essere il conto configurato; se si passa l'importo del carrello,
     * cioè per un pagamento completato, anche valuta e importo pagato devono corrispondere.
     *
     * @param   $n          i campi della notifica
     * @param   $business   il conto PayPal del deploy ( business del provider )
     * @param   $importo    l'importo del carrello, NULL per non controllarlo, false se il carrello non c'è
     * @param   $valuta     la valuta del carrello
     *
     * @return  NULL se la notifica va bene, altrimenti il motivo per cui non va
     *
     */
    function paypalControllaNotifica( $n, $business, $importo = NULL, $valuta = 'EUR' ) {

        if( empty( $business ) ) {
            return 'conto PayPal non configurato';
        }

        $destinatari = array();
        foreach( array( 'receiver_email', 'business' ) as $campo ) {
            if( isset( $n[ $campo ] ) && is_scalar( $n[ $campo ] ) ) {
                $destinatari[] = strtolower( trim( $n[ $campo ] ) );
            }
        }

        if( ! in_array( strtolower( trim( $business ) ), $destinatari, true ) ) {
            return 'destinatario diverso dal conto configurato';
        }

        if( $importo === NULL ) {
            return NULL;
        }

        if( $importo === false ) {
            return 'carrello inesistente';
        }

        if( ! isset( $n['mc_currency'] ) || $n['mc_currency'] !== $valuta ) {
            return 'valuta diversa da ' . $valuta;
        }

        if( ! isset( $n['mc_gross'] ) || ! is_numeric( $n['mc_gross'] ) || abs( round( (float) $n['mc_gross'], 2 ) - round( (float) $importo, 2 ) ) > 0.005 ) {
            return 'importo diverso da quello del carrello';
        }

        return NULL;

    }
