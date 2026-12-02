<?php

    /**
     * importa le anagrafiche da un file CSV, una riga per iterazione
     *
     * Il job lo crea _src/_api/_task/_anagrafica.importazione.start.php, che scrive nel workspace il percorso del file,
     * relativo a DIR_BASE ( workspace.file ). Al primo giro il job legge il file con csvFile2array() e parcheggia le
     * righe con jobDatasetScrivi(); ai giri successivi le rilegge con jobDatasetLeggi(), e se il dataset si è perso le
     * rilegge dal file. Il dataset non sta nel workspace perché il workspace si risalva nel database a ogni iterazione, e
     * un CSV di qualche migliaio di righe lo renderebbe enorme; il 12/09/2026 un dataset di 7,13 MB è stato rifiutato da
     * memcache, ed è per questo che jobDatasetScrivi() ripiega su un file di spool.
     *
     * Un job che non può partire ( file non indicato, inesistente, non leggibile ) si chiude subito, con un errore nel log
     * job: lasciato aperto verrebbe ripreso a ogni passata del cron senza poter mai arrivare in fondo.
     *
     * Per ogni riga si scrive una nuova anagrafica, con la tipologia dedotta dai campi: pubblica amministrazione se c'è il
     * codice IPA, persona giuridica se c'è la denominazione, persona fisica se c'è il cognome. Poi, se nella riga ci sono:
     *
     * - indirizzo e comune: l'indirizzo, associato all'anagrafica col ruolo 1; il comune si cerca per nome, preferendo
     *   quello della provincia e poi dello stato indicati, e se non si trova l'indirizzo si scrive lo stesso, col nome del
     *   comune nella località;
     * - categorie: le associazioni con le categorie, cercate per etichetta o per ID;
     * - mail, pec, telefoni, mobile, url: i recapiti, uno per valore;
     * - username: l'account, con la password della riga o una casuale, collegato alla prima mail ( o PEC ) della riga e
     *   iscritto ai gruppi indicati, creati se non esistono; con notify = mail si accoda la mail NOTIFICA_NUOVO_ACCOUNT.
     *
     * I campi con più valori ( categorie, mail, pec, telefoni, mobile, url, gruppi ) li separano con la pipe. Il tracciato
     * completo è in _usr/_examples/_lib/_csv.tools/anagrafica.import.csv.
     *
     * Una riga senza nessuno fra codice, codice fiscale e partita IVA, o senza nessuno fra nome, cognome e denominazione,
     * si salta; una riga la cui anagrafica non si scrive fallisce, e i numeri delle righe fallite, al massimo cento, vanno
     * in workspace.falliti. Le righe si contano in workspace.conteggi ( scritte, saltate, fallite ), e una riga fallita non
     * ferma il job. Ogni riga scrive un'anagrafica nuova: il job non riconosce quelle che esistono già, quindi rilanciato
     * sullo stesso file le duplica.
     *
     * Un CSV compatibile si ottiene da un database glisweb con una query come questa ( i replace tolgono gli a capo e le
     * tabulazioni che romperebbero il file ):
     *
     * SELECT
     *   trim( replace( replace( replace( anagrafica.nome, '\r', '' ), '\n', '' ), '\t', '' ) ) AS nome,
     *   trim( replace( replace( replace( anagrafica.cognome, '\r', '' ), '\n', '' ), '\t', '' ) ) AS cognome,
     *   trim( replace( replace( replace( anagrafica.denominazione, '\r', '' ), '\n', '' ), '\t', '' ) ) AS denominazione,
     *   trim( replace( replace( replace( anagrafica.codice, '\r', '' ), '\n', '' ), '\t', '' ) ) AS codice,
     *   trim( replace( replace( replace( anagrafica.partita_iva, '\r', '' ), '\n', '' ), '\t', '' ) ) AS partita_iva,
     *   trim( replace( replace( replace( anagrafica.codice_fiscale, '\r', '' ), '\n', '' ), '\t', '' ) ) AS codice_fiscale
     * FROM anagrafica
     *
     * NOTA fino al 02/12/2026, su glisweb, la colonna url scriveva per sbaglio l'ultimo numero di telefono della riga, e
     * l'account si collegava all'ultima mail scritta, cioè alla PEC quando c'era: i dati importati prima vanno controllati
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

        // leggo il dataset parcheggiato al primo giro
        $arr = jobDatasetLeggi( $job );

        // al primo giro, o se il dataset si è perso, lo leggo dal file
        if( $arr === false ) {

            // file da importare
            $file = ( isset( $job['workspace']['file'] ) ) ? $job['workspace']['file'] : NULL;

            // il file deve esserci ed essere leggibile
            if( empty( $file ) ) {
                $errore = 'file da importare non indicato nel workspace';
            } elseif( ! file_exists( DIR_BASE . $file ) ) {
                $errore = 'file da importare non trovato: ' . $file;
            } elseif( ! is_readable( DIR_BASE . $file ) ) {
                $errore = 'file da importare non leggibile: ' . $file;
            } else {

                // leggo il file
                $arr = csvFile2array( $file, NULL );

                // lo parcheggio per i giri successivi
                $salvataggio = jobDatasetScrivi( $job, $arr );

                // esito del salvataggio, nel workspace perché resti visibile
                $job['workspace']['dataset'] = $salvataggio;

                // status
                $status['info'][] = 'file: ' . $file;

            }

        }

        // senza righe da leggere il job non può partire, e si chiude
        if( ! is_array( $arr ) ) {

            // status
            $status['error'][] = ( isset( $errore ) ) ? $errore : 'file da importare non leggibile come CSV';

            // log
            logWrite( 'job #' . $job['id'] . ' chiuso senza importare: ' . end( $status['error'] ), 'job', LOG_ERR );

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

                // azzero i contatori
                $job['workspace']['conteggi'] = array( 'scritte' => 0, 'saltate' => 0, 'fallite' => 0 );
                $job['workspace']['falliti'] = array();

                // status
                $status['info'][] = 'righe trovate: ' . $job['totale'];
                if( ! empty( $arr[0] ) ) {
                    $status['info'][] = 'colonne trovate: ' . implode( ', ', array_keys( $arr[0] ) );
                }

            } else {

                // incremento l'indice di lavoro
                $job['corrente']++;

            }

            // operazioni di chiusura, in un ramo alternativo al lavoro e idempotenti: vedi _src/_api/_job/_test.job.php
            if( empty( $job['totale'] ) || $job['corrente'] > $job['totale'] ) {

                // il dataset non serve più
                jobDatasetPulisci( $job );

                // risultato, nel workspace che è l'unica cosa che il motore risalva
                $conteggi = ( isset( $job['workspace']['conteggi'] ) ) ? $job['workspace']['conteggi'] : array( 'scritte' => 0, 'saltate' => 0, 'fallite' => 0 );
                $job['workspace']['result']['label'] = 'anagrafiche scritte: ' . $conteggi['scritte'] . ', saltate: ' . $conteggi['saltate'] . ', fallite: ' . $conteggi['fallite'];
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

                // prelevo la riga da lavorare, coi valori ripuliti dagli spazi
                $row = array_map( 'trim', $arr[ $widx ] );

                // controlli formali e lavorazione riga
                if( ( empty( $row['codice'] ) && empty( $row['codice_fiscale'] ) && empty( $row['partita_iva'] ) )
                    || ( empty( $row['nome'] ) && empty( $row['cognome'] ) && empty( $row['denominazione'] ) ) ) {

                    // log
                    logWrite( 'codice o nome mancante alla riga #' . $widx . ' del job #' . $job['id'], 'job', LOG_WARNING );

                    // conteggio
                    $job['workspace']['conteggi']['saltate']++;

                    // status
                    $status['error'][] = 'codice o nome non trovato alla riga #' . $widx;

                } else {

                    // tipologia dell'anagrafica, dedotta dai campi presenti
                    if( ! empty( $row['codice_ipa'] ) ) {
                        $tipologia = 'se_pubblica_amministrazione';
                    } elseif( ! empty( $row['denominazione'] ) ) {
                        $tipologia = 'se_persona_giuridica';
                    } elseif( ! empty( $row['cognome'] ) ) {
                        $tipologia = 'se_persona_fisica';
                    } else {
                        $tipologia = NULL;
                    }

                    // ID della tipologia
                    $idTipologia = ( empty( $tipologia ) ) ? NULL : mysqlSelectCachedValue(
                        $cf['memcache']['connection'],
                        $cf['mysql']['connection'],
                        'SELECT min( id ) FROM tipologie_anagrafica WHERE ' . $tipologia . ' IS NOT NULL'
                    );

                    // scrivo l'anagrafica
                    $idAnagrafica = mysqlInsertRow(
                        $cf['mysql']['connection'],
                        array(
                            'id' => NULL,
                            'id_tipologia' => $idTipologia,
                            'codice' => ( ( empty( $row['codice'] ) ) ? NULL : $row['codice'] ),
                            'nome' => ( ( empty( $row['nome'] ) ) ? NULL : $row['nome'] ),
                            'cognome' => ( ( empty( $row['cognome'] ) ) ? NULL : $row['cognome'] ),
                            'denominazione' => ( ( empty( $row['denominazione'] ) ) ? NULL : $row['denominazione'] ),
                            'partita_iva' => ( ( empty( $row['partita_iva'] ) ) ? NULL : $row['partita_iva'] ),
                            'codice_fiscale' => ( ( empty( $row['codice_fiscale'] ) ) ? NULL : $row['codice_fiscale'] ),
                            'codice_sdi' => ( ( empty( $row['codice_sdi'] ) ) ? NULL : $row['codice_sdi'] ),
                            'codice_ipa' => ( ( empty( $row['codice_ipa'] ) ) ? NULL : $row['codice_ipa'] ),
                            'note' => ( ( empty( $row['note'] ) ) ? NULL : $row['note'] ),
                            'note_commerciali' => ( ( empty( $row['note_commerciali'] ) ) ? NULL : $row['note_commerciali'] )
                        ),
                        'anagrafica'
                    );

                    // senza anagrafica il resto della riga non ha a cosa attaccarsi
                    //
                    // NOTA il 03/09/2026, su un deploy senza la colonna anagrafica.codice_ipa, l'INSERT falliva e la riga
                    // proseguiva lo stesso: in anagrafica_indirizzi sono rimaste tre righe con id_anagrafica NULL
                    if( empty( $idAnagrafica ) ) {

                        // log
                        logWrite( 'anagrafica non scritta alla riga #' . $widx . ' del job #' . $job['id'] . ': ' . print_r( $row, true ), 'job', LOG_ERR );

                        // conteggio, e numero della riga se l'elenco non è già lungo
                        $job['workspace']['conteggi']['fallite']++;
                        if( count( $job['workspace']['falliti'] ) < 100 ) {
                            $job['workspace']['falliti'][] = $widx;
                        }

                        // status
                        $status['error'][] = 'anagrafica non scritta alla riga #' . $widx;

                    } else {

                        // conteggio
                        $job['workspace']['conteggi']['scritte']++;

                        // status
                        $status['info'][] = 'anagrafica scritta con ID ' . $idAnagrafica . ' alla riga #' . $widx;

                        // indirizzo
                        if( ! empty( $row['indirizzo'] ) && ! empty( $row['comune'] ) ) {

                            // provincia e stato servono a scegliere fra i comuni omonimi
                            $provincia = ( isset( $row['provincia'] ) ) ? $row['provincia'] : '';
                            $stato = ( isset( $row['stato'] ) ) ? $row['stato'] : '';

                            // cerco il comune
                            //
                            // NOTA fino al 12/09/2026 si prendeva il primo comune col nome indicato, e i comuni omonimi
                            // ( ce ne sono in province e stati diversi ) finivano nel posto sbagliato; ora a parità di nome
                            // vince quello della provincia indicata, poi quello dello stato indicato ( per nome o per
                            // codice ISO ), e a parità di tutto il più vecchio, così che il risultato sia sempre lo stesso
                            $idComune = mysqlSelectValue(
                                $cf['mysql']['connection'],
                                'SELECT comuni.id FROM comuni '
                               .'LEFT JOIN provincie ON provincie.id = comuni.id_provincia '
                               .'LEFT JOIN regioni ON regioni.id = provincie.id_regione '
                               .'LEFT JOIN stati ON stati.id = regioni.id_stato '
                               .'WHERE comuni.nome = ? '
                               .'ORDER BY ( provincie.sigla = ? ) DESC, ( stati.nome = ? OR stati.iso31661alpha2 = ? ) DESC, comuni.id ASC '
                               .'LIMIT 1',
                                array(
                                    array( 's' => $row['comune'] ),
                                    array( 's' => $provincia ),
                                    array( 's' => $stato ),
                                    array( 's' => $stato )
                                )
                            );

                            // comune non trovato: l'indirizzo si scrive lo stesso, col comune nella località
                            if( empty( $idComune ) ) {

                                // log
                                logWrite( 'comune non trovato: ' . $row['comune'] . ' ( ' . $provincia . ', ' . $stato . ' ) alla riga #' . $widx . ' del job #' . $job['id'], 'geografia/comuni', LOG_WARNING );

                                // status
                                $status['error'][] = 'comune ' . $row['comune'] . ' non trovato alla riga #' . $widx;

                            }

                            // scrivo l'indirizzo, o riprendo quello identico che c'è già
                            $idIndirizzo = mysqlInsertRow(
                                $cf['mysql']['connection'],
                                array(
                                    'id' => NULL,
                                    'indirizzo' => $row['indirizzo'],
                                    'civico' => ( ( empty( $row['civico'] ) ) ? NULL : $row['civico'] ),
                                    'cap' => ( ( empty( $row['cap'] ) ) ? NULL : $row['cap'] ),
                                    'id_comune' => ( ( empty( $idComune ) ) ? NULL : $idComune ),
                                    'localita' => ( ( empty( $idComune ) ) ? $row['comune'] : ( ( empty( $row['localita'] ) ) ? NULL : $row['localita'] ) )
                                ),
                                'indirizzi',
                                true,
                                false,
                                array( 'indirizzo', 'civico', 'cap', 'id_comune', 'localita' )
                            );

                            // associo l'indirizzo all'anagrafica
                            if( empty( $idIndirizzo ) ) {

                                // status
                                $status['error'][] = 'indirizzo non scritto alla riga #' . $widx;

                            } else {

                                // associazione
                                $idAssociazione = mysqlInsertRow(
                                    $cf['mysql']['connection'],
                                    array(
                                        'id' => NULL,
                                        'id_anagrafica' => $idAnagrafica,
                                        'id_indirizzo' => $idIndirizzo,
                                        'id_ruolo' => 1
                                    ),
                                    'anagrafica_indirizzi'
                                );

                                // il job non passa da controller(), quindi i campi derivati dell'indirizzo si sincronizzano qui
                                if( function_exists( 'sincronizzaIndirizzoInline' ) ) {
                                    sincronizzaIndirizzoInline( $idIndirizzo );
                                }

                                // status
                                if( empty( $idAssociazione ) ) {
                                    $status['error'][] = 'indirizzo non associato alla riga #' . $widx;
                                }

                            }

                        }

                        // categorie
                        if( ! empty( $row['categorie'] ) ) {
                            foreach( array_filter( array_map( 'trim', explode( '|', $row['categorie'] ) ) ) as $categoria ) {

                                // cerco la categoria per etichetta o per ID
                                $idCategoria = mysqlSelectValue(
                                    $cf['mysql']['connection'],
                                    'SELECT id FROM categorie_anagrafica_view WHERE __label__ = ? OR id = ?',
                                    array(
                                        array( 's' => $categoria ),
                                        array( 's' => $categoria )
                                    )
                                );

                                // associo la categoria, se c'è
                                if( empty( $idCategoria ) ) {
                                    $status['error'][] = 'categoria ' . $categoria . ' non trovata alla riga #' . $widx;
                                } else {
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

                        // recapiti: colonna del CSV => tabella, campo del valore e campi fissi
                        $recapiti = array(
                            'mail' => array( 'mail', 'indirizzo', array( 'id_ruolo' => 1, 'se_pec' => NULL ) ),
                            'pec' => array( 'mail', 'indirizzo', array( 'id_ruolo' => 1, 'se_pec' => 1 ) ),
                            'telefoni' => array( 'telefoni', 'numero', array( 'id_tipologia' => 1 ) ),
                            'mobile' => array( 'telefoni', 'numero', array( 'id_tipologia' => 2 ) ),
                            'url' => array( 'url', 'url', array( 'id_tipologia' => 1 ) )
                        );

                        // la prima mail scritta, per l'account: una mail ordinaria vince sulla PEC
                        $mail = array();

                        // scrivo i recapiti
                        foreach( $recapiti as $colonna => $recapito ) {
                            if( ! empty( $row[ $colonna ] ) ) {
                                foreach( array_filter( array_map( 'trim', explode( '|', $row[ $colonna ] ) ) ) as $valore ) {

                                    // scrivo il recapito
                                    $idRecapito = mysqlInsertRow(
                                        $cf['mysql']['connection'],
                                        array_merge(
                                            array( 'id' => NULL, 'id_anagrafica' => $idAnagrafica, $recapito[1] => $valore ),
                                            $recapito[2]
                                        ),
                                        $recapito[0]
                                    );

                                    // ricordo la prima mail, se non ne ho già una
                                    if( ! empty( $idRecapito ) && $recapito[0] == 'mail' && empty( $mail ) ) {
                                        $mail = array( 'id' => $idRecapito, 'indirizzo' => $valore );
                                    }

                                }
                            }
                        }

                        // account
                        if( ! empty( $row['username'] ) ) {

                            // se la password non è indicata, ne creo una casuale
                            if( empty( $row['password'] ) ) {
                                $row['password'] = getPassword();
                            }

                            // scrivo l'account
                            //
                            // NOTA uno username che esiste già fa fallire la scrittura, e l'anagrafica resta senza account
                            $idAccount = mysqlInsertRow(
                                $cf['mysql']['connection'],
                                array(
                                    'id' => NULL,
                                    'id_anagrafica' => $idAnagrafica,
                                    'id_mail' => ( ( empty( $mail['id'] ) ) ? NULL : $mail['id'] ),
                                    'username' => $row['username'],
                                    'password' => passwordHash( $row['password'] ),
                                    'se_attivo' => 1
                                ),
                                'account'
                            );

                            // gruppi e notifica, solo se l'account c'è
                            if( empty( $idAccount ) ) {

                                // log
                                logWrite( 'account ' . $row['username'] . ' non scritto alla riga #' . $widx . ' del job #' . $job['id'], 'job', LOG_ERR );

                                // status
                                $status['error'][] = 'account ' . $row['username'] . ' non scritto alla riga #' . $widx;

                            } else {

                                // iscrivo l'account ai gruppi, creandoli se non esistono
                                if( ! empty( $row['gruppi'] ) ) {
                                    foreach( array_filter( array_map( 'trim', explode( '|', $row['gruppi'] ) ) ) as $gruppo ) {

                                        // ID del gruppo
                                        $idGruppo = mysqlInsertRow(
                                            $cf['mysql']['connection'],
                                            array(
                                                'id' => NULL,
                                                'nome' => $gruppo
                                            ),
                                            'gruppi'
                                        );

                                        // iscrizione
                                        mysqlInsertRow(
                                            $cf['mysql']['connection'],
                                            array(
                                                'id' => NULL,
                                                'id_account' => $idAccount,
                                                'id_gruppo' => $idGruppo
                                            ),
                                            'account_gruppi'
                                        );

                                    }
                                }

                                // notifica via mail, se richiesta e se l'anagrafica ha una mail
                                if( isset( $row['notify'] ) && $row['notify'] == 'mail' && ! empty( $mail['indirizzo'] ) ) {
                                    queueMailFromTemplate(
                                        $cf['mysql']['connection'],
                                        $cf['mail']['tpl']['NOTIFICA_NUOVO_ACCOUNT'],
                                        array( 'dt' => $row, 'ct' => $ct ),
                                        strtotime( '-1 minute' ),
                                        array( trim( ( isset( $row['nome'] ) ? $row['nome'] : '' ) . ' ' . ( isset( $row['cognome'] ) ? $row['cognome'] : '' ) ) => $mail['indirizzo'] ),
                                        $cf['localization']['language']['ietf']
                                    );
                                }

                            }

                        }

                        // aggiorno la vista statica dell'anagrafica
                        if( function_exists( 'updateAnagraficaViewStatic' ) ) {
                            updateAnagraficaViewStatic( $idAnagrafica );
                        }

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
