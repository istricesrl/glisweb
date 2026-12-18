<?php

    /**
     * profili della minificazione di CSS e JavaScript
     *
     * introduzione
     * ============
     * Il framework può servire al posto dei fogli di stile e degli script dei livelli internal e template di page.css
     * e page.js le loro copie minificate, che genera al volo in var/cache/min/ con le funzioni di
     * _src/_lib/_minify.tools.php ( vedi _src/_api/_pages.php ). Le risorse external e quelle che hanno già .min. nel
     * nome non si toccano.
     *
     * La minificazione si accende e si spegne per profilo:
     *
     *                              +--- DEVELOPEMENT   spenta: in sviluppo si legge il sorgente
     *                              |
     * $cf['minify']['profiles'] ---+--- TESTING        accesa
     *                              |
     *                              +--- PRODUCTION     accesa
     *
     * Per cambiare il default di un profilo si scrive la chiave nel file di configurazione, per esempio in
     * src/config.yaml:
     *
     * ```
     * minify:
     *   profiles:
     *     DEV:
     *       attiva: true
     *     PROD:
     *       attiva: false
     * ```
     *
     * Il profilo dello stato corrente del sito è collegato a $cf['minify']['profile'] dal runlevel 395.
     *
     */

    /**
     * definizione dei profili
     * =======================
     *
     *
     */

    // profili di funzionamento
    $cf['minify']['profiles'][ DEVELOPEMENT ]['attiva']     = false;
    $cf['minify']['profiles'][ TESTING ]['attiva']          = true;
    $cf['minify']['profiles'][ PRODUCTION ]['attiva']       = true;
