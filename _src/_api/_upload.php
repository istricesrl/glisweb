<?php

    /**
     * API file standard
     *
     *
     *
     * TODO commentare
     *
     * 
     *
     */

    // inclusione del framework
    if( ! defined( 'INCLUDE_SUBDIR' ) ) {
        require '../_config.php';
    } else {
        require INCLUDE_SUBDIR . '_config.php';
    }

    // verifica dei privilegi: caricare file vuole una sessione autenticata; fino al 28/10/2026 un
    // anonimo poteva scrivere in tmp/ e var/contenuti/ ( S-003 del censimento dei test )
    checkTaskPrivilege();

    // risposta
    $reply = array();

    // log
    logWrite( 'chiamata API file', 'uploader' );

    // accorcio il path
    shortPath( $_SERVER['HTTP_X_TARGET_FOLDER'] );

    /**
     * confinamento della cartella di destinazione
     * ===========================================
     *
     * Si scrive solo sotto tmp/ e var/contenuti/, e il controllo e' doppio come in _download.php. Il primo e'
     * sul percorso cosi' com'e' scritto: comincia con uno dei due prefissi e non ha segmenti vuoti, '.' o '..',
     * ne' backslash o byte nulli, quindi non puo' risalire da solo. Il secondo e' sul percorso risolto da
     * realpath(), dopo checkFolder(): un collegamento simbolico che porta fuori dalle due cartelle si rifiuta.
     *
     * Il nome del file non puo' cominciare col punto e non puo' avere, in nessun segmento, un'estensione che
     * il server web esegue o legge come configurazione: e' lo stesso elenco del FilesMatch del .htaccess.
     */

    // controllo sul percorso scritto
    $segmentiUpload = explode( '/', preg_replace( '#/$#', '', $_SERVER['HTTP_X_TARGET_FOLDER'] ) );
    $percorsoValido = str_starts_with_array( $_SERVER['HTTP_X_TARGET_FOLDER'], array( 'tmp/', 'var/contenuti/' ) )
        && strpbrk( $_SERVER['HTTP_X_TARGET_FOLDER'], "\\\0" ) === false
        && count( array_intersect( $segmentiUpload, array( '', '.', '..' ) ) ) === 0;

    // verifico che il path sia consentito
    if( $percorsoValido ) {

    // dati ricevuti dagli header della richiesta ajax ( il nome senza percorso: S-001 del censimento )
    $fileName    = basename( $_SERVER['HTTP_X_FILE_NAME'] );
    $targetFolder = $_SERVER['HTTP_X_TARGET_FOLDER'];

    // controllo il percorso
    checkFolder( $targetFolder );

    // controllo sul percorso risolto
    $cartellaReale = realpath( DIR_BASE . $targetFolder );
    $cartelleConsentite = array( realpath( DIR_BASE . 'tmp' ), realpath( DIR_BASE . 'var/contenuti' ) );
    $cartellaValida = false;
    foreach( $cartelleConsentite as $cartella ) {
        if( $cartellaReale !== false && $cartella !== false && ( $cartellaReale === $cartella || strpos( $cartellaReale, $cartella . '/' ) === 0 ) ) {
            $cartellaValida = true;
        }
    }

    // controllo sul nome del file
    $nomeValido = strlen( $fileName ) > 0
        && substr( $fileName, 0, 1 ) !== '.'
        && strpbrk( $fileName, "\\\0" ) === false
        && ! preg_match( '/\.(php[0-9]?|phtml|phar|pht|phps|shtml|cgi|pl|py|sh|asp|aspx|jsp|htaccess|htpasswd)(\.|$)/i', $fileName );

    // esito dei controlli
    if( ! $cartellaValida ) {
        logger( 'upload negato fuori dalle cartelle consentite: ' . $targetFolder, 'security', LOG_WARNING );
        $reply['error'][] = 'percorso non consentito: ' . $targetFolder;
    } elseif( ! $nomeValido ) {
        logger( 'upload negato per il nome del file: ' . $fileName, 'security', LOG_WARNING );
        $reply['error'][] = 'nome del file non consentito: ' . $fileName;
    }

    // TODO verifico che l'utente possa caricare il file in quella cartella
    if( $cartellaValida && $nomeValido ) {

        // dati ricevuti dagli header della richiesta ajax
        $fileSize    = $_SERVER['HTTP_X_FILE_SIZE'];
        $chunkNumber    = $_SERVER['HTTP_X_CHUNK_NUMBER'];
        $totalChunks    = $_SERVER['HTTP_X_CHUNK_TOTAL'];

        // log
        logWrite( 'inizio caricamento file: ' . $fileName . ' chunk ' . $chunkNumber . '/' . $totalChunks, 'uploader', LOG_INFO );

        // nome del file scritto
        $collisionCounter = time();
        $targetRelativePath = DIR_BASE . $targetFolder;

        // gestione delle collisioni
        do {

            $targetFileRelativePath = $targetRelativePath . $fileName;
            $targetFileAbsolutePath = $targetFolder . $fileName;

            if( file_exists( $targetFileRelativePath ) ) {

                $collision = true;

                $fileName = str_replace( '.' . $collisionCounter . '.', '.', $fileName );
                $arrayNomeFile = explode( '.', $fileName );
                $estensione = array_pop( $arrayNomeFile );
                $arrayNomeFile[] = $collisionCounter;
                $arrayNomeFile[] = $estensione;
                $fileName = implode( '.', $arrayNomeFile );

                $collisionCounter++;

            } else {

                $collision = false;

            } 

        } while( $collision == true );

        // nome e percorso dei chunk
        $estensioneChunk = '.part' . sprintf( '%04d' , $chunkNumber );
        $targetFileRelativePathWithChunk = $targetFileRelativePath . $estensioneChunk;

        // apertura degli stream di input e di output
        $input = fopen( 'php://input' , 'r' );
        $output = fopen( $targetFileRelativePathWithChunk , 'w' );

        // scrittura dati
        while( $data = fread( $input, 1024 ) ) {

            fwrite( $output, $data );
        }

        // chiusura degli stream di input e di output
        fclose( $input );
        fclose( $output );

        // dimensione del file scritto
        $writeData = filesize( $targetFileRelativePathWithChunk );

        // se questo chunk era l'ultimo creo il file completo
        if( $chunkNumber == $totalChunks ) {

            // costruisco la lista dei parziali
            $arrayChunks = glob( $targetFileRelativePath . '.part*' );

            // apro il file base
            $h = fopen( $targetFileRelativePath , "ab" );

            // riassemblo il file originale...
            foreach( $arrayChunks as $chunk ) {

                // apro il chunk
                $in = fopen( $chunk , "rb" );

                if( $in ) {
                    while( $buff = fread( $in, 1048576 ) ) {
                    fwrite( $h , $buff );
                    }
                }

                fclose( $in );
                unlink( $chunk );

            }

            // chiudo il file base
            fclose( $h );

            // log
            logWrite( 'completato caricamento file: ' . $fileName . ' chunk ' . $chunkNumber . '/' . $totalChunks, 'details/uploader/'.$fileName, LOG_DEBUG );

        } else {

            // log
            logWrite( 'caricamento file: ' . $fileName . ' chunk ' . $chunkNumber . '/' . $totalChunks, 'details/uploader/'.$fileName, LOG_DEBUG );

        }

        // risposta ajax
        $reply['debug']                = 'on';
        $reply['fileSize']            = $fileSize;
        $reply['writtenData']            = $writeData;
        $reply['fileUrl']            = $cf['site']['url'].$targetFileAbsolutePath;
        $reply['filePath']            = $targetFileAbsolutePath;

    }

} else {
    $reply['error'][] = 'percorso non consentito: ' . $_SERVER['HTTP_X_TARGET_FOLDER'];
}

    // invio risposta
    buildJson( $reply );
