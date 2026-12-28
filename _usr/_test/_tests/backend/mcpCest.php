<?php

    /**
     * test del server MCP del nucleo
     *
     * verifica _src/_api/_mcp.php ( api/mcp ): un anonimo non entra, un account senza ACCESSO_MCP nemmeno, una GET non è accettata, la stretta di mano e
     * l'elenco dei tool rispondono, i tool di lettura leggono le entità esposte e rifiutano le altre, un nome di campo
     * ostile non arriva alla query, le risorse sono i capitoli del manuale e non altro
     *
     * il server è spento per default: per la durata di ogni test lo accende il file var/test/mcp.on, che
     * _src/_config/_505.mcp.php legge fuori produzione ( come var/test/recaptcha.off ); le richieste partono da
     * restCall(), col JWT dell'account di test nell'header Authorization
     *
     */

    class mcpCest {

        // server acceso per la durata del test
        public function _before( BackendTester $I ) {
            touch( DIR_VAR . 'test/mcp.on' );
        }

        public function _after( BackendTester $I ) {
            if( file_exists( DIR_VAR . 'test/mcp.on' ) ) {
                unlink( DIR_VAR . 'test/mcp.on' );
            }
        }

        // manda un messaggio JSON-RPC ( o una richiesta col metodo dato ) e restituisce lo status HTTP
        private function chiama( $jwt, &$raw, $messaggio = NULL, $metodo = METHOD_POST ) {

            global $cf;

            $status = NULL;
            $error = NULL;
            $raw = NULL;

            restCall(
                rtrim( $cf['site']['url'], '/' ) . '/api/mcp',
                $metodo,
                $messaggio,
                MIME_APPLICATION_JSON,
                MIME_APPLICATION_JSON,
                $status,
                $jwt ? array( 'Authorization' => 'Bearer ' . $jwt ) : array(),
                NULL,
                NULL,
                $error,
                NULL,
                CURLAUTH_BASIC,
                $raw
            );

            return (int) $status;

        }

        // chiama un tool col JWT di roots e restituisce il risultato del tool; con $ostile un 403 vale come rifiuto,
        // perché dove c'è il Core Rule Set ModSecurity ferma il payload prima dell'endpoint ( come in htaccessCest )
        private function tool( BackendTester $I, $nome, $argomenti, $ostile = false ) {

            $jwt = $I->grabTestAccount( 'roots' )['jwt'];

            $status = $this->chiama( $jwt, $raw, array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => array( 'name' => $nome, 'arguments' => $argomenti ) ) );
            if( $ostile && $status == 403 ) {
                return array( 'isError' => true, 'content' => array( array( 'text' => 'fermato prima dell\'endpoint' ) ) );
            }
            $I->assertEquals( 200, $status, 'tools/call ' . $nome . ' risponde ' . $status );
            $I->assertDoesNotMatchRegularExpression( '/SQL syntax|mysqli?_|You have an error|Warning:|Fatal error|Stack trace/i', (string) $raw, 'tools/call ' . $nome . ' fa uscire un errore interno: ' . substr( (string) $raw, 0, 200 ) );

            $r = json_decode( $raw, true );
            $I->assertArrayHasKey( 'result', $r, 'tools/call ' . $nome . ' non ha un risultato: ' . substr( (string) $raw, 0, 200 ) );

            return $r['result'];

        }

        // mcp: un anonimo prende 401, un account senza privilegio 403, una GET 405, una notifica 202 senza corpo
        public function accessoEMetodi( BackendTester $I ) {

            $jwt = $I->grabTestAccount( 'roots' )['jwt'];

            $status = $this->chiama( NULL, $raw, array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list' ) );
            $I->assertEquals( 401, $status, 'un anonimo risponde ' . $status );
            $I->assertStringNotContainsString( 'elenco', (string) $raw, 'un anonimo vede i tool' );

            $senza = $I->grabTestAccount( 'users' )['jwt'];
            $status = $this->chiama( $senza, $raw, array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize' ) );
            $I->assertEquals( 403, $status, 'un account senza ACCESSO_MCP risponde ' . $status );
            $I->assertStringNotContainsString( 'glisweb', (string) $raw, 'un account senza ACCESSO_MCP vede la stretta di mano' );

            $status = $this->chiama( $jwt, $raw, NULL, METHOD_GET );
            $I->assertEquals( 405, $status, 'una GET risponde ' . $status );

            $status = $this->chiama( $jwt, $raw, array( 'jsonrpc' => '2.0', 'method' => 'notifications/initialized' ) );
            $I->assertEquals( 202, $status, 'una notifica risponde ' . $status );
            $I->assertEquals( '', trim( (string) $raw ), 'una notifica ha un corpo' );

        }

        // mcp: initialize risponde con versione e nome del server, tools/list coi tre tool di lettura
        public function strettaDiMano( BackendTester $I ) {

            $jwt = $I->grabTestAccount( 'roots' )['jwt'];

            $status = $this->chiama( $jwt, $raw, array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => array( 'protocolVersion' => '2025-06-18', 'capabilities' => array(), 'clientInfo' => array( 'name' => 'test', 'version' => '1' ) ) ) );
            $I->assertEquals( 200, $status, 'initialize risponde ' . $status );
            $r = json_decode( $raw, true );
            $I->assertEquals( '2025-06-18', $r['result']['protocolVersion'], 'la versione non e\' quella proposta' );
            $I->assertEquals( 'glisweb', $r['result']['serverInfo']['name'], 'il nome del server non e\' glisweb' );

            $status = $this->chiama( $jwt, $raw, array( 'jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list' ) );
            $I->assertEquals( 200, $status, 'tools/list risponde ' . $status );
            $nomi = array_column( json_decode( $raw, true )['result']['tools'], 'name' );
            foreach( array( 'entita', 'elenco', 'record' ) as $nome ) {
                $I->assertContains( $nome, $nomi, 'tools/list non elenca ' . $nome );
            }

        }

        // mcp: elenco legge i comuni a pagine col totale vero, record rilegge una riga per id
        public function letture( BackendTester $I ) {

            $totale = (int) $I->grabFromDatabase( 'SELECT count( * ) FROM comuni' );

            $r = $this->tool( $I, 'elenco', array( 'entita' => 'comuni', 'righe' => 5, 'ordina' => 'id' ) );
            $I->assertFalse( $r['isError'], 'elenco dei comuni fallisce: ' . $r['content'][0]['text'] );
            $elenco = json_decode( $r['content'][0]['text'], true );
            $I->assertEquals( $totale, $elenco['totale'], 'il totale non e\' quello del database' );
            $I->assertCount( min( 5, $totale ), $elenco['dati'], 'le righe non rispettano la pagina' );

            if( $totale > 0 ) {
                $id = $elenco['dati'][0]['id'];
                $r = $this->tool( $I, 'record', array( 'entita' => 'comuni', 'id' => $id ) );
                $I->assertFalse( $r['isError'], 'record del comune ' . $id . ' fallisce: ' . $r['content'][0]['text'] );
                $I->assertEquals( $id, json_decode( $r['content'][0]['text'], true )['id'], 'record non rilegge la riga chiesta' );
            }

            $r = $this->tool( $I, 'record', array( 'entita' => 'comuni', 'id' => 0 ) );
            $I->assertTrue( $r['isError'], 'record di una riga inesistente non fallisce' );

        }

        // mcp: un'entità non esposta e un campo ostile si rifiutano col messaggio, senza errori SQL
        public function rifiuti( BackendTester $I ) {

            $r = $this->tool( $I, 'elenco', array( 'entita' => 'account' ) );
            $I->assertTrue( $r['isError'], 'elenco legge un\'entita\' non esposta' );

            $ostili = array( 'id = 1 OR 1', 'id`', "nome' OR '1'='1", 'comuni.id; DROP TABLE comuni' );
            foreach( $ostili as $campo ) {
                $r = $this->tool( $I, 'elenco', array( 'entita' => 'comuni', 'filtri' => array( $campo => 1 ) ), true );
                $I->assertTrue( $r['isError'], 'il filtro sul campo ' . $campo . ' passa' );
                $r = $this->tool( $I, 'elenco', array( 'entita' => 'comuni', 'ordina' => $campo ), true );
                $I->assertTrue( $r['isError'], 'l\'ordinamento sul campo ' . $campo . ' passa' );
            }

        }

        // mcp: le risorse sono i capitoli del manuale, e un uri fuori elenco non si legge
        public function risorse( BackendTester $I ) {

            $jwt = $I->grabTestAccount( 'roots' )['jwt'];

            $status = $this->chiama( $jwt, $raw, array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'resources/list' ) );
            $I->assertEquals( 200, $status, 'resources/list risponde ' . $status );
            $uri = array_column( json_decode( $raw, true )['result']['resources'], 'uri' );
            $I->assertContains( 'glisweb://manuale/185.mcp', $uri, 'il capitolo del server MCP non e\' fra le risorse' );

            $status = $this->chiama( $jwt, $raw, array( 'jsonrpc' => '2.0', 'id' => 2, 'method' => 'resources/read', 'params' => array( 'uri' => 'glisweb://manuale/185.mcp' ) ) );
            $I->assertEquals( 200, $status, 'resources/read risponde ' . $status );
            $I->assertStringContainsString( 'MCP', json_decode( $raw, true )['result']['contents'][0]['text'], 'il capitolo letto non parla di MCP' );

            // NOTA il '../' lo può fermare ModSecurity ( 930110 ) prima dell'endpoint: anche quel 403 è un rifiuto
            $status = $this->chiama( $jwt, $raw, array( 'jsonrpc' => '2.0', 'id' => 3, 'method' => 'resources/read', 'params' => array( 'uri' => 'glisweb://manuale/../../../src/shadow' ) ) );
            if( $status != 403 ) {
                $I->assertEquals( -32002, json_decode( $raw, true )['error']['code'], 'un uri fuori elenco non da\' -32002' );
            }
            $I->assertStringNotContainsString( 'password', (string) $raw, 'un uri fuori elenco legge lo shadow' );

        }

    }
