<?php

    /**
     * test delle protezioni del .htaccess del nucleo
     *
     * verifica le due difese di Apache che stanno davanti a PHP: le cartelle interne ad accesso vietato con le
     * RewriteRule [F] ( S-006 ) e il FilesMatch che nega i file con le estensioni pericolose o riservate e le copie di backup dei sorgenti ( S-007 )
     *
     * la via del mailing ( mailing/<id>[/<dst>]/var/... ) va direttamente a _src/_api/_download.php senza passare dalle
     * RewriteRule [F]: le stesse cartelle le nega lo script, e un percorso negato non registra l'apertura in attivita
     *
     * le richieste partono da restCall() senza login. Per S-006 basta il percorso, la regola [F] scatta anche se il
     * file non esiste; per S-007 servono file veri, che si creano in var/ ( la document root non e' scrivibile da chi lancia i test ) con nome TEST-E2E-<id>.<ext>
     * e contenuto innocuo, e si tolgono in _before() e _after(): il FilesMatch e' ancorato alla fine del nome e va
     *
     * il rifiuto puo' venire anche dal firewall applicativo o da ModSecurity: quello che conta e' che un anonimo
     * non riceva mai il file
     *
     */

    class htaccessCest {

        // pulizia prima e dopo ogni test
        public function _before( FrontendTester $I ) {
            $this->pulisci();
        }

        public function _after( FrontendTester $I ) {
            $this->pulisci();
        }

        // tolgo i file di prova da var/
        private function pulisci() {
            foreach( (array) glob( DIR_BASE . 'var/' . \Helper\Glisweb::RECORD_PREFIX . '*' ) as $f ) {
                if( is_file( $f ) ) {
                    unlink( $f );
                }
            }
        }

        // scarica un percorso senza login; restituisce lo status HTTP
        private function scarica( $percorso, &$raw ) {

            global $cf;

            $status = NULL;
            $error = NULL;
            $raw = NULL;

            restCall(
                rtrim( $cf['site']['url'], '/' ) . $percorso,
                METHOD_GET,
                NULL,
                MIME_APPLICATION_JSON,
                MIME_TEXT_PLAIN,
                $status,
                array(),
                NULL,
                NULL,
                $error,
                NULL,
                CURLAUTH_BASIC,
                $raw
            );

            return (int) $status;

        }

        // scrivo un file di prova in var/ ( la document root non e' scrivibile da chi lancia i test ), leggibile da Apache
        private function creaFile( $estensione, $contenuto ) {

            $nome = \Helper\Glisweb::RECORD_PREFIX . uniqid() . $estensione;

            file_put_contents( DIR_BASE . 'var/' . $nome, $contenuto );
            chmod( DIR_BASE . 'var/' . $nome, 0644 );

            return $nome;

        }

        // S-006 .htaccess: le cartelle interne rispondono 403, anche con le maiuscole
        public function cartelleInterneVietate( FrontendTester $I ) {

            $cartelle = array(
                '/.git/config',
                '/.GIT/config',
                '/etc/secret/x',
                '/ETC/SECRET/x',
                '/tmp/x',
                '/usr/database/x',
                '/usr/test/x',
                '/var/log/x',
                '/var/session/x',
                '/var/spool/security/ban/x',
                '/var/work/x',
                '/var/test/x',
                '/var/contenuti/upload/x',
                '/mod/x/src/inc/x.php',
                '/_src/_inc/x.php',
                '/src/inc/x.php',
            );

            foreach( $cartelle as $percorso ) {
                $I->assertEquals( 403, $this->scarica( $percorso, $raw ), 'il percorso ' . $percorso . ' non risponde 403' );
            }

        }

        // _config.php: i file di un modulo non attivo rispondono 404, quelli di un modulo attivo no; il modulo spento
        // si cerca fra quelli presenti in _mod/ e non attivi, perche' l'elenco cambia da deploy a deploy
        public function moduliNonAttiviNonSiEseguono( FrontendTester $I ) {

            global $cf;

            $spento = NULL;
            $acceso = NULL;

            foreach( (array) glob( DIR_MOD . '_*/_src/_api/_print/_*.php' ) as $f ) {
                $modulo = substr( basename( dirname( dirname( dirname( dirname( $f ) ) ) ) ), 1 );
                if( ! in_array( $modulo, $cf['mods']['active']['array'], true ) ) {
                    $spento = '/print/' . $modulo . '/' . substr( basename( $f, '.php' ), 1 );
                    break;
                }
            }

            foreach( (array) glob( DIR_MOD . '_*/_src/_api/_*.php' ) as $f ) {
                $modulo = substr( basename( dirname( dirname( dirname( $f ) ) ) ), 1 );
                if( in_array( $modulo, $cf['mods']['active']['array'], true ) ) {
                    $acceso = '/api/' . $modulo . '/' . substr( basename( $f, '.php' ), 1 );
                    break;
                }
            }

            if( $spento === NULL ) {
                $I->markTestSkipped( 'nessun modulo spento con una stampa in questo deploy' );
            }

            $I->assertEquals( 404, $this->scarica( $spento, $raw ), 'il percorso ' . $spento . ' di un modulo non attivo non risponde 404' );

            if( $acceso !== NULL ) {
                $I->assertNotEquals( 404, $this->scarica( $acceso, $raw ), 'il percorso ' . $acceso . ' di un modulo attivo risponde 404' );
            }

        }

        // S-006 _download.php: la via del mailing non serve le cartelle interne, e il rifiuto non scrive in attivita
        public function cartelleInterneVietateMailing( FrontendTester $I ) {

            $cartelle = array(
                '/mailing/1/var/log/x',
                '/mailing/1/var/session/x',
                '/mailing/1/var/spool/security/ban/x',
                '/mailing/1/2/var/work/x',
                '/mailing/1/var/test/x',
                '/mailing/1/var/contenuti/upload/x',
            );

            $aperture = (int) $I->grabFromDatabase( 'SELECT count( * ) FROM attivita WHERE id_tipologia = 35' );

            foreach( $cartelle as $percorso ) {
                $I->assertEquals( 403, $this->scarica( $percorso, $raw ), 'il percorso ' . $percorso . ' non risponde 403' );
            }

            $I->assertEquals( $aperture, (int) $I->grabFromDatabase( 'SELECT count( * ) FROM attivita WHERE id_tipologia = 35' ), 'un percorso negato ha registrato un\'apertura del mailing' );

        }

        // S-007 .htaccess: le estensioni dei file riservati rispondono 403
        public function estensioniVietate( FrontendTester $I ) {

            $contenuto = 'riservato-' . uniqid();

            $serviti = array();

            foreach( array( '.inc', '.tpl', '.sql', '.old', '.orig', '.bk', '.php~', '.SQL' ) as $estensione ) {

                $nome = $this->creaFile( $estensione, $contenuto );
                $status = $this->scarica( '/var/' . rawurlencode( $nome ), $raw );

                if( $status != 403 || strpos( (string) $raw, $contenuto ) !== false ) {
                    $serviti[] = $estensione . ' ( ' . $status . ' )';
                }

            }

            $I->assertEmpty( $serviti, 'estensioni non protette: ' . implode( ', ', $serviti ) );

        }

        // S-007 .htaccess: la copia di un sorgente o di una configurazione con un suffisso di backup o una data in
        // fondo non fa passare il file ( il FilesMatch delle estensioni e' ancorato alla fine del nome )
        public function doppiaEstensioneDatata( FrontendTester $I ) {

            $contenuto = 'riservato-' . uniqid();

            $serviti = array();

            foreach( array( '.php.bak.20260827', '.yaml.old', '.sql.20261028', '.json.orig', '.PHP.Save.1' ) as $estensione ) {

                $nome = $this->creaFile( $estensione, $contenuto );
                $status = $this->scarica( '/var/' . rawurlencode( $nome ), $raw );

                if( $status != 403 || strpos( (string) $raw, $contenuto ) !== false ) {
                    $serviti[] = $estensione . ' ( ' . $status . ' )';
                }

            }

            $I->assertEmpty( $serviti, 'copie di backup non protette: ' . implode( ', ', $serviti ) );

        }

        // S-007 .htaccess: i formati che i siti scaricano davvero ( export, listini, allegati ) restano scaricabili;
        // l'accesso ai file riservati si decide nell'API di download, non sull'estensione
        public function estensioniScaricabili( FrontendTester $I ) {

            $contenuto = 'pubblico-' . uniqid();

            foreach( array( '.csv', '.xlsx', '.zip', '.pdf', '.jpg' ) as $estensione ) {

                $nome = $this->creaFile( $estensione, $contenuto );
                $status = $this->scarica( '/var/' . rawurlencode( $nome ), $raw );

                $I->assertEquals( 200, $status, 'il file ' . $estensione . ' non si scarica piu\'' );
                $I->assertStringContainsString( $contenuto, (string) $raw );

            }

        }

    }
