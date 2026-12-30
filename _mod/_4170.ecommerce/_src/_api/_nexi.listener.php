<?php

	// dati grezzi
	$rawData = file_get_contents('php://input');

	// debug
	// $h = fopen( '../../../../var/spool/payment/debug.log', 'a+' );
	// fwrite( $h, date( 'Y-m-d H:i:s' ) . ' ' . $rawData . PHP_EOL );
	// fclose( $h );

	// inclusione del framework
	require '../../../../_src/_config.php';

	// decodifica dati
	$xpay = json_decode( $rawData, true );

	// allineamento dei dati con il vecchio sistema
	if( empty( $_REQUEST['codTrans'] ) && ! empty( $xpay['operation'] ) ) {
		$_REQUEST['codTrans'] = $xpay['operation']['orderId'];
		$_REQUEST['alias'] = $xpay['operation']['channel'];
		$_REQUEST['mac'] = $xpay['securityToken'];
		$_REQUEST['importo'] = $xpay['operation']['operationAmount'];
		$_REQUEST['divisa'] = $xpay['operation']['operationCurrency'];
		$_REQUEST['esito'] = $xpay['operation']['operationResult'];
		$_REQUEST['codAut'] = $xpay['operation']['additionalData']['authorizationCode'];
		$_REQUEST['messaggio'] = $xpay['operation']['eventId'];
		logger( 'dettaglio comunicazione XPay:' . print_r( $xpay, true ), 'nexi' );
	}

	// log
	logger( 'attivato listener Nexi:' . print_r( $_REQUEST, true ), 'nexi' );

	// identificativo del carrello
	if( isset( $_REQUEST['codTrans'] ) ) {

		// normalizzazione ID carrello
		$idCarrello = $_REQUEST['codTrans'];

		// nome del file di ricevuta
		$fileRicevuta = DIR_VAR_SPOOL_PAYMENT . 'nexi/' . sprintf( '%08d', $_REQUEST['codTrans'] ) . '.log';

		// log
		appendToFile( date( 'Y-m-d H:i:s' ) . ' ricevuta comunicazione IPN' . PHP_EOL, $fileRicevuta );
		appendToFile( print_r( $_REQUEST, true ), $fileRicevuta );

		// controllo campi obbligatori
		$missingFields = array_diff( array( 'codTrans', 'alias', 'mac', 'importo', 'divisa', 'esito', 'codAut', 'messaggio' ), array_keys( $_REQUEST ) );

		// verifica dell'autenticità della notifica: senza, chiunque conosca l'URL del listener può segnare pagato un carrello
		$autentica = false;
		if( isset( $_REQUEST['mac'] ) && is_string( $_REQUEST['mac'] ) && $_REQUEST['mac'] !== '' ) {

			// pagina ospitata: il securityToken deve essere uno di quelli che Nexi ha restituito all'avvio del pagamento
			if( ! empty( $xpay['operation'] ) ) {
				$tokens = readFromFile( DIR_VAR_SPOOL_PAYMENT . 'nexi/' . sprintf( '%08d', $idCarrello ) . '.token', FILE_READ_AS_ARRAY );
				foreach( (array) $tokens as $token ) {
					if( is_string( $token ) && $token !== '' && hash_equals( $token, $_REQUEST['mac'] ) ) {
						$autentica = true;
					}
				}

			// vecchio pagamento semplice: MAC dell'esito calcolato con la chiave del profilo nexi-semplice
			} else {
				$macKey = ( isset( $cf['ecommerce']['profile']['provider']['nexi-semplice']['key'] ) ) ? $cf['ecommerce']['profile']['provider']['nexi-semplice']['key'] : NULL;
				if( ! empty( $macKey ) ) {
					$macAtteso = sha1(
						'codTrans=' . $_REQUEST['codTrans'] .
						'esito=' . ( isset( $_REQUEST['esito'] ) ? $_REQUEST['esito'] : '' ) .
						'importo=' . ( isset( $_REQUEST['importo'] ) ? $_REQUEST['importo'] : '' ) .
						'divisa=' . ( isset( $_REQUEST['divisa'] ) ? $_REQUEST['divisa'] : '' ) .
						'data=' . ( isset( $_REQUEST['data'] ) ? $_REQUEST['data'] : '' ) .
						'orario=' . ( isset( $_REQUEST['orario'] ) ? $_REQUEST['orario'] : '' ) .
						'codAut=' . ( isset( $_REQUEST['codAut'] ) ? $_REQUEST['codAut'] : '' ) .
						$macKey
					);
					$autentica = hash_equals( $macAtteso, strtolower( $_REQUEST['mac'] ) );
				}
			}

		}

		// se la notifica non è autentica la rifiuto senza toccare il carrello
		if( count( $missingFields ) === 0 && $autentica !== true ) {

			// log
			logWrite( 'notifica rifiutata per il carrello ' . $idCarrello . ': securityToken o MAC non valido', 'nexi', LOG_WARNING );
			appendToFile( 'notifica rifiutata: securityToken o MAC non valido' . PHP_EOL, $fileRicevuta );

			// risposta
			http_response_code( 403 );

		// se i campi necessari sono tutti presenti...
		} elseif( count( $missingFields ) === 0 ) {

			// comportamento secondo l'esito
			switch( $_REQUEST['esito'] ) {

				// pagamento completato con successo
				case 'OK':
				case 'EXECUTED':

					// registro il pagamento
					mysqlInsertRow(
						$cf['mysql']['connection'],
						array(
							'id'						=> $_REQUEST['codTrans'],
							'session'					=> NULL,
							'provider_checkout'			=> basename( __FILE__ ),
							'timestamp_checkout'		=> time(),
							'timestamp_pagamento'		=> time(),
							'codice_pagamento'			=> $_REQUEST['codAut'],
							'importo_pagamento'			=> ( $_REQUEST['importo'] / 100 ),
							'status_pagamento'			=> $_REQUEST['esito']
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
					logWrite( 'pagamento effettuato con successo per il carrello ' . $_REQUEST['codTrans'], 'nexi', LOG_INFO );

				break;

				// pagamento non completato
				default:

					// un carrello già pagato non si tocca: una notifica negativa arrivata dopo quella di successo
					// sovrascriverebbe lo status del pagamento
					if( mysqlSelectValue( $cf['mysql']['connection'], 'SELECT timestamp_pagamento FROM carrelli WHERE id = ?', array( array( 's' => $_REQUEST['codTrans'] ) ) ) ) {
						logWrite( 'esito ' . $_REQUEST['esito'] . ' ignorato per il carrello già pagato ' . $_REQUEST['codTrans'], 'nexi', LOG_WARNING );
						appendToFile( 'esito ignorato, il carrello risulta già pagato' . PHP_EOL, $fileRicevuta );
						break;
					}

					// registro il fallimento del pagamento
					mysqlInsertRow(
						$cf['mysql']['connection'],
						array(
							'id'						=> $_REQUEST['codTrans'],
							'status_pagamento'			=> $_REQUEST['esito']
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
					logWrite( 'pagamento non completato per il carrello ' . $_REQUEST['codTrans'], 'nexi', LOG_WARNING );
					appendToFile( 'pagamento non completato' . PHP_EOL, $fileRicevuta );

				break;

			}

		} else {

			// log
			appendToFile( 'campi mancanti: ' . print_r( $missingFields, true ), $fileRicevuta );
			
		}

	} else {

	    // log
		logWrite( 'codTrans mancante', 'nexi', LOG_WARNING );

	}
