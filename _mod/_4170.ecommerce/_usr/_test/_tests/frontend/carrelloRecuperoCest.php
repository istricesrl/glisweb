<?php

    /**
     * test del link di recupero dei carrelli abbandonati
     *
     * il runlevel 710 riapre in sessione il carrello indicato dal link di recupero e lo rende di nuovo modificabile,
     * azzerandone timestamp_checkout; il link vale solo con la firma calcolata da carrelloFirmaRecupero() e solo per
     * un carrello non ancora pagato, quindi timestamp_checkout e' il segno che il recupero c'e' stato o no; i
     * carrelli si riconoscono dal nome dell'intestatario che porta il prefisso TEST-E2E-
     *
     */

    class carrelloRecuperoCest {

        // pulizia prima del test
        public function _before( FrontendTester $I ) {

            global $cf;
            // senza la chiave di firma il recupero e' spento
            if( empty( $cf['auth']['jwt']['key'] ) ) {
                $I->markTestSkipped( 'il deploy non ha auth.jwt.secret' );
            }

            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );

        }

        // pulizia dopo il test
        public function _after( FrontendTester $I ) {

            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );

        }

        // scrive un carrello arrivato al checkout e ne restituisce id e timestamp di inserimento
        protected function carrello( FrontendTester $I, $pagato = false ) {

            $ts = time() - 3600;

            $id = $I->haveInDatabase( 'carrelli', array(
                'intestazione_nome' => $I->grabTestName( 'recupero' ),
                'timestamp_checkout' => $ts,
                'timestamp_pagamento' => ( $pagato ) ? $ts : NULL,
                'timestamp_inserimento' => $ts
            ) );

            return array( $id, $ts );

        }

        // apre il link di recupero, con la firma indicata
        protected function recupera( FrontendTester $I, $id, $ts, $firma ) {

            global $cf;
            $p = $cf['ecommerce']['recovery']['parameters'];

            $parametri = array( $p['cart'] => $id, $p['timestamp'] => $ts );
            if( $firma !== NULL ) {
                $parametri[ $p['signature'] ] = $firma;
            }

            $I->amOnPageId( 'privacy', $parametri );

        }

        // il link firmato riapre il carrello
        public function linkFirmato( FrontendTester $I ) {

            global $cf;
            list( $id, $ts ) = $this->carrello( $I );

            $this->recupera( $I, $id, $ts, carrelloFirmaRecupero( $id, $ts, $cf['auth']['jwt']['key'] ) );

            $I->assertEmpty( $I->grabFromDatabase( 'SELECT timestamp_checkout FROM carrelli WHERE id = ?', array( $id ) ) );

        }

        // senza firma, o con una firma sbagliata, il carrello non si tocca
        public function linkSenzaFirma( FrontendTester $I ) {

            list( $id, $ts ) = $this->carrello( $I );

            $this->recupera( $I, $id, $ts, NULL );
            $this->recupera( $I, $id, $ts, str_repeat( '0', 64 ) );

            $I->seeInDatabase( 'carrelli', array( 'id' => $id, 'timestamp_checkout' => $ts ) );

        }

        // un carrello gia' pagato non si riapre nemmeno col link firmato
        public function carrelloPagato( FrontendTester $I ) {

            global $cf;
            list( $id, $ts ) = $this->carrello( $I, true );

            $this->recupera( $I, $id, $ts, carrelloFirmaRecupero( $id, $ts, $cf['auth']['jwt']['key'] ) );

            $I->seeInDatabase( 'carrelli', array( 'id' => $id, 'timestamp_checkout' => $ts ) );

        }

    }
