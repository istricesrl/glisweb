<?php

    /**
     * test del subform dei barcode nella scheda del prodotto
     *
     * la scheda prodotti.form mostra le righe di barcode del prodotto ( barcode, quantita, udm, note ) e permette di
     * aggiungerne; il controller le salva come figlie di prodotti grazie al vincolo barcode_ibfk_02, e scarta le righe
     * senza barcode ( campi_contenuto in _src/_config/_750.controller.php ); il gemello per gli articoli e'
     * articoliFormBarcodeCest
     *
     * il salvataggio della scheda riscrive il prodotto, quindi non si usa un prodotto vero: il prodotto di test ha un id
     * numerico alto e il marcatore nel nome, e si toglie in _before() e _after(); le righe dei barcode se ne vanno col
     * vincolo in cascata
     *
     * il test nasce in bernispa il 14/12/2026, insieme alla tabella barcode comune ad articoli e prodotti
     *
     */

    class prodottiFormBarcodeCest {

        // pulizia prima del test, per i resti di un giro interrotto
        public function _before( BackendTester $I ) {
            $I->deleteTestRecords( 'barcode', 'barcode' );
            $I->deleteTestRecords( 'prodotti', 'nome' );
        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {
            $I->deleteTestRecords( 'barcode', 'barcode' );
            $I->deleteTestRecords( 'prodotti', 'nome' );
        }

        // crea il prodotto di test e ne restituisce l'id; codice e tipologia servono, nella scheda sono obbligatori
        // e senza il browser non invia il form
        protected function prodottoTest( BackendTester $I ) {
            $id = 9900000000 + mt_rand( 1, 99999999 );
            $I->haveInDatabase( 'prodotti', array(
                'id' => $id,
                'id_tipologia' => $I->grabFromDatabase( 'SELECT min( id ) FROM tipologie_prodotti' ),
                'codice' => 'TEST-E2E-' . $id,
                'nome' => $I->grabTestName( 'p' )
            ) );
            return $id;
        }

        public function barcodeEsistente( BackendTester $I ) {

            $id = $this->prodottoTest( $I );
            $barcode = $I->grabTestName( 'b' );
            $I->haveInDatabase( 'barcode', array( 'barcode' => $barcode, 'id_prodotto' => $id, 'quantita' => 12 ) );

            // la riga compare nella scheda, con barcode e quantita
            $I->amLoggedInAs( 'roots' );
            $I->amOnPageId( 'prodotti.form', array( 'prodotti' => array( 'id' => $id ) ) );
            $I->seeElement( '#barcodebarcode input[name$="[barcode]"][value="' . $barcode . '"]' );
            $I->seeElement( '#barcodebarcode input[name$="[quantita]"][value="12"]' );

        }

        public function aggiuntaBarcode( BackendTester $I ) {

            $id = $this->prodottoTest( $I );
            $barcode = $I->grabTestName( 'n' );

            // si aggiunge una riga dal pulsante della legenda ( duplicate() la mette in cima, visibile ) e si salva la scheda
            $I->amLoggedInAs( 'roots' );
            $I->amOnPageId( 'prodotti.form', array( 'prodotti' => array( 'id' => $id ) ) );
            $I->click( '#barcodebarcode legend button' );
            $I->fillField( '#barcodebarcode .form-sub:not(.hidden) input[name$="[barcode]"]', $barcode );
            $I->fillField( '#barcodebarcode .form-sub:not(.hidden) input[name$="[quantita]"]', '6' );
            $I->click( '#form-prodotti button[placeholder="salva e rimani nella pagina attuale"]' );

            // la riga c'e', legata al prodotto e non a un articolo
            $I->seeInDatabase( 'barcode', array( 'barcode' => $barcode, 'id_prodotto' => $id, 'id_articolo' => NULL, 'quantita' => 6 ) );

        }

    }
