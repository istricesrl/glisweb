<?php

    /**
     * test del gradino del database nell'aggiornamento
     *
     * prima delle patch della linea nuova _gw.upgrade.sh chiama gw-gradino, che porta il database al canone passando
     * dalle release indicate nella seconda riga di _etc/_current.schema: il 21/12/2026 su www.fabiomosti.it il canone
     * indicava la 2.0.1, che ha lo stesso canone ( 202610033952 ) e quindi rifiutava il database come la linea nuova, e
     * il gradino fallito lasciava fuori dalla document root i tag scaricati, con la configurazione copiata; ora un
     * gradino che non abbassa il canone si rifiuta, e la cartella di lavoro si toglie anche dopo un errore
     *
     * i test eseguono con bash le sole funzioni di _src/_sh/_lib/_functions.sh in un deploy finto: un
     * _mysql.upgrade.sh che stampa il livello $LIVELLO, un wget nel PATH che copia lo zip di $WGET_ZIP e annota le
     * chiamate, e la release finta glisweb-<tag> con il canone e il _mysql.upgrade.sh che le si danno
     *
     */

    class upgradeGradinoCest {

        // cartella di lavoro, con il deploy finto in deploy/dev
        protected $dir;

        // crea il deploy finto e il wget finto
        public function _before( UnitTester $I ) {

            $this->dir = sys_get_temp_dir() . '/upgradeGradinoCest.' . getmypid();
            shell_exec( 'rm -rf ' . escapeshellarg( $this->dir ) );
            @mkdir( $this->dir . '/bin', 0700, true );
            @mkdir( $this->dir . '/deploy/dev/_src/_sh', 0700, true );
            @mkdir( $this->dir . '/deploy/dev/_etc', 0700, true );
            @mkdir( $this->dir . '/deploy/dev/src', 0700, true );
            file_put_contents( $this->dir . '/deploy/dev/src/shadow.json', '{}' );
            file_put_contents( $this->dir . '/deploy/dev/_src/_sh/_mysql.upgrade.sh',
                '#!/bin/bash' . PHP_EOL .
                'echo "livello di patch attuale: $LIVELLO"' . PHP_EOL
            );
            chmod( $this->dir . '/deploy/dev/_src/_sh/_mysql.upgrade.sh', 0700 );
            file_put_contents( $this->dir . '/bin/wget',
                '#!/bin/bash' . PHP_EOL .
                'echo "$@" >> ' . escapeshellarg( $this->dir . '/chiamate' ) . PHP_EOL .
                'while [ $# -gt 0 ]; do [ "$1" = "-O" ] && cp "$WGET_ZIP" "$2"; shift; done' . PHP_EOL
            );
            chmod( $this->dir . '/bin/wget', 0700 );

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

        // prepara lo zip della release finta, con il suo canone e un _mysql.upgrade.sh che lascia un dump in backups/
        // della cartella di lavoro, come quello vero, ed esce con $uscita
        protected function release( $tag, $canone, $uscita = 0 ) {

            $zip = new ZipArchive();
            $zip->open( $this->dir . '/release.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE );
            $zip->addFromString( 'glisweb-' . $tag . '/_src/_config.php', '<?php' );
            $zip->addFromString( 'glisweb-' . $tag . '/_etc/_current.canon', $canone . PHP_EOL );
            $zip->addFromString( 'glisweb-' . $tag . '/_src/_sh/_mysql.upgrade.sh', '#!/bin/bash' . PHP_EOL
                . 'mkdir -p "$( dirname "$0" )/../../../backups" && touch "$( dirname "$0" )/../../../backups/dump.sql"' . PHP_EOL
                . 'exit ' . $uscita . PHP_EOL );
            $zip->close();

        }

        // esegue il gradino nel deploy finto e restituisce uscita ed esito
        protected function gradino( UnitTester $I, $canoni, $livello ) {

            @unlink( $this->dir . '/chiamate' );
            file_put_contents( $this->dir . '/deploy/dev/_etc/_current.schema', $canoni );
            $ambiente = 'PATH=' . escapeshellarg( $this->dir . '/bin:' . getenv( 'PATH' ) ) . ' LIVELLO=' . escapeshellarg( $livello )
                . ' WGET_ZIP=' . escapeshellarg( $this->dir . '/release.zip' );
            $chiamata = $this->funzione( $I, 'gw-gradino-pulizia' ) . PHP_EOL . $this->funzione( $I, 'gw-gradino' ) . PHP_EOL
                . 'cd ' . escapeshellarg( $this->dir . '/deploy/dev' ) . PHP_EOL . 'gw-gradino PROD glisweb' . PHP_EOL . 'echo "ESITO=$?"';

            return (string) shell_exec( $ambiente . ' bash -c ' . escapeshellarg( $chiamata ) . ' 2>&1' );

        }

        // le cartelle di lavoro rimaste nel var del deploy finto
        protected function resti() {

            return glob( $this->dir . '/deploy/var/*-gradino' );

        }

        // database gia' al canone: niente da scaricare
        public function alCanone( UnitTester $I ) {

            $uscita = $this->gradino( $I, '202610033952' . PHP_EOL, '202612010000' );
            $I->assertStringContainsString( 'ESITO=0', $uscita );
            $I->assertFileDoesNotExist( $this->dir . '/chiamate' );
            $I->assertFileDoesNotExist( $this->dir . '/deploy/var' );

        }

        // sotto un canone che non indica la release di passaggio: il database va ricostruito, e non si crea niente
        public function senzaGradino( UnitTester $I ) {

            $uscita = $this->gradino( $I, '202610033952' . PHP_EOL, '100000020550' );
            $I->assertStringContainsString( 'ESITO=1', $uscita );
            $I->assertStringContainsString( 'va ricostruito', $uscita );
            $I->assertFileDoesNotExist( $this->dir . '/chiamate' );
            $I->assertFileDoesNotExist( $this->dir . '/deploy/var' );

        }

        // la release di passaggio ha lo stesso canone ( la 2.0.1 del 21/12/2026, letto da _current.canon ): rifiutata, e niente resti
        public function gradinoStessoCanone( UnitTester $I ) {

            $this->release( '2.0.1', '202610033952' );
            $uscita = $this->gradino( $I, '202610033952' . PHP_EOL . '2.0.1' . PHP_EOL, '100000020550' );
            $I->assertStringContainsString( 'ESITO=1', $uscita );
            $I->assertStringContainsString( 'non fa da gradino', $uscita );
            $I->assertEquals( array(), $this->resti() );

        }

        // lo zip scaricato non si scompatta: errore, e niente resti
        public function zipRotto( UnitTester $I ) {

            file_put_contents( $this->dir . '/release.zip', 'non sono uno zip' );
            $uscita = $this->gradino( $I, '202610033952' . PHP_EOL . '2.0.0' . PHP_EOL, '100000020550' );
            $I->assertStringContainsString( 'ESITO=1', $uscita );
            $I->assertStringContainsString( 'non sembra una distribuzione', $uscita );
            $I->assertEquals( array(), $this->resti() );

        }

        // il gradino abbassa il canone e le sue patch riescono: completato, dei tag scaricati non resta niente e il dump si tiene
        public function gradinoRiuscito( UnitTester $I ) {

            $this->release( '1.9.0', '100000000000' );
            $uscita = $this->gradino( $I, '202610033952' . PHP_EOL . '1.9.0' . PHP_EOL, '100000020550' );
            $I->assertStringContainsString( 'ESITO=0', $uscita );
            $I->assertStringContainsString( 'gradino completato', $uscita );
            $resti = $this->resti();
            $I->assertCount( 1, $resti );
            $I->assertEquals( array( 'backups' ), array_values( array_diff( scandir( $resti[0] ), array( '.', '..' ) ) ) );

        }

        // le patch del gradino falliscono: errore, i tag scaricati si tolgono ma i dump in backups/ restano
        public function gradinoFallito( UnitTester $I ) {

            $this->release( '1.9.0', '100000000000', 1 );
            @mkdir( $this->dir . '/deploy/var', 0700, true );
            $uscita = $this->gradino( $I, '202610033952' . PHP_EOL . '1.9.0' . PHP_EOL, '100000020550' );
            $I->assertStringContainsString( 'ESITO=1', $uscita );
            $I->assertStringContainsString( 'non riuscito', $uscita );
            $resti = $this->resti();
            $I->assertCount( 1, $resti );
            $I->assertEquals( array( 'backups' ), array_values( array_diff( scandir( $resti[0] ), array( '.', '..' ) ) ) );
            $I->assertFileExists( $resti[0] . '/backups/dump.sql' );

        }

    }
