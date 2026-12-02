<?php

    /**
     * file di esempio per duplicaProdotto() e rinominaProdotto()
     *
     * Crea un prodotto di test, lo duplica con un codice nuovo e poi con un codice già in uso, quindi gli cambia il
     * codice in tre modi: con un codice libero, con uno già usato dalla copia e con uno di più di 32 caratteri.
     * Stampa gli esiti in una forma che non dipende dai codici generati.
     *
     * Scrive nel database del deploy e pulisce dopo di sé.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // output
    header( 'Content-type: text/plain' );

    // connessione
    $c = $cf['mysql']['connection'];

    // dati di lavoro
    $k = 'TEST-E2E-pu-' . uniqid();
    $nome = 'TEST-E2E-prodotto';

    // prodotto di partenza
    $id = mysqlQuery( $c, 'INSERT INTO prodotti ( codice, nome ) VALUES ( ?, ? )', array( array( 's' => $k . '-a' ), array( 's' => $nome ) ) );
    echo 'prodotto creato: ' . ( empty( $id ) ? 'no' : 'si' ) . PHP_EOL;

    // duplicazione con un codice libero
    $e = duplicaProdotto( $id, $k . '-b' );
    $copia = mysqlSelectRow( $c, 'SELECT id, nome FROM prodotti WHERE codice = ?', array( array( 's' => $k . '-b' ) ) );
    echo 'duplicazione: ' . var_export( $e, true ) . PHP_EOL;
    echo 'copia: ' . ( ( ! empty( $copia ) && $copia['id'] != $id ) ? $copia['nome'] : 'assente' ) . PHP_EOL;

    // duplicazione con un codice già in uso
    echo 'duplicazione con codice in uso: ' . var_export( duplicaProdotto( $id, $k . '-b' ), true ) . PHP_EOL;

    // duplicazione di un prodotto che non esiste
    echo 'duplicazione di un prodotto assente: ' . var_export( duplicaProdotto( 0, $k . '-z' ), true ) . PHP_EOL;

    // cambio codice riuscito, cercando la riga per id
    $r = rinominaProdotto( $id, $k . '-c' );
    echo 'cambio codice: ' . ( ( ! empty( $r['fatto'] ) && empty( $r['err'] ) && $r['vecchio'] === $k . '-a' && $r['id'] == $id ) ? 'fatto' : 'fallito' ) . PHP_EOL;
    echo 'codice in tabella: ' . ( mysqlSelectValue( $c, 'SELECT codice FROM prodotti WHERE id = ?', array( array( 's' => $id ) ) ) === $k . '-c' ? 'nuovo' : 'vecchio' ) . PHP_EOL;

    // cambio codice verso un codice già in uso, cercando la riga per codice
    $r = rinominaProdotto( $k . '-c', $k . '-b' );
    echo 'cambio verso un codice in uso: ' . ( empty( $r['fatto'] ) ? 'rifiutato' : 'fatto' ) . ' / ' . ( strpos( implode( ' ', $r['err'] ), 'in uso' ) !== false ? 'codice in uso' : 'altro errore' ) . PHP_EOL;

    // cambio codice oltre i 32 caratteri
    $r = rinominaProdotto( $id, str_repeat( 'x', 33 ) );
    echo 'cambio oltre i 32 caratteri: ' . ( empty( $r['fatto'] ) ? 'rifiutato' : 'fatto' ) . ' / ' . implode( ' ', $r['err'] ) . PHP_EOL;

    // pulizia
    mysqlQuery( $c, 'DELETE FROM prodotti WHERE codice LIKE ?', array( array( 's' => $k . '-%' ) ) );
    echo 'pulizia: ' . mysqlSelectValue( $c, 'SELECT count( * ) FROM prodotti WHERE codice LIKE ?', array( array( 's' => $k . '-%' ) ) ) . PHP_EOL;
