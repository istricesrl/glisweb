<?php

/**
 * test della guardia delle patch su MySQL 8.4 ( _src/_sh/_patch.mysql.guardia.sh )
 *
 * la guardia rifiuta un commit che aggiunge o modifica una patch datata che sul banco MySQL 8.4 non passa,
 * a meno che il messaggio dichiari "Senza-mysql: <motivo>"; qui la si prova su un repository git temporaneo,
 * mettendo in stage file diversi e controllandone l'exit code, senza toccare il repository vero
 *
 * le prove che applicano davvero una patch vogliono il banco ( /opt/mysql84, solo su web03 ) e si saltano
 * dove non c'e'; usano un riferimento minimo, la sola tabella __patch__ a un livello del 2099, cosi' la
 * catena e' la sola patch di prova e il giro dura qualche secondo
 *
 */

class patchMysqlGuardiaCest
{

    // repository temporaneo
    private $repo;

    // riferimento minimo
    private $riferimento;

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        $this->repo = sys_get_temp_dir() . '/glisweb-test-guardia-mysql-' . getmypid();
        $this->riferimento = $this->repo . '-riferimento';
        exec( 'rm -rf ' . escapeshellarg( $this->repo ) . ' ' . escapeshellarg( $this->riferimento ) );
        mkdir( $this->repo );
        mkdir( $this->riferimento );
        exec( 'git -C ' . escapeshellarg( $this->repo ) . ' init -q' );
        file_put_contents( $this->riferimento . '/schema.sql',
            'CREATE TABLE `__patch__` ( `id` char(12) NOT NULL, `patch` mediumtext, `timestamp_esecuzione` int DEFAULT NULL, `note_esecuzione` text, PRIMARY KEY (`id`) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;' . PHP_EOL );
        file_put_contents( $this->riferimento . '/patch.sql',
            "INSERT INTO `__patch__` VALUES ( '209912310000', 'riferimento di prova', 0, NULL );" . PHP_EOL );
    }

    // pulizia post test
    public function _after(UnitTester $I)
    {
        exec( 'rm -rf ' . escapeshellarg( $this->repo ) . ' ' . escapeshellarg( $this->riferimento ) );
    }

    // mette in stage i file indicati ( percorso => contenuto ) e lancia la guardia col messaggio e il banco dati, restituendo l'exit code
    private function guardia( $files, $messaggio, $banco = '/opt/mysql84' )
    {
        foreach( $files as $file => $contenuto ) {
            @mkdir( dirname( $this->repo . '/' . $file ), 0777, true );
            file_put_contents( $this->repo . '/' . $file, $contenuto );
            exec( 'git -C ' . escapeshellarg( $this->repo ) . ' add ' . escapeshellarg( $file ) );
        }
        file_put_contents( $this->repo . '/.msg', $messaggio );
        $guardia = realpath( __DIR__ . '/../../../../_src/_sh/_patch.mysql.guardia.sh' );
        exec( 'cd ' . escapeshellarg( $this->repo )
            . ' && GUARDIA_MYSQL_BANCO=' . escapeshellarg( $banco )
            . ' GUARDIA_MYSQL_RIFERIMENTO=' . escapeshellarg( $this->riferimento )
            . ' bash ' . escapeshellarg( $guardia ) . ' --staged .msg 2> /dev/null', $out, $rc );
        return $rc;
    }

    // una patch datata, un blocco per istruzione come nel canone, coi blocchi dal 209912312350 in su
    private function patch( $sql )
    {
        $p = '--' . PHP_EOL . '-- PATCH' . PHP_EOL . '--' . PHP_EOL . PHP_EOL;
        foreach( (array) $sql as $i => $q ) {
            $p .= '-- | ' . ( 209912312350 + $i ) . PHP_EOL . PHP_EOL . $q . PHP_EOL . PHP_EOL;
        }
        return array( '_usr/_database/_patch/_209912312350.prova.sql' => $p . '-- | FINE FILE' . PHP_EOL );
    }

    // il banco serve: senza, la prova si salta
    private function banco(UnitTester $I)
    {
        exec( 'mysql -h127.0.0.1 -P3385 -uroot -e "SELECT 1" 2> /dev/null', $out, $rc );
        if( ! file_exists( '/opt/mysql84/my-azure.cnf' ) || $rc != 0 ) {
            $I->markTestSkipped( 'banco MySQL 8.4 assente o spento' );
        }
    }

    // nessuna patch nel commit -> accettato senza guardare il banco
    public function nientePatch(UnitTester $I)
    {
        $I->assertEquals( 0, $this->guardia( array( '_usr/_docs/_read/219.file.database.md' => 'x' ), 'prova' ) );
    }

    // file base dello schema: non sono patch datate -> accettato
    public function fileBase(UnitTester $I)
    {
        $I->assertEquals( 0, $this->guardia( array( '_usr/_database/_patch/_010000999999.tables.sql' => 'x' ), 'prova' ) );
    }

    // deroga dichiarata -> accettato
    public function derogaDichiarata(UnitTester $I)
    {
        $I->assertEquals( 0, $this->guardia( $this->patch( 'ALTER TABLE `nessuna` ADD COLUMN x int;' ), "prova\n\nSenza-mysql: il ramo del traduttore arriva col commit dopo" ) );
    }

    // macchina senza banco -> accettato con avviso
    public function senzaBanco(UnitTester $I)
    {
        $I->assertEquals( 0, $this->guardia( $this->patch( 'ALTER TABLE `nessuna` ADD COLUMN x int;' ), 'prova', $this->repo . '/banco-inesistente' ) );
    }

    // patch che su MySQL passa -> accettato
    public function patchValida(UnitTester $I)
    {
        $this->banco( $I );
        $I->assertEquals( 0, $this->guardia( $this->patch( array( 'CREATE TABLE IF NOT EXISTS `prova_guardia` ( `id` int NOT NULL, PRIMARY KEY (`id`) );', 'ALTER TABLE `prova_guardia` ADD COLUMN IF NOT EXISTS `nome` char(32) DEFAULT NULL;' ) ), 'prova' ) );
    }

    // riferimento fatto con un dump MariaDB recente, con la riga sandbox in testa -> caricato e accettato
    public function rigaSandbox(UnitTester $I)
    {
        $this->banco( $I );
        file_put_contents( $this->riferimento . '/schema.sql', '/*M!999999\\- enable the sandbox mode */ ' . PHP_EOL . file_get_contents( $this->riferimento . '/schema.sql' ) );
        file_put_contents( $this->riferimento . '/patch.sql', '/*M!999999\\- enable the sandbox mode */' . PHP_EOL . file_get_contents( $this->riferimento . '/patch.sql' ) );
        $I->assertEquals( 0, $this->guardia( $this->patch( 'CREATE TABLE IF NOT EXISTS `prova_guardia` ( `id` int NOT NULL, PRIMARY KEY (`id`) );' ), 'prova' ) );
    }

    // patch che su MySQL non passa -> rifiutato
    public function patchRotta(UnitTester $I)
    {
        $this->banco( $I );
        $I->assertEquals( 1, $this->guardia( $this->patch( 'ALTER TABLE `tabella_inesistente_guardia` ADD COLUMN `x` int;' ), 'prova' ) );
    }

    // deroga senza motivo -> la guardia guarda il banco, e la patch rotta e' rifiutata
    public function derogaVuota(UnitTester $I)
    {
        $this->banco( $I );
        $I->assertEquals( 1, $this->guardia( $this->patch( 'ALTER TABLE `tabella_inesistente_guardia` ADD COLUMN `x` int;' ), "prova\n\nSenza-mysql:" ) );
    }

}
