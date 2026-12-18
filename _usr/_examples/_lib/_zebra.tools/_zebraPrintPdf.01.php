<?php

    /**
     * file di esempio per la funzione zebraPrintPdf()
     *
     * si compone con TCPDF un PDF di 65x56 mm con un riquadro nero e un testo, e lo si stampa su una finta stampante in
     * ascolto su una porta libera di localhost: zebraPrintPdf() deve restituire true e lo ZPL ricevuto deve essere 519x448
     * punti, con un campo grafico ^GFA di 65 byte per riga per 448 righe che contiene dei punti neri
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // PDF di prova grande quanto l'etichetta
    $pdf = new TCPDF( 'L', 'mm', array( 65, 56 ) );
    $pdf->setPrintHeader( false );
    $pdf->setPrintFooter( false );
    $pdf->SetMargins( 0, 0, 0 );
    $pdf->SetAutoPageBreak( false );
    $pdf->AddPage();
    $pdf->Rect( 5, 5, 20, 20, 'F', array(), array( 0, 0, 0 ) );
    $pdf->SetFont( 'helvetica', 'B', 14 );
    $pdf->Text( 5, 30, 'STAMPA PDF' );
    $contenuto = $pdf->Output( '', 'S' );

    // finta stampante in ascolto su una porta scelta dal sistema
    $server = stream_socket_server( 'tcp://127.0.0.1:0' );
    $porta = parse_url( 'tcp://' . stream_socket_get_name( $server, false ), PHP_URL_PORT );

    // stampante come in $cf['periferiche']['servers']
    $printer = array(
        'type' => 'stampante',
        'address' => '127.0.0.1',
        'port' => $porta,
        'model' => 'Zebra GK420T',
        'language' => 'ZPL',
        'formati' => array(
            '65x56' => array( 'l' => 65, 'h' => 56, 'dpi' => 203 )
        )
    );

    // stampa del PDF passato come contenuto
    var_dump( zebraPrintPdf( $printer, '65x56', $contenuto, 2 ) );

    // lettura di quello che ha ricevuto la finta stampante
    $client = stream_socket_accept( $server, 2 );
    $zpl = stream_get_contents( $client );
    fclose( $client );
    fclose( $server );

    // verifiche sullo ZPL ricevuto
    var_dump( substr( $zpl, 0, 3 ) == '^XA' && trim( substr( $zpl, -4 ) ) == '^XZ' );
    var_dump( strpos( $zpl, '^PW519' ) !== false && strpos( $zpl, '^LL448' ) !== false );
    var_dump( strpos( $zpl, '^GFA,29120,29120,65,' ) !== false );
    var_dump( preg_match( '/\^GFA,[0-9,]+,[0-9A-F]*[1-9A-F]/', $zpl ) === 1 );
