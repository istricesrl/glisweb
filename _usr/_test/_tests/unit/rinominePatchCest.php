<?php

    /**
     * test della guardia sulle rinomine di _src/_sh/_mysql.upgrade.sh
     *
     * una patch che rinomina o toglie una tabella o una colonna passa senza errori anche se il codice usa ancora il
     * nome vecchio; mysqlPatchVanishing() elenca i nomi che spariscono e mysqlPatchVanishingCited() cerca chi li cita
     *
     * il test legge le patch vere con mysqlPatchRead(), costruisce qualche caso a mano e non tocca nessun database
     *
     */

    class rinominePatchCest {

        // la libreria delle patch, che si include senza il bootstrap
        public function _before( UnitTester $I ) {

            require_once DIR_BASE . '_src/_lib/_mysql.tools.php';

        }

        // i nomi che spariscono, nella forma tabella o tabella.colonna
        private function nomi( $p ) {

            return array_map( function( $v ) { return $v['tabella'] . ( ( $v['colonna'] === NULL ) ? '' : '.' . $v['colonna'] ); }, mysqlPatchVanishing( $p ) );

        }

        // una patch finta, nella forma di mysqlPatchRead()
        private function patch( $id, $q ) {

            return array( 'file' => 'prova.sql', 'id' => $id, 'query' => $q );

        }

        // sulle patch datate vere si trovano le rinomine note, e non lo scambio delle statiche
        public function patchVere( UnitTester $I ) {

            $file = array_filter( mysqlPatchFiles( DIR_BASE ), function( $f ) { return preg_match( '/\/_?2\d{11}\.[^\/]+\.sql$/', $f ); } );
            $nomi = $this->nomi( mysqlPatchRead( array_values( $file ), '0' ) );

            foreach( array( 'template.ruolo', 'tipologie_immobili.se_industriale', 'taglie.circonferenza_testa_min', 'barcode_articoli' ) as $n ) {
                $I->assertContains( $n, $nomi, $n . ' non trovato fra i nomi che spariscono' );
            }

            foreach( $nomi as $n ) {
                $I->assertStringNotContainsString( '__', $n, 'un nome di appoggio non va segnalato' );
                $I->assertDoesNotMatchRegularExpression( '/_view_static/', $n, 'le statiche le ricrea il ricaricamento' );
            }

        }

        // le forme riconosciute, e i nomi che rinascono
        public function casiSintetici( UnitTester $I ) {

            $nomi = $this->nomi( array(
                $this->patch( '202701010001', 'ALTER TABLE `a` CHANGE `x` `y` int(11) DEFAULT NULL, DROP COLUMN z, DROP INDEX k, ADD KEY j (y)' ),
                $this->patch( '202701010002', 'ALTER TABLE b CHANGE `w` `w` int(11) NOT NULL' ),
                $this->patch( '202701010003', 'RENAME TABLE c TO c__vecchia, d TO c' ),
                $this->patch( '202701010004', 'DROP TABLE IF EXISTS e' ),
                $this->patch( '202701010005', 'ALTER TABLE f RENAME COLUMN p TO q' ),
                $this->patch( '202701010006', 'ALTER TABLE f ADD COLUMN p int(11) NULL' ),
                $this->patch( '202701010007', 'CREATE TABLE IF NOT EXISTS e ( id int(11) )' ),
                $this->patch( '202701010008', 'DROP TABLE g' )
            ) );

            $I->assertEquals( array( 'a.x', 'a.z', 'd', 'g' ), $nomi );

        }

        // la ricerca trova il nome fra apici e ignora commenti e parole sciolte
        public function citazioni( UnitTester $I ) {

            $b = sys_get_temp_dir() . '/rinomine.' . getmypid() . '/';
            @mkdir( $b . 'src/lib', 0700, true );
            @mkdir( $b . 'var', 0700, true );
            file_put_contents( $b . 'src/lib/si.php', "<?php\n\$q = 'SELECT x FROM prova_tabella WHERE `vecchia_colonna` = 1';\n" );
            file_put_contents( $b . 'src/lib/no.php', "<?php\n// prova_tabella.vecchia_colonna non si usa piu'\n\$t = 'la vecchia_colonna di prova_tabella';\n" );
            file_put_contents( $b . 'var/ignorato.php', "<?php\n\$q = 'SELECT `vecchia_colonna` FROM prova_tabella';\n" );

            $c = mysqlPatchVanishingCited( array( 'tabella' => 'prova_tabella', 'colonna' => 'vecchia_colonna' ), $b );
            $t = mysqlPatchVanishingCited( array( 'tabella' => 'prova_tabella', 'colonna' => NULL ), $b );

            foreach( array( 'src/lib/si.php', 'src/lib/no.php', 'var/ignorato.php' ) as $f ) { unlink( $b . $f ); }
            rmdir( $b . 'src/lib' ); rmdir( $b . 'src' ); rmdir( $b . 'var' ); rmdir( $b );

            $I->assertEquals( array( 'src/lib/si.php' ), $c );
            $I->assertContains( 'src/lib/si.php', $t );
            $I->assertNotContains( 'var/ignorato.php', $t );

        }

    }
