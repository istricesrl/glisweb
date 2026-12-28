<?php

class analyticsToolsCest
{

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        \Helper\RestMock::pulisci();
    }

    // ga4event() -> manda il payload in JSON a mp/collect, con lo stream nella query
    public function ga4event(UnitTester $I)
    {
        $I->assertTrue( \Helper\RestMock::attivo(), 'il finto REST lo avvia _src/_sh/_codeception.run.sh' );
        \Helper\RestMock::risposta( 'POST', '#^/mp/collect$#', '', 204, 'www.google-analytics.com' );
        $I->amOnPage('/_usr/_examples/_lib/_analytics.tools/_ga4event.mock.01.php');
        $I->see('evento inviato');
        $richieste = \Helper\RestMock::richieste( 'POST', '#^/mp/collect$#', 'www.google-analytics.com' );
        $I->assertCount( 1, $richieste );
        $I->assertStringContainsString( 'measurement_id=G-TEST', $richieste[0]['query'] );
        $I->assertEquals( 'prova', $richieste[0]['corpo']['client_id'] );
        $I->assertEquals( 'prova_dal_test', $richieste[0]['corpo']['events'][0]['name'] );
    }

    // ga4purchase() -> compone l'evento purchase dal carrello: ID, valore, valuta EUR e un item per articolo
    public function ga4purchase(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'POST', '#^/mp/collect$#', '', 204, 'www.google-analytics.com' );
        $I->amOnPage('/_usr/_examples/_lib/_analytics.tools/_ga4purchase.mock.01.php');
        $I->see('acquisto inviato');
        $richieste = \Helper\RestMock::richieste( 'POST', '#^/mp/collect$#', 'www.google-analytics.com' );
        $I->assertCount( 1, $richieste );
        $evento = $richieste[0]['corpo']['events'][0];
        $I->assertEquals( 'purchase', $evento['name'] );
        $I->assertEquals( 123, $evento['params']['transaction_id'] );
        $I->assertEquals( '45.50', $evento['params']['value'] );
        $I->assertEquals( 'EUR', $evento['params']['currency'] );
        $I->assertCount( 2, $evento['params']['items'] );
        $I->assertEquals( 'ART-1', $evento['params']['items'][0]['item_id'], 'col codice va il codice' );
        $I->assertEquals( '3', $evento['params']['items'][0]['quantity'] );
        $I->assertEquals( 2, $evento['params']['items'][1]['item_id'], 'senza codice va l\'ID' );
    }

    // ga4purchase() con un carrello senza articoli -> items vuoto, non NULL
    public function ga4purchaseSenzaArticoli(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'POST', '#^/mp/collect$#', '', 204, 'www.google-analytics.com' );
        $I->amOnPage('/_usr/_examples/_lib/_analytics.tools/_ga4purchase.mock.02.php');
        $I->see('acquisto inviato');
        $I->dontSee('Notice');
        $richieste = \Helper\RestMock::richieste( 'POST', '#^/mp/collect$#', 'www.google-analytics.com' );
        $I->assertCount( 1, $richieste );
        $I->assertSame( array(), $richieste[0]['corpo']['events'][0]['params']['items'] );
    }

    // settaggi post test
    public function _after(UnitTester $I)
    {
        \Helper\RestMock::pulisci();
    }

}
