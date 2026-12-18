<?php

/**
 * test di _src/_sh/_mysql.export.sh
 *
 * scritto il 02/12/2026, quando lo script è arrivato su latest da glisweb: lo citavano il capitolo 218, la quickstart
 * 010 e _backup.nightly.sh; qui lo si lancia su un deploy temporaneo con un mysqldump finto nel PATH, che annota gli
 * argomenti e l'ambiente ed emette uno schema con DEFINER e AUTO_INCREMENT, senza toccare nessun database
 *
 * - scrive schema e dati in usr/database/<data>/;
 * - nello schema i DEFINER diventano CURRENT_USER(), anche con un utente fuori dalle sole minuscole, e gli
 *   AUTO_INCREMENT spariscono;
 * - la password arriva a mysqldump con MYSQL_PWD e non compare fra gli argomenti;
 * - in testa ai dati c'è il livello di patch dell'origine, letto da __patch__ con un mysql finto, anche lui senza
 *   password fra gli argomenti
 *
 */

class mysqlExportCest
{

    // radice del deploy temporaneo, sua document root e cartella del mysqldump finto
    private $base;
    private $dev;
    private $bin;

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        $this->base = sys_get_temp_dir() . '/glisweb-test-mysql-export-' . getmypid();
        $this->dev = $this->base . '/dev';
        $this->bin = $this->base . '/bin';
        exec( 'rm -rf ' . escapeshellarg( $this->base ) );
        $radice = realpath( __DIR__ . '/../../../..' );
        mkdir( $this->dev . '/_src/_sh', 0777, true );
        mkdir( $this->bin, 0777, true );
        copy( $radice . '/_src/_sh/_mysql.export.sh', $this->dev . '/_src/_sh/_mysql.export.sh' );
        chmod( $this->dev . '/_src/_sh/_mysql.export.sh', 0755 );
        file_put_contents( $this->bin . '/mysqldump',
            "#!/bin/bash\n" .
            "echo \"\$* PWD=\$MYSQL_PWD\" >> " . escapeshellarg( $this->base . '/chiamate.txt' ) . "\n" .
            "echo 'CREATE DEFINER=`glis_web`@`10.0.%` PROCEDURE p() BEGIN END;'\n" .
            "echo ') ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8;'\n"
        );
        chmod( $this->bin . '/mysqldump', 0755 );
        file_put_contents( $this->bin . '/mysql',
            "#!/bin/bash\n" .
            "echo \"\$* PWD=\$MYSQL_PWD\" >> " . escapeshellarg( $this->base . '/livello.txt' ) . "\n" .
            "echo 202612010000\n"
        );
        chmod( $this->bin . '/mysql', 0755 );
    }

    // pulizia post test
    public function _after(UnitTester $I)
    {
        exec( 'rm -rf ' . escapeshellarg( $this->base ) );
    }

    // il file dell'esportazione col nome dato, nell'unica cartella con la data
    private function esportato( $nome )
    {
        $trovati = glob( $this->dev . '/usr/database/*/' . $nome );
        return count( $trovati ) == 1 ? file_get_contents( $trovati[0] ) : null;
    }

    // l'esportazione scrive i due file, pulisce lo schema e non mette la password fra gli argomenti
    public function esportazioneCompleta(UnitTester $I)
    {
        $risposte = "db.example.invalid\n\nutente\nSegreta123\nprova\n";
        exec( 'printf %s ' . escapeshellarg( $risposte ) . ' | TERM=dumb PATH=' . escapeshellarg( $this->bin ) . ':$PATH bash ' .
            escapeshellarg( $this->dev . '/_src/_sh/_mysql.export.sh' ) . ' 2>&1', $out, $rc );

        $schema = $this->esportato( 'mysql.schema.sql' );
        $I->assertNotNull( $schema, implode( "\n", $out ) );
        $I->assertNotNull( $this->esportato( 'mysql.data.sql' ) );
        $I->assertStringContainsString( 'DEFINER=CURRENT_USER()', $schema );
        $I->assertStringNotContainsString( 'glis_web', $schema );
        $I->assertStringNotContainsString( 'AUTO_INCREMENT', $schema );
        $I->assertEquals( array(), glob( $this->dev . '/usr/database/*/*.clean' ) );

        $chiamate = file( $this->base . '/chiamate.txt', FILE_IGNORE_NEW_LINES );
        $I->assertCount( 2, $chiamate );
        foreach( $chiamate as $c ) {
            list( $argomenti, $ambiente ) = explode( ' PWD=', $c );
            $I->assertStringNotContainsString( 'Segreta123', $argomenti );
            $I->assertEquals( 'Segreta123', $ambiente );
            $I->assertStringContainsString( '-P 3306', $argomenti );
        }
        $I->assertStringContainsString( '--ignore-table=prova.__patch__', $chiamate[1] );

        // il livello di patch in testa ai dati, chiesto a __patch__ dell'origine
        $I->assertEquals( '-- livello di patch: 202612010000', strtok( $this->esportato( 'mysql.data.sql' ), "\n" ) );
        list( $argomenti, $ambiente ) = explode( ' PWD=', trim( file_get_contents( $this->base . '/livello.txt' ) ) );
        $I->assertStringContainsString( '__patch__', $argomenti );
        $I->assertStringNotContainsString( 'Segreta123', $argomenti );
        $I->assertEquals( 'Segreta123', $ambiente );
    }

}
