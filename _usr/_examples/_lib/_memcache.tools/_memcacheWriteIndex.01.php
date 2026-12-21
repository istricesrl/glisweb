<?php

    /**
     * file di esempio per la funzione memcacheWriteIndex()
     *
     * memcacheWrite() non riscrive più l'indice CACHE_INDEX a ogni chiave: la voce si accumula e si scrive una volta sola, a
     * fine richiesta o quando si chiama memcacheWriteIndex() senza chiave ( come fa memcacheFlush() )
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // memcache c'e'?
    if( empty( $cf['memcache']['connection'] ) ) {
        die( 'memcache non disponibile' );
    }

    // chiave di prova
    $chiave = 'TEST-E2E-INDICE';
    $completa = $chiave;
    memcacheUniqueKey( $completa );

    // scrivo il dato: la voce non è ancora nell'indice
    memcacheWrite( $cf['memcache']['connection'], $chiave, 'prova', 60 );
    $indice = memcacheRead( $cf['memcache']['connection'], 'CACHE_INDEX' );
    var_dump( is_array( $indice ) && isset( $indice[ $completa ] ) );

    // scrivo le voci in attesa: adesso c'è
    var_dump( memcacheWriteIndex( $cf['memcache']['connection'] ) );
    $indice = memcacheRead( $cf['memcache']['connection'], 'CACHE_INDEX' );
    var_dump( is_array( $indice ) && isset( $indice[ $completa ] ) );

    // pulizia
    memcacheDelete( $cf['memcache']['connection'], $chiave );
