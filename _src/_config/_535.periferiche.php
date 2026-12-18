<?php

    /**
     * periferiche e profili delle periferiche
     *
     * In questo file l'array $cf['periferiche'] viene integrato con la configurazione da file e collegato al
     * profilo corrente; la descrizione delle chiavi sta in _530.periferiche.php.
     *
     */

    /**
     * integrazione della configurazione da file Json/Yaml
     * ===================================================
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['periferiche'] ) ) {
        $cf['periferiche'] = array_replace_recursive( $cf['periferiche'], $cx['periferiche'] );
    }

    // configurazione extra per sito
    if( isset( $cf['site']['periferiche'] ) ) {
        $cf['periferiche'] = array_replace_recursive( $cf['periferiche'], $cf['site']['periferiche'] );
    }

    /**
     * collegamento scorciatoie
     * ========================
     * 
     * 
     */

    // link al profilo corrente
    $cf['periferiche']['profile']            = &$cf['periferiche']['profiles'][ $cf['site']['status'] ];

    // link alla periferica di default ( la prima del profilo ); le altre si prendono per nome da $cf['periferiche']['servers']
    if( ! empty( $cf['periferiche']['profile']['servers'] ) && is_array( $cf['periferiche']['profile']['servers'] ) ) {
        $cf['periferiche']['server']        = &$cf['periferiche']['servers'][ current( $cf['periferiche']['profile']['servers'] ) ];
    } else {
        $cf['periferiche']['server']        = NULL;
    }

    // debug
    // print_r( $cf['periferiche'] );
