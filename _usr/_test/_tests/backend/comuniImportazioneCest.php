<?php

    /**
     * test del job comuni.importazione
     *
     * scritto il 02/12/2026, quando il job è arrivato su latest da glisweb: il dataset si legge con jobDatasetLeggi(),
     * regione e provincia si scrivono una volta per codice ISTAT e le righe si contano in workspace.conteggi
     *
     * il dataset ha due righe: un comune che c'è già nel database, letto con le sue regione e provincia, e una riga senza
     * nome; il job riscrive il comune con gli stessi valori, quindi non cambia niente nei dati veri, e salta l'altra
     *
     * - il job si completa, con una riga scritta e una saltata;
     * - il comune non si duplica e mantiene il suo ID;
     * - la mappa degli ID tiene regione e provincia del comune;
     * - il file di spool del dataset sparisce alla chiusura
     *
     */

    class comuniImportazioneCest {

        // ID del job di prova
        protected $job;

        // pulizia prima del test
        public function _before( BackendTester $I ) {

            $I->deleteTestRecords( 'job', 'nome' );

        }

        // pulizia dopo il test; il log del dataset lo scrive jobDatasetScrivi() sotto var/log/job/<id>/
        public function _after( BackendTester $I ) {

            $I->deleteTestRecords( 'job', 'nome' );

            if( ! empty( $this->job ) && is_dir( DIR_VAR_LOG_JOB . $this->job ) ) {
                recursiveDelete( DIR_VAR_LOG_JOB . $this->job . '/' );
            }

        }

        // un comune esistente si riscrive senza duplicarsi, una riga senza nome si salta
        public function comuneRiscrittoRigaSaltata( BackendTester $I ) {

            global $cf;

            // un comune vero, con regione e provincia
            $riga = mysqlSelectRow(
                $cf['mysql']['connection'],
                'SELECT regioni.id AS id_regione, regioni.nome AS nome_regione, regioni.codice_istat AS codice_istat_regione, '
               .'provincie.id AS id_provincia, provincie.nome AS nome_provincia, provincie.sigla AS sigla_auto, provincie.codice_istat AS codice_istat_provincia, '
               .'comuni.id AS id_comune, comuni.nome AS nome_comune, comuni.codice_istat AS codice_istat_comune, comuni.codice_catasto AS codice_catasto_comune '
               .'FROM comuni INNER JOIN provincie ON provincie.id = comuni.id_provincia INNER JOIN regioni ON regioni.id = provincie.id_regione '
               .'WHERE comuni.codice_istat IS NOT NULL AND provincie.codice_istat IS NOT NULL AND regioni.codice_istat IS NOT NULL '
               .'ORDER BY comuni.id LIMIT 1'
            );

            if( empty( $riga['id_comune'] ) ) {
                $I->markTestSkipped( 'nel database non ci sono comuni con i codici ISTAT' );
            }

            // il job
            $this->job = $I->haveInDatabase( 'job', array(
                'nome' => $I->grabTestName( 'comuni' ),
                'job' => '_src/_api/_job/_comuni.importazione.php',
                'iterazioni' => 1,
                'delay' => 0,
                'se_foreground' => 1,
                'workspace' => json_encode( array( 'test' => 1 ) )
            ) );

            // il dataset: la riga valida e una senza nome
            $senzaNome = $riga;
            $senzaNome['nome_comune'] = '';
            jobDatasetScrivi( array( 'id' => $this->job ), array( $riga, $senzaNome ) );

            // il job si fa avanzare come fa il browser, una passata per richiesta
            $I->amLoggedInAs( 'roots' );
            for( $i = 0; $i < 5 && ! $I->grabFromDatabase( 'SELECT timestamp_completamento FROM job WHERE id = ?', array( $this->job ) ); $i++ ) {
                $I->amOnPage( '/job/' . $this->job );
            }

            // completato, con i conteggi giusti
            $I->assertNotEmpty( $I->grabFromDatabase( 'SELECT timestamp_completamento FROM job WHERE id = ?', array( $this->job ) ) );
            $workspace = json_decode( $I->grabFromDatabase( 'SELECT workspace FROM job WHERE id = ?', array( $this->job ) ), true );
            $I->assertEquals( array( 'scritte' => 1, 'saltate' => 1, 'fallite' => 0 ), $workspace['conteggi'] );
            $I->assertEquals( $riga['id_regione'], $workspace['id']['regioni'][ $riga['codice_istat_regione'] ] );
            $I->assertEquals( $riga['id_provincia'], $workspace['id']['provincie'][ $riga['codice_istat_provincia'] ] );

            // il comune non si è duplicato e ha lo stesso ID
            $I->assertEquals( 1, $I->grabFromDatabase( 'SELECT count(*) FROM comuni WHERE codice_istat = ?', array( $riga['codice_istat_comune'] ) ) );
            $I->assertEquals( $riga['id_comune'], $I->grabFromDatabase( 'SELECT id FROM comuni WHERE codice_istat = ?', array( $riga['codice_istat_comune'] ) ) );

            // il file di spool è stato tolto
            clearstatcache();
            $I->assertFileDoesNotExist( getFullPath( jobDatasetFile( array( 'id' => $this->job ) ) ) );

        }

    }
