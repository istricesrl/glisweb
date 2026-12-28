<?php

/**
 * test di _src/_sh/_dkim.keygen.sh
 *
 * scritto il 02/12/2026, quando lo script è arrivato su latest da glisweb riscritto: lo citavano i capitoli 150 e 218;
 * qui lo si lancia su un deploy temporaneo, così le chiavi nascono e muoiono in una cartella di prova
 *
 * - genera la coppia di chiavi in etc/secret/<dominio>/, con la pubblica che corrisponde alla privata;
 * - i file sono 640 e la cartella del dominio 550;
 * - stampa il record TXT glisweb._domainkey.<dominio> intero e in stringhe da 255 caratteri;
 * - se la privata c'è già non la rigenera, e se manca la pubblica la ricava dalla privata;
 * - rifiuta un dominio con ../ o con una barra, senza scrivere niente
 *
 */

class dkimKeygenCest
{

    // radice del deploy temporaneo e sua document root
    private $base;
    private $dev;

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        $this->base = sys_get_temp_dir() . '/glisweb-test-dkim-keygen-' . getmypid();
        $this->dev = $this->base . '/dev';
        $this->pulisci();
        $radice = realpath( __DIR__ . '/../../../..' );
        mkdir( $this->dev . '/_src/_sh', 0777, true );
        copy( $radice . '/_src/_sh/_dkim.keygen.sh', $this->dev . '/_src/_sh/_dkim.keygen.sh' );
        chmod( $this->dev . '/_src/_sh/_dkim.keygen.sh', 0755 );
    }

    // pulizia post test
    public function _after(UnitTester $I)
    {
        $this->pulisci();
    }

    // la cartella del dominio è 550: prima di toglierla la si riapre
    private function pulisci()
    {
        exec( 'chmod -R u+w ' . escapeshellarg( $this->base ) . ' 2>/dev/null; rm -rf ' . escapeshellarg( $this->base ) );
    }

    // lancia lo script col dominio dato, e restituisce l'output e il codice di uscita
    private function lancia( $dominio )
    {
        exec( 'bash ' . escapeshellarg( $this->dev . '/_src/_sh/_dkim.keygen.sh' ) . ' ' . escapeshellarg( $dominio ) . ' 2>&1', $out, $rc );
        return array( implode( "\n", $out ), $rc );
    }

    // la pubblica ricavata dalla privata, nella forma che lo script scrive
    private function pubblicaDa( $privata )
    {
        return trim( shell_exec( 'openssl rsa -in ' . escapeshellarg( $privata ) . ' -pubout -outform der 2>/dev/null | openssl base64 -A' ) );
    }

    // la coppia nasce coi permessi giusti e il record si stampa intero e spezzato
    public function generazione(UnitTester $I)
    {
        list( $out, $rc ) = $this->lancia( 'Esempio-Prova.example.com' );
        $I->assertEquals( 0, $rc, $out );

        $cartella = $this->dev . '/etc/secret/esempio-prova.example.com';
        $privata = $cartella . '/dkim.private.pem';
        $pubblica = $cartella . '/dkim.public.pem';
        $I->assertFileExists( $privata );
        $I->assertEquals( $this->pubblicaDa( $privata ), file_get_contents( $pubblica ) );

        clearstatcache();
        $I->assertEquals( '640', sprintf( '%o', fileperms( $privata ) & 0777 ) );
        $I->assertEquals( '640', sprintf( '%o', fileperms( $pubblica ) & 0777 ) );
        $I->assertEquals( '550', sprintf( '%o', fileperms( $cartella ) & 0777 ) );

        $record = 'v=DKIM1; k=rsa; p=' . file_get_contents( $pubblica );
        $I->assertStringContainsString( 'glisweb._domainkey.esempio-prova.example.com.', $out );
        $I->assertStringContainsString( $record, $out );

        // le stringhe da 255 sono più d'una, nessuna supera il limite e rimesse insieme danno il record
        $I->assertEquals( 1, preg_match( '/^("[^"]*")( "[^"]*")+$/m', $out, $m ), $out );
        preg_match_all( '/"([^"]*)"/', $m[0], $pezzi );
        foreach( $pezzi[1] as $p ) {
            $I->assertLessThanOrEqual( 255, strlen( $p ) );
        }
        $I->assertEquals( $record, implode( '', $pezzi[1] ) );
    }

    // rilanciato non rigenera la privata, e la pubblica mancante la ricava da quella
    public function chiaveEsistente(UnitTester $I)
    {
        $this->lancia( 'example.com' );
        $cartella = $this->dev . '/etc/secret/example.com';
        $privata = file_get_contents( $cartella . '/dkim.private.pem' );
        $pubblica = file_get_contents( $cartella . '/dkim.public.pem' );

        list( $out, $rc ) = $this->lancia( 'example.com' );
        $I->assertEquals( 0, $rc, $out );
        $I->assertStringContainsString( "c'e' gia', non la rigenero", $out );
        $I->assertEquals( $privata, file_get_contents( $cartella . '/dkim.private.pem' ) );

        chmod( $cartella, 0750 );
        unlink( $cartella . '/dkim.public.pem' );
        list( $out, $rc ) = $this->lancia( 'example.com' );
        $I->assertEquals( 0, $rc, $out );
        $I->assertEquals( $privata, file_get_contents( $cartella . '/dkim.private.pem' ) );
        $I->assertEquals( $pubblica, file_get_contents( $cartella . '/dkim.public.pem' ) );
    }

    // un dominio con ../ o con una barra non passa, e non si scrive niente
    public function dominioNonValido(UnitTester $I)
    {
        foreach( array( '../example.com', 'example.com/..', 'a/b.example.com', '..', 'example' ) as $dominio ) {
            list( $out, $rc ) = $this->lancia( $dominio );
            $I->assertEquals( 1, $rc, $dominio );
            $I->assertStringContainsString( 'dominio non valido', $out );
        }
        $I->assertFalse( file_exists( $this->dev . '/etc' ) );
        $I->assertFalse( file_exists( $this->base . '/example.com' ) );
    }

}
