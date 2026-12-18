<?php

/**
 * test di _src/_sh/_mysql.import.sh
 *
 * scritto il 02/12/2026, quando lo script è arrivato su latest da glisweb riscritto; lo si lancia su un deploy
 * temporaneo con un mysql finto in PATH, che risponde col livello di patch scritto in livello ( senza il file
 * risponde con l'errore 1146, come un database senza __patch__ ) e annota il resto, e con un _mysql.upgrade.sh
 * finto che annota gli argomenti e porta la destinazione al livello del file
 *
 * - la cartella mancante e il file mancante danno due messaggi diversi, e non si crea niente;
 * - con livelli uguali e il nome del database giusto carica il file, con la password solo nell'ambiente;
 * - col nome del database sbagliato non carica;
 * - con livelli diversi carica solo se gli si risponde si, e lo stesso col file senza intestazione;
 * - con --schema chiama _mysql.upgrade.sh con stato, server e --si prima di confrontare i livelli
 *
 */

class mysqlImportCest
{

    // radice del deploy temporaneo, sua document root e cartella dei binari finti
    private $base;
    private $dev;
    private $bin;

    // il file da importare
    private $dati = "-- livello di patch: 202612010000\nREPLACE INTO prova ( id ) VALUES ( 1 );\n";

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        $this->base = sys_get_temp_dir() . '/glisweb-test-mysql-import-' . getmypid();
        $this->dev = $this->base . '/dev';
        $this->bin = $this->base . '/bin';
        exec( 'rm -rf ' . escapeshellarg( $this->base ) );
        $radice = realpath( __DIR__ . '/../../../..' );

        mkdir( $this->dev . '/_src/_sh', 0777, true );
        mkdir( $this->dev . '/src', 0777, true );
        mkdir( $this->dev . '/usr/database/202612020000', 0777, true );
        mkdir( $this->bin, 0777, true );
        copy( $radice . '/_src/_sh/_mysql.import.sh', $this->dev . '/_src/_sh/_mysql.import.sh' );

        file_put_contents( $this->dev . '/src/config.json', json_encode( array( 'mysql' => array(
            'servers' => array( 'prova' => array( 'address' => 'db.example.invalid', 'port' => '3306', 'username' => 'utente', 'db' => 'prova' ) ),
            'profiles' => array( 'DEV' => array( 'servers' => array( 'prova' ) ) )
        ) ) ) );
        file_put_contents( $this->dev . '/src/shadow.json', json_encode( array( 'mysql' => array(
            'servers' => array( 'prova' => array( 'password' => 'Segreta123' ) )
        ) ) ) );
        file_put_contents( $this->dev . '/usr/database/202612020000/mysql.data.sql', $this->dati );

        // mysql finto: con -e risponde col livello, altrimenti annota argomenti, password e quello che riceve
        $b = escapeshellarg( $this->base );
        file_put_contents( $this->bin . '/mysql',
            "#!/bin/bash\n" .
            "if [[ \" \$* \" == *\" -e \"* ]]; then\n" .
            "    echo \"\$* PWD=\$MYSQL_PWD\" >> $b/livello.txt\n" .
            "    [ -f $b/livello ] && { cat $b/livello; exit 0; }\n" .
            "    echo \"ERROR 1146 (42S02): Table 'prova.__patch__' doesn't exist\" >&2; exit 1\n" .
            "fi\n" .
            "echo \"\$* PWD=\$MYSQL_PWD\" >> $b/carico.txt\n" .
            "cat >> $b/stdin.txt\n"
        );
        chmod( $this->bin . '/mysql', 0755 );

        // _mysql.upgrade.sh finto: annota gli argomenti e porta la destinazione al livello del file
        file_put_contents( $this->dev . '/_src/_sh/_mysql.upgrade.sh',
            "#!/bin/bash\n" .
            "echo \"\$*\" >> $b/upgrade.txt\n" .
            "echo 202612010000 > $b/livello\n"
        );
    }

    // pulizia post test
    public function _after(UnitTester $I)
    {
        exec( 'rm -rf ' . escapeshellarg( $this->base ) );
    }

    // lancia lo script con gli argomenti e le risposte date, e restituisce l'output e il codice di uscita
    private function lancia( $argomenti, $risposte = '' )
    {
        exec( 'printf %s ' . escapeshellarg( $risposte ) . ' | TERM=dumb PATH=' . escapeshellarg( $this->bin ) . ':$PATH bash ' .
            escapeshellarg( $this->dev . '/_src/_sh/_mysql.import.sh' ) . ' ' . implode( ' ', array_map( 'escapeshellarg', $argomenti ) ) . ' 2>&1', $out, $rc );
        return array( implode( "\n", $out ), $rc );
    }

    // livello di patch della destinazione
    private function destinazione( $livello )
    {
        file_put_contents( $this->base . '/livello', $livello . "\n" );
    }

    // la cartella mancante e il file mancante hanno due messaggi, e non si crea niente
    public function cartellaOFileMancante(UnitTester $I)
    {
        list( $out, $rc ) = $this->lancia( array( 'DEV', '209901010000' ) );
        $I->assertEquals( 1, $rc );
        $I->assertStringContainsString( 'cartella usr/database/209901010000 non trovata', $out );
        $I->assertFalse( file_exists( $this->dev . '/usr/database/209901010000' ) );

        mkdir( $this->dev . '/usr/database/vuota' );
        list( $out, $rc ) = $this->lancia( array( 'DEV', 'vuota' ) );
        $I->assertEquals( 1, $rc );
        $I->assertStringContainsString( "nella cartella usr/database/vuota non c'e' mysql.data.sql", $out );

        $I->assertFalse( file_exists( $this->base . '/livello.txt' ) );
        $I->assertFalse( file_exists( $this->base . '/carico.txt' ) );
    }

    // livelli uguali e nome giusto: carica il file, con la password solo nell'ambiente
    public function importazione(UnitTester $I)
    {
        $this->destinazione( '202612010000' );
        list( $out, $rc ) = $this->lancia( array( 'DEV', '202612020000' ), "prova\n" );
        $I->assertEquals( 0, $rc, $out );
        $I->assertStringContainsString( 'livello di patch 202612010000', $out );
        $I->assertStringNotContainsString( 'ATTENZIONE', $out );
        $I->assertStringEndsWith( 'fine', $out );

        list( $argomenti, $ambiente ) = explode( ' PWD=', trim( file_get_contents( $this->base . '/carico.txt' ) ) );
        $I->assertEquals( '-h db.example.invalid -P 3306 -u utente prova', $argomenti );
        $I->assertEquals( 'Segreta123', $ambiente );
        $I->assertEquals( $this->dati, file_get_contents( $this->base . '/stdin.txt' ) );
        $I->assertStringNotContainsString( 'Segreta123', explode( ' PWD=', file_get_contents( $this->base . '/livello.txt' ) )[0] );
    }

    // col nome del database sbagliato non carica
    public function nomeSbagliato(UnitTester $I)
    {
        $this->destinazione( '202612010000' );
        list( $out, $rc ) = $this->lancia( array( 'DEV', '202612020000' ), "altro\n" );
        $I->assertEquals( 1, $rc );
        $I->assertStringContainsString( 'nome diverso da prova, non importo niente', $out );
        $I->assertFalse( file_exists( $this->base . '/carico.txt' ) );
    }

    // con livelli diversi carica solo se gli si risponde si
    public function livelliDiversi(UnitTester $I)
    {
        $this->destinazione( '202611010000' );
        list( $out, $rc ) = $this->lancia( array( 'DEV', '202612020000' ), "prova\nno\n" );
        $I->assertEquals( 1, $rc );
        $I->assertStringContainsString( "ATTENZIONE: il file e' al livello di patch 202612010000, la destinazione a 202611010000", $out );
        $I->assertFalse( file_exists( $this->base . '/carico.txt' ) );

        list( $out, $rc ) = $this->lancia( array( 'DEV', '202612020000' ), "prova\nsi\n" );
        $I->assertEquals( 0, $rc, $out );
        $I->assertFileExists( $this->base . '/carico.txt' );
    }

    // un file senza intestazione e una destinazione senza __patch__ ( livello zero ): si avvisa e si chiede
    public function fileSenzaIntestazione(UnitTester $I)
    {
        file_put_contents( $this->dev . '/usr/database/202612020000/mysql.data.sql', "REPLACE INTO prova ( id ) VALUES ( 1 );\n" );
        list( $out, $rc ) = $this->lancia( array( 'DEV', '202612020000' ), "prova\nno\n" );
        $I->assertEquals( 1, $rc );
        $I->assertStringContainsString( 'livello di patch 000000000000', $out );
        $I->assertStringContainsString( 'ATTENZIONE: il file non dichiara il livello di patch', $out );
        $I->assertFalse( file_exists( $this->base . '/carico.txt' ) );
    }

    // con --schema prima le patch, con stato, server e --si, e poi il confronto sul livello nuovo
    public function schema(UnitTester $I)
    {
        $this->destinazione( '202611010000' );
        list( $out, $rc ) = $this->lancia( array( 'DEV', '202612020000', '--schema' ), "prova\n" );
        $I->assertEquals( 0, $rc, $out );
        $I->assertEquals( 'DEV --server prova --si', trim( file_get_contents( $this->base . '/upgrade.txt' ) ) );
        $I->assertStringNotContainsString( 'ATTENZIONE', $out );
        $I->assertFileExists( $this->base . '/carico.txt' );
    }

}
