<?php

    /**
     * test del task pianificazioni.clean
     *
     * scritto il 02/12/2026, quando il task è arrivato nel modulo con il modal pulisci; la pianificazione di prova è di
     * attività, con tre attività programmate il 1, il 2 e il 3 gennaio 2020
     *
     * - senza id rifiuta;
     * - con da e a cancella solo l'attività compresa e lascia la pianificazione;
     * - con elimina cancella le attività e la pianificazione
     *
     */

    class pianificazioniCleanCest {

        // pulizia prima del test
        public function _before( BackendTester $I ) {

            $I->deleteTestRecords( 'attivita', 'nome' );
            $I->deleteTestRecords( 'pianificazioni', 'nome' );

        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {

            $I->deleteTestRecords( 'attivita', 'nome' );
            $I->deleteTestRecords( 'pianificazioni', 'nome' );

        }

        // crea la pianificazione e le tre attività di prova, e ne restituisce gli id
        protected function pianificazioneDiProva( BackendTester $I ) {

            $id = $I->haveInDatabase( 'pianificazioni', array( 'nome' => $I->grabTestName( 'pianificazione' ), 'entita' => 'attivita' ) );

            $attivita = array();
            foreach( array( '2020-01-01', '2020-01-02', '2020-01-03' ) as $data ) {
                $attivita[ $data ] = $I->haveInDatabase( 'attivita', array(
                    'nome' => $I->grabTestName( 'attivita.' . $data ),
                    'id_pianificazione' => $id,
                    'data_programmazione' => $data
                ) );
            }

            return array( 'id' => $id, 'attivita' => $attivita );

        }

        // lancia il task e ne restituisce il risultato
        protected function lancia( BackendTester $I, $query ) {

            $I->amOnPage( '/task/PI000.pianificazioni/pianificazioni.clean?' . $query );

            return json_decode( $I->executeJS( 'return document.body.innerText;' ), true );

        }

        // senza id rifiuta
        public function senzaId( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );

            $r = $this->lancia( $I, 'da=2020-01-01' );
            $I->assertEquals( 'NO', $r['__status__'] );

        }

        // cancella solo l'attività compresa fra da e a
        public function intervallo( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $p = $this->pianificazioneDiProva( $I );

            $r = $this->lancia( $I, 'id=' . $p['id'] . '&da=2020-01-02&a=2020-01-02' );
            $I->assertEquals( 'OK', $r['__status__'] );

            $I->seeInDatabase( 'attivita', array( 'id' => $p['attivita']['2020-01-01'] ) );
            $I->dontSeeInDatabase( 'attivita', array( 'id' => $p['attivita']['2020-01-02'] ) );
            $I->seeInDatabase( 'attivita', array( 'id' => $p['attivita']['2020-01-03'] ) );
            $I->seeInDatabase( 'pianificazioni', array( 'id' => $p['id'], 'token' => NULL ) );

        }

        // con elimina cancella le attività e la pianificazione
        public function elimina( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $p = $this->pianificazioneDiProva( $I );

            $r = $this->lancia( $I, 'id=' . $p['id'] . '&elimina=1' );
            $I->assertEquals( 'OK', $r['__status__'] );

            foreach( $p['attivita'] as $id ) {
                $I->dontSeeInDatabase( 'attivita', array( 'id' => $id ) );
            }
            $I->dontSeeInDatabase( 'pianificazioni', array( 'id' => $p['id'] ) );

        }

    }
