<?php

    /**
     * file di configurazione delle cache
     *
     * il sistema dei profili
     * ======================
     * In questo file incontriamo per la prima volta il sistema dei profili in tutta la sua completezza. In generale il
     * framework adotta questo approccio ogni volta che le informazioni relative a determinati servizi cambiano a seconda
     * dello status (DEV/TEST/PROD) in cui si trova il deploy. Noterete che lo schema si ripete invariato per servizi
     * relativamente semplici (come la cache) fino a quelli più complessi come i database. Lo schema prevede sempre la
     * stessa sequenza di passi, anche se alcuni possono essere assenti in determinati contesti; la sequenza nel primo file è:
     *
     * -# dichiarazione dei server disponibili ($cf[\<servizio\>]['servers'])
     * -# dichiarazione dei profili per ogni status ($cf[\<servizio\>]['profiles'][\<status\>][...])
     * -# inizializzazione dell'array delle connessioni ($cf[\<servizio\>]['connections'])
     * -# applicazione della configurazione extra ($cx[\<servizio\>] su $cf[\<servizio\>])
     * -# collegamento di $ct ($cf[\<servizio\>] collegato a $ct[\<servizio\>])
     *
     * Nel secondo file, quello esecutivo, la sequenza è:
     *
     * -# collegamento del profilo corrente ($cf[\<servizio\>]['profile'] collegato a $cf[\<servizio\>]['profiles'][\<status\>])
     * -# collegamento della connessione corrente ($cf[\<servizio\>]['connection'] collegato a $cf[\<servizio\>]['connections'][0])
     * -# collegamento del server corrente ($cf[\<servizio\>]['server'] collegato a $cf[\<servizio\>]['servers'][0])
     *
     * La rigidità e la ripetitività di questo schema
     *
     * sistemi di cache
     * ================
     * Il framework supporta Memcache e Redis, oltre ad alcune cache su disco per velocizzare la rappresentazione
     * dei contenuti.
     *
     * Memcache
     * --------
     * Il framework utilizza Memcache per memorizzare i dati delle elaborazioni ( l'albero delle pagine, le query, gli
     * indici ); le funzioni di lettura e scrittura sono in _src/_lib/_memcache.utils.php. Si dichiarano i server
     * disponibili e, per ogni ambiente, quali usare: il runlevel 045 si collega a tutti quelli del profilo corrente e
     * prende come connessione di default il primo che risponde.
     *
     * chiave                       | dettagli
     * -----------------------------|-------------------------------------------------------------------------------
     * servers.<nome>.address       | l'indirizzo del server memcached
     * servers.<nome>.port          | la porta del server memcached ( di solito 11211 )
     * servers.<nome>.ttl           | la durata predefinita delle chiavi in secondi ( MEMCACHE_DEFAULT_TTL ); se
     *                              | manca vale 0, e le chiavi non scadono
     * profiles.<STATO>.servers     | l'elenco dei nomi dei server da usare nell'ambiente STATO
     *
     * I profili dello standard sono vuoti: senza server il framework lavora senza memcache. Lo si accende nella
     * configurazione del progetto, ad esempio in src/config.yaml:
     *
     * memcache:
     *   servers:
     *     default:
     *       address: "127.0.0.1"
     *       port: "11211"
     *   profiles:
     *     TEST:
     *       servers:
     *         - "default"
     *     PROD:
     *       servers:
     *         - "default"
     *
     * NOTA memcached non chiede credenziali, quindi per questa chiave non c'è niente da mettere in src/shadow.yaml; le
     * chiavi di siti diversi sullo stesso server sono tenute separate da MEMCACHE_UNIQUE_SEED ( vedi sotto ).
     *
     * Redis
     * -----
     * Il framework utilizza Redis per memorizzare i dati delle sessioni ( _050.session.php ) e, quando c'è, per le
     * informazioni di autenticazione dei runlevel 200; la connessione la apre _045.cache.php con Predis. Le chiavi sono le
     * stesse di memcache:
     *
     * chiave                       | dettagli
     * -----------------------------|-------------------------------------------------------------------------------
     * servers.<nome>.address       | l'indirizzo del server redis
     * servers.<nome>.port          | la porta del server redis ( di solito 6379 )
     * servers.<nome>.db            | il database redis da usare; se manca vale 0
     * servers.<nome>.ttl           | la durata predefinita delle chiavi in secondi ( REDIS_DEFAULT_TTL ); se manca
     *                              | vale 3600
     * profiles.<STATO>.servers     | l'elenco dei nomi dei server da usare nell'ambiente STATO
     *
     * I profili dello standard sono vuoti: senza server le sessioni restano a memcache o al file system. Lo si accende
     * nella configurazione del progetto, ad esempio in src/config.yaml:
     *
     * redis:
     *   servers:
     *     default:
     *       address: "127.0.0.1"
     *       port: "6379"
     *   profiles:
     *     DEV:
     *       servers:
     *         - "default"
     *     PROD:
     *       servers:
     *         - "default"
     *
     * Sul server conviene limitare la memoria e far scartare le chiavi meno usate, in redis.conf:
     *
     * maxmemory \<N\>gb
     * maxmemory-policy allkeys-lru
     *
     * NOTA la connessione non passa password, quindi per questa chiave non c'è niente da mettere in src/shadow.yaml e
     * il server redis deve ascoltare solo in locale; se la libreria Predis non è installata la connessione non si apre
     * e resta solo una riga di log.
     * 
     * 
     * 
     * APCU
     * ----
     * 
     * 
     * 
     * 
     * 
     * cache su disco
     * --------------
     * Il framework implementa un sistema nativo di caching su disco per memorizzare le pagine generate,
     * le query MySQL e altri dati di grandi dimensioni.
     * 
     * 
     * 
     * 
     * 
     * sistema di prevenzione delle collisioni di chiave
     * =================================================
     * 
     * 
     * 
     * MEMCACHE_UNIQUE_SEED e REDIS_UNIQUE_SEED
     * 
     * 
     *
     *
     * TODO implementare un sistema di compartimentazione più sicuro dell'unique seed, per lo meno in produzione
     * TODO documentare
     *
     *
     *
     */

    /**
     * dichiarazione delle costanti
     * ============================
     * 
     * 
     */

    // costanti per i blocchi di dati da salvare in cache
    define( 'CONTENTS_PAGES_DATA'               , 'CONTENTS_PAGES_DATA' );
    define( 'CONTENTS_PAGES_UPDATED'            , 'CONTENTS_PAGES_UPDATED' );
    define( 'CONTENTS_PAGES_CACHED'             , 'CONTENTS_PAGES_CACHED' );
    define( 'CONTENTS_INDEX_KEY'                , 'CONTENTS_INDEX_KEY' );
    define( 'CONTENTS_REVERSE_KEY'              , 'CONTENTS_REVERSE_KEY' );
    define( 'CONTENTS_TREE_KEY'                 , 'CONTENTS_TREE_KEY' );
    define( 'CONTENTS_PAGES_KEY'                , 'CONTENTS_PAGES_KEY' );
    define( 'CONTENTS_SHORTCUTS_KEY'            , 'SHORTCUTS_PAGES_KEY' );

    // lock della ricostruzione dell'albero delle pagine ( vedi _300.pages.php ): la chiave, quanto dura al massimo se chi
    // ricostruisce muore a metà, e quanti secondi aspetta chi trova la cache vuota prima di ricostruire da sé
    define( 'CONTENTS_PAGES_LOCK'               , 'CONTENTS_PAGES_LOCK' );
    define( 'CONTENTS_PAGES_LOCK_TTL'           , 600 );
    define( 'CONTENTS_PAGES_LOCK_WAIT'          , 60 );

    // chiavi che /task/cache.rebuild non cancella quando svuota la cache, perché il bootstrap le ha appena riscritte sopra
    // quelle vecchie ( vedi _src/_api/_task/_cache.rebuild.php ); il lock c'è perché può tenerlo un'altra richiesta. I moduli
    // che scrivono in cache una parte dell'albero aggiungono qui le loro chiavi nel proprio _040.cache.php ( p.es. _3100.notizie )
    $cf['cache']['rebuild']['keys'] = array(
        CONTENTS_PAGES_UPDATED,
        CONTENTS_PAGES_CACHED,
        CONTENTS_INDEX_KEY,
        CONTENTS_REVERSE_KEY,
        CONTENTS_TREE_KEY,
        CONTENTS_PAGES_KEY,
        CONTENTS_SHORTCUTS_KEY,
        CONTENTS_PAGES_LOCK
    );

    /**
     * sezione memcache
     * ================
     * 
     * 
     */

    // stringa di unicità per sito
    define( 'MEMCACHE_UNIQUE_SEED'              , strtoupper( str_replace( '.', '_', $cf['site']['fqdn'] . '_' . $cf['sites']['1']['domains'][ SITE_STATUS ] . '_' ) ) );

    // server memcache disponibili
    $cf['memcache']['servers']                  = array();

    // profili di funzionamento del sistema memcache
    $cf['memcache']['profiles'][ DEVELOPEMENT ] =
    $cf['memcache']['profiles'][ TESTING ]      =
    $cf['memcache']['profiles'][ PRODUCTION ]   = array();

    // connessioni disponibili
    $cf['memcache']['connections']              = array();

    /**
     * sezione redis
     * =============
     * 
     * 
     */

    // stringa di unicità per sito
    define( 'REDIS_UNIQUE_SEED'                 , strtoupper( str_replace( '.', '_', $cf['site']['fqdn'] ) . '_' ) );
    define( 'REDIS_MULTISITE_SEED'              , strtoupper( str_replace( '.', '_', $cf['sites']['1']['domains'][ SITE_STATUS ] ) ) );

    // server redis disponibili
    $cf['redis']['servers']                     = array();

    // profili di funzionamento del sistema redis
    $cf['redis']['profiles'][ DEVELOPEMENT ]    =
    $cf['redis']['profiles'][ TESTING ]         =
    $cf['redis']['profiles'][ PRODUCTION ]      = array();

    // connessioni disponibili
    $cf['redis']['connections']                 = array();

    /**
     * sezione APCU
     * ============
     * 
     * 
     */

    // stringa di unicità per sito
    define( 'APCU_UNIQUE_SEED'                  , strtoupper( str_replace( '.', '_', $cf['site']['fqdn'] ) . '_' ) );

    /**
     * sezione cache su disco
     * ======================
     * 
     * 
     * 
     */

    // stringa di unicità per sito della cache chiave-valore su disco ( _disk.tools.php )
    define( 'DISK_UNIQUE_SEED'                  , strtoupper( str_replace( '.', '_', $cf['site']['fqdn'] ) . '_' ) );

    // profili di funzionamento del sistema cache su disco per DEV e TEST
    $cf['cache']['profiles'][ DEVELOPEMENT ]    =
    $cf['cache']['profiles'][ TESTING ]         = array();

    // profili di funzionamento del sistema cache su disco per PROD
    $cf['cache']['profiles'][ PRODUCTION ]      = array(
        'pages'                                 => DIR_VAR_CACHE_PAGES,
        'query'                                 => DIR_VAR_CACHE_MYSQL,
        'twig'                                  => DIR_VAR_CACHE_TWIG
    );

    /**
     * debug del runlevel
     * ==================
     * 
     * 
     */

    // debug
    // print_r( $cf['memcache'] );
    // print_r( $cf['redis'] );
    // print_r( $cf['cache'] );
    // var_dump( REDIS_MULTISITE_SEED );
