<?php

class mysqlToolsCest
{

    // settaggi pre test
    public function _before(UnitTester $I)
    {
    }

    // mysqlPatchCurrentSchema() -> deve restituire il livello di _etc/_current.schema, e zero dove il file non c'è
    public function mysqlPatchCurrentSchema(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.tools/_mysqlPatchCurrentSchema.01.php');
        $I->see('string(12) "' . trim( strtok( file_get_contents( DIR_BASE . '_etc/_current.schema' ), "\n" ) ) . '"');
        $I->see('string(12) "000000000000"');
    }

    // getTable() -> il nome solo per una tabella esistente con un nome valido, false per vuota, inesistente o maligna
    public function getTable(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.tools/_getTable.01.php');
        $I->see("esistente: 'anagrafica'");
        $I->see('vuota: false');
        $I->see('assente: false');
        $I->see('inesistente: false');
        $I->see('maligna: false');
        $I->see('array: false');
    }

    // getStaticViewExtension() -> '_view' senza statica e con una statica vuota accanto a una tabella piena, '_view_static' altrimenti
    public function getStaticViewExtension(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.tools/_getStaticViewExtension.01.php');
        $I->see('senza statica: [_view]');
        $I->see('tutte e due vuote: [_view_static]');
        $I->see('statica non popolata: [_view]');
        $I->see('statica popolata: [_view_static]');
    }

    // fillStaticViews() -> popola a lotti la statica vuota accanto a una tabella con righe, salta quella senza tabella base
    public function fillStaticViews(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.tools/_fillStaticViews.01.php');
        $I->see('popolata: test_e2e_statica_view_static 5 righe');
        $I->see('saltata: test_e2e_orfana_view_static nessuna tabella test_e2e_orfana: si popola col suo task');
        $I->see('errori: 0');
        $I->see('secondo giro popolate: 0');
    }

    // mysqlPing() -> true sulla connessione viva, false su assente, chiusa e caduta; la connessione del framework si ricrea
    public function mysqlPing(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.tools/_mysqlPing.01.php');
        $I->see('viva: true');
        $I->see('assente: false');
        $I->see('chiusa: false');
        $I->see('caduta: false');
        $I->see('framework caduta: false');
        $I->see('framework ricreata: true');
    }

    // mysqlPatchCheck() -> deve accettare il livello vero, rifiutare un database pieno a zero o sotto il canone, e segnalare i buchi senza fermarsi
    public function mysqlPatchCheck(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.tools/_mysqlPatchCheck.01.php');
        $I->see('livello vero: bool(true)');
        $I->see('livello a zero: bool(false)');
        $I->see('nessuna patch registrata');
        $I->see('livello sotto il canone: bool(false)');
        $I->see('anteriore al canone');
        $I->see('buchi: bool(true)');
        $I->see('patch con id più vecchio');
        $I->see('202610040000');
    }

    // mysqlPatchTranslateAlter() -> MODIFY / CHANGE COLUMN IF EXISTS: senza IF se la colonna c'è, clausola tolta se non c'è
    public function mysqlPatchTranslateAlter(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.tools/_mysqlPatchTranslateAlter.01.php');
        $I->see('ALTER TABLE `account` MODIFY COLUMN `username` char(255) DEFAULT NULL');
        $I->see('ALTER TABLE `account` CHANGE COLUMN `username` `username` char(255) DEFAULT NULL');
        $I->see('account.colonna_inesistente non c\'è');
        $I->dontSee('clausola non tradotta');
    }

    // mysqlPatchTranslateCall() -> CALL con DROP INDEX IF EXISTS in stringa: senza IF se l'indice c'è, clausola tolta se non c'è
    public function mysqlPatchTranslateCall(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.tools/_mysqlPatchTranslateCall.01.php');
        $I->see('presente: ["CALL `__patch_statiche_forma__`( \'account\', \'ALTER TABLE `account` DROP INDEX `unica`, ADD UNIQUE KEY `unica` (`username`)\' );"]');
        $I->see('assente: ["CALL `__patch_statiche_forma__`( \'account\', \'ALTER TABLE `account` ADD UNIQUE KEY `unica` (`username`)\' );"]');
        $I->see('da sola: []');
        $I->see('account: indice indice_inesistente assente, tolta la DROP');
        $I->see('in parte: ["CALL `__patch_statiche_forma__`( \'account\', \'ALTER TABLE `account` ADD COLUMN `colonna_inesistente` decimal(10,2) DEFAULT NULL AFTER `username`\' );"]');
        $I->see('account: colonna username già presenti, aggiunti colonna colonna_inesistente');
    }

    // mysqlQuery() -> il comando si riconosce senza badare alle maiuscole, semplice e preparata
    public function mysqlQuery(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.tools/_mysqlQuery.01.php');
        $I->see('semplice maiuscolo: [{"x":"1"}]');
        $I->see('semplice minuscolo: [{"x":"1"}]');
        $I->see('preparata maiuscolo: [{"x":"1"}]');
        $I->see('preparata minuscolo: [{"x":"1"}]');
    }

    // immaginiOrdinate() -> carousel, poi card, poi le altre per ordine e id; la priorità dei ruoli si cambia; colonna non id_* -> false
    public function immaginiOrdinate(UnitTester $I)
    {
        $I->amOnPage('/_usr/_examples/_lib/_mysql.utils/_immaginiOrdinate.01.php');
        $I->see('default: carousel card gallery-a gallery-b immagine');
        $I->see('senza carousel: card gallery-a gallery-b immagine');
        $I->see('solo card: card gallery-a gallery-b immagine carousel');
        $I->see('nessuna: 0');
        $I->see('maligna: false');
    }

}
