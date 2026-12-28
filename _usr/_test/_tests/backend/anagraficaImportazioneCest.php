<?php

    /**
     * test del job anagrafica.importazione
     *
     * scritto il 02/12/2026, quando il job è arrivato su latest da glisweb: il dataset si legge dal file del workspace al
     * primo giro, le righe si contano in workspace.conteggi, e i recapiti vanno ognuno nella sua colonna
     *
     * il file CSV ha due righe: un'anagrafica completa, con indirizzo in un comune che non esiste, mail, PEC, telefono,
     * cellulare, URL, account e gruppo, e una riga senza codici, da saltare; tutti i valori portano il prefisso TEST-E2E-,
     * e prima e dopo il test si tolgono con quello che il job ha scritto
     *
     * - il job si completa, con una riga scritta e una saltata;
     * - l'URL finisce nella colonna url ( su glisweb ci finiva il numero di telefono );
     * - l'account si collega alla mail ordinaria e non alla PEC;
     * - l'indirizzo col comune sconosciuto si scrive lo stesso, col comune nella località;
     * - un job senza file si chiude subito, senza scrivere niente;
     * - il file di spool del dataset sparisce alla chiusura
     *
     */

    class anagraficaImportazioneCest {

        protected $jobs = array();

        protected $file;

        public function _before( BackendTester $I ) {

            $this->pulisci( $I );

        }

        public function _after( BackendTester $I ) {

            $this->pulisci( $I );

            foreach( $this->jobs as $job ) {
                if( is_dir( DIR_VAR_LOG_JOB . $job ) ) {
                    recursiveDelete( DIR_VAR_LOG_JOB . $job . '/' );
                }
            }

            if( ! empty( $this->file ) && file_exists( DIR_BASE . $this->file ) ) {
                unlink( DIR_BASE . $this->file );
            }

        }

        /**
         * toglie le anagrafiche dei test e tutto quello che il job ci ha attaccato
         */
        protected function pulisci( BackendTester $I ) {

            global $cf;

            $p = array( array( 's' => 'TEST-E2E-%' ) );
            $a = 'SELECT id FROM anagrafica WHERE codice LIKE ?';

            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM account_gruppi WHERE id_account IN ( SELECT id FROM account WHERE username LIKE ? )', $p );
            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM account WHERE username LIKE ?', $p );
            foreach( array( 'mail', 'telefoni', 'url', 'anagrafica_indirizzi', 'anagrafica_categorie' ) as $tabella ) {
                mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM ' . $tabella . ' WHERE id_anagrafica IN ( ' . $a . ' )', $p );
            }
            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM anagrafica_view_static WHERE id IN ( ' . $a . ' )', $p );

            $I->deleteTestRecords( 'indirizzi', 'indirizzo' );
            $I->deleteTestRecords( 'gruppi', 'nome' );
            $I->deleteTestRecords( 'anagrafica', 'codice' );
            $I->deleteTestRecords( 'job', 'nome' );

        }

        /**
         * crea il job e lo fa avanzare finché non si completa
         */
        protected function lancia( BackendTester $I, $workspace ) {

            $job = $I->haveInDatabase( 'job', array(
                'nome' => $I->grabTestName( 'anagrafica' ),
                'job' => '_src/_api/_job/_anagrafica.importazione.php',
                'iterazioni' => 1,
                'delay' => 0,
                'se_foreground' => 1,
                'workspace' => json_encode( $workspace )
            ) );

            $this->jobs[] = $job;

            $I->amLoggedInAs( 'roots' );
            for( $i = 0; $i < 6 && ! $I->grabFromDatabase( 'SELECT timestamp_completamento FROM job WHERE id = ?', array( $job ) ); $i++ ) {
                $I->amOnPage( '/job/' . $job );
            }

            $I->assertNotEmpty( $I->grabFromDatabase( 'SELECT timestamp_completamento FROM job WHERE id = ?', array( $job ) ) );

            return $job;

        }

        public function rigaScrittaRigaSaltata( BackendTester $I ) {

            $codice = $I->grabTestName( 'codice' );
            $utente = $I->grabTestName( 'utente' );
            $gruppo = $I->grabTestName( 'gruppo' );
            $indirizzo = $I->grabTestName( 'via' );
            $comune = $I->grabTestName( 'comune' );

            $this->file = 'var/test/' . $codice . '.csv';
            checkFolder( dirname( DIR_BASE . $this->file ) );
            file_put_contents( DIR_BASE . $this->file, implode( PHP_EOL, array(
                'nome;cognome;denominazione;codice;mail;pec;telefoni;mobile;url;indirizzo;civico;cap;comune;provincia;username;gruppi',
                'Mario;' . $codice . ';;' . $codice . ';mario@example.com;mario@pec.example.com;051123456;3331234567;https://example.com;' . $indirizzo . ';1;40100;' . $comune . ';BO;' . $utente . ';' . $gruppo,
                ';;' . $codice . '-saltata;;;;;;;;;;;;;'
            ) ) . PHP_EOL );

            $job = $this->lancia( $I, array( 'file' => $this->file ) );

            $workspace = json_decode( $I->grabFromDatabase( 'SELECT workspace FROM job WHERE id = ?', array( $job ) ), true );
            $I->assertEquals( array( 'scritte' => 1, 'saltate' => 1, 'fallite' => 0 ), $workspace['conteggi'] );

            $idAnagrafica = $I->grabFromDatabase( 'SELECT id FROM anagrafica WHERE codice = ?', array( $codice ) );
            $I->assertNotEmpty( $idAnagrafica );
            $I->assertEquals( 1, $I->grabFromDatabase( 'SELECT count(*) FROM anagrafica WHERE codice LIKE ?', array( 'TEST-E2E-%' ) ) );

            $I->assertEquals( 'https://example.com', $I->grabFromDatabase( 'SELECT url FROM url WHERE id_anagrafica = ?', array( $idAnagrafica ) ) );
            $I->assertEquals( 2, $I->grabFromDatabase( 'SELECT count(*) FROM telefoni WHERE id_anagrafica = ?', array( $idAnagrafica ) ) );
            $I->assertEquals( 1, $I->grabFromDatabase( 'SELECT count(*) FROM mail WHERE id_anagrafica = ? AND se_pec = 1', array( $idAnagrafica ) ) );

            $I->assertEquals( 'mario@example.com', $I->grabFromDatabase(
                'SELECT mail.indirizzo FROM account INNER JOIN mail ON mail.id = account.id_mail WHERE account.username = ?',
                array( $utente )
            ) );
            $I->assertEquals( 1, $I->grabFromDatabase(
                'SELECT count(*) FROM account_gruppi INNER JOIN account ON account.id = account_gruppi.id_account INNER JOIN gruppi ON gruppi.id = account_gruppi.id_gruppo WHERE account.username = ? AND gruppi.nome = ?',
                array( $utente, $gruppo )
            ) );

            $I->assertEquals( $comune, $I->grabFromDatabase(
                'SELECT indirizzi.localita FROM anagrafica_indirizzi INNER JOIN indirizzi ON indirizzi.id = anagrafica_indirizzi.id_indirizzo WHERE anagrafica_indirizzi.id_anagrafica = ? AND indirizzi.id_comune IS NULL',
                array( $idAnagrafica )
            ) );

            clearstatcache();
            $I->assertFileDoesNotExist( getFullPath( jobDatasetFile( array( 'id' => $job ) ) ) );

        }

        public function jobSenzaFileSiChiude( BackendTester $I ) {

            $job = $this->lancia( $I, array( 'file' => 'var/test/TEST-E2E-inesistente.csv' ) );

            $I->assertEmpty( $I->grabFromDatabase( 'SELECT totale FROM job WHERE id = ?', array( $job ) ) );
            $I->assertEquals( 0, $I->grabFromDatabase( 'SELECT count(*) FROM anagrafica WHERE codice LIKE ?', array( 'TEST-E2E-%' ) ) );

        }

    }
