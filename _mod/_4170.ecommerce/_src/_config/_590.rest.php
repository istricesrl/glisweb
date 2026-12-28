<?php

    /**
     * chiamate REST in uscita del modulo e-commerce
     *
     * introduzione
     * ============
     * Il listener di PayPal ( _src/_api/_paypal.listener.php ) chiede a PayPal di confermare ogni notifica IPN; durante i
     * test automatici quella chiamata va al finto REST ( vedi _src/_config/_590.rest.php del framework ), che risponde
     * VERIFIED o INVALID come gli dice il test.
     *
     */

    /**
     * finto REST per i test
     * =====================
     *
     *
     */

    // host della verifica delle notifiche IPN
    $cf['rest']['mock']['hosts']                = array_merge( $cf['rest']['mock']['hosts'], array( 'ipnpb.paypal.com', 'ipnpb.sandbox.paypal.com' ) );
