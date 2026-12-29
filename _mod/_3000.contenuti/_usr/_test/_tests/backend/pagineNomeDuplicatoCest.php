<?php

    /**
     * test dell'errore di salvataggio mostrato nel form delle pagine
     *
     * rinomina una pagina col nome di una sorella ( stesso genitore, chiave unica `unica` ): il salvataggio
     * fallisce con un 1062 e il form deve dirlo con un alert, invece di ricaricarsi in silenzio coi dati di
     * prima ( _src/_config/_750.controller.php, fix del 29/12/2026, caso megimbe 1291 )
     *
     */

    class pagineNomeDuplicatoCest {

        // pulizia prima del test, per i record rimasti da giri interrotti
        public function _before( BackendTester $I ) {

            $I->deleteTestRecords( 'pagine', 'nome' );

        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {

            $I->deleteTestRecords( 'pagine', 'nome' );

        }

        // rinomina con un nome gia' usato sotto lo stesso genitore
        public function nomeDuplicato( BackendTester $I ) {

            // i siti stanno nella configurazione, non in una tabella: se ne prende uno dalle pagine che ci sono, perche' senza
            // id_sito il form non carica la tendina dei genitori e il salvataggio manda id_genitore vuoto
            $idSito = $I->grabFromDatabase( 'SELECT id_sito FROM pagine WHERE id_sito IS NOT NULL ORDER BY id LIMIT 1' );

            // il genitore serve: con id_genitore NULL la chiave unica non scatta
            $idGenitore = $I->haveInDatabase( 'pagine', array( 'id_sito' => $idSito, 'nome' => $I->grabTestName( 'genitore' ) ) );
            $nomeUno = $I->grabTestName( 'uno' );
            $I->haveInDatabase( 'pagine', array( 'id_sito' => $idSito, 'id_genitore' => $idGenitore, 'nome' => $nomeUno ) );
            $nomeDue = $I->grabTestName( 'due' );
            $idDue = $I->haveInDatabase( 'pagine', array( 'id_sito' => $idSito, 'id_genitore' => $idGenitore, 'nome' => $nomeDue ) );

            $I->amLoggedInAs( 'roots' );

            // la seconda pagina prende il nome della prima; i pulsanti di salvataggio stanno nella barra, fuori dal form, e il tooltip toglie il title
            $I->amOnPageId( 'pagine.form', array( 'pagine' => array( 'id' => $idDue ) ) );
            $I->fillField( 'pagine[nome]', $nomeUno );
            $I->click( 'button[placeholder="salva e rimani nella pagina attuale"]' );

            // l'utente lo vede, e il database non e' cambiato
            $I->see( 'salvataggio non riuscito', '.alert-danger' );
            $I->seeInDatabase( 'pagine', array( 'id' => $idDue, 'nome' => $nomeDue ) );

        }

    }
