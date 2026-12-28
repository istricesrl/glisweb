<?php

    /**
     * file di esempio per la funzione cacheLockOrphan()
     *
     * un lock scritto con cacheLockValue() da un processo di questa macchina che non c'è più si toglie; uno del processo
     * corrente, o nel formato vecchio ( il solo timestamp ), resta
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // chiave di prova
    $k = 'TEST_LOCK_ORFANO';

    // titolare morto: un pid che non esiste
    cacheWrite( $k, gethostname() . ':99999999:' . time(), 60 );
    var_dump( cacheLockOrphan( $k ) );
    var_dump( cacheRead( $k ) === false );

    // titolare vivo: il processo corrente
    cacheWrite( $k, cacheLockValue(), 60 );
    var_dump( cacheLockOrphan( $k ) );

    // formato vecchio
    cacheWrite( $k, time(), 60 );
    var_dump( cacheLockOrphan( $k ) );

    // pulizia
    cacheDelete( $k );
