<?php

    /**
     * test della chiusura del carrello dalla pagina di checkout
     *
     * la macro della pagina carrello.checkout chiude il carrello in sessione e lancia le controller post checkout solo per i metodi
     * di pagamento offline, quelli che nel profilo hanno action carrello.checkout; i carrelli pagati online li chiude il
     * listener del provider, e un carrello già pagato non si chiude di nuovo; i carrelli si riconoscono dal nome
     * dell'intestatario che porta il prefisso TEST-E2E-; la macro si esegue direttamente, perché
     * non tutti i deploy col modulo hanno la pagina pubblica del carrello ( glisweb.istricesrl.it non vende )
     *
     */

    class carrelloCheckoutCest {

        // pulizia prima del test
        public function _before( FrontendTester $I ) {

            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );

        }

        // pulizia dopo il test
        public function _after( FrontendTester $I ) {

            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );

        }

        // scrive un carrello col metodo di pagamento dato e ne restituisce l'id
        protected function carrello( FrontendTester $I, $provider, $pagato = false ) {

            return $I->haveInDatabase( 'carrelli', array(
                'intestazione_nome' => $I->grabTestName( 'checkout' ),
                'provider_pagamento' => $provider,
                'timestamp_pagamento' => ( $pagato ) ? time() - 60 : NULL,
                'timestamp_inserimento' => time() - 60
            ) );

        }

        // esegue la macro della pagina di checkout col carrello dato in sessione
        protected function checkout( $id ) {

            global $cf, $ct;

            $sessione = ( isset( $_SESSION ) ) ? $_SESSION : NULL;
            $_SESSION['carrello'] = array( 'id' => $id );

            require dirname( __DIR__, 4 ) . '/_src/_inc/_macro/_carrello.checkout.php';

            $_SESSION = $sessione;

        }

        // un carrello da pagare con un provider online non si chiude dalla pagina di checkout
        public function providerOnlineNonChiuso( FrontendTester $I ) {

            $id = $this->carrello( $I, 'paypal' );
            $this->checkout( $id );

            $I->assertEmpty( $I->grabFromDatabase( 'SELECT timestamp_checkout FROM carrelli WHERE id = ?', array( $id ) ) );

        }

        // un carrello senza metodo di pagamento, o con uno che il negozio non offre, non si chiude
        public function providerSconosciutoNonChiuso( FrontendTester $I ) {

            $id = $this->carrello( $I, NULL );
            $this->checkout( $id );

            $I->assertEmpty( $I->grabFromDatabase( 'SELECT timestamp_checkout FROM carrelli WHERE id = ?', array( $id ) ) );

        }

        // un carrello già pagato non si chiude di nuovo
        public function carrelloPagatoNonChiuso( FrontendTester $I ) {

            $id = $this->carrello( $I, 'bonifico', true );
            $this->checkout( $id );

            $I->assertEmpty( $I->grabFromDatabase( 'SELECT timestamp_checkout FROM carrelli WHERE id = ?', array( $id ) ) );

        }

        // un carrello da pagare offline si chiude
        public function providerOfflineChiuso( FrontendTester $I ) {

            $id = $this->carrello( $I, 'bonifico' );
            $this->checkout( $id );

            $I->assertNotEmpty( $I->grabFromDatabase( 'SELECT timestamp_checkout FROM carrelli WHERE id = ?', array( $id ) ) );

        }

    }
