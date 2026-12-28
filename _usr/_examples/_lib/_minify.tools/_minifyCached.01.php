<?php

    /**
     * file di esempio per la funzione minifyCached()
     *
     * percorre i casi della funzione su un foglio di stile scritto per l'occasione in var/tmp/: copia mancante,
     * copia fresca, copia più vecchia dell'originale, query in coda, file già minificato, file che non è CSS o JS
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // cartella di prova, usata come base
    $b = DIR_BASE . 'var/tmp/test.minify/';
    @mkdir( $b . 'css', 0775, true );
    file_put_contents( $b . 'css/cache.css', "body {\n    color : blue ;\n}\n" );
    file_put_contents( $b . 'css/gia.min.css', "body{color:blue}" );
    @unlink( $b . 'cache/css/cache.css' );

    // copia mancante: si genera
    echo 'MANCANTE ' . minifyCached( $b, 'css/cache.css', 'cache/' ) . ' ' . file_get_contents( $b . 'cache/css/cache.css' ) . PHP_EOL;

    // copia fresca: si serve senza riscriverla ( il contenuto marcato resta )
    file_put_contents( $b . 'cache/css/cache.css', 'FRESCA' );
    touch( $b . 'css/cache.css', time() - 100 );
    touch( $b . 'cache/css/cache.css', time() );
    clearstatcache();
    echo 'FRESCA ' . minifyCached( $b, 'css/cache.css', 'cache/' ) . ' ' . file_get_contents( $b . 'cache/css/cache.css' ) . PHP_EOL;

    // copia più vecchia dell'originale: si rigenera
    touch( $b . 'cache/css/cache.css', time() - 200 );
    clearstatcache();
    echo 'VECCHIA ' . minifyCached( $b, 'css/cache.css', 'cache/' ) . ' ' . file_get_contents( $b . 'cache/css/cache.css' ) . PHP_EOL;

    // la query resta in coda
    echo 'QUERY ' . minifyCached( $b, 'css/cache.css?v=123', 'cache/' ) . PHP_EOL;

    // file già minificato e file che non è CSS o JS: invariati
    echo 'GIAMIN ' . minifyCached( $b, 'css/gia.min.css', 'cache/' ) . PHP_EOL;
    echo 'ALTRO ' . minifyCached( $b, 'img/logo.png', 'cache/' ) . PHP_EOL;
    echo 'MANCA ' . minifyCached( $b, 'css/manca.css', 'cache/' ) . PHP_EOL;
