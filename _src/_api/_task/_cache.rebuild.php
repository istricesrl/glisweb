<?php

    /**
     * ricostruzione della cache del sito corrente
     *
     * Questa API ricostruisce l'albero delle pagine e la sitemap del sito a cui appartiene l'host con cui è chiamata,
     * scrivendoli in cache sopra quelli vecchi, poi svuota la cache chiave-valore del sito ( memcache, APCU e disco ) tranne le
     * chiavi appena riscritte, e risponde con un report in JSON. Non si chiama a mano: la chiama /task/memcache.clean, una volta per ogni sito
     * da pulire, dopo aver controllato i privilegi di chi l'ha lanciato.
     *
     * perché è un'API a parte
     * =======================
     * La ricostruzione forzata si chiede definendo MEMCACHE_REFRESH prima del bootstrap, ma i privilegi si possono
     * controllare solo dopo: fino al 2026-11-12 memcache.clean definiva la costante e controllava GESTIONE_CACHE dopo, quindi
     * anche un anonimo respinto faceva ricostruire pagine e sitemap ( 10-17 secondi a richiesta su utensilerialughese ). E la
     * ricostruzione andava persa, perché il task svuotava la cache subito dopo: la rifaceva il primo visitatore.
     *
     * Questa API si protegge con un gettone, che si controlla **prima** del framework: è un file con un nome casuale che
     * memcache.clean scrive in DIR_VAR_SPOOL_REBUILD ( var/spool/rebuild/, chiusa dal .htaccess ) e che vale una volta sola
     * e per un minuto; chi non lo ha prende un 403 senza che il framework parta.
     *
     * ordine delle operazioni
     * =======================
     * La cache non resta mai vuota, nemmeno per un istante ( build-then-swap ):
     *
     * 1. il bootstrap con MEMCACHE_REFRESH ricostruisce tutto e scrive l'albero **sopra** quello vecchio ( _330.pages.php del
     *    core e dei moduli ), comprese le chiavi sfuggite all'indice CACHE_INDEX ( vedi memcacheGetKeyAge() ); nel frattempo
     *    chi visita il sito legge l'albero vecchio, e le chiavi si sostituiscono una alla volta;
     * 2. si svuota la cache del sito tranne le chiavi elencate in $cf['cache']['rebuild']['keys'] ( _src/_config/_040.cache.php,
     *    a cui i moduli aggiungono le loro ), cioè proprio quelle appena riscritte, e il lock della ricostruzione.
     *
     * Fino al 23/12/2026 l'ordine era ricostruire, svuotare tutto e riscrivere: fra lo svuotamento e la riscrittura la cache
     * restava vuota per qualche millesimo di secondo, e le chiavi dei moduli si perdevano se il task non le riscriveva
     * ( l'indice delle notizie di _3100.notizie, con le notizie in "pagina non trovata" fino alla ricostruzione dopo ).
     *
     * Se la ricostruzione non riesce a scrivere l'albero ( CONTENTS_PAGES_CACHED non aggiornato ) la cache non si svuota: le
     * chiavi vecchie valgono più di una cache vuota, e il report lo dice con l'esito negativo.
     *
     * report
     * ======
     * La risposta dice il sito, il motore di cache, il numero di pagine ricostruite, l'esito dello svuotamento di ciascun
     * motore e della scrittura dell'albero, i tempi in secondi e un esito complessivo; se l'esito è negativo risponde con status 500.
     *
     */

    // NOTA questa API si chiama con l'URL /task/cache.rebuild?t=<gettone>, e la chiama /task/memcache.clean

    // il gettone si controlla prima del framework, che non deve partire per chi non ce l'ha; unlink() lo consuma, e se due
    // richieste arrivano con lo stesso gettone passa solo quella che riesce a cancellarlo
    $gettone = ( isset( $_REQUEST['t'] ) && preg_match( '/^[0-9a-f]{32}$/', $_REQUEST['t'] ) ) ? dirname( __DIR__, 3 ) . '/var/spool/rebuild/' . $_REQUEST['t'] : NULL;
    if( empty( $gettone ) || ! is_file( $gettone ) || filemtime( $gettone ) < time() - 60 || ! @unlink( $gettone ) ) {
        http_response_code( 403 );
        header( 'Content-Type: application/json' );
        echo json_encode( array( 'err' => array( 'gettone assente o non valido' ) ) );
        exit;
    }

    // tempo di partenza
    $inizio = microtime( true );

    // inclusione del framework, con la ricostruzione forzata
    define( 'MEMCACHE_REFRESH', 1 );
    if( ! defined( 'INCLUDE_SUBDIR' ) ) {
        require '../../_config.php';
    } else {
        require INCLUDE_SUBDIR . '_config.php';
    }

    // inizializzo l'array del risultato
    $status = array(
        'sito'      => $cf['site']['fqdn'],
        'motore'    => cacheEngine(),
        'pagine'    => count( (array) $cf['contents']['pages'] )
    );

    // tempo della ricostruzione
    $status['tempi']['ricostruzione'] = round( microtime( true ) - $inizio, 3 );

    // l'albero l'ha scritto _330.pages.php durante il bootstrap, e CONTENTS_PAGES_CACHED si aggiorna solo se tutte le
    // scritture sono riuscite: se non è di questa richiesta, la cache vecchia resta com'è
    $status['scrittura'] = cacheRead( CONTENTS_PAGES_CACHED ) >= (int) $inizio;

    // svuotamento della cache del sito, in tutti i motori, tranne le chiavi appena riscritte ( vedi _040.cache.php )
    $status['tenute'] = $cf['cache']['rebuild']['keys'];
    if( $status['scrittura'] ) {
        $status['memcache'] = memcacheFlush( $cf['memcache']['connection'], $cf['sites']['1']['domains'][ SITE_STATUS ], $cf['cache']['rebuild']['keys'] );
        $status['apcu'] = ( function_exists( 'apcu_enabled' ) && apcu_enabled() ) ? apcuFlush( $cf['site']['fqdn'], $cf['cache']['rebuild']['keys'] ) : null;
        $status['disk'] = diskFlush( $cf['site']['fqdn'], $cf['cache']['rebuild']['keys'] );
    }

    // tempo totale
    $status['tempi']['totale'] = round( microtime( true ) - $inizio, 3 );

    // esito complessivo; memcacheFlush() senza memcache non ha niente da svuotare
    $status['esito'] = $status['pagine'] > 0
        && $status['scrittura']
        && ( $status['memcache'] !== false || ! is_object( $cf['memcache']['connection'] ) )
        && $status['apcu'] !== false
        && $status['disk'] !== false;

    // log
    logWrite( 'ricostruzione della cache di ' . $status['sito'] . ': ' . $status['pagine'] . ' pagine in ' . $status['tempi']['totale'] . ' s', 'memcache', ( $status['esito'] ) ? LOG_INFO : LOG_ERR );

    // status
    if( ! $status['esito'] ) {
        http_response_code( 500 );
    }

    // headers
    header( 'Access-Control-Allow-Origin: *' );

    // output
    buildJson( $status );
