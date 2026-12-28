<?php

    /**
     * salvataggio in cache dei dati delle pagine
     *
     *
     *
     *
     *
     * TODO documentare
     * TODO salvare in cache il rewriteIndex e il tree
     * TODO la funzione rewritePath() viene chiamata per pagine che hanno già un path!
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

    // la cache si scrive con il motore della richiesta ( memcache, apcu o disco, vedi _src/_lib/_cache.utils.php ): fino
    // al 2026-11-05 si scriveva solo in memcache
    // una connessione caduta durante la ricostruzione fa fallire tutte le query successive, anche quelle che i moduli non
    // controllano ( contenuti, immagini, metadati ): se alla fine non risponde, la ricostruzione non vale
    if( $cf['contents']['cached'] === false && ! empty( $cf['mysql']['connection'] ) && ! mysqlPing( $cf['mysql']['connection'] ) ) {
        $cf['contents']['errors'][] = 'connessione MySQL caduta durante la ricostruzione';
    }

    // ricostruzione fallita: non si scrive niente e si riprova alla richiesta dopo ( fino al 2026-12-21 la cache si scriveva
    // lo stesso, con le sole pagine del framework, e il sito restava in 404 finché qualcuno non la svuotava )
    if( $cf['contents']['cached'] === false && ! empty( $cf['contents']['errors'] ) ) {

        // log
        logger( 'ricostruzione dei contenuti fallita, cache NON scritta: ' . implode( ', ', $cf['contents']['errors'] ), 'speed', LOG_ERR );

        // le pagine scritte una per una dai _310.pages.php in questa richiesta possono essere incomplete: le tolgo, se no la
        // ricostruzione dopo le riuserebbe
        if( ! empty( $cf['memcache']['connection'] ) && is_array( $cf['contents']['pages'] ) ) {
            foreach( array_keys( $cf['contents']['pages'] ) as $pid ) {
                memcacheDelete( $cf['memcache']['connection'], 'PAGE_' . $pid );
            }
        }

        // tolgo il lock della ricostruzione, se è mio ( vedi _300.pages.php ), così la richiesta dopo può riprovare
        if( ! empty( $cf['contents']['lock'] ) ) {
            cacheDelete( CONTENTS_PAGES_LOCK );
            $cf['contents']['lock'] = false;
        }

    } else {

        // cache della timestamp di aggiornamento
        // NOTA questa scrittura deve avvenire ANCHE quando la cache è calda: il gate di _300.pages.php
        // decide se rigenerare confrontando CONTENTS_PAGES_CACHED con CONTENTS_PAGES_UPDATED leggendoli
        // entrambi dalla cache; se CONTENTS_PAGES_UPDATED viene riscritto solo a cache fredda resta
        // congelato al valore del primo build e la struttura delle pagine non si invalida mai più
        cacheWrite( CONTENTS_PAGES_UPDATED, $cf['contents']['updated'] );

        // cache delle pagine
        if( $cf['contents']['cached'] === false ) {

            // l'albero delle pagine si censura e si ordina qui, una volta sola, e non più a ogni richiesta in _pages.php ( che lo
            // stacca da $ct prima di censurarlo, vedi lì ): in cache va già come lo vedono i template
            array2censored( $cf['contents']['pages'] );
            rksort( $cf['contents']['pages'] );

            // scrittura della cache; fino al 2026-12-21 l'esito non si guardava, e su utensilerialughese CONTENTS_PAGES_KEY
            // superava il MB di memcached: la scrittura falliva, il log diceva «scritta in cache» e ogni richiesta ricostruiva
            // l'albero. Ora cacheWrite() ripiega sul disco, e se fallisce anche lì CONTENTS_PAGES_CACHED non si scrive
            $scritte = array(
                CONTENTS_PAGES_KEY      => cacheWrite( CONTENTS_PAGES_KEY, $cf['contents']['pages'] ),
                CONTENTS_TREE_KEY       => cacheWrite( CONTENTS_TREE_KEY, $cf['contents']['tree'] ),
                CONTENTS_INDEX_KEY      => cacheWrite( CONTENTS_INDEX_KEY, $cf['contents']['index'] ),
                CONTENTS_REVERSE_KEY    => cacheWrite( CONTENTS_REVERSE_KEY, $cf['contents']['reverse'] ),
                CONTENTS_SHORTCUTS_KEY  => cacheWrite( CONTENTS_SHORTCUTS_KEY, $cf['contents']['shortcuts'] )
            );
            $fallite = array_keys( $scritte, false, true );

            // timer
            timerCheck( $cf['speed'], '-> fine scrittura cache pagine' );

            if( empty( $fallite ) ) {

                // la cache è valida solo se c'è tutto
                cacheWrite( CONTENTS_PAGES_CACHED, time() );

                // log
                logger( 'struttura delle pagine scritta in cache ( ' . cacheEngine() . ' )', 'speed', LOG_INFO );

            } else {

                // log
                logger( 'scrittura della cache dei contenuti fallita ( ' . cacheEngine() . ' ) per le chiavi: ' . implode( ', ', $fallite ) . ', la richiesta dopo ricostruisce', 'speed', LOG_ERR );

            }

            // tolgo il lock della ricostruzione, se è mio ( vedi _300.pages.php )
            if( ! empty( $cf['contents']['lock'] ) ) {
                cacheDelete( CONTENTS_PAGES_LOCK );
                $cf['contents']['lock'] = false;
            }

        } else {

            // log
            logger( 'pagine già presenti in cache, nessuna scrittura richiesta', 'speed' );

        }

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
