<?php

    /**
     * test della linguetta iscritti della lista
     *
     * scritto il 23/12/2026, quando su utensilerialughese la linguetta è risultata vuota per qualunque lista: la colonna
     * calcolata __consenso__ stava fra le colonne della vista, _default.view.php la metteva nella SELECT e liste_mail_view
     * non ce l'ha ( errore 1054 ); ora è in view.extra.cols, come la colonna pagamento dei tesseramenti
     *
     * la lista ha due iscritti, uno senza nessuna riga di consenso e uno che l'ha revocato; lista e indirizzi portano il
     * prefisso TEST-E2E-, e prima e dopo il test si tolgono con iscrizioni e consensi
     *
     * - la linguetta elenca tutti e due gli indirizzi;
     * - solo quello che ha revocato il consenso ha la scritta revocato
     *
     */

    class listeIscrittiCest {

        public function _before( BackendTester $I ) {

            $this->pulisci( $I );

        }

        public function _after( BackendTester $I ) {

            $this->pulisci( $I );

        }

        /**
         * toglie lista e indirizzi dei test, con le iscrizioni e i consensi attaccati
         */
        protected function pulisci( BackendTester $I ) {

            global $cf;

            $p = array( array( 's' => 'TEST-E2E-%' ) );

            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM liste_mail WHERE id_lista IN ( SELECT id FROM liste WHERE nome LIKE ? )', $p );
            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM liste_mail WHERE id_mail IN ( SELECT id FROM mail WHERE indirizzo LIKE ? )', $p );
            mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM anagrafica_consensi WHERE id_mail IN ( SELECT id FROM mail WHERE indirizzo LIKE ? )', $p );

            $I->deleteTestRecords( 'mail', 'indirizzo' );
            $I->deleteTestRecords( 'liste', 'nome' );

        }

        public function iscrittiConConsenso( BackendTester $I ) {

            $lista = $I->haveInDatabase( 'liste', array( 'nome' => $I->grabTestName( 'lista' ) ) );

            $attivo = $I->grabTestName( 'attivo' ) . '@example.com';
            $escluso = $I->grabTestName( 'escluso' ) . '@example.com';

            foreach( array( $attivo, $escluso ) as $indirizzo ) {
                $idMail = $I->haveInDatabase( 'mail', array( 'indirizzo' => $indirizzo ) );
                $I->haveInDatabase( 'liste_mail', array( 'id_lista' => $lista, 'id_mail' => $idMail, 'timestamp_inserimento' => time() ) );
            }

            $I->haveInDatabase( 'anagrafica_consensi', array(
                'id_mail' => $idMail,
                'id_consenso' => $I->grabFromDatabase( 'SELECT id FROM consensi WHERE codice = ?', array( 'INVIO_COMUNICAZIONI_MARKETING' ) ),
                'se_prestato' => 0,
                'timestamp_consenso' => time()
            ) );

            $I->amLoggedInAs( 'roots' );
            $I->amOnPageId( 'liste.form.iscritti', array( 'liste' => array( 'id' => $lista ) ) );

            $I->see( $attivo );
            $I->see( $escluso );
            $I->see( 'revocato', '//tr[contains(., "' . $escluso . '")]' );
            $I->dontSee( 'revocato', '//tr[contains(., "' . $attivo . '")]' );

        }

    }
