<?php

    /**
     * macro del testo del contenuto con editor visuale ( Trumbowyg )
     *
     * se il modulo _IM000.immagini è attivo, prepara in etc.select.immagini l'elenco delle immagini
     * dell'archivio, che il template mette in una tendina del popup di inserimento immagine: scelta
     * l'immagine, il campo URL si compila da solo
     *
     */

    // tabella gestita
    $ct['form']['table'] = 'contenuti';

    // tendina delle immagini dell'archivio per il popup di inserimento immagine dell'editor
    if( in_array( 'IM000.immagini', $cf['mods']['active']['array'] ) ) {
        $ct['etc']['select']['immagini'] = mysqlCachedIndexedQuery(
            $cf['memcache']['index'],
            $cf['memcache']['connection'],
            $cf['mysql']['connection'],
            'SELECT path AS id, min( coalesce( nome, path ) ) AS __label__ FROM immagini WHERE path IS NOT NULL GROUP BY path ORDER BY __label__'
        );
    }

    // macro di default
    require DIR_SRC_INC_MACRO . '_default/_default.form.php';

    // debug
    // die( print_r( $_REQUEST, true ) );
