<?php

    /**
     * Pota i job completati.
     *
     * Ogni job lanciato lascia la sua riga nella tabella `job`, col `workspace` JSON che a volte
     * pesa parecchio, e la riga resta anche dopo il completamento: questo task toglie quelle con
     * `timestamp_completamento` piu' vecchio della finestra di conservazione. I job non completati
     * ( in corso, in coda o piantati ) non li tocca mai: per quelli c'e' `_job.clean.php`, che e'
     * l'interruttore di emergenza e svuota tutto.
     *
     * La finestra si regola cosi', in ordine di precedenza:
     *
     *     ?giorni=N                                da richiesta
     *     $cf['job']['clean']['giorni']            da configurazione
     *     0                                        default: tutti i completati, come prima del 02/12/2026
     *
     * Il default resta zero perche' fino al 02/12/2026 il task non aveva finestra e cancellava ogni
     * job completato: chi lo ha in una pianificazione continua ad avere quel comportamento. Il cron
     * non passa parametri, quindi per una finestra nel giro di routine serve la configurazione.
     *
     * ⚠ NON basta scriverla in `src/config.json`: vale l'avvertenza di `_log.slow.clean.php`, ogni
     * runlevel travasa in `$cf` solo le sue chiavi, quindi servono due righe in un runlevel di progetto.
     *
     * Uso ( sempre via web: da CLI il bootstrap esce in silenzio ):
     *   /task/job.clean.completed                tutti i completati ( o la finestra di $cf )
     *   /task/job.clean.completed?giorni=30      tiene i completati negli ultimi 30 giorni
     *   /task/job.clean.completed?dryrun=1       anteprima, conta e non cancella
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

    // quanto si tiene
    $giorni = ( isset( $_REQUEST['giorni'] ) && is_scalar( $_REQUEST['giorni'] ) )
        ? intval( $_REQUEST['giorni'] )
        : ( ( ! empty( $cf['job']['clean']['giorni'] ) ) ? intval( $cf['job']['clean']['giorni'] ) : 0 );

    $dryrun = ( ! empty( $_REQUEST['dryrun'] ) );

    // una finestra negativa vale zero
    if( $giorni < 0 ) { $giorni = 0; }

    // completati prima della soglia; con zero giorni la soglia e' adesso, cioe' tutti
    $soglia = time() - ( $giorni * 86400 );

    $condizione = 'timestamp_completamento IS NOT NULL AND timestamp_completamento <= ?';
    $parametri = array( array( 's' => $soglia ) );

    // quanti sono
    $status['trovati'] = intval( mysqlSelectValue( $cf['mysql']['connection'], 'SELECT count(*) FROM job WHERE ' . $condizione, $parametri ) );
    $status['giorni'] = $giorni;

    // cancellazione
    if( $dryrun ) {
        $status['__status__'] = 'OK';
        $status['info'][] = 'anteprima: ' . $status['trovati'] . ' job completati da cancellare';
    } elseif( mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM job WHERE ' . $condizione, $parametri ) !== false ) {
        $status['__status__'] = 'OK';
        $status['info'][] = 'cancellati ' . $status['trovati'] . ' job completati' . ( ( $giorni > 0 ) ? ' da oltre ' . $giorni . ' giorni' : '' );
    } else {
        $status['__status__'] = 'NO';
    }

    // output
	if( ! defined( 'CRON_RUNNING' ) ) {
	    buildJson( $status );
	}
