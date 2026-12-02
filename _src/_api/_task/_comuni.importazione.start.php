<?php

    /**
     * avvia l'importazione dei comuni italiani dall'elenco ISTAT
     *
     * Scarica da ISTAT l'elenco dei comuni in XLS ( tmp/comuni.xls ), lo legge con xlsLoad(), tiene le otto colonne che
     * servono, crea il job _src/_api/_job/_comuni.importazione.php in foreground e ne salva il dataset con
     * jobDatasetScrivi(): in cache se c'è, altrimenti in un file di spool, quindi memcache non è più necessaria. L'esito
     * del salvataggio va nel workspace del job, alla chiave dataset, e nel risultato del task.
     *
     * Il job si crea prima del dataset perché il dataset si salva sotto l'ID del job; il job è in foreground, quindi non
     * parte finché qualcuno non lo apre, e a quel punto il dataset c'è già. Se il salvataggio non riesce il job resta, e
     * alla prima iterazione si ferma con 'dataset del job non trovato'.
     *
     * Il parametro file importa un elenco già presente in tmp/ invece di scaricarlo: serve al test automatico e a chi ha
     * l'elenco ma non la rete verso ISTAT; del nome si tiene solo la parte finale, quindi si legge solo dentro tmp/.
     *
     * Il tracciato del file ISTAT è in $heads, una voce per colonna nell'ordine del foglio; lo cita anche
     * _src/_cli/_geografia.build.php, che legge le stesse colonne per posizione. Le righe si allineano al tracciato
     * prima di dare i nomi alle colonne, così una colonna in più o in meno in coda al file ISTAT non ferma l'importazione.
     *
     * NOTA fino al 02/12/2026, su glisweb, il dataset andava in memcache sotto una chiave scritta nel workspace come key,
     * e senza memcache il job non si creava; il job rilegge ancora quella chiave per i job creati così.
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

    // status
    $status['link'] = 'https://www.istat.it/storage/codici-unita-amministrative/Elenco-comuni-italiani.xls';

    // un elenco già presente in tmp/, oppure quello scaricato da ISTAT
    if( ! empty( $_REQUEST['file'] ) ) {

        // status
        $status['file'] = 'tmp/' . basename( $_REQUEST['file'] );

    } else {

        // status
        $status['file'] = 'tmp/comuni.xls';

        // elimino eventuali vecchie versioni del file
        deleteFile( $status['file'] );

        // scarico l'XLS
        copyFile( $status['link'], $status['file'] );

    }

    // tracciato del file ISTAT, una voce per colonna
    $heads = array(
        'codice_istat_regione',             // A    utilizzato
        'codice_istat_provincia',           // B    utilizzato
        'codice_provincia_storico',         // C
        'progressivo_comune',               // D
        'codice_istat_comune',              // E    utilizzato
        'denominazione_ita_stra',           // F
        'nome_comune',                      // G    utilizzato
        'denominazione_altra_lingua',       // H
        'codice_ripartizione_geografica',   // I
        'ripartizione_geografica',          // J
        'nome_regione',                     // K    utilizzato
        'nome_provincia',                   // L    utilizzato
        'tipologia_territoriale',           // M
        'flag',                             // N
        'sigla_auto',                       // O    utilizzato
        'codice_comune_numerico',           // P
        'codice_comune_2016',               // Q
        'codice_comune_2009',               // R
        'codice_comune_2005',               // S
        'codice_catasto_comune',            // T    utilizzato
        'nuts3_2010',                       // U
        'nuts1_2021',                       // V
        'nuts2_2021',                       // W
        'nuts3_2021',                       // X
        'nuts_1',                           // Y
        'nuts_2'                            // Z
    );

    // colonne che il job usa
    $filter = array(
        'codice_istat_regione'      => NULL,    // A
        'codice_istat_provincia'    => NULL,    // B
        'codice_istat_comune'       => NULL,    // E
        'nome_comune'               => NULL,    // G
        'nome_regione'              => NULL,    // K
        'nome_provincia'            => NULL,    // L
        'sigla_auto'                => NULL,    // O
        'codice_catasto_comune'     => NULL     // T
    );

    // controllo che il file esista
    if( ! file_exists( DIR_BASE . $status['file'] ) ) {

        // debug
        logWrite( 'impossibile trovare il file dei comuni ' . $status['file'] . ' ( scaricato da ' . $status['link'] . ' )', 'task', LOG_ERR );

        // status
        $status['error'][] = 'file dei comuni non trovato: ' . $status['file'];

    } elseif( ( $xls = xlsLoad( DIR_BASE . $status['file'] ) ) === false ) {

        // debug
        logWrite( 'impossibile leggere il file dei comuni ' . $status['file'], 'task', LOG_ERR );

        // status
        $status['error'][] = 'file dei comuni non leggibile: ' . $status['file'];

    } else {

        // converto il foglio attivo in un array
        $arr = $xls->getActiveSheet()->toArray();

        // scarto l'intestazione
        array_shift( $arr );

        // allineo la riga al tracciato, le do i nomi delle colonne e tengo quelle che servono
        foreach( $arr as &$row ) {
            $row = array_pad( array_slice( $row, 0, count( $heads ) ), count( $heads ), NULL );
            $row = array_intersect_key( array_combine( $heads, $row ), $filter );
        }

        // NOTA senza questo unset il riferimento resta legato all'ultima riga
        unset( $row );

        // status
        $status['info'][] = count( $arr ) . ' righe lette da ' . $status['file'];

        // creo il job
        $status['job'] = mysqlQuery(
            $cf['mysql']['connection'],
            'INSERT INTO job ( nome, job, iterazioni, se_foreground, workspace ) VALUES ( ?, ?, ?, ?, ? )',
            array(
                array( 's' => 'importazione automatica comuni' ),
                array( 's' => '_src/_api/_job/_comuni.importazione.php' ),
                array( 's' => 30 ),
                array( 's' => 1 ),
                array( 's' => json_encode( array() ) )
            )
        );

        // salvo il dataset sotto l'ID del job
        if( empty( $status['job'] ) ) {

            // debug
            logWrite( 'impossibile creare il job di importazione dei comuni', 'task', LOG_ERR );

            // status
            $status['error'][] = 'job non creato';

        } else {

            // salvo il dataset
            $status['dataset'] = jobDatasetScrivi( array( 'id' => $status['job'] ), $arr );

            // l'esito del salvataggio va nel workspace del job
            mysqlQuery(
                $cf['mysql']['connection'],
                'UPDATE job SET workspace = ? WHERE id = ?',
                array(
                    array( 's' => json_encode( array( 'dataset' => $status['dataset'] ) ) ),
                    array( 's' => $status['job'] )
                )
            );

        }

    }

    // output
    if( ! defined( 'CRON_RUNNING' ) ) {
        buildJson( $status );
    }
