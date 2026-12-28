<?php

    /**
     * test della quantità delle righe di carrello
     *
     * carrelli_articoli.quantita è un intero: lo STEP 5 di _750.controller.php riconduce la quantità richiesta a un
     * numero intero di pezzi prima di calcolare il prezzo, così il prezzo della riga e la quantità scritta a database
     * nascono dallo stesso numero; una quantità sotto il pezzo intero non mette niente a carrello
     *
     * le pagine si aprono da roots; le righe si riconoscono dal destinatario, un'anagrafica col prefisso TEST-E2E-
     *
     */

    class carrelloQuantitaCest {

        // pulizia prima del test
        public function _before( BackendTester $I ) {

            $this->pulizia( $I );

        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {

            $this->pulizia( $I );

        }

        // toglie i carrelli delle anagrafiche di test, con le righe, e le anagrafiche
        protected function pulizia( BackendTester $I ) {

            global $cf;

            // i carrelli si raccolgono prima: le righe se ne vanno in CASCADE col carrello
            $carrelli = mysqlSelectColumn( 'id_carrello', $cf['mysql']['connection'], 'SELECT DISTINCT carrelli_articoli.id_carrello FROM carrelli_articoli INNER JOIN anagrafica ON anagrafica.id = carrelli_articoli.destinatario_id_anagrafica WHERE anagrafica.nome LIKE ?', array( array( 's' => 'TEST-E2E-%' ) ) );
            foreach( (array) $carrelli as $carrello ) {
                mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM carrelli WHERE id = ?', array( array( 's' => $carrello ) ) );
            }
            $I->deleteTestRecords( 'anagrafica', 'nome' );

        }

        // mette a carrello un articolo con la quantità data, per un destinatario di test; restituisce il destinatario
        protected function carrello( BackendTester $I, $quantita ) {

            $anagrafica = $I->haveInDatabase( 'anagrafica', array(
                'nome' => $I->grabTestName( 'quantita' ),
                'cognome' => 'Carrello',
                'timestamp_inserimento' => time()
            ) );

            // un articolo con un prezzo, se c'è, così il totale della riga dice qualcosa
            $articolo = $I->grabFromDatabase( 'SELECT id_articolo FROM prezzi WHERE id_articolo IS NOT NULL AND prezzo > 0 ORDER BY id DESC LIMIT 1' );
            if( empty( $articolo ) ) {
                $articolo = $I->grabFromDatabase( 'SELECT id FROM articoli ORDER BY id DESC LIMIT 1' );
            }
            $I->assertNotEmpty( $articolo, 'articolo da mettere a carrello' );

            $I->amOnPageId( 'ecommerce.carrello', array(
                '__carrello__' => array(
                    '__articolo__' => array(
                        'quantita' => $quantita,
                        'id_iva' => $I->grabFromDatabase( 'SELECT id FROM iva ORDER BY id LIMIT 1' ),
                        'id_articolo' => $articolo,
                        'destinatario_id_anagrafica' => $anagrafica
                    )
                )
            ) );

            return $anagrafica;

        }

        // una quantità frazionaria diventa un numero intero di pezzi, e il prezzo si calcola su quello
        public function quantitaFrazionariaIntera( BackendTester $I ) {

            global $cf;

            $I->amLoggedInAs( 'roots' );
            $anagrafica = $this->carrello( $I, '2.7' );

            $riga = mysqlSelectRow( $cf['mysql']['connection'], 'SELECT quantita, prezzo_lordo_unitario, prezzo_lordo_totale FROM carrelli_articoli WHERE destinatario_id_anagrafica = ?', array( array( 's' => $anagrafica ) ) );
            $I->assertNotEmpty( $riga, 'riga di carrello' );
            $I->assertEquals( 2, (int) $riga['quantita'], 'quantità intera a database' );
            $I->assertEquals( round( 2 * (float) $riga['prezzo_lordo_unitario'], 2 ), round( (float) $riga['prezzo_lordo_totale'], 2 ), 'prezzo calcolato sulla quantità scritta' );

        }

        // una quantità sotto il pezzo intero non mette niente a carrello
        public function quantitaSottoUnoNonAggiunta( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            foreach( array( '0.01', '0.5', '-1' ) as $quantita ) {
                $anagrafica = $this->carrello( $I, $quantita );
                $I->assertEquals( 0, (int) $I->grabFromDatabase( 'SELECT count(*) FROM carrelli_articoli WHERE destinatario_id_anagrafica = ?', array( $anagrafica ) ), 'nessuna riga per la quantità ' . $quantita );
            }

        }

        // la quantità intera resta com'è
        public function quantitaInteraInvariata( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $anagrafica = $this->carrello( $I, '3' );

            $I->assertEquals( 3, (int) $I->grabFromDatabase( 'SELECT quantita FROM carrelli_articoli WHERE destinatario_id_anagrafica = ?', array( $anagrafica ) ), 'quantità intera a database' );

        }

    }
