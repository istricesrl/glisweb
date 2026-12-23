<?php

    /**
     * test della tendina dell'archivio immagini nel popup di inserimento immagine dell'editor visuale
     *
     * scritto il 23/12/2026, quando su richiesta di Fabio ( via utensilerialughese ) il popup di insertImage di
     * Trumbowyg nella linguetta del testo dei contenuti si è arricchito di una tendina con le immagini dell'archivio
     * di _IM000.immagini: scelta l'immagine, il campo URL si compila e l'inserimento resta quello standard
     *
     * il contenuto e l'immagine portano il prefisso TEST-E2E-, e prima e dopo il test si tolgono; il test si salta se
     * _IM000.immagini non è attivo, perché senza il modulo la tendina non c'è e il popup è quello originale
     *
     * - lo staff apre la linguetta, clicca insertImage e trova l'immagine di prova nella tendina;
     * - scelta l'immagine, il campo URL si compila col suo percorso;
     * - confermato e salvato, il testo del contenuto contiene il tag img con quel percorso
     *
     */

    class wysiwygArchivioImmaginiCest {

        public function _before( BackendTester $I ) {

            $this->pulisci( $I );

        }

        public function _after( BackendTester $I ) {

            $this->pulisci( $I );

        }

        /**
         * toglie il contenuto e l'immagine dei test
         */
        protected function pulisci( BackendTester $I ) {

            $I->deleteTestRecords( 'contenuti', 'title' );
            $I->deleteTestRecords( 'immagini', 'nome' );

        }

        public function immagineDallArchivio( BackendTester $I, \Codeception\Scenario $scenario ) {

            global $cf;

            if( ! in_array( 'IM000.immagini', $cf['mods']['active']['array'] ) ) {
                $scenario->skip( 'il modulo IM000.immagini non è attivo, il popup di insertImage è quello originale' );
            }

            $nome = $I->grabTestName( 'immagine' );
            $path = 'var/contenuti/immagini/' . $nome . '.jpg';

            $I->haveInDatabase( 'immagini', array( 'nome' => $nome, 'path' => $path ) );
            $contenuto = $I->haveInDatabase( 'contenuti', array( 'title' => $I->grabTestName( 'contenuto' ) ) );

            $I->clearGliswebCache();

            $I->amLoggedInAs( 'staff' );
            $I->amOnPageId( 'contenuti.archivio.contenuti.form.wysiwyg', array( 'contenuti' => array( 'id' => $contenuto ) ) );

            $I->waitForElementVisible( '.trumbowyg-insertImage-button', 10 );
            $I->click( '.trumbowyg-insertImage-button' );

            $I->waitForElementVisible( '.trumbowyg-modal select[name="archivio"]', 10 );
            $I->seeElement( '.trumbowyg-modal select[name="archivio"] option', array( 'value' => $cf['site']['root'] . $path ) );

            $I->selectOption( '.trumbowyg-modal select[name="archivio"]', $nome );
            $I->seeInField( '.trumbowyg-modal input[name="url"]', $cf['site']['root'] . $path );

            $I->click( '.trumbowyg-modal .trumbowyg-modal-submit' );
            $I->waitForElement( '.trumbowyg-editor img[src="' . $cf['site']['root'] . $path . '"]', 10 );

            $I->click( '#form-contenuti button .fa-floppy-disk' );
            $I->wait( 2 );

            $testo = $I->grabFromDatabase( 'SELECT testo FROM contenuti WHERE id = ?', array( $contenuto ) );
            $I->assertStringContainsString( $path, (string) $testo );

        }

    }
