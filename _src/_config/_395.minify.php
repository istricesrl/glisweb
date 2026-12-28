<?php

    /**
     * profili della minificazione di CSS e JavaScript
     *
     * introduzione
     * ============
     * In questo file vengono integrati i dati dichiarati al runlevel 390 con quelli presenti nei file di configurazione
     * JSON/YAML dopodiché la chiave $cf['minify'] viene collegata a $ct['minify'] per dare visibilità al template manager
     * delle informazioni sui profili. Infine il profilo relativo allo stato corrente del sito viene collegato alla
     * scorciatoia $cf['minify']['profile'], che _src/_api/_pages.php legge per decidere se servire le copie minificate.
     *
     */

    /**
     * integrazione della configurazione da file Json/Yaml
     * ===================================================
     *
     *
     */

    // configurazione extra
    if( isset( $cx['minify'] ) ) {
        $cf['minify'] = array_replace_recursive( $cf['minify'], $cx['minify'] );
    }

    // configurazione extra per sito
    if( isset( $cf['site']['minify'] ) ) {
        $cf['minify'] = array_replace_recursive( $cf['minify'], $cf['site']['minify'] );
    }

    /**
     * collegamento di $ct a $cf tramite puntatore
     * ===========================================
     *
     *
     */

    // collegamento all'array $ct
    $ct['minify'] = &$cf['minify'];

    /**
     * collegamento del profilo corrente
     * =================================
     *
     *
     */

    // collegamento del profilo corrente
    $cf['minify']['profile'] = &$cf['minify']['profiles'][ SITE_STATUS ];

    // NOTA senza matthiasmullie/minify ( deploy che non hanno ancora aggiornato Composer ) la minificazione si spegne:
    // altrimenti ogni richiesta tenterebbe la generazione, fallirebbe e scriverebbe nel log
    if( ! class_exists( '\MatthiasMullie\Minify\CSS' ) ) {
        $cf['minify']['profile']['attiva'] = false;
    }
