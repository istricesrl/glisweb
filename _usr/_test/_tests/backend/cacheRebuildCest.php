<?php

    /**
     * test della ricostruzione della cache ( /task/memcache.clean e /task/cache.rebuild )
     *
     * scritto il 12/11/2026 insieme a _src/_api/_task/_cache.rebuild.php: fino a quel giorno memcache.clean chiedeva la
     * ricostruzione forzata prima di controllare i privilegi, e anche un anonimo respinto faceva ricostruire pagine e sitemap
     * ( 10-17 secondi a richiesta su utensilerialughese ); la ricostruzione poi andava persa, perché il task svuotava la
     * cache subito dopo, e la rifaceva il primo visitatore
     *
     * i test verificano che l'anonimo sia respinto subito, che cache.rebuild non parta senza un gettone valido e che lo
     * consumi, e che dopo memcache.clean il report dica la ricostruzione riuscita e l'albero delle pagine sia già in cache
     *
     * gli status HTTP il browser non li espone, quindi le richieste senza sessione passano da restCall()
     *
     */

    class cacheRebuildCest {

        // un anonimo è respinto da memcache.clean senza far partire la ricostruzione
        public function anonimoRespintoSubito( BackendTester $I ) {

            $inizio = microtime( true );
            $I->assertEquals( 403, $this->chiama( '/task/memcache.clean', $raw ) );
            $I->assertLessThan( 3, microtime( true ) - $inizio, 'il 403 all\'anonimo arriva dopo la ricostruzione' );

        }

        // cache.rebuild senza gettone, o con un gettone che non esiste, risponde 403 prima del framework
        public function rebuildSenzaGettone( BackendTester $I ) {

            $I->assertEquals( 403, $this->chiama( '/task/cache.rebuild', $raw ) );
            $I->assertEquals( 403, $this->chiama( '/task/cache.rebuild?t=' . str_repeat( '0', 32 ), $raw ) );
            // un gettone con dentro un percorso lo ferma già Apache ( 400 ), altrimenti lo ferma il controllo del formato
            $I->assertContains( $this->chiama( '/task/cache.rebuild?t=../../../_config', $raw ), array( 400, 403 ) );

        }

        // il gettone vale una volta sola
        public function gettoneUsaEGetta( BackendTester $I ) {

            $gettone = bin2hex( random_bytes( 16 ) );

            $I->assertTrue( checkFolder( DIR_VAR_SPOOL_REBUILD ) && touch( DIR_VAR_SPOOL_REBUILD . $gettone ) );

            $I->assertEquals( 200, $this->chiama( '/task/cache.rebuild?t=' . $gettone, $raw ), 'la prima chiamata col gettone non riesce: ' . $raw );
            $I->assertTrue( json_decode( $raw, true )['esito'] );
            $I->assertEquals( 403, $this->chiama( '/task/cache.rebuild?t=' . $gettone, $raw ), 'il gettone è stato accettato due volte' );

        }

        // dopo memcache.clean il report dice la ricostruzione riuscita e l'albero delle pagine è già in cache
        public function ricostruzioneRiportata( BackendTester $I ) {

            global $cf;

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/memcache.clean' );

            $status = json_decode( $I->executeJS( 'return document.body.innerText;' ), true );

            $I->assertTrue( $status['esito'], 'memcache.clean non riuscito: ' . json_encode( $status ) );
            $I->assertGreaterThan( 0, $status['siti'][ SITE_CURRENT ]['ricostruzione']['pagine'] );
            $I->assertTrue( $status['siti'][ SITE_CURRENT ]['ricostruzione']['scrittura'] );

            // la prima richiesta dopo la pulizia trova l'albero già pronto; da qui si vede solo se il motore è memcache, perché
            // l'APCU di Apache da riga di comando non si vede
            if( $status['siti'][ SITE_CURRENT ]['ricostruzione']['motore'] === 'memcache' ) {
                $I->assertNotFalse( cacheRead( CONTENTS_PAGES_KEY ), 'dopo la pulizia l\'albero delle pagine non è in cache' );
            }

        }

        // con ?deploy=1 il report c'è per ogni sito del deploy, e dice com'è andata la ricostruzione di ciascuno
        public function ricostruzioneDeploy( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/memcache.clean?deploy=1' );

            $status = json_decode( $I->executeJS( 'return document.body.innerText;' ), true );

            $I->assertEquals( 'deploy', $status['portata'] );
            $I->assertNotEmpty( $status['siti'] );

            // un sito che non si raggiunge ( p.es. un host che non è nel DNS ) non si ricostruisce, ma il task lo svuota da sé e
            // lo dice in riserva: il test fallisce solo se un sito non è stato né ricostruito né svuotato
            foreach( $status['siti'] as $id => $sito ) {
                $I->assertTrue( ! empty( $sito['ricostruzione']['esito'] ) || isset( $sito['riserva'] ), 'il sito ' . $id . ' ( ' . $sito['fqdn'] . ' ) non è stato né ricostruito né svuotato: ' . json_encode( $sito ) );
                if( empty( $sito['ricostruzione']['esito'] ) ) {
                    $I->assertFalse( $status['esito'], 'un sito non ricostruito e l\'esito complessivo è positivo' );
                }
            }

        }

        // dal 23/12/2026 l'albero delle pagine si censura e si ordina una volta sola, prima di scriverlo in cache ( _330.pages.php ),
        // e _pages.php lo stacca da $ct prima di censurare il resto: in cache dev'essere già ordinato, e i template devono ancora
        // trovarlo, perché le schede di un form leggono pages[ t ].path
        public function alberoInCacheOrdinatoERaggiungibile( BackendTester $I ) {

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/memcache.clean' );

            $status = json_decode( $I->executeJS( 'return document.body.innerText;' ), true );
            $I->assertTrue( $status['esito'], 'memcache.clean non riuscito: ' . json_encode( $status ) );

            // l'APCU di Apache da riga di comando non si vede, come sopra
            if( $status['siti'][ SITE_CURRENT ]['ricostruzione']['motore'] === 'memcache' ) {
                $pagine = cacheRead( CONTENTS_PAGES_KEY );
                $I->assertNotEmpty( $pagine, 'dopo la pulizia l\'albero delle pagine non è in cache' );
                $chiavi = array_keys( $pagine );
                $ordinate = $chiavi;
                sort( $ordinate, SORT_STRING );
                $I->assertEquals( $ordinate, array_map( 'strval', $chiavi ), 'l\'albero delle pagine in cache non è ordinato' );
                $prima = reset( $pagine );
                $campi = array_keys( $prima );
                ksort( $prima );
                $I->assertEquals( array_keys( $prima ), $campi, 'i campi di una pagina in cache non sono ordinati' );
            }

            // le schede del form hanno il link alla pagina, che viene da $ct['pages']
            $I->amOnPageId( 'anagrafica.form' );
            $href = $I->executeJS( 'var a = document.querySelector( "ul.nav-tabs a.nav-link.active" ); return a ? a.getAttribute( "href" ) : null;' );
            $I->assertNotEmpty( $href, 'la scheda attiva del form non ha il link: $ct[\'pages\'] non arriva al template' );

        }

        // dal 23/12/2026 cache.rebuild svuota la cache tenendo le chiavi dell'albero appena riscritte sopra le vecchie ( build-then-swap ):
        // una chiave qualsiasi del sito sparisce, quelle dell'albero ( e dei moduli che le dichiarano ) ci sono e sono di questa pulizia
        public function svuotaTenendoAlbero( BackendTester $I ) {

            global $cf;

            // la chiave da togliere si vede solo se il motore è memcache, perché l'APCU di Apache da riga di comando non si vede
            $memcache = ( cacheEngine() === 'memcache' );
            if( $memcache ) {
                $I->assertTrue( cacheWrite( 'TEST-E2E-REBUILD', 'prova', 600 ) );
                memcacheWriteIndex( $cf['memcache']['connection'] );
            }

            $inizio = time();

            $I->amLoggedInAs( 'roots' );
            $I->amOnPage( '/task/memcache.clean' );

            $status = json_decode( $I->executeJS( 'return document.body.innerText;' ), true );
            $I->assertTrue( $status['esito'], 'memcache.clean non riuscito: ' . json_encode( $status ) );

            // le chiavi tenute sono quelle dell'albero, più quelle dei moduli attivi
            $tenute = $status['siti'][ SITE_CURRENT ]['ricostruzione']['tenute'];
            foreach( array( CONTENTS_PAGES_KEY, CONTENTS_TREE_KEY, CONTENTS_INDEX_KEY, CONTENTS_PAGES_CACHED, CONTENTS_PAGES_LOCK ) as $k ) {
                $I->assertContains( $k, $tenute, 'cache.rebuild non tiene ' . $k );
            }
            if( defined( 'NOTIZIE_INDEX_KEY' ) ) {
                $I->assertContains( NOTIZIE_INDEX_KEY, $tenute, 'cache.rebuild non tiene l\'indice delle notizie' );
            }

            if( $memcache ) {
                $I->assertFalse( cacheRead( 'TEST-E2E-REBUILD' ), 'la pulizia non ha tolto una chiave del sito' );
                $I->assertNotEmpty( cacheRead( CONTENTS_PAGES_KEY ), 'dopo la pulizia l\'albero delle pagine non è in cache' );
                $I->assertGreaterThanOrEqual( $inizio, cacheRead( CONTENTS_PAGES_CACHED ), 'l\'albero in cache non è di questa ricostruzione' );
                if( defined( 'NOTIZIE_INDEX_KEY' ) ) {
                    $I->assertNotFalse( cacheRead( NOTIZIE_INDEX_KEY ), 'dopo la pulizia l\'indice delle notizie non è in cache' );
                }
            }

        }

        /**
         * chiama un URL del sito senza sessione e ne restituisce lo status HTTP
         *
         * @param       string      $percorso       il percorso, a partire dalla radice del sito
         * @param       string      $raw            il corpo della risposta
         *
         * @return      int                         lo status HTTP
         *
         */
        protected function chiama( $percorso, &$raw ) {

            global $cf;

            $raw = NULL;
            $status = NULL;
            $headers = array();

            restCall( rtrim( $cf['site']['url'], '/' ) . $percorso, METHOD_GET, NULL, MIME_APPLICATION_JSON, MIME_TEXT_PLAIN, $status, array(), NULL, NULL, $error, NULL, CURLAUTH_BASIC, $raw, $headers, 120 );

            return (int) $status;

        }

    }
