<?php

    /**
     * macro anagrafica view
     * 
     * 
     * 
     * 
     * 
     * TODO documentare
     * 
     * 
     */

    /**
     * configurazione della view
     * =========================
     * 
     * 
     * TODO documentare
     * TODO fare una tabella con tutte le chiavi possibili spiegate
     * 
     * 
     */

    // informazioni della vista
    $ct['view'] = array(
        'table' => 'notizie',
        'open' => array(
            'page' => 'contenuti.notizie.form',
            'table' => 'notizie'
        ),
        'cols' => array(
            'id' => '#',
            '__label__' => 'notizia',
            'timestamp_inizio_pubblicazione' => 'inizio pubblicazione',
            'timestamp_fine_pubblicazione' => 'fine pubblicazione',
            NULL => 'azioni'
        ),
        'class' => array(
            'id' => 'd-none',
            '__label__' => 'no-wrap text-start',
            'timestamp_inizio_pubblicazione' => 'no-wrap',
            'timestamp_fine_pubblicazione' => 'no-wrap',
            NULL => 'no-wrap'
        ),
        'onclick' => array(
            NULL => 'event.stopPropagation();'
        ),
        '__restrict__' => array(
            'data_archiviazione' => array('NL' => true)
        ),
        '__sort__' => array(
            '__label__' => 'ASC'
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

    // filtri della vista ( sito, pubblicate / non pubblicate, parola chiave )
    $ct['etc']['include']['filters'] = 'inc/contenuti.notizie.view.filters.twig';

    /**
     * dati delle tendine
     * ==================
     * 
     * 
     * 
     * 
     */

    // tendina siti
    $ct['etc']['select']['siti'] = $cf['sites'];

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
    foreach ($ct['view']['data'] as &$row) {
        if (is_array($row)) {

            if( ! empty( $row['id_sito'] ) ) {
                if( isset( $cf['sites'][ $row['id_sito'] ] ) )
                    $row['id_sito'] = $cf['sites'][ $row['id_sito'] ]['__label__'];
                else
                    $row['id_sito'] = 'sito non definito';
            } else {
                $row['id_sito'] = 'nessun sito';
            }

            // finestra di pubblicazione, dalla prima pubblicazione della notizia; gli estremi NULL di una
            // pubblicazione che c'e' vogliono dire da sempre / per sempre, senza pubblicazione si lascia vuoto
            if( ! empty( $row['id_tipologia_pubblicazione'] ) || ! empty( $row['timestamp_inizio_pubblicazione'] ) || ! empty( $row['timestamp_fine_pubblicazione'] ) ) {
                $row['timestamp_inizio_pubblicazione'] = ( ! empty( $row['timestamp_inizio_pubblicazione'] ) ) ? date( 'Y-m-d H:i', $row['timestamp_inizio_pubblicazione'] ) : 'da sempre';
                $row['timestamp_fine_pubblicazione'] = ( ! empty( $row['timestamp_fine_pubblicazione'] ) ) ? date( 'Y-m-d H:i', $row['timestamp_fine_pubblicazione'] ) : 'per sempre';
            }

            $buttons = [];

            $row[NULL] = implode($buttons);

        }
    }
