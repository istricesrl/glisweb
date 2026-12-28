<?php

    /**
     * test del coupon del carrello
     *
     * dal 2026-12-28 il coupon del carrello si applica solo per codice ( __carrello__[codice_coupon] ), che la
     * controller traduce in coupon.id; un id_coupon nella richiesta viene tolto da filtraRichiestaCarrello() e il
     * carrello resta senza coupon; i carrelli si riconoscono dal nome dell'intestatario e i coupon dal codice, che
     * portano il prefisso TEST-E2E-
     *
     */

    class carrelloCouponCest {

        // pulizia prima del test
        public function _before( FrontendTester $I ) {

            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );
            $I->deleteTestRecords( 'coupon', 'codice' );

        }

        // pulizia dopo il test
        public function _after( FrontendTester $I ) {

            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );
            $I->deleteTestRecords( 'coupon', 'codice' );

        }

        // crea un coupon multiuso senza limiti di data e ne restituisce id e codice
        protected function creaCoupon( FrontendTester $I ) {

            $codice = substr( $I->grabTestName( 'cp' ), 0, 32 );

            $id = $I->haveInDatabase( 'coupon', array(
                'codice' => $codice,
                'nome' => $codice,
                'sconto_fisso' => 1,
                'se_multiuso' => 1,
                'timestamp_inserimento' => time()
            ) );

            return array( $id, $codice );

        }

        // un articolo con un prezzo, perche' lo sconto del coupon si ripartisce sul totale
        protected function articoloConPrezzo( FrontendTester $I ) {

            $articolo = $I->grabFromDatabase( 'SELECT id_articolo FROM prezzi WHERE id_articolo IS NOT NULL AND prezzo > 0 ORDER BY id DESC LIMIT 1' );
            if( empty( $articolo ) ) {
                $I->markTestSkipped( 'il deploy non ha articoli con un prezzo' );
            }

            return $articolo;

        }

        // apre un carrello con la richiesta data e ne restituisce l'id
        protected function apriCarrello( FrontendTester $I, $nome, $parametri ) {

            global $cf;
            // il deploy puo' togliere il carrello pubblico ( p.es. glisweb.istricesrl.it, che non vende )
            if( empty( $cf['contents']['pages']['carrello'] ) ) {
                $I->markTestSkipped( 'il deploy non ha la pagina carrello' );
            }

            // la pagina del carrello e non la home: dove / e' rediretta il redirect arriva prima dei controller del carrello
            $I->amOnPageId( 'carrello', array( '__carrello__' => array_merge( $parametri, array( 'intestazione_nome' => $nome ) ) ) );

            $id = $I->grabFromDatabase( 'SELECT id FROM carrelli WHERE intestazione_nome = ?', array( $nome ) );
            if( empty( $id ) ) {
                $I->fail( 'carrello ' . $nome . ' non creato, vedi var/log/test/cart' );
            }

            return $id;

        }

        // il filtro toglie l'id del coupon del carrello e lascia il codice ( gira anche dove la pagina carrello non c'e' )
        public function filtroTogliIdCoupon( FrontendTester $I ) {

            $r = array( 'id_coupon' => 1, 'codice_coupon' => 'ABC', 'intestazione_nome' => 'x' );
            $tolti = filtraRichiestaCarrello( $r );

            $I->assertArrayNotHasKey( 'id_coupon', $r );
            $I->assertEquals( 'ABC', $r['codice_coupon'] );
            $I->assertContains( 'id_coupon=1', $tolti );

        }

        // un id di coupon nella richiesta non applica il coupon
        public function couponPerIdIgnorato( FrontendTester $I ) {

            list( $coupon, $codice ) = $this->creaCoupon( $I );
            $articolo = $this->articoloConPrezzo( $I );

            $id = $this->apriCarrello( $I, $I->grabTestName( 'coupon-id' ), array(
                'id_coupon' => $coupon,
                '__articolo__' => array( 'id_articolo' => $articolo, 'quantita' => 1 )
            ) );

            $I->assertEmpty( $I->grabFromDatabase( 'SELECT id_coupon FROM carrelli WHERE id = ?', array( $id ) ) );

        }

        // il codice del coupon lo applica ( controllo: il coupon del test e' valido )
        public function couponPerCodiceApplicato( FrontendTester $I ) {

            list( $coupon, $codice ) = $this->creaCoupon( $I );
            $articolo = $this->articoloConPrezzo( $I );

            $id = $this->apriCarrello( $I, $I->grabTestName( 'coupon-codice' ), array(
                'codice_coupon' => $codice,
                '__articolo__' => array( 'id_articolo' => $articolo, 'quantita' => 1 )
            ) );

            $I->assertEquals( $coupon, $I->grabFromDatabase( 'SELECT id_coupon FROM carrelli WHERE id = ?', array( $id ) ) );

        }

    }
