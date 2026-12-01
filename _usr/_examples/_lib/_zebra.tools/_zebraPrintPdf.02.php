<?php

    /**
     * file di esempio per la funzione zebraPrintPdf()
     *
     * casi di errore, tutti devono restituire false senza mandare niente alla stampante: un file che non esiste, un contenuto
     * che non è un PDF, un PDF rovinato che Ghostscript non riesce a leggere e un formato non dichiarato
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // stampante su una porta chiusa: se una chiamata arrivasse a stampare fallirebbe comunque
    $printer = array(
        'type' => 'stampante',
        'address' => '127.0.0.1',
        'port' => 9,
        'formati' => array(
            '65x56' => array( 'l' => 65, 'h' => 56, 'dpi' => 203 )
        )
    );

    // file inesistente
    var_dump( zebraPdf2Zpl( $printer['formati']['65x56'], '/percorso/che/non/esiste.pdf' ) );

    // contenuto che non è un PDF
    var_dump( zebraPdf2Zpl( $printer['formati']['65x56'], 'non sono un PDF' ) );

    // PDF rovinato
    var_dump( zebraPdf2Zpl( $printer['formati']['65x56'], "%PDF-1.4\nrovinato" ) );

    // formato non dichiarato
    var_dump( zebraPrintPdf( $printer, '100x150', '/percorso/che/non/esiste.pdf', 1 ) );
