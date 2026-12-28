<?php

    /**
     * cache delle notizie
     *
     *
     *
     *
     *
     *
     * 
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
     * verifica della cache dei contenuti
     * ==================================
     * 
     * 
     */

    // tento di leggere i valori dalla cache, col motore della richiesta ( memcache, APCU o disco, vedi _src/_lib/_cache.utils.php )
    // TODO documentare tutte queste chiavi spiegando bene cosa fanno, cosa contengono e a cosa servono
    $cf['notizie']['cached']                = cacheRead( NOTIZIE_PAGES_CACHED );
    $cf['notizie']['updated']               = cacheRead( NOTIZIE_PAGES_UPDATED );
    $cf['notizie']['index']                 = cacheRead( NOTIZIE_INDEX_KEY );

    // timer
    timerCheck( $cf['speed'], '-> fine lettura cache notizie' );

    // elegibilità della cache
    if( defined( 'MEMCACHE_REFRESH' ) ) {

        // la costante MEMCACHE_REFRESH è definita, forzo il refresh
        $cf['notizie']['cached'] = false;

        // log
        logger( 'la costante MEMCACHE_REFRESH è definita, forzo il refresh della cache delle notizie', 'speed', LOG_INFO );

    } elseif( $cf['notizie']['updated']    === false
        || $cf['notizie']['index']         === false
        || $cf['notizie']['cached']        <= $cf['notizie']['updated']
    ) {

        // l'indice delle notizie si costruisce insieme all'albero delle pagine ( _310.pages.php ), quindi se manca va
        // ricostruito l'albero; se l'albero è in cache la ricostruzione la forzo io, ma col lock di _src/_config/_300.pages.php,
        // così le richieste che arrivano insieme non ricostruiscono tutte; se il lock è di un altro, la ricostruzione è già in
        // corso e quando finisce scrive anche le chiavi delle notizie ( fino al 23/12/2026 qui si scriveva
        // $cf['contenuti']['cached'] invece di $cf['contents']['cached'], e l'indice mancante non si ricostruiva mai )
        if( $cf['contents']['cached'] !== false ) {
            $cf['contents']['lock'] = cacheAdd( CONTENTS_PAGES_LOCK, cacheLockValue(), CONTENTS_PAGES_LOCK_TTL );
            if( $cf['contents']['lock'] ) {
                $cf['contents']['cached'] = false;
            }
        }

        // log
        logger( 'cache delle notizie non trovata', 'speed', LOG_INFO );

    } else {

        // log
        logger( 'cache delle notizie trovata', 'speed' );

    }

    /**
     * debug del runlevel
     * ==================
     * 
     * 
     */

    // debug
    // var_dump( $cf['notizie']['cached'] );
    // var_dump( $cf['notizie']['updated'] );
    // print_r( $cx['notizie'] );
    // die( 'fine ' . __FILE__ );
