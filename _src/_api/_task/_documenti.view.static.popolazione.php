<?php

    /**
     * popolazione della vista statica documenti_view_static
     *
     * Wrapper su syncStaticView() ( _src/_lib/_mysql.tools.php ), che fa il lavoro vero: cerca fino a un lotto
     * di righe rimaste indietro ( mancanti nella statica, o con i timestamp NULL o piu' vecchi del documento, dei
     * suoi pagamenti o delle sue relazioni ) e le rigenera. Sta nel nucleo come i controller che tengono viva la
     * statica ( _src/_inc/_controllers/_documenti.finally.php ), perche' la statica c'e' su ogni deploy qualunque
     * modulo documenti sia attivo.
     *
     * Chiamata standard: /task/documenti.view.static.popolazione
     * Chiamata forzata, che riscrive una riga sola: /task/documenti.view.static.popolazione?id=<id>
     *
     * Fa parte della corte di task della statica: popolazione ( questo ), pulizia ( righe sparite dalla tabella
     * base ) e svuotamento ( solo per le emergenze ). Su una statica appena creata va chiamato in ciclo finche'
     * aggiornare.id non torna vuoto: fino ad allora getStaticViewExtension() fa leggere la vista se la statica e'
     * vuota, ma una statica riempita a meta' mostra elenchi a meta'.
     *
     * @file
     *
     */

    // inclusione del framework
    if( ! defined( 'CRON_RUNNING' ) ) {
        if( ! defined( 'INCLUDE_SUBDIR' ) ) {
            require '../../_config.php';
        } else {
            require INCLUDE_SUBDIR . '_config.php';
        }
    }

    // verifica dei privilegi
    checkTaskPrivilege( 'GESTIONE_MYSQL' );

    // inizializzo l'array del risultato
    $status = array();

    // ...
    if( ! isset( $_REQUEST['id'] ) ) {

        // riallineo un lotto di righe rimaste indietro; le chiavi delle correlate vanno esplicite, perche' quella
        // dedotta sarebbe id_documenti e la colonna e' id_documento ( errore 1054 a ogni giro su polmasi, 22/12/2026 )
        $status['riallineate'] = syncStaticView( $cf['mysql']['connection'], 'documenti', 100, array( 'pagamenti' => 'id_documento', 'relazioni_documenti' => 'id_documento' ) );
        $status['modalita'] = 'standard';

        // metroLoopWs() ripete la chiamata finche' aggiornare.id non e' vuoto
        $status['aggiornare']['id'] = ( ! empty( $status['riallineate'] ) ) ? $status['riallineate'] : NULL;

    } else {

        // riscrivo la riga indicata
        $status['aggiornare']['id'] = $_REQUEST['id'];
        $status['modalita'] = 'forzata';
        $status['done'] = true;
        refreshStaticView( $cf['mysql']['connection'], 'documenti', $status['aggiornare']['id'] );

    }

    // debug
    // print_r( $_REQUEST );

    // output
    if( ! defined( 'CRON_RUNNING' ) ) {
        buildJson( $status );
    }
