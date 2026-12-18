<?php

    /**
     * libreria di supporto per il server MCP
     *
     * Questa libreria collega il protocollo, che parla _src/_lib/_mcp.tools.php, al framework: compone la descrizione
     * del server a partire dalla configurazione ( _src/_config/_500.mcp.php ), esegue i tool e legge le risorse.
     *
     * tool
     * ====
     * Un tool ha due parti, come una pagina e la sua macro:
     *
     * - la dichiarazione, in $cf['mcp']['tools'][ <nome> ], con la descrizione per il modello e lo schema JSON degli
     *   argomenti ( _src/_config/_500.mcp.php );
     * - l'esecuzione, nel file _src/_inc/_mcp/_<nome>.php ( o nel suo corrispondente custom src/inc/mcp/<nome>.php ),
     *   che mcpEsegui() include con gli argomenti in $argomenti e da cui si aspetta il risultato in $risultato. Se il
     *   tool fallisce lancia un'eccezione col messaggio da mostrare al modello.
     *
     * I tool leggono con la controller(), quindi con i permessi dell'account che chiama: il server non vede niente
     * che quell'account non veda dall'interfaccia.
     *
     * risorse
     * =======
     * Le risorse sono i capitoli del manuale sviluppatore dello standard ( _usr/_docs/_read/*.md ), che è comunque
     * pubblico ( /_manual/ ), con uri glisweb://manuale/<capitolo>. Il manuale di progetto no: sta dietro Basic auth
     * e lo si espone solo dopo averlo deciso ( fase 4 della roadmap ).
     *
     * funzioni
     * ========
     *
     * funzione                     | descrizione
     * -----------------------------|---------------------------------------------------------------------------
     * mcpServer()                  | compone la descrizione del server per mcpElabora()
     * mcpEsegui()                  | esegue un tool
     * mcpLeggi()                   | legge una risorsa
     * mcpEntita()                  | verifica che un'entità sia esposta
     * mcpColonne()                 | elenca le colonne leggibili di un'entità
     *
     * dipendenze
     * ==========
     * _mcp.tools.php, _controller.tools.php, _mysql.tools.php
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

    /**
     * compone la descrizione del server per mcpElabora()
     *
     * @return      array                       la descrizione del server
     *
     */
    function mcpServer() {

        // namespace globale
        global $cf;

        // capitoli del manuale sviluppatore
        $risorse = array();
        foreach( glob( DIR_USR_DOCS . '_read/*.md' ) as $f ) {
            $titolo = trim( ltrim( (string) strtok( (string) file_get_contents( $f ), "\n" ), '# ' ) );
            $risorse[ 'glisweb://manuale/' . basename( $f, '.md' ) ] = array(
                'name'          => basename( $f, '.md' ),
                'description'   => $titolo,
                'mimeType'      => 'text/markdown'
            );
        }

        return array(
            'nome'          => 'glisweb',
            'versione'      => trim( (string) @file_get_contents( DIR_BASE . '_etc/_current.release' ) ),
            'istruzioni'    => 'Server MCP di un deploy del framework glisweb ( ' . $cf['site']['url'] . ' ). '
                             . 'I tool leggono i dati con i permessi dell\'account del token; le risorse sono i '
                             . 'capitoli del manuale sviluppatore del framework.',
            'tools'         => $cf['mcp']['tools'],
            'risorse'       => $risorse,
            'esegui'        => 'mcpEsegui',
            'leggi'         => 'mcpLeggi'
        );

    }

    /**
     * esegue un tool
     *
     * Include il file del tool con gli argomenti in $argomenti e restituisce come testo JSON quello che il file ha
     * messo in $risultato.
     *
     * @param       string      $nome           il nome del tool, già verificato da mcpElabora()
     * @param       array       $argomenti      gli argomenti
     *
     * @return      array                       il risultato del tool
     *
     */
    function mcpEsegui( $nome, $argomenti ) {

        // namespace globale
        global $cf;

        // file del tool, con il suo corrispondente custom
        $f = DIR_SRC_INC_MCP . '_' . $nome . '.php';
        if( file_exists( path2custom( $f ) ) ) {
            $f = path2custom( $f );
        }

        // tool dichiarato ma senza file
        if( ! file_exists( $f ) ) {
            throw new Exception( 'il tool ' . $nome . ' non ha un file di esecuzione' );
        }

        // esecuzione
        $risultato = NULL;
        require $f;

        return mcpTesto( json_encode( $risultato, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) );

    }

    /**
     * legge una risorsa
     *
     * @param       string      $uri            l'uri della risorsa, già verificato da mcpElabora() sull'elenco
     *
     * @return      string                      il testo della risorsa
     *
     */
    function mcpLeggi( $uri ) {

        // NOTA il nome del capitolo viene dall'elenco di mcpServer(), quindi è un file che esiste in _read/
        return file_get_contents( DIR_USR_DOCS . '_read/' . basename( substr( $uri, strlen( 'glisweb://manuale/' ) ) ) . '.md' );

    }

    /**
     * verifica che un'entità sia esposta
     *
     * @param       mixed       $t              il nome dell'entità chiesto dal modello
     *
     * @return      string                      il nome dell'entità
     *
     */
    function mcpEntita( $t ) {

        // namespace globale
        global $cf;

        if( ! is_string( $t ) || ! in_array( $t, $cf['mcp']['entita'], true ) ) {
            throw new Exception( 'entità non esposta dal server MCP; l\'elenco lo dà il tool entita' );
        }

        return $t;

    }

    /**
     * elenca le colonne leggibili di un'entità
     *
     * Le colonne sono quelle della vista che la controller() interroga ( la statica se c'è ). I tool accettano
     * come campo di filtro o di ordinamento solo un nome di questo elenco: la controller() scrive i nomi dei campi
     * nella query così come li riceve.
     *
     * @param       string      $t              il nome dell'entità, già verificato con mcpEntita()
     *
     * @return      array                       i nomi delle colonne
     *
     */
    function mcpColonne( $t ) {

        // namespace globale
        global $cf;

        return mysqlSelectCachedColumn(
            $cf['memcache']['connection'],
            'COLUMN_NAME',
            $cf['mysql']['connection'],
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = database() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            array( array( 's' => $t . getStaticViewExtension( $cf['memcache']['connection'], $cf['mysql']['connection'], $t ) ) )
        );

    }
