<?php

    /**
     * test dell'importazione automatica delle immagini ( _src/_config/_740.controller.php )
     *
     * Il blocco che prende un'immagine da var/spool/import/, la collega al prodotto indicato nel nome del file e la
     * sposta in var/immagini/ gira dentro il controller, e lavora sulle costanti DIR_VAR_SPOOL_IMPORT e
     * DIR_VAR_IMMAGINI. Come per importProgrammatiCest, il test legge il blocco dal sorgente, sostituisce le costanti
     * con cartelle temporanee sotto var/test/ e lo esegue: prova il codice vero, non una copia.
     *
     * Fino al 23/12/2026 in immagini.path finiva il percorso assoluto della macchina che aveva importato il file,
     * mentre il canone e' relativo a DIR_BASE ( fullPath() lo prepende solo se manca ): le righe funzionavano solo
     * su quella macchina, e altrove images.resize logga 'immagine inesistente' ( segnalato da bernispa ).
     *
     */

    class importImmaginiCest {

        private $base;
        private $codice;

        public function _before( UnitTester $I ) {
            $this->base = DIR_BASE . 'var/test/import.immagini.' . getmypid() . '/';
            $this->codice = \Helper\Glisweb::RECORD_PREFIX . uniqid();
            @mkdir( $this->base . 'spool/', 0775, true );
            @mkdir( $this->base . 'immagini/', 0775, true );
        }

        public function _after( UnitTester $I ) {

            global $cf;

            $id = mysqlSelectValue( $cf['mysql']['connection'], 'SELECT id FROM prodotti WHERE codice = ?', array( array( 's' => $this->codice ) ) );
            if( ! empty( $id ) ) {
                mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM immagini WHERE id_prodotto = ?', array( array( 's' => $id ) ) );
                mysqlQuery( $cf['mysql']['connection'], 'DELETE FROM prodotti WHERE id = ?', array( array( 's' => $id ) ) );
            }

            // deleteFolder() non e' ricorsiva: la cartella temporanea si svuota a mano
            $voci = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->base, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
            foreach( $voci as $voce ) {
                $voce->isDir() ? rmdir( $voce->getPathname() ) : unlink( $voce->getPathname() );
            }
            rmdir( $this->base );

        }

        // estrae il blocco delle immagini e lo esegue sulle cartelle temporanee
        private function esegui( UnitTester $I ) {

            global $cf;

            $codice = file_get_contents( DIR_SRC_CONFIG . '_740.controller.php' );

            $inizio = strpos( $codice, "\$cf['import']['img'] = glob( DIR_VAR_SPOOL_IMPORT . '*.{jpg,png,jpeg}', GLOB_BRACE );" );
            $I->assertNotFalse( $inizio, 'blocco delle immagini non trovato in _740.controller.php' );

            // il blocco finisce con la graffa che chiude l'if( ! empty( $cf['import']['img'] ) )
            $apertura = strpos( $codice, '{', strpos( $codice, "if( ! empty( \$cf['import']['img'] ) )", $inizio ) );
            for( $i = $apertura, $livello = 0; $i < strlen( $codice ); $i++ ) {
                if( $codice[ $i ] === '{' ) { $livello++; }
                if( $codice[ $i ] === '}' && --$livello === 0 ) { break; }
            }
            $blocco = substr( $codice, $inizio, $i - $inizio + 1 );

            // prima DONE, che contiene l'altro nome
            $blocco = str_replace( 'DIR_VAR_SPOOL_IMPORT_DONE', '$done', $blocco );
            $blocco = str_replace( 'DIR_VAR_SPOOL_IMPORT', '$import', $blocco );
            $blocco = str_replace( 'DIR_VAR_IMMAGINI', '$immagini', $blocco );

            $import   = $this->base . 'spool/';
            $done     = $this->base . 'done/';
            $immagini = $this->base . 'immagini/';

            eval( $blocco );

        }

        // l'immagine importata e' collegata al prodotto con un percorso relativo a DIR_BASE
        public function percorsoRelativo( UnitTester $I ) {

            global $cf;

            $prodotto = mysqlInsertRow( $cf['mysql']['connection'], array( 'codice' => $this->codice, 'nome' => $this->codice ), 'prodotti' );
            $I->assertNotEmpty( $prodotto, 'prodotto di prova non creato' );

            $ruolo = mysqlSelectValue( $cf['mysql']['connection'], 'SELECT min( id ) FROM ruoli_immagini' );
            $I->assertNotEmpty( $ruolo, 'nessun ruolo immagini nel database' );

            file_put_contents( $this->base . 'spool/carica#prodotti#' . $this->codice . '#' . $ruolo . '.jpg', 'TEST-E2E' );

            $this->esegui( $I );

            $path = mysqlSelectValue( $cf['mysql']['connection'], 'SELECT path FROM immagini WHERE id_prodotto = ?', array( array( 's' => $prodotto ) ) );

            $I->assertNotEmpty( $path, 'nessuna riga in immagini per il prodotto di prova' );
            $I->assertStringStartsNotWith( '/', $path, 'immagini.path e\' assoluto' );
            $I->assertStringStartsWith( 'var/test/import.immagini.', $path );
            $I->assertFileExists( DIR_BASE . $path );

        }

    }
