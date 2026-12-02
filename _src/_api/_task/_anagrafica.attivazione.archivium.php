<?php

    /**
     * registra un'anagrafica del database come azienda su Archivium
     *
     * Questo task chiama archiviumPostInsertAzienda() ( _src/_lib/_archivium.utils.php ) sull'anagrafica indicata dal
     * parametro id, e restituisce in JSON quello che la funzione restituisce; il codice assegnato da Archivium finisce
     * in anagrafica.codice_archivium. Servono il privilegio GESTIONE_ACCOUNT per eseguire il task e il privilegio
     * INVIO_ANAGRAFICA_ARCHIVIUM per l'invio: senza il secondo, o senza id, il task non chiama Archivium e restituisce
     * un array vuoto. Il profilo Archivium usato è quello dello stato corrente ( _src/_config/_560.archivium.php ).
     *
     * Uso:
     *   /task/anagrafica.attivazione.archivium?id=<id anagrafica>
     *
     * @file
     *
     */

    // inclusione del framework
	if( ! defined( 'CRON_RUNNING' ) ) {
	    require '../../_config.php';
	}

    // verifica dei privilegi
    checkTaskPrivilege( 'GESTIONE_ACCOUNT' );

    // inizializzo l'array del risultato
	$status = array();

    // log
	logWrite( 'invio anagrafica ad Archivium', 'archivium', LOG_NOTICE );

    // esportazione azienda in Archivium
    if( getPrivilege( 'INVIO_ANAGRAFICA_ARCHIVIUM' ) ) {

        // verifica se l'anagrafica è presente
        if( isset( $_REQUEST['id'] ) ) {
            $status = archiviumPostInsertAzienda( $_REQUEST['id'] );
        }

    }

    // output
	if( ! defined( 'CRON_RUNNING' ) ) {
	    buildJson( $status );
	}
