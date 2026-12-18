<?php

    /**
     * file di esempio per la funzione mysqlPatchTranslateCall()
     *
     * Usa il database del deploy in sola lettura: traduce per MySQL tre CALL a una procedura con un ALTER in stringa che
     * contiene DROP INDEX IF EXISTS, su un indice che c'è ( la DROP resta senza IF ), su uno che non c'è ( la clausola si
     * toglie ) e su uno che non c'è come unica clausola ( non resta niente da fare ). È la forma della 202612151013. La
     * funzione si chiama direttamente perché su MariaDB mysqlPatchTranslate() lascerebbe passare la CALL così com'è. Non
     * esegue niente.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // connessione del deploy
    $c = $cf['mysql']['connection'];

    // indice che c'è
    $n = array();
    echo 'presente: ' . json_encode( mysqlPatchTranslateCall( $c, 'CALL `__patch_statiche_forma__`( \'account\', \'ALTER TABLE `account` DROP INDEX IF EXISTS `unica`, ADD UNIQUE KEY `unica` (`username`)\' );', $n ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;

    // indice che non c'è, insieme a un'altra clausola
    echo 'assente: ' . json_encode( mysqlPatchTranslateCall( $c, 'CALL `__patch_statiche_forma__`( \'account\', \'ALTER TABLE `account` DROP INDEX IF EXISTS `indice_inesistente`, ADD UNIQUE KEY `unica` (`username`)\' );', $n ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;

    // indice che non c'è, unica clausola
    echo 'da sola: ' . json_encode( mysqlPatchTranslateCall( $c, 'CALL `__patch_statiche_forma__`( \'account\', \'ALTER TABLE `account` DROP KEY IF EXISTS `indice_inesistente`\' );', $n ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;

    // colonne in parte presenti, come nella 202611121288: restano solo le clausole di quelle che mancano, senza IF
    echo 'in parte: ' . json_encode( mysqlPatchTranslateCall( $c, 'CALL `__patch_statiche_forma__`( \'account\', \'ALTER TABLE `account` ADD COLUMN IF NOT EXISTS `username` char(255) DEFAULT NULL, ADD COLUMN IF NOT EXISTS `colonna_inesistente` decimal(10,2) DEFAULT NULL AFTER `username`\' );', $n ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;

    // note
    echo implode( PHP_EOL, $n ) . PHP_EOL;
