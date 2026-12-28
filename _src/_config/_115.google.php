<?php

    /**
     * server e profili Google
     *
     * introduzione
     * ============
     * In questo file vengono integrati i dati dichiarati al runlevel 110 con quelli presenti nei file di configurazione
     * JSON/YAML dopodiché la chiave $cf['google'] viene collegata a $ct['google'] per dare visibilità al template manager
     * delle informazioni sui profili. Infine il profilo relativo allo stato corrente del sito viene collegato alla
     * scorciatoia $cf['google']['profile'].
     *
     * La struttura dei profili, con l'elenco delle chiavi e un esempio di configurazione, è descritta nei commenti a
     * _src/_config/_110.google.php.
     *
     * Ai profili letti dai file di configurazione si applica infine, se c'è, la chiave google del sito corrente
     * ( $cf['site']['google'] ), così un deploy che ospita più siti può dare a ciascuno i suoi ID e le sue chiavi.
     *
     */

    /**
     * integrazione della configurazione da file Json/Yaml
     * ===================================================
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['google'] ) ) {
        $cf['google'] = array_replace_recursive( $cf['google'], $cx['google'] );
    }

    // configurazione extra per sito
    if( isset( $cf['site']['google'] ) ) {
        $cf['google'] = array_replace_recursive( $cf['google'], $cf['site']['google'] );
    }

    /**
     * collegamento di $ct a $cf tramite puntatore
     * ===========================================
     * 
     * 
     */

    // collegamento all'array $ct
    $ct['google'] = &$cf['google'];

    /**
     * scorciatoia per il profilo corrente
     * ===================================
     * 
     * 
     */

    // link al profilo corrente
    $cf['google']['profile'] = &$cf['google']['profiles'][ SITE_STATUS ];

    /**
     * reCAPTCHA spento durante i test automatici
     * ==========================================
     * Il reCAPTCHA v3 da' punteggio zero al browser headless dei test, e i form protetti scartano come spam quello
     * che il test invia; per la durata di una suite l'helper \Helper\Glisweb crea il file var/test/recaptcha.off
     * e qui si toglie la chiave privata, cosi' le verifiche lato server passano come "reCAPTCHA non configurato"
     * mentre la pagina continua a generare il token con la chiave pubblica.
     *
     * Non vale in produzione, e il file scade dopo un'ora, cosi' un giro di test interrotto non lascia il sito
     * senza protezione.
     *
     */

    // disattivazione della chiave privata durante i test
    if( substr( SITE_STATUS, 0, strlen( PRODUCTION ) ) != PRODUCTION && file_exists( DIR_VAR . 'test/recaptcha.off' ) && filemtime( DIR_VAR . 'test/recaptcha.off' ) > time() - 3600 ) {
        unset( $cf['google']['profile']['recaptcha']['keys']['private'] );
    }
