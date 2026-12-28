<?php

    /**
     * test degli stadi di deploy
     *
     * dal 09/12/2026 lo stadio di produzione si chiama prod ( gh#450 ); stable resta come alias deprecato finche' le
     * cartelle stable/ dei deploy non sono rinominate: _deploy.run.sh deve dare il profilo PROD a tutti e due, e
     * _gw.upgrade.sh deve rifiutarsi di aggiornare il framework in tutti e due
     *
     * il primo test esegue con bash il solo blocco che sceglie il profilo, il secondo legge il sorgente
     *
     */

    class deployStadiCest {

        // il profilo del database dallo stadio: prod e stable sono PROD, test e' TEST, uno stadio ignoto non ne ha
        public function profiloDalloStadio( UnitTester $I ) {

            $codice = file_get_contents( DIR_BASE . '_src/_sh/_deploy.run.sh' );

            $I->assertMatchesRegularExpression( '/^(\s*if \[ -z "\$DST_PROFILE" \]; then\n.*?\n\s*fi)$/ms', $codice, '_deploy.run.sh non ha il blocco del profilo' );
            preg_match( '/^(\s*if \[ -z "\$DST_PROFILE" \]; then\n.*?\n\s*fi)$/ms', $codice, $blocco );

            $attesi = array( 'prod' => 'PROD', 'stable' => 'PROD', 'test' => 'TEST', 'altro' => '' );

            foreach( $attesi as $stadio => $profilo ) {
                $uscita = shell_exec( 'DST_STAGE=' . escapeshellarg( $stadio ) . ' DST_PROFILE= bash -c ' . escapeshellarg( $blocco[1] . PHP_EOL . 'echo "$DST_PROFILE"' ) );
                $I->assertEquals( $profilo, trim( (string) $uscita ), 'lo stadio ' . $stadio . ' da\' il profilo ' . trim( (string) $uscita ) );
            }

        }

        // il framework non si aggiorna nella cartella prod/ ( ne' in stable/ ) di un deploy che ha dev/
        public function upgradeRifiutaProdEStable( UnitTester $I ) {

            $codice = file_get_contents( DIR_BASE . '_src/_sh/_gw.upgrade.sh' );

            $I->assertStringContainsString( '"$STADIO" = "prod"', $codice, '_gw.upgrade.sh aggiorna il framework in prod/' );
            $I->assertStringContainsString( '"$STADIO" = "stable"', $codice, '_gw.upgrade.sh aggiorna il framework in stable/' );

        }

    }
