<?php

    /**
     * server e profili Slack
     *
     * In questo file la configurazione Slack viene integrata con quella dei file JSON/YAML e con il ramo slack del sito
     * corrente, e viene collegata la scorciatoia al profilo corrente; le chiavi che si possono configurare sono
     * descritte in _src/_config/_550.slack.php.
     *
     */

    /**
     * integrazione della configurazione da file Json/Yaml
     * ===================================================
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['slack'] ) ) {
        $cf['slack'] = array_replace_recursive( $cf['slack'], $cx['slack'] );
    }

    // configurazione extra per sito
    if( isset( $cf['site']['slack'] ) ) {
        $cf['slack'] = array_replace_recursive( $cf['slack'], $cf['site']['slack'] );
    }

    /**
     * collegamento di $ct a $cf tramite puntatore
     * ===========================================
     * 
     * 
     */

    // collegamento all'array $ct
    $ct['slack']                        = &$cf['slack'];

    /**
     * collegamento scorciatoie
     * ========================
     * 
     * 
     */

    // link al profilo corrente
    $cf['slack']['profile']             = &$cf['slack']['profiles'][ $cf['site']['status'] ];
