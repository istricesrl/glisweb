<?php

    /**
     * test del listener delle notifiche IPN di PayPal
     *
     * il listener ( _src/_api/_paypal.listener.php ) registra un pagamento solo se PayPal conferma la notifica
     * ( VERIFIED ) e se destinatario, valuta e importo tornano col conto configurato e col carrello; le funzioni di
     * controllo si provano direttamente, il listener con una POST; il postback va al finto REST, che risponde VERIFIED o
     * INVALID come prepara il test; i carrelli si riconoscono dal nome dell'intestatario che porta il prefisso TEST-E2E-
     *
     */

    class paypalListenerCest {

        // pulizia prima del test
        public function _before( FrontendTester $I ) {

            \Helper\RestMock::pulisci();
            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );

        }

        // pulizia dopo il test
        public function _after( FrontendTester $I ) {

            \Helper\RestMock::pulisci();
            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );

        }

        // scrive un carrello arrivato al checkout e non pagato
        protected function carrello( FrontendTester $I ) {

            return $I->haveInDatabase( 'carrelli', array(
                'intestazione_nome' => $I->grabTestName( 'paypal' ),
                'timestamp_checkout' => time() - 60,
                'timestamp_inserimento' => time() - 60
            ) );

        }

        // manda una notifica al listener e restituisce lo status HTTP
        protected function notifica( $campi ) {

            global $cf;

            $ch = curl_init( rtrim( $cf['site']['url'], '/' ) . '/_mod/_4170.ecommerce/_src/_api/_paypal.listener.php' );
            curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
            curl_setopt( $ch, CURLOPT_TIMEOUT, 30 );
            curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, false );
            curl_setopt( $ch, CURLOPT_SSL_VERIFYHOST, 0 );
            curl_setopt( $ch, CURLOPT_USERAGENT, getenv( 'GLISWEB_TEST_USER_AGENT' ) );
            curl_setopt( $ch, CURLOPT_POST, true );
            curl_setopt( $ch, CURLOPT_POSTFIELDS, http_build_query( $campi ) );
            curl_exec( $ch );
            $status = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
            curl_close( $ch );

            return $status;

        }

        // l'indirizzo della verifica si ricava da quello del pagamento, salvo che sia configurato
        public function urlVerifica( FrontendTester $I ) {

            $I->assertEquals( 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr', paypalUrlVerifica( 'https://www.sandbox.paypal.com/cgi-bin/webscr' ) );
            $I->assertEquals( 'https://ipnpb.paypal.com/cgi-bin/webscr', paypalUrlVerifica( 'https://www.paypal.com/cgi-bin/webscr' ) );
            $I->assertEquals( 'https://esempio.test/ipn', paypalUrlVerifica( 'https://www.paypal.com/cgi-bin/webscr', 'https://esempio.test/ipn' ) );
            $I->assertNull( paypalUrlVerifica( '' ) );

        }

        // destinatario, valuta e importo devono tornare
        public function controlloNotifica( FrontendTester $I ) {

            $n = array( 'receiver_email' => 'Negozio@esempio.test', 'mc_currency' => 'EUR', 'mc_gross' => '12.50' );

            $I->assertNull( paypalControllaNotifica( $n, 'negozio@esempio.test', 12.5 ) );
            $I->assertNull( paypalControllaNotifica( $n, 'negozio@esempio.test' ) );
            $I->assertNotNull( paypalControllaNotifica( $n, NULL, 12.5 ) );
            $I->assertNotNull( paypalControllaNotifica( $n, 'altro@esempio.test', 12.5 ) );
            $I->assertNotNull( paypalControllaNotifica( $n, 'negozio@esempio.test', false ) );
            $I->assertNotNull( paypalControllaNotifica( $n, 'negozio@esempio.test', 99.0 ) );
            $I->assertNotNull( paypalControllaNotifica( array_merge( $n, array( 'mc_currency' => 'USD' ) ), 'negozio@esempio.test', 12.5 ) );
            $I->assertNotNull( paypalControllaNotifica( array_merge( $n, array( 'mc_gross' => 'abc' ) ), 'negozio@esempio.test', 12.5 ) );

        }

        // una notifica che PayPal non conferma non registra il pagamento
        public function notificaNonConfermata( FrontendTester $I ) {

            global $cf;
            $id = $this->carrello( $I );

            if( \Helper\RestMock::attivo() ) {
                \Helper\RestMock::risposta( 'POST', '#^/cgi-bin/webscr$#', 'INVALID' );
            }

            $status = $this->notifica( array(
                'item_number' => $id,
                'payment_status' => 'Completed',
                'mc_gross' => '0.01',
                'mc_currency' => 'EUR',
                'receiver_email' => $cf['ecommerce']['providers']['paypal']['business'] ?? 'negozio@esempio.test',
                'txn_id' => 'TEST-E2E-1'
            ) );

            $I->assertEquals( 403, $status );
            $I->assertEmpty( $I->grabFromDatabase( 'SELECT timestamp_pagamento FROM carrelli WHERE id = ?', array( $id ) ) );

        }

    }
