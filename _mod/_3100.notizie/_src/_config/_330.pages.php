<?php

    /**
     * salvataggio in cache dei dati delle notizie
     *
     *
     *
     *
     *
     * TODO documentare
     *
     *
     */

    /**
     * salvataggio della cache dei contenuti
     * =====================================
     * 
     * 
     */

    // debug
    // print_r( $cf['contents']['pages'] );

    // cache delle notizie, col motore della richiesta ( memcache, APCU o disco, vedi _src/_lib/_cache.utils.php ); con la
    // ricostruzione forzata di /task/cache.rebuild le chiavi si scrivono sopra le vecchie, e lo svuotamento che segue le tiene
    // ( vedi _040.cache.php )
    if( $cf['contents']['cached'] === false ) {

        // scrittura della cache
        cacheWrite( NOTIZIE_PAGES_UPDATED, $cf['notizie']['updated'] );
        cacheWrite( NOTIZIE_INDEX_KEY, $cf['notizie']['index'] );
        cacheWrite( NOTIZIE_PAGES_CACHED, time() );

        // timer
        timerCheck( $cf['speed'], '-> fine scrittura cache notizie' );

        // log
        logger( 'indice delle notizie scritto in cache', 'speed', LOG_INFO );

    } else {

        // log
        logger( 'notizie già presenti in cache, nessuna scrittura richiesta', 'speed' );

    }

    /**
     * debug del runlevel
     * ==================
     * 
     * 
     */

    // debug
    // memcacheDelete( $cf['memcache']['connection'], CONTENTS_TREE_KEY );
    // memcacheDelete( $cf['memcache']['connection'], CONTENTS_INDEX_KEY );
    // memcacheDelete( $cf['memcache']['connection'], CONTENTS_PAGES_KEY );
    // print_r( memcacheRead( $cf['memcache']['connection'], CONTENTS_PAGES_KEY ) );
    // print_r( $cf['localization']['language'] );
    // print_r( $cf['contents']['index'] );
    // print_r( $cf['contents']['pages']['licenza']['content'] );
    // echo $cf['contents']['updated'];
