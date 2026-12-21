<?php

    /**
     * file di esempio per la funzione cacheWrite()
     *
     * con il motore memcache un dato che memcache rifiuta ( più grande dell'opzione -I di memcached, 1 MB di default ) va su
     * disco, cacheRead() lo ritrova lì e la scrittura dopo, che memcache accetta, toglie la copia su disco
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // il motore memcache c'e'?
    $cf['cache']['engine'] = 'memcache';
    if( cacheEngine() !== 'memcache' ) {
        die( 'memcache non disponibile' );
    }

    // cerco la dimensione che memcache rifiuta
    $dato = false;
    foreach( array( 1, 2, 4, 8, 16 ) as $mb ) {
        $prova = random_bytes( $mb * 1048576 );
        if( ! memcacheWrite( $cf['memcache']['connection'], 'TEST_CACHE_GRANDE', $prova ) ) {
            $dato = $prova;
            break;
        }
    }
    if( $dato === false ) {
        cacheDelete( 'TEST_CACHE_GRANDE' );
        die( 'memcache accetta anche 16 MB' );
    }

    // il dato troppo grande va su disco e si rilegge
    var_dump( cacheWrite( 'TEST_CACHE_GRANDE', $dato ) );
    var_dump( cacheRead( 'TEST_CACHE_GRANDE' ) === $dato );
    var_dump( diskRead( 'TEST_CACHE_GRANDE' ) === $dato );

    // un dato piccolo va in memcache e toglie la copia su disco
    var_dump( cacheWrite( 'TEST_CACHE_GRANDE', 'PICCOLO' ) );
    var_dump( diskRead( 'TEST_CACHE_GRANDE' ) );

    // pulizia
    cacheDelete( 'TEST_CACHE_GRANDE' );
