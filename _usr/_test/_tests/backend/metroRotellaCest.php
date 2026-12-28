<?php

    /**
     * test della rotella dei tasti metro dei tools
     *
     * Il tasto metro di un task ( _src/_tpl/_athena/inc/metro.twig ) chiama $.fn.metroWs() di _src/_js/_lib/_rest.js, che
     * durante la chiamata mette al posto dell'icona una rotella che gira e alla fine la spunta. La pagina strumenti si disegna
     * ancora col template legacy, con Font Awesome 4, mentre _src/_tpl/_athena carica Font Awesome 6: la rotella porta le
     * classi di tutte e due ( fa-circle-o-notch e fa-circle-notch ). Fino al 23/12/2026 aveva solo quella di Font Awesome 6, e
     * con Font Awesome 4 restava un'icona vuota fino alla spunta.
     *
     * Il test non guarda le classi ma quello che si vede: il glifo dello pseudoelemento ::before, che è "none" quando la
     * versione di Font Awesome caricata non conosce nessuna delle classi.
     *
     * Il tasto è il primo metroWs senza conferma, non uno scelto per nome: la pagina strumenti mostra un task solo se c'è
     * qualcosa da pulire, quindi il tasto cliccato da un giro può mancare al giro dopo.
     *
     */
    class metroRotellaCest {

        // durante la chiamata al task il tasto mostra una rotella con un glifo, alla fine la spunta
        public function rotellaPoiSpunta( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $I->amOnPageId( 'strumenti' );

            // il click e la lettura stanno nello stesso script: la chiamata al task è asincrona, quindi quando lo script
            // legge l'icona la risposta non può essere ancora arrivata
            $glifo = $I->executeJS( '
                var a = $( \'a[onclick^="$(this).metroWs("]\' ).first();
                if( ! a.length ) { return "NESSUN TASTO"; }
                a.attr( "id", "metro-sotto-test" );
                a.trigger( "click" );
                var i = a.find( ".media-left i.fa-spin" ).get( 0 );
                return i ? window.getComputedStyle( i, "::before" ).content : "NESSUNA ROTELLA";
            ' );

            $I->assertNotEquals( 'NESSUN TASTO', $glifo, 'nella pagina strumenti non c\'e\' nessun tasto metroWs senza conferma' );
            $I->assertNotEquals( 'NESSUNA ROTELLA', $glifo, 'il tasto non mostra la rotella durante la chiamata' );
            $I->assertNotEquals( 'none', $glifo, 'la rotella non ha un glifo nella versione di Font Awesome della pagina' );
            $I->assertNotEquals( '', $glifo, 'la rotella non ha un glifo nella versione di Font Awesome della pagina' );

            // alla fine del task la spunta
            $I->waitForJS( "return $( '#metro-sotto-test .media-left i.fa-check' ).length > 0;", 60 );

        }

    }
