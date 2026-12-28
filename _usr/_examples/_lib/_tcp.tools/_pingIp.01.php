<?php

    /**
     * file di esempio per la funzione pingIp()
     *
     * apre un socket in ascolto su una porta libera di localhost: finché è aperto pingIp() restituisce true, dopo la chiusura false
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // socket in ascolto su una porta scelta dal sistema
    $server = stream_socket_server( 'tcp://127.0.0.1:0' );
    $porta = parse_url( 'tcp://' . stream_socket_get_name( $server, false ), PHP_URL_PORT );

    // porta in ascolto
    var_dump( pingIp( '127.0.0.1', $porta, 2 ) );

    // porta chiusa
    fclose( $server );
    var_dump( pingIp( '127.0.0.1', $porta, 2 ) );
