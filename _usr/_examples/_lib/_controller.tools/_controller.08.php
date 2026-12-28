<?php

    /**
     * file di esempio per la funzione controller(): un campo codice_<tabella> vale come id_<tabella>
     *
     * Scrive un'anagrafica di test col suo codice e prova la conversione su mail: col codice giusto la riga si attacca
     * all'anagrafica, col codice inesistente e col codice insieme all'id la scrittura si ferma con 400 e non scrive
     * niente. Poi ripete la prova su un'altra coppia di tabelle, coupon e coupon_prodotti, e prova il codice non univoco
     * con due aliquote di iva che portano lo stesso codice ( in iva il codice non è unico ) e un reparto.
     *
     * Scrive nel database del deploy e pulisce dopo di sé; i permessi passano dalla firma di importazione.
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

    // connessioni
    $c = $cf['mysql']['connection'];
    $mc = $cf['memcache']['connection'];

    // dati di lavoro
    $n = 'TEST-E2E-codici-' . uniqid();
    $f = function( $t ) use( $cf ) {
        return hash( getAvailableHashMethod(), $t . $cf['auth']['import']['secret'] );
    };

    // l'anagrafica col suo codice
    $d = array( 'codice' => $n, 'denominazione' => $n, '__firma__' => $f( 'anagrafica' ) );
    controller( $c, $mc, $d, 'anagrafica', METHOD_POST );
    $ia = mysqlSelectValue( $c, 'SELECT id FROM anagrafica WHERE codice = ?', array( array( 's' => $n ) ) );

    // mail col codice dell'anagrafica
    $d = array( 'codice_anagrafica' => $n, 'indirizzo' => strtolower( $n ) . '@example.com', '__firma__' => $f( 'mail' ) );
    echo 'mail col codice: ' . controller( $c, $mc, $d, 'mail', METHOD_POST ) . PHP_EOL;
    echo 'mail attaccata all\'anagrafica: ' . ( ( mysqlSelectValue( $c, 'SELECT count(*) FROM mail WHERE id_anagrafica = ?', array( array( 's' => $ia ) ) ) == 1 ) ? 'si' : 'no' ) . PHP_EOL;

    // mail con un codice che non c'è ( il motivo del rifiuto torna in $i )
    $e = $i = array();
    $d = array( 'codice_anagrafica' => $n . '-inesistente', 'indirizzo' => 'inesistente.' . strtolower( $n ) . '@example.com', '__firma__' => $f( 'mail' ) );
    echo 'mail col codice inesistente: ' . controller( $c, $mc, $d, 'mail', METHOD_POST, NULL, $e, $i ) . ', ' . $i['__err__'] . PHP_EOL;

    // mail col codice e l'id insieme
    $e = $i = array();
    $d = array( 'codice_anagrafica' => $n, 'id_anagrafica' => $ia, 'indirizzo' => 'doppio.' . strtolower( $n ) . '@example.com', '__firma__' => $f( 'mail' ) );
    echo 'mail col codice e l\'id: ' . controller( $c, $mc, $d, 'mail', METHOD_POST, NULL, $e, $i ) . ', ' . $i['__err__'] . PHP_EOL;
    echo 'mail scritte per sbaglio: ' . mysqlSelectValue( $c, 'SELECT count(*) FROM mail WHERE indirizzo LIKE ?', array( array( 's' => '%.' . strtolower( $n ) . '@example.com' ) ) ) . PHP_EOL;

    // il coupon e una sua riga di coupon_prodotti
    $d = array( 'codice' => $n, 'nome' => $n, '__firma__' => $f( 'coupon' ) );
    controller( $c, $mc, $d, 'coupon', METHOD_POST );
    $ic = mysqlSelectValue( $c, 'SELECT id FROM coupon WHERE codice = ?', array( array( 's' => $n ) ) );
    $d = array( 'codice_coupon' => $n, '__firma__' => $f( 'coupon_prodotti' ) );
    echo 'coupon_prodotti col codice: ' . controller( $c, $mc, $d, 'coupon_prodotti', METHOD_POST ) . PHP_EOL;
    echo 'riga attaccata al coupon: ' . ( ( mysqlSelectValue( $c, 'SELECT count(*) FROM coupon_prodotti WHERE id_coupon = ?', array( array( 's' => $ic ) ) ) == 1 ) ? 'si' : 'no' ) . PHP_EOL;

    // due aliquote con lo stesso codice e un reparto che lo usa
    foreach( array( 1, 2 ) as $s ) {
        mysqlQuery( $c, 'INSERT INTO iva ( codice, nome, aliquota ) VALUES ( ?, ?, 0 )', array( array( 's' => $n ), array( 's' => $n . '-' . $s ) ) );
    }
    $e = $i = array();
    $d = array( 'codice_iva' => $n, 'nome' => $n, '__firma__' => $f( 'reparti' ) );
    echo 'reparto col codice non univoco: ' . controller( $c, $mc, $d, 'reparti', METHOD_POST, NULL, $e, $i ) . ', ' . $i['__err__'] . PHP_EOL;
    echo 'reparti scritti per sbaglio: ' . mysqlSelectValue( $c, 'SELECT count(*) FROM reparti WHERE nome = ?', array( array( 's' => $n ) ) ) . PHP_EOL;

    // pulizia
    mysqlQuery( $c, 'DELETE FROM reparti WHERE nome = ?', array( array( 's' => $n ) ) );
    mysqlQuery( $c, 'DELETE FROM iva WHERE codice = ?', array( array( 's' => $n ) ) );
    mysqlQuery( $c, 'DELETE FROM coupon_prodotti WHERE id_coupon = ?', array( array( 's' => $ic ) ) );
    mysqlQuery( $c, 'DELETE FROM coupon WHERE id = ?', array( array( 's' => $ic ) ) );
    mysqlQuery( $c, 'DELETE FROM mail WHERE id_anagrafica = ? OR indirizzo LIKE ?', array( array( 's' => $ia ), array( 's' => '%' . strtolower( $n ) . '@example.com' ) ) );
    mysqlQuery( $c, 'DELETE FROM anagrafica_view_static WHERE id = ?', array( array( 's' => $ia ) ) );
    mysqlQuery( $c, 'DELETE FROM anagrafica WHERE id = ?', array( array( 's' => $ia ) ) );
