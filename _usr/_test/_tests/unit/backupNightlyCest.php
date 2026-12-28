<?php

/**
 * test di _src/_sh/_backup.nightly.sh
 *
 * scritto il 09/12/2026, quando si è visto che lo script leggeva solo config.json e shadow.json e i deploy che dichiarano
 * il database in src/config.yaml ( glisdev, glistest ) fallivano ogni notte con "nessun server dichiarato"; qui lo si
 * lancia su un deploy temporaneo con un mysqldump finto nel PATH, che annota argomenti e ambiente, e con un id finto che
 * risponde 0, perché la suite gira come www-data e lo script chiede root
 *
 * - il server dichiarato in config.yaml viene salvato, con la password dello shadow passata in MYSQL_PWD e non fra gli
 *   argomenti, e la configurazione JSON vince su quella YAML come nel bootstrap;
 * - un deploy senza sezione mysql salta il dump ed esce con 0;
 * - un deploy con i server ma senza il profilo dello stato richiesto esce con 1
 *
 */

class backupNightlyCest
{

    // radice del deploy temporaneo, sua document root e cartella dei comandi finti
    private $base;
    private $dev;
    private $bin;

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        $this->base = sys_get_temp_dir() . '/glisweb-test-backup-nightly-' . getmypid();
        $this->dev = $this->base . '/dev';
        $this->bin = $this->base . '/bin';
        exec( 'rm -rf ' . escapeshellarg( $this->base ) );
        $radice = realpath( __DIR__ . '/../../../..' );
        mkdir( $this->dev . '/_src/_sh/_lib', 0777, true );
        mkdir( $this->dev . '/src', 0777, true );
        mkdir( $this->bin, 0777, true );
        copy( $radice . '/_src/_sh/_backup.nightly.sh', $this->dev . '/_src/_sh/_backup.nightly.sh' );
        copy( $radice . '/_src/_sh/_lib/_functions.sh', $this->dev . '/_src/_sh/_lib/_functions.sh' );
        chmod( $this->dev . '/_src/_sh/_backup.nightly.sh', 0755 );
        file_put_contents( $this->bin . '/mysqldump',
            "#!/bin/bash\n" .
            "echo \"\$* PWD=\$MYSQL_PWD\" >> " . escapeshellarg( $this->base . '/chiamate.txt' ) . "\n" .
            "echo '-- dump finto'\n"
        );
        chmod( $this->bin . '/mysqldump', 0755 );
        file_put_contents( $this->bin . '/id',
            "#!/bin/bash\n" .
            "if [ \"\$1\" = \"-u\" ]; then echo 0; else exec /usr/bin/id \"\$@\"; fi\n"
        );
        chmod( $this->bin . '/id', 0755 );
    }

    // pulizia post test
    public function _after(UnitTester $I)
    {
        exec( 'rm -rf ' . escapeshellarg( $this->base ) );
    }

    // lancia lo script per lo stato dato, senza tar del codice, restituendo exit code e output
    private function backup( $stato )
    {
        exec( 'PATH=' . escapeshellarg( $this->bin ) . ':$PATH bash ' .
            escapeshellarg( $this->dev . '/_src/_sh/_backup.nightly.sh' ) . ' ' . $stato . ' 7 --senza-codice 2>&1', $out, $rc );
        return array( $rc, implode( "\n", $out ) );
    }

    // il database dichiarato in config.yaml si salva, con la password dello shadow e il JSON che vince sul YAML
    public function databaseInYaml(UnitTester $I)
    {
        file_put_contents( $this->dev . '/src/config.yaml',
            "mysql:\n  servers:\n    prova:\n      address: \"db.example.invalid\"\n      port: \"3307\"\n" .
            "      username: \"utente\"\n      db: \"db_yaml\"\n  profiles:\n    DEV:\n      servers:\n        - \"prova\"\n"
        );
        file_put_contents( $this->dev . '/src/config.json', json_encode( array( 'mysql' => array( 'servers' => array( 'prova' => array( 'db' => 'db_json' ) ) ) ) ) );
        file_put_contents( $this->dev . '/src/shadow.json', json_encode( array( 'mysql' => array( 'servers' => array( 'prova' => array( 'password' => 'Segreta123' ) ) ) ) ) );

        list( $rc, $out ) = $this->backup( 'DEV' );
        $I->assertEquals( 0, $rc, $out );
        $I->assertCount( 1, glob( $this->base . '/backups/backup.db.db_json.*.sql.gz' ), $out );

        $chiamate = file( $this->base . '/chiamate.txt', FILE_IGNORE_NEW_LINES );
        list( $argomenti, $ambiente ) = explode( ' PWD=', $chiamate[0] );
        $I->assertStringContainsString( '-h db.example.invalid -P 3307 -u utente', $argomenti );
        $I->assertStringNotContainsString( 'Segreta123', $argomenti );
        $I->assertEquals( 'Segreta123', $ambiente );
    }

    // un deploy senza database non è un errore: il dump si salta
    public function senzaDatabase(UnitTester $I)
    {
        file_put_contents( $this->dev . '/src/config.yaml', "site:\n  name: \"prova\"\n" );

        list( $rc, $out ) = $this->backup( 'DEV' );
        $I->assertEquals( 0, $rc, $out );
        $I->assertStringContainsString( 'nessuno configurato, dump saltato', $out );
        $I->assertFileNotExists( $this->base . '/chiamate.txt' );
    }

    // server dichiarati ma nessun profilo per lo stato richiesto: errore
    public function profiloMancante(UnitTester $I)
    {
        file_put_contents( $this->dev . '/src/config.yaml',
            "mysql:\n  servers:\n    prova:\n      db: \"db_yaml\"\n  profiles:\n    DEV:\n      servers:\n        - \"prova\"\n"
        );

        list( $rc, $out ) = $this->backup( 'PROD' );
        $I->assertEquals( 1, $rc, $out );
        $I->assertStringContainsString( 'nessun server dichiarato in mysql.profiles.PROD', $out );
    }

}
