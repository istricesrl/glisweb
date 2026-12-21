<?php

    /**
     * test del controllo del sito dopo l'aggiornamento
     *
     * dopo l'aggiornamento _gw.upgrade.sh chiama gw-controllo-sito per ogni URL di ../update.check.conf, e se uno
     * risponde 5xx o non risponde ripristina il backup: dal 21/12/2026 un 503 ( ricostruzione della cache in corso in
     * un'altra richiesta ) o un 000 ( nessuna risposta entro 600 secondi ) si riprovano fino a tre volte, perche' su
     * utensilerialughese il primo controllo a cache fredda annullava proprio l'aggiornamento che la correggeva
     *
     * i test eseguono con bash la sola funzione di _src/_sh/_lib/_functions.sh, con un curl finto nel PATH che risponde
     * in ordine i codici HTTP di $CURL_CODICI ( l'ultimo si ripete ) e conta le chiamate; l'ultimo legge il sorgente di
     * _gw.upgrade.sh
     *
     */

    class upgradeControlloCest {

        // cartella di lavoro con il curl finto
        protected $dir;

        // crea il curl finto, che a ogni chiamata stampa il codice successivo di $CURL_CODICI e lo annota in chiamate
        public function _before( UnitTester $I ) {

            $this->dir = sys_get_temp_dir() . '/upgradeControlloCest.' . getmypid();
            @mkdir( $this->dir . '/bin', 0700, true );
            @unlink( $this->dir . '/chiamate' );
            file_put_contents( $this->dir . '/bin/curl',
                '#!/bin/bash' . PHP_EOL .
                'N=$( wc -l < ' . escapeshellarg( $this->dir . '/chiamate' ) . ' 2>/dev/null || echo 0 )' . PHP_EOL .
                'CODICE=$( echo "$CURL_CODICI" | awk -v n=$(( N + 1 )) \'{ printf "%s", ( n > NF ? $NF : $n ) }\' )' . PHP_EOL .
                'echo "$CODICE" >> ' . escapeshellarg( $this->dir . '/chiamate' ) . PHP_EOL .
                'printf "%s" "$CODICE"' . PHP_EOL
            );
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

        // esegue il controllo con la sequenza di codici data, senza pause fra i tentativi, e restituisce uscita ed esito
        protected function controlla( UnitTester $I, $codici ) {

            @unlink( $this->dir . '/chiamate' );
            $ambiente = 'PATH=' . escapeshellarg( $this->dir . '/bin:' . getenv( 'PATH' ) ) . ' CONTROLLO_PAUSA=0 CURL_CODICI=' . escapeshellarg( $codici );
            $chiamata = $this->funzione( $I, 'gw-controllo-sito' ) . PHP_EOL . 'gw-controllo-sito https://esempio.test/' . PHP_EOL . 'echo "ESITO=$?"';

            return (string) shell_exec( $ambiente . ' bash -c ' . escapeshellarg( $chiamata ) . ' 2>&1' );

        }

        // quante richieste ha fatto il curl finto
        protected function chiamate() {

            return count( file( $this->dir . '/chiamate', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) );

        }

        // un 503 alla prima richiesta e un 200 alla seconda: il sito c'e', l'aggiornamento resta
        public function ricostruzioneInCorso( UnitTester $I ) {

            $uscita = $this->controlla( $I, '503 200' );
            $I->assertStringContainsString( 'ESITO=0', $uscita, 'un 503 seguito da un 200 non deve annullare l\'aggiornamento' );
            $I->assertStringContainsString( '( tentativo 2 ): HTTP 200', $uscita );
            $I->assertEquals( 2, $this->chiamate() );

        }

        // nessuna risposta alla prima richiesta e un 200 alla seconda: come sopra
        public function nessunaRisposta( UnitTester $I ) {

            $uscita = $this->controlla( $I, '000 200' );
            $I->assertStringContainsString( 'ESITO=0', $uscita, 'un 000 seguito da un 200 non deve annullare l\'aggiornamento' );
            $I->assertEquals( 2, $this->chiamate() );

        }

        // sempre 503: dopo tre tentativi il controllo fallisce e l'aggiornamento si annulla
        public function sempreNonDisponibile( UnitTester $I ) {

            $uscita = $this->controlla( $I, '503' );
            $I->assertStringContainsString( 'ESITO=1', $uscita, 'tre 503 di fila devono annullare l\'aggiornamento' );
            $I->assertEquals( 3, $this->chiamate(), 'i tentativi devono essere tre, non di piu\'' );

        }

        // un 500 e' un guasto, non una ricostruzione: si annulla subito, senza riprovare
        public function erroreServer( UnitTester $I ) {

            $uscita = $this->controlla( $I, '500 200' );
            $I->assertStringContainsString( 'ESITO=1', $uscita, 'un 500 deve annullare l\'aggiornamento' );
            $I->assertEquals( 1, $this->chiamate(), 'un 500 non si riprova' );

        }

        // un 404 o un redirect non sono un guasto del sito
        public function nonGuasto( UnitTester $I ) {

            foreach( array( '200', '302', '404' ) as $codice ) {
                $uscita = $this->controlla( $I, $codice );
                $I->assertStringContainsString( 'ESITO=0', $uscita, 'HTTP ' . $codice . ' non deve annullare l\'aggiornamento' );
                $I->assertEquals( 1, $this->chiamate() );
            }

        }

        // _gw.upgrade.sh deve usare la funzione per ogni URL di update.check.conf, e non un suo ciclo di curl
        public function usoNelloScript( UnitTester $I ) {

            $codice = file_get_contents( DIR_BASE . '_src/_sh/_gw.upgrade.sh' );
            $I->assertStringContainsString( 'gw-controllo-sito "$URL" || controlloKO="1"', $codice );
            $I->assertStringNotContainsString( 'for TENTATIVO in', $codice );

        }

    }
