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
     * @todo finire di documentare
     *
     * @file
     *
     */

    // controllo cache
    if( $cf['contents']['cached'] === false ) {

        // log
        if( ! empty( $cf['memcache']['connection'] ) ) {
            logWrite( 'struttura delle categorie prodotti NON presente in cache, elaborazione DAL DATABASE...', 'performances', LOG_INFO );
        }

	    // recupero le categorie prodotti dal database
		$pgs = mysqlQuery(
            $cf['mysql']['connection'],
            'SELECT ( SELECT max( greatest( coalesce( pp.timestamp_aggiornamento, 0 ), if( pp.timestamp_inizio < ?, pp.timestamp_inizio, 0 ), if( pp.timestamp_fine < ?, pp.timestamp_fine, 0 ) ) ) FROM pubblicazioni AS pp WHERE pp.id_categoria_prodotti = categorie_prodotti.id ) AS timestamp_pubblicazione, categorie_prodotti.* FROM categorie_prodotti 
            INNER JOIN pubblicazioni ON pubblicazioni.id_categoria_prodotti = categorie_prodotti.id 
            WHERE categorie_prodotti.id_sito = ? 
            AND ( pubblicazioni.timestamp_inizio IS NULL OR pubblicazioni.timestamp_inizio < ? ) 
            AND ( pubblicazioni.timestamp_fine IS NULL OR pubblicazioni.timestamp_fine > ? ) 
            GROUP BY categorie_prodotti.id ',
            array(
                array( 's' => time() ),
                array( 's' => time() ),
                array( 's' => SITE_CURRENT ),
                array( 's' => time() ),
                array( 's' => time() )
            )
        );

	    // timer
		timerCheck( $cf['speed'], ' -> fine recupero categorie prodotti dal database' );

        // log
        logger( 'categorie prodotti trovate: ' . print_r( $pgs, true ), 'prodotti' );

        // se ci sono pagine trovate le inserisco nell'array principale
		// una query fallita non è un elenco vuoto: la cache non si scrive ( vedi _src/_config/_330.pages.php )
		if( $pgs === false ) {
		    $cf['contents']['errors'][] = '_PR000.prodotti/_310.pages.php riga ' . __LINE__;
		}

		if( is_array( $pgs ) ) {

		    // ciclo principale
			foreach( $pgs as $pg ) {

                // le modifiche alle pubblicazioni e le finestre che si aprono valgono come aggiornamenti della pagina
                $pg['timestamp_aggiornamento'] = max( $pg['timestamp_aggiornamento'], $pg['timestamp_pubblicazione'] );

                // ID della pagina
                $pid = PREFX_CATEGORIE_PRODOTTI . $pg['id'];
                $pip = PREFX_CATEGORIE_PRODOTTI . $pg['id_genitore'];

                if( ! empty( $pg['id_pagina'] ) ) {
                    $pip = $pg['id_pagina'];
                }

                // aggiornamento delle pagine
				if( $pg['timestamp_aggiornamento'] > $cf['contents']['updated'] ) {
				    $cf['contents']['updated'] = $pg['timestamp_aggiornamento'];
				}

                // prelevo i dati dalla cache
                $age = memcacheGetKeyAge( $cf['memcache']['connection'], 'PAGE_' . $pid );
                $pgc = memcacheRead( $cf['memcache']['connection'], 'PAGE_' . $pid );

                // valuto se i dati in cache sono ancora validi
				if( $pg['timestamp_aggiornamento'] > $age || empty( $pgc ) ) {

                    if( empty( $pg['template'] ) ){ $pg['template'] = $cf['prodotti']['pages']['elenco']['template']; }
                    if( empty( $pg['schema_html'] ) ){ $pg['schema_html'] = $cf['prodotti']['pages']['elenco']['schema']; }
                    if( empty( $pg['tema_css'] ) ){ $pg['tema_css'] = $cf['prodotti']['pages']['elenco']['css']; }

                    // blocco dati principale
                    $cf['contents']['pages'][ $pid ] = array(
                        'sitemap'		=> ( ( $pg['se_sitemap'] == 1 ) ? true : false ),
                        'cacheable'		=> ( ( $pg['se_cacheable'] == 1 ) ? true : false ),
                        // TODO 'robots'        => $pg['robots'],
                        'parent'		=> array( 'id'		=> $pip ),
                        'template'		=> array( 'path'	=> $pg['template'], 'schema' => $pg['schema_html'], 'theme' => $pg['tema_css'] ),
                        'metadati'      => array('id_categoria_prodotti' => $pg['id']),
                        'macro'         => $cf['prodotti']['pages']['elenco']['macro'] ?? []
                    );

                    aggiungiGruppi(
                        $cf['contents']['pages'][$pid],
                        $pg['id']
                    );

                    // se è soltanto in anteprima la pagina è riservata al gruppo anteprima
                    aggiungiPubblicazione(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_categoria_prodotti'
                    );

                    aggiungiContenuti(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_categoria_prodotti'
                    );

                    aggiungiContenuti(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_categoria_prodotti'
                    );

                    aggiungiImmagini(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_categoria_prodotti',
                        array(4, 16, 29, 14)
                    );

                    aggiungiMetadati(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_categoria_prodotti'
                    );

                    aggiungiMenu(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_categoria_prodotti'
                    );

                    // scrivo la pagina in cache
                    memcacheWrite( $cf['memcache']['connection'], 'PAGE_' . $pid, $cf['contents']['pages'][ $pid ] );

                } else {

                    $cf['contents']['pages'][ $pid ] = $pgc;

                }

            }

        }

	    // timer
		timerCheck( $cf['speed'], ' -> fine elaborazione categorie prodotti prelevate dal database' );

        // recupero le prodotti dal database
		$pgs = mysqlQuery(
            $cf['mysql']['connection'],
            'SELECT ( SELECT max( greatest( coalesce( pp.timestamp_aggiornamento, 0 ), if( pp.timestamp_inizio < ?, pp.timestamp_inizio, 0 ), if( pp.timestamp_fine < ?, pp.timestamp_fine, 0 ) ) ) FROM pubblicazioni AS pp WHERE pp.id_prodotto = prodotti.id ) AS timestamp_pubblicazione, prodotti.*, prodotti_categorie.id_categoria AS id_categoria, '.
            'pubblicazioni.id_tipologia AS id_tipologia_pubblicazione, tipologie_pubblicazioni.nome AS tipologia_pubblicazione '.
            'FROM prodotti '.
            'INNER JOIN pubblicazioni ON pubblicazioni.id_prodotto = prodotti.id '.
            'INNER JOIN tipologie_pubblicazioni ON tipologie_pubblicazioni.id = pubblicazioni.id_tipologia '.
            'LEFT JOIN prodotti_categorie ON prodotti_categorie.id_prodotto = prodotti.id  '.
            'LEFT JOIN categorie_prodotti ON prodotti_categorie.id_categoria = categorie_prodotti.id '.
            'WHERE categorie_prodotti.id_sito = ? '.
            'AND ( pubblicazioni.timestamp_inizio IS NULL OR pubblicazioni.timestamp_inizio < ? ) '.
            'AND ( pubblicazioni.timestamp_fine IS NULL OR pubblicazioni.timestamp_fine > ? ) '.
            'GROUP BY prodotti.id',
            array(
                array( 's' => time() ),
                array( 's' => time() ),
                array( 's' => SITE_CURRENT ),
                array( 's' => time() ),
                array( 's' => time() )
            )
        );

	    // timer
		timerCheck( $cf['speed'], ' -> fine recupero prodotti dal database' );

        // log
        logger( 'prodotti trovate: ' . print_r( $pgs, true ), 'prodotti' );

        // se ci sono pagine trovate le inserisco nell'array principale
		// una query fallita non è un elenco vuoto: la cache non si scrive ( vedi _src/_config/_330.pages.php )
		if( $pgs === false ) {
		    $cf['contents']['errors'][] = '_PR000.prodotti/_310.pages.php riga ' . __LINE__;
		}

		if( is_array( $pgs ) ) {

            // ciclo principale
            foreach( $pgs as $pg ) {

            // le modifiche alle pubblicazioni e le finestre che si aprono valgono come aggiornamenti della pagina
            $pg['timestamp_aggiornamento'] = max( $pg['timestamp_aggiornamento'], $pg['timestamp_pubblicazione'] );
            // categorie
            $cat = mysqlQuery( $cf['mysql']['connection'],
                'SELECT prodotti_categorie.id_categoria '
                .'FROM prodotti_categorie '
                .'WHERE prodotti_categorie.id_prodotto = ? '
                .'ORDER BY ordine, id',
                array( array( 's' => $pg['id'] ) )
            );

            // canonical
            $canon = NULL;

            // creazione della pagina per tutte le prodotti
            foreach( $cat as $ce ) {


                // ID della categoria
                $cid = PREFX_CATEGORIE_PRODOTTI . $ce['id_categoria'];

                // ID della pagina
                $pid = $cid . '.' . PREFX_PRODOTTI . $pg['id'];

                // canonical: la pagina della prima categoria, la stessa per tutte le pagine del contenuto
                if( empty( $canon ) ) {
                    $canon = $pid;
                }

                if( empty( $pip ) ) {
                    $pip = $pg['id_pagina'];
                }

			    // aggiornamento delle pagine
				if( $pg['timestamp_aggiornamento'] > $cf['contents']['updated'] ) {
				    $cf['contents']['updated'] = $pg['timestamp_aggiornamento'];
				}

                // prelevo i dati dalla cache
                $age = memcacheGetKeyAge( $cf['memcache']['connection'], 'PAGE_' . $pid );
                $pgc = memcacheRead( $cf['memcache']['connection'], 'PAGE_' . $pid );

                // valuto se i dati in cache sono ancora validi
				if( $pg['timestamp_aggiornamento'] > $age || empty( $pgc ) ) {

                    if( empty( $pg['template'] ) ){ $pg['template'] = $cf['prodotti']['pages']['scheda']['template']; }
                    if( empty( $pg['schema_html'] ) ){ $pg['schema_html'] = $cf['prodotti']['pages']['scheda']['schema']; }
                    if( empty( $pg['tema_css'] ) ){ $pg['tema_css'] = $cf['prodotti']['pages']['scheda']['css']; }

                    // blocco dati principale
                    $cf['contents']['pages'][ $pid ] = array(
                        'sitemap'		=> ( ( $pg['se_sitemap'] == 1 ) ? true : false ),
                        'cacheable'		=> ( ( $pg['se_cacheable'] == 1 ) ? true : false ),
                        // TODO 'robots'        => $pg['robots'],
                        'canonical'		=> $canon,
                        'parent'		=> array( 'id'		=> $cid ),
                        'template'		=> array( 'path'	=> $pg['template'], 'schema' => $pg['schema_html'], 'theme' => $pg['tema_css'] ),
                        'metadati'      => array(
                            'id_prodotto' => $pg['id'],
                            'id_tipologia_pubblicazione' => $pg['id_tipologia_pubblicazione'],
                            'tipologia_pubblicazione' => $pg['tipologia_pubblicazione']
                        ),
                        'macro'         => $cf['prodotti']['pages']['scheda']['macro']
                    );

                    aggiungiGruppi(
                        $cf['contents']['pages'][$pid],
                        $pg['id']
                    );

                    // se è soltanto in anteprima la pagina è riservata al gruppo anteprima
                    aggiungiPubblicazione(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_prodotto'
                    );

                    aggiungiContenuti(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_prodotto'
                    );

                    aggiungiContenuti(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_prodotto'
                    );

                    aggiungiImmagini(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_prodotto',
                        array(4, 16, 29, 14)
                    );

                    aggiungiMetadati(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_prodotto'
                    );

                    

/*
                    aggiungiMenu(
                        $cf['contents']['pages'][$pid],
                        $pg['id'],
                        'id_prodotto'
                    );
*/

                    // ...
                    $cf['prodotti']['index'][ $pg['id'] ] = $canon;


                   // scrivo la pagina della prodotto in cache
                    memcacheWrite($cf['memcache']['connection'], 'PAGE_' .  $pid, $cf['contents']['pages'][$pid]);

                    } else {

                    $cf['contents']['pages'][ $pid ] = $pgc;

                    // indice dall'ID del prodotto all'ID della sua pagina
                    $cf['prodotti']['index'][ $pg['id'] ] = $canon;

                    // canonical ( quella in cache può essere stata scritta da una versione precedente )
                    $cf['contents']['pages'][ $pid ]['canonical'] = $canon;

                    }
                }

            }
        }

        // timer
		timerCheck( $cf['speed'], ' -> fine elaborazione prodotti prelevate dal database' );

    } else {
        
	    // recupero la timestamp di aggiornamento più recente
		$cf['contents']['updated'] = max(
		    $cf['contents']['updated'],
		    mysqlSelectValue(
                $cf['mysql']['connection'],
                'SELECT max( greatest( coalesce( categorie_prodotti.timestamp_aggiornamento, 0 ), coalesce( pubblicazioni.timestamp_aggiornamento, 0 ), if( pubblicazioni.timestamp_inizio < ?, pubblicazioni.timestamp_inizio, 0 ), if( pubblicazioni.timestamp_fine < ?, pubblicazioni.timestamp_fine, 0 ) ) ) AS updated FROM categorie_prodotti '.
                'INNER JOIN pubblicazioni ON pubblicazioni.id_categoria_prodotti = categorie_prodotti.id '.
                'WHERE categorie_prodotti.id_sito = ? ',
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
