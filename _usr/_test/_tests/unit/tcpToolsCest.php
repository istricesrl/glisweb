<?php

class tcpToolsCest
{

    // settaggi pre test
    public function _before(UnitTester $I)
    {
    }

    // pingIp() -> deve restituire true su una porta in ascolto e false sulla stessa porta chiusa
    public function pingIp(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_tcp.tools/_pingIp.01.php');
        $I->seeInSource("bool(true)\nbool(false)");
    }

    // pingIp() -> un host che non risponde deve restituire false entro il timeout indicato
    public function pingIpTimeout(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_tcp.tools/_pingIp.02.php');
        $I->seeInSource("bool(false)\nbool(true)");
    }

    // settaggi post test
    public function _after(UnitTester $I)
    {
    }

}
