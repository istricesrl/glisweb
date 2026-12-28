<?php

    /**
     * tool MCP elenco
     *
     * legge le righe di un'entità esposta con la controller(), quindi con i permessi dell'account che chiama; viene
     * incluso da mcpEsegui() ( _src/_lib/_mcp.utils.php ) con gli argomenti in $argomenti
     *
     * I nomi dei campi di filtro e di ordinamento si accettano solo se sono colonne della vista, perché la
     * controller() li scrive nella query così come li riceve; i valori invece passano come parametri.
     *
     * @file
     *
     */

    // entità
    $t = mcpEntita( ( isset( $argomenti['entita'] ) ) ? $argomenti['entita'] : NULL );

    // colonne leggibili
    $colonne = mcpColonne( $t );

    // paginazione
    $pagina = ( isset( $argomenti['pagina'] ) ) ? max( 0, (int) $argomenti['pagina'] ) : 0;
    $righe = ( isset( $argomenti['righe'] ) ) ? min( $cf['mcp']['righe'], max( 1, (int) $argomenti['righe'] ) ) : $cf['mcp']['righe'];

    // informazioni per la controller()
    $i = array( '__pager__' => array( 'page' => $pagina, 'rows' => $righe ) );

    // ricerca libera
    if( ! empty( $argomenti['cerca'] ) && is_string( $argomenti['cerca'] ) ) {
        $i['__search__'] = $argomenti['cerca'];
    }

    // filtri
    if( ! empty( $argomenti['filtri'] ) ) {

        if( ! is_array( $argomenti['filtri'] ) ) {
            throw new Exception( 'filtri deve essere un oggetto campo => valore' );
        }

        foreach( $argomenti['filtri'] as $campo => $valore ) {

            if( ! in_array( $campo, $colonne, true ) ) {
                throw new Exception( 'il campo ' . $campo . ' non esiste in ' . $t . '; i campi li dà il tool entita' );
            }

            if( ! is_array( $valore ) ) {
                $valore = array( 'EQ' => $valore );
            }

            foreach( $valore as $operatore => $v ) {
                if( ! in_array( $operatore, array( 'EQ', 'LK', 'GT', 'GE', 'LT', 'LE', 'NN', 'NL' ), true ) || ! is_scalar( $v ) ) {
                    throw new Exception( 'filtro non valido sul campo ' . $campo );
                }
                $i['__filters__'][ $campo ][ $operatore ] = (string) $v;
            }

        }

    }

    // ordinamento
    if( ! empty( $argomenti['ordina'] ) ) {
        if( ! in_array( $argomenti['ordina'], $colonne, true ) ) {
            throw new Exception( 'il campo ' . $argomenti['ordina'] . ' non esiste in ' . $t . '; i campi li dà il tool entita' );
        }
        $i['__sort__'] = array( $argomenti['ordina'] => ( isset( $argomenti['verso'] ) && $argomenti['verso'] === 'DESC' ) ? 'DESC' : 'ASC' );
    }

    // lettura
    $d = $e = array();
    $stato = controller( $cf['mysql']['connection'], $cf['memcache']['connection'], $d, $t, METHOD_GET, NULL, $e, $i );

    // lettura rifiutata
    if( $stato != 200 ) {
        throw new Exception( 'lettura di ' . $t . ' rifiutata ( stato ' . $stato . ' ): l\'account non ha i permessi' );
    }

    // risultato
    $risultato = array(
        'entita'    => $t,
        'pagina'    => $pagina,
        'righe'     => $righe,
        'totale'    => ( isset( $i['__pager__']['total'] ) ) ? (int) $i['__pager__']['total'] : count( $d ),
        'pagine'    => ( isset( $i['__pager__']['pages'] ) ) ? (int) $i['__pager__']['pages'] : 1,
        'dati'      => array_values( $d )
    );
