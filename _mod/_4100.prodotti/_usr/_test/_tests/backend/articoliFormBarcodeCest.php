<?php

    /**
     * test del subform dei barcode nella scheda dell'articolo
     *
     * la scheda articoli.form mostra le righe di barcode dell'articolo ( barcode, quantita, udm, note ) e permette di
     * aggiungerne; il controller le salva come figlie di articoli grazie al vincolo barcode_ibfk_01, e scarta le righe
     * senza barcode ( campi_contenuto in _src/_config/_750.controller.php ); il gemello per i prodotti e'
     * prodottiFormBarcodeCest
     *
     * il salvataggio della scheda riscrive l'articolo, quindi non si usa un articolo vero: prodotto e articolo di test
     * hanno un id numerico alto e il marcatore nel nome, e si tolgono in _before() e _after(); le righe dei barcode
     * se ne vanno col vincolo in cascata
     *
     * il test nasce in bernispa ( tabella __report_barcode_qta__ ), e' passato nello standard il 10/12/2026 su
     * barcode_articoli e il 14/12/2026 sulla tabella barcode, comune ad articoli e prodotti
     *
     */

    class articoliFormBarcodeCest {

        // pulizia prima del test, per i resti di un giro interrotto
        public function _before( BackendTester $I ) {
            $I->deleteTestRecords( 'barcode', 'barcode' );
            $I->deleteTestRecords( 'articoli', 'nome' );
            $I->deleteTestRecords( 'prodotti', 'nome' );
        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {
            $I->deleteTestRecords( 'barcode', 'barcode' );
            $I->deleteTestRecords( 'articoli', 'nome' );
            $I->deleteTestRecords( 'prodotti', 'nome' );
        }

        // crea prodotto e articolo di test e ne restituisce l'id; il codice serve, nella scheda e' obbligatorio
        protected function articoloTest( BackendTester $I ) {
            $id = 9900000000 + mt_rand( 1, 99999999 );
            $I->haveInDatabase( 'prodotti', array( 'id' => $id, 'codice' => 'TEST-E2E-' . $id, 'nome' => $I->grabTestName( 'p' ) ) );
            $I->haveInDatabase( 'articoli', array( 'id' => $id, 'id_prodotto' => $id, 'codice' => 'TEST-E2E-' . $id, 'nome' => $I->grabTestName( 'a' ) ) );
            return $id;
        }

        public function barcodeEsistente( BackendTester $I ) {

            $id = $this->articoloTest( $I );
            $barcode = $I->grabTestName( 'b' );
            $I->haveInDatabase( 'barcode', array( 'barcode' => $barcode, 'id_articolo' => $id, 'quantita' => 12 ) );

            // la riga compare nella scheda, con barcode e pezzi per confezione
            $I->amLoggedInAs( 'roots' );
            $I->amOnPageId( 'articoli.form', array( 'articoli' => array( 'id' => $id ) ) );
            $I->seeElement( '#barcodebarcode input[name$="[barcode]"][value="' . $barcode . '"]' );
            $I->seeElement( '#barcodebarcode input[name$="[quantita]"][value="12"]' );

        }

        public function aggiuntaBarcode( BackendTester $I ) {

            $id = $this->articoloTest( $I );
            $barcode = $I->grabTestName( 'n' );

            // si aggiunge una riga dal pulsante della legenda ( duplicate() la mette in cima, visibile ) e si salva la scheda
            $I->amLoggedInAs( 'roots' );
            $I->amOnPageId( 'articoli.form', array( 'articoli' => array( 'id' => $id ) ) );
            $I->click( '#barcodebarcode legend button' );
            $I->fillField( '#barcodebarcode .form-sub:not(.hidden) input[name$="[barcode]"]', $barcode );
            $I->fillField( '#barcodebarcode .form-sub:not(.hidden) input[name$="[quantita]"]', '6' );
            $I->click( '#form-articoli button[placeholder="salva e rimani nella pagina attuale"]' );

            // la riga c'e', legata all'articolo
            $I->seeInDatabase( 'barcode', array( 'barcode' => $barcode, 'id_articolo' => $id, 'quantita' => 6 ) );

        }

    }
