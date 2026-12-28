<?php

class cacheUtilsCest
{

    // senza APCU il test del motore apcu non ha senso
    protected function saltaSenzaApcu(UnitTester $I)
    {
        if( ! function_exists( 'apcu_store' ) ) {
            $I->markTestSkipped( 'APCu non installato' );
        }
    }

    // settaggi pre test
    public function _before(UnitTester $I)
    {
    }

    // cacheEngine() -> sceglie un motore, rispetta quello forzato e ignora quello che non esiste
    public function cacheEngine(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheEngine.01.php');
        $I->seeInSource("bool(true)\nstring(4) \"disk\"\nbool(true)");
    }

    // cacheWrite() -> con il motore disco deve scrivere il file in var/spool/cache/
    public function cacheWrite(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheWrite.01.php');
        $I->seeInSource("bool(true)\nbool(true)");
    }

    // cacheRead() -> deve rileggere quello che ha scritto cacheWrite(), con ogni motore disponibile
    public function cacheRead(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheRead.01.php');
        $I->see('disk: OK');
        $I->dontSee('KO');
    }

    // cacheRead() -> l'albero delle pagine scritto da _330.pages.php deve essere in cache, con qualunque motore
    public function cacheReadAlberoPagine(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheRead.02.php');
        $I->see('bool(true)');
        $I->dontSee('bool(false)');
    }

    // cacheWrite() -> una ricostruzione dell'albero delle pagine con errori non deve scrivere la cache ( _330.pages.php )
    public function cacheWriteRicostruzioneFallita(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheWrite.02.php');
        $I->seeInSource("bool(true)\nbool(true)");
        $I->dontSee('bool(false)');
    }

    // _310.pages.php -> in ogni modulo una query fallita ( false ) deve finire in $cf['contents']['errors'], non passare per un elenco vuoto
    public function ricostruzioneQueryFallita(UnitTester $I)
    {
        foreach( glob( DIR_BASE . '_mod/*/_src/_config/_310.pages.php' ) as $f ) {
            $codice = file_get_contents( $f );
            preg_match_all( '/^\s*if\s*\(\s*is_array\s*\(\s*\$(pgs|art)\s*\)\s*\)/m', $codice, $usi );
            preg_match_all( '/if\( \$(pgs|art) === false \) \{\n\s*\$cf\[\'contents\'\]\[\'errors\'\]\[\] = /', $codice, $controlli );
            $I->assertEquals( count( $usi[0] ), count( $controlli[0] ), $f . ': query delle pagine senza controllo dell\'errore' );
        }
    }

    // cacheRead() -> con il motore apcu una chiave assente dall'APCU si cerca su disco, e la scrittura nell'APCU toglie la copia su disco
    public function cacheReadApcuDisco(UnitTester $I)
    {
        $this->saltaSenzaApcu($I);
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheRead.03.php');
        $I->seeInSource("string(18) \"TEST CONTENT DISCO\"\nbool(true)\nbool(false)");
    }

    // cacheWrite() -> con il motore memcache un dato che memcache rifiuta ( oltre il -I di memcached ) va su disco, cacheRead() lo ritrova e la scrittura dopo toglie la copia
    public function cacheWriteMemcacheDisco(UnitTester $I)
    {
        if( ! class_exists( 'Memcached' ) ) {
            $I->markTestSkipped( 'Memcached non installato' );
        }
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheWrite.03.php');
        if( strpos( $I->grabPageSource(), 'memcache non disponibile' ) !== false ) {
            $I->markTestSkipped( 'memcache non configurato su questo deploy' );
        }
        $I->seeInSource("bool(true)\nbool(true)\nbool(true)\nbool(true)\nbool(false)");
    }

    // cacheGetKeyAge() -> deve restituire il timestamp della scrittura
    public function cacheGetKeyAge(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheGetKeyAge.01.php');
        $I->see('bool(true)');
    }

    // cacheDelete() -> deve togliere la chiave
    public function cacheDelete(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheDelete.01.php');
        $I->seeInSource("bool(true)\nbool(true)\nbool(false)");
    }

    // cacheFlush() -> deve svuotare il sito corrente in tutti i motori, anche in quelli che la richiesta non usa
    public function cacheFlush(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheFlush.01.php');
        $I->seeInSource("bool(true)\nbool(false)\nbool(false)");
    }

    // cacheAdd() -> deve scrivere la chiave solo se non c'e'
    public function cacheAdd(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheAdd.01.php');
        $I->seeInSource("bool(true)\nbool(false)\nstring(5) \"PRIMO\"");
    }

    // cacheAdd() come lock -> mentre un'altra richiesta ricostruisce, chi trova la cache vecchia usa la copia e non ricostruisce
    public function cacheAddLockPagine(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheAdd.02.php');
        $I->seeInSource("bool(true)\nint(200)\nbool(true)");
    }

    // cacheLockOrphan() -> toglie il lock di un processo morto di questa macchina, non quello di un processo vivo né quello nel formato vecchio
    public function cacheLockOrphan(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cacheLockOrphan.01.php');
        $I->seeInSource("bool(true)\nbool(true)\nbool(false)\nbool(false)");
    }

    // cachePagesLockShutdown() -> una richiesta che ha il lock della ricostruzione e muore prima di _330.pages.php lo toglie
    public function cachePagesLockShutdown(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_cache.utils/_cachePagesLockShutdown.01.php');
        $I->seeInSource("bool(true)\nbool(true)");
    }

    // memcacheWriteIndex() -> memcacheWrite() accumula la voce dell'indice CACHE_INDEX, che si scrive una volta sola
    public function memcacheWriteIndex(UnitTester $I)
    {
        if( ! class_exists( 'Memcached' ) ) {
            $I->markTestSkipped( 'Memcached non installato' );
        }
        $I->amOnPage('/_usr/_examples/_lib/_memcache.tools/_memcacheWriteIndex.01.php');
        if( strpos( $I->grabPageSource(), 'memcache non disponibile' ) !== false ) {
            $I->markTestSkipped( 'memcache non configurato su questo deploy' );
        }
        $I->seeInSource("bool(false)\nbool(true)\nbool(true)");
    }

    // memcacheWriteIndex() -> cento memcacheWrite() non scrivono l'indice CACHE_INDEX, memcacheWriteIndex() lo scrive una volta sola
    public function memcacheWriteIndexConteggio(UnitTester $I)
    {
        if( ! class_exists( 'Memcached' ) ) {
            $I->markTestSkipped( 'Memcached non installato' );
        }
        $I->amOnPage('/_usr/_examples/_lib/_memcache.tools/_memcacheWriteIndex.02.php');
        if( strpos( $I->grabPageSource(), 'memcache non disponibile' ) !== false ) {
            $I->markTestSkipped( 'memcache non configurato su questo deploy' );
        }
        $I->seeInSource("int(0)\nint(1)\nint(100)");
    }

    // memcacheFlush() -> svuota le chiavi del sito tranne quelle da tenere, che restano anche nell'indice CACHE_INDEX
    public function memcacheFlushTieni(UnitTester $I)
    {
        if( ! class_exists( 'Memcached' ) ) {
            $I->markTestSkipped( 'Memcached non installato' );
        }
        $I->amOnPage('/_usr/_examples/_lib/_memcache.tools/_memcacheFlush.01.php');
        if( strpos( $I->grabPageSource(), 'memcache non disponibile' ) !== false ) {
            $I->markTestSkipped( 'memcache non configurato su questo deploy' );
        }
        $I->seeInSource("bool(true)\nbool(true)\nbool(true)\nbool(false)\nstring(12) \"TEST CONTENT\"\nbool(true)");
    }

    // settaggi post test
    public function _after(UnitTester $I)
    {
    }

}
