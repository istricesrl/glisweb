<?php

    /**
     * importa i comuni italiani dall'elenco ISTAT, una riga per iterazione
     *
     * Il job lo crea _src/_api/_task/_comuni.importazione.start.php, che scarica l'elenco dei comuni dell'ISTAT, ne tiene
     * le otto colonne che servono e le salva come dataset del job con jobDatasetScrivi(). A ogni iterazione il job rilegge
     * il dataset con jobDatasetLeggi() e scrive una riga: la regione ( sempre dello stato 1, l'Italia ), la provincia e il
     * comune, tutti con mysqlInsertRow(), che aggiorna la riga se esiste già; per questo il job si può rilanciare su un
     * database già popolato, e aggiorna nomi, sigle e codici catastali cambiati invece di duplicarli.
     *
     * Regione e provincia si scrivono una volta sola per job: al primo codice ISTAT che si incontra si fa l'upsert e
     * l'ID va nel workspace, in una mappa per codice ( id.regioni, id.provincie ), e le righe successive con lo stesso
     * codice lo riprendono da lì. La mappa non dipende dall'ordine delle righe: un dataset non ordinato per provincia
     * costa le stesse scritture di uno ordinato, e un codice nuovo fa sempre il suo upsert. Sono una ventina di regioni
     * e poco più di cento provincie, quindi il workspace resta piccolo, e senza la mappa ogni comune riscriveva regione e
     * provincia, con lo svuotamento della cache di tabella che mysqlInsertRow() fa a ogni scrittura.
     *
     * Le righe si contano in workspace.conteggi: scritte, saltate ( mancano il nome del comune o un codice ISTAT ) e
     * fallite ( una delle tre scritture non ha restituito un ID ); i numeri delle righe fallite, al massimo cento, vanno
     * in workspace.falliti, e una riga fallita non ferma il job. Una scrittura che fallisce ferma la riga lì: un comune
     * non si scrive senza la sua provincia, né una provincia senza la sua regione.
     *
     * Ogni riga del dataset è un array con le chiavi del tracciato del task: nome_regione, codice_istat_regione,
     * nome_provincia, sigla_auto, codice_istat_provincia, nome_comune, codice_istat_comune, codice_catasto_comune. Una
     * riga senza nome del comune si salta, con un avviso nel log job.
     *
     * NOTA fino al 02/12/2026, su glisweb, il task metteva il dataset in memcache sotto una chiave sua, scritta nel workspace
     * come key, e senza memcache non creava il job; se jobDatasetLeggi() non trova niente il job rilegge quindi ancora
     * quella chiave, così che i job creati dal task vecchio arrivino in fondo anche dopo l'aggiornamento.
     *
     * @file
     *
     */

    // inizializzo l'array del risultato
    $status = array();

    // verifiche formali
    if( ! defined( 'CRON_RUNNING' ) && ! defined( 'JOB_RUNNING' ) ) {

        // status
        $status['error'][] = 'questo job non supporta la modalità standalone';

        // output
        buildJson( $status );

    } elseif( empty( $job['id'] ) ) {

        // status
        $status['error'][] = 'ID job non trovato';

    } elseif( isset( $job['corrente'] ) && $job['corrente'] > $job['totale'] ) {

        // NOTA il confronto è >, non >=: vedi la sezione "Job in background" di _etc/_claude/_claude.framework.md

        // status
        $status['info'][] = 'iterazione a vuoto su job già completato';

    } else {

        // leggo il dataset salvato dal task
        $arr = jobDatasetLeggi( $job );

        // job creati dal task vecchio, col dataset in memcache sotto la chiave del workspace
        if( $arr === false && ! empty( $job['workspace']['key'] ) && ! empty( $cf['memcache']['connection'] ) ) {
            $arr = unserialize( memcacheRead( $cf['memcache']['connection'], $job['workspace']['key'] ) );
        }

        // senza dataset non c'è niente da fare
        if( ! is_array( $arr ) ) {

            // status
            $status['error'][] = 'dataset del job non trovato';

            // log
            logWrite( 'dataset non trovato per il job #' . $job['id'], 'job', LOG_ERR );

        } else {

            // attività di avvio
            if( empty( $job['corrente'] ) ) {

                // segno il totale delle cose da fare
                $job['totale'] = count( $arr );

                // avvio il contatore
                $job['corrente'] = 1;

                // timestamp di avvio
                if( empty( $job['timestamp_apertura'] ) ) {
                    mysqlQuery(
                        $cf['mysql']['connection'],
                        'UPDATE job SET totale = ?, timestamp_apertura = ? WHERE id = ?',
                        array(
                            array( 's' => $job['totale'] ),
                            array( 's' => time() ),
                            array( 's' => $job['id'] )
                        )
                    );
                }

                // azzero contatori e mappe degli ID
                $job['workspace']['conteggi'] = array( 'scritte' => 0, 'saltate' => 0, 'fallite' => 0 );
                $job['workspace']['falliti'] = array();
                $job['workspace']['id'] = array( 'regioni' => array(), 'provincie' => array() );

                // status
                $status['info'][] = 'righe trovate: ' . $job['totale'];

            } else {

                // incremento l'indice di lavoro
                $job['corrente']++;

            }

            // operazioni di chiusura, in un ramo alternativo al lavoro e idempotenti: vedi _src/_api/_job/_test.job.php
            if( empty( $job['totale'] ) || $job['corrente'] > $job['totale'] ) {

                // il file di spool del dataset non serve più
                jobDatasetPulisci( $job );

                // risultato, nel workspace che è l'unica cosa che il motore risalva
                $conteggi = ( isset( $job['workspace']['conteggi'] ) ) ? $job['workspace']['conteggi'] : array( 'scritte' => 0, 'saltate' => 0, 'fallite' => 0 );
                $job['workspace']['result']['label'] = 'comuni scritti: ' . $conteggi['scritte'] . ', saltati: ' . $conteggi['saltate'] . ', falliti: ' . $conteggi['fallite'];
                $job['workspace']['result']['conteggi'] = $conteggi;

                // scrivo la timestamp di completamento
                mysqlQuery(
                    $cf['mysql']['connection'],
                    'UPDATE job SET timestamp_completamento = ? WHERE id = ?',
                    array(
                        array( 's' => time() ),
                        array( 's' => $job['id'] )
                    )
                );

            } else {

                // aggiusto l'indice di lavoro (gli array partono da zero)
                $widx = $job['corrente'] - 1;

                // prelevo la riga da lavorare
                $row = $arr[ $widx ];

                // controlli formali e lavorazione riga
                if( empty( $row['nome_comune'] ) || empty( $row['codice_istat_regione'] ) || empty( $row['codice_istat_provincia'] ) || empty( $row['codice_istat_comune'] ) ) {

                    // log
                    logWrite( 'nome o codice ISTAT mancante alla riga #' . $widx . ' del job #' . $job['id'], 'job', LOG_WARNING );

                    // conteggio
                    $job['workspace']['conteggi']['saltate']++;

                    // status
                    $status['error'][] = 'nome o codice ISTAT non trovato alla riga #' . $widx;

                } else {

                    // codici ISTAT di regione e provincia
                    $cRegione = $row['codice_istat_regione'];
                    $cProvincia = $row['codice_istat_provincia'];

                    // scrivo la regione, se in questo job non l'ho ancora scritta
                    if( empty( $job['workspace']['id']['regioni'][ $cRegione ] ) ) {
                        $job['workspace']['id']['regioni'][ $cRegione ] = mysqlInsertRow(
                            $cf['mysql']['connection'],
                            array(
                                'id_stato' => 1,
                                'nome' => $row['nome_regione'],
                                'codice_istat' => $cRegione
                            ),
                            'regioni'
                        );
                    }

                    // ID della regione
                    $idRegione = $job['workspace']['id']['regioni'][ $cRegione ];

                    // scrivo la provincia, se c'è la regione e in questo job non l'ho ancora scritta
                    if( ! empty( $idRegione ) && empty( $job['workspace']['id']['provincie'][ $cProvincia ] ) ) {
                        $job['workspace']['id']['provincie'][ $cProvincia ] = mysqlInsertRow(
                            $cf['mysql']['connection'],
                            array(
                                'id_regione' => $idRegione,
                                'nome' => $row['nome_provincia'],
                                'sigla' => $row['sigla_auto'],
                                'codice_istat' => $cProvincia
                            ),
                            'provincie'
                        );
                    }

                    // ID della provincia
                    $idProvincia = ( empty( $idRegione ) ) ? NULL : $job['workspace']['id']['provincie'][ $cProvincia ];

                    // scrivo il comune, se c'è la provincia
                    $idComune = ( empty( $idProvincia ) ) ? NULL : mysqlInsertRow(
                        $cf['mysql']['connection'],
                        array(
                            'id_provincia' => $idProvincia,
                            'nome' => $row['nome_comune'],
                            'codice_istat' => $row['codice_istat_comune'],
                            'codice_catasto' => $row['codice_catasto_comune']
                        ),
                        'comuni'
                    );

                    // esito della riga
                    if( empty( $idComune ) ) {

                        // log
                        logWrite( 'scrittura fallita alla riga #' . $widx . ' del job #' . $job['id'] . ' ( regione ' . $idRegione . ', provincia ' . $idProvincia . ' )', 'job', LOG_ERR );

                        // conteggio, e numero della riga se l'elenco non è già lungo
                        $job['workspace']['conteggi']['fallite']++;
                        if( count( $job['workspace']['falliti'] ) < 100 ) {
                            $job['workspace']['falliti'][] = $widx;
                        }

                        // status
                        $status['error'][] = 'scrittura fallita alla riga #' . $widx;

                    } else {

                        // conteggio
                        $job['workspace']['conteggi']['scritte']++;

                        // status
                        $status['info'][] = 'comune ' . $row['nome_comune'] . ' scritto con ID ' . $idComune;

                    }

                }

                // aggiorno i valori di visualizzazione avanzamento
                //
                // ULTIMA cosa del ramo: e' la riga che dice "questa iterazione e' andata a buon fine"
                mysqlQuery(
                    $cf['mysql']['connection'],
                    'UPDATE job SET corrente = ? WHERE id = ?',
                    array(
                        array( 's' => $job['corrente'] ),
                        array( 's' => $job['id'] )
                    )
                );

            }

        }

    }
