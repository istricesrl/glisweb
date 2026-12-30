<?php

    /**
     * test del listener delle notifiche di MonetaWeb
     *
     * il listener ( _src/_api/_monetaweb.listener.php ) accetta una notifica solo se il securitytoken ( ref ) è uno di
     * quelli salvati all'avvio del pagamento; un esito negativo registra il fallimento sul carrello, salvo che il
     * carrello risulti già pagato: il gateway può mandare dopo la notifica di successo altre notifiche negative per
     * la stessa transazione, e non devono sovrascrivere il pagamento; i carrelli si riconoscono dal nome
     * dell'intestatario che porta il prefisso TEST-E2E-
     *
     */

    class monetawebListenerCest {

        // pulizia prima del test
        public function _before( FrontendTester $I ) {

            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );

        }

        // pulizia dopo il test
        public function _after( FrontendTester $I ) {

            $I->deleteTestRecords( 'carrelli', 'intestazione_nome' );

        }

        // scrive un carrello arrivato al checkout, pagato o no, e il token che il gateway gli ha dato all'avvio
        protected function carrello( FrontendTester $I, $pagato ) {

            $campi = array(
                'intestazione_nome' => $I->grabTestName( 'monetaweb' ),
                'timestamp_checkout' => time() - 60,
                'timestamp_inserimento' => time() - 60
            );

            if( $pagato ) {
                $campi['timestamp_pagamento'] = time() - 30;
                $campi['codice_pagamento'] = 'TEST-AUTH';
                $campi['ordine_pagamento'] = 'TEST-PAYMENT';
                $campi['status_pagamento'] = 'APPROVED';
            }

            $id = $I->haveInDatabase( 'carrelli', $campi );

            @mkdir( DIR_VAR_SPOOL_PAYMENT . 'monetaweb/', 0775, true );
            file_put_contents( DIR_VAR_SPOOL_PAYMENT . 'monetaweb/' . sprintf( '%08d', $id ) . '.token', 'TEST-E2E-TOKEN-' . $id . PHP_EOL );

            return $id;

        }

        // toglie token e ricevuta del carrello
        protected function pulisci( $id ) {

            @unlink( DIR_VAR_SPOOL_PAYMENT . 'monetaweb/' . sprintf( '%08d', $id ) . '.token' );
            @unlink( DIR_VAR_SPOOL_PAYMENT . 'monetaweb/' . sprintf( '%08d', $id ) . '.log' );

        }

        // manda una notifica negativa al listener e restituisce lo status HTTP
        protected function notificaNegativa( $id ) {

            global $cf;

            $ch = curl_init( rtrim( $cf['site']['url'], '/' ) . '/_mod/_4170.ecommerce/_src/_api/_monetaweb.listener.php' );
            curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
            curl_setopt( $ch, CURLOPT_TIMEOUT, 30 );
            curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, false );
            curl_setopt( $ch, CURLOPT_SSL_VERIFYHOST, 0 );
            curl_setopt( $ch, CURLOPT_USERAGENT, getenv( 'GLISWEB_TEST_USER_AGENT' ) );
            curl_setopt( $ch, CURLOPT_POST, true );
            curl_setopt( $ch, CURLOPT_POSTFIELDS, http_build_query( array(
                'paymentid' => 'TEST-PAYMENT-KO',
                'result' => 'NOT APPROVED',
                'auth' => '',
                'ref' => 'TEST-E2E-TOKEN-' . $id,
                'tranid' => 'TEST-TRANID',
                'trackid' => $id,
                'responsecode' => '116'
            ) ) );
            curl_exec( $ch );
            $status = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
            curl_close( $ch );

            return $status;

        }

        // su un carrello non pagato l'esito negativo si registra
        public function negativoSuNonPagato( FrontendTester $I ) {

            $id = $this->carrello( $I, false );
            $status = $this->notificaNegativa( $id );
            $this->pulisci( $id );

            $I->assertEquals( 200, $status );
            $I->seeInDatabase( 'carrelli', array( 'id' => $id, 'status_pagamento' => 'NOT APPROVED', 'ordine_pagamento' => 'TEST-PAYMENT-KO' ) );

        }

        // su un carrello già pagato l'esito negativo arrivato dopo non tocca niente
        public function negativoSuPagato( FrontendTester $I ) {

            $id = $this->carrello( $I, true );
            $status = $this->notificaNegativa( $id );
            $this->pulisci( $id );

            $I->assertEquals( 200, $status );
            $I->seeInDatabase( 'carrelli', array( 'id' => $id, 'status_pagamento' => 'APPROVED', 'codice_pagamento' => 'TEST-AUTH', 'ordine_pagamento' => 'TEST-PAYMENT' ) );

        }

    }
