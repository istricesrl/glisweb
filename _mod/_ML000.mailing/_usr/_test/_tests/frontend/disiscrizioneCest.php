<?php

    /**
     * test della pagina di disiscrizione dalla newsletter
     *
     * scritto il 23/12/2026, quando su utensilerialughese il link in fondo alle newsletter dava una pagina bianca: la
     * pagina disiscrizione voleva il login ( auth roots, staff, guest ), e chi arriva dalla mail non è loggato; da
     * allora la pagina è pubblica
     *
     * il test prepara un indirizzo col consenso INVIO_COMUNICAZIONI_MARKETING e apre il link come lo scrive
     * _genera.mail.php, da visitatore non loggato:
     *
     * - con un token sbagliato la pagina dice che la disiscrizione è fallita e il consenso resta;
     * - con il token giusto la pagina chiede conferma, e aprire il link da solo non revoca niente;
     * - la conferma revoca il consenso ( se_prestato = 0 )
     *
     * l'indirizzo porta il prefisso dei record di test, quindi la pulizia toglie la riga di mail e a cascata quella di
     * anagrafica_consensi; un deploy con una pagina di disiscrizione diversa sostituisce questo test con
     * mod/ML000.mailing/usr/test/tests/frontend/disiscrizioneCest.php
     *
     */

    class disiscrizioneCest {

        // pulizia prima del test, per i record rimasti da giri interrotti
        public function _before( FrontendTester $I ) {

            $I->deleteTestRecords( 'mail', 'indirizzo' );

        }

        // pulizia dopo il test
        public function _after( FrontendTester $I ) {

            $I->deleteTestRecords( 'mail', 'indirizzo' );

        }

        // dal link della newsletter, senza login, la conferma revoca il consenso
        public function disiscrizioneDalLink( FrontendTester $I ) {

            $indirizzo = $I->grabTestName( 'disiscrizione' ) . '@example.com';

            // indirizzo col consenso marketing
            $idMail = $I->haveInDatabase( 'mail', array( 'indirizzo' => $indirizzo ) );
            $I->haveInDatabase( 'anagrafica_consensi', array(
                'id_mail' => $idMail,
                'id_consenso' => $I->grabFromDatabase( 'SELECT id FROM consensi WHERE codice = ?', array( 'INVIO_COMUNICAZIONI_MARKETING' ) ),
                'se_prestato' => 1,
                'timestamp_consenso' => time()
            ) );

            // token sbagliato: niente revoca
            $I->amOnPageId( 'disiscrizione', array( 'isc' => $idMail, 'mtk' => md5( 'sbagliato' ) ) );
            $I->rifiutaCookie();
            $I->see( 'disiscrizione dalla newsletter fallita' );
            $I->assertEquals( 1, $this->consenso( $I, $idMail ), 'consenso revocato con un token sbagliato' );

            // token giusto: la pagina chiede conferma, e aprirla non basta
            $I->amOnPageId( 'disiscrizione', array( 'isc' => $idMail, 'mtk' => md5( $idMail . $indirizzo ) ) );
            $I->see( $indirizzo );
            $I->seeElement( 'button[type="submit"]' );
            $I->assertEquals( 1, $this->consenso( $I, $idMail ), 'consenso revocato senza conferma' );

            // conferma
            $I->click( 'conferma la disiscrizione' );
            $I->waitForElementNotVisible( 'button[type="submit"]', 20 );
            $I->see( 'non riceverà più la newsletter' );
            $I->assertEquals( 0, $this->consenso( $I, $idMail ), 'consenso INVIO_COMUNICAZIONI_MARKETING non revocato' );

        }

        // il consenso marketing dell'indirizzo
        protected function consenso( FrontendTester $I, $idMail ) {

            return $I->grabFromDatabase(
                'SELECT anagrafica_consensi.se_prestato FROM anagrafica_consensi INNER JOIN consensi ON consensi.id = anagrafica_consensi.id_consenso WHERE consensi.codice = ? AND anagrafica_consensi.id_mail = ?',
                array( 'INVIO_COMUNICAZIONI_MARKETING', $idMail )
            );

        }

    }
