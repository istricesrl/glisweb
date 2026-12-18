<?php

    /**
     * server MCP ( Model Context Protocol )
     *
     * introduzione
     * ============
     * Questo runlevel integra la configurazione del server MCP letta dai file Json/Yaml ( vedi _500.mcp.php ) e
     * collega il profilo dell'ambiente corrente.
     *
     * server acceso per i test
     * ------------------------
     * Il test del server ( _usr/_test/_tests/backend/mcpCest.php ) crea il file var/test/mcp.on, e finché c'è il
     * server è acceso anche dove la configurazione lo tiene spento. Come per var/test/recaptcha.off
     * ( _115.google.php ) non vale in produzione e il file scade dopo un'ora, così un test interrotto non lascia il
     * server acceso.
     *
     */

    /**
     * integrazione della configurazione da file Json/Yaml
     * ===================================================
     *
     *
     */

    // configurazione extra
    // NOTA le entità del progetto si aggiungono a quelle dello standard: array_replace_recursive() sostituirebbe
    // le prime posizioni dell'elenco invece di accodare
    if( isset( $cx['mcp'] ) ) {
        $mcpEntita = $cf['mcp']['entita'];
        $cf['mcp'] = array_replace_recursive( $cf['mcp'], $cx['mcp'] );
        if( isset( $cx['mcp']['entita'] ) && is_array( $cx['mcp']['entita'] ) ) {
            $cf['mcp']['entita'] = array_values( array_unique( array_merge( $mcpEntita, $cx['mcp']['entita'] ) ) );
        }
    }

    /**
     * collegamento di $ct a $cf tramite puntatore
     * ===========================================
     *
     *
     */

    // collegamento all'array $ct
    $ct['mcp']                          = &$cf['mcp'];

    /**
     * collegamento scorciatoie
     * ========================
     *
     *
     */

    // link al profilo corrente
    $cf['mcp']['profile']               = &$cf['mcp']['profiles'][ SITE_STATUS ];

    /**
     * server acceso per i test
     * ========================
     *
     *
     */

    // server acceso durante il test
    if( substr( SITE_STATUS, 0, strlen( PRODUCTION ) ) != PRODUCTION && file_exists( DIR_VAR . 'test/mcp.on' ) && filemtime( DIR_VAR . 'test/mcp.on' ) > time() - 3600 ) {
        $cf['mcp']['profile']['attivo'] = true;
    }
