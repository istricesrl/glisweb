<?php

    /**
     * file di esempio per pdfInit() e le funzioni di posizionamento
     *
     * Inizializza un documento con una griglia di 45 colonne su una pagina A4 con margini di 15 mm, e stampa la
     * tipografia derivata da pdfInit(): area utile, larghezza di colonna, altezze di etichetta e barra. Controlla che
     * le linee dichiarate dal chiamante restino come sono e che quelle non dichiarate prendano il default, poi prova
     * pdfFormCalcX(), gli spostamenti relativi e il salvataggio delle coordinate. Infine disegna qualche cella e
     * produce il documento in memoria, stampandone l'intestazione.
     *
     * Non scrive niente su disco.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // output
    header( 'Content-type: text/plain' );

    // impostazione documento
    $info['doc']['title']                       = 'PDF di prova';

    // impostazione stili
    $info['style']['page']                      = array( 'w' => 210, 'h' => 297, 'mt' => 15, 'ml' => 15, 'mr' => 15 );
    $info['style']['text']['title']             = array( 'font' => 'helvetica', 'size' => 10, 'weight' => 'B' );
    $info['style']['text']['label']             = array( 'font' => 'helvetica', 'size' => 8, 'weight' => '' );

    // impostazione linee, solo quella spessa
    $info['lines']['thick']                     = array( 'thickness' => .3, 'color' => array( 0, 0, 0 ) );

    // impostazione form
    $info['form']['columns']                    = 45;
    $info['form']['row']['height']              = 10;

    // creazione del PDF
    $pdf = pdfInit( $info );

    // tipografia derivata
    echo 'area utile: ' . round( $info['style']['page']['viewport'], 2 ) . PHP_EOL;
    echo 'larghezza colonna: ' . round( $info['form']['column']['width'], 2 ) . PHP_EOL;
    echo 'altezza etichetta: ' . round( $info['form']['label']['height'], 2 ) . PHP_EOL;
    echo 'altezza barra: ' . round( $info['form']['bar']['height'], 2 ) . PHP_EOL;
    echo 'orientamento: ' . $info['style']['page']['orentation'] . PHP_EOL;
    echo 'pagine: ' . $pdf->getNumPages() . PHP_EOL;

    // linee: quella dichiarata resta, quella mancante prende il default
    echo 'linea spessa: ' . $info['lines']['thick']['thickness'] . PHP_EOL;
    echo 'linea sottile: ' . $info['lines']['thin']['thickness'] . PHP_EOL;

    // posizione orizzontale della decima colonna
    echo 'x della colonna 10: ' . round( pdfFormCalcX( $info, 10 ), 2 ) . PHP_EOL;

    // spostamenti relativi e ritorno alle coordinate salvate; pdfSetRelativeY() riporta l'ascissa al margine sinistro
    $pdf->SetXY( 20, 30 );
    pdfFormSaveXY( $pdf, $info, 'inizio' );
    pdfSetRelativeXY( $pdf, 5, 7 );
    pdfSetRelativeX( $pdf, 1 );
    pdfSetRelativeY( $pdf, 2 );
    echo 'dopo gli spostamenti: ' . round( $pdf->GetX(), 2 ) . ' ' . round( $pdf->GetY(), 2 ) . PHP_EOL;
    pdfFormLoadXY( $pdf, $info, 'inizio' );
    echo 'coordinate ripristinate: ' . round( $pdf->GetX(), 2 ) . ' ' . round( $pdf->GetY(), 2 ) . PHP_EOL;

    // salvataggio e ripristino del rapporto di interlinea
    pdfFormSaveLineHeightRatio( $pdf, $info );
    $pdf->setCellHeightRatio( 3 );
    pdfFormLoadLineHeightRatio( $pdf, $info );
    echo 'interlinea ripristinata: ' . ( $pdf->getCellHeightRatio() == $info['cache']['ratio']['lineheight']['0'] ? 'si' : 'no' ) . PHP_EOL;

    // qualche cella della griglia
    pdfFormCellTitle( $pdf, $info, 'esempio di titolo' );
    pdfFormCellRow( $pdf, $info, array(
        array(
            'width' => 10,
            'label' => array( 'text' => 'etichetta', 'style' => 'label' ),
            'bar' => array( 'text' => 'valore' )
        ),
        array(
            'width' => 35,
            'label' => array( 'text' => 'etichetta lunga', 'style' => 'label' ),
            'bar' => array( 'text' => 'valore lungo' )
        )
    ) );
    pdfFormLineRow( $pdf, $info, 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 35, 5 );

    // documento prodotto in memoria
    $s = $pdf->Output( 'prova.pdf', 'S' );
    echo 'documento: ' . substr( $s, 0, 5 ) . ' ' . ( strlen( $s ) > 1000 ? 'non vuoto' : 'vuoto' ) . PHP_EOL;
