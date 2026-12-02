<?php

    /**
     * test dei task dei segnalibri di sessione ( /task/bookmark.add e /task/bookmark.del )
     *
     * scritto il 02/12/2026, quando i due task sono arrivati su latest da glisweb: latest li chiamava già dai form e
     * dalle viste senza averli; il del di glisweb faceva l'unset senza guardare i parametri
     *
     * i test verificano che add aggiunga un elemento e, chiamato di nuovo sullo stesso, lo tolga ( l'interruttore è
     * _src/_config/_715.session.php ), che del tolga l'elemento indicato e lasci gli altri, e che del senza parametri
     * o con un elemento che non c'è risponda senza errori e senza toccare niente; che l'anonimo sia respinto lo
     * verifica taskPrivilegiStandardCest
     *
     */

    class bookmarkCest {

        // add aggiunge, e sullo stesso elemento toglie
        public function aggiuntaEInterruttore( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );

            $w = $this->chiama( $I, '/task/bookmark.add?__work__[anagrafica][items][TEST-E2E-1][id]=TEST-E2E-1&__work__[anagrafica][items][TEST-E2E-1][label]=prova' );
            $I->assertEquals( 'prova', $w['anagrafica']['items']['TEST-E2E-1']['label'] ?? NULL );

            $w = $this->chiama( $I, '/task/bookmark.add?__work__[anagrafica][items][TEST-E2E-1][id]=TEST-E2E-1' );
            $I->assertFalse( isset( $w['anagrafica']['items']['TEST-E2E-1'] ), 'il secondo add sullo stesso elemento non lo ha tolto' );

        }

        // del toglie l'elemento indicato e lascia gli altri
        public function rimozione( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );

            $this->chiama( $I, '/task/bookmark.add?__work__[anagrafica][items][TEST-E2E-1][id]=TEST-E2E-1&__work__[anagrafica][items][TEST-E2E-2][id]=TEST-E2E-2' );

            $w = $this->chiama( $I, '/task/bookmark.del?__key__=anagrafica&__item__=TEST-E2E-1' );
            $I->assertFalse( isset( $w['anagrafica']['items']['TEST-E2E-1'] ), 'del non ha tolto l\'elemento' );
            $I->assertTrue( isset( $w['anagrafica']['items']['TEST-E2E-2'] ), 'del ha tolto anche l\'altro elemento' );

            $this->chiama( $I, '/task/bookmark.del?__key__=anagrafica&__item__=TEST-E2E-2' );

        }

        // del senza parametri, o con un elemento che non c'è, non dà errori e non tocca niente
        public function rimozioneSenzaElemento( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );

            $this->chiama( $I, '/task/bookmark.add?__work__[anagrafica][items][TEST-E2E-3][id]=TEST-E2E-3' );

            foreach( array( '/task/bookmark.del', '/task/bookmark.del?__key__=anagrafica', '/task/bookmark.del?__key__=anagrafica&__item__=TEST-E2E-9', '/task/bookmark.del?__key__=inesistente&__item__=TEST-E2E-3' ) as $url ) {
                $w = $this->chiama( $I, $url );
                $I->assertTrue( isset( $w['anagrafica']['items']['TEST-E2E-3'] ), $url . ' ha toccato i segnalibri' );
            }

            $this->chiama( $I, '/task/bookmark.del?__key__=anagrafica&__item__=TEST-E2E-3' );

        }

        // apre il task e restituisce il JSON dei segnalibri
        private function chiama( BackendTester $I, $url ) {

            $I->amOnPage( $url );
            $raw = $I->executeJS( 'return document.body.innerText;' );
            $w = json_decode( $raw, true );
            $I->assertIsArray( $w, $url . ' non risponde in JSON: ' . substr( $raw, 0, 300 ) );

            return $w;

        }

    }
