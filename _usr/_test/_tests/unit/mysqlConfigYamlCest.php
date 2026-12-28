<?php

/**
 * test della lettura di src/config.yaml in _mysql.install.sh, _mysql.upgrade.sh e _mysql.import.sh
 *
 * scritto il 28/12/2026: i tre script leggono la configurazione con la stessa funzione carica(), che senza
 * l'estensione yaml di PHP saltava il .yaml in silenzio, e un deploy configurato in YAML si fermava con
 * "nessun server dichiarato", che non dice la causa ( successo installando un deploy di prova su PHP 8.3 );
 * ogni script si lancia su un deploy temporaneo configurato solo in YAML, con un php finto in PATH che chiama
 * quello vero con yaml_parse_file() disattivata, cosi' il test non dipende dai moduli della macchina
 *
 * - senza l'estensione ciascuno dei tre si ferma dicendo che manca l'estensione yaml, e non che manca il server;
 * - con un src/config.json e niente .yaml l'estensione non serve, e lo script va oltre la configurazione
 *
 */

class mysqlConfigYamlCest
{

    // radice del deploy temporaneo, sua document root e cartella dei binari finti
    private $base;
    private $dev;
    private $bin;

    // settaggi pre test
    public function _before(UnitTester $I)
    {

        $this->base = sys_get_temp_dir() . '/glisweb-test-mysql-yaml-' . getmypid();
        $this->dev = $this->base . '/dev';
        $this->bin = $this->base . '/bin';
        exec( 'rm -rf ' . escapeshellarg( $this->base ) );

        $radice = realpath( __DIR__ . '/../../../..' );
        mkdir( $this->dev . '/_src/_sh', 0777, true );
        mkdir( $this->dev . '/_src/_lib', 0777, true );
        mkdir( $this->dev . '/src', 0777, true );
        mkdir( $this->dev . '/usr/database/prova', 0777, true );
        mkdir( $this->bin, 0777, true );
        foreach( array( 'install', 'upgrade', 'import' ) as $s ) {
            copy( $radice . '/_src/_sh/_mysql.' . $s . '.sh', $this->dev . '/_src/_sh/_mysql.' . $s . '.sh' );
        }
        copy( $radice . '/_src/_lib/_mysql.tools.php', $this->dev . '/_src/_lib/_mysql.tools.php' );
        file_put_contents( $this->dev . '/usr/database/prova/mysql.data.sql', "-- livello di patch: 202612010000\n" );

        // configurazione solo in YAML, scritta a mano perche' qui l'estensione puo' mancare
        file_put_contents( $this->dev . '/src/config.yaml',
            "mysql:\n  servers:\n    prova:\n      address: \"db.example.invalid\"\n      username: \"utente\"\n      db: \"prova\"\n" .
            "  profiles:\n    DEV:\n      servers:\n        - \"prova\"\n"
        );

        // php finto: quello vero, senza yaml_parse_file()
        file_put_contents( $this->bin . '/php',
            "#!/bin/bash\n" .
            "exec " . escapeshellarg( PHP_BINARY ) . " -d disable_functions=yaml_parse_file \"\$@\"\n"
        );
        chmod( $this->bin . '/php', 0755 );

        // mysql finto: non deve servire, ma se lo script arriva fin li' non tocca niente
        file_put_contents( $this->bin . '/mysql', "#!/bin/bash\nexit 1\n" );
        chmod( $this->bin . '/mysql', 0755 );

    }

    // pulizia post test
    public function _after(UnitTester $I)
    {
        exec( 'rm -rf ' . escapeshellarg( $this->base ) );
    }

    // lancia uno dei tre script con gli argomenti dati, e restituisce l'output e il codice di uscita
    private function lancia( $script, $argomenti )
    {
        exec( 'printf "" | TERM=dumb PATH=' . escapeshellarg( $this->bin ) . ':$PATH bash ' .
            escapeshellarg( $this->dev . '/_src/_sh/_mysql.' . $script . '.sh' ) . ' ' . implode( ' ', array_map( 'escapeshellarg', $argomenti ) ) . ' 2>&1', $out, $rc );
        return array( implode( "\n", $out ), $rc );
    }

    // gli argomenti con cui ciascuno script arriva a leggere la configurazione
    private function argomenti( $script )
    {
        $argomenti = array(
            'install'   => array( 'DEV', '--admin-conf', $this->base . '/manca.cnf', '--si' ),
            'upgrade'   => array( 'DEV' ),
            'import'    => array( 'DEV', 'prova' )
        );
        return $argomenti[ $script ];
    }

    // senza l'estensione yaml i tre script dicono la causa, non "nessun server"
    public function senzaEstensione(UnitTester $I)
    {
        foreach( array( 'install', 'upgrade', 'import' ) as $s ) {
            list( $out, $rc ) = $this->lancia( $s, $this->argomenti( $s ) );
            $I->assertNotEquals( 0, $rc, $s . ': ' . $out );
            $I->assertStringContainsString( "c'e' src/config.yaml ma PHP non ha l'estensione yaml per leggerlo", $out, $s );
            $I->assertStringNotContainsString( 'nessun server dichiarato', $out, $s );
        }
    }

    // con la configurazione in JSON l'estensione non serve, e la lettura va oltre
    public function soloJson(UnitTester $I)
    {
        unlink( $this->dev . '/src/config.yaml' );
        file_put_contents( $this->dev . '/src/config.json', json_encode( array( 'mysql' => array(
            'servers' => array( 'prova' => array( 'address' => 'db.example.invalid', 'username' => 'utente', 'db' => 'prova' ) ),
            'profiles' => array( 'DEV' => array( 'servers' => array( 'prova' ) ) )
        ) ) ) );
        foreach( array( 'install', 'upgrade', 'import' ) as $s ) {
            list( $out, $rc ) = $this->lancia( $s, $this->argomenti( $s ) );
            $I->assertStringNotContainsString( 'estensione yaml', $out, $s );
            $I->assertStringNotContainsString( 'nessun server dichiarato', $out, $s );
        }
    }

}
