-- 2026-12-21 — __patch__: i buchi rimasti dopo la 202612211000, chiusi alla fonte
--
-- Ordine del capitano WEB03 ( posta 20261221-161442-al94 ): dopo la 202612211000 il controllo dei buchi di
-- mysqlPatchCheck() segnalava ancora tre gruppi di id piu' vecchi del livello e mai registrati, verificati dal capitano
-- sui database uno per uno:
--
-- 1. 202611241704-708 ( report dei magazzini ), su tutti i dev e su polmasi PROD: le due tabelle
--    __report_*_magazzini__ e le quattro colonne codice_* ci sono, manca solo la registrazione; la procedura
--    __patch_report_vista__ che la 1708 toglie puo' essere rimasta;
-- 2. 202611111210, 1401, 1501, 1601, 1701, 1802, 1901 ( asset e viste della forma ), su bernispa dev: l'indice di
--    tipologie_asset ha se_veicoli e le sei viste ci sono, manca solo la registrazione;
-- 3. 202611112003-005 ( ruoli dei contratti ), su bernispa dev: buco VERO, i ruoli 29 iscritto, 30 istituto,
--    33 tesserato e 34 abbonato hanno se_contratti NULL.
-- 4. i blocchi vuoti ( solo commenti, p.es. "vuota dal 26/10/2026" ) fra il canone e questa patch, su glistest,
--    utensilerialughese e csicasalecchio: misurati il 21/12/2026, erano tutto quello che restava segnalato.
--
-- Cosa fa:
-- - rifa' la 202611241708 ( DROP PROCEDURE IF EXISTS ) e registra 202611241704-708 solo se le quattro colonne codice_*
--   ci sono nelle due tabelle vere ( non viste );
-- - rifa' gli UPDATE di 202611112003-005, con le stesse condizioni su id e nome, solo dove quell'id non e' registrato,
--   poi li registra: dove la patch originale c'e' non cambia niente;
-- - registra 202611111210 solo se l'indice `indice` di tipologie_asset comprende se_veicoli, e ognuna delle sei viste
--   solo se c'e' con __label__ e lo stesso numero di colonne della sua definizione ( misurato su glisdev il 21/12/2026 ):
--   una vista vecchia, di forma diversa, non viene registrata e resta segnalata.
-- - registra i blocchi vuoti dove mancano, senza condizioni: applicarli non cambierebbe niente.
-- Tutte le registrazioni sono INSERT IGNORE: un database costruito da zero, che ha gia' tutti gli id, non riceve niente.
--
-- IDEMPOTENTE.

-- | 202612211100

-- la procedura di servizio della 202611241700, che la 202611241708 toglie
DROP PROCEDURE IF EXISTS `__patch_report_vista__`;

-- | 202612211101

-- report dei magazzini: registrati se le quattro colonne codice_* ci sono nelle due tabelle
INSERT IGNORE INTO `__patch__` ( id, patch, timestamp_esecuzione, note_esecuzione )
SELECT s.id, '-- effetto verificato dalla 202612211100', UNIX_TIMESTAMP(), 'effetto presente, registrata dalla patch 202612211100'
FROM (
    SELECT '202611241704' AS id UNION ALL SELECT '202611241705' UNION ALL SELECT '202611241706' UNION ALL
    SELECT '202611241707' UNION ALL SELECT '202611241708'
) AS s
WHERE (
    SELECT COUNT(*) FROM information_schema.columns AS c
        INNER JOIN information_schema.tables AS t ON t.table_schema = c.table_schema AND t.table_name = c.table_name
    WHERE c.table_schema = DATABASE()
        AND t.table_type = 'BASE TABLE'
        AND c.table_name IN ( '__report_giacenza_magazzini__', '__report_movimenti_magazzini__' )
        AND c.column_name IN ( 'codice_articolo', 'codice_prodotto' )
) = 4;

-- | 202612211102

-- ruoli dei contratti: la 202611112003, dove non e' registrata
UPDATE `ruoli_anagrafica` SET `se_contratti` = 1, `se_contraente` = 1 WHERE `id` = 29 AND `nome` = 'iscritto'
    AND NOT EXISTS ( SELECT 1 FROM `__patch__` WHERE `id` = '202611112003' );

-- | 202612211103

-- ruoli dei contratti: la 202611112004, dove non e' registrata
UPDATE `ruoli_anagrafica` SET `se_contratti` = 1 WHERE `id` = 30 AND `nome` = 'istituto'
    AND NOT EXISTS ( SELECT 1 FROM `__patch__` WHERE `id` = '202611112004' );

-- | 202612211104

-- ruoli dei contratti: la 202611112005, dove non e' registrata
UPDATE `ruoli_anagrafica` SET `se_contratti` = 1 WHERE `id` IN ( 33, 34 ) AND `nome` IN ( 'tesserato', 'abbonato' )
    AND NOT EXISTS ( SELECT 1 FROM `__patch__` WHERE `id` = '202611112005' );

-- | 202612211105

-- ruoli dei contratti: registrati, ora che le istruzioni sono state rifatte
INSERT IGNORE INTO `__patch__` ( id, patch, timestamp_esecuzione, note_esecuzione )
SELECT s.id, '-- rifatta dalla 202612211100', UNIX_TIMESTAMP(), 'rifatta dalla patch 202612211100 ( blocchi 202612211102-104 )'
FROM (
    SELECT '202611112003' AS id UNION ALL SELECT '202611112004' UNION ALL SELECT '202611112005'
) AS s;

-- | 202612211106

-- asset e viste della forma: registrati ognuno se il suo effetto c'e'
INSERT IGNORE INTO `__patch__` ( id, patch, timestamp_esecuzione, note_esecuzione )
SELECT s.id, '-- effetto verificato dalla 202612211100', UNIX_TIMESTAMP(), 'effetto presente, registrata dalla patch 202612211100'
FROM (
    SELECT '202611111210' AS id, NULL AS vista, NULL AS colonne UNION ALL
    SELECT '202611111401', 'zone_cap_view', 8 UNION ALL
    SELECT '202611111501', 'zone_indirizzi_view', 9 UNION ALL
    SELECT '202611111601', 'zone_stati_view', 9 UNION ALL
    SELECT '202611111701', 'test_view', 6 UNION ALL
    SELECT '202611111802', 'carrelli_view', 113 UNION ALL
    SELECT '202611111901', 'rinnovi_view', 28
) AS s
WHERE (
    s.vista IS NULL AND EXISTS (
        SELECT 1 FROM information_schema.statistics AS i
        WHERE i.table_schema = DATABASE() AND i.table_name = 'tipologie_asset'
            AND i.index_name = 'indice' AND i.column_name = 'se_veicoli'
    )
) OR (
    s.vista IS NOT NULL
    AND ( SELECT COUNT(*) FROM information_schema.columns AS c
        WHERE c.table_schema = DATABASE() AND c.table_name = s.vista ) = s.colonne
    AND EXISTS ( SELECT 1 FROM information_schema.columns AS c
        WHERE c.table_schema = DATABASE() AND c.table_name = s.vista AND c.column_name = '__label__' )
);

-- | 202612211107

-- blocchi vuoti ( solo commenti ): applicarli non cambia niente, quindi si registrano dove mancano
INSERT IGNORE INTO `__patch__` ( id, patch, timestamp_esecuzione, note_esecuzione )
SELECT s.id, '-- blocco vuoto', UNIX_TIMESTAMP(), 'blocco vuoto, registrato dalla patch 202612211100'
FROM (
    SELECT '202610041000' AS id UNION ALL SELECT '202610041002' UNION ALL SELECT '202610041010' UNION ALL
    SELECT '202610041011' UNION ALL SELECT '202610041012' UNION ALL SELECT '202610041013' UNION ALL
    SELECT '202610041014' UNION ALL SELECT '202610041015' UNION ALL SELECT '202610041016' UNION ALL
    SELECT '202610041200' UNION ALL SELECT '202610041201' UNION ALL SELECT '202610041202' UNION ALL
    SELECT '202610041203' UNION ALL SELECT '202610041204' UNION ALL SELECT '202610041700' UNION ALL
    SELECT '202610041701' UNION ALL SELECT '202610041702' UNION ALL SELECT '202610041703' UNION ALL
    SELECT '202610041704' UNION ALL SELECT '202610041705' UNION ALL SELECT '202610041706' UNION ALL
    SELECT '202610041707' UNION ALL SELECT '202610041708' UNION ALL SELECT '202610041709' UNION ALL
    SELECT '202610041710' UNION ALL SELECT '202610042302' UNION ALL SELECT '202610042303' UNION ALL
    SELECT '202610042304' UNION ALL SELECT '202610042305' UNION ALL SELECT '202610042306' UNION ALL
    SELECT '202610042307' UNION ALL SELECT '202610042308' UNION ALL SELECT '202610042309' UNION ALL
    SELECT '202610042310' UNION ALL SELECT '202610042311' UNION ALL SELECT '202610042312' UNION ALL
    SELECT '202610042313' UNION ALL SELECT '202610042314' UNION ALL SELECT '202610042315' UNION ALL
    SELECT '202610042316' UNION ALL SELECT '202610042317' UNION ALL SELECT '202610131804' UNION ALL
    SELECT '202610151208' UNION ALL SELECT '202611121243' UNION ALL SELECT '202611121244' UNION ALL
    SELECT '202611121245' UNION ALL SELECT '202611121246' UNION ALL SELECT '202611121247' UNION ALL
    SELECT '202611121249' UNION ALL SELECT '202611121251' UNION ALL SELECT '202611121254' UNION ALL
    SELECT '202611121255' UNION ALL SELECT '202611121258' UNION ALL SELECT '202611121259' UNION ALL
    SELECT '202611121265' UNION ALL SELECT '202611121266' UNION ALL SELECT '202611121270' UNION ALL
    SELECT '202611121273' UNION ALL SELECT '202611121274' UNION ALL SELECT '202611121275' UNION ALL
    SELECT '202611121278' UNION ALL SELECT '202611121279' UNION ALL SELECT '202611121280' UNION ALL
    SELECT '202611121281' UNION ALL SELECT '202611121285' UNION ALL SELECT '202611121501'
) AS s;

-- | FINE
