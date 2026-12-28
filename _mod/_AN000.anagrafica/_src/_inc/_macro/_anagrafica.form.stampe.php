<?php

    /**
     * macro della scheda stampe del form anagrafica
     *
     * Elenca le stampe dell'anagrafica aperta. Il badge di accesso stampa il QR per il login dell'account
     * collegato, se è attivo e abilitato al login da badge; il PDF lo fa
     * _mod/_AN000.anagrafica/_src/_api/_print/_badge.pdf.php.
     *
     */

    // tabella gestita
    $ct['form']['table'] = 'anagrafica';

    // gruppi di controlli
    $ct['page']['contents']['metros'] = array(
        '31.pdf' => array(
            'label' => 'stampe PDF'
        )
    );

    // badge per il login da QR dell'account dell'anagrafica
    if( isset( $_REQUEST[ $ct['form']['table'] ]['id'] ) ) {
        $ct['page']['contents']['metro']['31.pdf'][] = array(
            'target' => '_blank',
            'url' => $ct['site']['url'] . 'print/AN000.anagrafica/badge.pdf?id=' . $_REQUEST[ $ct['form']['table'] ]['id'],
            'icon' => NULL,
            'fa' => 'fa-file-pdf-o',
            'title' => 'badge di accesso',
            'text' => 'stampa il badge con il QR per il login, se l\'account è abilitato al login da badge'
        );
    }

    // macro di default
    require DIR_SRC_INC_MACRO . '_default/_default.tools.php';

    // macro di default
    require DIR_SRC_INC_MACRO . '_default/_default.form.php';
