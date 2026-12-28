<?php

    /**
     * stampa dei badge di accesso
     *
     * Stampa i badge per il login da QR degli account delle anagrafiche richieste, in formato carta di credito
     * ( 85 x 54 mm ), dieci per foglio A4. Ogni badge porta nome e cognome ( o la denominazione ), il codice
     * dell'anagrafica o in mancanza il suo ID, e il QR con il token JWT che il lettore scrive nel campo badge
     * del form di login ( vedi _src/_config/_210.auth.php, "login via badge" ).
     *
     * cosa si stampa
     * ==============
     * Le anagrafiche arrivano in due modi:
     * - $_REQUEST['id'], una sola anagrafica, dalla stampa del form di anagrafica;
     * - $_REQUEST['__badge__']['elenco'], un elenco con una riga per anagrafica, dal popup delle stampe di
     *   anagrafica; ogni riga è un ID, un codice oppure un intervallo di ID come 1-3.
     *
     * Si stampa solo il badge di un account attivo e abilitato al login da badge ( account.se_badge_login ):
     * le righe che non portano a un account così sono elencate nell'ultima pagina, col motivo.
     *
     * il token
     * ========
     * Il token è firmato con $cf['auth']['jwt']['key'], la chiave senza il salt giornaliero, perché il badge
     * non scade: vale finché non lo si revoca, togliendo il flag all'account o cambiandone la password, che
     * annulla tutti i badge con iat precedente al cambio.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../../../../_src/_config.php';

    /**
     * Controllo autorizzazioni
     * ========================
     *
     * Il badge è una credenziale: chi lo stampa può entrare come quell'account. Ha una query sua e non passa
     * da `controller()`, quindi serve il privilegio d'area, come per le altre stampe di anagrafica.
     */
    checkTaskPrivilege( 'GESTIONE_ANAGRAFICA' );

    // oggetto del documento
    $dobj = 'badge';

    // senza la chiave non si firma niente
    if( empty( $cf['auth']['jwt']['key'] ) ) {
        die( 'chiave JWT non configurata' );
    }

    // righe richieste
    if( isset( $_REQUEST['id'] ) ) {
        $righe = array( $_REQUEST['id'] );
    } elseif( isset( $_REQUEST['__badge__']['elenco'] ) ) {
        $righe = preg_split( '/[\r\n]+/', $_REQUEST['__badge__']['elenco'] );
    } else {
        $righe = array();
    }

    // espansione degli intervalli di ID
    $richieste = array();
    foreach( $righe as $riga ) {
        $riga = trim( $riga );
        if( preg_match( '/^([0-9]+)\s*-\s*([0-9]+)$/', $riga, $m ) && $m[2] >= $m[1] && $m[2] - $m[1] < 1000 ) {
            for( $i = $m[1]; $i <= $m[2]; $i++ ) {
                $richieste[] = (string) $i;
            }
        } elseif( strlen( $riga ) ) {
            $richieste[] = $riga;
        }
    }

    // badge da stampare e righe scartate
    $badge = array();
    $scarti = array();

    foreach( array_unique( $richieste ) as $richiesta ) {

        // l'anagrafica si cerca per ID e poi per codice
        $a = mysqlSelectRow( $cf['mysql']['connection'], 'SELECT id, codice, nome, cognome, denominazione FROM anagrafica WHERE id = ?', array( array( 's' => $richiesta ) ) );
        if( empty( $a ) ) {
            $a = mysqlSelectRow( $cf['mysql']['connection'], 'SELECT id, codice, nome, cognome, denominazione FROM anagrafica WHERE codice = ?', array( array( 's' => $richiesta ) ) );
        }

        if( empty( $a ) ) {
            $scarti[] = $richiesta . ': anagrafica non trovata';
            continue;
        }

        // account abilitato al login da badge
        $u = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT id, username FROM account WHERE id_anagrafica = ? AND se_attivo = 1 AND se_badge_login = 1 ORDER BY id LIMIT 1',
            array( array( 's' => $a['id'] ) )
        );

        if( empty( $u ) ) {
            $scarti[] = $richiesta . ': nessun account attivo abilitato al login da badge';
            continue;
        }

        // badge
        $badge[] = array(
            'nome' => ( ! empty( $a['cognome'] ) || ! empty( $a['nome'] ) ) ? trim( $a['nome'] . ' ' . $a['cognome'] ) : $a['denominazione'],
            'codice' => ( ! empty( $a['codice'] ) ) ? $a['codice'] : $a['id'],
            'token' => getJwt(
                array(
                    'id' => $u['id'],
                    'user' => $u['username'],
                    'iat' => time(),
                    'badge' => 1
                ),
                $cf['auth']['jwt']['key']
            )
        );

        // log
        logger( 'badge stampato per user ' . $u['username'], 'auth' );

    }

    if( empty( $badge ) && empty( $scarti ) ) {
        die( 'dati assenti' );
    }

    // creazione del PDF
    $pdf = new TCPDF( 'P', 'mm', 'A4' );                            // portrait, millimetri, A4 (x->210 y->297)

    // inizializzazione del nome del file
    $pdf->SetTitle( $dobj . '.pdf' );

    // tipografia
    $w          = 210;                                              // larghezza del foglio
    $h          = 297;                                              // altezza del foglio
    $bw         = 85;                                               // larghezza del badge
    $bh         = 54;                                               // altezza del badge
    $cols       = 2;                                                // badge per riga
    $rows       = 5;                                                // righe di badge per foglio
    $ml         = ( $w - $bw * $cols ) / 2;                         // margine sinistro
    $mt         = ( $h - $bh * $rows ) / 2;                         // margine superiore
    $pad        = 5;                                                // margine interno del badge
    $qr         = $bh - $pad * 2;                                   // lato del QR
    $fnt        = 'helvetica';                                      // font base
    $fnts       = 8;                                                // dimensione del font base
    $fntm       = 11;                                               // dimensione del font del nome
    $lts        = .15;                                              // spessore linea sottile
    $rgb0       = array( 0, 0, 0 );                                 // il nero
    $rgb1       = array( 128, 128, 128 );                           // grigio

    // stile del QR
    $style      = array(
        'border' => false,
        'padding' => 0,
        'fgcolor' => $rgb0,
        'bgcolor' => false
    );

    // rimozione di header e footer
    $pdf->SetPrintHeader( false );                                  // se stampare l'header
    $pdf->SetPrintFooter( false );                                  // se stampare il footer

    // imposto i margini
    $pdf->SetMargins( 0, 0, 0 );                                    // left, top, right
    $pdf->SetHeaderMargin( 0 );                                     // margine dell'intestazione
    $pdf->SetFooterMargin( 0 );                                     // margine del footer

    // i badge si posizionano a coordinate fisse
    $pdf->SetAutoPageBreak( false );                                // se aggiungere automaticamente pagine

    // set image scale factor
    $pdf->setImageScale( PDF_IMAGE_SCALE_RATIO );                   // fattore di conversione da pixel a millimetri

    // linea di taglio
    $pdf->SetLineStyle( array( 'width' => $lts, 'color' => $rgb1 ) );

    foreach( $badge as $i => $b ) {

        // dieci badge per foglio
        if( $i % ( $cols * $rows ) == 0 ) {
            $pdf->AddPage();
        }

        // posizione del badge
        $n = $i % ( $cols * $rows );
        $x = $ml + ( $n % $cols ) * $bw;
        $y = $mt + floor( $n / $cols ) * $bh;

        // bordo di taglio
        $pdf->Rect( $x, $y, $bw, $bh );

        // QR col token nudo
        $pdf->write2DBarcode( $b['token'], 'QRCODE,M', $x + $pad, $y + $pad, $qr, $qr, $style, 'N' );

        // nome
        $pdf->SetFont( $fnt, 'B', $fntm );
        $pdf->SetXY( $x + $pad * 2 + $qr, $y + $pad );
        $pdf->MultiCell( $bw - $pad * 3 - $qr, 0, $b['nome'], 0, 'L' );

        // codice o ID
        $pdf->SetFont( $fnt, '', $fnts );
        $pdf->SetX( $x + $pad * 2 + $qr );
        $pdf->MultiCell( $bw - $pad * 3 - $qr, 0, $b['codice'], 0, 'L' );

    }

    // righe non stampate
    if( ! empty( $scarti ) ) {

        $pdf->AddPage();
        $pdf->SetAutoPageBreak( true, $mt );
        $pdf->SetMargins( $ml, $mt, $ml );
        $pdf->SetXY( $ml, $mt );

        $pdf->SetFont( $fnt, 'B', $fntm );
        $pdf->Cell( 0, 0, 'badge non stampati', 0, 1, 'L' );

        $pdf->SetFont( $fnt, '', $fnts );
        foreach( $scarti as $s ) {
            $pdf->Cell( 0, 0, $s, 0, 1, 'L' );
        }

    }

    // output
    if( isset( $_REQUEST['d'] ) ) {
        $pdf->Output( $dobj . '.pdf', 'D' );                        // invia l'output al browser per il download diretto
    } else {
        // NOTA niente output F e FI come nelle altre stampe: il badge e' una credenziale, e non deve restare su disco
        $pdf->Output( $dobj . '.pdf' );                             // invia l'output al browser
    }
