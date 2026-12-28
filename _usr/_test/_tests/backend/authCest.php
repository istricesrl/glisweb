<?php

    /**
     * test dell'autenticazione del nucleo
     *
     * verifica le strade con cui si entra nel back-end e quelle con cui non si deve entrare: il form di login con
     * credenziali giuste e sbagliate, l'account disattivato ( anche mai entrato ), il logout, la rigenerazione dell'id di sessione, il
     * token JWT, il badge, gli header HTTP Basic e Bearer, l'API key, il diniego per gruppo e il giro di reimpostazione della password
     *
     * il login dal form si puo' provare perche' per la durata della suite il reCAPTCHA e' spento ( vedi l'helper
     * Glisweb ); gli header HTTP Basic e Bearer il browser non li sa mandare, quindi quelle prove passano da
     * restCall() e guardano l'HTML della risposta
     *
     * gli account di test sono condivisi con gli altri test della suite: quello che si cambia ( stato, mail,
     * password ) si rimette com'era prima di finire
     *
     */

    class authCest {

        // indirizzo mail usato per la reimpostazione della password
        const MAIL = 'TEST-E2E-auth@example.com';

        // pulizia prima e dopo ogni test
        public function _before( BackendTester $I ) {
            $this->pulisci( $I );
        }

        public function _after( BackendTester $I ) {
            $this->pulisci( $I );
        }

        // login dal form con le credenziali giuste
        public function loginDalForm( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $this->loginForm( $I, $account['username'], $account['password'] );
            $I->dontSeeElement( '#formLogin' );

        }

        // login dal form con la password sbagliata
        public function passwordErrata( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $this->loginForm( $I, $account['username'], 'TEST-E2E-' . $account['password'] );
            $I->seeElement( '#formLogin' );

        }

        // login dal form con un utente che non esiste
        public function utenteInesistente( BackendTester $I ) {

            $this->loginForm( $I, 'TEST-E2E-nessuno', 'TEST-E2E-nessuna' );
            $I->seeElement( '#formLogin' );

        }

        // un account disattivato non entra, anche con la password giusta
        public function accountInattivo( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'se_attivo' => 0 ) );

            try {
                $this->loginForm( $I, $account['username'], $account['password'] );
                $I->seeElement( '#formLogin' );
            } finally {
                $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'se_attivo' => 1 ) );
            }

        }

        // un account disattivato che non e' mai entrato non entra, con se_attivo a 0 o a NULL, e la pagina torna col form
        //
        // NOTA fino al 28/12/2026 il rifiuto lasciava in sessione la riga letta, coi gruppi ancora in stringa: su PHP 8
        // _420.pages.php moriva in array_intersect() e la pagina tornava bianca, lei e tutte le successive della stessa
        // sessione; accountInattivo() non lo vedeva sempre, perche' quando l'indice multisito ha gia' sessioni per lo
        // username ( _220.auth.php ) la sessione si svuota per un'altra strada, mentre un account appena creato non ne
        // ha mai; col NULL, poi, il rifiuto finiva fra le password errate
        public function accountInattivoMaiEntrato( BackendTester $I ) {

            foreach( array( 0, NULL ) as $attivo ) {

                $username = $I->grabTestName( 'inattivo' );
                $password = bin2hex( random_bytes( 16 ) );

                $id = $I->haveInDatabase( 'account', array(
                    'username'              => $username,
                    'password'              => passwordHash( $password ),
                    'timestamp_inserimento' => time()
                ) );
                $I->updateInDatabase( 'account', array( 'id' => $id, 'se_attivo' => $attivo ) );
                $I->haveInDatabase( 'account_gruppi', array(
                    'id_account'            => $id,
                    'id_gruppo'             => $I->grabFromDatabase( 'SELECT id FROM gruppi WHERE nome = ?', array( 'roots' ) ),
                    'timestamp_inserimento' => time()
                ) );

                // ogni giro parte da una sessione nuova, come un visitatore
                $I->amOnPageId( 'dashboard' );
                $I->resetCookie( 'PHPSESSID' );
                $this->loginForm( $I, $username, $password );
                $I->seeElement( '#formLogin' );

                $I->amOnPageId( 'dashboard' );
                $I->seeElement( '#formLogin' );

            }

        }

        // il logout chiude la sessione
        public function logout( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $this->loginForm( $I, $account['username'], $account['password'] );
            $I->dontSeeElement( '#formLogin' );

            $I->amOnPage( '/admin.it-IT.html?__logout__=1' );
            $I->amOnPage( '/admin.it-IT.html' );
            $I->seeElement( '#formLogin' );

            // il logout chiude tutte le sessioni dell'account ( indice multisito, vedi _220.auth.php ), compresa
            // quella salvata da amLoggedInAs() per gli altri test: lo snapshot va buttato, cosi' viene rifatto
            $I->deleteSessionSnapshot( 'test-roots' );

        }

        // al login dal form l'id di sessione cambia ( anti session fixation )
        public function rigenerazioneIdSessione( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $I->amOnPage( '/admin.it-IT.html' );
            $prima = $I->grabCookie( 'PHPSESSID' );
            $I->assertNotEmpty( $prima, 'nessun cookie di sessione prima del login' );

            $this->loginForm( $I, $account['username'], $account['password'], false );
            $I->dontSeeElement( '#formLogin' );

            $dopo = $I->grabCookie( 'PHPSESSID' );
            $I->assertNotEmpty( $dopo, 'nessun cookie di sessione dopo il login' );
            $I->assertNotEquals( $prima, $dopo, 'l\'id di sessione non e\' stato rigenerato al login' );

        }

        // login col token JWT nella query string
        public function loginJwt( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $I->amOnPage( '/admin.it-IT.html?j=' . $account['jwt'] );
            $I->dontSeeElement( '#formLogin' );

        }

        // un token JWT alterato non apre niente
        public function jwtAlterato( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $I->amOnPage( '/admin.it-IT.html?j=' . $account['jwt'] . 'x' );
            $I->seeElement( '#formLogin' );

        }

        // login dal campo badge del form, col token che sta nel QR del badge
        public function loginBadge( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'se_badge_login' => 1 ) );

            $this->loginBadgeForm( $I, $this->badge( $account ) );
            $I->dontSeeElement( '#formLogin' );

        }

        // un account senza se_badge_login non entra col badge, anche se il token e' buono
        public function badgeNonAbilitato( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $this->loginBadgeForm( $I, $this->badge( $account ) );
            $I->seeElement( '#formLogin' );

        }

        // un badge emesso prima dell'ultimo cambio password e' revocato
        public function badgeRevocato( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );
            $cambio = $I->grabFromDatabase( 'SELECT timestamp_cambio_password FROM account WHERE id = ?', array( $account['id'] ) );

            $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'se_badge_login' => 1, 'timestamp_cambio_password' => time() ) );

            try {
                $this->loginBadgeForm( $I, $this->badge( $account, time() - 3600 ) );
                $I->seeElement( '#formLogin' );
            } finally {
                $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'timestamp_cambio_password' => $cambio ) );
            }

        }

        // il token di un badge firmato con una chiave diversa non apre niente
        public function badgeAlterato( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'se_badge_login' => 1 ) );

            $this->loginBadgeForm( $I, $this->badge( $account ) . 'x' );
            $I->seeElement( '#formLogin' );

        }

        // login con gli header HTTP Basic
        public function loginHttpBasic( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $I->assertStringNotContainsString( 'id="formLogin"', $this->scarica( '/admin.it-IT.html', $account['username'], $account['password'] ) );
            $I->assertStringContainsString( 'id="formLogin"', $this->scarica( '/admin.it-IT.html', $account['username'], 'TEST-E2E-' . $account['password'] ) );

        }

        // login con l'header Authorization Bearer, che porta il token JWT
        public function loginBearer( BackendTester $I ) {

            $account = $I->grabTestAccount( 'roots' );

            $I->assertStringNotContainsString( 'id="formLogin"', $this->scarica( '/admin.it-IT.html', NULL, NULL, $account['jwt'] ) );
            $I->assertStringContainsString( 'id="formLogin"', $this->scarica( '/admin.it-IT.html', NULL, NULL, $account['jwt'] . 'x' ) );

        }

        // login con l'API key rilasciata da api/login, nell'header gliswebAuthKey; una chiave inventata o malformata non entra
        public function loginApiKey( BackendTester $I ) {

            global $cf;

            $account = $I->grabTestAccount( 'roots' );

            $raw = NULL;
            $status = NULL;

            restCall( rtrim( $cf['site']['url'], '/' ) . '/api/login', METHOD_POST, array( '__login__' => array( 'user' => $account['username'], 'pasw' => $account['password'] ) ), MIME_APPLICATION_JSON, MIME_APPLICATION_JSON, $status, array(), NULL, NULL, $error, NULL, CURLAUTH_BASIC, $raw );

            $risposta = json_decode( (string) $raw, true );
            $I->assertMatchesRegularExpression( '/^[0-9a-f]{32}$/', (string) ( $risposta['token'] ?? '' ), 'api/login non ha rilasciato la chiave' );

            $I->assertStringNotContainsString( 'id="formLogin"', $this->scarica( '/admin.it-IT.html', NULL, NULL, NULL, array( 'gliswebAuthKey' => $risposta['token'] ) ) );
            $I->assertStringContainsString( 'id="formLogin"', $this->scarica( '/admin.it-IT.html', NULL, NULL, NULL, array( 'gliswebAuthKey' => str_repeat( '0', 32 ) ) ) );
            $I->assertStringContainsString( 'id="formLogin"', $this->scarica( '/admin.it-IT.html', NULL, NULL, NULL, array( 'gliswebAuthKey' => 'TEST-E2E-chiave' ) ) );

        }

        // un gruppo non staff entra, ma la dashboard gli resta negata
        public function diniegoPerGruppo( BackendTester $I ) {

            $account = $I->grabTestAccount( 'users' );

            $this->loginForm( $I, $account['username'], $account['password'] );
            $I->seeElement( '#formLogin' );

            // la sessione c'e': la pagina del suo gruppo si apre
            $I->amOnPageId( 'app' );
            $I->dontSeeElement( '#formLogin' );

            // e la dashboard dello staff no
            $I->amOnPageId( 'dashboard' );
            $I->seeElement( '#formLogin' );

        }

        // reimpostazione della password: richiesta, mail in coda, token, nuova password
        public function reimpostazionePassword( BackendTester $I ) {

            $account = $I->grabTestAccount( 'users' );

            $idMail = $I->haveInDatabase( 'mail', array( 'indirizzo' => self::MAIL, 'timestamp_inserimento' => time() ) );
            $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'id_mail' => $idMail ) );
            $hashPrima = $I->grabFromDatabase( 'SELECT password FROM account WHERE id = ?', array( $account['id'] ) );

            // la richiesta mette il token sull'account e la mail in coda
            $I->amOnPageId( 'password.reset' );
            $I->submitForm( '#form-login', array( '__pwreset__[email]' => self::MAIL ) );
            $I->see( 'abbiamo inviato una mail' );

            $salvato = $I->grabFromDatabase( 'SELECT token FROM account WHERE id = ?', array( $account['id'] ) );
            $I->assertNotEmpty( $salvato, 'la richiesta non ha messo il token sull\'account' );
            $corpo = $I->grabFromDatabase( 'SELECT corpo FROM mail_out WHERE destinatari LIKE ? ORDER BY id DESC LIMIT 1', array( '%' . self::MAIL . '%' ) );
            $I->assertNotEmpty( $corpo, 'nessuna mail in coda' );

            // il token arriva con la mail; sul database ce n'e' solo l'hash, che come token non vale
            $I->assertEquals( 1, preg_match( '/[?&]tk=([0-9]{10}\.[a-f0-9]{64})/', $corpo, $m ), 'la mail non contiene il token' );
            $tk = $m[1];
            $I->assertNotEquals( $tk, $salvato, 'sul database c\'e\' il token in chiaro' );
            $I->amOnPageId( 'password.reset', array( 'tk' => $salvato ) );
            $I->see( 'il token non è valido' );

            // il token apre il campo della nuova password; si rimette la stessa, cosi' l'account resta usabile
            $I->amOnPageId( 'password.reset', array( 'tk' => $tk ) );
            $I->seeElement( 'input[name="__pwreset__[password]"]' );
            $I->submitForm( '#form-login', array( '__pwreset__[password]' => $account['password'] ) );
            $I->see( 'password reimpostata con successo' );

            // il token e' consumato e l'hash e' stato riscritto
            $I->dontSeeInDatabase( 'account', array( 'id' => $account['id'], 'token' => $tk ) );
            $I->assertNotEquals( $hashPrima, $I->grabFromDatabase( 'SELECT password FROM account WHERE id = ?', array( $account['id'] ) ) );

            // la password reimpostata funziona
            $this->loginForm( $I, $account['username'], $account['password'], true, 'app' );
            $I->dontSeeElement( '#formLogin' );

        }

        // una mail che non corrisponde ad alcun account e un token inventato non portano da nessuna parte
        public function reimpostazionePasswordRifiutata( BackendTester $I ) {

            $I->amOnPageId( 'password.reset' );
            $I->submitForm( '#form-login', array( '__pwreset__[email]' => self::MAIL ) );
            $I->see( 'la mail inserita non corrisponde ad alcun account valido' );

            $I->amOnPageId( 'password.reset', array( 'tk' => 'TEST-E2E-token' ) );
            $I->see( 'il token non è valido' );
            $I->dontSeeElement( 'input[name="__pwreset__[password]"]' );

        }

        // col default di _200.auth.php ( auth.password.recupero.attivo ) la login di athena offre il recupero
        // NOTA il ramo spento vorrebbe cambiare la configurazione del deploy durante la suite: non coperto
        public function recuperoPasswordAttivoDiDefault( BackendTester $I ) {

            $I->amOnPageId( 'dashboard' );
            $I->seeElement( '#formLogin' );
            $I->seeLink( 'password dimenticata?' );

        }

        /**
         * login dal form della pagina indicata, come lo farebbe un utente
         *
         * il bottone del form passa dal reCAPTCHA lato client, quindi si invia il form direttamente
         *
         */
        protected function loginForm( BackendTester $I, $user, $pasw, $apri = true, $pagina = 'dashboard' ) {

            if( $apri ) {
                $I->amOnPageId( $pagina );
            }

            $I->seeElement( '#formLogin' );
            $I->submitForm( '#formLogin', array( '__login__[user]' => $user, '__login__[pasw]' => $pasw ) );

        }

        /**
         * login dal campo badge del form, come lo farebbe il lettore di QR
         *
         * il campo badge c'e' nel login di minerva, quindi si apre l'app e non la dashboard, che e' su athena
         *
         */
        protected function loginBadgeForm( BackendTester $I, $token ) {

            $I->amOnPageId( 'app' );
            $I->seeElement( '#formLogin' );
            $I->submitForm( '#formLogin', array( '__login__[badge]' => $token ) );

        }

        /**
         * il token di un badge, firmato con la chiave senza salt come lo firma la stampa dei badge
         *
         * @return      string                      il token JWT
         *
         */
        protected function badge( $account, $iat = NULL ) {

            global $cf;

            return getJwt( array( 'id' => $account['id'], 'user' => $account['username'], 'iat' => ( ( $iat === NULL ) ? time() : $iat ), 'badge' => 1 ), $cf['auth']['jwt']['key'] );

        }

        /**
         * scarica una pagina senza browser, con gli header di autenticazione che il browser non sa mandare
         *
         * @return      string                      l'HTML della risposta
         *
         */
        protected function scarica( $pagina, $user = NULL, $pasw = NULL, $token = NULL, $headers = array() ) {

            global $cf;

            $raw = NULL;
            $status = NULL;

            restCall( rtrim( $cf['site']['url'], '/' ) . $pagina, METHOD_GET, NULL, MIME_APPLICATION_JSON, MIME_TEXT_PLAIN, $status, $headers, $user, $pasw, $error, $token, CURLAUTH_BASIC, $raw );

            return (string) $raw;

        }

        /**
         * toglie la mail di test dall'account, la mail stessa e le mail rimaste in coda, e spegne il badge
         *
         */
        protected function pulisci( BackendTester $I ) {

            $account = $I->grabTestAccount( 'users' );

            $I->updateInDatabase( 'account', array( 'id' => $account['id'], 'id_mail' => NULL, 'token' => NULL ) );
            $I->deleteTestRecords( 'mail_out', 'destinatari', true );
            $I->deleteTestRecords( 'mail', 'indirizzo' );
            $I->deleteTestRecords( 'account', 'username' );

            $badge = $I->grabTestAccount( 'roots' );

            $I->updateInDatabase( 'account', array( 'id' => $badge['id'], 'se_badge_login' => NULL ) );

        }

    }
