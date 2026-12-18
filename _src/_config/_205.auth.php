<?php

    /**
     * integrazione della configurazione di autenticazione e autorizzazione
     *
     * Fonde la chiave auth della configurazione del progetto sui default di _200.auth.php, dove sono documentate le
     * chiavi configurabili, e legge l'indice degli account da redis quando c'è.
     *
     */

    // debug
    // error_reporting( E_ALL );
    // ini_set( 'display_errors', TRUE );

    /**
     * integrazione della configurazione da file Json/Yaml
     * ===================================================
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['auth'] ) ) {
        $cf['auth'] = array_replace_recursive( $cf['auth'], $cx['auth'] );
    }

    // configurazione extra per sito
    if( isset( $cf['site']['auth'] ) ) {
        $cf['auth'] = array_replace_recursive( $cf['auth'], $cf['site']['auth'] );
    }

    // collegamento a $ct: solo il ramo password, il resto di auth ( account, segreti JWT ) non va ai template
    $ct['auth']['password'] = &$cf['auth']['password'];

    /**
     * lettura dell'indice delle sessioni attive
     * =========================================
     * 
     * 
     */

    if( ! empty( $cf['redis']['connection'] ) && ! empty( REDIS_MULTISITE_SEED ) ) {
        if( ! empty( $cf['redis']['connection']->get( REDIS_MULTISITE_SEED ) ) ) {
            $cf['auth']['index'] = json_decode( $cf['redis']['connection']->get( REDIS_MULTISITE_SEED ), true );
        }
    }

    // debug
    // print_r( $cf['auth'] );
    // print_r( $cx['auth'] );
    // print_r( $cf['auth']['index'] );
