<?php

    /**
     * test del task anagrafica.importazione.start
     *
     * scritto il 02/12/2026, quando il task è arrivato su latest da glisweb: il task controlla che il file ci sia prima di
     * creare il job, e del nome del file tiene solo la parte finale
     *
     * il CSV di prova ha la sola riga di intestazione, così se il cron fa avanzare il job prima che il test lo tolga non
     * scrive nessuna anagrafica; il test toglie i job creati, il loro dataset e il loro log, e il file
     *
     * - il task crea un job in background, col percorso del file nel workspace;
     * - un percorso nel parametro file si riduce al nome, dentro var/contenuti/upload/;
     * - con un file che non c'è non crea nessun job
     *
     */

    class anagraficaImportazioneStartCest {

        // nome del file di prova in var/contenuti/upload/
        protected $file;

        // ultimo ID dei job prima del test
        protected $prima;

        // settaggi pre test
        public function _before( BackendTester $I ) {

            global $cf;

            $this->file = 'TEST-E2E-' . getmypid() . '.csv';
            $this->prima = (int) mysqlSelectValue( $cf['mysql']['connection'], 'SELECT coalesce( max( id ), 0 ) FROM job' );

        }

        // pulizia dopo il test: i job creati dal task, il loro dataset e il loro log, e il file di prova
        public function _after( BackendTester $I ) {

            global $cf;

            foreach( $this->creati() as $id ) {
                jobDatasetPulisci( array( 'id' => $id ) );
                if( is_dir( DIR_VAR_LOG_JOB . $id ) ) {
                    recursiveDelete( DIR_VAR_LOG_JOB . $id . '/' );
                }
                mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM job WHERE id = ?', array( array( 's' => $id ) ) );
            }

            deleteFile( 'var/contenuti/upload/' . $this->file );

        }

        // i job del task creati dopo l'inizio del test
        protected function creati() {

            global $cf;

            return array_column( (array) mysqlQuery(
                $cf['mysql']['connection'],
                'SELECT id FROM job WHERE id > ? AND job = ?',
                array( array( 's' => $this->prima ), array( 's' => '_src/_api/_job/_anagrafica.importazione.php' ) )
            ), 'id' );

        }

        // il task crea il job in background col file nel workspace, anche se il parametro porta un percorso
        public function jobCreatoInBackground( BackendTester $I ) {

            writeToFile( 'nome;cognome;codice' . PHP_EOL, 'var/contenuti/upload/' . $this->file );

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/anagrafica.importazione.start?file=' . urlencode( 'altra/cartella/' . $this->file ) );

            // un job solo, in background, col file dentro var/contenuti/upload/
            $creati = $this->creati();
            $I->assertCount( 1, $creati );
            $I->assertNull( $I->grabFromDatabase( 'SELECT se_foreground FROM job WHERE id = ?', array( $creati[0] ) ) );
            $I->assertEquals( 30, $I->grabFromDatabase( 'SELECT iterazioni FROM job WHERE id = ?', array( $creati[0] ) ) );
            $workspace = json_decode( $I->grabFromDatabase( 'SELECT workspace FROM job WHERE id = ?', array( $creati[0] ) ), true );
            $I->assertEquals( 'var/contenuti/upload/' . $this->file, $workspace['file'] );

        }

        // con un file che non c'è il task non crea nessun job
        public function fileMancanteNessunJob( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/anagrafica.importazione.start?file=' . $this->file );
            $I->see( 'file delle anagrafiche non trovato' );

            $I->assertCount( 0, $this->creati() );

        }

    }
