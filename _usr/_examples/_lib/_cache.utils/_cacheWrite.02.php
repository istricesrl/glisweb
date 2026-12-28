<?php

    /**
     * file di esempio per la funzione cacheWrite()
     *
     * una ricostruzione dell'albero delle pagine con errori ( $cf['contents']['errors'], riempito dai _310.pages.php dei
     * moduli quando una query fallisce ) non deve scrivere niente in cache: _330.pages.php lascia com'era sia
     * CONTENTS_PAGES_CACHED sia CONTENTS_PAGES_UPDATED, e la richiesta dopo riprova
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // stato della cache prima della prova
    $cached = cacheRead( CONTENTS_PAGES_CACHED );
    $updated = cacheRead( CONTENTS_PAGES_UPDATED );

    // simulo una ricostruzione fallita, senza pagine da togliere dalla cache e senza lock
    $cf['contents']['cached'] = false;
    $cf['contents']['updated'] = time() + 3600;
    $cf['contents']['errors'] = array( 'TEST-E2E- query fallita per prova' );
    $cf['contents']['lock'] = false;
    $cf['contents']['pages'] = array();

    // runlevel di scrittura
    require DIR_SRC_CONFIG . '_330.pages.php';

    // niente deve essere cambiato
    var_dump( cacheRead( CONTENTS_PAGES_CACHED ) === $cached );
    var_dump( cacheRead( CONTENTS_PAGES_UPDATED ) === $updated );
