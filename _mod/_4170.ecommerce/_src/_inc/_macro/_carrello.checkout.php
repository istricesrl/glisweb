<?php

    /**
     * NOTA
     * - gestire il checkout diretto (contrassegno e bonifico eccetera)
     */

// error_reporting(E_ALL);
// ini_set("display_errors", 1);

    // stato del carrello in sessione, letto dal database
    $statoCheckout = ( isset( $_SESSION['carrello']['id'] ) ) ? mysqlSelectRow(
        $cf['mysql']['connection'],
        'SELECT provider_pagamento, timestamp_pagamento FROM carrelli WHERE id = ?',
        array( array( 's' => $_SESSION['carrello']['id'] ) )
    ) : NULL;

    // provider di pagamento scelto per il carrello
    $providerCheckout = ( ! empty( $statoCheckout['provider_pagamento'] ) && isset( $cf['ecommerce']['profile']['provider'][ $statoCheckout['provider_pagamento'] ] ) )
        ? $cf['ecommerce']['profile']['provider'][ $statoCheckout['provider_pagamento'] ] : NULL;

    // questa pagina chiude solo i carrelli da pagare offline ( contanti, bonifico, ... ): quelli pagati online li
    // chiude il listener del provider, a pagamento confermato, e un carrello già pagato non si chiude due volte
    if( empty( $statoCheckout ) ) {

        logWrite( 'nessun carrello trovato al checkout', 'carrelli', LOG_WARNING );

    } elseif( empty( $providerCheckout['available'] ) || ! isset( $providerCheckout['action'] ) || $providerCheckout['action'] != 'carrello.checkout' ) {

        logWrite( 'checkout rifiutato per il carrello ' . $_SESSION['carrello']['id'] . ': il metodo di pagamento non si chiude da questa pagina', 'ecommerce', LOG_WARNING );

    } elseif( ! empty( $statoCheckout['timestamp_pagamento'] ) ) {

        logWrite( 'checkout rifiutato per il carrello ' . $_SESSION['carrello']['id'] . ': carrello già pagato', 'ecommerce', LOG_WARNING );

    } else {

		// normalizzazione ID carrello
		$idCarrello = $_SESSION['carrello']['id'];

        // nome del file di ricevuta
		$fileRicevuta = DIR_VAR_SPOOL_PAYMENT . 'diretti/' . sprintf( '%08d', $_SESSION['carrello']['id'] ) . '.log';

        // imposto la timestamp di checkout
        $_SESSION['carrello']['timestamp_checkout'] = time();
        $_SESSION['carrello']['provider_checkout'] = basename( __FILE__ );

        // registro il checkout
        $ct['etc']['esito'] = mysqlInsertRow(
            $cf['mysql']['connection'],
            array(
                'id'						=> $_SESSION['carrello']['id'],
                'session'					=> NULL,
                'provider_checkout'			=> $_SESSION['carrello']['provider_checkout'],
                'timestamp_checkout'		=> $_SESSION['carrello']['timestamp_checkout']
            ),
            'carrelli'
        );

        // controller post checkout
        $cnts = glob( glob2custom( DIR_MOD_ATTIVI . '_src/_inc/_controllers/_checkout.finally.success.php' ), GLOB_BRACE );

        // ordinamento delle controller
        sort( $cnts );

        // debug
        // die( print_r( $cnts ) );

        // log
        appendToFile( 'checkout diretto: ' . $_SESSION['carrello']['provider_checkout'] . '/' . $_SESSION['carrello']['timestamp_checkout'] . PHP_EOL, $fileRicevuta );
        appendToFile( 'controller post checkout trovate: ' . print_r( $cnts, true ), $fileRicevuta );

        // inclusione delle controller post checkout
        foreach( $cnts as $cnt ) {
            require $cnt;
        }

        // log
        logWrite( 'checkout effettuato con successo per il carrello ' . $_SESSION['carrello']['id'], 'ecommerce', LOG_INFO );

    }
