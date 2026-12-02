<?php

    /**
     * test del task comuni.importazione.start
     *
     * scritto il 02/12/2026, quando il task è arrivato su latest da glisweb: il dataset non va più in memcache ma passa da
     * jobDatasetScrivi(), e il parametro file permette di importare un elenco già in tmp/ senza scaricarlo da ISTAT
     *
     * l'elenco di prova è un xlsx con le 26 colonne del tracciato ISTAT e due righe; il job creato è in foreground, quindi
     * non parte, e il test lo toglie insieme al suo dataset
     *
     * - il task crea il job e ne salva il dataset, con l'esito nel workspace;
     * - il dataset ha una riga per comune e tiene solo le otto colonne che il job usa;
     * - con un file che non c'è non crea nessun job
     *
     */

    class comuniImportazioneStartCest {

        // nome del file di prova in tmp/
        protected $file;

        // ultimo ID dei job prima del test
        protected $prima;

        // settaggi pre test
        public function _before( BackendTester $I ) {

            global $cf;

            $this->file = 'TEST-E2E-' . getmypid() . '.xlsx';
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

            deleteFile( 'tmp/' . $this->file );

        }

        // i job del task creati dopo l'inizio del test
        protected function creati() {

            global $cf;

            return array_column( (array) mysqlQuery(
                $cf['mysql']['connection'],
                'SELECT id FROM job WHERE id > ? AND job = ?',
                array( array( 's' => $this->prima ), array( 's' => '_src/_api/_job/_comuni.importazione.php' ) )
            ), 'id' );

        }

        // una riga del tracciato ISTAT, con le colonne non usate valorizzate
        protected function riga( $comune, $catasto ) {

            $riga = array();
            foreach( array(
                'codice_istat_regione', 'codice_istat_provincia', 'codice_provincia_storico', 'progressivo_comune',
                'codice_istat_comune', 'denominazione_ita_stra', 'nome_comune', 'denominazione_altra_lingua',
                'codice_ripartizione_geografica', 'ripartizione_geografica', 'nome_regione', 'nome_provincia',
                'tipologia_territoriale', 'flag', 'sigla_auto', 'codice_comune_numerico', 'codice_comune_2016',
                'codice_comune_2009', 'codice_comune_2005', 'codice_catasto_comune', 'nuts3_2010', 'nuts1_2021',
                'nuts2_2021', 'nuts3_2021', 'nuts_1', 'nuts_2'
            ) as $colonna ) {
                $riga[ $colonna ] = 'x';
            }

            $riga['nome_comune'] = $comune;
            $riga['codice_catasto_comune'] = $catasto;

            return $riga;

        }

        // il task crea il job e ne salva il dataset filtrato
        public function jobCreatoDatasetFiltrato( BackendTester $I ) {

            array2xlsFile( 'tmp/' . $this->file, array( $this->riga( 'TEST-E2E-uno', 'Z901' ), $this->riga( 'TEST-E2E-due', 'Z902' ) ) );

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/comuni.importazione.start?file=' . $this->file );

            // un job solo, in foreground, con l'esito del dataset nel workspace
            $creati = $this->creati();
            $I->assertCount( 1, $creati );
            $I->assertEquals( 1, $I->grabFromDatabase( 'SELECT se_foreground FROM job WHERE id = ?', array( $creati[0] ) ) );
            $workspace = json_decode( $I->grabFromDatabase( 'SELECT workspace FROM job WHERE id = ?', array( $creati[0] ) ), true );
            $I->assertContains( $workspace['dataset']['dove'], array( 'cache', 'file' ) );

            // il dataset: due righe, otto colonne
            $dataset = jobDatasetLeggi( array( 'id' => $creati[0] ) );
            $I->assertCount( 2, $dataset );
            $I->assertEquals( array(
                'codice_istat_regione', 'codice_istat_provincia', 'codice_istat_comune', 'nome_comune',
                'nome_regione', 'nome_provincia', 'sigla_auto', 'codice_catasto_comune'
            ), array_keys( $dataset[0] ) );
            $I->assertEquals( 'TEST-E2E-due', $dataset[1]['nome_comune'] );
            $I->assertEquals( 'Z902', $dataset[1]['codice_catasto_comune'] );

        }

        // con un file che non c'è il task non crea nessun job
        public function fileMancanteNessunJob( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/comuni.importazione.start?file=' . $this->file );
            $I->see( 'file dei comuni non trovato' );

            $I->assertCount( 0, $this->creati() );

        }

    }
