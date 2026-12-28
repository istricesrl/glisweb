<?php

    /**
     * test del contratto dell'API REST generica del nucleo
     *
     * verifica _src/_api/_rest.php ( api/<entita>[/<id>] ): un nome di entita' ostile in __ws__ non produce errori SQL
     * ne' dati ( S-016 ) e un account senza permessi, o un anonimo, non legge, non modifica e non cancella le righe
     * di un'altra anagrafica ( S-017 )
     *
     * il record di prova ha la denominazione TEST-E2E-<id> e si toglie in _before() e _after(); le richieste
     * partono da restCall(), col JWT dell'account di test nell'header Authorization
     *
     */

    class restContrattoCest {

        // pulizia prima e dopo ogni test
        public function _before( BackendTester $I ) {
            $I->deleteTestRecords( 'anagrafica', 'denominazione' );
        }

        public function _after( BackendTester $I ) {
            $I->deleteTestRecords( 'anagrafica', 'denominazione' );
        }

        // chiama il percorso REST con il JWT di un gruppo ( o da anonimo ); restituisce lo status HTTP
        private function chiama( $metodo, $percorso, $jwt, &$raw, $dati = NULL ) {

            global $cf;

            $status = NULL;
            $error = NULL;
            $raw = NULL;

            restCall(
                rtrim( $cf['site']['url'], '/' ) . $percorso,
                $metodo,
                $dati,
                MIME_APPLICATION_JSON,
                MIME_APPLICATION_JSON,
                $status,
                $jwt ? array( 'Authorization' => 'Bearer ' . $jwt ) : array(),
                NULL,
                NULL,
                $error,
                NULL,
                CURLAUTH_BASIC,
                $raw
            );

            return (int) $status;

        }

        // S-016 rest: nomi di entita' ostili in __ws__ non danno errori SQL, ne' dati, ne' un 500
        public function nomiEntitaOstili( BackendTester $I ) {

            $jwt = $I->grabTestAccount( 'roots' )['jwt'];

            $nomi = array(
                "'",
                "anagrafica' OR '1'='1",
                'anagrafica; DROP TABLE anagrafica',
                'anagrafica`',
                '%2e%2e%2f%2e%2e%2fetc',
                'anagrafica[]',
                '__report_anagrafica',
                'information_schema.tables',
                'mysql.user',
            );

            foreach( $nomi as $nome ) {

                $query = ( strpos( $nome, '%' ) !== false ) ? $nome : rawurlencode( $nome );

                $status = $this->chiama( METHOD_GET, '/api/anagrafica?__ws__=' . $query, $jwt, $raw );

                $I->assertLessThan( 500, $status, 'il nome ' . $nome . ' risponde ' . $status );
                $I->assertDoesNotMatchRegularExpression( '/SQL syntax|mysqli?_|You have an error|Warning:|Fatal error|Stack trace/i', (string) $raw, 'il nome ' . $nome . ' fa uscire un errore interno: ' . substr( (string) $raw, 0, 200 ) );
                $I->assertStringNotContainsString( 'User', (string) $raw, 'il nome ' . $nome . ' espone la tabella mysql.user' );

            }

        }

        // S-017 rest: un anonimo e un account senza permessi non leggono, modificano o cancellano una anagrafica altrui
        public function scritturaSenzaPermessi( BackendTester $I ) {

            $denominazione = \Helper\Glisweb::RECORD_PREFIX . uniqid();

            $id = $I->haveInDatabase( 'anagrafica', array( 'denominazione' => $denominazione ) );

            $jwtUtente = $I->grabTestAccount( 'users' )['jwt'];

            foreach( array( 'anonimo' => NULL, 'test-users' => $jwtUtente ) as $chi => $jwt ) {

                $status = $this->chiama( METHOD_GET, '/api/anagrafica/' . $id, $jwt, $raw );
                $I->assertContains( $status, array( 401, 403 ), $chi . ': GET risponde ' . $status );
                $I->assertStringNotContainsString( $denominazione, (string) $raw, $chi . ': GET espone la riga' );

                $status = $this->chiama( METHOD_PUT, '/api/anagrafica/' . $id, $jwt, $raw, array( 'denominazione' => $denominazione . '-MODIFICATA' ) );
                $I->assertContains( $status, array( 401, 403 ), $chi . ': PUT risponde ' . $status );

                $status = $this->chiama( METHOD_DELETE, '/api/anagrafica/' . $id, $jwt, $raw );
                $I->assertContains( $status, array( 401, 403 ), $chi . ': DELETE risponde ' . $status );

                $I->assertEquals( $denominazione, $I->grabFromDatabase( 'SELECT denominazione FROM anagrafica WHERE id = ?', array( $id ) ), $chi . ': la riga e\' stata modificata o cancellata' );

            }

        }

        // rest: un elenco senza pager si ferma a 300 righe, col pager se ne chiedono di meno
        public function tettoRighe( BackendTester $I ) {

            $jwt = $I->grabTestAccount( 'roots' )['jwt'];
            $totale = (int) $I->grabFromDatabase( 'SELECT count( * ) FROM comuni' );

            $status = $this->chiama( METHOD_GET, '/api/comuni', $jwt, $raw );
            $I->assertEquals( 200, $status, 'GET api/comuni risponde ' . $status );
            $I->assertCount( min( 300, $totale ), json_decode( $raw, true ), 'senza pager il tetto non e\' di 300 righe' );

            $status = $this->chiama( METHOD_GET, '/api/comuni?__info__%5Bcomuni%5D%5B__pager__%5D%5Bpage%5D=0&__info__%5Bcomuni%5D%5B__pager__%5D%5Brows%5D=5', $jwt, $raw );
            $I->assertEquals( 200, $status, 'GET api/comuni col pager risponde ' . $status );
            $I->assertCount( min( 5, $totale ), json_decode( $raw, true ), 'il pager esplicito non e\' rispettato' );

        }

        // rest: campi, filtri, ordinamenti e pager della modalita' view accettano solo nomi di campo e numeri
        public function nomiDiCampo( BackendTester $I ) {

            $jwt = $I->grabTestAccount( 'roots' )['jwt'];
            $base = '/api/comuni?' . http_build_query( array( '__info__' => array( 'comuni' => array( '__pager__' => array( 'page' => 0, 'rows' => 3 ) ) ) ) );

            $status = $this->chiama( METHOD_GET, $base . '&' . http_build_query( array( '__info__' => array( 'comuni' => array( '__fields__' => 'id,nome' ) ) ) ), $jwt, $raw );
            $I->assertEquals( 200, $status, 'GET con __fields__ risponde ' . $status );
            $righe = json_decode( $raw, true );
            $I->assertNotEmpty( $righe, 'GET con __fields__ non restituisce righe' );
            $I->assertEquals( array( 'id', 'nome' ), array_keys( $righe[0] ), 'i campi chiesti non corrispondono' );

            $status = $this->chiama( METHOD_GET, $base . '&' . http_build_query( array( '__info__' => array( 'comuni' => array( '__fields__' => 'id,1 AS x' ) ) ) ), $jwt, $raw );
            $I->assertEquals( 200, $status, 'GET con un campo non valido risponde ' . $status );
            $righe = json_decode( $raw, true );
            $I->assertEquals( array( 'id' ), array_keys( $righe[0] ), 'un campo non valido entra nella SELECT' );

            $altri = array(
                '__sort__' => array( 'id' => 'DESC, nome' ),
                '__group__' => array( 'id, nome' ),
                '__filters__' => array( 'id = id OR 1' => array( 'EQ' => '1' ) )
            );
            foreach( $altri as $k => $v ) {
                $status = $this->chiama( METHOD_GET, $base . '&' . http_build_query( array( '__info__' => array( 'comuni' => array( $k => $v ) ) ) ), $jwt, $raw );
                $I->assertEquals( 200, $status, 'GET con ' . $k . ' non valido risponde ' . $status );
                $I->assertCount( 3, json_decode( $raw, true ), $k . ' non valido non e\' stato ignorato' );
            }

            $status = $this->chiama( METHOD_GET, '/api/comuni?' . http_build_query( array( '__info__' => array( 'comuni' => array( '__pager__' => array( 'page' => '0', 'rows' => '2 x' ) ) ) ) ), $jwt, $raw );
            $I->assertEquals( 200, $status, 'GET con un pager non numerico risponde ' . $status );
            $I->assertCount( 2, json_decode( $raw, true ), 'il pager non e\' ridotto a un numero' );

        }

    }
