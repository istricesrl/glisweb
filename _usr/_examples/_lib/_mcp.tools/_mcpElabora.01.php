<?php

    /**
     * file di esempio per la funzione mcpElabora(): la stretta di mano
     *
     * initialize con una versione conosciuta la ripete, con una sconosciuta risponde con la più recente; le capacità
     * sono oggetti JSON; ping risponde con un oggetto vuoto; una notifica non ha risposta
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // server di prova
    $server = array( 'nome' => 'prova', 'versione' => '1.0', 'istruzioni' => 'istruzioni di prova', 'tools' => array(), 'risorse' => array() );

    // versione conosciuta
    $r = mcpElabora( '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-06-18"}}', $server );
    var_dump( $r['result']['protocolVersion'] );

    // versione sconosciuta
    $r = mcpElabora( '{"jsonrpc":"2.0","id":2,"method":"initialize","params":{"protocolVersion":"2099-01-01"}}', $server );
    var_dump( $r['result']['protocolVersion'] === MCP_VERSIONI[0] );
    var_dump( $r['result']['serverInfo']['name'] );
    var_dump( $r['result']['instructions'] );
    echo mcpJson( $r['result']['capabilities'] ) . PHP_EOL;

    // ping
    echo mcpJson( mcpElabora( '{"jsonrpc":"2.0","id":"a","method":"ping"}', $server ) ) . PHP_EOL;

    // notifica
    var_dump( mcpElabora( '{"jsonrpc":"2.0","method":"notifications/initialized"}', $server, $traccia ) );
    var_dump( $traccia['metodo'] );
