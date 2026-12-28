<?php

    /**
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
     * TODO finire di documentare
     *
     * 
     *
     */

    // debug
    // ini_set( 'display_errors', 1 );
    // error_reporting( E_ALL );

    // controllo cache
    if( $cf['contents']['cached'] === false ) {

        // log
        if( ! empty( $cf['memcache']['connection'] ) ) {
            logWrite( 'struttura delle pagine NON presente in cache, elaborazione DAL DATABASE...', 'performances', LOG_INFO );
        }

        // recupero le pagine dal database
        $pgs = mysqlQuery(
            $cf['mysql']['connection'],
            'SELECT ( SELECT max( greatest( coalesce( pp.timestamp_aggiornamento, 0 ), if( pp.timestamp_inizio < ?, pp.timestamp_inizio, 0 ), if( pp.timestamp_fine < ?, pp.timestamp_fine, 0 ) ) ) FROM pubblicazioni AS pp WHERE pp.id_pagina = pagine.id ) AS timestamp_pubblicazione, pagine.*, pubblicazioni.ordine FROM pagine 
            INNER JOIN pubblicazioni ON pubblicazioni.id_pagina = pagine.id 
            INNER JOIN tipologie_pubblicazioni ON tipologie_pubblicazioni.id = pubblicazioni.id_tipologia 
            WHERE pagine.id_sito = ? 
            AND ( pubblicazioni.timestamp_inizio IS NULL OR pubblicazioni.timestamp_inizio < ? ) 
            AND ( pubblicazioni.timestamp_fine IS NULL OR pubblicazioni.timestamp_fine > ? ) 
            AND ( tipologie_pubblicazioni.se_pubblicato = 1 OR tipologie_pubblicazioni.se_anteprima = 1 ) 
            GROUP BY pagine.id, pubblicazioni.ordine ',
            array(
                array( 's' => time() ),
                array( 's' => time() ),
                array( 's' => SITE_CURRENT ),
                array( 's' => time() ),
                array( 's' => time() )
            )
        );

        // timer
        timerCheck( $cf['speed'], '-> fine recupero pagine dal database' );

        // se ci sono pagine trovate le inserisco nell'array principale
        // una query fallita non è un elenco vuoto: la cache non si scrive ( vedi _src/_config/_330.pages.php )
        if( $pgs === false ) {
            $cf['contents']['errors'][] = '_PA000.pagine/_310.pages.php riga ' . __LINE__;
        }

        if( is_array( $pgs ) ) {

            // ciclo principale
            foreach( $pgs as $pg ) {

                // le modifiche alle pubblicazioni e le finestre che si aprono valgono come aggiornamenti della pagina
                $pg['timestamp_aggiornamento'] = max( $pg['timestamp_aggiornamento'], $pg['timestamp_pubblicazione'] );

                // aggiornamento delle pagine
                if( $pg['timestamp_aggiornamento'] > $cf['contents']['updated'] ) {
                    $cf['contents']['updated'] = $pg['timestamp_aggiornamento'];
                }

                // prelevo i dati dalla cache
                $age = memcacheGetKeyAge( $cf['memcache']['connection'], 'PAGE_' . $pg['id'] );
                $pgc = memcacheRead( $cf['memcache']['connection'], 'PAGE_' . $pg['id'] );

                // valuto se i dati in cache sono ancora validi
                if( $pg['timestamp_aggiornamento'] > $age || empty( $pgc ) ) {

                    // blocco dati principale
                    $cf['contents']['pages'][ $pg['id'] ] = array(
                        'sitemap'        => ( ( $pg['se_sitemap'] == 1 ) ? true : false ),
                        'cacheable'        => ( ( $pg['se_cacheable'] == 1 ) ? true : false ),
                        // TODO 'robots'        => $pg['robots'],
                        'parent'        => array( 'id'        => $pg['id_genitore'] ),
                        'ordine'        => $pg['ordine'],
                        'template'        => array( 'path'    => $pg['template'], 'schema' => $pg['schema_html'], 'theme' => $pg['tema_css'] )
                    );

                    // TODO fare aggiungiGruppi()
                    aggiungiGruppi(
                        $cf['contents']['pages'][ $pg['id'] ],
                        $pg['id']
                    );

                    // se è soltanto in anteprima la pagina è riservata al gruppo anteprima
                    aggiungiPubblicazione(
                        $cf['contents']['pages'][ $pg['id'] ],
                        $pg['id'],
                        'id_pagina'
                    );

                    // TODO fare aggiungiContenuti()
                    aggiungiContenuti(
                        $cf['contents']['pages'][ $pg['id'] ],
                        $pg['id'],
                        'id_pagina'
                    );

                    // aggiungo le immagini
                    aggiungiImmagini(
                        $cf['contents']['pages'][ $pg['id'] ],
                        $pg['id'],
                        'id_pagina',
                        array(1, 3, 4, 5, 7, 8)
                    );

                    // aggiungo i metadati
                    aggiungiMetadati(
                        $cf['contents']['pages'][ $pg['id'] ],
                        $pg['id'],
                        'id_pagina'
                    );

                    // TODO fare aggiungiMenu()
                    aggiungiMenu(
                        $cf['contents']['pages'][ $pg['id'] ],
                        $pg['id'],
                        'id_pagina'
                    );

                    // debug
                    // echo( $pg['id'] . ' cached' . PHP_EOL );

                    // scrivo la pagina in cache
                    memcacheWrite( $cf['memcache']['connection'], 'PAGE_' . $pg['id'], $cf['contents']['pages'][ $pg['id'] ] );

                } else {
                    
                    $cf['contents']['pages'][ $pg['id'] ] = $pgc;

                }

            }

        }

        // timer
        timerCheck( $cf['speed'], '-> fine elaborazione pagine prelevate dal database' );

    } else {
        
        // recupero la timestamp di aggiornamento più recente
        $cf['contents']['updated'] = max(
            $cf['contents']['updated'],
            mysqlSelectValue(
                $cf['mysql']['connection'],
                'SELECT max( greatest( coalesce( pagine.timestamp_aggiornamento, 0 ), coalesce( pubblicazioni.timestamp_aggiornamento, 0 ), if( pubblicazioni.timestamp_inizio < ?, pubblicazioni.timestamp_inizio, 0 ), if( pubblicazioni.timestamp_fine < ?, pubblicazioni.timestamp_fine, 0 ) ) ) AS updated FROM pagine 
                INNER JOIN pubblicazioni ON pubblicazioni.id_pagina = pagine.id 
                WHERE pagine.id_sito = ? ',
                array(
                    array( 's' => time() ),
                    array( 's' => time() ),
                    array( 's' => SITE_CURRENT )
                )
            )
        );
        
        // debug
        // echo $cf['contents']['updated'] . PHP_EOL;

    }
