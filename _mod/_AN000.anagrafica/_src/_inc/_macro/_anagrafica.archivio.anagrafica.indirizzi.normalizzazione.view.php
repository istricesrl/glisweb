<?php

    /**
     * macro anagrafica archivio indirizzi da normalizzare view
     *
     * Elenca le righe di anagrafica_indirizzi che hanno un indirizzo scritto in linea ma non sono ancora collegate a
     * un record di indirizzi ( id_indirizzo NULL ), cioe' quelle che il task
     * _mod/_AN000.anagrafica/_src/_api/_task/_anagrafica.indirizzi.normalizzazione.php deve ancora elaborare o non e'
     * riuscito a normalizzare. Una riga marcata dal task resta in elenco finche' l'operatore non corregge l'indirizzo
     * dal form: il controller _anagrafica.indirizzi.before.php azzera allora note_elaborazione, e il task la riprende.
     *
     * Viene da _mod/_0010.anagrafica/_src/_inc/_macro/_indirizzi.normalizzazione.view.php di oldstable.
     *
     */

    /**
     * configurazione della view
     * =========================
     *
     *
     *
     */

    // informazioni della vista
    $ct['view'] = array(
        'table' => 'anagrafica_indirizzi',
        'open' => array(
            'page' => 'anagrafica.archivio.anagrafica.indirizzi.form',
            'table' => 'anagrafica_indirizzi'
        ),
        'cols' => array(
            'id' => '#',
            'codice_anagrafica' => 'codice',
            'anagrafica' => 'anagrafica',
            'indirizzo' => 'indirizzo',
            'data_ora_elaborazione' => 'elaborato il',
            NULL => 'azioni'
        ),
        'class' => array(
            'id' => 'd-none',
            'codice_anagrafica' => 'no-wrap',
            'anagrafica' => 'text-start no-wrap',
            'indirizzo' => 'text-start',
            'data_ora_elaborazione' => 'no-wrap',
            NULL => 'no-wrap'
        ),
        'onclick' => array(
            NULL => 'event.stopPropagation();'
        ),
        '__restrict__' => array(
            'id_indirizzo' => array( 'NL' => true ),
            'indirizzo' => array( 'NN' => true )
        ),
        '__sort__' => array(
            'anagrafica' => 'ASC'
        ),
    );

    /**
     * configurazione della pagina
     * ===========================
     *
     *
     *
     *
     */

    /**
     * dati delle tendine
     * ==================
     *
     *
     *
     *
     */

    /**
     * macro di default
     * ================
     *
     *
     *
     *
     */

    // macro di default
    require DIR_SRC_INC_MACRO . '_default/_default.view.php';

    /**
     * elaborazione risultati della vista
     * ==================================
     *
     *
     *
     */

    // elaborazione righe
    foreach( $ct['view']['data'] as &$row ) {
        if( is_array( $row ) ) {

            $buttons = [];

            $row[ NULL ] = implode( '', $buttons );

        }

    }
