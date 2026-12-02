<?php

class googleToolsCest
{

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        \Helper\RestMock::pulisci();
    }

    // yt_api_get() -> fa una GET all'URL dato, chiave compresa, e restituisce codice, corpo ed errore
    public function ytApiGet(UnitTester $I)
    {
        $I->assertTrue( \Helper\RestMock::attivo(), 'il finto REST lo avvia _src/_sh/_codeception.run.sh' );
        \Helper\RestMock::risposta( 'GET', '#^/youtube/v3/videos#', array( 'items' => array( array( 'snippet' => array( 'title' => 'video di prova' ) ) ) ), 200, 'www.googleapis.com' );
        $I->amOnPage('/_usr/_examples/_lib/_google.tools/_yt.api.get.mock.01.php');
        $I->see('code: 200');
        $I->see('titolo: video di prova');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/youtube/v3/videos#', 'www.googleapis.com' );
        $I->assertCount( 1, $richieste );
        $I->assertStringContainsString( 'id=abc', $richieste[0]['query'] );
        $I->assertStringContainsString( 'key=prova', $richieste[0]['query'] );
    }

    // yt_api_get() con una chiave che Google rifiuta -> restituisce il codice dell'errore e il corpo, senza interpretarli
    public function ytApiGetChiaveRifiutata(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/youtube/v3/videos#', array( 'error' => array( 'code' => 403 ) ), 403, 'www.googleapis.com' );
        $I->amOnPage('/_usr/_examples/_lib/_google.tools/_yt.api.get.mock.01.php');
        $I->see('code: 403');
        $I->see('titolo: -');
    }

    // settaggi post test
    public function _after(UnitTester $I)
    {
        \Helper\RestMock::pulisci();
    }

}
