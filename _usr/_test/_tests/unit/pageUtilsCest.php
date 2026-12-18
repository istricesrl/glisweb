<?php

class pageUtilsCest
{

    // duplicaProdotto() e rinominaProdotto() -> copia con codice nuovo, rifiuti per codice in uso e oltre i 32 caratteri
    public function duplicaRinominaProdotto(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_page.utils/_page.01.php');
        $I->see('prodotto creato: si');
        $I->see('duplicazione: NULL');
        $I->see('copia: TEST-E2E-prodotto - duplicata');
        $I->see('duplicazione con codice in uso: false');
        $I->see('duplicazione di un prodotto assente: false');
        $I->see('cambio codice: fatto');
        $I->see('codice in tabella: nuovo');
        $I->see('cambio verso un codice in uso: rifiutato / codice in uso');
        $I->see('cambio oltre i 32 caratteri: rifiutato / il codice nuovo supera i 32 caratteri');
        $I->see('pulizia: 0');
    }

}
