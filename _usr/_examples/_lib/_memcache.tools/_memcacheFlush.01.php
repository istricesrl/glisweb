<?php

    /**
     * file di esempio per la funzione memcacheFlush()
     *
     * svuota le chiavi del sito corrente tranne quelle da tenere, come fa /task/cache.rebuild con l'albero delle pagine
     * appena riscritto ( vedi $cf['cache']['rebuild']['keys'] in _src/_config/_040.cache.php )
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // memcache c'e'?
    if( empty( $cf['memcache']['connection'] ) ) {
        die( 'memcache non disponibile' );
    }

    // una chiave da togliere e una da tenere
    var_dump( memcacheWrite( $cf['memcache']['connection'], 'TEST-E2E-FLUSH', 'TEST CONTENT', 60 ) );
    var_dump( memcacheWrite( $cf['memcache']['connection'], 'TEST-E2E-FLUSH-TIENI', 'TEST CONTENT', 60 ) );

    // svuoto la cache del sito corrente tenendo la seconda
    var_dump( memcacheFlush( $cf['memcache']['connection'], false, array( 'TEST-E2E-FLUSH-TIENI' ) ) );

    // la prima non c'e' piu', la seconda si', e resta nell'indice
    var_dump( memcacheRead( $cf['memcache']['connection'], 'TEST-E2E-FLUSH' ) );
    var_dump( memcacheRead( $cf['memcache']['connection'], 'TEST-E2E-FLUSH-TIENI' ) );
    $completa = 'TEST-E2E-FLUSH-TIENI';
    memcacheUniqueKey( $completa );
    $indice = memcacheRead( $cf['memcache']['connection'], 'CACHE_INDEX' );
    var_dump( is_array( $indice ) && isset( $indice[ $completa ] ) );

    // pulizia
    memcacheDelete( $cf['memcache']['connection'], 'TEST-E2E-FLUSH-TIENI' );
