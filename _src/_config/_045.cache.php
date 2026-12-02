<?php

    /**
     * applicazione della configurazione delle cache
     *
     * In questo file il framework si collega ai server di cache del profilo corrente; la struttura della chiave memcache
     * è descritta nei commenti a _src/_config/_040.cache.php.
     *
     *
     *
     * TODO confrontare la struttura di questo file con _125.mysql.php
     * TODO perché Redis non ha la costante per il default TTL?
     * TODO aggiungere la verifica della connessione a memcache
     * TODO documentare
     *
     *
     *
     */

    /**
     * sezione memcache
     * ================
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['memcache'] ) ) {
        $cf['memcache'] = array_replace_recursive( $cf['memcache'], $cx['memcache'] );
    }

    // collegamento all'array $ct
    $ct['memcache'] = &$cf['memcache'];

    // link alla connessione corrente
    $cf['memcache']['connection'] = NULL;

    // link al profilo corrente
    $cf['memcache']['profile'] = &$cf['memcache']['profiles'][ SITE_STATUS ];

    // ciclo sui server disponibili
    if( class_exists( 'Memcached' ) ) {

        // ...
        if( isset( $cf['memcache']['profile']['servers'] ) && is_array( $cf['memcache']['profile']['servers'] ) ) {

            // ciclo sui server del profilo corrente
            foreach( $cf['memcache']['profile']['servers'] as $server ) {

                // inizializzazione
                $cn = new Memcached();

                // connessione
                $cn->addServer(
                    $cf['memcache']['servers'][ $server ]['address'],
                    $cf['memcache']['servers'][ $server ]['port']
                );

                // registro la connessione
                if( ! empty( $cn ) ) {

                    $stats = $cn->getStats();

                    if( is_array( $stats ) ) {

                        $cf['memcache']['stats'][ $server ] = array_shift( $stats );
                        $cf['memcache']['connections'][ $server ] = $cn;

                        logger( 'connessione effettuata al server ' . $server, 'memcache' );

                    } else {

                        logger( 'impossibile leggere le statistiche per il server ' . $server, 'memcache', LOG_ERR );

                    }

                } else {

                    logger( 'impossibile (' . $cn->getResultCode() . ') connettersi a ' . $server, 'memcache', LOG_ERR );

                }

            }

            // connessione di default
            if( count( $cf['memcache']['connections'] ) ) {
                $keys = array_keys( $cf['memcache']['connections'] );
                $key = array_shift( $keys );
                $cf['memcache']['connection'] = &$cf['memcache']['connections'][ $key ];
                $cf['memcache']['server'] = &$cf['memcache']['servers'][ $key ];
                $cf['memcache']['stat'] = &$cf['memcache']['stats'][ $key ];
                if( ! empty( $cf['memcache']['stat'] ) ) {
                    $cf['memcache']['stat']['usage'] = writeByte( $cf['memcache']['stat']['bytes'] ) . ' su ' . writeByte( $cf['memcache']['stat']['limit_maxbytes'] );
                    $cf['memcache']['stat']['percent'] = sprintf( '%01.2f', $cf['memcache']['stat']['bytes'] * 100 / $cf['memcache']['stat']['limit_maxbytes'] ) . '%';
                    $cf['memcache']['stat']['hits'] = 'trovati ' . $cf['memcache']['stat']['get_hits'] . ' oggetti contro ' . $cf['memcache']['stat']['get_misses'] . ' non trovati';
                    if( isset( $cf['memcache']['stat']['get_hits'] ) && ! empty( $cf['memcache']['stat']['get_hits'] ) && isset( $cf['memcache']['stat']['get_misses'] ) ) {
                        $cf['memcache']['stat']['hitrate'] = sprintf( '%01.2f', $cf['memcache']['stat']['get_hits'] * 100 / ( $cf['memcache']['stat']['get_hits'] + $cf['memcache']['stat']['get_misses'] ) ) . '%';
                    }
                }
            }

        } else {

            // log
            logger( 'nessun profilo memcache impostato per il livello di funzionamento corrente', 'memcache' );

        }

        // costante per il default TTL
        define( 'MEMCACHE_DEFAULT_TTL', ( ( isset( $cf['memcache']['server']['ttl'] ) ) ? $cf['memcache']['server']['ttl'] : 0 ) );

        // lettura indici della cache
        // NOTA l'indice delle query per tabella sta in CACHE_QUERY_INDEX e non in CACHE_INDEX, che dal 2026-03-26 è l'indice
        // piatto di memcacheWrite(); per i dettagli si vedano i commenti a _src/_lib/_memcache.utils.php ( 2026-09-24 )
        $cf['memcache']['index'] = memcacheRead( $cf['memcache']['connection'], 'CACHE_QUERY_INDEX' );

        // inizializzazione indice della cache
        if( empty( $cf['memcache']['index'] ) ){
            $cf['memcache']['index'] = array();
        }

    } else {

        // log
        logger( 'classe Memcached non trovata', 'memcache' );

    }

    /*
        // inizializzazione regustro della cache
        // TODO se questa cosa serviva (come credo) va reimplementata
        if( empty( $cf['memcache']['registry'] ) ){
            $cf['memcache']['registry'] = array();
        }
    */

    /**
     * sezione Redis
     * =============
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['redis'] ) ) {
        $cf['redis'] = array_replace_recursive( $cf['redis'], $cx['redis'] );
    }

    // collegamento all'array $ct
    $ct['redis'] = &$cf['redis'];

    // link alla connessione corrente
    $cf['redis']['connection'] = NULL;

    // link al profilo corrente
    $cf['redis']['profile'] = &$cf['redis']['profiles'][ SITE_STATUS ];

    // ciclo sui server disponibili
    if( class_exists( 'Predis\Client' ) ) {

        // ciclo sui server disponibili
        if( isset( $cf['redis']['profile']['servers'] ) && is_array( $cf['redis']['profile']['servers'] ) ) {

            // ciclo sui server del profilo corrente
            foreach( $cf['redis']['profile']['servers'] as $server ) {

                try {

                    // connessione
                    $cn = new Predis\Client([
                        'scheme' => 'tcp',
                        'host'   => $cf['redis']['servers'][ $server ]['address'],
                        'port'   => $cf['redis']['servers'][ $server ]['port'],
                        // database opzionale, come mysql.servers.<n>.db: senza, si resta sul db0
                        'database' => ( ( isset( $cf['redis']['servers'][ $server ]['db'] ) ) ? (int) $cf['redis']['servers'][ $server ]['db'] : 0 )
                    ]);

                    $cn->connect();

                    $cf['redis']['connections'][ $server ] = $cn;

                    logger( 'connessione effettuata al server ' . $server, 'redis' );

                } catch(Predis\Connection\ConnectionException $e) {

                    logger( 'impossibile connettersi al server ' . $server . ' errore: ' . $e->getMessage(), 'redis', LOG_ERR );

                }

            }

            // connessione di default
            if( count( $cf['redis']['connections'] ) ) {
                $keys = array_keys( $cf['redis']['connections'] );
                $key = array_shift( $keys );
                $cf['redis']['connection'] = &$cf['redis']['connections'][ $key ];
                $cf['redis']['server'] = &$cf['redis']['servers'][ $key ];
            }

        } else {

            // log
            logger( 'nessun profilo redis impostato per il livello di funzionamento corrente', 'redis' );

        }

        // costante per il default TTL
        define( 'REDIS_DEFAULT_TTL', ( ( isset( $cf['redis']['server']['ttl'] ) ) ? $cf['redis']['server']['ttl'] : 3600 ) );

    } else {

        // log
        logger( 'classe Predis\Client non trovata', 'redis' );

    }

    /**
     * sezione APCU
     * ============
     * 
     * 
     */

    // costante per il default TTL
    define( 'APCU_DEFAULT_TTL'        , ( ( isset( $cf['apcu']['ttl'] ) ) ? $cf['apcu']['ttl'] : 0 ) );

    // costante per il default TTL della cache chiave-valore su disco ( _disk.tools.php )
    define( 'DISK_DEFAULT_TTL'        , ( ( isset( $cf['disk']['ttl'] ) ) ? $cf['disk']['ttl'] : 0 ) );

    /**
     * sezione cache su disco
     * ======================
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['cache'] ) ) {
        $cf['cache'] = array_replace_recursive( $cf['cache'], $cx['cache'] );
    }

    // collegamento all'array $ct
    $ct['cache'] = &$cf['cache'];

    // link al profilo corrente
    $cf['cache']['profile'] = &$cf['cache']['profiles'][ SITE_STATUS ];

    /**
     * debug del runlevel
     * ==================
     * 
     * 
     */

    // debug
    // print_r( $cf['memcache']['profile'] );
    // print_r( $cf['memcache']['profiles'] );
    // echo SITE_STATUS . PHP_EOL;
    // var_dump( $cf['memcache'] );
