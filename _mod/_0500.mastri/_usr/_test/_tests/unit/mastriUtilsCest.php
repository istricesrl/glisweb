<?php

class mastriUtilsCest
{

    // settaggi pre test
    public function _before(UnitTester $I)
    {
    }

    // creaMissioneRifornimento() -> deve creare la missione legata alla richiesta, con tutte le righe nel database
    public function creaMissioneRifornimento(UnitTester $I)
    {
        $I->amOnPage('/_mod/_0500.mastri/_usr/_examples/_lib/_mysql.utils/_creaMissioneRifornimento.01.php');
        $I->see('errore NULL');
        $I->see('tipologia 36');
        $I->see('relazioni 1');
        $I->see('righe in missione 2 su 2');
        $I->see('quantita 5');
        $I->see('pulizia 0');
        $I->see('pulizia appoggio 0');
    }

    // updateReportGiacenzaMagazzini() e updateReportMovimentiMagazzini() -> le righe degli impegni non muovono la merce
    public function giacenzaSenzaImpegni(UnitTester $I)
    {
        $I->amOnPage('/_mod/_0500.mastri/_usr/_examples/_lib/_mysql.utils/_updateReportGiacenzaMagazzini.01.php');
        $I->see('tipologie ok');
        $I->see('righe 4');
        $I->see('carico 3');
        $I->see('scarico 5');
        $I->see('giacenza -2');
        $I->see('movimenti 2 su 4');
        $I->see('pulizia 0');
    }

}
