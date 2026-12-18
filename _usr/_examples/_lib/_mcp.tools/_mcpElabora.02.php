<?php

    /**
     * file di esempio per la funzione mcpElabora(): i tool
     *
     * tools/list elenca i tool con lo schema; tools/call passa nome e argomenti alla funzione esegui e ne restituisce
     * il risultato; un tool che lancia un'eccezione risponde con isError e il messaggio; un tool sconosciuto è un
     * errore -32602; il nome del tool finisce nella traccia per il log, gli argomenti no
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // server di prova
    $server = array(
        'nome' => 'prova', 'versione' => '1.0', 'risorse' => array(),
        'tools' => array(
            'somma' => array( 'description' => 'somma due numeri', 'inputSchema' => array( 'type' => 'object', 'properties' => array( 'a' => array( 'type' => 'integer' ), 'b' => array( 'type' => 'integer' ) ) ) ),
            'rotto' => array( 'description' => 'fallisce sempre', 'inputSchema' => array( 'type' => 'object', 'properties' => (object) array() ) )
        ),
        'esegui' => function( $nome, $argomenti ) {
            if( $nome == 'rotto' ) {
                throw new Exception( 'non funziono' );
            }
            return mcpTesto( $argomenti['a'] + $argomenti['b'] );
        }
    );

    // elenco
    $r = mcpElabora( '{"jsonrpc":"2.0","id":1,"method":"tools/list"}', $server );
    echo implode( ',', array_column( $r['result']['tools'], 'name' ) ) . PHP_EOL;
    echo mcpJson( $r['result']['tools'][1]['inputSchema'] ) . PHP_EOL;

    // chiamata
    $r = mcpElabora( '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"somma","arguments":{"a":2,"b":3}}}', $server, $traccia );
    var_dump( $r['result']['content'][0]['text'] );
    var_dump( $r['result']['isError'] );
    var_dump( $traccia['tool'] );

    // tool che fallisce
    $r = mcpElabora( '{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"rotto"}}', $server );
    var_dump( $r['result']['isError'] );
    var_dump( $r['result']['content'][0]['text'] );

    // tool sconosciuto
    $r = mcpElabora( '{"jsonrpc":"2.0","id":4,"method":"tools/call","params":{"name":"cancella_tutto"}}', $server );
    var_dump( $r['error']['code'] );
