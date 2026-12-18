<?php

class mcpToolsCest
{

    // settaggi pre test
    public function _before(UnitTester $I)
    {
    }

    // mcpElabora() -> initialize ripete una versione conosciuta e risponde con la più recente a una sconosciuta, capacità come oggetti, ping vuoto, notifica senza risposta
    public function mcpElaboraStrettaDiMano(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mcp.tools/_mcpElabora.01.php');
        $I->seeInSource("string(10) \"2025-06-18\"\nbool(true)\nstring(5) \"prova\"\nstring(19) \"istruzioni di prova\"\n{\"tools\":{},\"resources\":{}}\n{\"jsonrpc\":\"2.0\",\"id\":\"a\",\"result\":{}}\nNULL\nstring(25) \"notifications/initialized\"");
    }

    // mcpElabora() -> tools/list col loro schema, tools/call col risultato della funzione, isError per un tool che fallisce, -32602 per un tool sconosciuto
    public function mcpElaboraTool(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mcp.tools/_mcpElabora.02.php');
        $I->seeInSource("somma,rotto\n{\"type\":\"object\",\"properties\":{}}\nstring(1) \"5\"\nbool(false)\nstring(5) \"somma\"\nbool(true)\nstring(12) \"non funziono\"\nint(-32602)");
    }

    // mcpElabora() -> risorse solo dall'elenco, anche contro un uri che risale le cartelle; -32700, -32600 e -32601 per JSON rotto, batch, richiesta non valida e metodo sconosciuto
    public function mcpElaboraRisorseErrori(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mcp.tools/_mcpElabora.03.php');
        $I->seeInSource("string(11) \"prova://uno\"\nstring(20) \"testo di prova://uno\"\nint(-32002)\nint(-32700)\nint(-32600)\nint(-32600)\nint(5)\nint(-32601)");
    }

    // settaggi post test
    public function _after(UnitTester $I)
    {
    }

}
