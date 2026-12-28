<?php

    /**
     * file di esempio per la funzione zebraTestPrint()
     *
     * casi in cui la stampa non parte: formato non dichiarato, stampante senza formati, stampante che non risponde
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // stampante su una porta chiusa di localhost
    $printer = array(
        'address' => '127.0.0.1',
        'port' => 9,
        'formati' => array(
            '65x56' => array( 'l' => 65, 'h' => 56, 'dpi' => 203 )
        )
    );

    // formato non dichiarato
    var_dump( zebraTestPrint( $printer, '100x150', 1 ) );

    // stampante che non risponde
    var_dump( zebraTestPrint( $printer, '65x56', 1 ) );

    // stampante senza formati
    unset( $printer['formati'] );
    var_dump( zebraTestPrint( $printer, NULL, 1 ) );
