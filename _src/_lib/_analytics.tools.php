<?php

    /**
     * libreria per l'invio dei dati a Google Analytics
     *
     * Questa libreria contiene le funzioni per inviare eventi a Google Analytics 4 lato server, tramite il Measurement Protocol.
     *
     * introduzione
     * ============
     * Il Measurement Protocol di GA4 permette di registrare eventi senza passare dal JavaScript di Analytics nel browser; il
     * framework lo usa per le conversioni che avvengono lato server, per ora solo l'acquisto al termine del checkout del modulo
     * ecommerce ( _mod/_4170.ecommerce/_src/_inc/_controllers/_checkout.finally.success.php ). Per inviare gli eventi servono
     * l'ID di misurazione dello stream ( G-... ), che il framework legge da $cf['google']['profile']['analytics']['ua'], e
     * l'API secret del Measurement Protocol, che legge da $cf['google']['profile']['analytics']['mp']['secret'].
     *
     * NOTA per creare l'API secret di GA4 MP andare in amministrazione -> stream di dati -> cliccare sullo stream web, e
     * aprire la sezione Measurement Protocol API secrets.
     *
     * Le funzioni che inviavano i dati a Universal Analytics ( analyticsPageHit(), analyticsProductHit(),
     * analyticsEventHit() e analyticsPurchase() ), che Google ha dismesso, sono state tolte il 2026-12-02 e restano nella
     * cronologia dei commit.
     *
     * costanti
     * ========
     * Le costanti definite e utilizzate dalla libreria sono elencate nella seguente tabella.
     *
     * costante                                 | spiegazione
     * -----------------------------------------|--------------------------------------------------------------
     * GA4_MEASUREMENT_URL                      | l'indirizzo base del Measurement Protocol
     * GA4_MEASUREMENT_ENDPOINT_COLLECT         | l'endpoint per l'invio degli eventi
     * GA4_MEASUREMENT_ENDPOINT_DEBUG_COLLECT   | l'endpoint di validazione degli eventi ( al momento non utilizzato )
     *
     * funzioni
     * ========
     * Le funzioni di questa libreria sono divise in gruppi in base al lavoro che svolgono; nei paragrafi successivi le analizzeremo nel dettaglio.
     *
     * funzioni per GA4
     * ----------------
     * Le funzioni in questo gruppo servono per inviare eventi a Google Analytics 4.
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * ga4event()                       | invia uno o più eventi a GA4 tramite il Measurement Protocol
     * ga4purchase()                    | invia a GA4 l'evento di acquisto di un carrello
     *
     * dipendenze
     * ==========
     * Questa libreria ha alcune dipendenze che devono essere soddisfatte per funzionare correttamente. In particolare
     * sono richieste le seguenti funzioni:
     *
     * funzione                         | libreria di appartenenza
     * ---------------------------------|---------------------------------------------------------------
     * restCall()                       | _src/_lib/_rest.tools.php
     * logWrite()                       | _src/_lib/_log.utils.php
     *
     * changelog
     * =========
     * Questa sezione riporta la storia delle modifiche più significative apportate alla libreria.
     *
     * data             | autore               | descrizione
     * -----------------|----------------------|---------------------------------------------------------------
     * 2026-09-24       | Fabio Mosti          | documentazione
     * 2026-12-02       | Fabio Mosti          | tolte le funzioni Universal Analytics e il codice commentato in ga4purchase()
     *
     * licenza
     * =======
     * Questa libreria fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed è distribuita
     * sotto licenza Open Source. Fare riferimento alla pagina GitHub del progetto per i dettagli.
     *
     * @file
     *
     */

    // indirizzo per l'invio dei dati
	define( 'GA4_MEASUREMENT_URL', 'https://www.google-analytics.com/' );
	define( 'GA4_MEASUREMENT_ENDPOINT_COLLECT', 'mp/collect' );
	define( 'GA4_MEASUREMENT_ENDPOINT_DEBUG_COLLECT', 'debug/mp/collect' );

    /**
     * FUNZIONI PER GA4
     */

    /**
     * invia uno o più eventi a GA4 tramite il Measurement Protocol
     *
     * Questa funzione invia in POST, codificato in JSON, il payload $e all'endpoint mp/collect del Measurement Protocol, per lo
     * stream indicato da $ua e con l'API secret $secret, e scrive nel log analytics l'endpoint, il payload e la risposta. Il
     * payload è quello previsto da Google, con le chiavi client_id ed events ( vedi ga4purchase() per un esempio ).
     *
     * NOTA l'endpoint di produzione risponde con successo anche agli eventi malformati, che vengono semplicemente scartati: per
     * sapere se un evento è valido lo si manda all'endpoint GA4_MEASUREMENT_ENDPOINT_DEBUG_COLLECT, che restituisce gli errori
     * di validazione. La funzione non restituisce né controlla l'esito della chiamata.
     *
     * @param       string      $ua         l'ID di misurazione dello stream GA4 ( G-... )
     * @param       string      $secret     l'API secret del Measurement Protocol
     * @param       array       $e          il payload da inviare, con le chiavi client_id ed events
     *
     * @return      void
     *
	 */
	function ga4event( $ua, $secret, $e ) {

		$url = GA4_MEASUREMENT_URL . GA4_MEASUREMENT_ENDPOINT_COLLECT . '?measurement_id='.$ua.'&api_secret='.$secret;

		$response = restCall(
			$url,
			METHOD_POST,
			$e,
			MIME_APPLICATION_JSON,
			NULL,
			$status
		);

		logWrite( GA4_MEASUREMENT_URL . GA4_MEASUREMENT_ENDPOINT_COLLECT . PHP_EOL . print_r( $e, true ) . PHP_EOL . $response, 'analytics' );

		// print_r( $response );
		// var_dump( $status );

	}

    /**
     * invia a GA4 l'evento di acquisto di un carrello
     *
     * Questa funzione compone l'evento purchase di GA4 a partire da un carrello concluso e lo invia con ga4event(). La
     * transazione ha come ID l'ID del carrello e come valore il prezzo lordo finale, la valuta è sempre EUR e spedizione e tasse
     * valgono zero; ogni articolo diventa un item con ID, descrizione, prezzo lordo unitario e quantità. Coupon e sconti non
     * vengono inviati, perché valorizzati a NULL mandano in errore la chiamata ( si vedano le NOTA nel corpo ). Il client_id è
     * l'ID della sessione PHP, quindi l'acquisto non viene collegato alla sessione di Analytics del browser.
     *
     * NOTA il carrello non dice in che valuta sono i prezzi, per questo la valuta inviata è sempre EUR; un carrello senza
     * articoli manda l'evento con items vuoto.
     *
     * @param       string      $ua         l'ID di misurazione dello stream GA4 ( G-... )
     * @param       string      $secret     l'API secret del Measurement Protocol
     * @param       array       $carrello   il carrello, con le chiavi id, prezzo_lordo_finale e articoli ( codice_articolo o id_articolo, descrizione, prezzo_lordo_unitario, quantita )
     *
     * @return      void
     *
	 */
	function ga4purchase( $ua, $secret, $carrello ) {

		// articoli del carrello
		$items = array();

		foreach( $carrello['articoli'] as $item ) {
			$items[] = array(
				// l'id dell'articolo e' numerico dal 02/03/2026: ad Analytics va il codice, che il carrello tiene in
				// codice_articolo ( _mod/_4170.ecommerce/_src/_config/_750.controller.php )
				'item_id' => $item['codice_articolo'] ?? $item['id_articolo'],
				'item_name' => $item['descrizione'],
// NOTA inserire il coupon solo se c'è, altrimenti va in errore
//				'coupon' => NULL,
				'currency' => 'EUR',
// NOTA inserire lo sconto solo se c'è, altrimenti va in errore
//				'discount' => $item['sconto_valore'],
				'price' => $item['prezzo_lordo_unitario'],
				'quantity' => sprintf( '%0.0F', $item['quantita'] )
			);
		}

		// evento di acquisto
		$e = array(
			'client_id' => session_id(),
			'events' => array(
				array(
					'name' => 'purchase',
					'params' => array(
						'currency' => 'EUR',
						'transaction_id' => $carrello['id'],
						'value' => sprintf( '%0.2F', $carrello['prezzo_lordo_finale'] ),
// NOTA inserire il coupon solo se c'è, altrimenti va in errore
//						'coupon' => $carrello['codice_coupon'],
						'shipping' => 0.0,
						'tax' => 0.0,
						'items' => $items
					)
				)
			)
		);

		// print_r( $e );

		// invio
		ga4event( $ua, $secret, $e );

	}

