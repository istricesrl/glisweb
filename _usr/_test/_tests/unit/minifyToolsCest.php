<?php

    /**
     * test della minificazione di CSS e JavaScript
     *
     * controlla le funzioni di _src/_lib/_minify.tools.php attraverso gli esempi di _usr/_examples/_lib/_minify.tools/:
     * che un foglio di stile e uno script si minifichino, che la copia fresca si serva senza riscriverla, che quella
     * più vecchia dell'originale o mancante si rigeneri, che i file già minificati e quelli che non sono CSS o JS
     * restino come sono; controlla infine i default dei profili ( spenta in sviluppo, accesa in test e produzione );
     * se matthiasmullie/minify non è installata i test della libreria si saltano
     *
     */

    class minifyToolsCest {

        // la libreria Composer deve essere installata
        protected function libreria( UnitTester $I ) {

            if( ! is_dir( DIR_BASE . '_src/_lib/_ext/matthiasmullie/minify' ) ) {
                $I->markTestSkipped( 'matthiasmullie/minify non è installata ( composer update )' );
            }

        }

        // minifyFile() -> minifica CSS e JS, rifiuta le altre estensioni e le origini mancanti, non lascia temporanei
        public function minifyFile( UnitTester $I ) {

            $this->libreria( $I );

            $I->amOnPage( '/_usr/_examples/_lib/_minify.tools/_minifyFile.01.php' );
            $I->see( '[body{color:red}]' );
            $I->see( 'function prova(a){return a+1}' );
            $I->dontSee( 'commento' );
            $I->see( 'VUOTO bool(true)' );
            $I->see( 'VUOTO []' );
            $I->see( 'TXT bool(false)' );
            $I->see( 'MANCA bool(false)' );
            $I->see( 'TMP 0' );

        }

        // minifyCached() -> genera la copia mancante, serve quella fresca, rigenera quella vecchia, lascia stare il resto
        public function minifyCached( UnitTester $I ) {

            $this->libreria( $I );

            $I->amOnPage( '/_usr/_examples/_lib/_minify.tools/_minifyCached.01.php' );
            $I->see( 'MANCANTE cache/css/cache.css body{color:blue}' );
            $I->see( 'FRESCA cache/css/cache.css FRESCA' );
            $I->see( 'VECCHIA cache/css/cache.css body{color:blue}' );
            $I->see( 'QUERY cache/css/cache.css?v=123' );
            $I->see( 'GIAMIN css/gia.min.css' );
            $I->see( 'ALTRO img/logo.png' );
            $I->see( 'MANCA css/manca.css' );

        }

        // profili -> spenta in sviluppo, accesa in test e in produzione
        public function profili( UnitTester $I ) {

            $I->amOnPage( '/_usr/_examples/_lib/_minify.tools/_minifyProfili.01.php' );
            $I->see( 'DEV bool(false)' );
            $I->see( 'TEST bool(true)' );
            $I->see( 'PROD bool(true)' );

        }

    }
