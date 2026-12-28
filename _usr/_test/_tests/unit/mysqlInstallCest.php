<?php

/**
 * test di _src/_sh/_mysql.install.sh
 *
 * scritto il 02/12/2026, quando lo script è arrivato su latest riscritto da zero; lo si lancia su un deploy
 * temporaneo con un mysql finto in PATH, che alla domanda su cosa c'è già risponde coi file db e utente
 * ( senza, database e utente non ci sono ) e annota argomenti, file di opzioni e SQL ricevuto, e con un
 * _mysql.upgrade.sh finto che annota gli argomenti
 *
 * - da zero crea database ( utf8 utf8_general_ci ), utente @'localhost' e GRANT, poi chiama le patch con
 *   stato, server e --si, e nessuna password sta negli argomenti;
 * - con --host l'utente nasce su quell'host;
 * - database e utente esistenti si saltano, e la password non si tocca;
 * - un file di opzioni senza utente vuol dire root;
 * - senza file di opzioni l'amministratore si chiede, e finisce in un file temporaneo 600 che poi sparisce;
 * - senza --si e senza un si non si crea niente
 *
 */

class mysqlInstallCest
{

    // radice del deploy temporaneo, sua document root e cartella dei binari finti
    private $base;
    private $dev;
    private $bin;

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        $this->base = sys_get_temp_dir() . '/glisweb-test-mysql-install-' . getmypid();
        $this->dev = $this->base . '/dev';
        $this->bin = $this->base . '/bin';
        exec( 'rm -rf ' . escapeshellarg( $this->base ) );
        $radice = realpath( __DIR__ . '/../../../..' );

        mkdir( $this->dev . '/_src/_sh', 0777, true );
        mkdir( $this->dev . '/src', 0777, true );
        mkdir( $this->bin, 0777, true );
        copy( $radice . '/_src/_sh/_mysql.install.sh', $this->dev . '/_src/_sh/_mysql.install.sh' );

        file_put_contents( $this->dev . '/src/config.json', json_encode( array( 'mysql' => array(
            'servers' => array( 'prova' => array( 'address' => 'db.example.invalid', 'port' => '3306', 'username' => 'utente', 'db' => 'prova' ) ),
            'profiles' => array( 'DEV' => array( 'servers' => array( 'prova' ) ) )
        ) ) ) );
        file_put_contents( $this->dev . '/src/shadow.json', json_encode( array( 'mysql' => array(
            'servers' => array( 'prova' => array( 'password' => "Seg'reta123" ) )
        ) ) ) );

        // file di opzioni dell'amministratore, senza utente
        file_put_contents( $this->base . '/admin.cnf', "[client]\npassword=AdminSegreta\n" );

        // mysql finto: con -e risponde con lo stato, altrimenti annota l'SQL; annota sempre argomenti e file di opzioni
        $b = escapeshellarg( $this->base );
        file_put_contents( $this->bin . '/mysql',
            "#!/bin/bash\n" .
            "echo \"\$*\" >> $b/argomenti.txt\n" .
            "F=\"\${1#--defaults-extra-file=}\"\n" .
            "[ -f \"\$F\" ] && { stat -c %a \"\$F\" >> $b/opzioni.txt; cat \"\$F\" >> $b/opzioni.txt; }\n" .
            "if [[ \" \$* \" == *\" -e \"* ]]; then\n" .
            "    D=0; C=-; U=0\n" .
            "    [ -f $b/db ] && { D=1; C=\$( cat $b/db ); }\n" .
            "    [ -f $b/utente ] && U=1\n" .
            "    echo \"\$D\t\$C\t\$U\"; exit 0\n" .
            "fi\n" .
            "cat >> $b/sql.txt\n"
        );
        chmod( $this->bin . '/mysql', 0755 );

        // _mysql.upgrade.sh finto: annota gli argomenti
        file_put_contents( $this->dev . '/_src/_sh/_mysql.upgrade.sh',
            "#!/bin/bash\n" .
            "echo \"\$*\" >> $b/upgrade.txt\n"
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
            escapeshellarg( $this->dev . '/_src/_sh/_mysql.install.sh' ) . ' ' . implode( ' ', array_map( 'escapeshellarg', $argomenti ) ) . ' 2>&1', $out, $rc );
        return array( implode( "\n", $out ), $rc );
    }

    // legge un file annotato dai finti, vuoto se non c'è
    private function annotato( $nome )
    {
        return ( file_exists( $this->base . '/' . $nome ) ) ? file_get_contents( $this->base . '/' . $nome ) : '';
    }

    // da zero: database, utente @'localhost', GRANT e patch, senza password negli argomenti
    public function installazione(UnitTester $I)
    {
        list( $out, $rc ) = $this->lancia( array( 'DEV', '--admin-conf', $this->base . '/admin.cnf', '--si' ) );
        $I->assertEquals( 0, $rc, $out );
        $I->assertStringEndsWith( 'fine', $out );

        $sql = $this->annotato( 'sql.txt' );
        $I->assertStringContainsString( 'CREATE DATABASE IF NOT EXISTS `prova` CHARACTER SET utf8 COLLATE utf8_general_ci;', $sql );
        $I->assertStringContainsString( "CREATE USER IF NOT EXISTS 'utente'@'localhost' IDENTIFIED BY 'Seg\\'reta123';", $sql );
        $I->assertStringContainsString( "GRANT ALL PRIVILEGES ON `prova`.* TO 'utente'@'localhost';", $sql );

        $argomenti = $this->annotato( 'argomenti.txt' );
        $I->assertStringContainsString( '--defaults-extra-file=' . $this->base . '/admin.cnf -u root -h db.example.invalid -P 3306', $argomenti );
        $I->assertStringNotContainsString( 'reta123', $argomenti );
        $I->assertStringNotContainsString( 'AdminSegreta', $argomenti );
        $I->assertStringNotContainsString( 'reta123', $out );

        $I->assertEquals( 'DEV --server prova --si', trim( $this->annotato( 'upgrade.txt' ) ) );
    }

    // con --host l'utente nasce su quell'host
    public function host(UnitTester $I)
    {
        list( $out, $rc ) = $this->lancia( array( 'DEV', '--admin-conf', $this->base . '/admin.cnf', '--host', '10.0.0.%', '--si' ) );
        $I->assertEquals( 0, $rc, $out );
        $I->assertStringContainsString( "'utente'@'10.0.0.%'", $this->annotato( 'sql.txt' ) );
        $I->assertStringNotContainsString( "@'localhost'", $this->annotato( 'sql.txt' ) );
    }

    // database e utente che ci sono già: si saltano e la password non si tocca, il GRANT si ripete
    public function idempotenza(UnitTester $I)
    {
        file_put_contents( $this->base . '/db', 'utf8_general_ci' );
        touch( $this->base . '/utente' );
        list( $out, $rc ) = $this->lancia( array( 'DEV', '--admin-conf', $this->base . '/admin.cnf', '--si' ) );
        $I->assertEquals( 0, $rc, $out );
        $I->assertStringContainsString( "prova c'e' gia'", $out );
        $I->assertStringContainsString( "non tocco la password", $out );
        $I->assertStringNotContainsString( 'le patch dichiarano', $out );

        $sql = $this->annotato( 'sql.txt' );
        $I->assertStringNotContainsString( 'CREATE', $sql );
        $I->assertStringNotContainsString( 'IDENTIFIED', $sql );
        $I->assertStringContainsString( 'GRANT ALL PRIVILEGES', $sql );
        $I->assertFileExists( $this->base . '/upgrade.txt' );
    }

    // un database esistente con un'altra collation si segnala e non si cambia
    public function collationDiversa(UnitTester $I)
    {
        file_put_contents( $this->base . '/db', 'utf8mb4_general_ci' );
        list( $out, $rc ) = $this->lancia( array( 'DEV', '--admin-conf', $this->base . '/admin.cnf', '--si' ) );
        $I->assertEquals( 0, $rc, $out );
        $I->assertStringContainsString( "il database e' utf8mb4_general_ci: non lo cambio", $out );
        $I->assertStringNotContainsString( 'CREATE DATABASE', $this->annotato( 'sql.txt' ) );
    }

    // senza file di opzioni l'amministratore si chiede, va in un file 600 e il file sparisce
    public function amministratoreChiesto(UnitTester $I)
    {
        list( $out, $rc ) = $this->lancia( array( 'DEV', '--admin-conf', $this->base . '/manca.cnf', '--si' ), "admin\nAdminSegreta\n" );
        $I->assertEquals( 0, $rc, $out );
        $I->assertStringContainsString( 'amministratore chiesto a mano', $out );
        $I->assertStringNotContainsString( 'AdminSegreta', $out );

        $opzioni = $this->annotato( 'opzioni.txt' );
        $I->assertStringStartsWith( "600\n[client]\nuser=admin\npassword=AdminSegreta\n", $opzioni );

        $argomenti = $this->annotato( 'argomenti.txt' );
        $I->assertStringNotContainsString( 'AdminSegreta', $argomenti );
        $I->assertStringNotContainsString( '-u root', $argomenti );
        preg_match( '/--defaults-extra-file=(\S+)/', $argomenti, $m );
        $I->assertFalse( file_exists( $m[1] ) );
    }

    // senza --si e senza un si non si crea niente
    public function conferma(UnitTester $I)
    {
        list( $out, $rc ) = $this->lancia( array( 'DEV', '--admin-conf', $this->base . '/admin.cnf' ), "no\n" );
        $I->assertEquals( 1, $rc );
        $I->assertStringContainsString( 'non creo niente', $out );
        $I->assertFalse( file_exists( $this->base . '/sql.txt' ) );
        $I->assertFalse( file_exists( $this->base . '/upgrade.txt' ) );
    }

}
