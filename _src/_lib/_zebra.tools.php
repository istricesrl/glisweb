<?php

    /**
     * libreria per le stampanti Zebra
     *
     * Questa libreria raccoglie le funzioni che parlano direttamente con le stampanti di etichette Zebra ( p.es. la GK420T )
     * mandando comandi ZPL in stampa raw sulla porta TCP della stampante, di solito la 9100. La stampante si descrive in
     * $cf['periferiche']['servers'], col sotto array formati che dichiara le etichette caricate.
     *
     * introduzione
     * ============
     * Le stampanti Zebra di fascia desktop non stampano PDF: accettano solo i loro linguaggi, ZPL ed EPL. Per questo le
     * funzioni di questa libreria compongono direttamente il codice ZPL e lo mandano alla stampante. Un PDF ( p.es.
     * un'etichetta composta con TCPDF ) si stampa con zebraPrintPdf(), che lo rasterizza con Ghostscript e lo manda come
     * immagine ZPL grande quanto l'etichetta. Le misure dell'etichetta arrivano in millimetri dal formato ( chiavi l, h e dpi ) e vengono
     * convertite in punti con la risoluzione della stampante: a 203 dpi un millimetro vale circa 8 punti.
     *
     * Un formato si descrive così:
     *
     * chiave       | descrizione
     * -------------|---------------------------------------------------------------
     * l            | larghezza dell'etichetta in millimetri
     * h            | altezza dell'etichetta in millimetri
     * dpi          | risoluzione della stampante in punti per pollice
     * x            | facoltativa: distanza in millimetri del bordo sinistro dell'etichetta dall'inizio della testina
     * y            | facoltativa: distanza in millimetri del bordo superiore dell'etichetta dal punto in cui parte la stampa
     *
     * Le chiavi x e y servono perché le stampanti desktop centrano il rotolo con le guide e stampano a partire dal bordo
     * sinistro della testina: un'etichetta 65x56 su una GK420T ( testina da 104 mm ) comincia a circa 20 mm, e senza
     * correzione il contenuto esce tagliato a sinistra. Si misurano stampando un righello sull'intera testina.
     *
     * costanti
     * ========
     * Questa libreria non definisce e non richiede costanti.
     *
     * funzioni
     * ========
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * zebraMm2Dots()                   | converte una misura in millimetri in punti della stampante
     * zebraSetup()                     | compone i comandi ZPL che impostano misure e origine dell'etichetta
     * zebraSend()                      | manda codice ZPL in stampa raw a una stampante
     * zebraTestPrint()                 | stampa un'etichetta di prova su una stampante Zebra
     * zebraPdf2Zpl()                   | converte la prima pagina di un PDF in un'immagine ZPL grande quanto l'etichetta
     * zebraPrintPdf()                  | stampa la prima pagina di un PDF su una stampante Zebra
     *
     * dipendenze
     * ==========
     * Le funzioni zebraPdf2Zpl() e zebraPrintPdf() richiedono il comando gs ( pacchetto Debian ghostscript ) sulla
     * macchina che stampa; le altre non hanno dipendenze.
     *
     */

    /**
     * converte una misura in millimetri in punti della stampante
     *
     * @param       float       $mm         la misura in millimetri
     * @param       integer     $dpi        la risoluzione della stampante in punti per pollice
     *
     * @return      integer                 la misura in punti, arrotondata all'intero più vicino
     *
     */
    function zebraMm2Dots( $mm, $dpi ) {

        return (int) round( $mm / 25.4 * $dpi );

    }

    /**
     * compone i comandi ZPL che impostano misure e origine dell'etichetta
     *
     * Questa funzione converte il formato in punti e restituisce i comandi ^PW ( larghezza di stampa ), ^LL ( lunghezza
     * dell'etichetta ) e ^LH ( origine ). Se il formato ha le chiavi x e y l'origine viene spostata sul bordo
     * dell'etichetta, e larghezza e lunghezza di stampa crescono dello stesso spostamento, perché si misurano dal bordo
     * della testina e non dall'origine: senza, il contenuto verrebbe tagliato a destra e in fondo.
     *
     * @param       array       $f          il formato, con le chiavi l, h e dpi e le facoltative x e y
     *
     * @return      string                  i comandi ^PW, ^LL e ^LH, uno per riga
     *
     */
    function zebraSetup( $f ) {

        $dpi = ( isset( $f['dpi'] ) ) ? $f['dpi'] : 203;

        $x = zebraMm2Dots( ( isset( $f['x'] ) ) ? $f['x'] : 0, $dpi );
        $y = zebraMm2Dots( ( isset( $f['y'] ) ) ? $f['y'] : 0, $dpi );

        return '^PW' . ( $x + zebraMm2Dots( $f['l'], $dpi ) ) . PHP_EOL
            . '^LL' . ( $y + zebraMm2Dots( $f['h'], $dpi ) ) . PHP_EOL
            . '^LH' . $x . ',' . $y . PHP_EOL;

    }

    /**
     * manda codice ZPL in stampa raw a una stampante
     *
     * Questa funzione apre una connessione TCP verso la stampante descritta da $printer ( chiavi address e port, la porta
     * di default è la 9100 ), scrive il codice e chiude la connessione. Il timeout vale per l'apertura della connessione e
     * per la scrittura: una stampante spenta o irraggiungibile fa aspettare al massimo il timeout.
     *
     * @param       array       $printer    la stampante, come in $cf['periferiche']['servers']
     * @param       string      $zpl        il codice ZPL da stampare
     * @param       float       $timeout    il timeout in secondi ( default 5 )
     *
     * @return      boolean                 true se il codice è stato scritto per intero, false altrimenti
     *
     */
    function zebraSend( $printer, $zpl, $timeout = 5 ) {

        $port = ( isset( $printer['port'] ) ) ? $printer['port'] : 9100;

        $file = @fsockopen( $printer['address'], $port, $errno, $errstr, $timeout );

        if( ! $file ) {
            return false;
        }

        stream_set_timeout( $file, (int) ceil( $timeout ) );

        $scritti = fwrite( $file, $zpl );

        fclose( $file );

        return ( $scritti === strlen( $zpl ) );

    }

    /**
     * stampa un'etichetta di prova su una stampante Zebra
     *
     * Questa funzione compone in ZPL un'etichetta di prova grande quanto il formato indicato, con un bordo a filo
     * dell'area stampabile, il modello e l'indirizzo della stampante, il formato, la data e un codice a barre, e la manda
     * alla stampante con zebraSend(). Serve a verificare in un colpo solo che la stampante risponda e che il formato
     * dichiarato corrisponda alle etichette caricate: se il bordo esce dall'etichetta, le misure sono sbagliate.
     *
     * @param       array       $printer    la stampante, come in $cf['periferiche']['servers'], col sotto array formati
     * @param       string      $formato    la chiave del formato da usare ( default il primo dichiarato )
     * @param       float       $timeout    il timeout in secondi ( default 5 )
     *
     * @return      boolean                 true se l'etichetta è stata mandata alla stampante, false altrimenti
     *
     */
    function zebraTestPrint( $printer, $formato = NULL, $timeout = 5 ) {

        if( empty( $printer['formati'] ) ) {
            return false;
        }

        if( $formato === NULL ) {
            $formato = array_key_first( $printer['formati'] );
        }

        if( ! isset( $printer['formati'][ $formato ] ) ) {
            return false;
        }

        $f = $printer['formati'][ $formato ];
        $dpi = ( isset( $f['dpi'] ) ) ? $f['dpi'] : 203;

        $pw = zebraMm2Dots( $f['l'], $dpi );
        $ll = zebraMm2Dots( $f['h'], $dpi );
        $m = zebraMm2Dots( 2, $dpi );

        $modello = ( isset( $printer['model'] ) ) ? $printer['model'] : 'stampante';

        $zpl = '^XA' . PHP_EOL
            . '^CI28' . PHP_EOL
            . zebraSetup( $f )
            . '^FO' . $m . ',' . $m . '^GB' . ( $pw - 2 * $m ) . ',' . ( $ll - 2 * $m ) . ',3^FS' . PHP_EOL
            . '^FO' . ( 2 * $m ) . ',' . ( 2 * $m ) . '^A0N,30,30^FDSTAMPA DI PROVA^FS' . PHP_EOL
            . '^FO' . ( 2 * $m ) . ',' . ( 2 * $m + 40 ) . '^A0N,24,24^FD' . $modello . ' - ' . $printer['address'] . '^FS' . PHP_EOL
            . '^FO' . ( 2 * $m ) . ',' . ( 2 * $m + 70 ) . '^A0N,24,24^FDformato ' . $formato . ' ( ' . $f['l'] . 'x' . $f['h'] . ' mm, ' . $dpi . ' dpi )^FS' . PHP_EOL
            . '^FO' . ( 2 * $m ) . ',' . ( 2 * $m + 100 ) . '^A0N,24,24^FD' . date( 'Y-m-d H:i:s' ) . '^FS' . PHP_EOL
            . '^FO' . ( 2 * $m ) . ',' . ( 2 * $m + 140 ) . '^BY2^BCN,80,Y,N,N^FD' . date( 'YmdHis' ) . '^FS' . PHP_EOL
            . '^XZ' . PHP_EOL;

        return zebraSend( $printer, $zpl, $timeout );

    }

    /**
     * converte la prima pagina di un PDF in un'immagine ZPL grande quanto l'etichetta
     *
     * Questa funzione rasterizza la prima pagina del PDF con Ghostscript nel formato PBM ( un bit per punto, 1 = nero ),
     * scalandola sulle misure del formato con -dPDFFitPage, e la riscrive in esadecimale come campo grafico ^GFA, che usa
     * la stessa codifica di un bit per punto: non serve nessuna libreria grafica. Il PDF si può passare come percorso di un
     * file o come contenuto ( p.es. l'output di TCPDF con Output( '', 'S' ) ), che viene scritto in un file temporaneo.
     *
     * @param       array       $f          il formato, con le chiavi l, h e dpi e le facoltative x e y
     * @param       string      $pdf        il percorso del file PDF, o il suo contenuto
     *
     * @return      string|boolean          il codice ZPL completo, o false se il PDF non è leggibile o Ghostscript fallisce
     *
     */
    function zebraPdf2Zpl( $f, $pdf ) {

        $dpi = ( isset( $f['dpi'] ) ) ? $f['dpi'] : 203;

        $pw = zebraMm2Dots( $f['l'], $dpi );
        $ll = zebraMm2Dots( $f['h'], $dpi );

        $temp = NULL;

        if( substr( $pdf, 0, 5 ) == '%PDF-' ) {
            $temp = tempnam( sys_get_temp_dir(), 'zebra' );
            file_put_contents( $temp, $pdf );
            $pdf = $temp;
        } elseif( ! is_file( $pdf ) ) {
            return false;
        }

        $pbm = tempnam( sys_get_temp_dir(), 'zebra' );

        exec( 'gs -q -dSAFER -dBATCH -dNOPAUSE -sDEVICE=pbmraw -r' . (int) $dpi
            . ' -g' . $pw . 'x' . $ll . ' -dFIXEDMEDIA -dPDFFitPage -dFirstPage=1 -dLastPage=1'
            . ' -sOutputFile=' . escapeshellarg( $pbm ) . ' ' . escapeshellarg( $pdf ) . ' 2>/dev/null', $out, $ret );

        $raw = ( $ret === 0 ) ? file_get_contents( $pbm ) : false;

        unlink( $pbm );

        if( $temp !== NULL ) {
            unlink( $temp );
        }

        if( empty( $raw ) || ! preg_match( '/^P4\s+(?:#[^\n]*\n\s*)*(\d+)\s+(\d+)\s/', $raw, $m ) ) {
            return false;
        }

        $byte = (int) ceil( $m[1] / 8 );
        $dati = substr( $raw, strlen( $m[0] ), $byte * $m[2] );
        $totale = strlen( $dati );

        return '^XA' . PHP_EOL
            . zebraSetup( $f )
            . '^FO0,0^GFA,' . $totale . ',' . $totale . ',' . $byte . ',' . strtoupper( bin2hex( $dati ) ) . '^FS' . PHP_EOL
            . '^XZ' . PHP_EOL;

    }

    /**
     * stampa la prima pagina di un PDF su una stampante Zebra
     *
     * Questa funzione converte il PDF con zebraPdf2Zpl() nel formato indicato e lo manda alla stampante con zebraSend().
     * Il PDF viene scalato sull'etichetta senza ruotarlo, quindi va composto già nell'orientamento dell'etichetta ( p.es.
     * con TCPDF in landscape per il 65x56 ). Richiede Ghostscript sulla macchina che stampa.
     *
     * @param       array       $printer    la stampante, come in $cf['periferiche']['servers'], col sotto array formati
     * @param       string      $formato    la chiave del formato da usare ( NULL per il primo dichiarato )
     * @param       string      $pdf        il percorso del file PDF, o il suo contenuto
     * @param       float       $timeout    il timeout in secondi ( default 5 )
     *
     * @return      boolean                 true se l'etichetta è stata mandata alla stampante, false altrimenti
     *
     */
    function zebraPrintPdf( $printer, $formato, $pdf, $timeout = 5 ) {

        if( empty( $printer['formati'] ) ) {
            return false;
        }

        if( $formato === NULL ) {
            $formato = array_key_first( $printer['formati'] );
        }

        if( ! isset( $printer['formati'][ $formato ] ) ) {
            return false;
        }

        $zpl = zebraPdf2Zpl( $printer['formati'][ $formato ], $pdf );

        if( $zpl === false ) {
            return false;
        }

        return zebraSend( $printer, $zpl, $timeout );

    }
