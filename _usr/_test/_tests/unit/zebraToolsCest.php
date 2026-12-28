<?php

class zebraToolsCest
{

    // settaggi pre test
    public function _before(UnitTester $I)
    {
    }

    // zebraMm2Dots() -> 65x56 mm devono valere 519x448 punti a 203 dpi e 768x661 a 300 dpi
    public function zebraMm2Dots(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_zebra.tools/_zebraMm2Dots.01.php');
        $I->seeInSource("int(519)\nint(448)\nint(768)\nint(661)");
    }

    // zebraSetup() -> senza spostamento ^PW519 ^LL448 ^LH0,0, con x 20 e y 2 mm l'origine a 160,16 e le misure cresciute dello spostamento
    public function zebraSetup(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_zebra.tools/_zebraSetup.01.php');
        $I->seeInSource("^PW519\n^LL448\n^LH0,0\n^PW679\n^LL464\n^LH160,16");
    }

    // zebraTestPrint() -> una finta stampante deve ricevere uno ZPL completo nel formato dichiarato
    public function zebraTestPrint(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_zebra.tools/_zebraTestPrint.01.php');
        $I->seeInSource("bool(true)\nbool(true)\nbool(true)\nbool(true)");
    }

    // zebraTestPrint() -> formato non dichiarato, stampante che non risponde e stampante senza formati devono restituire false
    public function zebraTestPrintErrori(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_zebra.tools/_zebraTestPrint.02.php');
        $I->seeInSource("bool(false)\nbool(false)\nbool(false)");
    }

    // zebraPrintPdf() -> un PDF di 65x56 mm deve arrivare alla finta stampante come grafica ^GFA di 519x448 punti con dei punti neri
    public function zebraPrintPdf(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_zebra.tools/_zebraPrintPdf.01.php');
        $I->seeInSource("bool(true)\nbool(true)\nbool(true)\nbool(true)\nbool(true)");
    }

    // zebraPrintPdf() -> file inesistente, contenuto non PDF, PDF rovinato e formato non dichiarato devono restituire false
    public function zebraPrintPdfErrori(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_zebra.tools/_zebraPrintPdf.02.php');
        $I->seeInSource("bool(false)\nbool(false)\nbool(false)\nbool(false)");
    }

    // settaggi post test
    public function _after(UnitTester $I)
    {
    }

}
