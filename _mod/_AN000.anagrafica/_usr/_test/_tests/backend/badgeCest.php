<?php

    /**
     * test della stampa dei badge
     *
     * il badge porta nel QR il token JWT con cui l'operatore entra dal campo badge del form di login ( vedi
     * _src/_config/_210.auth.php ); la stampa lo emette solo per le anagrafiche che hanno un account attivo con
     * se_badge_login, e scarta le altre elencandole nell'ultima pagina
     *
     * il PDF non si legge, quindi il test guarda che esca un PDF e che la richiesta non scriva niente in mysql.err
     *
     */

    class badgeCest {

        // pulizia prima del test
        public function _before( BackendTester $I ) {

            $this->pulisci( $I );

        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {

            $this->pulisci( $I );

        }

        // spegne il badge sull'account di test e toglie le anagrafiche di test
        protected function pulisci( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'se_badge_login' => NULL ) );
            $I->deleteTestRecords( 'anagrafica', 'nome' );

        }

        // il badge di un'anagrafica con l'account abilitato, insieme a una senza account, esce senza errori MySQL
        public function stampaBadge( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );
            $originale = $I->grabFromDatabase( 'SELECT id_anagrafica FROM account WHERE id = ?', array( $account['id'] ) );
            $anagrafica = $I->haveInDatabase( 'anagrafica', array( 'nome' => $I->grabTestName( 'badge' ) ) );
            $scarto = $I->haveInDatabase( 'anagrafica', array( 'nome' => $I->grabTestName( 'scarto' ) ) );

            $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'id_anagrafica' => $anagrafica, 'se_badge_login' => 1 ) );

            // le richieste dei test scrivono i log in var/log/test/ ( vedi _src/_config/_020.debug.php )
            $log = DIR_VAR_LOG . 'test/mysql.err.' . date( 'Ym' ) . '.log';
            $prima = ( file_exists( $log ) ) ? filesize( $log ) : 0;

            try {
                $pdf = $this->scarica( '/_mod/_AN000.anagrafica/_src/_api/_print/_badge.pdf.php?__badge__[elenco]=' . rawurlencode( $anagrafica . "\n" . $scarto ), $account['username'], $account['password'] );
            } finally {
                $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'id_anagrafica' => $originale ) );
            }

            clearstatcache();

            $I->assertStringStartsWith( '%PDF', $pdf );
            $I->assertEquals( $prima, ( file_exists( $log ) ) ? filesize( $log ) : 0, 'la stampa ha scritto in ' . $log );

        }

        // senza il privilegio di gestione delle anagrafiche la stampa non risponde
        public function stampaNegata( BackendTester $I ) {

            $I->assertStringStartsNotWith( '%PDF', $this->scarica( '/_mod/_AN000.anagrafica/_src/_api/_print/_badge.pdf.php?id=1', NULL, NULL ) );

        }

        /**
         * scarica il PDF senza browser, con l'header HTTP Basic, come authCest
         *
         * @return      string                      il contenuto della risposta
         *
         */
        protected function scarica( $pagina, $user, $pasw ) {

            global $cf;

            $raw = NULL;
            $status = NULL;
            $headers = array();

            restCall( rtrim( $cf['site']['url'], '/' ) . $pagina, METHOD_GET, NULL, MIME_APPLICATION_JSON, MIME_TEXT_PLAIN, $status, $headers, $user, $pasw, $error, NULL, CURLAUTH_BASIC, $raw );

            return (string) $raw;

        }

    }
