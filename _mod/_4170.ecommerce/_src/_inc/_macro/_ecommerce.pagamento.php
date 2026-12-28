<?php

// debug
// var_dump( $_REQUEST['__pagamenti__'] );
// die( print_r( $_REQUEST, true ) );
// print_r( $_REQUEST );

// error_reporting(E_ALL);
// ini_set("display_errors", 1);

// checkout carrello
if (isset($_REQUEST['ck_carrello']) && ! empty($_REQUEST['ck_carrello'])) {

    // log
    logger('ricevuta richiesta di checkout diretto per il carrello #' . $_REQUEST['ck_carrello'], 'cassa');

    // ...
    // $_REQUEST['__pagamenti__']['id_carrello'] = $_REQUEST['ck_carrello'];
    $_REQUEST['__pagamenti__'] = mysqlSelectRow(
        $cf['mysql']['connection'],
        'SELECT id AS id_carrello, fatturazione_id_tipologia_documento, coalesce( intestazione_id_anagrafica, destinatario_id_anagrafica ) AS id_cliente FROM carrelli WHERE id = ?',
        array(array('s' => $_REQUEST['ck_carrello']))
    );

    // ...
    $_REQUEST['__pagamenti__']['righe'] = mysqlQuery(
        $cf['mysql']['connection'],
        // NOTA i rami dei documenti leggono importo_lordo_totale e importo_lordo_finale, che la cassa manda dal form e
        // che carrelli_articoli non ha ( le sue colonne sono prezzo_* ): fino al 2026-10-01 il checkout diretto
        // scartava le righe nella fatturazione MULTIPLA e le scriveva a zero nella SINGOLA; l'importo comprende la
        // spedizione per articolo, che i documenti poi scrivono in una riga a parte
        'SELECT carrelli_articoli.*,
                carrelli_articoli.prezzo_lordo_finale AS importo_lordo_totale,
                carrelli_articoli.prezzo_lordo_finale AS importo_lordo_finale,
                articoli.id_prodotto, articoli.id_reparto, articoli.nome AS nome_articolo, articoli.id_reparto
                FROM carrelli_articoli 
                INNER JOIN articoli ON articoli.id = carrelli_articoli.id_articolo 
                WHERE carrelli_articoli.id_carrello = ?',
        array(array('s' => $_REQUEST['__pagamenti__']['id_carrello']))
    );
} else {
}

// ...
if (isset($_REQUEST['ck_autoexport']) && ! empty($_REQUEST['ck_autoexport'])) {

    // log
    logger('ricevuto ck_autoexport:' . $_REQUEST['ck_autoexport'], 'cassa');

    // ...
    $_REQUEST['__pagamenti__']['autoexport'] = $_REQUEST['ck_autoexport'];

    // log
    logger('ricevuta richiesta di esportazione documento:' . $_REQUEST['__pagamenti__']['autoexport'], 'cassa');
}

// se è richiesto un carrello specifico
if (isset($_REQUEST['__pagamenti__'])) {

    // log
    logger('ricevuta richiesta di generazione documento:' . print_r($_REQUEST['__pagamenti__'], true), 'cassa');

    // debug
    // die( print_r( $_REQUEST['__pagamenti__'], true ) );

    // creo i documenti
    if (! empty($_REQUEST['__pagamenti__']['righe'])) {

        // log
        logger('trovate righe per la creazione del documento: ' . print_r($_REQUEST['__pagamenti__']['righe'], true), 'cassa');

        // debug
        // die( print_r( $_REQUEST['__pagamenti__'], true ) );
        // die( $_SESSION['carrello']['fatturazione_strategia'] );
        // die( print_r( $_REQUEST, true ) );

        // ...
        if (empty($_SESSION['carrello']['fatturazione_strategia']) && ! empty($_REQUEST['__pagamenti__']['fatturazione_strategia'])) {
            $_SESSION['carrello']['fatturazione_strategia'] = $_REQUEST['__pagamenti__']['fatturazione_strategia'];
        }

        // strategia di fatturazione documenti multipli
        if (isset($_SESSION['carrello']['fatturazione_strategia']) && $_SESSION['carrello']['fatturazione_strategia'] == 'MULTIPLA') {

            // debug
            // die( print_r( $_REQUEST['__pagamenti__'], true ) );

            // log
            logger('modalità di fatturazione MULTIPLA', 'cassa');

            // per ogni documento richiesto
            foreach ($_REQUEST['__pagamenti__']['righe'] as $pagamento) {

                // debug
                // die( print_r( $pagamento, true ) );

                // se la checkbox è flaggata
                if (! empty($pagamento['da_fare'])) {

                    // debug
                    // die( print_r( $pagamento, true ) );

                    // se il totale è maggiore di zero
                    if ($pagamento['importo_lordo_totale'] > 0) {

                        // debug
                        // echo 'creazione rata (pagamento #' . $idPagamento . ')' . PHP_EOL;
                        // die( print_r( $pagamento, true ) );

                        // se sto creando una rata
                        if (empty($pagamento['id_pagamento']) && ! empty($_REQUEST['__pagamenti__']['data_rate'])) {

                            // log
                            logger('creo una rata per questa riga', 'cassa');

                            // debug
                            // die( 'M'.$_REQUEST['__pagamenti__']['fatturazione_id_modalita_pagamento'] );

                            // aggiungo il pagamento
                            $idPagamento = mysqlInsertRow(
                                $cf['mysql']['connection'],
                                array(
                                    'id_creditore' => trovaIdAziendaGestita(),
                                    'id_debitore' => $pagamento['destinatario_id_anagrafica'],
                                    'id_carrelli_articoli' => $pagamento['id'],
                                    'id_rinnovo' => ((isset($pagamento['id_rinnovo'])) ? $pagamento['id_rinnovo'] : NULL),
                                    // 'importo_lordo_finale' => $pagamento['importo_lordo_finale'],
                                    'importo_lordo_totale' => $pagamento['importo_lordo_totale'],
                                    'importo_lordo_finale' => $pagamento['importo_lordo_totale'],
                                    'data_scadenza' => $_REQUEST['__pagamenti__']['data_rate'],
                                    'nome' => 'rata da carrello #' . $pagamento['id_carrello'] . ' riga #' . $pagamento['id'],
                                    'timestamp_inserimento' => time(),
                                    'id_account_inserimento' => $_SESSION['account']['id'],
                                    'id_modalita_pagamento' => $_REQUEST['__pagamenti__']['fatturazione_id_modalita_pagamento']
                                    // TODO manca l'id listino
                                    // TODO manca coupon valore
                                    // TODO manca la modalità di pagamento
                                ),
                                'pagamenti'
                            );

                            // debug
                            // echo 'creazione rata (pagamento #' . $idPagamento . ')' . PHP_EOL;
                            // die( print_r( $pagamento, true ) );

                        } else {

                            // se sto pagando direttamente oppure sto pagando una rata

                            // debug
                            // die( print_r( $pagamento, true ) );

                            // log
                            logger('creo un documento per questa riga', 'cassa');

                            // TODO se non è settato il destinatario per riga, recuperare quello del carrello
                            if (empty($pagamento['destinatario_id_anagrafica'])) {
                                $pagamento['destinatario_id_anagrafica'] = mysqlSelectValue(
                                    $cf['mysql']['connection'],
                                    'SELECT intestazione_id_anagrafica FROM carrelli WHERE id = ?',
                                    array(array('s' => $pagamento['id_carrello']))
                                );
                            }

                            // imposto il documento
                            $nome = 'documento creato automaticamente per il ' .
                                ((! empty($pagamento['id_pagamento'])) ? 'pagamento #' . $pagamento['id_pagamento'] . ' ' : NULL) .
                                'carrello #' . $pagamento['id_carrello'] .  ' ' .
                                'anagrafica #' . $pagamento['destinatario_id_anagrafica'] . ' (' . $pagamento['destinatario'] . ')';
                            $sezionale = 'C/' . date('Y');
                            $emittente = trovaIdAziendaGestita();

                            // debug
                            // var_dump( $emittente );

                            // debug
                            if (empty($emittente)) {
                                die('impossibile trovare l\'azienda gestita');
                            }

                            // die( 'CASO 1' );

                            $idSedeEmittente = anagraficaGetIdSedeLegale($emittente);
                            $idSedeDestinatario = anagraficaGetIdSedeLegale($pagamento['destinatario_id_anagrafica']);
                            $numero = generaProssimoNumeroDocumento($_REQUEST['__pagamenti__']['fatturazione_id_tipologia_documento'], $sezionale, $emittente);
                            $data = date('Y-m-d');

                            // creo il documento
                            $idDocumento = mysqlInsertRow(
                                $cf['mysql']['connection'],
                                array(
                                    'id_tipologia' => $_REQUEST['__pagamenti__']['fatturazione_id_tipologia_documento'],
                                    'nome' => $nome,
                                    'numero' => $numero,
                                    'sezionale' => $sezionale,
                                    'esigibilita' => 'I',
                                    'id_condizione_pagamento' => 2,
                                    'id_emittente' => $emittente,
                                    'id_sede_emittente' => $idSedeEmittente,
                                    'id_destinatario' => $pagamento['destinatario_id_anagrafica'],
                                    'id_sede_destinatario' => $idSedeDestinatario,
                                    'data' => $data
                                ),
                                'documenti'
                            );

                            // trovo il reparto
                            $reparto = mysqlSelectRow(
                                $cf['mysql']['connection'],
                                'SELECT reparti.id, iva.aliquota FROM articoli
                                        INNER JOIN reparti ON reparti.id = articoli.id_reparto 
                                        INNER JOIN iva ON iva.id = reparti.id_iva 
                                        WHERE articoli.id = ?',
                                array(array('s' => $pagamento['id_articolo']))
                            );

                            // debug
                            // print_r( $pagamento );
                            // die( print_r( $reparto, true ) );

                            // calcolo il valore del coupon
                            $pagamento['coupon_valore'] = (! empty($pagamento['id_coupon'])) ? calcolaValoreCouponPerPagamento(
                                $cf['mysql']['connection'],
                                $pagamento['id_coupon'],
                                $pagamento['id'],
                                $pagamento['importo_lordo_totale']
                            ) : 0.0;

                            // calcolo il netto
                            // $pagamento['importo_lordo_finale'] = $pagamento['importo_lordo_totale'] - $pagamento['coupon_valore'];
                            // $pagamento['importo_lordo_finale'] = $pagamento['importo_lordo_totale'] + $pagamento['coupon_valore'];
                            $pagamento['importo_lordo_totale'] += $pagamento['coupon_valore'];

                            // calcolo il netto
                            $pagamento['importo_netto_totale'] = $pagamento['importo_lordo_totale'] / (100 + $reparto['aliquota']) * 100;

                            $pagamento['importo_lordo_finale'] = $pagamento['importo_lordo_totale'] - $pagamento['coupon_valore'];

                            // die( print_r( $pagamento, true ) );

                            // la spedizione della riga ( c'è solo nel checkout diretto ) va in una riga a parte del documento;
                            // i pagamenti restano sull'importo intero
                            $spedizioneLordo = (float) ( $pagamento['costo_spedizione_lordo'] ?? 0 );
                            $spedizioneNetto = (float) ( $pagamento['costo_spedizione_netto'] ?? 0 );
                            $rigaLordo = $pagamento['importo_lordo_totale'] - $spedizioneLordo;
                            $rigaNetto = $rigaLordo / (100 + $reparto['aliquota']) * 100;

                            // aggiungo la riga
                            $idRiga = mysqlInsertRow(
                                $cf['mysql']['connection'],
                                array(
                                    'id_documento' => $idDocumento,
                                    'id_articolo' => $pagamento['id_articolo'],
                                    'id_rinnovo' => ((isset($pagamento['id_rinnovo'])) ? $pagamento['id_rinnovo'] : NULL),
                                    'id_carrelli_articoli' => $pagamento['id'],
                                    'importo_netto_totale' => $rigaNetto,
                                    'importo_lordo_totale' => $rigaLordo,
                                    'quantita' => 1,
                                    'id_udm' => 1,
                                    'id_reparto' => $reparto['id'],
                                    'id_listino' => 1,
                                    'nome' => 'riga automatica da carrello #' . $pagamento['id_carrello'] . ' riga #' . $pagamento['id']
                                ),
                                'documenti_articoli'
                            );

                            // la spedizione della riga e, sul primo documento, quella dell'ordine
                            // NOTA quella dell'ordine solo nel checkout diretto: gli importi che manda la cassa non la comprendono
                            if (empty($spedizioneOrdineScritta) && ! empty($_REQUEST['ck_carrello'])) {
                                $spedizioneOrdine = trovaCostoSpedizioneCarrello($cf['mysql']['connection'], $pagamento['id_carrello']);
                                $spedizioneNetto += $spedizioneOrdine['netto'];
                                $spedizioneLordo += $spedizioneOrdine['lordo'];
                                $spedizioneOrdineScritta = true;
                            }
                            aggiungiRigaSpedizioneDocumento($cf['mysql']['connection'], $idDocumento, $spedizioneNetto, $spedizioneLordo, $reparto['id']);

                            // debug
                            // die( 'segno pagato il pagamento ' . $pagamento['id_pagamento'] );
                            if (! empty($pagamento['id_pagamento'])) {

                                // associo il pagamento
                                $idPagamento = mysqlInsertRow(
                                    $cf['mysql']['connection'],
                                    array(
                                        'id' => $pagamento['id_pagamento'],
                                        'id_documento' => $idDocumento,
                                        'id_carrelli_articoli' => $pagamento['id'],
                                        'id_rinnovo' => ((isset($pagamento['id_rinnovo'])) ? $pagamento['id_rinnovo'] : NULL),
                                        'timestamp_pagamento' => time(),
                                        // 'importo_netto_totale' => $pagamento['importo_netto_totale'],
                                        'importo_lordo_totale' => $pagamento['importo_lordo_totale'],
                                        'id_coupon' => ((isset($pagamento['id_coupon'])) ? $pagamento['id_coupon'] : NULL),
                                        'coupon_valore' => $pagamento['coupon_valore'],
                                        'importo_lordo_finale' => $pagamento['importo_lordo_finale'],
                                        'nome' => ((! empty($pagamento['id_pagamento'])) ? 'rata pagata' : 'pagamento diretto') .
                                            ' da carrello #' . $pagamento['id_carrello'] . ' riga #' . $pagamento['id'],
                                        'timestamp_inserimento' => time(),
                                        'id_account_inserimento' => $_SESSION['account']['id'],
                                        'id_modalita_pagamento' => $_REQUEST['__pagamenti__']['fatturazione_id_modalita_pagamento']
                                    ),
                                    'pagamenti'
                                );
                            } else {

                                // associo il pagamento
                                $idPagamento = mysqlInsertRow(
                                    $cf['mysql']['connection'],
                                    array(
                                        'id' => ((! empty($pagamento['id_pagamento'])) ? $pagamento['id_pagamento'] : null),
                                        'id_documento' => $idDocumento,
                                        'id_carrelli_articoli' => $pagamento['id'],
                                        'id_rinnovo' => ((isset($pagamento['id_rinnovo'])) ? $pagamento['id_rinnovo'] : NULL),
                                        'timestamp_pagamento' => time(),
                                        // 'importo_netto_totale' => $pagamento['importo_netto_totale'],
                                        'importo_lordo_totale' => $pagamento['importo_lordo_totale'],
                                        'id_coupon' => ((isset($pagamento['id_coupon'])) ? $pagamento['id_coupon'] : NULL),
                                        'coupon_valore' => $pagamento['coupon_valore'],
                                        'importo_lordo_finale' => $pagamento['importo_lordo_finale'],
                                        'nome' => ((! empty($pagamento['id_pagamento'])) ? 'rata pagata' : 'pagamento diretto') .
                                            ' da carrello #' . $pagamento['id_carrello'] . ' riga #' . $pagamento['id'],
                                        'timestamp_inserimento' => time(),
                                        'id_account_inserimento' => $_SESSION['account']['id'],
                                        'id_modalita_pagamento' => $_REQUEST['__pagamenti__']['fatturazione_id_modalita_pagamento']
                                        // TODO manca l'id listino
                                        // TODO manca la modalità di pagamento
                                    ),
                                    'pagamenti',
                                    true,
                                    false,
                                    array(
                                        'id_rinnovo',
                                        'id_carrelli_articoli',
                                        'importo_lordo_totale',
                                        'nome'
                                    )
                                );
                            }

                            if (isset($pagamento['autoprint']) && ! empty($pagamento['autoprint'])) {

                                // annoto l'attività di stampa
                                $idAttivitaStampa = mysqlInsertRow(
                                    $cf['mysql']['connection'],
                                    array(
                                        'id_tipologia' => 23,
                                        'id_documento' => $idDocumento,
                                        'data_attivita' => date('Y-m-d'),
                                        'nome' => 'stampa documento (macro custom ' . __FILE__ . ')',
                                        'ora_inizio' => date('H:i:s'),
                                        'ora_fine' => date('H:i:s')
                                    ),
                                    'attivita'
                                );

                                // debug
                                // var_dump( $idAttivitaStampa );
                                // var_dump( $idDocumento );

                            }

                            // debug
                            // echo 'creazione ricevuta (documento #' . $idDocumento . ', riga #' . $idRiga . ', pagamento #' . $idPagamento . ')' . PHP_EOL;
                            // die( print_r( $pagamento, true ) );

                        }
                    } else {

                        // debug
                        // echo 'creazione ricevuta (documento #' . $idDocumento . ', riga #' . $idRiga . ', pagamento #' . $idPagamento . ')' . PHP_EOL;
                        // die( print_r( $pagamento, true ) );

                    }
                } else {

                    // debug
                    // ...

                    // log
                    logger('la riga non è da fare', 'cassa');
                }
            }
        } else {

            // log
            logger('modalità di fatturazione SINGOLA', 'cassa');

            // ...
            if (isset($_REQUEST['ck_documento']) && ! empty($_REQUEST['ck_documento'])) {

                // log
                logger('creazione documento singolo', 'cassa');

                // imposto il documento
                $nome = 'documento creato automaticamente per il ' .
                    ((! empty($_REQUEST['__pagamenti__']['id_pagamento'])) ? 'pagamento #' . $_REQUEST['__pagamenti__']['id_pagamento'] . ' ' : NULL) .
                    'carrello #' . $_REQUEST['__pagamenti__']['id_carrello'] .  ' ' .
                    'anagrafica #' . $_REQUEST['__pagamenti__']['id_cliente'] . ' (' . ($_REQUEST['__pagamenti__']['destinatario'] ?? '') . ')';
                $sezionale = 'C/' . date('Y');
                $emittente = trovaIdAziendaGestita();

                // debug
                // var_dump( $emittente );

                // debug
                if (empty($emittente)) {
                    die('impossibile trovare l\'azienda gestita');
                }

                // die( 'CASO 2' );

                $idSedeEmittente = anagraficaGetIdSedeLegale($emittente);
                $idSedeDestinatario = anagraficaGetIdSedeLegale($_REQUEST['__pagamenti__']['id_cliente']);
                $numero = generaProssimoNumeroDocumento($_REQUEST['__pagamenti__']['fatturazione_id_tipologia_documento'], $sezionale, $emittente);
                $data = date('Y-m-d');

                // creo il documento
                $idDocumento = mysqlInsertRow(
                    $cf['mysql']['connection'],
                    array(
                        'id_tipologia' => $_REQUEST['__pagamenti__']['fatturazione_id_tipologia_documento'],
                        'nome' => $nome,
                        'numero' => $numero,
                        'sezionale' => $sezionale,
                        'esigibilita' => 'I',
                        'id_condizione_pagamento' => 2,
                        'id_emittente' => $emittente,
                        'id_sede_emittente' => $idSedeEmittente,
                        'id_destinatario' => $_REQUEST['__pagamenti__']['id_cliente'],
                        'id_sede_destinatario' => $idSedeDestinatario,
                        'data' => $data
                    ),
                    'documenti'
                );

                // debug
                // print_r( $_REQUEST['__pagamenti__']['righe'] );

                // per ogni documento richiesto
                foreach ($_REQUEST['__pagamenti__']['righe'] as $pagamento) {

                    // se la checkbox è flaggata
                    if (! empty($pagamento['da_fare']) || ! empty($_REQUEST['ck_carrello'])) {

                        // trovo il reparto
                        $reparto = mysqlSelectRow(
                            $cf['mysql']['connection'],
                            'SELECT reparti.id, iva.aliquota FROM articoli INNER JOIN reparti ON reparti.id = articoli.id_reparto 
                                    INNER JOIN iva ON iva.id = reparti.id_iva WHERE articoli.id = ?',
                            array(array('s' => $pagamento['id_articolo']))
                        );

                        // debug
                        // die( print_r( $reparto, true ) );

                        // importo della riga: la cassa manda importo_lordo_totale, il checkout diretto anche importo_lordo_finale
                        // NOTA fino al 2026-10-01 si leggeva solo importo_lordo_finale, che dalla cassa non arriva: righe a zero
                        $pagamento['importo_lordo_finale'] = $pagamento['importo_lordo_finale'] ?? $pagamento['importo_lordo_totale'] ?? 0;

                        // la spedizione della riga ( c'è solo nel checkout diretto ) va in una riga a parte, in fondo al documento
                        $pagamento['importo_lordo_finale'] -= (float) ($pagamento['costo_spedizione_lordo'] ?? 0);
                        $spedizioneNettoDocumento = ($spedizioneNettoDocumento ?? 0) + (float) ($pagamento['costo_spedizione_netto'] ?? 0);
                        $spedizioneLordoDocumento = ($spedizioneLordoDocumento ?? 0) + (float) ($pagamento['costo_spedizione_lordo'] ?? 0);
                        $repartoSpedizione = $repartoSpedizione ?? ($reparto['id'] ?? NULL);
                        $carrelloSpedizione = $pagamento['id_carrello'] ?? NULL;

                        // calcolo il netto
                        $pagamento['importo_netto_totale'] = $pagamento['importo_lordo_finale'] / (100 + ($reparto['aliquota'] ?? 0)) * 100;

                        // aggiungo la riga
                        $idRiga = mysqlInsertRow(
                            $cf['mysql']['connection'],
                            array(
                                'id_documento' => $idDocumento,
                                'id_articolo' => $pagamento['id_articolo'],
                                'id_rinnovo' => ((isset($pagamento['id_rinnovo'])) ? $pagamento['id_rinnovo'] : NULL),
                                'id_carrelli_articoli' => $pagamento['id'],
                                'importo_netto_totale' => $pagamento['importo_netto_totale'] ?? 0,
                                'importo_lordo_totale' => $pagamento['importo_lordo_finale'],
                                'id_mastro_provenienza' => $pagamento['id_mastro_provenienza'],
                                'quantita' => $pagamento['quantita'],
                                'id_udm' => 1,
                                'id_reparto' => $reparto['id'] ?? 0,
                                'id_listino' => 1,
                                'nome' => 'riga automatica da carrello #' . $pagamento['id_carrello'] . ' riga #' . $pagamento['id']
                            ),
                            'documenti_articoli'
                        );

                        // debug
                        // print_r( $pagamento );

                        /*
                            // associo il pagamento
                            $idPagamento = mysqlInsertRow(
                                $cf['mysql']['connection'],
                                array(
                                    'id' => ( ( ! empty( $pagamento['id_pagamento'] ) ) ? $pagamento['id_pagamento'] : null ),
                                    'id_documento' => $idDocumento,
                                    'timestamp_pagamento' => time(),
                                    'importo_lordo_totale' => $pagamento['importo_lordo_totale'],
                                    'nome' => ( ( ! empty( $pagamento['id_pagamento'] ) ) ? 'rata pagata' : 'pagamento diretto' ) . 
                                        ' da carrello #' . $pagamento['id_carrello'] . ' riga #' . $pagamento['id']
                                ),
                                'pagamenti'
                            );
                            */

                        // debug
                        // echo 'creazione ricevuta (documento #' . $idDocumento . ', riga #' . $idRiga . ', pagamento #' . $idPagamento . ')' . PHP_EOL;
                        // die( print_r( $pagamento, true ) );

                    }
                }

                // le spese di spedizione delle righe e dell'ordine, in una riga a parte in fondo al documento
                // NOTA solo nel checkout diretto: gli importi che manda la cassa comprendono già la spedizione delle righe
                if (! empty($carrelloSpedizione) && ! empty($_REQUEST['ck_carrello'])) {
                    $spedizioneOrdine = trovaCostoSpedizioneCarrello($cf['mysql']['connection'], $carrelloSpedizione);
                    aggiungiRigaSpedizioneDocumento(
                        $cf['mysql']['connection'],
                        $idDocumento,
                        ($spedizioneNettoDocumento ?? 0) + $spedizioneOrdine['netto'],
                        ($spedizioneLordoDocumento ?? 0) + $spedizioneOrdine['lordo'],
                        $repartoSpedizione ?? NULL
                    );
                }

            }
        }

        // debug
        // die( $_REQUEST['__pagamenti__'] );

        // se è richiesto un carrello specifico
        if (isset($idDocumento)) {

            if (isset($_REQUEST['__pagamenti__']['autoprint']) && ! empty($_REQUEST['__pagamenti__']['autoprint'])) {

                // annoto l'attività di stampa
                $idAttivitaStampa = mysqlInsertRow(
                    $cf['mysql']['connection'],
                    array(
                        'id_tipologia' => 23,
                        'id_documento' => $idDocumento,
                        'data_attivita' => date('Y-m-d'),
                        'nome' => 'stampa documento (macro custom ' . __FILE__ . ')',
                        'ora_inizio' => date('H:i:s'),
                        'ora_fine' => date('H:i:s')
                    ),
                    'attivita'
                );

                // debug
                // var_dump( $idAttivitaStampa );
                // var_dump( $idDocumento );

            }

            // se è richiesta l'esportazione
            if (isset($_REQUEST['__pagamenti__']['autoexport']) && ! empty($_REQUEST['__pagamenti__']['autoexport'])) {

                // file testata
                // TODO fare per titpo di documento?
                // $fileTestata = DIR_VAR_SPOOL_EXPORT . 'ddt.' . microtime( true ) . '.csv';
                $fileTestata = DIR_VAR_SPOOL_EXPORT . 'ddt.csv';

                // file righe
                // TODO fare per titpo di documento?
                // $fileRighe = DIR_VAR_SPOOL_EXPORT . 'ddt.righe.' . microtime( true ) . '.csv';
                $fileRighe = DIR_VAR_SPOOL_EXPORT . 'ddt.righe.csv';

                // log
                logger('esporto il documento #' . $idDocumento . ' su ' . $fileTestata . ' e su ' . $fileRighe, 'cassa');

                // scrivo la testata
                array2csvFile(
                    mysqlQuery(
                        $cf['mysql']['connection'],
                        'SELECT documenti.id_tipologia,documenti.numero,documenti.sezionale,documenti.data,
                            anagrafica.codice AS codice_cliente
                            FROM documenti 
                            LEFT JOIN anagrafica ON anagrafica.id = documenti.id_destinatario
                            WHERE documenti.id = ?',
                        array(array('s' => $idDocumento))
                    ),
                    $fileTestata,
                    ';',
                    NULL,
                    '"',
                    '\\',
                    FILE_WRITE_APPEND
                );

                // scrivo le righe
                array2csvFile(
                    mysqlQuery(
                        $cf['mysql']['connection'],
                        'SELECT 
                                documenti.numero AS numero_documento, documenti.sezionale AS sezionale_documento, documenti.id_tipologia AS id_tipologia_documento,
                                coalesce( metadati.testo, articoli.codice, documenti_articoli.id_articolo ) AS id_articolo, documenti_articoli.quantita 
                                FROM documenti_articoli 
                                INNER JOIN documenti ON documenti.id = documenti_articoli.id_documento
                                LEFT JOIN articoli ON articoli.id = documenti_articoli.id_articolo
                                LEFT JOIN metadati ON metadati.id_articolo = documenti_articoli.id_articolo AND metadati.nome = "codice_relax"
                                WHERE documenti_articoli.id_documento = ?',
                        array(array('s' => $idDocumento))
                    ),
                    $fileRighe,
                    ';',
                    NULL,
                    '"',
                    '\\',
                    FILE_WRITE_APPEND
                );
            }
        }
    } else {

        // log
        logger('nessuna riga da inserire in un documento', 'cassa');
    }

    // tipo di ricerca (carrello o cliente)
    if (isset($_REQUEST['__pagamenti__']['id_carrello']) && ! empty($_REQUEST['__pagamenti__']['id_carrello'])) {

        // log
        logger('carrello da caricare per la gestione pagamenti: ' . $_REQUEST['__pagamenti__']['id_carrello'], 'cassa');

        // seleziono i dettagli del carrello
        $ct['etc']['carrello'] = mysqlQuery(
            $cf['mysql']['connection'],
            'SELECT * ' .
                'FROM carrelli ' .
                'WHERE id = ?',
            array(array('s' => $_REQUEST['__pagamenti__']['id_carrello']))
        );

        // seleziono le righe del carrello
        $ct['etc']['righe'] = mysqlQuery(
            $cf['mysql']['connection'],
            'SELECT concat_ws( " ", a.nome, a.cognome, a.denominazione ) AS destinatario, 
                    concat_ws( " ", prodotti.nome, articoli.nome ) AS descrizione, 
                    carrelli.fatturazione_id_tipologia_documento, carrelli.id AS id_carrello, 
                    carrelli_articoli.* 
                    FROM carrelli_articoli 
                    INNER JOIN articoli ON articoli.id = carrelli_articoli.id_articolo 
                    INNER JOIN prodotti ON prodotti.id = articoli.id_prodotto 
                    INNER JOIN carrelli ON carrelli.id = carrelli_articoli.id_carrello 
                    LEFT JOIN anagrafica AS a ON a.id = carrelli_articoli.destinatario_id_anagrafica 
                    WHERE id_carrello = ?',
            array(array('s' => $_REQUEST['__pagamenti__']['id_carrello']))
        );

        /*
            // seleziono i documenti da stampare
            $ct['etc']['stampe'] = mysqlQuery(
                $cf['mysql']['connection'],
                'SELECT documenti_view.* FROM documenti_view LEFT JOIN attivita ON ( attivita.id_documento = documenti_view.id AND attivita.id_tipologia IN ( 22, 23, 24 ) ) WHERE id_destinatario = ? AND attivita.id IS NULL',
                array( array( 's' => $_REQUEST['__pagamenti__']['id_cliente'] ) )
            );
            */

        // debug
        // die( print_r( $ct['etc'], true ) );
        // die( print_r( $ct['etc']['righe'], true ) );

    } elseif (isset($_REQUEST['__pagamenti__']['id_cliente']) && ! empty($_REQUEST['__pagamenti__']['id_cliente'])) {

        // log
        logger('cliente da caricare per la gestione pagamenti: ' . $_REQUEST['__pagamenti__']['id_cliente'], 'cassa');

        // seleziono le righe del carrello
        $ct['etc']['righe'] = mysqlQuery(
            $cf['mysql']['connection'],
            'SELECT concat_ws( " ", a.nome, a.cognome, a.denominazione ) AS destinatario, 
                    concat_ws( " ", prodotti.nome, articoli.nome ) AS descrizione, 
                    carrelli.fatturazione_id_tipologia_documento, 
                    carrelli_articoli.*, carrelli_articoli.id AS id_carrelli_articoli
                    FROM carrelli_articoli 
                    INNER JOIN articoli ON articoli.id = carrelli_articoli.id_articolo 
                    INNER JOIN prodotti ON prodotti.id = articoli.id_prodotto 
                    INNER JOIN carrelli ON carrelli.id = carrelli_articoli.id_carrello 
                    LEFT JOIN anagrafica AS a ON a.id = carrelli_articoli.destinatario_id_anagrafica 
                    WHERE carrelli_articoli.destinatario_id_anagrafica = ?',
            array(array('s' => $_REQUEST['__pagamenti__']['id_cliente']))
        );

        // seleziono le rate
        $ct['etc']['righe'] = array_merge(
            $ct['etc']['righe'],
            mysqlQuery(
                $cf['mysql']['connection'],
                'SELECT pagamenti.id AS id_pagamento, pagamenti.importo_lordo_totale, pagamenti.importo_lordo_finale, pagamenti.timestamp_pagamento, pagamenti.id_rinnovo, pagamenti.coupon_valore,
                        concat_ws( " ", a.nome, a.cognome, a.denominazione ) AS destinatario, 
                        concat_ws( " ", prodotti.nome, articoli.nome, " rata del ", pagamenti.data_scadenza ) AS descrizione, 
                        carrelli.id AS id_carrello, carrelli.fatturazione_id_tipologia_documento, 
                        carrelli_articoli.id, carrelli_articoli.id AS id_carrelli_articoli, carrelli_articoli.id_articolo, carrelli_articoli.destinatario_id_anagrafica, carrelli_articoli.id_mastro_provenienza, carrelli_articoli.prezzo_lordo_finale,
                        "pagamento" AS tipologia_riga
                        FROM pagamenti 
                        INNER JOIN carrelli_articoli ON carrelli_articoli.id = pagamenti.id_carrelli_articoli 
                        INNER JOIN carrelli ON carrelli.id = carrelli_articoli.id_carrello 
                        INNER JOIN articoli ON articoli.id = carrelli_articoli.id_articolo 
                        INNER JOIN prodotti ON prodotti.id = articoli.id_prodotto 
                        LEFT JOIN anagrafica AS a ON a.id = carrelli_articoli.destinatario_id_anagrafica 
                        WHERE pagamenti.id_debitore = ? AND pagamenti.id_documento IS NULL
                        AND pagamenti.timestamp_pagamento IS NULL -- è corretta?',
                array(array('s' => $_REQUEST['__pagamenti__']['id_cliente']))
            )
        );

        /*
            // seleziono i documenti da stampare
            $ct['etc']['stampe'] = mysqlQuery(
                $cf['mysql']['connection'],
                'SELECT documenti_view.* FROM documenti_view LEFT JOIN attivita ON ( attivita.id_documento = documenti_view.id AND attivita.id_tipologia IN ( 22, 23, 24 ) ) WHERE id_destinatario = ? AND attivita.id IS NULL',
                array( array( 's' => $_REQUEST['__pagamenti__']['id_cliente'] ) )
            );
            */
    }

    // print_r( $_REQUEST );
    // var_dump( $_REQUEST['__pagamenti__']['id_carrello'] );
    // var_dump( $ct['etc']['righe'] );
    // die( print_r( $ct['etc']['righe'], true ) );

    // per ogni riga, cerco eventuali pagamenti già effettuati
    if (isset($ct['etc']['righe'])) {

        // log
        logger('righe di cui gestire i pagamenti: ' . print_r($ct['etc']['righe'], true), 'cassa');

        // ...
        foreach ($ct['etc']['righe'] as $chiave => &$riga) {

            // debug
            // die( print_r( $riga, true ) );

            // log
            logger('gestisco la riga: ' . print_r($riga, true), 'cassa');

            // totale pagato
            $riga['totale_lordo_pagato'] = 0;

            if (isset($riga['id_pagamento'])) {

                // log
                logger('la riga è collegata al pagamento: ' . $riga['id_pagamento'], 'cassa');

                // cerco righe di documenti che fanno riferimento a questa riga di carrello
                // TODO in teoria bisognerebbe poi controllare che il documento abbia pagamenti pagati ecc.
                $righe = mysqlQuery(
                    $cf['mysql']['connection'],
                    'SELECT documenti_articoli.*, pagamenti.timestamp_pagamento, pagamenti.coupon_valore, pagamenti.id_carrelli_articoli, ' .
                        'concat( documenti.numero, "/", date_format( documenti.data, "%y" ) ) AS documento ' .
                        'FROM documenti ' .
                        'INNER JOIN pagamenti ON documenti.id = pagamenti.id_documento ' .
                        'INNER JOIN documenti_articoli ON documenti_articoli.id_documento = documenti.id ' .
                        'WHERE pagamenti.id = ? AND pagamenti.id_carrelli_articoli IS NOT NULL',
                    array(array('s' => $riga['id_pagamento']))
                );

                // totale già pagato
                /* TODO perché l'avevo fatto così?
                    $riga['totale_lordo_pagato'] = mysqlSelectValue(
                        $cf['mysql']['connection'],
                        'SELECT pagamenti.importo_lordo_totale
                            FROM pagamenti 
                            WHERE pagamenti.id = ? AND pagamenti.timestamp_pagamento IS NOT NULL',
                        array( array( 's' => $riga['id_pagamento'] ) )
                    );
                    */

                // totale già pagato
                $riga['totale_lordo_pagato'] = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT sum( pagamenti.importo_lordo_totale ) ' .
                        'FROM documenti ' .
                        'INNER JOIN pagamenti ON documenti.id = pagamenti.id_documento ' .
                        'INNER JOIN documenti_articoli ON documenti_articoli.id_documento = documenti.id ' .
                        'WHERE documenti_articoli.id_carrelli_articoli = ? AND pagamenti.timestamp_pagamento IS NOT NULL',
                    array(array('s' => $riga['id_carrelli_articoli']))
                );

                // die(print_r($riga, true));

            } else {

                // log
                logger('la riga non è collegata a nessun pagamento', 'cassa');

                // cerco righe di documenti che fanno riferimento a questa riga di carrello
                // TODO in teoria bisognerebbe poi controllare che il documento abbia pagamenti pagati ecc.
                /*
                    $righe = mysqlQuery(
                        $cf['mysql']['connection'],
                        'SELECT documenti_articoli.*, pagamenti.timestamp_pagamento, 
                            concat( documenti.numero, "/", date_format( documenti.data, "%y" ) ) AS documento 
                            FROM documenti_articoli 
                            INNER JOIN documenti ON documenti.id = documenti_articoli.id_documento 
                            LEFT JOIN pagamenti ON pagamenti.id_documento = documenti.id 
                            WHERE documenti_articoli.id_carrelli_articoli = ? 
                            AND pagamenti.id_carrelli_articoli IS NULL',
                        array( array( 's' => $riga['id'] ) )
                    );
                    */

                $righe = mysqlQuery(
                    $cf['mysql']['connection'],
                    'SELECT documenti_articoli.*, pagamenti.timestamp_pagamento, pagamenti.id_carrelli_articoli, 
                            concat( documenti.numero, "/", date_format( documenti.data, "%y" ) ) AS documento 
                            FROM documenti_articoli 
                            INNER JOIN documenti ON documenti.id = documenti_articoli.id_documento 
                            LEFT JOIN pagamenti ON pagamenti.id_documento = documenti.id 
                            WHERE documenti_articoli.id_carrelli_articoli = ?',
                    array(array('s' => $riga['id']))
                );

                // echo( $riga['id'] );
                // die( print_r( $righe, true ) );

                // totale già pagato
                $riga['totale_lordo_pagato'] = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT sum( pagamenti.importo_lordo_totale ) ' .
                        'FROM documenti ' .
                        'INNER JOIN pagamenti ON documenti.id = pagamenti.id_documento ' .
                        'INNER JOIN documenti_articoli ON documenti_articoli.id_documento = documenti.id ' .
                        'WHERE documenti_articoli.id_carrelli_articoli = ? AND pagamenti.timestamp_pagamento IS NOT NULL',
                    array(array('s' => $riga['id']))
                );

                // totale già pagato
                $riga['coupon_valore'] = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT sum( pagamenti.coupon_valore ) ' .
                        'FROM documenti ' .
                        'INNER JOIN pagamenti ON documenti.id = pagamenti.id_documento ' .
                        'INNER JOIN documenti_articoli ON documenti_articoli.id_documento = documenti.id ' .
                        'WHERE documenti_articoli.id_carrelli_articoli = ? AND pagamenti.timestamp_pagamento IS NOT NULL',
                    array(array('s' => $riga['id']))
                );

                // totale già pagato
                $riga['totale_lordo_pagato'] = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT sum( pagamenti.importo_lordo_totale ) ' .
                        'FROM pagamenti ' .
                        'INNER JOIN carrelli_articoli ON carrelli_articoli.id = pagamenti.id_carrelli_articoli ' .
                        'WHERE pagamenti.id_carrelli_articoli = carrelli_articoli.id AND carrelli_articoli.id_carrello = ? AND pagamenti.timestamp_pagamento IS NOT NULL',
                    array(array('s' => $riga['id_carrello']))
                );

                // var_dump($riga['id_carrello']);
                // die( print_r( $riga, true ) );

            }

            // totale rateizzato
            $riga['totale_lordo_rateizzato'] = 0;

            // documenti da stampare
            $riga['documenti_da_stampare'] = array();

            // debug
            // echo 'riga ' . $riga['id'] . '/' . $riga['id_pagamento'] . ' - ' . $riga['totale_lordo_pagato'] . PHP_EOL;
            // die( 'riga ' . $riga['id'] . ' - ' . $riga['totale_lordo_pagato'] );
            // die( print_r( $righe, true ) );

            // calcolo il totale già pagato
            // NOTA faccio un ciclo così se in un secondo momento voglio i dettagli ce li ho già sgranati
            foreach ($righe as $rdoc) {

                // aggiungo il totale della riga
                // $riga['totale_lordo_pagato'] += $rdoc['importo_lordo_finale'];

                // ...
                if (isset($rdoc['id_documento']) && ! empty($rdoc['id_documento'])) {

                    // debug
                    // die( print_r( $rdoc, true ) );

                    // stampe del documento
                    $stampe = mysqlSelectValue(
                        $cf['mysql']['connection'],
                        'SELECT count( attivita.id ) FROM attivita 
                            INNER JOIN tipologie_attivita ON tipologie_attivita.id = attivita.id_tipologia 
                            WHERE attivita.id_documento = ? AND tipologie_attivita.se_stampa IS NOT NULL',
                        array(array('s' => $rdoc['id_documento']))
                    );

                    // ...
                    if (empty($stampe)) {

                        // documenti da stampare
                        $riga['documenti_da_stampare'][] = array(
                            'id' => $rdoc['id_documento'],
                            'documento' => $rdoc['documento']
                        );
                    } else {

                        // documenti da stampare
                        $riga['documenti_stampati'][] = array(
                            'id' => $rdoc['id_documento'],
                            'documento' => $rdoc['documento']
                        );
                    }
                }
            }

            if (empty($riga['id_pagamento'])) {

                // log
                logger('(secondo controllo) la riga NON è collegata a nessun pagamento', 'cassa');

                // TODO trovare se ci sono documenti da generare
                $riga['documenti_generati'] = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT count( documenti_articoli.id ) 
                        FROM documenti_articoli
                        WHERE documenti_articoli.id_carrelli_articoli = ?',
                    array(array('s' => $riga['id']))
                );

                // pagamenti in sospeso (rate)
                $riga['rate'] = mysqlQuery(
                    $cf['mysql']['connection'],
                    'SELECT pagamenti.* 
                        FROM pagamenti 
                        WHERE id_documento IS NULL
                        AND id_carrelli_articoli = ?
                        AND timestamp_pagamento IS NULL -- è corretta questa condizione?
                        ',
                    array(array('s' => $riga['id']))
                );

                // calcolo il totale già pagato
                if (is_array($riga['rate'])) {
                    foreach ($riga['rate'] as $rata) {

                        // aggiungo il totale della riga
                        $riga['totale_lordo_rateizzato'] += $rata['importo_lordo_finale'];
                    }
                }
            } else {

                // log
                logger('attenzione, al secondo controllo la riga è collegata al pagamento: ' . $riga['id_pagamento'], 'cassa');
            }

            // ...
            if (empty($riga['totale_lordo_pagato'])) {
                $riga['totale_lordo_pagato'] = 0;
            }

            // ...
            if (empty($riga['totale_lordo_rateizzato'])) {
                $riga['totale_lordo_rateizzato'] = 0;
            }

            // totale da pagare
            if (empty($riga['id_pagamento'])) {
                $riga['ragionamento_totale_lordo_da_pagare'] = $riga['prezzo_lordo_finale'] . ' - ' . $riga['totale_lordo_pagato'] . ' - ' . $riga['totale_lordo_rateizzato'];
                $riga['totale_lordo_da_pagare'] = $riga['prezzo_lordo_finale'] - $riga['totale_lordo_pagato'] - $riga['totale_lordo_rateizzato'];
            } else {
                // $riga['totale_lordo_da_pagare'] = $riga['importo_lordo_totale'] - $riga['totale_lordo_pagato'];
                // ma è giusto? $riga['totale_lordo_da_pagare'] = $riga['importo_lordo_totale'] - $riga['totale_lordo_pagato'];
                // ma questo perché l'avevo fatto così? $riga['totale_lordo_da_pagare'] = $riga['importo_lordo_finale'] - $riga['totale_lordo_pagato'];
                // echo $riga['importo_lordo_finale'] . ' - ' . $riga['totale_lordo_pagato'] . ' = ' . $riga['totale_lordo_da_pagare'] . PHP_EOL;
                // OK? $riga['ragionamento_totale_lordo_da_pagare'] = $riga['importo_lordo_finale'].' - '.$riga['totale_lordo_pagato'];
                // OK? $riga['totale_lordo_da_pagare'] = $riga['importo_lordo_finale'] - $riga['totale_lordo_pagato'];
                // echo $riga['importo_lordo_finale'] . ' - ' . $riga['totale_lordo_pagato'] . ' = ' . $riga['totale_lordo_da_pagare'] . PHP_EOL;
                // $riga['ragionamento_totale_lordo_da_pagare'] = $riga['prezzo_lordo_finale'].' - '.$riga['totale_lordo_pagato'].' - '.$riga['totale_lordo_rateizzato'];
                // era giusto questo? $riga['totale_lordo_da_pagare'] = $riga['prezzo_lordo_finale'] - $riga['totale_lordo_pagato'] - $riga['totale_lordo_rateizzato'];
                $riga['ragionamento_totale_lordo_da_pagare'] = $riga['importo_lordo_totale'];
                $riga['totale_lordo_da_pagare'] = $riga['importo_lordo_totale'];
            }

            // se la riga è pagata e non ha documenti da stampare, non la mostro
            if (count($riga['documenti_da_stampare']) == 0) {

                // log
                logger('la riga non ha documenti da stampare', 'cassa');

                if (! empty($riga['prezzo_lordo_totale'])) {

                    // log
                    logger('la riga vale ' . $riga['prezzo_lordo_totale'], 'cassa');

                    if (! empty($riga['timestamp_pagamento'])) {

                        // log
                        logger('la riga è stata pagata il ' . date('d/m/Y', $riga['timestamp_pagamento']), 'cassa');

                        unset($ct['etc']['righe'][$chiave]);
                    } elseif (isset($riga['id_carrello']) && empty($riga['totale_lordo_da_pagare'])) {

                        // log
                        logger('la riga NON è stata pagata e vale ' . $riga['prezzo_lordo_totale'], 'cassa');

                        if ($riga['documenti_generati'] > 0) {

                            // log
                            logger('documenti generati per la riga: ' . print_r($riga['documenti_generati'], true), 'cassa');

                            unset($ct['etc']['righe'][$chiave]);
                        }

                        // unset( $ct['etc']['righe'][ $chiave ] );

                    }

                    // } elseif( empty( $riga['totale_lordo_da_pagare'] ) && ! empty( $riga['documenti_stampati'] ) ) {
                } elseif (empty($riga['totale_lordo_da_pagare']) && empty($riga['documenti_da_stampare'])) {

                    // log
                    logger('la riga è stata pagata e non ha documenti da stampare', 'cassa');

                    unset($ct['etc']['righe'][$chiave]);
                }
            } else {

                // log
                logger('documenti da stampare per la riga: ' . print_r($riga['documenti_da_stampare'], true), 'cassa');
            }

            // print_r( $riga );

        }
    } else {

        // log
        logger('nessuna riga di cui gestire i pagamenti', 'cassa');
    }
}

$ct['etc']['id_tipologia_documenti'] = mysqlCachedQuery(
    $cf['memcache']['connection'],
    $cf['mysql']['connection'],
    'SELECT tipologie_documenti.nome AS __label__, tipologie_documenti.id '
        . 'FROM tipologie_documenti '
        // TODO .'WHERE tipologie_documenti.se_ecommerce = 1 '
        . 'ORDER BY __label__  '
);

$ct['etc']['id_modalita_pagamento'] = mysqlCachedQuery(
    $cf['memcache']['connection'],
    $cf['mysql']['connection'],
    'SELECT modalita_pagamento.nome AS __label__, modalita_pagamento.id '
        . 'FROM modalita_pagamento '
        // TODO .'WHERE tipologie_documenti.se_ecommerce = 1 '
        . 'WHERE id IN ( 1, 2, 23, 24 ) '
        . 'ORDER BY __label__ '
);

$ct['etc']['strategie_fatturazione'] = array(
    array('id' => 'SINGOLA', '__label__' => 'documento unico'),
    array('id' => 'MULTIPLA', '__label__' => 'documenti separati'),
);

$ct['etc']['default']['fatturazione_id_tipologia_documento'] = (
    (isset($_SESSION['carrello']['fatturazione_id_tipologia_documento']) && ! empty($_SESSION['carrello']['fatturazione_id_tipologia_documento']))
    ?
    $_SESSION['carrello']['fatturazione_id_tipologia_documento']
    : (
        (isset($ct['etc']['carrello']['fatturazione_id_tipologia_documento']) && ! empty($ct['etc']['carrello']['fatturazione_id_tipologia_documento']))
        ?
        $ct['etc']['carrello']['fatturazione_id_tipologia_documento']
        :
        $cf['ecommerce']['fields']['carrello']['fatturazione_id_tipologia_documento']['default']
    )
);

$ct['etc']['default']['fatturazione_strategia'] = (
    (isset($_SESSION['carrello']['fatturazione_strategia']) && ! empty($_SESSION['carrello']['fatturazione_strategia']))
    ?
    $_SESSION['carrello']['fatturazione_strategia']
    : (
        (isset($ct['etc']['carrello']['fatturazione_strategia']) && ! empty($ct['etc']['carrello']['fatturazione_strategia']))
        ?
        $ct['etc']['carrello']['fatturazione_strategia']
        :
        $cf['ecommerce']['fields']['carrello']['fatturazione_strategia']['default']
    )
);
/*
    $ct['etc']['default']['fatturazione_id_modalita_pagamento'] = (
        ( isset( $_SESSION['carrello']['fatturazione_id_modalita_pagamento'] ) && ! empty( $_SESSION['carrello']['fatturazione_id_modalita_pagamento'] ) )
        ?
        $_SESSION['carrello']['fatturazione_id_modalita_pagamento']
        :
        (
            ( isset( $ct['etc']['carrello']['fatturazione_id_modalita_pagamento'] ) && ! empty( $ct['etc']['carrello']['fatturazione_id_modalita_pagamento'] ) )
            ?
            $ct['etc']['carrello']['fatturazione_id_modalita_pagamento']
            :
            $cf['ecommerce']['fields']['carrello']['fatturazione_id_modalita_pagamento']['default']
        )
    );
*/

/*
    $ct['etc']['coupon'] = mysqlQuery(
        $cf['mysql']['connection'],
        'SELECT coupon.id, coupon.sconto_fisso, coupon.id_anagrafica, coupon.id 
        FROM coupon 
        WHERE ( coupon.timestamp_inizio IS NULL OR coupon.timestamp_inizio <= unix_timestamp(NOW()) ) AND ( coupon.timestamp_fine IS NULL OR coupon.timestamp_fine >= unix_timestamp(NOW()) )
        ORDER BY coupon.id '
    );
*/

if (isset($ct['etc']['righe']) && is_array($ct['etc']['righe'])) {
    foreach ($ct['etc']['righe'] as $k => $v) {

        $idFamiliari = mysqlSelectColumn(
            'id_familiare',
            $cf['mysql']['connection'],
            'SELECT if( id_anagrafica = ?, id_anagrafica_collegata, id_anagrafica ) as id_familiare FROM relazioni_anagrafica
                WHERE id_anagrafica = ? OR id_anagrafica_collegata = ? ORDER BY id_familiare',
            array(
                array('s' => $v['destinatario_id_anagrafica']),
                array('s' => $v['destinatario_id_anagrafica']),
                array('s' => $v['destinatario_id_anagrafica'])
            )
        );

        if (is_array($idFamiliari) && count($idFamiliari) > 0) {
            $whr = $cnd = array();
            foreach ($idFamiliari as $familiare) {
                $whr[] = '?';
                $cnd[] = array('s' => $familiare);
            }
            $whr = 'OR coupon.id_anagrafica IN ( ' . implode(',', $whr) . ' )';
        } else {
            $whr = '';
        }

        $ct['etc']['coupon'][$k] = mysqlQuery(
            $cf['mysql']['connection'],
            'SELECT coupon.id, coupon.codice, coupon.sconto_fisso, coupon.id_anagrafica, 
                coalesce( sum( pagamenti.coupon_valore ), 0 ) AS utilizzato, ( coupon.sconto_fisso - coalesce( sum( pagamenti.coupon_valore ), 0 ) ) AS residuo
                FROM coupon 
                LEFT JOIN pagamenti ON coupon.id = pagamenti.id_coupon
                WHERE ( coupon.timestamp_inizio IS NULL OR coupon.timestamp_inizio <= unix_timestamp(NOW()) ) AND ( coupon.timestamp_fine IS NULL OR coupon.timestamp_fine >= unix_timestamp(NOW()) )
                AND ( coupon.id_anagrafica IS NULL OR coupon.id_anagrafica = ? ' . $whr . ' )
                GROUP BY coupon.id
                HAVING utilizzato < coupon.sconto_fisso
                ORDER BY coupon.id 
            ',
            array_merge(
                array(array('s' => $v['destinatario_id_anagrafica'])),
                ($cnd ?? [])
            )
        );
    }
}
/*
die( print_r(
    array_merge(
    array(array('s' => $v['destinatario_id_anagrafica'])),
    $cnd
    ),true));
die( 'SELECT coupon.id, coupon.sconto_fisso, coupon.id_anagrafica, 
                coalesce( sum( pagamenti.coupon_valore ), 0 ) AS utilizzato, ( coupon.sconto_fisso - coalesce( sum( pagamenti.coupon_valore ), 0 ) ) AS residuo
                FROM coupon 
                LEFT JOIN pagamenti ON coupon.id = pagamenti.id_coupon
                WHERE ( coupon.timestamp_inizio IS NULL OR coupon.timestamp_inizio <= unix_timestamp(NOW()) ) AND ( coupon.timestamp_fine IS NULL OR coupon.timestamp_fine >= unix_timestamp(NOW()) )
                AND ( coupon.id_anagrafica IS NULL OR coupon.id_anagrafica = ? '.$whr.' )
                GROUP BY coupon.id
                HAVING utilizzato < coupon.sconto_fisso
                ORDER BY coupon.id 
            ');
*/
    // debug
    // die( print_r( $ct['etc']['righe'], true ) );
    // die( print_r( $ct['etc']['coupon'], true ) );
    // die( print_r( $idFamiliari, true ) );
    // die();
