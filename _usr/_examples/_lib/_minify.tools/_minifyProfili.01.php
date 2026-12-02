<?php

    /**
     * file di esempio per i profili della minificazione ( runlevel 390 e 395 )
     *
     * stampa i default dei tre profili: spenta in sviluppo, accesa in test e in produzione
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // default dei profili
    echo 'DEV ';
    var_dump( $cf['minify']['profiles'][ DEVELOPEMENT ]['attiva'] );
    echo 'TEST ';
    var_dump( $cf['minify']['profiles'][ TESTING ]['attiva'] );
    echo 'PROD ';
    var_dump( $cf['minify']['profiles'][ PRODUCTION ]['attiva'] );
