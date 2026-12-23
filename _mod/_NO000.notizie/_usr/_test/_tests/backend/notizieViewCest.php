<?php

    /**
     * test della vista delle notizie
     *
     * scrive due notizie, una con una pubblicazione in corso e una con la pubblicazione scaduta, poi controlla
     * che il filtro pubblicate / non pubblicate le separi e che le colonne di inizio e fine pubblicazione
     * mostrino le date della pubblicazione
     *
     */

    class notizieViewCest {

        // pulizia prima del test, per i record rimasti da giri interrotti; le pubblicazioni se ne vanno
        // con le notizie, per la ON DELETE CASCADE su id_notizia
        public function _before( BackendTester $I ) {

            $I->deleteTestRecords( 'notizie', 'nome' );

        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {

            $I->deleteTestRecords( 'notizie', 'nome' );

        }

        // filtro pubblicate / non pubblicate e colonne delle date
        public function filtroPubblicazione( BackendTester $I ) {

            $pubblicata = $I->grabTestName( 'notizia-pubblicata' );
            $scaduta = $I->grabTestName( 'notizia-scaduta' );
            $tipologia = $I->grabFromDatabase( 'SELECT min( id ) FROM tipologie_pubblicazioni' );

            // la pubblicazione in corso e' cominciata ieri e finisce fra un mese, quella scaduta e' finita ieri
            $inizio = strtotime( 'yesterday 10:00' );
            $fine = strtotime( '+1 month 10:00' );

            $idPubblicata = $I->haveInDatabase( 'notizie', array( 'nome' => $pubblicata ) );
            $I->haveInDatabase( 'pubblicazioni', array( 'id_notizia' => $idPubblicata, 'id_tipologia' => $tipologia, 'timestamp_inizio' => $inizio, 'timestamp_fine' => $fine ) );

            $idScaduta = $I->haveInDatabase( 'notizie', array( 'nome' => $scaduta ) );
            $I->haveInDatabase( 'pubblicazioni', array( 'id_notizia' => $idScaduta, 'id_tipologia' => $tipologia, 'timestamp_inizio' => strtotime( '-1 month' ), 'timestamp_fine' => strtotime( '-1 day' ) ) );

            $I->amLoggedInAs( 'roots' );
            $I->amOnPageId( 'contenuti.notizie.view' );

            // senza filtro si vedono tutte e due, con le date della pubblicazione in corso
            $I->see( $pubblicata );
            $I->see( $scaduta );
            $I->see( date( 'Y-m-d H:i', $inizio ) );
            $I->see( date( 'Y-m-d H:i', $fine ) );

            // solo le pubblicate
            $I->selectOption( 'select[name$="[__filters__][se_pubblicata][EQ]"]', '1' );
            $I->waitForElement( 'select[name$="[__filters__][se_pubblicata][EQ]"] option[value="1"][selected]', 10 );
            $I->see( $pubblicata );
            $I->dontSee( $scaduta );

            // solo le non pubblicate
            $I->selectOption( 'select[name$="[__filters__][se_pubblicata][EQ]"]', '0' );
            $I->waitForElement( 'select[name$="[__filters__][se_pubblicata][EQ]"] option[value="0"][selected]', 10 );
            $I->see( $scaduta );
            $I->dontSee( $pubblicata );

        }

    }
