<?php

    /**
     * normalizzazione degli indirizzi inseriti a mano
     *
     * Questo task normalizza una riga di `anagrafica_indirizzi` a ogni chiamata: prende una riga che ha l'indirizzo
     * scritto in linea ma non è ancora collegata alla geografia ( `id_indirizzo` vuoto ), ne ricava il comune, cerca o
     * crea la riga corrispondente in `indirizzi` e ci collega la riga di anagrafica. L'indirizzo si legge in due modi:
     *
     * - se il campo `indirizzo` contiene il carattere `|`, è un indirizzo importato nel formato
     *   `indirizzo | civico | localita | cap | comune [ | [ provincia | ] stato ]`, p.es.
     *   `via Dalle Scatole | 231 | zona ind. Lavoro Sodo | 12345 | Chisslè | BO | IT`; senza stato vale `IT`;
     * - altrimenti si usano i campi in linea della riga ( `indirizzo`, `civico`, `localita`, `cap`, `id_comune` ).
     *
     * Una riga che non si riesce a normalizzare ( comune mancante, non trovato o ambiguo, formato non riconosciuto )
     * viene marcata in `note_elaborazione` col motivo e non viene più ripresa finché qualcuno non ne cambia l'indirizzo
     * a mano: il marcatore lo toglie `_src/_inc/_controllers/_anagrafica.indirizzi.before.php` di questo modulo. Le
     * righe ancora da normalizzare si vedono nella pagina `anagrafica.archivio.anagrafica.indirizzi.normalizzazione.view`.
     *
     * Se l'anagrafica ha già lo stesso indirizzo, la riga è un doppione e viene cancellata; se però un documento la usa
     * come sede, la cancellazione non si può fare e la riga viene marcata come doppione da sistemare a mano. Alla prima
     * sede di un'anagrafica che non ne ha una legale si assegna il ruolo di sede legale.
     *
     * Con `?id=<id>` il task lavora su quella riga sola, anche se è marcata: serve per ritentarla a mano e ai test.
     *
     * NOTA la sincronizzazione dei campi in linea con la riga di `indirizzi` la fa sincronizzaIndirizzoInline(), perché
     * qui le scritture non passano da controller() e i finally non scattano.
     *
     * @file
     *
     */

    // inclusione del framework
    if( ! defined( 'CRON_RUNNING' ) ) {
        if( ! defined( 'INCLUDE_SUBDIR' ) ) {
            require '../../../../../_src/_config.php';
        } else {
            require INCLUDE_SUBDIR . '_config.php';
        }
    }

    // verifica dei privilegi
    checkTaskPrivilege( 'GESTIONE_ANAGRAFICA' );

    // inizializzo l'array del risultato
    $status = array();

    // pulizia delle righe vuote
    // NOTA una riga senza indirizzo e senza collegamento non descrive niente, ma se un documento la usa come sede resta
    mysqlQuery(
        $cf['mysql']['connection'],
        'DELETE FROM anagrafica_indirizzi WHERE id_indirizzo IS NULL AND indirizzo IS NULL '.
        'AND NOT EXISTS ( SELECT 1 FROM documenti WHERE documenti.id_sede_emittente = anagrafica_indirizzi.id '.
        'OR documenti.id_sede_destinatario = anagrafica_indirizzi.id OR documenti.id_sede_destinatario_spedizione = anagrafica_indirizzi.id )'
    );

    // se è specificato un ID, forzo la richiesta
    // NOTA la riga indicata si riprende anche se è marcata: è il modo di ritentarla dopo aver sistemato la geografia
    if( isset( $_REQUEST['id'] ) ) {

        // riga richiesta
        $status['row'] = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT * FROM anagrafica_indirizzi WHERE indirizzo IS NOT NULL AND id_indirizzo IS NULL '.
            'AND id_anagrafica IS NOT NULL AND id = ?',
            array( array( 's' => $_REQUEST['id'] ) )
        );

    } else {

        // trovo una riga da normalizzare, saltando quelle marcate
        $status['row'] = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT * FROM anagrafica_indirizzi WHERE indirizzo IS NOT NULL AND id_indirizzo IS NULL '.
            'AND id_anagrafica IS NOT NULL AND note_elaborazione IS NULL '.
            'ORDER BY timestamp_elaborazione ASC, id ASC LIMIT 1'
        );

    }

    // se non c'è niente da fare non si fa niente
    if( empty( $status['row'] ) ) {

        // status
        $status['info'][] = 'nessun indirizzo da normalizzare';

    } else {

        // motivo per cui la riga non si normalizza ( vuoto = si normalizza )
        $errore = NULL;

        // lettura dell'indirizzo
        if( strpos( $status['row']['indirizzo'], '|' ) !== false ) {

            // scompongo l'indirizzo importato
            $elementi = array_map( 'trim', explode( '|', $status['row']['indirizzo'] ) );

            // mappatura
            if( count( $elementi ) >= 5 && count( $elementi ) <= 7 ) {

                $status['valori'] = array(
                    'indirizzo' => $elementi[0],
                    'civico' => $elementi[1],
                    'localita' => $elementi[2],
                    'cap' => $elementi[3],
                    'comune' => $elementi[4],
                    'provincia' => ( ( count( $elementi ) == 7 ) ? $elementi[5] : NULL ),
                    'stato' => ( ( count( $elementi ) >= 6 ) ? $elementi[ count( $elementi ) - 1 ] : NULL )
                );

                // stato di default
                if( empty( $status['valori']['stato'] ) ) {
                    $status['valori']['stato'] = 'IT';
                }

            } else {

                $errore = 'formato non riconosciuto: ' . count( $elementi ) . ' elementi invece di 5, 6 o 7';

            }

        } else {

            // uso i campi in linea della riga
            $status['valori'] = array(
                'indirizzo' => $status['row']['indirizzo'],
                'civico' => $status['row']['civico'],
                'localita' => $status['row']['localita'],
                'cap' => $status['row']['cap']
            );

            // il comune c'è già
            $status['trovati']['id_comune'] = $status['row']['id_comune'];

        }

        // ricerca del comune per un indirizzo importato
        if( empty( $errore ) && isset( $status['valori']['comune'] ) ) {

            // cerco lo stato
            $status['trovati']['id_stato'] = mysqlSelectValue(
                $cf['mysql']['connection'],
                'SELECT id FROM stati WHERE iso31661alpha2 = ? OR nome = ?',
                array( array( 's' => $status['valori']['stato'] ), array( 's' => $status['valori']['stato'] ) )
            );

            // query del comune
            $whr = 'SELECT comuni.id FROM comuni '.
                'INNER JOIN provincie ON provincie.id = comuni.id_provincia '.
                'INNER JOIN regioni ON regioni.id = provincie.id_regione '.
                'WHERE comuni.nome = ? AND regioni.id_stato = ?';
            $cnd = array( array( 's' => $status['valori']['comune'] ), array( 's' => $status['trovati']['id_stato'] ) );

            // restrizione sulla provincia
            if( ! empty( $status['valori']['provincia'] ) ) {
                $whr .= ' AND ( provincie.sigla = ? OR provincie.nome = ? )';
                $cnd[] = array( 's' => $status['valori']['provincia'] );
                $cnd[] = array( 's' => $status['valori']['provincia'] );
            }

            // cerco i comuni possibili
            $comuni = mysqlQuery( $cf['mysql']['connection'], $whr, $cnd );

            // verifica dei risultati
            if( empty( $status['trovati']['id_stato'] ) ) {
                $errore = 'stato non trovato: ' . $status['valori']['stato'];
            } elseif( empty( $comuni ) ) {
                $errore = 'comune non trovato: ' . $status['valori']['comune'];
            } elseif( count( $comuni ) > 1 ) {
                $errore = 'comune ambiguo: ' . $status['valori']['comune'] . ', indicare la provincia';
            } else {
                $status['trovati']['id_comune'] = $comuni[0]['id'];
            }

        }

        // controllo dei dati minimi
        if( empty( $errore ) && empty( $status['trovati']['id_comune'] ) ) {
            $errore = 'comune mancante';
        } elseif( empty( $errore ) && empty( $status['valori']['indirizzo'] ) ) {
            $errore = 'indirizzo mancante';
        }

        // normalizzazione
        if( empty( $errore ) ) {

            // valori per la tabella indirizzi
            $valori = array(
                'id_comune' => $status['trovati']['id_comune'],
                'indirizzo' => $status['valori']['indirizzo'],
                'civico' => ( ( strlen( $status['valori']['civico'] ) ) ? $status['valori']['civico'] : NULL ),
                'localita' => ( ( strlen( $status['valori']['localita'] ) ) ? $status['valori']['localita'] : NULL ),
                'cap' => ( ( strlen( $status['valori']['cap'] ) ) ? $status['valori']['cap'] : NULL )
            );

            // cerco o creo la riga di indirizzi ( chiave unica: comune, indirizzo, civico, cap )
            $status['trovati']['id_indirizzo'] = mysqlSelectValue(
                $cf['mysql']['connection'],
                'SELECT id FROM indirizzi WHERE id_comune = ? AND indirizzo = ? AND civico <=> ? AND cap <=> ?',
                array(
                    array( 's' => $valori['id_comune'] ),
                    array( 's' => $valori['indirizzo'] ),
                    array( 's' => $valori['civico'] ),
                    array( 's' => $valori['cap'] )
                )
            );

            // creazione
            if( empty( $status['trovati']['id_indirizzo'] ) ) {
                $status['trovati']['id_indirizzo'] = mysqlInsertRow( $cf['mysql']['connection'], $valori, 'indirizzi' );
                $status['info'][] = 'creato indirizzo #' . $status['trovati']['id_indirizzo'];
            }

            // verifica
            if( empty( $status['trovati']['id_indirizzo'] ) ) {

                $errore = 'impossibile creare l\'indirizzo';

            } else {

                // cerco lo stesso indirizzo già collegato all'anagrafica
                $status['trovati']['doppione'] = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT id FROM anagrafica_indirizzi WHERE id_anagrafica = ? AND id <> ? AND id_indirizzo = ?',
                    array(
                        array( 's' => $status['row']['id_anagrafica'] ),
                        array( 's' => $status['row']['id'] ),
                        array( 's' => $status['trovati']['id_indirizzo'] )
                    )
                );

                // doppione
                if( ! empty( $status['trovati']['doppione'] ) ) {

                    // se un documento la usa come sede la riga non si cancella
                    $usata = mysqlSelectValue(
                        $cf['mysql']['connection'],
                        'SELECT count( id ) FROM documenti WHERE id_sede_emittente = ? OR id_sede_destinatario = ? OR id_sede_destinatario_spedizione = ?',
                        array(
                            array( 's' => $status['row']['id'] ),
                            array( 's' => $status['row']['id'] ),
                            array( 's' => $status['row']['id'] )
                        )
                    );

                    // cancellazione o marcatura
                    if( empty( $usata ) ) {
                        mysqlQuery(
                            $cf['mysql']['connection'],
                            'DELETE FROM anagrafica_indirizzi WHERE id = ?',
                            array( array( 's' => $status['row']['id'] ) )
                        );
                        $status['info'][] = 'doppione di #' . $status['trovati']['doppione'] . ', cancellato';
                    } else {
                        $errore = 'doppione di #' . $status['trovati']['doppione'] . ' usato da ' . $usata . ' documenti';
                    }

                } else {

                    // l'anagrafica ha già una sede legale?
                    $sede = mysqlSelectValue(
                        $cf['mysql']['connection'],
                        'SELECT count( id ) FROM anagrafica_indirizzi WHERE id_anagrafica = ? AND id_ruolo = 1',
                        array( array( 's' => $status['row']['id_anagrafica'] ) )
                    );

                    // collegamento della riga
                    mysqlQuery(
                        $cf['mysql']['connection'],
                        'UPDATE anagrafica_indirizzi SET id_indirizzo = ?, id_ruolo = coalesce( id_ruolo, ? ), '.
                        'timestamp_elaborazione = ?, note_elaborazione = NULL WHERE id = ?',
                        array(
                            array( 's' => $status['trovati']['id_indirizzo'] ),
                            array( 's' => ( ( empty( $sede ) ) ? 1 : NULL ) ),
                            array( 's' => time() ),
                            array( 's' => $status['row']['id'] )
                        )
                    );

                    // i campi in linea prendono i valori normalizzati
                    sincronizzaIndirizzoInline( $status['trovati']['id_indirizzo'] );

                    // status
                    $status['info'][] = 'collegato all\'indirizzo #' . $status['trovati']['id_indirizzo'];

                }

            }

        }

        // marcatura della riga che non si normalizza
        if( ! empty( $errore ) ) {

            // NOTA lo toglie _mod/_AN000.anagrafica/_src/_inc/_controllers/_anagrafica.indirizzi.before.php quando l'indirizzo cambia
            mysqlQuery(
                $cf['mysql']['connection'],
                'UPDATE anagrafica_indirizzi SET timestamp_elaborazione = ?, note_elaborazione = ? WHERE id = ?',
                array(
                    array( 's' => time() ),
                    array( 's' => 'impossibile da normalizzare: ' . $errore ),
                    array( 's' => $status['row']['id'] )
                )
            );

            // status
            $status['err'][] = $errore;

        }

        // log
        logWrite( print_r( $status, true ), 'details/indirizzi/' . $status['row']['id'], LOG_DEBUG );
        logWrite( $status['row']['indirizzo'] . ' gestito: ' . ( ( empty( $errore ) ) ? implode( ', ', $status['info'] ) : $errore ), 'indirizzi', LOG_INFO );

        // aggiornamento della vista statica
        if( function_exists( 'updateAnagraficaViewStaticIndirizzi' ) ) {
            updateAnagraficaViewStaticIndirizzi( $status['row']['id_anagrafica'] );
        }

    }

    // output
    if( ! defined( 'CRON_RUNNING' ) ) {
        buildJson( $status );
    }
