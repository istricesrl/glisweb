<?php

    /**
     * test dell'installazione del crontab
     *
     * _src/_sh/_crontab.install.sh scrive in /etc/cron.d/ la riga che chiama /api/cron ogni minuto: il 22/12/2026
     * web03 e' caduto per OOM con 56 curl di cron appesi, perche' la riga non aveva ne' un lock ne' un timeout e ogni
     * minuto ne partiva uno nuovo accanto a quelli bloccati; ora la riga passa per flock -n e curl -m 290
     *
     * i test eseguono con bash una copia dello script in cui /etc/cron.d/ punta a una cartella di lavoro, e senza il
     * clear iniziale
     *
     */

    class crontabInstallCest {

        // cartella di lavoro
        protected $dir;

        // crea la cartella di lavoro e la copia dello script
        public function _before( UnitTester $I ) {

            $this->dir = sys_get_temp_dir() . '/crontabInstallCest.' . getmypid();
            shell_exec( 'rm -rf ' . escapeshellarg( $this->dir ) );
            @mkdir( $this->dir . '/cron.d', 0700, true );
            $codice = file_get_contents( DIR_BASE . '_src/_sh/_crontab.install.sh' );
            $I->assertStringContainsString( '/etc/cron.d/', $codice, '_crontab.install.sh non scrive piu\' in /etc/cron.d/' );
            $codice = str_replace( '/etc/cron.d/', $this->dir . '/cron.d/', $codice );
            $codice = preg_replace( '/^clear$/m', '', $codice );
            file_put_contents( $this->dir . '/crontab.install.sh', $codice );

        }

        // toglie la cartella di lavoro
        public function _after( UnitTester $I ) {

            shell_exec( 'rm -rf ' . escapeshellarg( $this->dir ) );

        }

        // esegue la copia dello script
        protected function esegui( $azione, $protocollo, $host ) {

            return shell_exec( 'bash ' . escapeshellarg( $this->dir . '/crontab.install.sh' ) . ' ' . escapeshellarg( $azione ) . ' ' . escapeshellarg( $protocollo ) . ' ' . escapeshellarg( $host ) . ' 2>&1' );

        }

        // la riga installata ha il lock per host e il timeout
        public function installaConLockETimeout( UnitTester $I ) {

            $this->esegui( 'install', 'https', 'crm.eurosnodi.it' );

            $I->assertFileExists( $this->dir . '/cron.d/crmeurosnodiit' );
            $I->assertEquals(
                "* *     * * *   root    flock -n /run/lock/cron-crm-eurosnodi-it-api-cron.lock curl -s -m 290 'https://crm.eurosnodi.it/api/cron' > /dev/null" . PHP_EOL,
                file_get_contents( $this->dir . '/cron.d/crmeurosnodiit' )
            );

        }

        // remove toglie il file installato
        public function rimuove( UnitTester $I ) {

            $this->esegui( 'install', 'https', 'crm.eurosnodi.it' );
            $this->esegui( 'remove', 'https', 'crm.eurosnodi.it' );

            $I->assertFileDoesNotExist( $this->dir . '/cron.d/crmeurosnodiit' );

        }

    }
