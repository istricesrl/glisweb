<?php

    /**
     * tool MCP record
     *
     * legge una riga di un'entità esposta con la controller(), quindi con i permessi dell'account che chiama e con
     * le ACL di riga; viene incluso da mcpEsegui() ( _src/_lib/_mcp.utils.php ) con gli argomenti in $argomenti
     *
     * @file
     *
     */

    // entità
    $t = mcpEntita( ( isset( $argomenti['entita'] ) ) ? $argomenti['entita'] : NULL );

    // id
    if( ! isset( $argomenti['id'] ) || ! is_scalar( $argomenti['id'] ) || (string) $argomenti['id'] === '' ) {
        throw new Exception( 'manca l\'id della riga' );
    }

    // lettura, dalla vista come per GET api/<entita>/<id> ( _src/_api/_rest.php )
    $d = array( 'id' => (string) $argomenti['id'], '__forced_view__' => 1 );
    $e = $i = array();
    $stato = controller( $cf['mysql']['connection'], $cf['memcache']['connection'], $d, $t, METHOD_GET, NULL, $e, $i );

    // lettura rifiutata
    if( $stato != 200 ) {
        throw new Exception( 'lettura di ' . $t . ' rifiutata ( stato ' . $stato . ' ): l\'account non ha i permessi' );
    }

    // riga inesistente
    if( empty( $d['id'] ) ) {
        throw new Exception( 'nessuna riga di ' . $t . ' con id ' . $argomenti['id'] );
    }

    // risultato, senza le chiavi di servizio della controller()
    $risultato = array_filter( $d, function( $k ) { return substr( $k, 0, 2 ) !== '__'; }, ARRAY_FILTER_USE_KEY );
