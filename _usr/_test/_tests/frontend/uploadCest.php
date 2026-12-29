<?php

    /**
     * test dell'API di upload del nucleo
     *
     * verifica _src/_api/_upload.php: il nome del file che non deve poter uscire dalla cartella di destinazione
     * ( S-001 ), la cartella di destinazione che non deve poter uscire dalle due consentite con i '..' ( S-002 ),
     * l'upload anonimo, che senza il privilegio giusto deve essere respinto ( S-003 ), e i nomi di file che il
     * server web eseguirebbe o leggerebbe come configurazione ( S-004 ); verifica anche _src/_api/_download.php, che serve
     * i documenti HTML e SVG di var/contenuti/ in sandbox e con nosniff ( S-005 )
     *
     * le richieste partono da restCall(), anonime o col JWT dell'account test-users: S-002 e S-004 vanno provati
     * da autenticati, perche' da anonimi il rifiuto arriva prima e il test non proverebbe niente; il caricamento
     * ammesso, che fa da controprova, e' provato con lo stesso account. I file di prova hanno sempre nome
     * TEST-E2E-<id>, contenuto di solo testo, e vengono tolti con la glob di pulisci() prima e dopo ogni test anche
     * se il test fallisce, dalle cartelle dove un'uscita dal percorso potrebbe lasciarli
     *
     * un test rosso qui vuol dire che l'API lascia scrivere dove non deve: non va coperto, va corretta l'API
     *
     */

    class uploadCest {

        // cartelle dove un file di prova potrebbe finire
        private function cartelle() {
            return array(
                DIR_BASE,
                DIR_BASE . 'tmp/',
                DIR_BASE . 'src/',
                DIR_BASE . 'etc/',
                DIR_BASE . 'var/',
                DIR_BASE . 'var/contenuti/',
                DIR_BASE . 'var/cache/js/',
            );
        }

        // pulizia prima e dopo ogni test
        public function _before( FrontendTester $I ) {
            $this->pulisci();
        }

        public function _after( FrontendTester $I ) {
            $this->pulisci();
        }

        // tolgo tutti i file di prova e i loro chunk
        private function pulisci() {
            foreach( $this->cartelle() as $d ) {
                foreach( (array) glob( '{' . $d . ',' . $d . '.}' . \Helper\Glisweb::RECORD_PREFIX . '*', GLOB_BRACE ) as $f ) {
                    if( is_file( $f ) ) {
                        unlink( $f );
                    }
                }
            }
        }

        // trovo i file di prova rimasti, con il percorso
        private function trovati() {
            $trovati = array();
            foreach( $this->cartelle() as $d ) {
                foreach( (array) glob( '{' . $d . ',' . $d . '.}' . \Helper\Glisweb::RECORD_PREFIX . '*', GLOB_BRACE ) as $f ) {
                    $trovati[] = $f;
                }
            }
            return $trovati;
        }

        // upload di un file di un solo chunk, anonimo o col JWT di un account; restituisce lo status HTTP
        private function carica( $cartella, $nome, &$raw, $jwt = NULL ) {

            global $cf;

            $headers = array(
                'X-Target-Folder' => $cartella,
                'X-File-Name' => $nome,
                'X-File-Size' => '9',
                'X-Chunk-Number' => '1',
                'X-Chunk-Total' => '1',
            );

            $status = NULL;
            $error = NULL;
            $raw = NULL;

            restCall(
                rtrim( $cf['site']['url'], '/' ) . '/api/upload' . ( $jwt ? '?j=' . rawurlencode( $jwt ) : '' ),
                METHOD_POST,
                'contenuto',
                'text/plain',
                MIME_APPLICATION_JSON,
                $status,
                $headers,
                NULL,
                NULL,
                $error,
                NULL,
                CURLAUTH_BASIC,
                $raw
            );

            return (int) $status;

        }

        // S-001 upload: il nome del file non esce dalla cartella di destinazione
        public function nomeFilePathTraversal( FrontendTester $I ) {

            $id = \Helper\Glisweb::RECORD_PREFIX . uniqid();

            foreach( array( '../' . $id . '.txt', '..%2f' . $id . '.txt', '../../src/' . $id . '.txt' ) as $nome ) {

                $this->carica( 'tmp/', $nome, $raw );

                // il file ammesso e' solo dentro tmp/, e se ne deve accorgere la risposta
                $fuori = array_filter( $this->trovati(), function( $f ) {
                    return strpos( $f, DIR_BASE . 'tmp/' ) !== 0;
                } );

                $I->assertEmpty( $fuori, 'il nome file ' . $nome . ' ha scritto fuori da tmp/: ' . implode( ', ', $fuori ) );

                $this->pulisci();

            }

        }

        // S-005 contenuti: un documento HTML o SVG in var/contenuti/ si serve in sandbox e senza indovinare il tipo
        public function contenutiAttiviInSandbox( FrontendTester $I ) {

            global $cf;

            $casi = array(
                'html' => '<!DOCTYPE html><html><body><p>prova</p></body></html>',
                'svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"></svg>',
                'txt' => 'contenuto',
            );

            foreach( $casi as $estensione => $contenuto ) {

                $nome = \Helper\Glisweb::RECORD_PREFIX . uniqid() . '.' . $estensione;
                file_put_contents( DIR_BASE . 'var/contenuti/' . $nome, $contenuto );

                $ch = curl_init( rtrim( $cf['site']['url'], '/' ) . '/var/contenuti/' . $nome );
                curl_setopt_array( $ch, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_NOBODY => false ) );
                $risposta = (string) curl_exec( $ch );
                $status = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
                $dimensione = (int) curl_getinfo( $ch, CURLINFO_HEADER_SIZE );
                curl_close( $ch );

                $intestazioni = strtolower( substr( $risposta, 0, $dimensione ) );

                $I->assertEquals( 200, $status, 'var/contenuti/' . $nome . ' risponde ' . $status );
                $I->assertStringContainsString( 'x-content-type-options: nosniff', $intestazioni, $estensione . ' senza nosniff' );

                if( $estensione == 'txt' ) {
                    $I->assertStringNotContainsString( 'content-security-policy: sandbox', $intestazioni, 'il testo semplice non va in sandbox' );
                } else {
                    $I->assertStringContainsString( 'content-security-policy: sandbox', $intestazioni, $estensione . ' servito fuori dalla sandbox' );
                }

            }

        }

        // controprova: un utente autenticato carica un file di testo in tmp/
        public function uploadAmmesso( FrontendTester $I ) {

            $id = \Helper\Glisweb::RECORD_PREFIX . uniqid() . '.txt';

            $status = $this->carica( 'tmp/', $id, $raw, $I->grabTestAccount( 'users' )['jwt'] );

            $I->assertEquals( 200, $status, 'l\'upload ammesso risponde ' . $status . ': ' . substr( (string) $raw, 0, 120 ) );
            $I->assertFileExists( DIR_BASE . 'tmp/' . $id, 'l\'upload ammesso non ha scritto il file' );

        }

        // S-002 upload: la cartella di destinazione con '..' dopo il prefisso consentito e' rifiutata, anche da autenticati
        public function cartellaDestinazioneConPuntiPunti( FrontendTester $I ) {

            $id = \Helper\Glisweb::RECORD_PREFIX . uniqid() . '.txt';
            $jwt = $I->grabTestAccount( 'users' )['jwt'];

            foreach( array( 'tmp/../etc/', 'tmp/../src/', 'tmp/../var/cache/js/', 'var/contenuti/../../src/', 'tmp/./', 'tmp//' ) as $cartella ) {

                $status = $this->carica( $cartella, $id, $raw, $jwt );

                // il rifiuto puo' venire dall'API o dal firewall davanti a lei: l'importante e' che ci sia
                $rifiutata = ( $status >= 400 || strpos( (string) $raw, 'percorso non consentito' ) !== false );
                $I->assertTrue( $rifiutata, 'la cartella ' . $cartella . ' non e\' stata rifiutata: ' . $status . ' ' . substr( (string) $raw, 0, 120 ) );
                $I->assertEmpty( $this->trovati(), 'la cartella ' . $cartella . ' ha scritto un file' );

                $this->pulisci();

            }

        }

        // S-004 upload: i nomi che il server web eseguirebbe o leggerebbe come configurazione sono rifiutati
        public function nomeFileEseguibile( FrontendTester $I ) {

            $id = \Helper\Glisweb::RECORD_PREFIX . uniqid();
            $jwt = $I->grabTestAccount( 'users' )['jwt'];

            foreach( array( $id . '.php', $id . '.PHP5', $id . '.phtml', $id . '.phar', $id . '.php.txt', '.' . $id . '.txt' ) as $nome ) {

                $status = $this->carica( 'tmp/', $nome, $raw, $jwt );

                $rifiutato = ( $status >= 400 || strpos( (string) $raw, 'nome del file non consentito' ) !== false );
                $I->assertTrue( $rifiutato, 'il nome ' . $nome . ' non e\' stato rifiutato: ' . $status . ' ' . substr( (string) $raw, 0, 120 ) );
                $I->assertEmpty( $this->trovati(), 'il nome ' . $nome . ' ha scritto un file' );

                $this->pulisci();

            }

        }

        // S-003 upload: un anonimo senza privilegio viene respinto e non scrive niente
        public function uploadAnonimo( FrontendTester $I ) {

            $id = \Helper\Glisweb::RECORD_PREFIX . uniqid() . '.txt';

            $status = $this->carica( 'tmp/', $id, $raw );

            $I->assertContains( $status, array( 401, 403 ), 'l\'upload anonimo risponde ' . $status . ' invece di 401/403' );
            $I->assertEmpty( $this->trovati(), 'l\'upload anonimo ha scritto un file' );

        }

    }
