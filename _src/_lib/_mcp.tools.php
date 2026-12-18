<?php

    /**
     * libreria per il server MCP ( Model Context Protocol )
     *
     * Questa libreria contiene le funzioni che parlano il protocollo MCP: leggono una richiesta JSON-RPC 2.0, la
     * smistano sul metodo giusto e compongono la risposta. Non sa niente del framework: i tool e le risorse che il
     * server espone, e il modo di eseguirli, glieli passa il chiamante ( _src/_api/_mcp.php ), così le funzioni si
     * provano senza database e senza login ( _usr/_examples/_lib/_mcp.tools/ ).
     *
     * introduzione
     * ============
     * MCP è il protocollo con cui un client di intelligenza artificiale ( Claude Code, Claude Desktop, altri ) scopre
     * e chiama gli strumenti di un server. Il trasporto scelto è lo Streamable HTTP nella sua forma più semplice: una
     * POST per messaggio, un oggetto JSON-RPC nel corpo, la risposta in JSON nel corpo della risposta, niente SSE e
     * niente sessione ( il server è senza stato, l'utente lo dice il token a ogni richiesta ).
     *
     * I metodi gestiti sono:
     *
     * metodo                       | cosa fa
     * -----------------------------|---------------------------------------------------------------------------
     * initialize                   | stretta di mano: versione del protocollo, capacità, nome del server
     * notifications/initialized    | notifica del client, non ha risposta
     * ping                         | risponde con un risultato vuoto
     * tools/list                   | elenca i tool
     * tools/call                   | esegue un tool
     * resources/list               | elenca le risorse
     * resources/read               | legge una risorsa
     *
     * Le notifiche ( messaggi senza id ) non hanno risposta, e mcpElabora() restituisce NULL. I batch JSON-RPC ( un
     * array di messaggi ) sono stati tolti dalla versione 2025-06-18 del protocollo e qui si rifiutano.
     *
     * versione del protocollo
     * -----------------------
     * Il client propone la sua versione in initialize; se il server la conosce la ripete, altrimenti risponde con la
     * più recente che conosce e sta al client decidere se continuare. Le versioni conosciute sono in MCP_VERSIONI,
     * dalla più recente.
     *
     * errori
     * ------
     * Gli errori di protocollo ( JSON rotto, metodo sconosciuto, parametri sbagliati, tool o risorsa inesistente )
     * sono errori JSON-RPC; un tool che fallisce mentre lavora, invece, risponde con un risultato normale che porta
     * isError a true, perché il protocollo vuole che il modello veda l'errore e possa correggersi.
     *
     * costanti
     * ========
     *
     * costante                     | descrizione
     * -----------------------------|---------------------------------------------------------------------------
     * MCP_VERSIONI                 | le versioni del protocollo conosciute, dalla più recente
     * MCP_ERRORE_PARSE             | -32700, il corpo non è JSON
     * MCP_ERRORE_RICHIESTA         | -32600, il JSON non è una richiesta JSON-RPC valida
     * MCP_ERRORE_METODO            | -32601, metodo sconosciuto
     * MCP_ERRORE_PARAMETRI         | -32602, parametri mancanti o sbagliati, tool sconosciuto
     * MCP_ERRORE_INTERNO           | -32603, errore del server
     * MCP_ERRORE_RISORSA           | -32002, risorsa inesistente
     *
     * funzioni
     * ========
     *
     * funzione                     | descrizione
     * -----------------------------|---------------------------------------------------------------------------
     * mcpElabora()                 | elabora un messaggio JSON-RPC e restituisce la risposta
     * mcpVersione()                | sceglie la versione del protocollo da usare
     * mcpRisultato()               | compone una risposta di successo
     * mcpErrore()                  | compone una risposta di errore
     * mcpTesto()                   | compone il risultato di un tool fatto di un testo
     * mcpJson()                    | codifica una risposta in JSON
     *
     * dipendenze
     * ==========
     * Questa libreria non dipende da altre librerie.
     *
     * changelog
     * =========
     *
     * data             | autore               | descrizione
     * -----------------|----------------------|---------------------------------------------------------------
     * 2026-12-18       | Fabio Mosti          | prima versione, fase 1 della roadmap ( MCP-ROADMAP.md )
     *
     * licenza
     * =======
     * Questa libreria fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed è distribuita
     * sotto licenza Open Source. Fare riferimento alla pagina GitHub del progetto per i dettagli.
     *
     */

    // versioni del protocollo conosciute, dalla più recente
    define( 'MCP_VERSIONI'                  , array( '2025-11-25', '2025-06-18', '2025-03-26' ) );

    // codici di errore JSON-RPC e MCP
    define( 'MCP_ERRORE_PARSE'              , -32700 );
    define( 'MCP_ERRORE_RICHIESTA'          , -32600 );
    define( 'MCP_ERRORE_METODO'             , -32601 );
    define( 'MCP_ERRORE_PARAMETRI'          , -32602 );
    define( 'MCP_ERRORE_INTERNO'            , -32603 );
    define( 'MCP_ERRORE_RISORSA'            , -32002 );

    /**
     * elabora un messaggio JSON-RPC e restituisce la risposta
     *
     * Il server è descritto da un array con queste chiavi:
     *
     * chiave           | contenuto
     * -----------------|------------------------------------------------------------------------------------
     * nome             | il nome del server, restituito in initialize
     * versione         | la versione del server
     * istruzioni       | testo per il modello, restituito in initialize ( facoltativo )
     * tools            | i tool, nome => array( description, inputSchema ), nell'ordine in cui elencarli
     * risorse          | le risorse, uri => array( name, description, mimeType )
     * esegui           | callable( $nome, $argomenti ) che esegue un tool e restituisce il suo risultato
     * leggi            | callable( $uri ) che restituisce il testo di una risorsa
     *
     * La funzione chiamata da esegui restituisce un risultato già composto ( p.es. con mcpTesto() ) e, se il tool
     * fallisce, lancia un'eccezione: il messaggio dell'eccezione arriva al modello con isError a true.
     *
     * In $traccia la funzione scrive il metodo elaborato e, per tools/call, il nome del tool: servono al chiamante
     * per il log, che non deve contenere i dati.
     *
     * @param       string      $corpo          il corpo della richiesta HTTP
     * @param       array       $server         la descrizione del server, vedi sopra
     * @param       array       $traccia        metodo e tool elaborati, per il log
     *
     * @return      array|NULL                  la risposta JSON-RPC, NULL per una notifica
     *
     */
    function mcpElabora( $corpo, $server, &$traccia = array() ) {

        // decodifica del messaggio
        $m = json_decode( $corpo, true );

        // il corpo non è JSON
        if( ! is_array( $m ) ) {
            return mcpErrore( NULL, MCP_ERRORE_PARSE, 'il corpo della richiesta non è JSON valido' );
        }

        // batch, tolti dal protocollo dalla versione 2025-06-18
        if( array_keys( $m ) === range( 0, count( $m ) - 1 ) ) {
            return mcpErrore( NULL, MCP_ERRORE_RICHIESTA, 'i batch JSON-RPC non sono supportati' );
        }

        // id della richiesta ( assente per le notifiche )
        $id = ( array_key_exists( 'id', $m ) ) ? $m['id'] : NULL;

        // richiesta non valida
        if( ! isset( $m['jsonrpc'] ) || $m['jsonrpc'] !== '2.0' || ! isset( $m['method'] ) || ! is_string( $m['method'] ) ) {
            return mcpErrore( $id, MCP_ERRORE_RICHIESTA, 'richiesta JSON-RPC 2.0 non valida' );
        }

        // parametri
        $p = ( isset( $m['params'] ) && is_array( $m['params'] ) ) ? $m['params'] : array();

        // traccia per il log
        $traccia['metodo'] = $m['method'];

        // notifiche: nessuna risposta, qualunque sia il metodo
        if( ! array_key_exists( 'id', $m ) ) {
            return NULL;
        }

        // smistamento sul metodo
        switch( $m['method'] ) {

            case 'initialize':

                $r = array(
                    'protocolVersion'   => mcpVersione( ( isset( $p['protocolVersion'] ) ) ? $p['protocolVersion'] : NULL ),
                    'capabilities'      => array(
                        'tools'             => (object) array(),
                        'resources'         => (object) array()
                    ),
                    'serverInfo'        => array(
                        'name'              => $server['nome'],
                        'version'           => $server['versione']
                    )
                );

                if( ! empty( $server['istruzioni'] ) ) {
                    $r['instructions'] = $server['istruzioni'];
                }

                return mcpRisultato( $id, $r );

            case 'ping':

                return mcpRisultato( $id, (object) array() );

            case 'tools/list':

                $tools = array();
                foreach( $server['tools'] as $nome => $tool ) {
                    $tools[] = array(
                        'name'          => $nome,
                        'description'   => $tool['description'],
                        'inputSchema'   => $tool['inputSchema']
                    );
                }

                return mcpRisultato( $id, array( 'tools' => $tools ) );

            case 'tools/call':

                // tool richiesto
                if( ! isset( $p['name'] ) || ! is_string( $p['name'] ) || ! isset( $server['tools'][ $p['name'] ] ) ) {
                    return mcpErrore( $id, MCP_ERRORE_PARAMETRI, 'tool sconosciuto' );
                }

                // traccia per il log
                $traccia['tool'] = $p['name'];

                // argomenti
                $a = ( isset( $p['arguments'] ) && is_array( $p['arguments'] ) ) ? $p['arguments'] : array();

                // esecuzione
                // NOTA un tool che fallisce mentre lavora non è un errore di protocollo: il modello deve vedere il
                // messaggio per potersi correggere, quindi arriva come risultato con isError
                try {
                    return mcpRisultato( $id, call_user_func( $server['esegui'], $p['name'], $a ) );
                } catch( Exception $e ) {
                    return mcpRisultato( $id, mcpTesto( $e->getMessage(), true ) );
                }

            case 'resources/list':

                $risorse = array();
                foreach( $server['risorse'] as $uri => $risorsa ) {
                    $risorse[] = array_merge( array( 'uri' => $uri ), $risorsa );
                }

                return mcpRisultato( $id, array( 'resources' => $risorse ) );

            case 'resources/read':

                // risorsa richiesta
                // NOTA si leggono solo le risorse elencate: l'uri non diventa mai un percorso senza passare di qui
                if( ! isset( $p['uri'] ) || ! is_string( $p['uri'] ) || ! isset( $server['risorse'][ $p['uri'] ] ) ) {
                    return mcpErrore( $id, MCP_ERRORE_RISORSA, 'risorsa inesistente' );
                }

                return mcpRisultato( $id, array(
                    'contents' => array(
                        array(
                            'uri'       => $p['uri'],
                            'mimeType'  => $server['risorse'][ $p['uri'] ]['mimeType'],
                            'text'      => (string) call_user_func( $server['leggi'], $p['uri'] )
                        )
                    )
                ) );

            default:

                return mcpErrore( $id, MCP_ERRORE_METODO, 'metodo sconosciuto: ' . $m['method'] );

        }

    }

    /**
     * sceglie la versione del protocollo da usare
     *
     * Se il client propone una versione conosciuta la si usa, altrimenti si risponde con la più recente.
     *
     * @param       string      $v              la versione proposta dal client
     *
     * @return      string                      la versione da usare
     *
     */
    function mcpVersione( $v = NULL ) {

        return ( in_array( $v, MCP_VERSIONI, true ) ) ? $v : MCP_VERSIONI[0];

    }

    /**
     * compone una risposta di successo
     *
     * @param       mixed       $id             l'id della richiesta
     * @param       mixed       $r              il risultato
     *
     * @return      array                       la risposta JSON-RPC
     *
     */
    function mcpRisultato( $id, $r ) {

        return array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $r );

    }

    /**
     * compone una risposta di errore
     *
     * @param       mixed       $id             l'id della richiesta, NULL se non si è potuto leggere
     * @param       int         $c              il codice di errore ( le costanti MCP_ERRORE_* )
     * @param       string      $m              il messaggio
     *
     * @return      array                       la risposta JSON-RPC
     *
     */
    function mcpErrore( $id, $c, $m ) {

        return array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $c, 'message' => $m ) );

    }

    /**
     * compone il risultato di un tool fatto di un testo
     *
     * I tool di lettura restituiscono i dati come JSON in un blocco di testo, che è la forma che tutti i client
     * capiscono.
     *
     * @param       string      $t              il testo
     * @param       bool        $errore         true se il tool è fallito
     *
     * @return      array                       il risultato del tool
     *
     */
    function mcpTesto( $t, $errore = false ) {

        return array( 'content' => array( array( 'type' => 'text', 'text' => (string) $t ) ), 'isError' => $errore );

    }

    /**
     * codifica una risposta in JSON
     *
     * Le barre e i caratteri accentati restano leggibili; un valore che non si codifica ( p.es. una stringa non
     * UTF-8 ) diventa una risposta di errore interno invece di un corpo vuoto.
     *
     * @param       array       $r              la risposta
     *
     * @return      string                      il JSON
     *
     */
    function mcpJson( $r ) {

        $j = json_encode( $r, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

        if( $j === false ) {
            $j = json_encode( mcpErrore( ( isset( $r['id'] ) ) ? $r['id'] : NULL, MCP_ERRORE_INTERNO, 'risposta non codificabile: ' . json_last_error_msg() ) );
        }

        return $j;

    }
