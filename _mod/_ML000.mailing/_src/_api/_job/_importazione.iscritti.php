<?php

    /**
     * importazione degli iscritti da CSV
     *
     * Legge un CSV con le colonne nome, cognome, denominazione, codice, codice_fiscale, sesso, mail, categorie e
     * liste ( categorie e liste separate da pipe ), crea o ritrova anagrafica e indirizzo, e iscrive l'indirizzo
     * alle liste, creandole se non esistono. Si avvia con `_importazione.iscritti.start.php`.
     *
     * Se il workspace porta una `lista` ( per nome o per id, come nel job di MailChimp ) ogni indirizzo viene
     * iscritto anche a quella, e la colonna liste diventa facoltativa: è l'importazione dagli strumenti della
     * singola lista, dove la lista è quella aperta e chiederla di nuovo nel file sarebbe solo un'occasione di errore.
     *
     * Rispetto a `_7000.mailing` indirizzo, lista e iscrizione si cercano prima di inserirli, quindi reimportare
     * lo stesso file non crea doppioni ( che poi ricevevano la newsletter due volte ), e la condizione sul codice
     * fiscale controlla che ci sia invece che manchi.
     *
     */

    /* CODICE PRINCIPALE DEL JOB */

    // verifiche formali
    if( ! defined( 'CRON_RUNNING' ) && ! defined( 'JOB_RUNNING' ) ) {

        // status
        $job['workspace']['status']['error'][] = 'questo job non supporta la modalità standalone';

        // output
        buildJson( $job['workspace']['status'] );

    } elseif( empty( $job['id'] ) ) {

        // status
        $job['workspace']['status']['error'][] = 'ID job non trovato';

    } elseif( isset( $job['corrente'] ) && $job['corrente'] > $job['totale'] ) {

        // status
        $job['workspace']['status']['info'][] = 'iterazione a vuoto su job completato';

    } elseif( ! isset( $job['workspace']['file'] ) || empty( $job['workspace']['file'] ) ) {

        // status
        $job['workspace']['status']['error'][] = 'questo job richiede un file su cui lavorare';

    } elseif( ! file_exists( DIR_BASE . $job['workspace']['file'] ) ) {

        // status
        $job['workspace']['status']['error'][] = 'impossibile trovare il file ' . $job['workspace']['file'];

    } elseif( ! is_readable( DIR_BASE . $job['workspace']['file'] ) ) {

        // status
        $job['workspace']['status']['error'][] = 'impossibile leggere il file ' . $job['workspace']['file'];

    } else {

        // attività di avvio
        if( empty( $job['corrente'] ) ) {

            // inizializzo l'array
            $arr = csvFile2array( $job['workspace']['file'], NULL );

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

            // status
            $job['workspace']['status']['info'][] = 'file: ' . $job['workspace']['file'];
            $job['workspace']['status']['info'][] = 'requisiti formali soddisfatti, inizializzo il job';
            $job['workspace']['status']['info'][] = 'righe trovate: ' . $job['totale'];
            $job['workspace']['status']['info'][] = 'colonne trovate: ' . implode( ', ', array_keys( $arr[0] ) );

        } else {

            // leggo la lista
            $arr = csvFile2array( $job['workspace']['file'], NULL );

            // incremento l'indice di lavoro
            $job['corrente']++;

        }

        // operazioni di chiusura
        if( empty( $job['totale'] ) || $job['corrente'] > $job['totale'] ) {

            // scrivo la timestamp di completamento
            $jobs = mysqlQuery(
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

            // controlli formali
            if( ( ! isset( $row['liste'] ) || empty( $row['liste'] ) ) && empty( $job['workspace']['lista'] ) ) {

                // status
                $job['workspace']['status']['error'][] = 'nome lista non settato per la riga ' . $job['corrente'];

#            } elseif( ( ! isset( $row['id'] ) || empty( $row['id'] ) ) && ( ! isset( $row['codice'] ) || empty( $row['codice'] ) ) && ( ! isset( $row['codice_fiscale'] ) || empty( $row['codice_fiscale'] ) ) ) {
#
#                // status
#                $job['workspace']['status']['error'][] = 'codice utente e codice fiscale non settati per la riga ' . $job['corrente'];

            } elseif( ! isset( $row['mail'] ) || empty( $row['mail'] ) ) {

                // status
                $job['workspace']['status']['error'][] = 'mail non settato per la riga ' . $job['corrente'];

            } else {

                // trovo l'ID dell'anagrafica
                if( ( isset( $row['id'] ) && ! empty( $row['id'] ) ) || ( isset( $row['codice'] ) && ! empty( $row['codice'] ) ) || ( isset( $row['codice_fiscale'] ) && ! empty( $row['codice_fiscale'] ) ) ) {
                $idAnagrafica = mysqlInsertRow(
                    $cf['mysql']['connection'],
                    array(
                        'id' => ( ! empty( $row['id'] ) ) ? $row['id'] : NULL,
                        'codice' => ( ! empty( $row['codice'] ) ) ? $row['codice'] : NULL,
                        'codice_fiscale' => ( ! empty( $row['codice_fiscale'] ) ) ? $row['codice_fiscale'] : NULL,
                        'nome' => $row['nome'],
                        'cognome' => $row['cognome'],
                        'denominazione' => $row['denominazione'],
                        'sesso' => ( ! empty( $row['sesso'] ) ) ? $row['sesso'] : NULL
                    ),
                    'anagrafica'
                );
                } else {
                    $idAnagrafica = NULL;
                }

                // se sono presenti delle categorie...
                if( isset( $row['categorie'] ) && ! empty( $row['categorie'] ) ) {

                    // esplodo le categorie per pipe
                    $categorie = explode( '|', $row['categorie'] );

                    // per ogni categoria...
                    foreach( $categorie as $categoria ) {

                        // trovo l'ID della categoria
                        $idCategoria = mysqlSelectValue(
                            $cf['mysql']['connection'],
                            'SELECT id FROM categorie_anagrafica_view WHERE __label__ = ?',
                            array( array( 's' => $categoria ) )
                        );

                        // inserisco la categoria
                        if( ! empty( $idCategoria ) ) {
                            mysqlInsertRow(
                                $cf['mysql']['connection'],
                                array(
                                    'id' => NULL,
                                    'id_anagrafica' => $idAnagrafica,
                                    'id_categoria' => $idCategoria
                                ),
                                'anagrafica_categorie'
                            );
                        }

                    }

                }

                // trovo l'ID della mail
                $idMail = mysqlInsertRow(
                    $cf['mysql']['connection'],
                    array(
                        'id' => NULL,
                        'id_anagrafica' => $idAnagrafica,
                        'indirizzo' => $row['mail'],
                        'se_pec' => NULL
                    ),
                    'mail',
                    true,
                    false,
                    array(
                        'id_anagrafica',
                        'indirizzo'
                    )
                );

                // esplodo le liste per pipe
                $liste = ( isset( $row['liste'] ) && ! empty( $row['liste'] ) ) ? explode( '|', $row['liste'] ) : array();

                // aggiungo la lista indicata nel workspace
                if( ! empty( $job['workspace']['lista'] ) ) {
                    $liste[] = $job['workspace']['lista'];
                }

                // se sono presenti delle liste...
                if( ! empty( $liste ) ) {

                    // per ogni lista...
                    foreach( $liste as $lista ) {

                        // trovo l'ID della lista
                        if( is_numeric( $lista ) ) {
                            $idLista = $lista;
                        } else {
                            $idLista = mysqlInsertRow(
                                $cf['mysql']['connection'],
                                array(
                                    'id' => NULL,
                                    'nome' => $lista
                                ),
                                'liste',
                                true,
                                false,
                                array(
                                    'nome'
                                )
                            );
                        }

                        // iscrivo la mail alla lista
                        $idIscrizione = mysqlInsertRow(
                            $cf['mysql']['connection'],
                            array(
                                'id' => NULL,
                                'id_lista' => $idLista,
                                'id_mail' => $idMail
                            ),
                            'liste_mail',
                            true,
                            false,
                            array(
                                'id_lista',
                                'id_mail'
                            )
                        );

                    }

                }

            }

            // aggiorno i valori di visualizzazione avanzamento
            $jobs = mysqlQuery(
                $cf['mysql']['connection'],
                'UPDATE job SET corrente = ? WHERE id = ?',
                array(
                    array( 's' => $job['corrente'] ),
                    array( 's' => $job['id'] )
                )
            );

        }

    }

    /* FINE CODICE PRINCIPALE DEL JOB */
