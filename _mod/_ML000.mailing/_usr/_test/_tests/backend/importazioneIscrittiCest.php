<?php

    /**
     * test del job importazione.iscritti
     *
     * scritto il 23/12/2026, quando agli strumenti della singola lista si è aggiunta l'importazione degli iscritti da CSV:
     * è l'importazione normale con la lista preimpostata, che il task passa al job in workspace.lista ( per id o per nome,
     * come nel job di MailChimp )
     *
     * il file CSV ha tre righe: una senza la colonna liste, una con un'altra lista, una senza mail; liste, codici e
     * indirizzi portano il prefisso TEST-E2E-, e prima e dopo il test si tolgono con quello che il job ha scritto
     *
     * - con la lista nel workspace la colonna liste diventa facoltativa, e ogni indirizzo è iscritto alla lista preimpostata;
     * - la lista della colonna si aggiunge, non sostituisce quella preimpostata;
     * - la riga senza mail non iscrive niente;
     * - senza la lista nel workspace la riga senza colonna liste non si importa, come prima;
     * - reimportare lo stesso file non crea iscrizioni doppie
     *
     */

    class importazioneIscrittiCest {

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
         * toglie liste, indirizzi e anagrafiche dei test e le iscrizioni che il job ci ha attaccato
         */
        protected function pulisci( BackendTester $I ) {

            global $cf;

            $p = array( array( 's' => 'TEST-E2E-%' ) );

            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM liste_mail WHERE id_lista IN ( SELECT id FROM liste WHERE nome LIKE ? )', $p );
            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM liste_mail WHERE id_mail IN ( SELECT id FROM mail WHERE indirizzo LIKE ? )', $p );
            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM mail WHERE indirizzo LIKE ?', $p );
            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM anagrafica_view_static WHERE id IN ( SELECT id FROM anagrafica WHERE codice LIKE ? )', $p );

            $I->deleteTestRecords( 'anagrafica', 'codice' );
            $I->deleteTestRecords( 'liste', 'nome' );
            $I->deleteTestRecords( 'job', 'nome' );

        }

        /**
         * scrive il CSV di prova: una riga senza liste, una con un'altra lista, una senza mail
         */
        protected function scriviFile( BackendTester $I, $altra ) {

            $codice = $I->grabTestName( 'codice' );

            $this->file = 'var/test/' . $codice . '.csv';
            checkFolder( dirname( DIR_BASE . $this->file ) );
            file_put_contents( DIR_BASE . $this->file, implode( PHP_EOL, array(
                '"id";"nome";"cognome";"denominazione";"codice";"codice_fiscale";"mail";"categorie";"liste"',
                '"";"Mario";"Rossi";"";"' . $codice . '-1";"";"' . strtolower( $codice ) . '-1@example.com";"";""',
                '"";"Anna";"Bianchi";"";"' . $codice . '-2";"";"' . strtolower( $codice ) . '-2@example.com";"";"' . $altra . '"',
                '"";"Luca";"Verdi";"";"' . $codice . '-3";"";"";"";""'
            ) ) . PHP_EOL );

        }

        /**
         * crea il job e lo fa avanzare finché non si completa
         */
        protected function lancia( BackendTester $I, $workspace ) {

            $job = $I->haveInDatabase( 'job', array(
                'nome' => $I->grabTestName( 'iscritti' ),
                'job' => '_mod/_ML000.mailing/_src/_api/_job/_importazione.iscritti.php',
                'iterazioni' => 1,
                'delay' => 0,
                'se_foreground' => 1,
                'workspace' => json_encode( $workspace )
            ) );

            $this->jobs[] = $job;

            $I->amLoggedInAs( 'roots' );
            for( $i = 0; $i < 8 && ! $I->grabFromDatabase( 'SELECT timestamp_completamento FROM job WHERE id = ?', array( $job ) ); $i++ ) {
                $I->amOnPage( '/job/' . $job );
            }

            $I->assertNotEmpty( $I->grabFromDatabase( 'SELECT timestamp_completamento FROM job WHERE id = ?', array( $job ) ) );

            return $job;

        }

        /**
         * quanti indirizzi del test sono iscritti alla lista
         */
        protected function iscritti( BackendTester $I, $lista ) {

            return $I->grabFromDatabase(
                'SELECT count(*) FROM liste_mail INNER JOIN mail ON mail.id = liste_mail.id_mail WHERE liste_mail.id_lista = ? AND mail.indirizzo LIKE ?',
                array( $lista, 'test-e2e-%' )
            );

        }

        public function listaPreimpostataPerId( BackendTester $I ) {

            $lista = $I->haveInDatabase( 'liste', array( 'nome' => $I->grabTestName( 'lista' ) ) );
            $altra = $I->grabTestName( 'altra' );
            $this->scriviFile( $I, $altra );

            $this->lancia( $I, array( 'file' => $this->file, 'lista' => $lista ) );

            // le due righe con la mail sono iscritte alla lista preimpostata, anche quella senza colonna liste
            $I->assertEquals( 2, $this->iscritti( $I, $lista ) );

            // la lista della colonna si crea e si aggiunge
            $idAltra = $I->grabFromDatabase( 'SELECT id FROM liste WHERE nome = ?', array( $altra ) );
            $I->assertNotEmpty( $idAltra );
            $I->assertEquals( 1, $this->iscritti( $I, $idAltra ) );

            // la riga senza mail non scrive indirizzi
            $I->assertEquals( 2, $I->grabFromDatabase( 'SELECT count(*) FROM mail WHERE indirizzo LIKE ?', array( 'test-e2e-%' ) ) );

            // reimportare non crea iscrizioni doppie
            $this->lancia( $I, array( 'file' => $this->file, 'lista' => $lista ) );
            $I->assertEquals( 2, $this->iscritti( $I, $lista ) );

        }

        public function listaPreimpostataPerNome( BackendTester $I ) {

            $nome = $I->grabTestName( 'lista' );
            $this->scriviFile( $I, $I->grabTestName( 'altra' ) );

            $this->lancia( $I, array( 'file' => $this->file, 'lista' => $nome ) );

            $lista = $I->grabFromDatabase( 'SELECT id FROM liste WHERE nome = ?', array( $nome ) );
            $I->assertNotEmpty( $lista );
            $I->assertEquals( 2, $this->iscritti( $I, $lista ) );

        }

        public function senzaListaPreimpostataComePrima( BackendTester $I ) {

            $altra = $I->grabTestName( 'altra' );
            $this->scriviFile( $I, $altra );

            $this->lancia( $I, array( 'file' => $this->file ) );

            // solo la riga con la colonna liste si importa
            $I->assertEquals( 1, $I->grabFromDatabase( 'SELECT count(*) FROM mail WHERE indirizzo LIKE ?', array( 'test-e2e-%' ) ) );
            $I->assertEquals( 1, $this->iscritti( $I, $I->grabFromDatabase( 'SELECT id FROM liste WHERE nome = ?', array( $altra ) ) ) );

        }

    }
