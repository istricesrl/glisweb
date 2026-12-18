<?php

    /**
     * file di esempio per la funzione pingIp()
     *
     * un host che non risponde ( indirizzo non instradabile ) restituisce false entro il timeout indicato, non entro i 10 secondi di default
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // host che non risponde, timeout di un secondo
    $inizio = microtime( true );
    var_dump( pingIp( '10.255.255.1', 9100, 1 ) );

    // la chiamata si chiude entro il timeout
    var_dump( ( microtime( true ) - $inizio ) < 3 );
