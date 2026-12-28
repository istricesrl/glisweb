<?php

    /**
     * server MCP ( Model Context Protocol )
     *
     * Risponde a /api/mcp ( regola api/<nomeApi> del .htaccess ) col trasporto Streamable HTTP nella forma più
     * semplice: una POST per messaggio JSON-RPC, la risposta in JSON, niente SSE e niente sessione. Il protocollo lo
     * parla _src/_lib/_mcp.tools.php, i tool e le risorse li compone _src/_lib/_mcp.utils.php; la guida per collegare
     * un client è il capitolo _usr/_docs/_read/185.mcp.md.
     *
     * codici di risposta
     * ==================
     *
     * codice   | quando
     * ---------|-------------------------------------------------------------------------------------------------
     * 200      | risposta JSON-RPC, anche di errore ( gli errori di protocollo viaggiano nel corpo )
     * 202      | notifica accettata, corpo vuoto
     * 401      | nessun account: manca il token, o non è valido
     * 403      | l'account non ha il privilegio ACCESSO_MCP
     * 404      | server spento per l'ambiente corrente ( mcp.profiles.<ambiente>.attivo, _src/_config/_500.mcp.php )
     * 405      | metodo diverso da POST: senza SSE non c'è niente da dare a una GET
     *
     * autenticazione
     * ==============
     * L'account lo stabilisce _src/_config/_210.auth.php, come per le API REST: header Authorization: Bearer con un
     * token JWT, oppure header gliswebAuthKey con la chiave rilasciata da api/login. I tool lavorano con i permessi di
     * quell'account.
     *
     * Per entrare l'account deve avere il privilegio ACCESSO_MCP ( _src/_config/_200.auth.php ), che nello standard ha
     * solo roots. Per un client che lavora da solo il token adatto è quello del badge ( _src/_config/_210.auth.php ):
     * dura quanto il suo exp, vale solo per gli account con se_badge_login e il cambio della password lo revoca.
     *
     * log
     * ===
     * Ogni richiesta lascia nel log mcp il metodo, il tool e l'utente, mai gli argomenti né i dati restituiti.
     *
     * @file
     *
     */

    // inclusione del framework
    if( ! defined( 'DIR_BASE' ) ) {

        // runlevel da saltare, gli stessi delle API REST ( _src/_api/_rest.php )
        $cf['lvls']['skip'] = array(
            '130', '135', '140', '145', '190',
            '300', '310', '320', '330', '340', '345', '360', '365', '370', '375', '380', '385',
            '400', '420',
            '520', '525', '550', '555', '580', '585',
            '610', '615', '620', '625', '640', '645', '650', '655', '660', '665', '680', '685',
            '770', '775', '780',
            '920', '925', '950', '960', '980', '990'
        );

        // inclusione del framework
        if( ! defined( 'INCLUDE_SUBDIR' ) ) {
            require '../_config.php';
        } else {
            require INCLUDE_SUBDIR . '_config.php';
        }

    }

    // utente per il log
    $mcpUtente = ( isset( $_SESSION['account']['username'] ) ) ? $_SESSION['account']['username'] : NULL;

    // server spento
    if( empty( $cf['mcp']['profile']['attivo'] ) ) {

        http_response_code( 404 );

    // nessun account
    // NOTA prima del metodo: a un anonimo non si dice niente, nemmeno quali metodi accetta il server
    } elseif( empty( $mcpUtente ) ) {

        logger( 'richiesta senza account valido da ' . $_SERVER['REMOTE_ADDR'], 'mcp', LOG_WARNING );
        http_response_code( 401 );
        header( 'WWW-Authenticate: Bearer realm="mcp"' );

    // account senza il privilegio
    // NOTA anche qui prima del metodo: chi non può usare il server non ne vede nemmeno la stretta di mano
    } elseif( ! getPrivilege( 'ACCESSO_MCP' ) ) {

        logger( 'richiesta senza privilegio ACCESSO_MCP da ' . $mcpUtente, 'mcp', LOG_WARNING );
        http_response_code( 403 );

    // solo POST
    } elseif( $_SERVER['REQUEST_METHOD'] != METHOD_POST ) {

        http_response_code( 405 );
        header( 'Allow: POST' );

    } else {

        // elaborazione del messaggio
        $mcpTraccia = array();
        $mcpRisposta = mcpElabora( file_get_contents( 'php://input' ), mcpServer(), $mcpTraccia );

        // log, senza argomenti né dati
        logger(
            ( ( isset( $mcpTraccia['metodo'] ) ) ? $mcpTraccia['metodo'] : 'messaggio non valido' )
            . ( ( isset( $mcpTraccia['tool'] ) ) ? ' ' . $mcpTraccia['tool'] : '' )
            . ' per ' . $mcpUtente
            . ( ( isset( $mcpRisposta['error'] ) ) ? ' -> errore ' . $mcpRisposta['error']['code'] : '' )
            . ( ( ! empty( $mcpRisposta['result']['isError'] ) ) ? ' -> tool fallito' : '' ),
            'mcp'
        );

        // notifica: nessun corpo
        if( $mcpRisposta === NULL ) {
            http_response_code( 202 );
        } else {
            build( mcpJson( $mcpRisposta ), MIME_APPLICATION_JSON );
        }

    }
