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
     *
     * il link di recupero
     * ===================
     * Il link con cui si riapre un carrello abbandonato porta l'id del carrello, il suo timestamp di inserimento e una
     * firma HMAC dei due, calcolata con una chiave che resta sul server; il runlevel 710 riapre il carrello solo se la
     * firma corrisponde. Senza chiave la funzione restituisce NULL: il link non si compone e non si accetta.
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
