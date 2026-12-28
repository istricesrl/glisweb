<?php

    /**
     * test del rimando al login di un task aperto dal browser senza sessione
     *
     * dal 2026-12-02 checkTaskPrivilege() rimanda un anonimo che apre un task ( p.es. una stampa ) navigando dal
     * browser alla pagina da cui e' partito, che e' riservata e mostra il login, e ricorda in sessione dove tornare;
     * dopo il login _210.auth.php lo riporta al task; un utente collegato senza privilegio, una chiamata XHR o API e
     * una richiesta senza Referer dello stesso host restano al 403 JSON
     *
     * il test modifica $_SERVER e $_SESSION e li rimette com'erano alla fine
     *
     */

    class taskLoginRedirectCest {

        // copia di quello che il test modifica
        protected $server;
        protected $sessione;

        // salvo lo stato e preparo una navigazione anonima tipica
        public function _before( UnitTester $I ) {

            $this->server = $_SERVER;
            $this->sessione = $_SESSION ?? NULL;

            $_SESSION['account'] = NULL;
            unset( $_SESSION['ritorno'] );
            unset( $_SERVER['HTTP_X_REQUESTED_WITH'], $_SERVER['HTTP_SEC_FETCH_MODE'] );

            $_SERVER['HTTP_HOST'] = 'esempio.test';
            $_SERVER['REQUEST_URI'] = '/print/etichette.colli?id=1';
            $_SERVER['HTTP_ACCEPT'] = 'text/html,application/xhtml+xml,*/*;q=0.8';
            $_SERVER['HTTP_REFERER'] = 'https://esempio.test/admin/colli?id=1';

        }

        // rimetto lo stato
        public function _after( UnitTester $I ) {

            $_SERVER = $this->server;
            $_SESSION = $this->sessione;

        }

        // un anonimo che naviga va al Referer
        public function anonimoNavigaVaAlReferer( UnitTester $I ) {

            $I->assertSame( 'https://esempio.test/admin/colli?id=1', getTaskLoginRedirect(), 'un anonimo che naviga non viene rimandato alla pagina di partenza' );

            $_SERVER['HTTP_SEC_FETCH_MODE'] = 'navigate';
            $_SERVER['HTTP_HOST'] = 'esempio.test:443';
            $I->assertSame( 'https://esempio.test/admin/colli?id=1', getTaskLoginRedirect(), 'la porta nell\'host o Sec-Fetch-Mode navigate bloccano il rimando' );

        }

        // un utente collegato resta al 403
        public function collegatoResta403( UnitTester $I ) {

            $_SESSION['account'] = array( 'id' => 1, 'gruppi' => array( 'staff' ) );
            $I->assertNull( getTaskLoginRedirect(), 'un utente collegato senza privilegio viene rimandato al login' );

        }

        // gli script restano al 403
        public function scriptResta403( UnitTester $I ) {

            $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
            $I->assertNull( getTaskLoginRedirect(), 'una chiamata XHR viene rimandata al login' );
            unset( $_SERVER['HTTP_X_REQUESTED_WITH'] );

            $_SERVER['HTTP_ACCEPT'] = 'application/json';
            $I->assertNull( getTaskLoginRedirect(), 'una chiamata che vuole JSON viene rimandata al login' );
            $_SERVER['HTTP_ACCEPT'] = 'text/html';

            $_SERVER['HTTP_SEC_FETCH_MODE'] = 'cors';
            $I->assertNull( getTaskLoginRedirect(), 'una fetch viene rimandata al login' );

        }

        // senza un Referer utilizzabile si resta al 403
        public function refererInutilizzabile( UnitTester $I ) {

            unset( $_SERVER['HTTP_REFERER'] );
            $I->assertNull( getTaskLoginRedirect(), 'senza Referer c\'e\' un rimando' );

            $_SERVER['HTTP_REFERER'] = 'https://altro.test/admin/colli';
            $I->assertNull( getTaskLoginRedirect(), 'rimando verso un altro host' );

            $_SERVER['HTTP_REFERER'] = 'javascript://esempio.test/x';
            $I->assertNull( getTaskLoginRedirect(), 'rimando verso uno schema non web' );

            $_SERVER['HTTP_REFERER'] = 'https://esempio.test/print/etichette.colli?id=1';
            $I->assertNull( getTaskLoginRedirect(), 'rimando alla richiesta stessa ( loop )' );

        }

        // il ritorno si usa una volta sola e scade
        public function ritorno( UnitTester $I ) {

            $_SESSION['ritorno'] = array( 'url' => '/print/etichette.colli?id=1', 'timestamp' => time() );
            $I->assertSame( '/print/etichette.colli?id=1', getLoginRitorno(), 'il ritorno valido non viene restituito' );
            $I->assertNull( getLoginRitorno(), 'il ritorno si puo\' usare due volte' );

            $_SESSION['ritorno'] = array( 'url' => '/print/etichette.colli?id=1', 'timestamp' => time() - 3600 );
            $I->assertNull( getLoginRitorno(), 'un ritorno scaduto viene restituito' );

            $_SESSION['ritorno'] = array( 'url' => '//altro.test/x', 'timestamp' => time() );
            $I->assertNull( getLoginRitorno(), 'un ritorno verso un altro host viene restituito' );

            $_SESSION['ritorno'] = array( 'url' => 'https://altro.test/x', 'timestamp' => time() );
            $I->assertNull( getLoginRitorno(), 'un ritorno assoluto viene restituito' );

        }

    }
