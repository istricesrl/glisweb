<?php

    /**
     * 
     */

    // debug
    // echo '<pre>' . print_r( $_SESSION['carrello'], true ) . '</pre>';

    // recupero carrelli abbandonati
    // NOTA il link vale solo se la firma corrisponde ( carrelloFirmaRecupero(), con la chiave $cf['auth']['jwt']['key'] ),
    // e riapre solo un carrello non ancora pagato; senza chiave il recupero e' spento
    $recParametri = $cf['ecommerce']['recovery']['parameters'];
    $recCarrello = NULL;
    if( isset( $_REQUEST[ $recParametri['cart'] ] ) && isset( $_REQUEST[ $recParametri['timestamp'] ] ) && isset( $_REQUEST[ $recParametri['signature'] ] ) ) {

        $timestamp = intval( $_REQUEST[ $recParametri['timestamp'] ] );

        $recFirma = carrelloFirmaRecupero(
            $_REQUEST[ $recParametri['cart'] ],
            $timestamp,
            ( isset( $cf['auth']['jwt']['key'] ) ) ? $cf['auth']['jwt']['key'] : NULL
        );

        if( ! empty( $recFirma ) && is_string( $_REQUEST[ $recParametri['signature'] ] ) && hash_equals( $recFirma, $_REQUEST[ $recParametri['signature'] ] ) ) {

            $recCarrello = mysqlSelectRow(
                $cf['mysql']['connection'],
                'SELECT * FROM carrelli WHERE id = ? AND timestamp_inserimento = ? AND timestamp_pagamento IS NULL',
                array(
                    array( 's' => $_REQUEST[ $recParametri['cart'] ] ),
                    array( 's' => $timestamp )
                )
            );

        }

    }

    if( ! empty( $recCarrello['id'] ) ) {

        $_SESSION['carrello'] = $recCarrello;

        $metadati = mysqlQuery( $cf['mysql']['connection'],
            'SELECT * FROM metadati WHERE id_carrello = ?',
            array(
                array( 's' => $_SESSION['carrello']['id'] )
            )
        );

        foreach( $metadati as $meta ) {
            $_SESSION['carrello']['metadati'][ $meta['nome'] ] = $meta['testo'];
        }

        // il carrello riaperto torna modificabile
        $_SESSION['carrello']['timestamp_checkout'] = NULL;

        mysqlInsertRow(
            $cf['mysql']['connection'],
            array(
                'id' => $_SESSION['carrello']['id'],
                'timestamp_checkout' => NULL
            ),
            'carrelli'
        );

        $articoli = mysqlQuery( $cf['mysql']['connection'], 'SELECT carrelli_articoli.*, 
	    articoli.nome AS articolo, prodotti.nome AS prodotto, categorie_prodotti_path( prodotti_categorie.id_categoria ) AS categorie
	    FROM carrelli_articoli 
	    LEFT JOIN articoli ON articoli.id = carrelli_articoli.id_articolo 
	    LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto 
	    LEFT JOIN prodotti_categorie ON prodotti_categorie.id_prodotto = prodotti.id
	    WHERE id_carrello = ?',
            array(
                array( 's' => $_SESSION['carrello']['id'] )
            )
        );

        foreach( $articoli as $articolo ) {
            $_SESSION['carrello']['articoli'][ $articolo['id_articolo'].$articolo['destinatario_id_anagrafica'] ] = $articolo;
        }

    }

/*
    // PayPal
	if( isset( $_REQUEST['item_number'] ) ) {

		// normalizzazione ID carrello
		$_SESSION['carrello']['id'] = $_REQUEST['item_number'];

    }

    // Nexi
	if( isset( $_REQUEST['codTrans'] ) ) {

		// normalizzazione ID carrello
		$_SESSION['carrello']['id'] = $_REQUEST['codTrans'];

    }
*/
    // verifico se il carrello della sessione corrente va chiuso
    // TODO cosa si rompe se spostiamo questo codice dopo la 750 controller?
    // così si eviterebbe che il carrello rimanga aperto per un'apertura di pagina dopo essere stato chiuso
    /* PROVO A SPOSTARLO IN 750 CONTROLLER
    if( isset( $_SESSION['carrello']['id'] ) ) {

        // se non è impostata la timestamp di checkout, la recupero dal database
        if( empty( $_SESSION['carrello']['timestamp_checkout'] ) ) {
            $_SESSION['carrello']['timestamp_checkout'] = mysqlSelectValue(
                $cf['mysql']['connection'],
                'SELECT timestamp_checkout FROM carrelli WHERE id = ?',
                array( array( 's' => $_SESSION['carrello']['id'] ) )
            );
        }

        // se il carrello corrente è chiuso, lo elimino dalla sessione
        if( ! empty( $_SESSION['carrello']['timestamp_checkout'] ) ) {
            $_SESSION['carrello'] = array();
        }

    }
    */

    // debug
    // echo '<pre>' . print_r( $_SESSION['carrello'], true ) . '</pre>';
    // echo '<pre>' . print_r( $_REQUEST['__carrello__'], true ) . '</pre>';
    // die();
