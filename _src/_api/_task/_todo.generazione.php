<?php

    /**
     * generazione delle todo di una pianificazione
     *
     * Crea con pianificazioneTodo() di _src/_lib/_cron.utils.php una todo per ogni data della ripetizione calcolata
     * da creazionePianificazione(), per l'anagrafica, il cliente e il luogo indicati, e restituisce l'esito in JSON.
     * È pensato per l'interfaccia, non per il cron, e richiede GESTIONE_CORSI.
     *
     * parametro        | obbligatorio | dettagli
     * -----------------|--------------|-------------------------------------------------------------------------------
     * __data__         | sì           | data della prima todo
     * __anagrafica__   | sì           | ID dell'anagrafica proprietaria delle todo
     * __cliente__      | sì           | ID del cliente
     * __luogo__        | sì           | ID del luogo
     * __ora__          | no           | ora di inizio ( HH:MM )
     * __ore__          | no           | durata in ore
     * __desc__         | no           | nome delle todo
     * __p__            | no           | periodicità, ID della tabella periodicita ( default 0, nessuna ripetizione )
     * __cad__          | no           | cadenza della ripetizione
     * __datafine__     | no           | data fino alla quale ripetere, compresa
     * __nr__           | no           | numero di ripetizioni se manca __datafine__ ( default 1 )
     * __gs__           | no           | giorni della settimana per la settimanale ( 0 lunedì ... 6 domenica )
     * __rm__           | no           | 1 per lo stesso giorno del mese, altro per la ripetizione posizionale
     * __ra__           | no           | come __rm__, per l'annuale
     *
     * Senza uno dei parametri obbligatori lo stato è NO e non si crea niente.
     *
     * @file
     *
     */

    // inclusione del framework
    if( ! defined( 'CRON_RUNNING' ) ) {
        require '../../_config.php';
    }

    // verifica dei privilegi
    checkTaskPrivilege( 'GESTIONE_CORSI' );

    // inizializzo l'array del risultato
    $status = array();

    // log
    logWrite( 'richiesta generazione todo', 'todo' );

    // verifico i parametri obbligatori
    if( ! empty( $_REQUEST['__data__'] ) && ! empty( $_REQUEST['__anagrafica__'] ) && ! empty( $_REQUEST['__cliente__'] ) && ! empty( $_REQUEST['__luogo__'] ) ) {

        // il nome non può essere vuoto
        if( empty( $_REQUEST['__desc__'] ) ) {
            $_REQUEST['__desc__'] = ' ';
        }

        // genero le todo
        $result = pianificazioneTodo(
            $cf['mysql']['connection'],
            $_REQUEST['__anagrafica__'],
            $_REQUEST['__cliente__'],
            $_REQUEST['__luogo__'],
            $_REQUEST['__data__'],
            $_REQUEST['__ora__'] ?? NULL,
            $_REQUEST['__ore__'] ?? NULL,
            $_REQUEST['__p__'] ?? 0,
            $_REQUEST['__desc__'],
            $_REQUEST['__cad__'] ?? NULL,
            $_REQUEST['__datafine__'] ?? NULL,
            $_REQUEST['__nr__'] ?? 1,
            $_REQUEST['__gs__'] ?? NULL,
            $_REQUEST['__rm__'] ?? 1,
            $_REQUEST['__ra__'] ?? 1
        );

        // esito
        if( $result ) {
            $status['__status__'] = 'Pianificazione completata';
        } else {
            $status['__status__'] = 'Pianificazione NON completata: controllare i dati e la connessione';
        }

    } else {

        // parametri mancanti
        $status['__status__'] = 'NO';

    }

    // output
    if( ! defined( 'CRON_RUNNING' ) ) {
        buildJson( $status );
    }
