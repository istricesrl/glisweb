<?php

    /**
     * dichiarazione dei template per la posta
     *
     * In questo file la configurazione della posta viene integrata con quella dei file JSON/YAML; le chiavi che si
     * possono configurare sono descritte in _src/_config/_350.mail.php.
     *
     */

    /**
     * integrazione della configurazione da file Json/Yaml
     * ===================================================
     * 
     * 
     */

    // configurazione extra
    if( isset( $cx['mail'] ) ) {
        $cf['mail'] = array_replace_recursive( $cf['mail'], $cx['mail'] );
    }
