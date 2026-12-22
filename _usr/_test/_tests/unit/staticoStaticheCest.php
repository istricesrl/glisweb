<?php

    /**
     * test statico delle viste statiche del canone
     *
     * la forma della famiglia ( decisione di Fabio del 12/11/2026, schema canonico punto 6 righe 251-255 ): una
     * <t>_view_static di _080000999999.static.sql e' la sua <t>_view di _090000999999.views.sql colonna per colonna, e
     * sta nel canone solo con la sua corte di task ( popolazione, pulizia, svuotamento ), perche' getStaticViewExtension()
     * la legge appena esiste; il 11/11/2026 documenti_view_static, nata senza corte, ha svuotato gli elenchi dei
     * documenti di polmasi PROD
     *
     * il test legge i sorgenti e non li esegue
     *
     */

    class staticoStaticheCest {

        // statiche ancora senza corte in latest: l'elenco si accorcia, non si allunga ( TODO di glisdev, corti delle statiche )
        private $senzaCorte = array( 'offerte', 'todo' );

        // le statiche attive del file base, senza le CREATE commentate
        private function statiche() {

            $sql = file_get_contents( DIR_BASE . '_usr/_database/_patch/_080000999999.static.sql' );

            preg_match_all( '/^CREATE TABLE IF NOT EXISTS `([a-z0-9_]+)_view_static` \((.*?)\n\) ENGINE/ms', $sql, $m, PREG_SET_ORDER );

            $r = array();
            foreach( $m as $s ) {
                preg_match_all( '/^\s*`([a-z0-9_]+)`\s/m', $s[2], $c );
                $r[ $s[1] ] = $c[1];
            }

            return $r;

        }

        // ogni statica ha popolazione, pulizia e svuotamento, nel nucleo o in un modulo
        public function staticheConCorte( UnitTester $I ) {

            $statiche = $this->statiche();
            $I->assertNotEmpty( $statiche, 'nessuna statica trovata nel 080: il test non prova niente' );

            $senza = array();
            foreach( array_keys( $statiche ) as $t ) {
                foreach( array( 'popolazione', 'pulizia', 'svuotamento' ) as $task ) {
                    $file = array_merge(
                        (array) glob( DIR_BASE . '_src/_api/_task/_' . $t . '.view.static.' . $task . '.php' ),
                        (array) glob( DIR_BASE . '_mod/*/_src/_api/_task/_' . $t . '.view.static.' . $task . '.php' )
                    );
                    if( empty( $file ) && ! in_array( $t, $this->senzaCorte ) ) {
                        $senza[] = $t . '.view.static.' . $task;
                    }
                }
            }

            $I->assertEmpty( $senza, 'statiche senza la loro corte di task: ' . implode( ', ', $senza ) );

        }

        // una statica che ha avuto la sua corte esce dall'elenco delle eccezioni; contano il nucleo e i moduli nuovi
        // ( prefisso di due lettere ), perche' l'elenco e' quello di latest: la corte di offerte che sta nel modulo legacy
        // _0400.documenti, che latest non ha, non la toglie dalle eccezioni ( fino al 27/11/2026 il test falliva qui )
        public function eccezioniAncoraSenzaCorte( UnitTester $I ) {

            foreach( $this->senzaCorte as $t ) {
                $I->assertEmpty(
                    glob( DIR_BASE . '{_src,_mod/_[A-Z][A-Z]*/_src}/_api/_task/_' . $t . '.view.static.popolazione.php', GLOB_BRACE ),
                    $t . '_view_static ha il task di popolazione: va tolta da $senzaCorte'
                );
            }

        }

        // statiche lette dai moduli di una classe di righe, e la KEY del filtro di classe ( Fabio, 12/11/2026: una classe
        // di righe si filtra, non si materializza )
        private $filtroDiClasse = array( 'documenti' => 'tipologia_data' );

        // la statica di una tabella base filtrata per classe ha la KEY che comincia con la colonna di classe
        public function staticheConKeyDiClasse( UnitTester $I ) {

            $sql = file_get_contents( DIR_BASE . '_usr/_database/_patch/_080000999999.static.sql' );

            foreach( $this->filtroDiClasse as $t => $key ) {
                $I->assertMatchesRegularExpression(
                    '/^CREATE TABLE IF NOT EXISTS `' . $t . '_view_static` \(.*?^\s*KEY `' . $key . '` \(`id_tipologia`[^\n]*\n.*?\) ENGINE/ms',
                    $sql,
                    $t . '_view_static senza la KEY ' . $key . ' sulla colonna di classe'
                );
            }

        }

        // la statica ha le stesse colonne della sua vista, senza colonne proprie
        public function staticheUgualiAllaVista( UnitTester $I ) {

            $viste = file_get_contents( DIR_BASE . '_usr/_database/_patch/_090000999999.views.sql' );

            $diverse = array();
            foreach( $this->statiche() as $t => $colonne ) {

                // la vista, fino alla vista successiva ( un punto e virgola puo' stare dentro un separatore o un commento )
                $I->assertMatchesRegularExpression( '/CREATE OR REPLACE VIEW `' . $t . '_view` AS/', $viste, 'manca ' . $t . '_view nel 090' );
                $da = strpos( $viste, 'CREATE OR REPLACE VIEW `' . $t . '_view` AS' );
                $a = strpos( $viste, 'CREATE OR REPLACE VIEW', $da + 1 );
                $vista = ( $a === false ) ? substr( $viste, $da ) : substr( $viste, $da, $a - $da );
                $vista = preg_replace( '/--[^\n]*/', '', $vista );

                // le colonne della vista sono gli alias, o il nome della colonna se non c'e' alias
                foreach( $colonne as $col ) {
                    if( ! preg_match( '/(\bAS\s+`?' . $col . '`?|[.`]' . $col . '`?)\s*(,|\bFROM\b)/i', $vista ) ) {
                        $diverse[] = $t . '_view_static.' . $col;
                    }
                }

            }

            $I->assertEmpty( $diverse, 'colonne della statica che la vista non espone: ' . implode( ', ', $diverse ) );

        }

        // ogni correlata passata a syncStaticView() dai task di popolazione ha davvero la colonna che la lega alla
        // statica: quella esplicita ( 'tabella' => 'colonna' ) o quella dedotta ( id_<t> ); il 22/12/2026 il task
        // dei documenti cercava pagamenti.id_documenti e relazioni_documenti.id_documenti, e su polmasi ogni giro
        // finiva in errore 1054
        public function correlateConLaLoroChiave( UnitTester $I ) {

            $tabelle = file_get_contents( DIR_BASE . '_usr/_database/_patch/_010000999999.tables.sql' );

            $file = array_merge(
                (array) glob( DIR_BASE . '_src/_api/_task/_*.view.static.popolazione.php' ),
                (array) glob( DIR_BASE . '_mod/*/_src/_api/_task/_*.view.static.popolazione.php' )
            );

            $chiamate = 0;
            $sbagliate = array();
            foreach( $file as $f ) {

                preg_match_all( '/syncStaticView\(\s*[^,]+,\s*\'([a-z0-9_]+)\'\s*,\s*[^,]+,\s*array\(([^)]*)\)/', file_get_contents( $f ), $m, PREG_SET_ORDER );

                foreach( $m as $c ) {

                    $chiamate++;

                    preg_match_all( '/\'([a-z0-9_]+)\'(?:\s*=>\s*\'([a-z0-9_]+)\')?/', $c[2], $r, PREG_SET_ORDER );

                    foreach( $r as $e ) {
                        $colonna = ( ! empty( $e[2] ) ) ? $e[2] : 'id_' . $c[1];
                        if( ! preg_match( '/^CREATE TABLE IF NOT EXISTS `' . $e[1] . '` \(.*?^\s*`' . $colonna . '`\s.*?\) ENGINE/ms', $tabelle ) ) {
                            $sbagliate[] = basename( $f ) . ': ' . $e[1] . '.' . $colonna;
                        }
                    }

                }

            }

            $I->assertGreaterThan( 0, $chiamate, 'nessuna chiamata a syncStaticView() con correlate trovata: il test non prova niente' );
            $I->assertEmpty( $sbagliate, 'correlate senza la colonna che syncStaticView() cerca: ' . implode( ', ', $sbagliate ) );

        }

    }
