<?php

class archiviumUtilsCest
{

    // settaggi pre test
    public function _before(UnitTester $I)
    {
        \Helper\RestMock::pulisci();
    }

    // archiviumGetListaAziende() -> elenca le aziende, con limite e ordinamento accodati al percorso
    public function getListaAziende(UnitTester $I)
    {
        $I->assertTrue( \Helper\RestMock::attivo(), 'il finto REST lo avvia _src/_sh/_codeception.run.sh' );
        \Helper\RestMock::risposta( 'GET', '#^/Admin/idprova/chiaveprova/Enterprises/list#', array( array( 'IDArchivium' => 'AZ1' ) ), 200, 'esempio.test' );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.lista.aziende.mock.01.php');
        $I->see('"IDArchivium":"AZ1"');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/Admin/idprova/chiaveprova/Enterprises/list#', 'esempio.test' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( '/Admin/idprova/chiaveprova/Enterprises/list/10/Data=DESC', $richieste[0]['percorso'] );
    }

    // archiviumGetDettagliAzienda() -> legge i dettagli di un'azienda
    public function getDettagliAzienda(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/Admin/idprova/chiaveprova/Enterprises/view/#', array( 'RagioneSociale' => 'azienda di prova' ), 200, 'esempio.test' );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.dettagli.azienda.mock.01.php');
        $I->see('"RagioneSociale":"azienda di prova"');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/Admin/idprova/chiaveprova/Enterprises/view/#', 'esempio.test' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( '/Admin/idprova/chiaveprova/Enterprises/view/AZ1', $richieste[0]['percorso'] );
    }

    // archiviumGetListaFeAttive() -> elenca le fatture attive e aggiunge a ognuna l'azienda
    public function getListaFeAttive(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/ISC/idprova/chiaveprova/FEAttive/#', array( array( 'IDArchivium' => 'F1' ) ), 200, 'esempio.test' );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.lista.fe.attive.mock.01.php');
        $I->see('"IDArchivium":"F1","IDArchiviumAzienda":"AZ1"');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/ISC/idprova/chiaveprova/FEAttive/#', 'esempio.test' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( '/ISC/idprova/chiaveprova/FEAttive/AZ1/list', $richieste[0]['percorso'] );
    }

    // archiviumGetInfoFeAttiva() -> legge i metadati di una fattura attiva
    public function getInfoFeAttiva(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/ISC/idprova/chiaveprova/FEAttive/#', array( 'Stato' => 'consegnata' ), 200, 'esempio.test' );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.info.fe.attiva.mock.01.php');
        $I->see('"Stato":"consegnata"');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/ISC/idprova/chiaveprova/FEAttive/#', 'esempio.test' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( '/ISC/idprova/chiaveprova/FEAttive/AZ1/info/F1/IDArchivium', $richieste[0]['percorso'] );
    }

    // archiviumGetListaFePassive() -> elenca le fatture passive
    public function getListaFePassive(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/ISC/idprova/chiaveprova/FEPassive/#', array( array( 'IDArchivium' => 'F2' ) ), 200, 'esempio.test' );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.lista.fe.passive.mock.01.php');
        $I->see('"IDArchivium":"F2"');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/ISC/idprova/chiaveprova/FEPassive/#', 'esempio.test' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( '/ISC/idprova/chiaveprova/FEPassive/AZ1/list', $richieste[0]['percorso'] );
    }

    // archiviumGetInfoFePassiva() -> legge i metadati di una fattura passiva
    public function getInfoFePassiva(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/ISC/idprova/chiaveprova/FEPassive/#', array( 'Stato' => 'ricevuta' ), 200, 'esempio.test' );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.info.fe.passiva.mock.01.php');
        $I->see('"Stato":"ricevuta"');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/ISC/idprova/chiaveprova/FEPassive/#', 'esempio.test' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( '/ISC/idprova/chiaveprova/FEPassive/AZ1/info/F2/IDArchivium', $richieste[0]['percorso'] );
    }

    // archiviumGetDownloadFePassiva() -> scarica la fattura passiva e ne restituisce anche il testo grezzo
    public function getDownloadFePassiva(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/ISC/idprova/chiaveprova/FEPassive/#', 'fattura di prova', 200, 'esempio.test' );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.download.fe.passiva.mock.01.php');
        $I->see('fattura di prova');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/ISC/idprova/chiaveprova/FEPassive/#', 'esempio.test' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( '/ISC/idprova/chiaveprova/FEPassive/AZ1/Download/F2/IDArchivium/XML', $richieste[0]['percorso'] );
    }

    // archiviumGetListaNoteAttive() -> elenca le note attive
    public function getListaNoteAttive(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/ISC/idprova/chiaveprova/NOTAttive/#', array( array( 'IDArchivium' => 'N1' ) ), 200, 'esempio.test' );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.lista.note.attive.mock.01.php');
        $I->see('"IDArchivium":"N1"');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/ISC/idprova/chiaveprova/NOTAttive/#', 'esempio.test' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( '/ISC/idprova/chiaveprova/NOTAttive/AZ1/list', $richieste[0]['percorso'] );
    }

    // archiviumGetInfoNotaAttiva() -> legge i metadati di una nota attiva
    public function getInfoNotaAttiva(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/ISC/idprova/chiaveprova/NOTAttive/#', array( 'Stato' => 'inviata' ), 200, 'esempio.test' );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.info.nota.attiva.mock.01.php');
        $I->see('"Stato":"inviata"');
        $richieste = \Helper\RestMock::richieste( 'GET', '#^/ISC/idprova/chiaveprova/NOTAttive/#', 'esempio.test' );
        $I->assertCount( 1, $richieste );
        $I->assertEquals( '/ISC/idprova/chiaveprova/NOTAttive/AZ1/info/N1/IDArchivium', $richieste[0]['percorso'] );
    }

    // archiviumGetListaAziende() -> aspetta Archivium oltre i 5 secondi del default globale di restCall()
    public function getListaAziendeTimeout(UnitTester $I)
    {
        \Helper\RestMock::risposta( 'GET', '#^/Admin/idprova/chiaveprova/Enterprises/list#', array( array( 'IDArchivium' => 'AZ2' ) ), 200, 'esempio.test', 7 );
        $I->amOnPage('/_usr/_examples/_lib/_archivium.utils/_get.lista.aziende.timeout.01.php');
        $I->see('"IDArchivium":"AZ2"');
        $I->see('oltre il default globale: si');
    }

    // settaggi post test
    public function _after(UnitTester $I)
    {
        \Helper\RestMock::pulisci();
    }

}
