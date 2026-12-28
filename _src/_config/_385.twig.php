<?php

    /**
     * profilo corrente di Twig
     *
     * In questo file la configurazione di Twig viene integrata con quella dei file JSON/YAML, viene collegato il
     * profilo dello stato corrente e, se il profilo usa la cache, ne viene controllata la cartella; le chiavi che si
     * possono configurare sono descritte in _src/_config/_380.twig.php.
     *
     */

    /**
     * integrazione della configurazione da file Json/Yaml
     * ===================================================
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['twig'] ) ) {
        $cf['twig'] = array_replace_recursive( $cf['twig'], $cx['twig'] );
    }

    /**
     * elaborazione del profilo corrente
     * =================================
     * 
     * 
     */

    // link al profilo corrente
    $cf['twig']['profile'] = &$cf['twig']['profiles'][ $cf['site']['status'] ];

    // controllo la cartella per la cache di Twig
    if( isset( $cf['twig']['profile']['cache'] ) ) {
        fullPath( $cf['twig']['profile']['cache'] );
        checkFolder( $cf['twig']['profile']['cache'] );
    }
