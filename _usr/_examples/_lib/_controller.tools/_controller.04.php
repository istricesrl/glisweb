<?php

    /**
     * file di esempio per la funzione controller(): il controller finally di anagrafica_categorie aggiorna la vista statica
     *
     * Scrive due anagrafiche di test e una categoria collegata alla prima, poi sposta la riga sulla seconda e infine la
     * cancella. Dopo ogni passo legge la colonna categorie di anagrafica_view_static per le due anagrafiche: il controller
     * _src/_inc/_controllers/_anagrafica.categorie.finally.php deve aggiornare l'anagrafica di adesso e, quando la riga
     * cambia anagrafica, anche quella di prima. Fino al 2026-09-29 su un POST la vista non si aggiornava.
     *
     * Serve il modulo anagrafica attivo ( è lui a definire updateAnagraficaViewStatic() ) e almeno una categoria di
     * anagrafica. Scrive nel database del deploy e pulisce dopo di sé; i permessi passano dalla firma di importazione.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // output
    header( 'Content-type: text/plain' );

    // senza il segreto di importazione la firma non si può calcolare
    if( empty( $cf['auth']['import']['secret'] ) ) {
        die( 'segreto di importazione assente' . PHP_EOL );
    }

    // senza il modulo anagrafica la vista statica non c'è
    if( ! function_exists( 'updateAnagraficaViewStatic' ) ) {
        die( 'modulo anagrafica non attivo' . PHP_EOL );
    }

    // connessioni
    $c = $cf['mysql']['connection'];
    $mc = $cf['memcache']['connection'];

    // categoria di lavoro
    $idCategoria = mysqlSelectValue( $c, 'SELECT id FROM categorie_anagrafica ORDER BY id LIMIT 1' );
    if( empty( $idCategoria ) ) {
        die( 'serve almeno una categoria di anagrafica' . PHP_EOL );
    }

    // dati di lavoro
    $n = 'TEST-E2E-categorie-' . uniqid();
    $fa = hash( getAvailableHashMethod(), 'anagrafica' . $cf['auth']['import']['secret'] );
    $fc = hash( getAvailableHashMethod(), 'anagrafica_categorie' . $cf['auth']['import']['secret'] );

    // le due anagrafiche
    $ids = array();
    foreach( array( 'A', 'B' ) as $s ) {
        $d = array( 'denominazione' => $n . '-' . $s, '__firma__' => $fa );
        controller( $c, $mc, $d, 'anagrafica', METHOD_POST );
        $ids[ $s ] = mysqlSelectValue( $c, 'SELECT id FROM anagrafica WHERE denominazione = ?', array( array( 's' => $n . '-' . $s ) ) );
    }

    // categorie delle due anagrafiche nella vista statica
    $vista = function() use( $c, $ids ) {
        $r = array();
        foreach( $ids as $s => $id ) {
            $r[] = $s . ' ' . ( ( mysqlSelectValue( $c, 'SELECT categorie FROM anagrafica_view_static WHERE id = ?', array( array( 's' => $id ) ) ) ) ? 'con' : 'senza' );
        }
        return implode( ', ', $r );
    };

    // riga nuova sull'anagrafica A
    $d = array( 'id_anagrafica' => $ids['A'], 'id_categoria' => $idCategoria, '__firma__' => $fc );
    echo 'inserimento: ' . controller( $c, $mc, $d, 'anagrafica_categorie', METHOD_POST ) . PHP_EOL;
    $id = mysqlSelectValue( $c, 'SELECT id FROM anagrafica_categorie WHERE id_anagrafica = ?', array( array( 's' => $ids['A'] ) ) );
    echo 'dopo l\'inserimento: ' . $vista() . PHP_EOL;

    // la riga passa all'anagrafica B
    $d = array( 'id' => $id, 'id_anagrafica' => $ids['B'], '__firma__' => $fc );
    echo 'spostamento: ' . controller( $c, $mc, $d, 'anagrafica_categorie', METHOD_UPDATE ) . PHP_EOL;
    echo 'dopo lo spostamento: ' . $vista() . PHP_EOL;

    // cancellazione della riga
    $d = array( 'id' => $id, '__firma__' => $fc );
    echo 'cancellazione: ' . controller( $c, $mc, $d, 'anagrafica_categorie', METHOD_DELETE ) . PHP_EOL;
    echo 'dopo la cancellazione: ' . $vista() . PHP_EOL;

    // pulizia
    foreach( $ids as $id ) {
        mysqlQuery( $c, 'DELETE FROM anagrafica_categorie WHERE id_anagrafica = ?', array( array( 's' => $id ) ) );
        mysqlQuery( $c, 'DELETE FROM anagrafica_view_static WHERE id = ?', array( array( 's' => $id ) ) );
        mysqlQuery( $c, 'DELETE FROM anagrafica WHERE id = ?', array( array( 's' => $id ) ) );
    }
