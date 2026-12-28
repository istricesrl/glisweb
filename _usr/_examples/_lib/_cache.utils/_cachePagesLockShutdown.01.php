<?php

    /**
     * file di esempio per la funzione cachePagesLockShutdown()
     *
     * una richiesta che ha preso il lock della ricostruzione e muore prima di _330.pages.php lo toglie a fine richiesta;
     * la verifica la fa una seconda shutdown function, che gira dopo la prima
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // prendo il lock come _300.pages.php, se è libero
    $cf['contents']['lock'] = cacheAdd( CONTENTS_PAGES_LOCK, cacheLockValue(), CONTENTS_PAGES_LOCK_TTL );
    var_dump( $cf['contents']['lock'] );
    register_shutdown_function( 'cachePagesLockShutdown' );

    // verifica dopo la chiusura
    register_shutdown_function( function() { var_dump( cacheRead( CONTENTS_PAGES_LOCK ) === false ); } );

    // la richiesta muore senza passare da _330.pages.php
    die();
