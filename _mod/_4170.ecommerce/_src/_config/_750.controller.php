<?php

    /**
     *
     * @todo documentare
     *
     */

    // debug
    // print_r( $_REQUEST['__pagamenti__'] );
    // print_r( $_REQUEST['__carrello__'] );
    // error_reporting( E_ALL );
    // ini_set( 'display_errors', TRUE );
    // echo '<pre>' . print_r( $_SESSION['carrello'], true ) . '</pre>';
    // echo '<pre>' . print_r( $_REQUEST['__carrello__'], true ) . '</pre>';
    // die();

    // STEP 0 - se il carrello della sessione è già chiuso, lo stacco dalla sessione
    // NOTA questo controllo stava in _760.controller.php, cioè dopo lo STEP 1: la prima richiesta
    // con __carrello__ dopo la chiusura ( pagamento confermato dal listener ) scriveva sul carrello
    // chiuso, e i dati di un acquisto nuovo finivano su quello già pagato
    if( isset( $_SESSION['carrello']['id'] ) ) {

        // se non è impostata la timestamp di checkout, la recupero dal database
        if( empty( $_SESSION['carrello']['timestamp_checkout'] ) ) {
            $_SESSION['carrello']['timestamp_checkout'] = mysqlSelectValue(
                $cf['mysql']['connection'],
                'SELECT timestamp_checkout FROM carrelli WHERE id = ?',
                array( array( 's' => $_SESSION['carrello']['id'] ) )
            );
        }

        // se il carrello corrente è chiuso, lo elimino dalla sessione
        if( ! empty( $_SESSION['carrello']['timestamp_checkout'] ) ) {
            mysqlQuery(
                $cf['mysql']['connection'],
                'UPDATE carrelli SET session = NULL WHERE id = ?',
                array( array( 's' => $_SESSION['carrello']['id'] ) )
            );
            $_SESSION['carrello'] = array();
        }

    }

    // STEP 0.1 - se il carrello della sessione non esiste più nel database, lo stacco dalla sessione
    // NOTA un carrello cancellato dall'elenco o dalla pulizia dei carrelli abbandonati mentre è ancora in una
    // sessione faceva fallire sulla FK id_carrello ogni riga riscritta allo STEP 5 ( 1452 ), senza che nessuno lo vedesse
    if( ! empty( $_SESSION['carrello']['id'] ) ) {
        $carrelloEsiste = mysqlSelectValue(
            $cf['mysql']['connection'],
            'SELECT id FROM carrelli WHERE id = ?',
            array( array( 's' => $_SESSION['carrello']['id'] ) )
        );
        if( empty( $carrelloEsiste ) ) {
            logWrite( 'il carrello #' . $_SESSION['carrello']['id'] . ' della sessione non esiste più, staccato dalla sessione', 'cart', LOG_WARNING );
            $_SESSION['carrello'] = array();
        }
    }

    // STEP 0.2 - tolgo le righe di sessione il cui rinnovo non esiste più
    // NOTA lo STEP 5 riscrive ogni riga con l'id_rinnovo che ha in sessione: se il rinnovo è stato cancellato nel
    // frattempo ( un altro operatore, un'altra scheda ) la FK ha già messo a NULL id_rinnovo nel database ma la
    // sessione no, la riscrittura fallisce con un 1452 e la riga resta nel carrello a far pagare una quota che non
    // esiste più; la salvaguardia è quella della cancellazione dello STEP 5: con denaro incassato o documento
    // emesso la riga resta, e le si toglie solo l'id_rinnovo ( polmasi, 27/10/2026 )
    if( isset( $_SESSION['carrello']['articoli'] ) && is_array( $_SESSION['carrello']['articoli'] ) ) {
        foreach( $_SESSION['carrello']['articoli'] as $rowKey => $riga ) {

            // solo le righe legate a un rinnovo che non esiste più
            if( ! is_array( $riga ) || empty( $riga['id_rinnovo'] ) ) {
                continue;
            }
            if( mysqlSelectValue( $cf['mysql']['connection'], 'SELECT id FROM rinnovi WHERE id = ?', array( array( 's' => $riga['id_rinnovo'] ) ) ) ) {
                continue;
            }

            // riga nel database con denaro incassato o documento emesso
            $protetta = ( empty( $riga['id'] ) ) ? NULL : mysqlSelectValue(
                $cf['mysql']['connection'],
                'SELECT carrelli_articoli.id
                   FROM carrelli_articoli
                  WHERE carrelli_articoli.id = ?
                    AND ( EXISTS (
                              SELECT 1 FROM pagamenti
                               WHERE pagamenti.id_carrelli_articoli = carrelli_articoli.id
                                 AND ( pagamenti.timestamp_pagamento IS NOT NULL
                                       OR pagamenti.id_documento IS NOT NULL )
                          )
                          OR EXISTS (
                              SELECT 1 FROM documenti_articoli
                               WHERE documenti_articoli.id_carrelli_articoli = carrelli_articoli.id
                                 AND documenti_articoli.id_documento IS NOT NULL
                          )
                        )',
                array( array( 's' => $riga['id'] ) )
            );

            if( ! empty( $protetta ) ) {

                // la riga resta, senza il rinnovo
                $_SESSION['carrello']['articoli'][ $rowKey ]['id_rinnovo'] = NULL;
                logWrite( 'rinnovo ' . $riga['id_rinnovo'] . ' cancellato, la riga #' . $riga['id'] . ' resta perché ha pagamenti incassati o documenti emessi', 'cart', LOG_WARNING );

            } else {

                // tolgo la riga dal database e dalla sessione
                if( ! empty( $riga['id'] ) && ! empty( $_SESSION['carrello']['id'] ) ) {
                    mysqlQuery(
                        $cf['mysql']['connection'],
                        'DELETE FROM carrelli_articoli WHERE id = ? AND id_carrello = ?',
                        array( array( 's' => $riga['id'] ), array( 's' => $_SESSION['carrello']['id'] ) )
                    );
                }
                unset( $_SESSION['carrello']['articoli'][ $rowKey ] );

                // avviso per il template
                $ct['etc']['rinnovi_cancellati'][] = array(
                    'id_rinnovo' => $riga['id_rinnovo'],
                    'descrizione' => ( isset( $riga['descrizione'] ) ) ? $riga['descrizione'] : $rowKey
                );
                logWrite( 'rinnovo ' . $riga['id_rinnovo'] . ' cancellato, tolta la riga #' . ( empty( $riga['id'] ) ? '?' : $riga['id'] ) . ' dal carrello #' . ( isset( $_SESSION['carrello']['id'] ) ? $_SESSION['carrello']['id'] : 'nuovo' ), 'cart', LOG_WARNING );

            }

        }
    }

    // STEP 1 - se esiste un pacchetto dati per __carrello__

    // verifico se è presente una richiesta per il modulo ecommerce
    if( isset( $_REQUEST['__carrello__'] ) && is_array( $_REQUEST['__carrello__'] ) ) {

        // log
        logWrite( 'attivata la controller del carrello', 'cart' );

        // listino, sconti e coupon di riga solo dagli operatori ( vedi filtraRichiestaCarrello() )
        filtraRichiestaCarrello( $_REQUEST['__carrello__'] );

        // STEP 1.0 - scarto gli articoli della richiesta il cui rinnovo non esiste più
        // NOTA lo STEP 0.2 toglie dalla sessione le righe del rinnovo cancellato, ma gira prima di questo: un link di
        // cassa vecchio ( dalla cronologia, da una scheda rimasta aperta ) che ripresenta quell'id_rinnovo lo
        // rimetterebbe in sessione, e lo STEP 5 fallirebbe con un 1452 lasciando a carrello una quota che non esiste
        // più; l'articolo si toglie dalla richiesta e il template lo dice con lo stesso avviso dello STEP 0.2 ( polmasi,
        // 28/10/2026 )
        $rinnoviRichiesti = array();
        if( isset( $_REQUEST['__carrello__']['__articolo__'] ) && is_array( $_REQUEST['__carrello__']['__articolo__'] ) && ! empty( $_REQUEST['__carrello__']['__articolo__']['id_rinnovo'] ) ) {
            $rinnoviRichiesti[] = array( 'chiave' => NULL, 'articolo' => $_REQUEST['__carrello__']['__articolo__'] );
        }
        if( isset( $_REQUEST['__carrello__']['__articoli__'] ) && is_array( $_REQUEST['__carrello__']['__articoli__'] ) ) {
            foreach( $_REQUEST['__carrello__']['__articoli__'] as $key => $item ) {
                if( is_array( $item ) && ! empty( $item['id_rinnovo'] ) ) {
                    $rinnoviRichiesti[] = array( 'chiave' => $key, 'articolo' => $item );
                }
            }
        }
        foreach( $rinnoviRichiesti as $richiesto ) {

            // solo i rinnovi che non esistono più
            if( mysqlSelectValue( $cf['mysql']['connection'], 'SELECT id FROM rinnovi WHERE id = ?', array( array( 's' => $richiesto['articolo']['id_rinnovo'] ) ) ) ) {
                continue;
            }

            // tolgo l'articolo dalla richiesta
            if( $richiesto['chiave'] === NULL ) {
                unset( $_REQUEST['__carrello__']['__articolo__'] );
            } else {
                unset( $_REQUEST['__carrello__']['__articoli__'][ $richiesto['chiave'] ] );
            }

            // destinatario della quota, per l'avviso
            $destinatario = ( empty( $richiesto['articolo']['destinatario_id_anagrafica'] ) ) ? NULL : mysqlSelectValue(
                $cf['mysql']['connection'],
                'SELECT concat_ws( " ", nome, cognome, denominazione ) FROM anagrafica WHERE id = ?',
                array( array( 's' => $richiesto['articolo']['destinatario_id_anagrafica'] ) )
            );

            // avviso per il template
            $ct['etc']['rinnovi_cancellati'][] = array(
                'id_rinnovo' => $richiesto['articolo']['id_rinnovo'],
                'descrizione' => ( empty( $destinatario ) ) ? 'quota' : $destinatario
            );
            logWrite( 'rinnovo ' . $richiesto['articolo']['id_rinnovo'] . ' inesistente, scartato dalla richiesta per il carrello #' . ( isset( $_SESSION['carrello']['id'] ) ? $_SESSION['carrello']['id'] : 'nuovo' ), 'cart', LOG_WARNING );

        }

        // debug
        // die( print_r( $_REQUEST['__carrello__'], true ) );

        // verifico la challenge reCAPTCHA
        $spam = verificaSpam($_REQUEST['__carrello__']);

        // log
        // logWrite('esito del controllo antispam: ' . $spamScore . '/' . (($spamCheck == true) ? 'OK' : 'NO'), 'cart');
        logWrite('esito del controllo antispam: ' . ( ( $spam['score'] === NULL ) ? 'n/d' : $spam['score'] ) . '/' . (($spam['check'] == true) ? 'OK' : 'NO') . ' (' . ( $spam['status'] ?? 'senza dettaglio' ) . ')', 'cart', ( ( $spam['check'] == true ) ? LOG_INFO : LOG_WARNING ) );

        // debug
        // var_dump( $spamScore );
        // var_dump( $spamCheck );
        // die();

        // TODO qui fare il controllo anti spam
        // if ($spamCheck === true) {
        if ($spam['check'] === true) {

            // STEP 1.1 - pre settaggi che impattano sul calcolo dei prezzi e dei costi (zona, listino)
            // TODO alcune di queste modifiche dovrebbero essere limitate se l'utente non è root o se non ha i diritti di modifica sulla tabella carrelli

            // intestazione del carrello
            if( isset( $_REQUEST['__carrello__']['intestazione_id_anagrafica'] ) ) {

                // cambio zona
                $_SESSION['carrello']['intestazione_id_anagrafica'] = $_REQUEST['__carrello__']['intestazione_id_anagrafica'];

            }

            // zona del carrello
            // TODO fare meglio, considerare le altre cose che determinano la zona e il set spedizione_*
            if( isset( $_REQUEST['__carrello__']['intestazione_id_stato'] ) && isset( $_SESSION['carrello']['id_zona'] ) ) {

                // zona del carrello
                $zona = mysqlSelectCachedValue(
                    $cf['memcache']['connection'],
                    $cf['mysql']['connection'],
                    'SELECT id_zona FROM zone_stati WHERE id_stato = ?',
                    array( array( 's' => $_REQUEST['__carrello__']['intestazione_id_stato'] ) )
                );

                // ...
                if( $zona != $_SESSION['carrello']['id_zona'] ) {

                    // log
                    logWrite( 'cambio zona carrello da ' . $_SESSION['carrello']['id_zona'] . ' a ' . $zona, 'cart' );

                    // cambio zona
                    $_SESSION['carrello']['id_zona'] = $zona;

                }

            }

            // listino del carrello
            // NOTA arriva dalla richiesta solo da un operatore o se è fra quelli che il sito può scegliere
            // ( filtraRichiestaCarrello() ); la scelta automatica per cliente e zona è dopo lo STEP 3
            if( isset( $_REQUEST['__carrello__']['id_listino'] ) ) {
                $_SESSION['carrello']['id_listino'] = $_REQUEST['__carrello__']['id_listino'];
            }

            // id_sito del carrello. Tre casi, distinti dal campo __carrello__[id_sito]:
            // 1) valore esplicito ( selettore della cassa nel back end ) -> si usa quel sito;
            // 2) campo assente ( front end: i template pubblici non lo inviano ) -> il sito si
            //    deduce dal sito corrente della richiesta, perche chi compra da un sito pubblico
            //    ordina per quel sito e non c'e' nulla da chiedere;
            // 3) campo presente ma vuoto ( marcatore degli "aggiungi" della cassa ) -> non si fa
            //    nulla di proposito: non si deduce il sito corrente ( che nel back end e' il sito
            //    del pannello, senza senso come sito del carrello: cosi la cassa resta obbligata a
            //    chiederlo ) e non si cancella un sito gia' scelto ( aggiungere articoli dopo aver
            //    scelto il sito lo conserva ).
            if( isset( $_REQUEST['__carrello__']['id_sito'] ) && $_REQUEST['__carrello__']['id_sito'] !== '' ) {
                $_SESSION['carrello']['id_sito'] = intval( $_REQUEST['__carrello__']['id_sito'] );
            } elseif( ! isset( $_REQUEST['__carrello__']['id_sito'] ) && empty( $_SESSION['carrello']['id_sito'] ) ) {
                $_SESSION['carrello']['id_sito'] = $cf['site']['id'];
            }


            // debug
            // echo '<pre>' . print_r( $_SESSION['carrello'], true ) . '</pre>';
            // echo '<pre>' . print_r( $_REQUEST['__carrello__'], true ) . '</pre>';
            // die();

            // lock del carrello della sessione
            // NOTA con le sessioni su Redis PHP non serializza le richieste della stessa sessione: due richieste identiche
            // alla cassa nello stesso secondo entravano insieme qui sotto, e la seconda cancellava il carrello appena
            // creato dalla prima, che falliva scrivendone le righe ( 1452 carrelli_articoli_ibfk_01, polmasi 2026-10-30,
            // 5 doppie su 2118 a ottobre ); il lock copre dallo STEP 2 allo STEP 9, così la seconda richiesta parte dal
            // carrello già scritto dalla prima; il nome passa da md5() perché GET_LOCK non accetta più di 64 caratteri,
            // e porta dentro database() perché i lock sono visibili a tutta l'istanza ( vedi _src/_api/_cron.php ); se
            // non si prende entro dieci secondi si prosegue lo stesso, come la cassa ( vedi _0400.documenti )
            $lockCarrello = mysqlSelectValue(
                $cf['mysql']['connection'],
                'SELECT GET_LOCK( concat( "carrello.", md5( concat( database(), ".carrello.", ? ) ) ), 10 )',
                array( array( 's' => $_SESSION['id'] ) )
            );

            if( empty( $lockCarrello ) ) {
                logWrite( 'lock del carrello della sessione ' . $_SESSION['id'] . ' non acquisito entro 10 secondi, procedo comunque', 'cart', LOG_WARNING );
            }

            // STEP 1.2 - il carrello della sessione può essere sparito mentre si aspettava il lock
            // NOTA lo STEP 0.1 guarda il carrello prima del lock, e $_SESSION è quella letta all'inizio della richiesta:
            // con quattro richieste dall'app in due secondi una richiesta passava lo STEP 0.1 col carrello di una sorella,
            // un'altra sorella partita senza carrello in sessione lo cancellava allo STEP 2 come carrello vecchio, e la
            // prima, preso il lock, ci scriveva le righe ( 1452 carrelli_articoli_ibfk_01, polmasi 2026-11-02 09:42:35,
            // carrello 11036 ); si stacca come allo STEP 0.1, tenendo le impostazioni dello STEP 1.1 di questa richiesta
            if( ! empty( $_SESSION['carrello']['id'] ) ) {
                $carrelloEsiste = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT id FROM carrelli WHERE id = ?',
                    array( array( 's' => $_SESSION['carrello']['id'] ) )
                );
                if( empty( $carrelloEsiste ) ) {
                    logWrite( 'il carrello #' . $_SESSION['carrello']['id'] . ' della sessione è stato cancellato mentre si aspettava il lock, staccato dalla sessione', 'cart', LOG_WARNING );
                    $_SESSION['carrello'] = array_intersect_key(
                        $_SESSION['carrello'],
                        array_flip( array( 'intestazione_id_anagrafica', 'id_zona', 'id_listino', 'id_sito' ) )
                    );
                }
            }

            // STEP 1.3 - se la sessione non ha un carrello ma ce n'è uno aperto della stessa sessione, lo adotto
            // NOTA il carrello aperto con la session di questa richiesta l'ha creato una richiesta sorella partita con la
            // stessa sessione e arrivata prima al lock, la cui $_SESSION non è quella letta da questa; lo STEP 2 lo
            // cancellava come carrello vecchio e ne creava uno nuovo, e con i tocchi ripetuti dall'app i carrelli si
            // rincorrevano ( polmasi 2026-11-02, 11035 -> 11036 -> 11037 -> 11038 ); lo si carica come fa il recupero dei
            // carrelli abbandonati in _710.session.php, tenendo le impostazioni dello STEP 1.1 di questa richiesta, e si
            // prosegue allo STEP 3 come se la sessione l'avesse già avuto
            if( empty( $_SESSION['carrello']['id'] ) ) {

                $carrelloSorella = mysqlSelectRow(
                    $cf['mysql']['connection'],
                    'SELECT * FROM carrelli WHERE session = ? AND timestamp_checkout IS NULL',
                    array( array( 's' => $_SESSION['id'] ) )
                );

                if( ! empty( $carrelloSorella ) ) {

                    $_SESSION['carrello'] = array_replace(
                        $carrelloSorella,
                        array_intersect_key(
                            (array) $_SESSION['carrello'],
                            array_flip( array( 'intestazione_id_anagrafica', 'id_zona', 'id_listino', 'id_sito' ) )
                        )
                    );

                    $_SESSION['carrello']['metadati'] = array();
                    foreach( (array) mysqlQuery(
                        $cf['mysql']['connection'],
                        'SELECT * FROM metadati WHERE id_carrello = ?',
                        array( array( 's' => $_SESSION['carrello']['id'] ) )
                    ) as $meta ) {
                        $_SESSION['carrello']['metadati'][ $meta['nome'] ] = $meta['testo'];
                    }

                    $_SESSION['carrello']['articoli'] = array();
                    foreach( (array) mysqlQuery(
                        $cf['mysql']['connection'],
                        'SELECT * FROM carrelli_articoli WHERE id_carrello = ?',
                        array( array( 's' => $_SESSION['carrello']['id'] ) )
                    ) as $articolo ) {
                        $_SESSION['carrello']['articoli'][ $articolo['id_articolo'] . $articolo['destinatario_id_anagrafica'] ] = $articolo;
                    }

                    $_SESSION['carrello']['valuta_utf8'] = mysqlSelectCachedValue(
                        $cf['memcache']['connection'],
                        $cf['mysql']['connection'],
                        'SELECT utf8 FROM valute INNER JOIN listini ON valute.id = listini.id_valuta WHERE listini.id = ?',
                        array( array( 's' => $_SESSION['carrello']['id_listino'] ) )
                    );

                    logWrite( 'adottato il carrello ' . $_SESSION['carrello']['id'] . ' della sessione ' . $_SESSION['id'] . ', creato da una richiesta parallela', 'cart', LOG_WARNING );

                }

            }

            // STEP 2 - se non esiste $_SESSION['carrello'] lo creo
            if( ! isset( $_SESSION['carrello']['id'] ) || empty( $_SESSION['carrello']['id'] ) ) {

                // SDF controllo e reset eventuale carrello a database associato alla sessione corrente
                logWrite( 'nessun carrello in sessione per la sessione corrente ' . $_SESSION['id'], 'cart' );

                //  verifico che non sia già presente un carrello nel database con quella sessione
                $carrelloEsistente = mysqlSelectRow(
                    $cf['mysql']['connection'],
                    'SELECT * FROM carrelli WHERE session = ?',
                    array( array( 's' => $_SESSION['id'] ) )
                );

                // se lo trovo ed è già chiuso non lo tocco: si libera la session più sotto
                // NOTA fino al 2026-10-12 qui si cancellava anche un carrello già pagato ( segnalato da gimbe, carrello 34663 )
                if( ! empty( $carrelloEsistente['timestamp_checkout'] ) ) {

                    logWrite( 'presente a database il carrello chiuso ' . $carrelloEsistente['id'] . ' associato alla sessione ' . $_SESSION['id'] . ', lo stacco dalla sessione' , 'cart' );

                }
                // se lo trovo aperto, lo resetto
                // NOTA un carrello aperto della sessione lo adotta lo STEP 1.3: qui si arriva solo se è comparso dopo,
                // cioè quando il lock non si è preso entro dieci secondi
                elseif( !empty( $carrelloEsistente ) ){

                    logWrite( 'presente a database il carrello ' . $carrelloEsistente['id'] . ' associato alla sessione ' . $_SESSION['id'] . ', procedo con il reset' , 'cart' );

                    // reset articoli
                    mysqlQuery(
                        $cf['mysql']['connection'],
                        'DELETE FROM carrelli_articoli WHERE id_carrello = ?',
                         array( array( 's' => $carrelloEsistente['id'] ) )
                    );

                    // reset carrello ( e in automatico vengono rimossi metadati e consensi )
                    mysqlQuery(
                        $cf['mysql']['connection'],
                        'DELETE FROM carrelli WHERE id = ?',
                         array( array( 's' => $carrelloEsistente['id'] ) )
                    );
                }
                else{
                    logWrite( 'nessun carrello preesistente' , 'cart' );
                }
                // FINE SDF

                // inizializzazione dei valori base del carrello
                foreach( $cf['ecommerce']['fields']['carrello'] as $field => $model ) {
                    $_SESSION['carrello'][ $field ] =
                        ( isset( $_REQUEST['__carrello__'][ $field ] ) ) ? 
                        $_REQUEST['__carrello__'][ $field ] : 
                        $model['default'];
                }

                // inizializzazione dei valori speciali del carrello
                $_SESSION['carrello']['session']                    = $_SESSION['id'];      // ogni carrello è collegato alla sessione che l'ha generato
                $_SESSION['carrello']['timestamp_inserimento']      = time();               // timestemp del momento di creazione del carrello

                // aggiungo al carrello l'esito del controllo anti spam
                $_SESSION['carrello']['spam_score'] = $spam['score'];
                $_SESSION['carrello']['spam_check'] = $spam['check'];

                // il carrello nuovo nasce sempre con un ID nuovo
                $_SESSION['carrello']['id'] = NULL;

                // libera la session dai carrelli vecchi: è chiave unica, e la ON DUPLICATE di mysqlInsertRow()
                // riscriverebbe il carrello già chiuso; stessa query del logout in _220.auth.php
                mysqlQuery(
                    $cf['mysql']['connection'],
                    'UPDATE carrelli SET session = NULL WHERE session = ?',
                    array(
                        array( 's' => $_SESSION['carrello']['session'] )
                    )
                );

                // inserimento del carrello a database e recupero dell'ID
                $_SESSION['carrello']['id'] = mysqlInsertRow(
                    $cf['mysql']['connection'],
                    array_diff_key(
                        $_SESSION['carrello'], array(
                            'articoli' => array(),
                            'metadati' => array(),
                            'valuta_utf8' => NULL,
                            'se_login' => NULL,
                            'arrotonda_prezzo_finale' => NULL,
                            'timestamp_aggiornamento' => time()
                        )
                    ),
                    'carrelli'
                );

                // valuta del carrello
                $_SESSION['carrello']['valuta_utf8'] = mysqlSelectCachedValue(
                    $cf['memcache']['connection'],
                    $cf['mysql']['connection'],
                    'SELECT utf8 FROM valute INNER JOIN listini ON valute.id = listini.id_valuta WHERE listini.id = ?',
                    array( array( 's' => $_SESSION['carrello']['id_listino'] ) )
                );

                // TODO
                // if( isset( $_SESSION['utm'] ) && ! empty( $_SESSION['utm'][ $field ] ) ) { ... }

                // array degli articoli
                $_SESSION['carrello']['articoli'] = array();

                // log
                logWrite( 'creato il carrello ' . $_SESSION['carrello']['id'], 'cart' );

                // debug
                // echo 'creato il carrello ' . $_SESSION['carrello']['id'] . PHP_EOL;

            } else {

                // STEP 3 - aggiorno i dati del carrello
                foreach( $cf['ecommerce']['fields']['carrello'] as $field => $model ) {
                    if( isset( $_REQUEST['__carrello__'][ $field ] ) ) {
                        $_SESSION['carrello'][ $field ] = $_REQUEST['__carrello__'][ $field ];
                    }
                }

            }

            // STEP 3.1 - scelta automatica del listino ( cliente, zona, default )
            // NOTA solo se è accesa e la richiesta non porta un listino scelto apposta ( da un operatore, o fra quelli
            // ammessi dal sito ): così il listino forzato dal back end resta; fino al 2026-10-01 qui c'era un controllo
            // per zona che non scattava mai
            if( ! empty( $cf['ecommerce']['listini']['automatico'] ) && ! isset( $_REQUEST['__carrello__']['id_listino'] ) ) {
                $listino = trovaListinoCarrello( $cf['mysql']['connection'], $_SESSION['carrello'] );
                if( $listino['id'] != ( $_SESSION['carrello']['id_listino'] ?? NULL ) ) {
                    logWrite( 'listino del carrello ' . ( $_SESSION['carrello']['id'] ?? 'nuovo' ) . ' da ' . ( $_SESSION['carrello']['id_listino'] ?? '-' ) . ' a ' . $listino['id'] . ' ( ' . $listino['motivo'] . ' )', 'cart' );
                    $_SESSION['carrello']['id_listino'] = $listino['id'];
                    $_SESSION['carrello']['valuta_utf8'] = mysqlSelectCachedValue(
                        $cf['memcache']['connection'],
                        $cf['mysql']['connection'],
                        'SELECT utf8 FROM valute INNER JOIN listini ON valute.id = listini.id_valuta WHERE listini.id = ?',
                        array( array( 's' => $_SESSION['carrello']['id_listino'] ) )
                    );
                }
            }

            // STEP 3.2 - registro i metadati
            // NOTA solo quelli dichiarati in $cf['ecommerce']['fields']['metadati']; il valore vuoto non si scrive, ma '0' sì
            // ( un metadato binario come "no" è un valore ), e si rileggono in sessione da _710.session.php
            if( isset( $_REQUEST['__carrello__']['__metadati__'] ) && is_array( $_REQUEST['__carrello__']['__metadati__'] ) ) {

                // per ogni metadato previsto...
                foreach( $cf['ecommerce']['fields']['metadati'] as $mk => $model ) {

                    // se il metadato è valorizzato
                    if( isset( $_REQUEST['__carrello__']['__metadati__'][ $mk ] ) && is_scalar( $_REQUEST['__carrello__']['__metadati__'][ $mk ] ) && $_REQUEST['__carrello__']['__metadati__'][ $mk ] !== '' ) {

                        // aggiorno la sessione
                        $_SESSION['carrello']['metadati'][ $mk ] = $_REQUEST['__carrello__']['__metadati__'][ $mk ];

                        // log
                        logWrite( 'registro il metadato ' . $mk . ' per il carrello #' . $_SESSION['carrello']['id'], 'cart' );

                        // salvo le informazioni nella tabella metadati
                        $metaId = mysqlInsertRow(
                            $cf['mysql']['connection'],
                            array(
                                'id' => NULL,
                                'id_carrello' => $_SESSION['carrello']['id'],
                                'id_lingua' => $cf['localization']['language']['id'],
                                'nome' => $mk,
                                'testo' => $_SESSION['carrello']['metadati'][ $mk ]
                            ),
                            'metadati'
                        );

                    }

                }

            }

            // STEP 3.3 - registro i consensi
            // NOTA dopo lo STEP 2, perché su un carrello nuovo prima non c'è ancora $_SESSION['carrello']['id'] e la riga
            // di carrelli_consensi resterebbe senza carrello; e dopo lo STEP 3, così l'intestazione è quella della richiesta
            if( isset( $_REQUEST['__consensi__']['__carrello__'] ) ) {

                // per ogni consenso...
                foreach( $_REQUEST['__consensi__']['__carrello__'] as $ck => $cv ) {

                    // timestamp del consenso
                    $timestamp = time();

                    // contenuto del consenso
                    $contenuto = 'il ' . date( 'd/m/Y', $timestamp ) . ' alle ' . date( 'H:i:s', $timestamp ) . ( ( empty( $cv['value'] ) ) ? ' non' : NULL ) . ' è stato prestato il consenso per ' . $ck . ' tramite il modulo __carrello__ per il carrello #' . $_SESSION['carrello']['id'];

                    // se è presente un ID account
                    if( isset( $_SESSION['carrello']['intestazione_id_account'] ) ) {
                        $contenuto .= ' account #' . $_SESSION['carrello']['intestazione_id_account'];
                    }

                    // se è presente un ID anagrafica
                    if( isset( $_SESSION['carrello']['intestazione_id_anagrafica'] ) ) {
                        $contenuto .= ' anagrafica #' . $_SESSION['carrello']['intestazione_id_anagrafica'];
                    }

                    // log
                    logWrite( $contenuto, 'privacy', LOG_NOTICE );

                    // ID del consenso
                    // NOTA $ck è il codice del consenso ( PRIVACY_POLICY, ... ), carrelli_consensi.id_consenso è l'id della riga di consensi
                    $idConsenso = mysqlSelectValue(
                        $cf['mysql']['connection'],
                        'SELECT id FROM consensi WHERE codice = ?',
                        array( array( 's' => $ck ) )
                    );

                    // salvo le informazioni nella tabella carrelli_consensi
                    if( ! empty( $idConsenso ) ) {
                        $prvId = mysqlInsertRow(
                            $cf['mysql']['connection'],
                            array(
                                'id' => NULL,
                                'id_carrello' => $_SESSION['carrello']['id'],
                                'id_account' => ( isset( $_SESSION['carrello']['intestazione_id_account'] ) ) ? $_SESSION['carrello']['intestazione_id_account'] : NULL,
                                'id_anagrafica' => ( isset( $_SESSION['carrello']['intestazione_id_anagrafica'] ) ) ? $_SESSION['carrello']['intestazione_id_anagrafica'] : NULL,
                                'id_consenso' => $idConsenso,
                                'se_prestato' => $cv['value'],
                                'note' => $contenuto,
                                'timestamp_consenso' => $timestamp
                            ),
                            'carrelli_consensi'
                        );
                    } else {
                        logWrite( 'il consenso ' . $ck . ' non esiste nella tabella consensi, non registrato per il carrello #' . $_SESSION['carrello']['id'], 'privacy', LOG_ERR );
                    }

                }

            }

            // debug
            // echo '<pre>' . print_r( $_SESSION['carrello'], true ) . '</pre>';
            // echo '<pre>' . print_r( $_REQUEST['__carrello__'], true ) . '</pre>';
            // die();

            // inizializzazione totali carrello
            $_SESSION['carrello']['prezzo_netto_totale']        = 0.0;
            $_SESSION['carrello']['prezzo_lordo_totale']        = 0.0;
            $_SESSION['carrello']['prezzo_netto_finale']        = 0.0;
            $_SESSION['carrello']['prezzo_lordo_finale']        = 0.0;
            $_SESSION['carrello']['sconto_percentuale']         = 0.0;
            $_SESSION['carrello']['sconto_valore']              = 0.0;

            // politica delle spese di spedizione ( vedi $cf['ecommerce']['spedizione'] in _030.common.php )
            // NOTA le colonne carrelli.costo_spedizione_* ( _202610011840.carrelli.spedizione.sql ) si scrivono solo con la
            // spedizione per ordine: il carrello si salva chiave per chiave, e con la politica per articolo un deploy che
            // non ha ancora la patch continua a funzionare
            $spedizionePerOrdine = ( ( $cf['ecommerce']['spedizione'] ?? 'articolo' ) == 'ordine' );
            if( $spedizionePerOrdine ) {
                $_SESSION['carrello']['costo_spedizione_netto'] = 0.0;
                $_SESSION['carrello']['costo_spedizione_lordo'] = 0.0;
            }

            // TODO aggiungere l'inizializzazione coupon_percentuale e coupon_valore

            // inizializzazione calcolatore articoli aggiunti
            $deltaArticoli = array();

            // debug
            // die( print_r( $_SESSION['carrello'], true ) );
            // die( print_r( $_SESSION['carrello']['articoli'], true ) );
            // die( print_r( $_REQUEST['__carrello__']['__articolo__'], true ) );

            // NOTA un id_articolo che non e' un numero e' un codice: link e moduli scritti prima del 02/03/2026, quando
            // l'id dell'articolo era il suo codice, e i progetti che mandano il codice di proposito. Si traduce nell'id
            // ( articoli.codice ), una volta sola e prima di tutto il resto, sia per __articolo__ sia per __articoli__;
            // se il codice non esiste l'articolo non entra nel carrello ( 2026-09-30, __articoli__ dal 2026-10-12 )
            if( isset( $_REQUEST['__carrello__']['__articolo__']['id_articolo'] ) && ! ctype_digit( (string) $_REQUEST['__carrello__']['__articolo__']['id_articolo'] ) ) {
                $idArticolo = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT id FROM articoli WHERE codice = ?',
                    array( array( 's' => $_REQUEST['__carrello__']['__articolo__']['id_articolo'] ) )
                );
                if( empty( $idArticolo ) ) {
                    logWrite( 'articolo ' . $_REQUEST['__carrello__']['__articolo__']['id_articolo'] . ' inesistente, scartato dal carrello #' . $_SESSION['carrello']['id'], 'cart', LOG_WARNING );
                }
                $_REQUEST['__carrello__']['__articolo__']['id_articolo'] = $idArticolo;
            }

            // NOTA per __articoli__ la chiave della riga, quando coincide con l'id_articolo, è anch'essa un codice e va
            // tradotta con lui, altrimenti la riga entrerebbe in sessione sotto il codice
            if( isset( $_REQUEST['__carrello__']['__articoli__'] ) && is_array( $_REQUEST['__carrello__']['__articoli__'] ) ) {
                $articoliTradotti = array();
                foreach( $_REQUEST['__carrello__']['__articoli__'] as $key => $item ) {
                    if( isset( $item['id_articolo'] ) && ! ctype_digit( (string) $item['id_articolo'] ) ) {
                        $idArticolo = mysqlSelectValue(
                            $cf['mysql']['connection'],
                            'SELECT id FROM articoli WHERE codice = ?',
                            array( array( 's' => $item['id_articolo'] ) )
                        );
                        if( empty( $idArticolo ) ) {
                            logWrite( 'articolo ' . $item['id_articolo'] . ' inesistente, scartato dal carrello #' . $_SESSION['carrello']['id'], 'cart', LOG_WARNING );
                            continue;
                        }
                        $key = ( (string) $key === (string) $item['id_articolo'] ) ? $idArticolo : $key;
                        $item['id_articolo'] = $idArticolo;
                    }
                    $articoliTradotti[ $key ] = $item;
                }
                $_REQUEST['__carrello__']['__articoli__'] = $articoliTradotti;
            }

            // NOTA un articolo che non esiste più nel catalogo non resta in sessione: la sua riga non si può scrivere in
            // carrelli_articoli, e il carrello mostrerebbe una riga vuota fino al checkout, che si chiuderebbe senza
            // niente da vendere; anche un codice rimasto in sessione da prima delle traduzioni non è un id, e se ne va
            if( isset( $_SESSION['carrello']['articoli'] ) && is_array( $_SESSION['carrello']['articoli'] ) ) {
                foreach( $_SESSION['carrello']['articoli'] as $key => $dati ) {
                    if( ! empty( $dati['id_articolo'] ) && ! mysqlSelectValue(
                        $cf['mysql']['connection'],
                        'SELECT id FROM articoli WHERE id = ?',
                        array( array( 's' => $dati['id_articolo'] ) )
                    ) ) {
                        logWrite( 'articolo ' . $dati['id_articolo'] . ' inesistente, tolto dalla sessione del carrello #' . $_SESSION['carrello']['id'], 'cart', LOG_WARNING );
                        unset( $_SESSION['carrello']['articoli'][ $key ] );
                    }
                }
            }

            // STEP 4 - gestione acquisto singolo articolo
            if( isset( $_REQUEST['__carrello__']['__articolo__']['id_articolo'] ) ) {

                $rowKey = $_REQUEST['__carrello__']['__articolo__']['id_articolo'].(
                    ( isset( $_REQUEST['__carrello__']['__articolo__']['destinatario_id_anagrafica'] ) )
                    ?
                    $_REQUEST['__carrello__']['__articolo__']['destinatario_id_anagrafica']
                    :
                    (
                        ( isset( $_REQUEST['__carrello__']['destinatario_id_anagrafica'] ) )
                        ?
                        $_REQUEST['__carrello__']['destinatario_id_anagrafica']
                        :
                        NULL
                    )
                );

                // die( 'rowKey ' . $rowKey . PHP_EOL );

                // quantità acquistata
                $_REQUEST['__carrello__']['__articolo__']['quantita'] = ( isset( $_REQUEST['__carrello__']['__articolo__']['quantita'] ) )
                    ? $_REQUEST['__carrello__']['__articolo__']['quantita']
                    : (
                        ( isset( $_SESSION['carrello']['articoli'][ $rowKey ]['quantita'] ) )
                        ? ( $_SESSION['carrello']['articoli'][ $rowKey ]['quantita'] + 1 )
                        : 1
                    );

                // dettaglio articolo aggiunto
                $deltaArticoli[ $_REQUEST['__carrello__']['__articolo__']['id_articolo'] ] = array(
                    'id_articolo' => $_REQUEST['__carrello__']['__articolo__']['id_articolo'],
                    'quantita' => ( isset( $_REQUEST['__carrello__']['__articolo__']['quantita'] ) )
                    ? $_REQUEST['__carrello__']['__articolo__']['quantita']
                    : 1
                );

                // debug
                // die( 'qta ' . $_REQUEST['__carrello__']['__articolo__']['quantita'] );

                // log
                logWrite( 'acquisto singolo articolo ' . $_REQUEST['__carrello__']['__articolo__']['id_articolo'] . ' x ' . $_REQUEST['__carrello__']['__articolo__']['quantita'], 'cart' );

                /*
                if( isset( $cf['facebook']['profile']['pixel']['id'] ) && isset( $cf['facebook']['profile']['pixel']['token'] ) ) {

                    // dati
                    $data = array(
                        'access_token' => $cf['facebook']['profile']['pixel']['token'],
                        'data' => json_encode(
                            array(
                                array(
                                    'event_name' => 'AddToCart',
                                    'event_time' => time(),
                                    'action_source' => 'website',
                                    'user_data' => array(
                                        'external_id' => array(
                                            hash( 'sha256', $_REQUEST['__carrello__']['id'] )
                                        )
                                    ),
                                    'custom_data' => array(
                                        'currency' => 'EUR',
                                        'value' => '142.52'
                                    )
                                )
                            )
                        )
                    );

                    // chiamata
                    restCall(
                        'https://graph.facebook.com/v15.0/'.$cf['facebook']['profile']['pixel']['id'].'/events',
                        METHOD_POST,
                        $data,
                        MIME_X_WWW_FORM_URLENCODED,
                        MIME_APPLICATION_JSON,
                        $status,
                        array(),
                        NULL,
                        NULL,
                        $error
                    );

                    // debug
                    // echo '<pre>';
                    // print_r( $_REQUEST['__carrello__'] );
                    // print_r( $_REQUEST['__carrello__']['__articolo__'] );
                    // print_r( $data );
                    // print_r( $status );
                    // print_r( $error );
                    // echo '</pre>';

                }
                */

                // calcolo la chiave
                // $rowKey = $_REQUEST['__carrello__']['__articolo__']['id_articolo'].( ( isset( $_REQUEST['__carrello__']['__articolo__']['destinatario_id_anagrafica'] ) ) ? $_REQUEST['__carrello__']['__articolo__']['destinatario_id_anagrafica'] : NULL );
                $rowKey = $_REQUEST['__carrello__']['__articolo__']['id_articolo'].(
                    ( isset( $_REQUEST['__carrello__']['__articolo__']['destinatario_id_anagrafica'] ) )
                    ?
                    $_REQUEST['__carrello__']['__articolo__']['destinatario_id_anagrafica']
                    :
                    (
                        ( isset( $_REQUEST['__carrello__']['destinatario_id_anagrafica'] ) )
                        ?
                        $_REQUEST['__carrello__']['destinatario_id_anagrafica']
                        :
                        NULL
                    )
                );

                // aggiunta articolo al carrello
                // TODO aggiungere anche l'id_coupon se presente
                $_REQUEST['__carrello__'] = array_replace_recursive(
                    $_REQUEST['__carrello__'],
                    array(
                        '__articoli__' => array(
                            // $_REQUEST['__carrello__']['__articolo__']['id_articolo'] => array(
                            $rowKey => array(
                                'quantita' => $_REQUEST['__carrello__']['__articolo__']['quantita'],
                                'id_articolo' => $_REQUEST['__carrello__']['__articolo__']['id_articolo'],
                                'id_rinnovo' => ( isset( $_REQUEST['__carrello__']['__articolo__']['id_rinnovo'] ) ) ? $_REQUEST['__carrello__']['__articolo__']['id_rinnovo'] : NULL,
                                'destinatario_id_anagrafica' => ( isset( $_REQUEST['__carrello__']['__articolo__']['destinatario_id_anagrafica'] ) ) ? $_REQUEST['__carrello__']['__articolo__']['destinatario_id_anagrafica'] : NULL,
                                'id_mastro_provenienza' => ( isset( $_REQUEST['__carrello__']['__articolo__']['id_mastro_provenienza'] ) ) ? $_REQUEST['__carrello__']['__articolo__']['id_mastro_provenienza'] : NULL,
                                'id_iva' => ( isset( $_REQUEST['__carrello__']['__articolo__']['id_iva'] ) ) ? $_REQUEST['__carrello__']['__articolo__']['id_iva'] : NULL,
                                'id_listino' => ( isset( $_REQUEST['__carrello__']['__articolo__']['id_listino'] ) ) ? $_REQUEST['__carrello__']['__articolo__']['id_listino'] : NULL,
                                // 'sconto_percentuale' => 0,
                                // 'sconto_valore' => 0
                            )
                        )
                    )
                );

            }

            // FINE ACQUISTO SINGOLO ARTICOLO

            // debug
            // echo '<pre>' . print_r( $_REQUEST['__carrello__']['__articoli__'], true ) . '</pre>';
            // die( print_r( $_SESSION['carrello']['articoli'], true ) );
            // die( print_r( $_REQUEST['__carrello__']['__articoli__'], true ) );
            // echo '<pre>' . print_r( $_SESSION['carrello'], true ) . '</pre>';
            // echo '<pre>' . print_r( $_REQUEST['__carrello__'], true ) . '</pre>';
            // die();

            // integro gli articoli
            // TODO documentare cosa fa questa parte
            // integra i campi dal model, poi? calcola i delta per l'evento aggiungi al carrello?
            if( isset( $_REQUEST['__carrello__']['__articoli__'] ) && is_array( $_REQUEST['__carrello__']['__articoli__'] ) ) {

                // timer
                timerCheck( $cf['speed'], '-> inizio ciclo integrazione articoli' );

                foreach( $_REQUEST['__carrello__']['__articoli__'] as $key => &$item ) {

                    if( isset( $item['id_articolo'] ) ) {

                        // TODO se $key è empty, costruire come id_articolo + id_anagrafica se id_articolo non è vuoto
                        $rKey = $item['id_articolo'].(
                            ( isset( $item['destinatario_id_anagrafica'] ) )
                            ? $item['destinatario_id_anagrafica']
                            : (
                                ( isset( $_REQUEST['__carrello__']['destinatario_id_anagrafica'] ) )
                                ?
                                $_REQUEST['__carrello__']['destinatario_id_anagrafica']
                                :
                                NULL
                            )
                        );
                        $key = ( $key != $rKey ) ? $rKey : $key;
                        if( ! empty( $key ) ) {
                            // die( 'key ' . $key . ' rKey ' . $rKey . PHP_EOL );
                            // $deltaArticoli[ $item['id_articolo'].( ( isset( $item['destinatario_id_anagrafica'] ) ) ? $item['destinatario_id_anagrafica'] : NULL ) ] = array(
                            $deltaArticoli[ $key ] = array(
                                'id_articolo' => $item['id_articolo'],
                                'quantita' => ( isset( $_SESSION['carrello']['articoli'][ $key ][ $field ] ) )
                                ? string2num( $_SESSION['carrello']['articoli'][ $key ][ $field ], true ) - string2num( $item['quantita'], true )
                                : $item['quantita']
                            );
                            foreach( $cf['ecommerce']['fields']['articoli'] as $field => $model ) {
                                // if( ! isset( $item[ $field ] ) && ! isset( $_SESSION['carrello']['articoli'][ $item['id_articolo'].( ( isset( $item['destinatario_id_anagrafica'] ) ) ? $item['destinatario_id_anagrafica'] : NULL ) ][ $field ] ) ) {
                                // echo 'valuto ' . $field . '<br>' . PHP_EOL;
                                if( ! isset( $item[ $field ] ) && ! isset( $_SESSION['carrello']['articoli'][ $key ][ $field ] ) ) {
                                    $item[ $field ] = $model['default'];
                                }
                            }
                            // NOTA listino, sconto e coupon di riga arrivano qui solo dagli operatori: filtraRichiestaCarrello(), in testa alla controller, li toglie dalle richieste degli altri
                            // echo '<pre>' . print_r( $item, true ) . '</pre>';

                            if( isset( $_SESSION['carrello']['articoli'][ $key ] ) ) {
                                $_SESSION['carrello']['articoli'][ $key ] = array_replace_recursive(
                                    $_SESSION['carrello']['articoli'][ $key ],
                                    $item
                                );
                            } else {
                                $_SESSION['carrello']['articoli'][ $key ] = $item;
                            }
                            // echo '<pre>' . print_r( $_SESSION['carrello']['articoli'][ $item['id_articolo'].( ( isset( $item['destinatario_id_anagrafica'] ) ) ? $item['destinatario_id_anagrafica'] : NULL ) ], true ) . '</pre>';
                        }
                        if( isset( $_REQUEST['__carrello__']['__svuota__'] ) && ! empty( $_REQUEST['__carrello__']['__svuota__'] ) ) {
                            $_SESSION['carrello']['articoli'][ $key ]['quantita'] = 0;
                        }

                    }

                }

            }

            // debug
            // echo '<pre>' . print_r( $_REQUEST['__carrello__']['__articoli__'], true ) . '</pre>';
            // echo '<pre>' . print_r( $_SESSION['carrello']['articoli'], true ) . '</pre>';
            // echo '<pre>' . print_r( $_SESSION['carrello'], true ) . '</pre>';
            // echo '<pre>' . print_r( $_REQUEST['__carrello__'], true ) . '</pre>';
            // die();

            // SVUOTAMENTO TOTALE CARRELLO
            if( isset( $_REQUEST['__carrello__']['__svuota__'] ) && ! empty( $_REQUEST['__carrello__']['__svuota__'] ) ) {
                foreach( $_SESSION['carrello']['articoli'] as $key => $dati ) {
                    $_SESSION['carrello']['articoli'][ $key ]['quantita'] = 0;
                }
            }

            // timer
            timerCheck( $cf['speed'], '-> inizio ciclo principale articoli' );

            // STEP 5 - acquisto articoli multipli
            if( isset( $_SESSION['carrello']['articoli'] ) && is_array( $_SESSION['carrello']['articoli'] ) ) {

                // ciclo sugli articoli
                foreach( $_SESSION['carrello']['articoli'] as $rKey => $dati ) {
                    if( isset( $dati['id_articolo'] ) && ! empty( $dati['id_articolo'] ) ) {

                        // chiave di riga
                        $rowKey = $dati['id_articolo'].
                            (
                                ( isset( $dati['destinatario_id_anagrafica'] ) )
                                ? $dati['destinatario_id_anagrafica']
                                : (
                                    ( isset( $_REQUEST['__carrello__']['destinatario_id_anagrafica'] ) )
                                    ? $_REQUEST['__carrello__']['destinatario_id_anagrafica']
                                    : NULL
                                )
                            );

                        // debug
                        // echo 'valuto la riga ' . $rowKey . PHP_EOL;
                        // die( print_r( $dati, true ) );
                        if( empty( $dati['destinatario_id_anagrafica'] ) ) {
                            // print_r( $_SESSION['carrello'] );
                            // die( 'destinatario_id_anagrafica vuoto' . PHP_EOL );
                        }

                        // la quantità è un numero intero di pezzi: carrelli_articoli.quantita è int, e il prezzo
                        // va calcolato sullo stesso numero che si scrive nella riga, altrimenti 0.5 pezzi
                        // costano metà e a database diventano un pezzo intero
                        $quantitaRichiesta = $dati['quantita'] ?? 0;
                        $dati['quantita'] = max( 0, (int) floor( (float) string2num( $quantitaRichiesta, true ) ) );
                        if( (string) $dati['quantita'] !== (string) $quantitaRichiesta && ! empty( $quantitaRichiesta ) ) {
                            logWrite( 'quantità ' . $quantitaRichiesta . ' dell\'articolo ' . $dati['id_articolo'] . ' ricondotta a ' . $dati['quantita'], 'cart', LOG_WARNING );
                        }

                        // eliminazione articolo dal carrello
                        if( empty( $dati['quantita'] ) && ! empty( $dati['id_articolo'] ) ) {

                            /**
                             * NON si cancella una riga su cui è già entrato del denaro.
                             *
                             * `pagamenti.id_carrelli_articoli` ha una FK **ON DELETE CASCADE**:
                             * cancellare una riga di carrello porta via anche i pagamenti incassati
                             * su quella riga. `documenti_articoli.id_carrelli_articoli` invece è
                             * SET NULL, quindi il documento sopravvive — **senza pagamento**.
                             *
                             * Il risultato è un documento che stampa 0 e risulta da saldare mentre
                             * il cliente ha pagato: il totale del corpo lettera nasce dai pagamenti,
                             * non dalle righe. Da fuori sembra un difetto della stampa, e ci si
                             * arriva solo se qualcuno reclama. Su un deploy dove è stato misurato
                             * erano 17 ricevute in cinque giorni.
                             *
                             * La condizione di salvaguardia — denaro incassato
                             * ( `timestamp_pagamento` ) oppure documentato ( `id_documento` ) — è la
                             * stessa già usata da `carrelliAbbandonati()` e dalla chiusura dei
                             * carrelli saldati: sono tre punti che devono dare la stessa risposta
                             * sulla stessa riga. I pagamenti ancora aperti NON proteggono niente:
                             * sono artefatti di checkout e devono poter sparire con la riga.
                             *
                             * TODO questa cancellazione elimina tutte le righe con l'articolo per qualunque destinatario_id_anagrafica, bisogna sistemarla ma questo richiede modifiche all'interfaccia
                             */
                            $righeProtette = mysqlSelectColumn(
                                'id',
                                $cf['mysql']['connection'],
                                'SELECT carrelli_articoli.id
                                   FROM carrelli_articoli
                                  WHERE carrelli_articoli.id_articolo = ?
                                    AND carrelli_articoli.id_carrello = ?
                                    AND ( EXISTS (
                                              SELECT 1 FROM pagamenti
                                               WHERE pagamenti.id_carrelli_articoli = carrelli_articoli.id
                                                 AND ( pagamenti.timestamp_pagamento IS NOT NULL
                                                       OR pagamenti.id_documento IS NOT NULL )
                                          )
                                          OR EXISTS (
                                              SELECT 1 FROM documenti_articoli
                                               WHERE documenti_articoli.id_carrelli_articoli = carrelli_articoli.id
                                                 AND documenti_articoli.id_documento IS NOT NULL
                                          )
                                        )',
                                array(
                                    array( 's' => $dati['id_articolo'] ),
                                    array( 's' => $_SESSION['carrello']['id'] )
                                )
                            );

                            // elimino l'articolo
                            mysqlQuery(
                                $cf['mysql']['connection'],
                                'DELETE FROM carrelli_articoli
                                  WHERE id_articolo = ?
                                    AND id_carrello = ?
                                    AND NOT EXISTS (
                                            SELECT 1 FROM pagamenti
                                             WHERE pagamenti.id_carrelli_articoli = carrelli_articoli.id
                                               AND ( pagamenti.timestamp_pagamento IS NOT NULL
                                                     OR pagamenti.id_documento IS NOT NULL )
                                        )
                                    AND NOT EXISTS (
                                            SELECT 1 FROM documenti_articoli
                                             WHERE documenti_articoli.id_carrelli_articoli = carrelli_articoli.id
                                               AND documenti_articoli.id_documento IS NOT NULL
                                        )',
                                array(
                                    array( 's' => $dati['id_articolo'] ),
                                    array( 's' => $_SESSION['carrello']['id'] )
                                )
                            );

                            /**
                             * Se qualcosa è stato trattenuto lo si dice, a LOG_WARNING: è la regola
                             * che funziona, non un guasto, e dal 2026-10-21 in produzione il livello
                             * di log è WARNING, quindi la riga si scrive proprio dove serve sapere che
                             * un utente ha provato a togliere dal carrello qualcosa di già pagato.
                             */
                            if( ! empty( $righeProtette ) ) {
                                logWrite(
                                    'NON cancellate dal carrello ' . $_SESSION['carrello']['id']
                                    . ' le righe ' . implode( ',', $righeProtette )
                                    . ' dell\'articolo ' . $dati['id_articolo']
                                    . ': hanno pagamenti incassati o documenti emessi',
                                    'cart',
                                    LOG_WARNING
                                );
                            }

                            // debug
                            // die( 'elimino articolo ' . $_SESSION['carrello']['articoli'][ $rowKey ]['id_articolo'] . ' rowKey ' . $rowKey . PHP_EOL );

                            // log
                            logWrite( 'eliminato articolo ' . $_SESSION['carrello']['articoli'][ $rowKey ]['id_articolo'] . ' dal carrello ' . $_SESSION['carrello']['id'], 'cart' );

                            // aggiorno la riga dell'articolo
                            unset( $_SESSION['carrello']['articoli'][ $rowKey ] );

                        } else { 

                            // debug
                            // print_r( $dati );

                            // aggiorno la riga dell'articolo
                            $_SESSION['carrello']['articoli'][ $rowKey ]['id_carrello']                 = $_SESSION['carrello']['id'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['id_articolo']                 = $dati['id_articolo'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['id_iva']                      = $dati['id_iva'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['id_listino']                  = $dati['id_listino'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['quantita']                    = $dati['quantita'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['destinatario_id_anagrafica']  = $dati['destinatario_id_anagrafica'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['id_rinnovo']                  = $dati['id_rinnovo'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['id_coupon']                   = $dati['id_coupon'] ?? NULL;
                            $_SESSION['carrello']['articoli'][ $rowKey ]['coupon_percentuale']          = $dati['coupon_percentuale'] ?? NULL;
                            $_SESSION['carrello']['articoli'][ $rowKey ]['coupon_valore']               = $dati['coupon_valore'] ?? NULL;
                            $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_percentuale']          = $dati['sconto_percentuale'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_valore']               = $dati['sconto_valore'];

                            // TODO aggiungere colonne coupon_percentuale e coupon_valore e id_coupon
                            // TODO qui va valorizzata solo la colonna id_coupon, le colonne del valore vanno calcolate sotto

                            // normalizzazione valori numerici
                            $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_percentuale'] = ( isset( $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_percentuale'] ) ) ? str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_percentuale'] ) : 0.0;
                            $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_valore'] = ( isset( $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_valore'] ) ) ? str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_valore'] ) : 0.0;

                            // TODO qui calcolare coupon_percentuale e coupon_valore

                            // timer
                            timerCheck( $cf['speed'], '-> inizio ricerca descrizione articolo ' . $dati['id_articolo'] );

                            // trovo la descrizione dell'articolo
                            $_SESSION['carrello']['articoli'][ $rowKey ]['descrizione'] = implode( ' / ',
                                trimArray(
                                    array(
                                        mysqlSelectCachedValue(
                                            $cf['memcache']['connection'],
                                            $cf['mysql']['connection'],
                                            'SELECT __label__ FROM anagrafica_view_static WHERE id = ?',
                                            array(
                                                array( 's' => $dati['destinatario_id_anagrafica'] )
                                            )
                                        ),
                                        mysqlSelectCachedValue(
                                            $cf['memcache']['connection'],
                                            $cf['mysql']['connection'],
                                            'SELECT nome FROM articoli_view WHERE id = ?',
                                            array(
                                                array( 's' => $dati['id_articolo'] )
                                            )
                                        )
                                    )
                                )
                            );

                            $_SESSION['carrello']['articoli'][ $rowKey ]['prodotto'] = mysqlSelectCachedValue(
                                $cf['memcache']['connection'],
                                $cf['mysql']['connection'],
                                'SELECT prodotto FROM articoli_view WHERE id = ?',
                                array( array( 's' => $dati['id_articolo'] ) )
                            );

                            // il codice dell'articolo, che il carrello mostra: id_articolo e' l'id numerico ( 2026-09-30 )
                            $_SESSION['carrello']['articoli'][ $rowKey ]['codice_articolo'] = mysqlSelectCachedValue(
                                $cf['memcache']['connection'],
                                $cf['mysql']['connection'],
                                'SELECT codice FROM articoli_view WHERE id = ?',
                                array( array( 's' => $dati['id_articolo'] ) )
                            );

                            $_SESSION['carrello']['articoli'][ $rowKey ]['categorie'] = mysqlSelectCachedValue(
                                $cf['memcache']['connection'],
                                $cf['mysql']['connection'],
                                'SELECT categorie FROM articoli_view WHERE id = ?',
                                array( array( 's' => $dati['id_articolo'] ) )
                            );

                            // timer
                            timerCheck( $cf['speed'], '-> inizio calcolo prezzi per articolo ' . $dati['id_articolo'] );

                            // trovo il prezzo base dell'articolo
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_unitario'] = calcolaPrezzoNettoArticoloCarrello(
                                $dati['id_articolo'],
                                $_SESSION['carrello'],
                                $rowKey
                            );

                            // timer
                            timerCheck( $cf['speed'], '-> fine calcolo prezzo netto articolo #' . $dati['id_articolo'] );

                            // debug
                            // die( print_r( $_SESSION['carrello'], true ) );

                            // trovo il prezzo lordo dell'articolo
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_unitario'] = calcolaPrezzoLordoArticoloCarrello(
                                $dati['id_articolo'],
                                $_SESSION['carrello'],
                                $rowKey
                            );

                            // timer
                            timerCheck( $cf['speed'], '-> fine calcolo prezzo lordo articolo #' . $dati['id_articolo'] );

                            // debug
                            // die( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_unitario'] );

                            // trovo i prezzi totali
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'] = $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_unitario'] * $_SESSION['carrello']['articoli'][ $rowKey ]['quantita'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'] = $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_unitario'] * $_SESSION['carrello']['articoli'][ $rowKey ]['quantita'];

                            // TODO calcolo e applico lo sconto per riga
                            if( ! empty( $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_percentuale'] ) && is_numeric( $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_percentuale'] ) && $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_percentuale'] > 0.0 ) {
                                $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_valore'] = $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'] / 100 * $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_percentuale'];
                            }

                            // calcolo e applico le spese di spedizione nette per riga
                            // NOTA con la spedizione per ordine le righe non ne hanno: il costo si calcola una volta sola, dopo i coupon
                            $_SESSION['carrello']['articoli'][ $rowKey ]['costo_spedizione_netto'] = ( $spedizionePerOrdine ) ? 0.0 : calcolaCostoSpedizioneNettoArticolo(
                                $cf['memcache']['connection'],
                                $cf['mysql']['connection'],
                                $dati['id_articolo'],
                                $_SESSION['carrello']['articoli'][ $rowKey ]['quantita'],
                                ( ( ! empty( $_SESSION['carrello']['articoli'][ $rowKey ]['id_listino'] ) ) ? $_SESSION['carrello']['articoli'][ $rowKey ]['id_listino'] : $_SESSION['carrello']['id_listino'] ),
                                $_SESSION['carrello']['id_zona'] ?? NULL
                            );

                            // calcolo e applico le spese di spedizione lorde per riga
                            $_SESSION['carrello']['articoli'][ $rowKey ]['costo_spedizione_lordo'] = ( $spedizionePerOrdine ) ? 0.0 : calcolaCostoSpedizioneLordoArticolo(
                                $cf['memcache']['connection'],
                                $cf['mysql']['connection'],
                                $dati['id_articolo'],
                                $_SESSION['carrello']['articoli'][ $rowKey ]['quantita'],
                                ( ( ! empty( $_SESSION['carrello']['articoli'][ $rowKey ]['id_listino'] ) ) ? $_SESSION['carrello']['articoli'][ $rowKey ]['id_listino'] : $_SESSION['carrello']['id_listino'] ),
                                $_SESSION['carrello']['articoli'][ $rowKey ]['id_iva'],
                                $_SESSION['carrello']['id_zona'] ?? NULL
                            );

                            // TODO calcolo e applico il coupon per riga
                            // se è presente un id_coupon
                            // valorizzare i campi coupon_percentuale e coupon_valore
                            $_SESSION['carrello']['articoli'][ $rowKey ]['coupon_valore'] = calcolaValoreCouponPerRiga(
                                $cf['mysql']['connection'],
                                $_SESSION['carrello']['articoli'][ $rowKey ]['id_coupon'],
                                $_SESSION['carrello']['articoli'][ $rowKey ]['id'],
                                ( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'] + $_SESSION['carrello']['articoli'][ $rowKey ]['costo_spedizione_lordo'] - $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_valore'] )
                            );

                            // debug
                            // echo 'valore calcolato ' . $_SESSION['carrello']['articoli'][ $rowKey ]['coupon_valore'] . ' per il coupon ' . $_SESSION['carrello']['articoli'][ $rowKey ]['id_coupon'] . PHP_EOL;

                            // TODO trovo i prezzi finali
                            // TODO calcolare correttamente lo sconto sul netto
                            // TODO aggiungere al calcolo il valore del coupon per riga
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_finale'] = $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'] + $_SESSION['carrello']['articoli'][ $rowKey ]['costo_spedizione_netto'] - $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_valore'] - $_SESSION['carrello']['articoli'][ $rowKey ]['coupon_valore'];
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_finale'] = $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'] + $_SESSION['carrello']['articoli'][ $rowKey ]['costo_spedizione_lordo'] - $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_valore'] - $_SESSION['carrello']['articoli'][ $rowKey ]['coupon_valore'];

                            // aggiorno la riga
                            // TODO aggiungere i campi id_coupon, coupon_percentuale e coupon_valore
                            $_SESSION['carrello']['articoli'][ $rowKey ]['id'] = mysqlInsertRow(
                                $cf['mysql']['connection'],
                                array(
                                    'id_carrello'                   => $_SESSION['carrello']['articoli'][ $rowKey ]['id_carrello'],
                                    'id_articolo'                   => $_SESSION['carrello']['articoli'][ $rowKey ]['id_articolo'],
                                    'descrizione'                   => $_SESSION['carrello']['articoli'][ $rowKey ]['descrizione'],
                                    'destinatario_id_anagrafica'    => $_SESSION['carrello']['articoli'][ $rowKey ]['destinatario_id_anagrafica'],
                                    'id_mastro_provenienza'         => $_SESSION['carrello']['articoli'][ $rowKey ]['id_mastro_provenienza'],
                                    'id_rinnovo'                    => $_SESSION['carrello']['articoli'][ $rowKey ]['id_rinnovo'],
                                    'id_iva'                        => $_SESSION['carrello']['articoli'][ $rowKey ]['id_iva'],
                                    'id_listino'                    => $_SESSION['carrello']['articoli'][ $rowKey ]['id_listino'],
                                    'id_coupon'                     => $_SESSION['carrello']['articoli'][ $rowKey ]['id_coupon'],
                                    'quantita'                      => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['quantita'] ?? '' ),
                                    'prezzo_netto_unitario'         => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_unitario'] ?? '' ),
                                    'prezzo_lordo_unitario'         => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_unitario'] ?? '' ),
                                    'prezzo_netto_totale'           => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'] ?? '' ),
                                    'prezzo_lordo_totale'           => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'] ?? '' ),
                                    'costo_spedizione_netto'        => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['costo_spedizione_netto'] ?? '' ),
                                    'costo_spedizione_lordo'        => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['costo_spedizione_lordo'] ?? '' ),
                                    'sconto_percentuale'            => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_percentuale'] ?? '' ),
                                    'sconto_valore'                 => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['sconto_valore'] ?? '' ),
                                    'coupon_percentuale'            => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['coupon_percentuale'] ?? '' ),
                                    'coupon_valore'                 => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['coupon_valore'] ?? '' ),
                                    'prezzo_netto_finale'           => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_finale'] ?? '' ),
                                    'prezzo_lordo_finale'           => str_replace( ',', '.', $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_finale'] ?? '' )
                                ),
                                'carrelli_articoli',
                                true,
                                false,
                                array(
                                    'id_carrello',
                                    'id_articolo',
                                    'destinatario_id_anagrafica'
                                )
                            );

                            // arrotondo il prezzo finale
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'], 2 );
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'], 2 );
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_finale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_finale'], 2 );
                            $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_finale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_finale'], 2 );

                            // incremento i totali carrello
                            $_SESSION['carrello']['prezzo_netto_totale'] += $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'];
                            $_SESSION['carrello']['prezzo_lordo_totale'] += $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'];
                            $_SESSION['carrello']['prezzo_netto_finale'] += $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_finale'];
                            $_SESSION['carrello']['prezzo_lordo_finale'] += $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_finale'];

                            // debug
                            // echo $_SESSION['carrello']['prezzo_lordo_finale'] . PHP_EOL;
                            // die( print_r( $_SESSION['carrello'] ) );

                            // log
                            logWrite( 'aggiornato articolo ' . $_SESSION['carrello']['articoli'][ $rowKey ]['id_articolo'] . ' nel carrello ' . $_SESSION['carrello']['articoli'][ $rowKey ]['id_carrello'], 'cart' );

                        }

                    }
                }

            }

            // debug
            // echo '<pre>' . print_r( $_SESSION['carrello'], true ) . '</pre>';
            // echo '<pre>' . print_r( $_REQUEST['__carrello__'], true ) . '</pre>';
            // die();

            // STEP 6 - calcolo coupon
            // TODO aggiungere tabella carrelli_coupon dove aggiungere un numero arbitrario di coupon associandoli al carrello in generale (quelli per riga sono calcolati sopra)
            // TODO per ogni coupon associato al carrello fare i calcoli necessari se il coupon è in percentuale, dopodiché valorizzare i campi importo_lordo_coupon sulla riga e totale_lordo_coupon sul carrello
            // TODO infine aggiustare di conseguenza il totale del carrello

            // TODO se è stato inviato un codice coupon generale per il carrello lo aggiungo alla carrelli_coupon
            // TODO qui gestire l'aggiunta dei coupon a carrelli_coupon
            // NOTA il cliente digita il codice del coupon ( coupon.codice ), mentre carrelli.id_coupon e le altre
            // colonne id_coupon contengono coupon.id: prima del 02/03/2026 le due cose coincidevano, perché l'id del
            // coupon era il codice, e questo blocco scriveva il codice digitato direttamente in id_coupon; da quando
            // coupon.id è numerico il codice va tradotto nell'id, e il codice resta in carrelli.codice_coupon, che è
            // anche il campo che il template del carrello rimostra al cliente ( 2026-09-30 )
            if( isset( $_REQUEST['__carrello__']['codice_coupon'] ) ) {

                // codice digitato, vuoto se il cliente ha tolto il coupon
                $_SESSION['carrello']['codice_coupon'] = trim( (string) $_REQUEST['__carrello__']['codice_coupon'] );

                // id del coupon con quel codice, vuoto se il codice non esiste
                $_SESSION['carrello']['id_coupon'] = ( $_SESSION['carrello']['codice_coupon'] === '' ) ? NULL : mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT id FROM coupon WHERE codice = ?',
                    array( array( 's' => $_SESSION['carrello']['codice_coupon'] ) )
                );

                // un codice vuoto non è un coupon
                if( $_SESSION['carrello']['codice_coupon'] === '' ) {
                    $_SESSION['carrello']['codice_coupon'] = NULL;
                }

            } elseif( isset( $_REQUEST['__carrello__']['id_coupon'] ) ) {

                // ...
                $_SESSION['carrello']['id_coupon'] = $_REQUEST['__carrello__']['id_coupon'];

            }

            // TODO qui fare un ciclo e per ogni coupon calcolare il valore poi incrementare il campo totale_lordo_coupon del carrello
            // NOTA si entra anche con un codice digitato che non corrisponde a nessun coupon, perché la verifica qui sotto
            // lo respinga come inesistente e il cliente ne veda il motivo
            if( ! empty( $_SESSION['carrello']['id_coupon'] ) || ! empty( $_SESSION['carrello']['codice_coupon'] ) ) {

                // prelevo i dettagli relativi al coupon
                $coupon = ( empty( $_SESSION['carrello']['id_coupon'] ) ) ? array() : mysqlSelectRow(
                    $cf['mysql']['connection'],
                    'SELECT * FROM coupon WHERE id = ?',
                    array( array( 's' => $_SESSION['carrello']['id_coupon'] ) )
                );

                // debug
                // die( print_r( $coupon, true ) );

                // verifico se il coupon può essere utilizzato con questo carrello: date di
                // validità, esistenza del codice, uso singolo per persona, vincoli di articolo
                $esitoCoupon = verificaValiditaCoupon(
                    $cf['mysql']['connection'],
                    $coupon,
                    $_SESSION['carrello']['codice_coupon'] ?? NULL,
                    $_SESSION['carrello']
                );

                // ...
                $couponOk = $esitoCoupon['ok'];

                // motivo dell'eventuale scarto, a disposizione del template per il messaggio
                // all'utente; NON va messo in $_SESSION['carrello'], che viene salvato a
                // database chiave per chiave ( ogni chiave diventa una colonna della INSERT )
                $_SESSION['coupon']['errore'] = $esitoCoupon['errore'];

                // ...
                if( $couponOk ) {

                    // TODO aggiungo il coupon alla carrelli_coupon per id_carrello ed eventualmente anche per id_carrelli_articoli

                    // TODO calcolo il valore percentuale del coupon se applicabile
                    if( ! empty( $coupon['sconto_fisso'] ) ) {

                        // ...
                        $_SESSION['carrello']['sconto_valore_coupon'] = $coupon['sconto_fisso'];

                        // ...
                        $_SESSION['carrello']['sconto_percentuale_coupon'] = $_SESSION['carrello']['sconto_valore_coupon'] / $_SESSION['carrello']['prezzo_lordo_totale'] * 100;

                        // debug
                        // $_SESSION['carrello']['sconto_percentuale_coupon'] = 10;

                    }

                    // TODO calcolo il valore assoluto del coupon (direttamente o in conseguenza dello sconto percentuale)
                    if( ! empty( $coupon['sconto_percentuale'] ) ) {

                        // ...
                        $_SESSION['carrello']['sconto_percentuale_coupon'] = $coupon['sconto_percentuale'];

                        // ...
                        $_SESSION['carrello']['sconto_valore_coupon'] = $_SESSION['carrello']['prezzo_lordo_totale'] / 100 * $_SESSION['carrello']['sconto_percentuale_coupon'];

                        // debug
                        // $_SESSION['carrello']['sconto_valore_coupon'] = 100;

                    }

                    // calcolo il prezzo lordo finale
                    // NOTA il coupon si toglie dal finale delle righe, che comprende sconti e spedizioni per articolo; fino al
                    // 2026-10-01 il finale si ricalcolava dal totale, e con un coupon le spedizioni per articolo sparivano
                    $_SESSION['carrello']['prezzo_lordo_finale'] = $_SESSION['carrello']['prezzo_lordo_finale'] - $_SESSION['carrello']['sconto_valore_coupon'];

                } else {

                    // debug
                    // die( 'coupon ' . $_SESSION['carrello']['id_coupon'] . ' non utilizzabile' );

                    // log
                    logWrite( 'coupon ' . ( $_SESSION['carrello']['codice_coupon'] ?? $_SESSION['carrello']['id_coupon'] ) . ' rifiutato (' . $esitoCoupon['errore'] . ') per il carrello ' . $_SESSION['carrello']['id'], 'cart', LOG_WARNING );

                    // rimuovo il coupon inutilizzabile
                    $_SESSION['carrello']['id_coupon'] =
                    $_SESSION['carrello']['codice_coupon'] =
                    $_SESSION['carrello']['sconto_valore_coupon'] =
                    $_SESSION['carrello']['sconto_percentuale_coupon'] = NULL;

                }

            } else {

                // nessun coupon inserito: azzero anche l'eventuale messaggio di scarto precedente
                $_SESSION['coupon']['errore'] = NULL;

                // rimuovo il coupon inutilizzabile
                $_SESSION['carrello']['id_coupon'] =
                $_SESSION['carrello']['codice_coupon'] =
                $_SESSION['carrello']['sconto_valore_coupon'] =
                $_SESSION['carrello']['sconto_percentuale_coupon'] = NULL;

            }

            // STEP 6.5 - spedizione per ordine
            // NOTA si somma dopo il coupon, che non si applica alla spedizione
            if( $spedizionePerOrdine && ! empty( $_SESSION['carrello']['articoli'] ) ) {

                // costo della spedizione per la zona del carrello, con l'IVA della prima riga come ripiego
                $primaRiga = reset( $_SESSION['carrello']['articoli'] );
                $spedizione = calcolaCostoSpedizioneOrdine(
                    $cf['mysql']['connection'],
                    $_SESSION['carrello']['id_zona'] ?? NULL,
                    $primaRiga['id_iva'] ?? NULL
                );

                // la scrivo sul carrello e la sommo ai finali
                $_SESSION['carrello']['costo_spedizione_netto'] = $spedizione['netto'];
                $_SESSION['carrello']['costo_spedizione_lordo'] = $spedizione['lordo'];
                $_SESSION['carrello']['prezzo_netto_finale'] += $spedizione['netto'];
                $_SESSION['carrello']['prezzo_lordo_finale'] += $spedizione['lordo'];

            }

            // STEP 7 - calcoli finali

            // aggiorno l'anagrafica e l'account collegati al carrello
            aggiornaProprietarioCarrello( $_SESSION['carrello'] );

            // aggiornamento del flag se_login
            aggiornaFlagCarrelloSeLogin( $_SESSION['carrello'] );

            // aggiornamento del flag arrotonda_prezzo_finale
            aggiornaFlagCarrelloSeArrotondamento( $_SESSION['carrello'] );

            // se è settato il flag arrotonda_prezzo_finale arrotondo il prezzo finale
            if( $_SESSION['carrello']['arrotonda_prezzo_finale'] == 1000 ) {

                // arrotondo il prezzo finale
                $_SESSION['carrello']['prezzo_netto_finale'] = round( $_SESSION['carrello']['prezzo_netto_finale'], 5 );
                $_SESSION['carrello']['prezzo_lordo_finale'] = round( $_SESSION['carrello']['prezzo_lordo_finale'], 5 );

                if( isset( $_SESSION['carrello']['articoli'] ) && is_array( $_SESSION['carrello']['articoli'] ) ) {

                    // ciclo sugli articoli
                    foreach( $_SESSION['carrello']['articoli'] as $dati ) {

                        // chiave di riga
                        $rowKey = $dati['id_articolo'].$dati['destinatario_id_anagrafica'];

                        // arrotondo il prezzo finale
                        $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'], 5 );
                        $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'], 5 );
                        $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_finale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_finale'], 5 );
                        $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_finale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_finale'], 5 );

                    }

                }

            } else {

                // debug
                // die( 'arrotondo il prezzo finale ' . $_SESSION['carrello']['prezzo_netto_finale'] );
                // die( 'arrotondo il prezzo finale ' . $_SESSION['carrello']['prezzo_lordo_finale'] );

                // arrotondo il prezzo finale
                $_SESSION['carrello']['prezzo_netto_finale'] = round( $_SESSION['carrello']['prezzo_netto_finale'], 2 );
                $_SESSION['carrello']['prezzo_lordo_finale'] = round( $_SESSION['carrello']['prezzo_lordo_finale'], 2 );

                if( isset( $_SESSION['carrello']['articoli'] ) && is_array( $_SESSION['carrello']['articoli'] ) ) {

                    // ciclo sugli articoli
                    foreach( $_SESSION['carrello']['articoli'] as $dati ) {

                        // chiave di riga
                        $rowKey = $dati['id_articolo'].$dati['destinatario_id_anagrafica'];

                        // arrotondo il prezzo finale
                        $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_totale'], 2 );
                        $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_totale'], 2 );
                        $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_finale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_netto_finale'], 2 );
                        $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_finale'] = round( $_SESSION['carrello']['articoli'][ $rowKey ]['prezzo_lordo_finale'], 2 );

                    }

                }

            }

            // timestamp di aggiornamento del carrello
            $_SESSION['carrello']['timestamp_aggiornamento'] = time();

            // STEP 8 - salvataggio carrello nel database
            $_SESSION['carrello']['id'] = mysqlInsertRow(
                $cf['mysql']['connection'],
                array_diff_key(
                    $_SESSION['carrello'], array(
                        'articoli' => array(),
                        'metadati' => array(),
                        'valuta_utf8' => NULL,
                        'se_login' => NULL,
                        'arrotonda_prezzo_finale' => NULL,
                        'timestamp_aggiornamento' => time()
                    )
                ),
                'carrelli'
            );

            // evento Facebook
            fbEventAddToCart( $cf['memcache']['connection'], $cf['mysql']['connection'], $cf['facebook']['profile'], $_SESSION['carrello'], $deltaArticoli );

            // log
            logWrite( 'aggiornato il carrello ' . $_SESSION['carrello']['id'], 'cart' );

            // STEP 9 - salvataggio copia di sicurezza del carrello
            $f = DIR_VAR_SPOOL_CART . sprintf( '%08d', $_SESSION['carrello']['id'] ) . '.log';
            writeToFile( print_r( $_SESSION['carrello'], true ), $f );

            // rilascio del lock del carrello della sessione
            mysqlQuery(
                $cf['mysql']['connection'],
                'SELECT RELEASE_LOCK( concat( "carrello.", md5( concat( database(), ".carrello.", ? ) ) ) )',
                array( array( 's' => $_SESSION['id'] ) )
            );

            // debug
            // echo $f;

        }   // fine controllo antispam

    } // fine controllo se c'è una request per il carrello

    // debug
    // die( print_r( $_REQUEST['__carrello__'], true ) );
    // die( print_r( $_SESSION['carrello'], true ) );
    // die('H');
