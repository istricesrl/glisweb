<?php

    /**
     * file di esempio per la funzione memcacheWriteIndex()
     *
     * conta le scritture dell'indice CACHE_INDEX: cento memcacheWrite() non lo scrivono mai, memcacheWriteIndex() lo scrive
     * una volta sola con tutte e cento le voci; fino al 2026-12-21 lo si riscriveva a ogni chiave, e su utensilerialughese
     * ( 5.173 voci ) costava 42 dei 46 secondi della ricostruzione dell'albero delle pagine
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // memcache c'e'?
    if( empty( $cf['memcache']['connection'] ) ) {
        die( 'memcache non disponibile' );
    }

    // connessione che conta le scritture dell'indice
    class MemcachedConta extends Memcached {
        public $indice = 0;
        public function set( $key, $value, $expiration = NULL ) {
            if( substr( $key, -11 ) == 'CACHE_INDEX' ) {
                $this->indice++;
            }
            return parent::set( $key, $value, $expiration );
        }
    }

    // stessi server della connessione del framework
    $conn = new MemcachedConta();
    $conn->addServers( $cf['memcache']['connection']->getServerList() );

    // cento scritture: l'indice non si scrive
    for( $i = 0; $i < 100; $i++ ) {
        memcacheWrite( $conn, 'TEST-E2E-INDICE-' . $i, 'prova', 60 );
    }
    var_dump( $conn->indice );

    // scrivo le voci in attesa: una scrittura sola
    memcacheWriteIndex( $conn );
    var_dump( $conn->indice );

    // e l'indice le ha tutte
    $indice = memcacheRead( $conn, 'CACHE_INDEX' );
    $trovate = 0;
    for( $i = 0; $i < 100; $i++ ) {
        $completa = 'TEST-E2E-INDICE-' . $i;
        memcacheUniqueKey( $completa );
        $trovate += isset( $indice[ $completa ] ) ? 1 : 0;
    }
    var_dump( $trovate );

    // pulizia
    for( $i = 0; $i < 100; $i++ ) {
        memcacheDelete( $conn, 'TEST-E2E-INDICE-' . $i );
    }
