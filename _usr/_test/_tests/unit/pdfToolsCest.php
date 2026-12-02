<?php

class pdfToolsCest
{

    // pdfInit() e posizionamento -> tipografia derivata, linee del chiamante conservate, coordinate, documento in memoria
    public function pdfInit(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_pdf.tools/_pdfInit.01.php');
        $I->see('area utile: 180');
        $I->see('larghezza colonna: 4');
        $I->see('altezza etichetta: 4');
        $I->see('altezza barra: 6');
        $I->see('orientamento: P');
        $I->see('pagine: 1');
        $I->see('linea spessa: 0,3');
        $I->see('linea sottile: 0,12');
        $I->see('x della colonna 10: 55');
        $I->see('dopo gli spostamenti: 15 39');
        $I->see('coordinate ripristinate: 20 30');
        $I->see('interlinea ripristinata: si');
        $I->see('documento: %PDF- non vuoto');
    }

    // scalaEtichetta() -> misure scalate per altezza e larghezza, misure forzate, chiavi non di misura conservate
    public function scalaEtichetta(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_pdf.tools/_scalaEtichetta.01.php');
        $I->see('formato: 50 x 100');
        $I->see('riga: 20');
        $I->see('margine: 2,5');
        $I->see('corpo: 4');
        $I->see('allineamento: centrato');
        $I->see('riferimento in uscita: no');
        $I->see('corpo forzato: 9');
        $I->see('margine con corpo forzato: 2,5');
        $I->see('senza formato: 100 x 50 / riga 10 / corpo 8');
    }

}
