<?php

    /**
     * file di esempio per la funzione zebraTestPrint()
     *
     * una finta stampante in ascolto su una porta libera di localhost riceve l'etichetta di prova nel formato 65x56 a 203 dpi:
     * zebraTestPrint() deve restituire true e lo ZPL ricevuto deve cominciare con ^XA, finire con ^XZ e dichiarare 519x448 punti
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // finta stampante in ascolto su una porta scelta dal sistema
    $server = stream_socket_server( 'tcp://127.0.0.1:0' );
    $porta = parse_url( 'tcp://' . stream_socket_get_name( $server, false ), PHP_URL_PORT );

    // stampante come in $cf['periferiche']['servers']
    $printer = array(
        'type' => 'stampante',
        'address' => '127.0.0.1',
        'port' => $porta,
        'model' => 'Zebra GK420T',
        'language' => 'ZPL',
        'formati' => array(
            '65x56' => array( 'l' => 65, 'h' => 56, 'dpi' => 203 )
        )
    );

    // stampa di prova sul primo formato
    var_dump( zebraTestPrint( $printer, NULL, 2 ) );

    // lettura di quello che ha ricevuto la finta stampante
    $client = stream_socket_accept( $server, 2 );
    $zpl = stream_get_contents( $client );
    fclose( $client );
    fclose( $server );

    // verifiche sullo ZPL ricevuto
    var_dump( substr( $zpl, 0, 3 ) == '^XA' );
    var_dump( trim( substr( $zpl, -4 ) ) == '^XZ' );
    var_dump( strpos( $zpl, '^PW519' ) !== false && strpos( $zpl, '^LL448' ) !== false );
