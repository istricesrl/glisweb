<?php

    /**
     * file di esempio per la funzione immaginiOrdinate()
     *
     * Crea nel database del deploy un'anagrafica di prova con cinque immagini di ruoli diversi, inserite apposta in un
     * ordine che non è quello atteso, e stampa i nomi nell'ordine restituito: col default, senza la carousel, con la
     * priorità alla sola card, per un oggetto senza immagini e con una colonna non valida. Alla fine cancella tutto.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // output
    header( 'Content-type: text/plain; charset=utf-8' );

    // connessione
    $c = $cf['mysql']['connection'];

    // pulizia preventiva
    mysqlQuery( $c, 'DELETE immagini FROM immagini INNER JOIN anagrafica ON anagrafica.id = immagini.id_anagrafica WHERE anagrafica.nome = "TEST-E2E-immagini"' );
    mysqlQuery( $c, 'DELETE FROM anagrafica WHERE nome = "TEST-E2E-immagini"' );

    // anagrafica di prova
    $a = mysqlInsertRow( $c, array( 'id' => NULL, 'nome' => 'TEST-E2E-immagini', 'cognome' => 'esempio' ), 'anagrafica' );

    // immagini: nome, ruolo, ordine ( 1 immagine, 2 gallery, 3 carousel, 4 card )
    $immagini = array(
        array( 'gallery-b', 2, 2 ),
        array( 'immagine', 1, 3 ),
        array( 'card', 4, 9 ),
        array( 'gallery-a', 2, 1 ),
        array( 'carousel', 3, 8 )
    );
    foreach( $immagini as $i ) {
        mysqlInsertRow( $c, array( 'id' => NULL, 'id_anagrafica' => $a, 'nome' => $i[0], 'id_ruolo' => $i[1], 'ordine' => $i[2], 'path' => 'var/test/' . $i[0] . '.jpg' ), 'immagini' );
    }

    // nomi nell'ordine restituito
    function nomiImmagini( $r ) {
        return ( $r === false ) ? 'false' : ( empty( $r ) ? '0' : implode( ' ', array_column( $r, 'nome' ) ) );
    }

    echo 'default: ' . nomiImmagini( immaginiOrdinate( $a, 'id_anagrafica' ) ) . PHP_EOL;
    echo 'solo card: ' . nomiImmagini( immaginiOrdinate( $a, 'id_anagrafica', array( 4 ) ) ) . PHP_EOL;

    // senza la carousel vince la card
    mysqlQuery( $c, 'DELETE FROM immagini WHERE id_anagrafica = ? AND nome = "carousel"', array( array( 's' => $a ) ) );
    echo 'senza carousel: ' . nomiImmagini( immaginiOrdinate( $a, 'id_anagrafica' ) ) . PHP_EOL;

    // casi limite
    echo 'nessuna: ' . nomiImmagini( immaginiOrdinate( -1, 'id_anagrafica' ) ) . PHP_EOL;
    echo 'maligna: ' . nomiImmagini( immaginiOrdinate( $a, 'id_anagrafica = 1 OR 1' ) ) . PHP_EOL;

    // pulizia
    mysqlQuery( $c, 'DELETE FROM immagini WHERE id_anagrafica = ?', array( array( 's' => $a ) ) );
    mysqlQuery( $c, 'DELETE FROM anagrafica WHERE id = ?', array( array( 's' => $a ) ) );
