<?php

    /**
     * server e profili SMTP
     *
     * In questo file la configurazione SMTP viene integrata con quella dei file JSON/YAML e con il ramo smtp del sito
     * corrente, e vengono collegate le scorciatoie al profilo e al server correnti; le chiavi che si possono
     * configurare sono descritte in _src/_config/_510.smtp.php.
     *
     */

    /**
     * integrazione della configurazione da file Json/Yaml
     * ===================================================
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['smtp'] ) ) {
        $cf['smtp'] = array_replace_recursive( $cf['smtp'], $cx['smtp'] );
    }

    // configurazione extra per sito
    if( isset( $cf['site']['smtp'] ) ) {
        $cf['smtp'] = array_replace_recursive( $cf['smtp'], $cf['site']['smtp'] );
    }

    /**
     * collegamento scorciatoie
     * ========================
     * 
     * 
     */

    // link al profilo corrente
    $cf['smtp']['profile']            = &$cf['smtp']['profiles'][ $cf['site']['status'] ];

    // link al server corrente
    if( isset( $cf['smtp']['profile']['servers'] ) && is_array( $cf['smtp']['profile']['servers'] ) ) {
        $cf['smtp']['server']        = &$cf['smtp']['servers'][ current( $cf['smtp']['profile']['servers'] ) ];
    } else {
        $cf['smtp']['server']        = NULL;
    }

    // debug
    // print_r( $cf['contents']['pages']['licenza']['content'] );
    // print_r($cf['smtp'] );
