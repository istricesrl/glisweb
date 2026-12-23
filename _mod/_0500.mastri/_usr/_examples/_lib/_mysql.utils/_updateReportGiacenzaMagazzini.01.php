<?php

    /**
     * esempio di updateReportGiacenzaMagazzini() e updateReportMovimentiMagazzini() sulle righe degli impegni
     *
     * L'output e' controllato da _mod/_0500.mastri/_usr/_test/_tests/unit/mastriUtilsCest.php: le righe di un impegno
     * ( ordine, offerta, pro forma ) non muovono la merce anche se portano i mastri, e non finiscono nel report dei
     * movimenti. E' il caso di bernispa del 23/12/2026, articolo 100031012 sul mastro 1-MODULA: un ordine di 5 coi
     * mastri valorizzati, la riga figlia senza documento che lo evade, e il report diceva -10 invece di -5. Le righe
     * sono quattro:
     *  - una riga d'ordine di 5 in uscita dal mastro: non conta;
     *  - la sua figlia senza documento, 5 in uscita: conta, essere figlia non decide niente;
     *  - una seconda riga d'ordine di 12, figlia della prima: non conta, decide il documento;
     *  - una riga di 3 in entrata su un documento che non e' un impegno: conta.
     * La giacenza attesa e' 3 - 5 = -2, e nel report dei movimenti entrano due righe su quattro.
     *
     * L'esempio scrive nel database e non legge niente di quello che c'e' gia', a parte le tipologie: crea col prefisso
     * di test un prodotto con un articolo, un mastro, due documenti e le righe, chiama le funzioni e alla fine toglie
     * tutto, report compresi. In produzione non fa niente.
     *
     */

    require '../../../../../../_src/_config.php';

    header( 'Content-type: text/plain;' );

    // in produzione l'esempio non scrive
    if( substr( SITE_STATUS, 0, strlen( PRODUCTION ) ) == PRODUCTION ) {
        die( 'esempio disattivato in produzione' );
    }

    $c = $cf['mysql']['connection'];

    // le tipologie: un impegno e una che non lo e', con la classe della radice come la legge la funzione
    $tImpegno = mysqlSelectValue( $c, 'SELECT id FROM tipologie_documenti_view WHERE se_ordine = 1 ORDER BY id LIMIT 1' );
    $tMovimento = mysqlSelectValue( $c, 'SELECT id FROM tipologie_documenti_view WHERE coalesce( se_ordine, se_offerta, se_pro_forma, 0 ) = 0 ORDER BY id LIMIT 1' );
    echo 'tipologie ' . ( ( ! empty( $tImpegno ) && ! empty( $tMovimento ) ) ? 'ok' : 'mancanti' ) . PHP_EOL;

    // i dati di appoggio, col prefisso di test
    $n = 'TEST-E2E-giacenza-' . uniqid();
    $prodotto = mysqlInsertRow( $c, array( 'nome' => $n ), 'prodotti', false );
    $articolo = mysqlInsertRow( $c, array( 'id_prodotto' => $prodotto, 'codice' => $n, 'nome' => $n ), 'articoli', false );
    $mastro = mysqlInsertRow( $c, array( 'codice' => $n, 'nome' => $n ), 'mastri', false );
    $ordine = mysqlInsertRow( $c, array( 'codice' => $n . '-O', 'id_tipologia' => $tImpegno, 'data' => date( 'Y-m-d' ) ), 'documenti', false );
    $altro = mysqlInsertRow( $c, array( 'codice' => $n . '-M', 'id_tipologia' => $tMovimento, 'data' => date( 'Y-m-d' ) ), 'documenti', false );

    // le quattro righe
    $righe = array();
    $righe['ordine'] = mysqlInsertRow( $c, array( 'id_documento' => $ordine, 'id_articolo' => $articolo, 'quantita' => 5, 'id_mastro_provenienza' => $mastro, 'nome' => $n ), 'documenti_articoli', false );
    $righe['evasione'] = mysqlInsertRow( $c, array( 'id_genitore' => $righe['ordine'], 'id_articolo' => $articolo, 'quantita' => 5, 'id_mastro_provenienza' => $mastro, 'nome' => $n ), 'documenti_articoli', false );
    $righe['ordine figlia'] = mysqlInsertRow( $c, array( 'id_genitore' => $righe['ordine'], 'id_documento' => $ordine, 'id_articolo' => $articolo, 'quantita' => 12, 'id_mastro_provenienza' => $mastro, 'nome' => $n ), 'documenti_articoli', false );
    $righe['carico'] = mysqlInsertRow( $c, array( 'id_documento' => $altro, 'id_articolo' => $articolo, 'quantita' => 3, 'id_mastro_destinazione' => $mastro, 'nome' => $n ), 'documenti_articoli', false );
    echo 'righe ' . mysqlSelectValue( $c, 'SELECT count(*) FROM documenti_articoli WHERE nome = ?', array( array( 's' => $n ) ) ) . PHP_EOL;

    // la giacenza
    updateReportGiacenzaMagazzini( $mastro, $articolo );
    $g = mysqlSelectRow( $c, 'SELECT carico, scarico, totale FROM __report_giacenza_magazzini__ WHERE id_mastro = ? AND id_articolo = ?', array( array( 's' => $mastro ), array( 's' => $articolo ) ) );
    echo 'carico ' . floatval( $g['carico'] ) . PHP_EOL;
    echo 'scarico ' . floatval( $g['scarico'] ) . PHP_EOL;
    echo 'giacenza ' . floatval( $g['totale'] ) . PHP_EOL;

    // i movimenti
    foreach( $righe as $r ) {
        updateReportMovimentiMagazzini( $r );
    }
    echo 'movimenti ' . mysqlSelectValue( $c, 'SELECT count(*) FROM __report_movimenti_magazzini__ WHERE id IN ( ' . implode( ', ', array_map( 'intval', $righe ) ) . ' )' ) . ' su ' . count( $righe ) . PHP_EOL;

    // pulizia: prima i report, poi le righe ( figlie prima delle madri ), poi documenti e appoggio
    mysqlQuery( $c, 'DELETE FROM __report_movimenti_magazzini__ WHERE id IN ( ' . implode( ', ', array_map( 'intval', $righe ) ) . ' )' );
    mysqlQuery( $c, 'DELETE FROM __report_giacenza_magazzini__ WHERE id_mastro = ?', array( array( 's' => $mastro ) ) );
    mysqlQuery( $c, 'DELETE FROM documenti_articoli WHERE nome = ? AND id_genitore IS NOT NULL', array( array( 's' => $n ) ) );
    mysqlQuery( $c, 'DELETE FROM documenti_articoli WHERE nome = ?', array( array( 's' => $n ) ) );
    mysqlQuery( $c, 'DELETE FROM documenti WHERE id IN ( ?, ? )', array( array( 's' => $ordine ), array( 's' => $altro ) ) );
    mysqlQuery( $c, 'DELETE FROM articoli WHERE nome = ?', array( array( 's' => $n ) ) );
    mysqlQuery( $c, 'DELETE FROM prodotti WHERE nome = ?', array( array( 's' => $n ) ) );
    mysqlQuery( $c, 'DELETE FROM mastri WHERE nome = ?', array( array( 's' => $n ) ) );
    echo 'pulizia ' . mysqlSelectValue( $c, 'SELECT ( SELECT count(*) FROM documenti_articoli WHERE nome = ? ) + ( SELECT count(*) FROM documenti WHERE codice LIKE ? ) + ( SELECT count(*) FROM mastri WHERE nome = ? ) + ( SELECT count(*) FROM prodotti WHERE nome = ? )', array( array( 's' => $n ), array( 's' => $n . '%' ), array( 's' => $n ), array( 's' => $n ) ) ) . PHP_EOL;
