<?php

    /**
     * test del widget informativo del template athena ( _src/_tpl/_athena/inc/widget.info.twig )
     *
     * scritto il 09/12/2026, quando il link per la segnalazione dei difetti ( common.bugs.report, in
     * _src/_config/_030.common.php ) e' stato ripuntato da istricesrl/glisdev al repository pubblico del framework,
     * istricesrl/glisweb, lo stesso che il widget chiama pagina del progetto
     *
     */

    class widgetInfoCest {

        // le segnalazioni dei difetti vanno sul repository pubblico del framework
        public function segnalazioneDifetti( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $I->amOnPageId( 'dashboard' );

            $I->seeElementInDOM( 'a[href="https://github.com/istricesrl/glisweb/issues"]' );
            $I->dontSeeElementInDOM( 'a[href="https://github.com/istricesrl/glisdev/issues"]' );

        }

    }
