<?php

    /**
     * avvia l'importazione delle anagrafiche da un file CSV
     *
     * Crea il job _src/_api/_job/_anagrafica.importazione.php, in background ( se_foreground NULL, quindi lo fa avanzare
     * il cron ) con 30 iterazioni per giro, e gli scrive nel workspace, alla chiave file, il percorso del CSV relativo a
     * DIR_BASE: il job legge il file al primo giro e ne parcheggia le righe con jobDatasetScrivi(), quindi il task non
     * legge il CSV e non salva nessun dataset. Il tracciato del file è descritto nel job.
     *
     * Il file si cerca in var/contenuti/upload/, dove lo carica la modale di importazione di Athena legacy, che chiama
     * /task/anagrafica.importazione.start?file=<nome>; del nome si tiene solo la parte finale, quindi si legge solo
     * dentro quella cartella. Senza il parametro file si importa var/contenuti/upload/anagrafica.csv.
     *
     * Se il file non c'è il task non crea il job, e lo dice nel risultato e nel log task: un job creato lo stesso si
     * chiuderebbe al primo giro senza fare niente.
     *
     * NOTA fino al 02/12/2026, su glisweb, il task creava il job senza controllare il file, e l'ID del job creato stava
     * nel risultato alla chiave inserimento invece che job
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
    checkTaskPrivilege( 'GESTIONE_IMPORT' );

    // inizializzo l'array del risultato
    $status = array();

    // nome file di default
    if( ! isset( $_REQUEST['file'] ) ) {
        $_REQUEST['file'] = 'anagrafica.csv';
    }

    // status
    $status['file'] = 'var/contenuti/upload/' . basename( $_REQUEST['file'] );

    // controllo che il file esista
    if( ! is_file( DIR_BASE . $status['file'] ) ) {

        // debug
        logWrite( 'impossibile trovare il file delle anagrafiche ' . $status['file'], 'task', LOG_ERR );

        // status
        $status['error'][] = 'file delle anagrafiche non trovato: ' . $status['file'];

    } else {

        // creo il job
        $status['job'] = mysqlQuery(
            $cf['mysql']['connection'],
            'INSERT INTO job ( nome, job, iterazioni, se_foreground, workspace ) VALUES ( ?, ?, ?, ?, ? )',
            array(
                array( 's' => 'importazione automatica contatti anagrafica' ),
                array( 's' => '_src/_api/_job/_anagrafica.importazione.php' ),
                array( 's' => 30 ),
                array( 's' => NULL ),
                array( 's' => json_encode( array( 'file' => $status['file'] ) ) )
            )
        );

        // controllo che il job sia stato creato
        if( empty( $status['job'] ) ) {

            // debug
            logWrite( 'impossibile creare il job di importazione delle anagrafiche da ' . $status['file'], 'task', LOG_ERR );

            // status
            $status['error'][] = 'job non creato';

        } else {

            // status
            $status['info'][] = 'job ' . $status['job'] . ' creato per ' . $status['file'];

        }

    }

    // output
    if( ! defined( 'CRON_RUNNING' ) ) {
        buildJson( $status );
    }
