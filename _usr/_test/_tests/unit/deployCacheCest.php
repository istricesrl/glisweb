<?php

    /**
     * test dello svuotamento della cache nel deploy
     *
     * dal 16/12/2026 un deploy che non puo' svuotare la cache dei contenuti si ferma PRIMA di copiare i file, salvo
     * DST_SKIP_CACHE=1 nel properties, e un task memcache.clean che risponde 401/403 fa uscire _deploy.run.sh con 2
     * invece di dirlo con un'ATTENZIONE e chiudere "completato"
     *
     * i test eseguono con bash le sole funzioni di _src/_sh/_lib/_functions.sh, con un curl finto nel PATH che
     * risponde il codice HTTP chiesto; l'ultimo legge il sorgente di _deploy.run.sh
     *
     */

    class deployCacheCest {

        // cartella di lavoro con il curl finto e la document root di destinazione
        protected $dir;

        // crea il curl finto, che consuma lo standard input ( le credenziali ) e stampa $CURL_CODICE
        public function _before( UnitTester $I ) {

            $this->dir = sys_get_temp_dir() . '/deployCacheCest.' . getmypid();
            @mkdir( $this->dir . '/bin', 0700, true );
            @mkdir( $this->dir . '/dst/var/cache', 0700, true );
            file_put_contents( $this->dir . '/bin/curl', '#!/bin/bash' . PHP_EOL . 'cat > /dev/null' . PHP_EOL . 'printf "%s" "$CURL_CODICE"' . PHP_EOL );
            chmod( $this->dir . '/bin/curl', 0700 );

        }

        // toglie la cartella di lavoro
        public function _after( UnitTester $I ) {

            shell_exec( 'rm -rf ' . escapeshellarg( $this->dir ) );

        }

        // estrae una funzione da _functions.sh
        protected function funzione( UnitTester $I, $nome ) {

            $codice = file_get_contents( DIR_BASE . '_src/_sh/_lib/_functions.sh' );
            $I->assertMatchesRegularExpression( '/^function ' . preg_quote( $nome, '/' ) . '\(\) \{\n.*?\n\}$/ms', $codice, '_functions.sh non ha la funzione ' . $nome );
            preg_match( '/^function ' . preg_quote( $nome, '/' ) . '\(\) \{\n.*?\n\}$/ms', $codice, $blocco );

            return $blocco[0];

        }

        // esegue una funzione con le variabili date e restituisce uscita ed esito
        protected function esegui( $funzione, $chiamata, $variabili ) {

            $ambiente = 'PATH=' . escapeshellarg( $this->dir . '/bin:' . getenv( 'PATH' ) );
            foreach( $variabili as $k => $v ) {
                $ambiente .= ' ' . $k . '=' . escapeshellarg( $v );
            }

            $uscita = shell_exec( $ambiente . ' bash -c ' . escapeshellarg( $funzione . PHP_EOL . $chiamata . PHP_EOL . 'echo "ESITO=$?"' ) . ' 2>&1' );

            return (string) $uscita;

        }

        // il controllo preventivo: senza le tre chiavi si ferma, con DST_SKIP_CACHE=1 o con le chiavi passa
        public function controlloPreventivo( UnitTester $I ) {

            $f = $this->funzione( $I, 'deploy-check-cache-credentials' );
            $chiavi = array( 'DST_URL' => 'https://esempio.test', 'DST_AUTH_USER' => 'utente', 'DST_AUTH_PASS' => 'segreto' );

            $uscita = $this->esegui( $f, 'deploy-check-cache-credentials', array() );
            $I->assertStringContainsString( 'ESITO=1', $uscita, 'senza chiavi il controllo deve fermare il deploy' );
            $I->assertStringContainsString( 'ERRORE:', $uscita );

            $uscita = $this->esegui( $f, 'deploy-check-cache-credentials', array( 'DST_URL' => 'https://esempio.test', 'DST_AUTH_USER' => 'utente' ) );
            $I->assertStringContainsString( 'ESITO=1', $uscita, 'senza la password il controllo deve fermare il deploy' );

            $uscita = $this->esegui( $f, 'deploy-check-cache-credentials', array( 'DST_SKIP_CACHE' => '1' ) );
            $I->assertStringContainsString( 'ESITO=0', $uscita, 'DST_SKIP_CACHE=1 deve lasciar passare' );

            $uscita = $this->esegui( $f, 'deploy-check-cache-credentials', $chiavi );
            $I->assertStringContainsString( 'ESITO=0', $uscita, 'con le tre chiavi il controllo deve passare' );

        }

        // lo svuotamento: 200 riesce, 401/403/500 e chiavi mancanti falliscono con ERRORE, DST_SKIP_CACHE=1 salta
        public function svuotamento( UnitTester $I ) {

            $f = $this->funzione( $I, 'deploy-invalidate-caches' );
            $chiamata = 'deploy-invalidate-caches ' . escapeshellarg( $this->dir . '/dst' );
            $chiavi = array( 'DST_URL' => 'https://esempio.test', 'DST_AUTH_USER' => 'utente', 'DST_AUTH_PASS' => 'segreto' );

            $uscita = $this->esegui( $f, $chiamata, $chiavi + array( 'CURL_CODICE' => '200' ) );
            $I->assertStringContainsString( 'cache dei contenuti svuotata', $uscita );
            $I->assertStringContainsString( 'ESITO=0', $uscita );

            foreach( array( '401', '403', '500' ) as $codice ) {
                $uscita = $this->esegui( $f, $chiamata, $chiavi + array( 'CURL_CODICE' => $codice ) );
                $I->assertStringContainsString( 'ERRORE:', $uscita, 'un ' . $codice . ' deve dare ERRORE' );
                $I->assertStringContainsString( 'HTTP ' . $codice, $uscita, 'il codice ' . $codice . ' deve comparire nel messaggio' );
                $I->assertStringContainsString( 'ESITO=1', $uscita, 'un ' . $codice . ' deve far fallire la funzione' );
            }

            $uscita = $this->esegui( $f, $chiamata, array( 'CURL_CODICE' => '200' ) );
            $I->assertStringContainsString( 'ERRORE:', $uscita, 'senza chiavi lo svuotamento deve dare ERRORE' );
            $I->assertStringContainsString( 'ESITO=1', $uscita );

            $uscita = $this->esegui( $f, $chiamata, array( 'DST_SKIP_CACHE' => '1' ) );
            $I->assertStringContainsString( 'DST_SKIP_CACHE=1', $uscita );
            $I->assertStringContainsString( 'ESITO=0', $uscita, 'DST_SKIP_CACHE=1 deve saltare senza errore' );

        }

        // _deploy.run.sh controlla prima di copiare ed esce con 2 se la cache non si e' svuotata
        public function deployRun( UnitTester $I ) {

            $codice = file_get_contents( DIR_BASE . '_src/_sh/_deploy.run.sh' );

            $controllo = strpos( $codice, 'deploy-check-cache-credentials' );
            $I->assertNotFalse( $controllo, '_deploy.run.sh non chiama deploy-check-cache-credentials' );
            $I->assertLessThan( strpos( $codice, 'rsync ' ), $controllo, 'il controllo deve venire prima della sincronizzazione' );
            $I->assertLessThan( strpos( $codice, 'deploy-lftp ' ), $controllo, 'il controllo deve venire prima del trasferimento FTP' );
            $I->assertEquals( 2, substr_count( $codice, 'deploy-invalidate-caches "$DST_PATH"' ) );
            $I->assertEquals( 3, substr_count( $codice, '|| CACHE_ESITO=1' ), 'le due chiamate rsync e quella FTP devono registrare l\'esito' );
            $I->assertStringContainsString( 'deploy-task-http "memcache.clean?deploy=1" || CACHE_ESITO=1', $codice );
            $I->assertMatchesRegularExpression( '/if \[ "\$CACHE_ESITO" = "1" \]; then\n.*?exit 2\nfi/s', $codice );

        }

    }
