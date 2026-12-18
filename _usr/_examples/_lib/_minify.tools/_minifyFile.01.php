<?php

    /**
     * file di esempio per la funzione minifyFile()
     *
     * minifica un foglio di stile e uno script scritti per l'occasione in var/tmp/ e stampa le copie, poi prova
     * un'estensione che non si minifica e un'origine che non c'è
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // cartella di prova
    $d = DIR_BASE . 'var/tmp/test.minify/';
    @mkdir( $d . 'css', 0775, true );
    @mkdir( $d . 'js', 0775, true );

    // origini
    file_put_contents( $d . 'css/prova.css', "/* commento */\nbody {\n    color : red ;\n}\n" );
    file_put_contents( $d . 'js/prova.js', "// commento\nfunction prova( a ) {\n    return a + 1;\n}\n" );
    file_put_contents( $d . 'prova.txt', "testo\n" );

    // minificazione
    var_dump( minifyFile( $d . 'css/prova.css', $d . 'min/css/prova.css' ) );
    echo '[' . file_get_contents( $d . 'min/css/prova.css' ) . ']' . PHP_EOL;
    var_dump( minifyFile( $d . 'js/prova.js', $d . 'min/js/prova.js' ) );
    echo '[' . file_get_contents( $d . 'min/js/prova.js' ) . ']' . PHP_EOL;

    // un file di soli commenti si minifica nel niente, e la copia vuota è una copia valida
    file_put_contents( $d . 'js/vuoto.js', "// solo un commento\n\n" );
    echo 'VUOTO ';
    var_dump( minifyFile( $d . 'js/vuoto.js', $d . 'min/js/vuoto.js' ) );
    echo 'VUOTO [' . file_get_contents( $d . 'min/js/vuoto.js' ) . ']' . PHP_EOL;

    // casi che non si minificano
    echo 'TXT ';
    var_dump( minifyFile( $d . 'prova.txt', $d . 'min/prova.txt' ) );
    echo 'MANCA ';
    var_dump( minifyFile( $d . 'manca.css', $d . 'min/manca.css' ) );

    // nessun temporaneo rimasto
    echo 'TMP ' . count( glob( $d . 'min/*/*.tmp' ) ) . PHP_EOL;
