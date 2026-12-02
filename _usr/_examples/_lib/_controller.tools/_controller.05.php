<?php

    /**
     * file di esempio per la funzione controller(): il controller finally di anagrafica_indirizzi aggiorna la vista statica
     *
     * Scrive due anagrafiche di test e un indirizzo collegato alla prima, poi sposta la riga sulla seconda e infine la
     * cancella. Dopo ogni passo legge la colonna id_provincia di anagrafica_view_static per le due anagrafiche: il
     * controller _src/_inc/_controllers/_anagrafica.indirizzi.finally.php deve aggiornare l'anagrafica di adesso e, quando
     * la riga cambia anagrafica, anche quella di prima. La provincia la vista la ricava dal comune dell'indirizzo, quindi
     * serve un comune che abbia la sua provincia.
     *
     * Serve il modulo anagrafica attivo ( è lui a definire updateAnagraficaViewStatic() ). Scrive nel database del deploy
     * e pulisce dopo di sé; i permessi passano dalla firma di importazione.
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

    // comune di lavoro
    $idComune = mysqlSelectValue( $c, 'SELECT id FROM comuni WHERE id_provincia IS NOT NULL ORDER BY id LIMIT 1' );
    if( empty( $idComune ) ) {
        die( 'serve almeno un comune con la provincia' . PHP_EOL );
    }

    // dati di lavoro
    $n = 'TEST-E2E-indirizzi-' . uniqid();
    $fa = hash( getAvailableHashMethod(), 'anagrafica' . $cf['auth']['import']['secret'] );
    $fi = hash( getAvailableHashMethod(), 'anagrafica_indirizzi' . $cf['auth']['import']['secret'] );

    // le due anagrafiche
    $ids = array();
    foreach( array( 'A', 'B' ) as $s ) {
        $d = array( 'denominazione' => $n . '-' . $s, '__firma__' => $fa );
        controller( $c, $mc, $d, 'anagrafica', METHOD_POST );
        $ids[ $s ] = mysqlSelectValue( $c, 'SELECT id FROM anagrafica WHERE denominazione = ?', array( array( 's' => $n . '-' . $s ) ) );
    }

    // provincia delle due anagrafiche nella vista statica
    $vista = function() use( $c, $ids ) {
        $r = array();
        foreach( $ids as $s => $id ) {
            $r[] = $s . ' ' . ( ( mysqlSelectValue( $c, 'SELECT id_provincia FROM anagrafica_view_static WHERE id = ?', array( array( 's' => $id ) ) ) ) ? 'con' : 'senza' );
        }
        return implode( ', ', $r );
    };

    // riga nuova sull'anagrafica A
    $d = array( 'id_anagrafica' => $ids['A'], 'indirizzo' => $n, 'civico' => '1', 'id_comune' => $idComune, '__firma__' => $fi );
    echo 'inserimento: ' . controller( $c, $mc, $d, 'anagrafica_indirizzi', METHOD_POST ) . PHP_EOL;
    $id = mysqlSelectValue( $c, 'SELECT id FROM anagrafica_indirizzi WHERE id_anagrafica = ?', array( array( 's' => $ids['A'] ) ) );
    echo 'dopo l\'inserimento: ' . $vista() . PHP_EOL;

    // la riga passa all'anagrafica B
    $d = array( 'id' => $id, 'id_anagrafica' => $ids['B'], '__firma__' => $fi );
    echo 'spostamento: ' . controller( $c, $mc, $d, 'anagrafica_indirizzi', METHOD_UPDATE ) . PHP_EOL;
    echo 'dopo lo spostamento: ' . $vista() . PHP_EOL;

    // cancellazione della riga
    $d = array( 'id' => $id, '__firma__' => $fi );
    echo 'cancellazione: ' . controller( $c, $mc, $d, 'anagrafica_indirizzi', METHOD_DELETE ) . PHP_EOL;
    echo 'dopo la cancellazione: ' . $vista() . PHP_EOL;

    // pulizia
    foreach( $ids as $id ) {
        mysqlQuery( $c, 'DELETE FROM anagrafica_indirizzi WHERE id_anagrafica = ?', array( array( 's' => $id ) ) );
        mysqlQuery( $c, 'DELETE FROM anagrafica_view_static WHERE id = ?', array( array( 's' => $id ) ) );
        mysqlQuery( $c, 'DELETE FROM anagrafica WHERE id = ?', array( array( 's' => $id ) ) );
    }
