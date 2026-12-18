<?php

    /**
     * macro delle stampe della vista anagrafica
     *
     * Elenca le stampe che si fanno su un gruppo di anagrafiche. Il badge di accesso apre un popup con l'elenco
     * delle anagrafiche, una per riga ( ID, codice o intervallo di ID come 1-3 ), precompilato con quelle nei
     * segnalibri; il PDF lo fa _mod/_AN000.anagrafica/_src/_api/_print/_badge.pdf.php.
     *
     */

    // tabella gestita
   

    // gruppi di controlli
    $ct['page']['contents']['metros'] = array(
        '31.pdf' => array(
            'label' => 'stampe PDF'
        )
    );

    // badge per il login da QR, per un gruppo di anagrafiche
    $ct['page']['contents']['metro']['31.pdf'][] = array(
        'modal' => array( 'id' => 'stampa_badge', 'include' => 'inc/anagrafica.stampe.modal.badge.twig' ),
        'icon' => NULL,
        'fa' => 'fa-file-pdf-o',
        'title' => 'badge di accesso',
        'text' => 'stampa i badge con il QR per il login degli account abilitati, dieci per foglio A4'
    );

    // l'elenco dei badge parte dalle anagrafiche nei segnalibri
    $ct['etc']['badge']['elenco'] = ( isset( $cf['session']['__work__']['anagrafica']['items'] ) )
        ? implode( PHP_EOL, array_keys( $cf['session']['__work__']['anagrafica']['items'] ) )
        : '';

    // macro di default
    require DIR_SRC_INC_MACRO . '_default/_default.tools.php';


