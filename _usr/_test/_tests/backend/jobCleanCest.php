<?php

    /**
     * test del task job.clean
     *
     * scritto il 02/12/2026: job.clean e' l'interruttore di emergenza, svuota la tabella job senza condizioni, e
     * per questo dal cron rifiuta; il test controlla proprio il rifiuto, mettendo il task in pianificazione e
     * facendo girare il cron, perche' il ramo che cancella davvero svuoterebbe i job veri del deploy di test
     *
     * - lanciato dal cron rifiuta, lo dice nell'esito e non cancella niente
     *
     */

    class jobCleanCest {

        // pulizia prima del test
        public function _before( BackendTester $I ) {

            $I->deleteTestRecords( 'job', 'nome' );
            $I->deleteTestRecords( 'task', 'note_archiviazione' );

        }

        // pulizia dopo il test
        public function _after( BackendTester $I ) {

            $I->deleteTestRecords( 'job', 'nome' );
            $I->deleteTestRecords( 'task', 'note_archiviazione' );

        }

        // dal cron rifiuta e non cancella
        // NOTA la riga di pianificazione di prova si riconosce dalle note, il percorso del task e' quello vero
        public function dalCronRifiuta( BackendTester $I ) {

            $nome = $I->grabTestName( 'job.in.corso' );
            $I->haveInDatabase( 'job', array( 'nome' => $nome, 'job' => 'test' ) );

            $I->haveInDatabase( 'task', array(
                'task' => '_src/_api/_task/_job.clean.php',
                'iterazioni' => 1,
                'note_archiviazione' => $I->grabTestName( 'job.clean' )
            ) );

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/api/cron' );
            $I->see( 'non si lancia dal cron' );

            $I->seeInDatabase( 'job', array( 'nome' => $nome ) );

        }

    }
