<?php

class slackToolsCest
{

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        \Helper\RestMock::pulisci();
    }

    // slackTxtMsg() -> compone l'URL del webhook dai tre segmenti, manda il testo in JSON e restituisce lo status HTTP
    public function slackTxtMsg(UnitTester $I)
    {
        $I->assertTrue( \Helper\RestMock::attivo(), 'il finto REST lo avvia _src/_sh/_codeception.run.sh' );
        \Helper\RestMock::risposta( 'POST', '#^/services/A/B/C$#', 'ok', 200, 'hooks.slack.com' );
        $I->amOnPage('/_usr/_examples/_lib/_slack.tools/_slackTxtMsg.mock.01.php');
        $I->see('status: 200');
        $richieste = \Helper\RestMock::richieste( 'POST', '#^/services/A/B/C$#', 'hooks.slack.com' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( 'prova dal test', $richieste[0]['corpo']['text'] );
    }

    // slackTxtMsg() con un webhook che Slack rifiuta -> restituisce lo status dell'errore, non lancia niente
    public function slackTxtMsgWebhookRifiutato(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'POST', '#^/services/A/B/C$#', 'no_service', 404, 'hooks.slack.com' );
        $I->amOnPage('/_usr/_examples/_lib/_slack.tools/_slackTxtMsg.mock.01.php');
        $I->see('status: 404');
    }

    // settaggi post test
    public function _after(UnitTester $I)
    {
        \Helper\RestMock::pulisci();
    }

}
