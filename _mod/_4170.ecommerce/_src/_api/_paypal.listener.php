<?php

    /**
     * listener per le notifiche IPN di PayPal
     *
     * PayPal chiama questo file in background quando un pagamento cambia stato. La notifica non si prende per buona:
     * prima di toccare il carrello la si rimanda a PayPal con cmd=_notify-validate ( paypalUrlVerifica() ) e si
     * prosegue solo se PayPal risponde VERIFIED; poi paypalControllaNotifica() verifica che il destinatario sia il
     * conto configurato e, per un pagamento completato, che valuta e importo siano quelli del carrello nel database
     * ( importoOrdineCarrello() ). Una notifica che non passa riceve un 403 e non scrive niente; un pagamento già
     * registrato non si registra una seconda volta.
     *
     */

    // inclusione del framework
	require '../../../../_src/_config.php';

    // identificativo del carrello
	if( isset( $_POST['item_number'] ) ) {

		// normalizzazione ID carrello
		$idCarrello = (int) $_POST['item_number'];

		// nome del file di ricevuta
		$fileRicevuta = DIR_VAR_SPOOL_PAYMENT . 'paypal/' . sprintf( '%08d', $idCarrello ) . '.log';

		// log
		appendToFile( date( 'Y-m-d H:i:s' ) . ' ricevuta comunicazione IPN' . PHP_EOL, $fileRicevuta );
		appendToFile( print_r( $_POST, true ), $fileRicevuta );

		// controllo campi obbligatori
		$missingFields = array_diff( array( 'item_number', 'payment_status', 'mc_gross' ), array_keys( $_POST ) );

		// configurazione del provider
		$k = ( isset( $cf['ecommerce']['providers']['paypal'] ) ) ? $cf['ecommerce']['providers']['paypal'] : array();

		// motivo del rifiuto della notifica
		$rifiuto = NULL;

		// pagamento già registrato
		$registrato = false;

		// verifica della notifica
		if( count( $missingFields ) === 0 ) {

			if( empty( $k['available'] ) || empty( $k['business'] ) ) {

				// senza un conto configurato non si accetta nessuna notifica
				$rifiuto = 'PayPal non configurato';

			} else {

				// la notifica torna a PayPal tale e quale, preceduta da cmd=_notify-validate
				$esito = restCall(
					paypalUrlVerifica( $k['action_url'], ( isset( $k['ipn_url'] ) ) ? $k['ipn_url'] : NULL ),
					METHOD_POST,
					array_merge( array( 'cmd' => '_notify-validate' ), $_POST ),
					MIME_X_WWW_FORM_URLENCODED,
					NULL,
					$status
				);

				// PayPal risponde VERIFIED in testo ( il finto REST dei test risponde in JSON, quindi tra virgolette )
				if( $status != 200 || ! is_string( $esito ) || trim( $esito, " \t\r\n\"" ) !== 'VERIFIED' ) {

					$rifiuto = 'PayPal non ha confermato la notifica';

				} elseif( $_POST['payment_status'] === 'Completed' ) {

					// un pagamento completato deve tornare col carrello nel database
					$rifiuto = paypalControllaNotifica( $_POST, $k['business'], importoOrdineCarrello( $cf['mysql']['connection'], $idCarrello ) );

					// e si registra una volta sola
					if( $rifiuto === NULL ) {
						$registrato = ! empty( mysqlSelectValue( $cf['mysql']['connection'], 'SELECT timestamp_pagamento FROM carrelli WHERE id = ?', array( array( 's' => $idCarrello ) ) ) );
					}

				} else {

					// per gli altri stati basta il destinatario
					$rifiuto = paypalControllaNotifica( $_POST, $k['business'] );

				}

			}

		}

		// se la notifica non va bene la rifiuto senza toccare il carrello
		if( count( $missingFields ) === 0 && $rifiuto !== NULL ) {

			// log
			logWrite( 'notifica rifiutata per il carrello ' . $idCarrello . ': ' . $rifiuto, 'paypal', LOG_WARNING );
			appendToFile( 'notifica rifiutata: ' . $rifiuto . PHP_EOL, $fileRicevuta );

			// risposta
			http_response_code( 403 );

		// se il pagamento è già registrato non lo registro di nuovo
		} elseif( count( $missingFields ) === 0 && $registrato === true ) {

			// log
			logWrite( 'pagamento già registrato per il carrello ' . $idCarrello, 'paypal', LOG_INFO );
			appendToFile( 'pagamento già registrato' . PHP_EOL, $fileRicevuta );

		// se i campi necessari sono tutti presenti...
		} elseif( count( $missingFields ) === 0 ) {

			// comportamento secondo l'esito
			switch( $_POST['payment_status'] ) {

				// pagamento completato con successo
				case 'Completed':

					// registro il pagamento
					mysqlInsertRow(
						$cf['mysql']['connection'],
						array(
							'id'						=> $idCarrello,
							'session'					=> NULL,
							'provider_checkout'			=> basename( __FILE__ ),
							'timestamp_checkout'		=> time(),
							'timestamp_pagamento'		=> time(),
							'codice_pagamento'			=> ( isset( $_POST['txn_id'] ) ) ? $_POST['txn_id'] : NULL,
							'ordine_pagamento'			=> ( isset( $_POST['payer_id'] ) ) ? $_POST['payer_id'] : NULL,
							'importo_pagamento'			=> $_POST['mc_gross'],
							'status_pagamento'			=> $_POST['payment_status']
						),
						'carrelli'
					);

					// controller post checkout
					$cnts = glob( glob2custom( DIR_MOD_ATTIVI . '_src/_inc/_controllers/_checkout.finally.success.php' ), GLOB_BRACE );

					// ordinamento delle controller
					sort( $cnts );

					// log
					appendToFile( 'controller post checkout trovate: ' . print_r( $cnts, true ), $fileRicevuta );

					// inclusione delle controller post checkout
					foreach( $cnts as $cnt ) {
						require $cnt;
					}

					// log
					logWrite( 'pagamento effettuato con successo per il carrello ' . $idCarrello, 'paypal', LOG_INFO );

				break;

				// pagamento non completato
				default:

					// registro il fallimento del pagamento
					mysqlInsertRow(
						$cf['mysql']['connection'],
						array(
							'id'						=> $idCarrello,
							'status_pagamento'			=> $_POST['payment_status']
						),
						'carrelli'
					);

					// controller post checkout
					$cnts = glob( glob2custom( DIR_MOD_ATTIVI . '_src/_inc/_controllers/_checkout.finally.failure.php' ), GLOB_BRACE );

					// ordinamento delle controller
					sort( $cnts );

					// log
					appendToFile( 'controller post checkout trovate: ' . print_r( $cnts, true ), $fileRicevuta );

					// inclusione delle controller post checkout
					foreach( $cnts as $cnt ) {
						require $cnt;
					}

					// log
					logWrite( 'pagamento non completato per il carrello ' . $idCarrello, 'paypal', LOG_WARNING );
					appendToFile( 'pagamento non completato' . PHP_EOL, $fileRicevuta );

				break;

			}

		} else {

			// log
			appendToFile( 'campi mancanti: ' . print_r( $missingFields, true ), $fileRicevuta );

		}

	} else {

	    // log
		logWrite( 'item_number mancante', 'paypal', LOG_WARNING );

	}
