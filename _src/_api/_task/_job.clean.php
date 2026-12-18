<?php

    /**
     * Svuota la tabella dei job: e' l'interruttore di emergenza.
     *
     * Fa `DELETE FROM job` senza condizioni, quindi distrugge TUTTI i job: quelli completati, quelli
     * in coda e quelli in corso, col loro `workspace`, cioe' l'unico posto dove un job tiene lo stato
     * fra un'iterazione e l'altra. Un job in corso perde l'avanzamento e non si puo' riprendere: va
     * rilanciato da capo, e quello che aveva gia' scritto ( righe importate, file generati ) resta
     * dov'e', a meta'. Non c'e' anteprima e non c'e' modo di tornare indietro.
     *
     * Quando si usa: solo a mano, quando la coda e' fuori controllo e i job vanno fermati tutti
     * insieme, p.es. un job impazzito che si rilancia da solo o una coda di migliaia di job sbagliati.
     * Prima di lanciarlo si guarda cosa c'e' in corso ( `SELECT id, nome, job FROM job WHERE
     * timestamp_completamento IS NULL` ), perche' sono quelli che si perdono. Per la pulizia di
     * routine c'e' `_job.clean.completed.php`, che toglie solo i completati e non tocca gli altri.
     *
     * ⚠ NON va in nessun cron, in nessuna pianificazione e in nessuna finestra di routine: un giro
     * periodico ammazzerebbe a ogni passata i job lunghi che stanno lavorando. Per questo, lanciato
     * dal cron, il task rifiuta e non cancella niente.
     *
     * Uso ( sempre via web, a mano ):
     *   /task/job.clean
     *
     * @file
     */

    // inclusione del framework
	if( ! defined( 'CRON_RUNNING' ) ) {
	    require '../../_config.php';
	}

    // verifica dei privilegi
    checkTaskPrivilege( 'GESTIONE_SISTEMA' );

    // inizializzo l'array del risultato
	$status = array();

    // svuoto la coda, ma mai dal cron
    if( defined( 'CRON_RUNNING' ) ) {
        $status['__status__'] = 'NO';
        $status['err'][] = 'job.clean svuota anche i job in corso e non si lancia dal cron: per la routine usare job.clean.completed';
        logWrite( 'job.clean lanciato dal cron, rifiutato', 'job', LOG_ERR );
    } elseif( mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM job' ) !== false ) {
        $status['__status__'] = 'OK';
        logWrite( 'tabella job svuotata a mano', 'job', LOG_WARNING );
    } else {
        $status['__status__'] = 'NO';
    }

    // output
	if( ! defined( 'CRON_RUNNING' ) ) {
	    buildJson( $status );
	}
