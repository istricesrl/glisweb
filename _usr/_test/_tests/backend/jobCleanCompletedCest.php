<?php

    /**
     * test del task job.clean.completed
     *
     * scritto il 02/12/2026, quando il task e' arrivato su latest con la finestra di conservazione ( giorni );
     * per non toccare i job veri del deploy di test la finestra e' di 20000 giorni, e l'unico job completato
     * piu' vecchio e' quello di prova, chiuso nel 1970
     *
     * - in anteprima conta e non cancella;
     * - cancella il completato vecchio, lascia il completato recente e quello non completato
     *
     */

    class jobCleanCompletedCest {

        // pulizia prima del test
        public function _before( BackendTester $I ) {

            $I->deleteTestRecords( 'job', 'nome' );

        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {

            $I->deleteTestRecords( 'job', 'nome' );

        }

        // crea i tre job di prova e ne restituisce i nomi
        protected function jobDiProva( BackendTester $I ) {

            $nomi = array(
                'vecchio' => $I->grabTestName( 'job.vecchio' ),
                'recente' => $I->grabTestName( 'job.recente' ),
                'aperto' => $I->grabTestName( 'job.aperto' )
            );

            $I->haveInDatabase( 'job', array( 'nome' => $nomi['vecchio'], 'job' => 'test', 'timestamp_completamento' => 1 ) );
            $I->haveInDatabase( 'job', array( 'nome' => $nomi['recente'], 'job' => 'test', 'timestamp_completamento' => time() ) );
            $I->haveInDatabase( 'job', array( 'nome' => $nomi['aperto'], 'job' => 'test' ) );

            return $nomi;

        }

        // lancia il task e ne restituisce il risultato
        protected function lancia( BackendTester $I, $query ) {

            $I->amOnPage( '/task/job.clean.completed?' . $query );

            return json_decode( $I->executeJS( 'return document.body.innerText;' ), true );

        }

        // in anteprima conta il vecchio e non cancella niente
        public function anteprima( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $nomi = $this->jobDiProva( $I );

            $r = $this->lancia( $I, 'giorni=20000&dryrun=1' );
            $I->assertEquals( 'OK', $r['__status__'] );
            $I->assertEquals( 20000, $r['giorni'] );
            $I->assertEquals( 1, $r['trovati'] );

            foreach( $nomi as $nome ) {
                $I->seeInDatabase( 'job', array( 'nome' => $nome ) );
            }

        }

        // cancella solo il completato fuori finestra
        public function cancellazione( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $nomi = $this->jobDiProva( $I );

            $r = $this->lancia( $I, 'giorni=20000' );
            $I->assertEquals( 'OK', $r['__status__'] );
            $I->assertEquals( 1, $r['trovati'] );

            $I->dontSeeInDatabase( 'job', array( 'nome' => $nomi['vecchio'] ) );
            $I->seeInDatabase( 'job', array( 'nome' => $nomi['recente'] ) );
            $I->seeInDatabase( 'job', array( 'nome' => $nomi['aperto'] ) );

        }

    }
