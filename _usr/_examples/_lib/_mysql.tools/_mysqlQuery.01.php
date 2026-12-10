<?php

    /**
     * file di esempio per la funzione mysqlQuery()
     *
     * Mostra che il comando della query si riconosce senza badare alle maiuscole: una select scritta in minuscolo
     * restituisce le righe come una SELECT, sia semplice sia preparata. Fino al 09/12/2026 la semplice cadeva nel
     * default e restituiva false, la preparata restituiva il numero di righe.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // query semplice in maiuscolo e in minuscolo
    echo 'semplice maiuscolo: ' . json_encode( mysqlQuery( $cf['mysql']['connection'], 'SELECT 1 AS x' ) ) . PHP_EOL;
    echo 'semplice minuscolo: ' . json_encode( mysqlQuery( $cf['mysql']['connection'], 'select 1 as x' ) ) . PHP_EOL;

    // query preparata in maiuscolo e in minuscolo
    echo 'preparata maiuscolo: ' . json_encode( mysqlQuery( $cf['mysql']['connection'], 'SELECT ? AS x', array( array( 's' => 1 ) ) ) ) . PHP_EOL;
    echo 'preparata minuscolo: ' . json_encode( mysqlQuery( $cf['mysql']['connection'], 'select ? as x', array( array( 's' => 1 ) ) ) ) . PHP_EOL;
