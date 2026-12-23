<?php

    /**
     * file di configurazione delle cache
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
     *
     */

    /**
     * dichiarazione delle costanti
     * ============================
     * 
     * 
     */

    // costanti per i blocchi di dati da salvare in cache
    define( 'NOTIZIE_PAGES_UPDATED'            , 'NOTIZIE_PAGES_UPDATED' );
    define( 'NOTIZIE_PAGES_CACHED'             , 'NOTIZIE_PAGES_CACHED' );
    define( 'NOTIZIE_INDEX_KEY'                , 'NOTIZIE_INDEX_KEY' );

    // le chiavi delle notizie si tengono quando /task/cache.rebuild svuota la cache ( vedi _src/_config/_040.cache.php ): le
    // ha appena riscritte _330.pages.php, e senza di loro le notizie danno "pagina non trovata" fino alla ricostruzione dopo
    $cf['cache']['rebuild']['keys'] = array_merge( $cf['cache']['rebuild']['keys'], array(
        NOTIZIE_PAGES_UPDATED,
        NOTIZIE_PAGES_CACHED,
        NOTIZIE_INDEX_KEY
    ) );

