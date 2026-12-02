<?php

    /**
     * test del task anagrafica.indirizzi.normalizzazione, della vista delle righe da normalizzare e del controller before
     *
     * il task collega a un record di indirizzi le righe di anagrafica_indirizzi scritte solo in linea ( tipicamente da un
     * import, nel formato indirizzo|civico|localita|cap|comune|provincia|stato ), e marca in note_elaborazione quelle che
     * non riesce a normalizzare; il controller _anagrafica.indirizzi.before.php azzera la marcatura quando l'operatore
     * corregge l'indirizzo dal form, così il task la riprende
     *
     * l'anagrafica di prova si scrive col nome TEST-E2E-, gli indirizzi col via TEST-E2E-; le righe di
     * anagrafica_indirizzi se ne vanno in cascata con l'una o con gli altri. Il task si chiama sempre con id=, così non
     * prende le righe vere della coda
     *
     */

    class anagraficaIndirizziNormalizzazioneCest {

        // pulizia prima del test
        public function _before( BackendTester $I ) {

            $I->deleteTestRecords( 'indirizzi', 'indirizzo' );
            $I->deleteTestRecords( 'anagrafica', 'denominazione' );

        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {

            $I->deleteTestRecords( 'indirizzi', 'indirizzo' );
            $I->deleteTestRecords( 'anagrafica', 'denominazione' );

        }

        // anagrafica di prova con una riga di indirizzo in linea
        private function rigaInLinea( BackendTester $I, $indirizzo ) {

            $anagrafica = $I->haveInDatabase( 'anagrafica', array(
                'denominazione' => $I->grabTestName( 'normalizzazione' )
            ) );

            return $I->haveInDatabase( 'anagrafica_indirizzi', array(
                'id_anagrafica' => $anagrafica,
                'indirizzo' => $indirizzo
            ) );

        }

        // un indirizzo importato con comune e provincia validi si collega a un record di indirizzi
        public function normalizzazioneRiuscita( BackendTester $I ) {

            $comune = $I->grabFromDatabase(
                'SELECT comuni.nome FROM comuni INNER JOIN provincie ON provincie.id = comuni.id_provincia '.
                'INNER JOIN regioni ON regioni.id = provincie.id_regione INNER JOIN stati ON stati.id = regioni.id_stato '.
                'WHERE stati.iso31661alpha2 = ? AND provincie.sigla IS NOT NULL ORDER BY comuni.id LIMIT 1',
                array( 'IT' )
            );
            $sigla = $I->grabFromDatabase(
                'SELECT provincie.sigla FROM comuni INNER JOIN provincie ON provincie.id = comuni.id_provincia WHERE comuni.nome = ? ORDER BY comuni.id LIMIT 1',
                array( $comune )
            );

            $via = $I->grabTestName( 'via' );
            $id = $this->rigaInLinea( $I, $via . '|1||00000|' . $comune . '|' . $sigla . '|IT' );

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/AN000.anagrafica/anagrafica.indirizzi.normalizzazione?id=' . $id );

            $I->seeInDatabase( 'indirizzi', array( 'indirizzo' => $via, 'civico' => '1', 'cap' => '00000' ) );
            $I->dontSeeInDatabase( 'anagrafica_indirizzi', array( 'id' => $id, 'id_indirizzo' => NULL ) );
            $I->seeInDatabase( 'anagrafica_indirizzi', array( 'id' => $id, 'note_elaborazione' => NULL, 'id_ruolo' => 1 ) );

        }

        // un comune che non esiste marca la riga, che resta nella vista delle righe da normalizzare
        public function comuneInesistente( BackendTester $I ) {

            // la pagina della vista e' nuova: il server la deve trovare nella cache delle pagine
            $I->clearGliswebCache();

            $via = $I->grabTestName( 'via' );
            $id = $this->rigaInLinea( $I, $via . '|1||00000|TEST-E2E-comune inesistente|IT' );

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/AN000.anagrafica/anagrafica.indirizzi.normalizzazione?id=' . $id );

            $I->seeInDatabase( 'anagrafica_indirizzi', array( 'id' => $id, 'id_indirizzo' => NULL ) );
            $I->assertStringStartsWith(
                'impossibile da normalizzare: comune non trovato',
                (string) $I->grabFromDatabase( 'SELECT note_elaborazione FROM anagrafica_indirizzi WHERE id = ?', array( $id ) )
            );

            $I->amOnPageId( 'anagrafica.archivio.anagrafica.indirizzi.normalizzazione.view' );
            $I->see( 'da normalizzare' );

        }

        // correggere l'indirizzo dal form rimette la riga in coda, salvarlo uguale no
        public function resetDellaMarcatura( BackendTester $I ) {

            $via = $I->grabTestName( 'via' );
            $id = $this->rigaInLinea( $I, $via );
            $I->updateInDatabase( 'anagrafica_indirizzi', array( 'id' => $id, 'note_elaborazione' => 'impossibile da normalizzare: TEST-E2E-' ) );

            $I->amLoggedInAs( 'roots' );

            // salvataggio con lo stesso indirizzo: la marcatura resta
            $I->amOnPageId( 'anagrafica.archivio.anagrafica.indirizzi.form', array( 'anagrafica_indirizzi' => array( 'id' => $id ) ) );
            $I->click( '#form-anagrafica_indirizzi button .fa-floppy-disk' );
            $I->dontSeeInDatabase( 'anagrafica_indirizzi', array( 'id' => $id, 'note_elaborazione' => NULL ) );

            // salvataggio con l'indirizzo corretto: la marcatura cade
            $I->amOnPageId( 'anagrafica.archivio.anagrafica.indirizzi.form', array( 'anagrafica_indirizzi' => array( 'id' => $id ) ) );
            $I->fillField( 'anagrafica_indirizzi[indirizzo]', $via . ' corretta' );
            $I->click( '#form-anagrafica_indirizzi button .fa-floppy-disk' );
            $I->seeInDatabase( 'anagrafica_indirizzi', array( 'id' => $id, 'indirizzo' => $via . ' corretta', 'note_elaborazione' => NULL ) );

        }

    }
