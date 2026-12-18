<?php

    /**
     * file di esempio per la funzione mcpElabora(): le risorse e gli errori
     *
     * resources/list e resources/read lavorano sull'elenco del server; un uri fuori elenco, anche costruito per
     * risalire le cartelle, non arriva alla funzione leggi; JSON rotto, batch, richieste senza jsonrpc e metodi
     * sconosciuti sono errori JSON-RPC coi loro codici
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // server di prova
    $server = array(
        'nome' => 'prova', 'versione' => '1.0', 'tools' => array(),
        'risorse' => array( 'prova://uno' => array( 'name' => 'uno', 'description' => 'la prima', 'mimeType' => 'text/plain' ) ),
        'leggi' => function( $uri ) {
            return 'testo di ' . $uri;
        }
    );

    // elenco e lettura
    $r = mcpElabora( '{"jsonrpc":"2.0","id":1,"method":"resources/list"}', $server );
    var_dump( $r['result']['resources'][0]['uri'] );
    $r = mcpElabora( '{"jsonrpc":"2.0","id":2,"method":"resources/read","params":{"uri":"prova://uno"}}', $server );
    var_dump( $r['result']['contents'][0]['text'] );

    // uri fuori elenco
    $r = mcpElabora( '{"jsonrpc":"2.0","id":3,"method":"resources/read","params":{"uri":"prova://../../etc/passwd"}}', $server );
    var_dump( $r['error']['code'] );

    // JSON rotto
    $r = mcpElabora( '{"jsonrpc":"2.0",', $server );
    var_dump( $r['error']['code'] );

    // batch
    $r = mcpElabora( '[{"jsonrpc":"2.0","id":1,"method":"ping"}]', $server );
    var_dump( $r['error']['code'] );

    // senza jsonrpc
    $r = mcpElabora( '{"id":5,"method":"ping"}', $server );
    var_dump( $r['error']['code'] );
    var_dump( $r['id'] );

    // metodo sconosciuto
    $r = mcpElabora( '{"jsonrpc":"2.0","id":6,"method":"sampling/createMessage"}', $server );
    var_dump( $r['error']['code'] );
