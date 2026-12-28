-- 2026-12-21 — __patch__: le patch rifatte dalla 202612151000 si registrano come sostituite
--
-- Ordine del capitano WEB03 ( posta 20261221-154519-3ko4 ): il controllo dei buchi di mysqlPatchCheck() ( dal 18/12/2026 )
-- segnalava su tutti i dev di web03 e sul prod di utensilerialughese 12-17 patch con id piu' vecchio del livello e mai
-- registrate: i blocchi aggiunti dopo a file vecchi per creare __patch_statiche_forma__ e passarle le istruzioni sulle
-- statiche ( 202610041005-1207, 202611041302, 202611121286-291 ). Un database oltre la 202612151000 quelle istruzioni le
-- ha gia' avute tutte: la 202612151000 ridefinisce la procedura e rilancia, nello stesso ordine e in forma idempotente,
-- le istruzioni di 202610041206, 202611041301, 202611121287-291, 202611121301-306, 202611121401 e 202612141300, e
-- sostituisce i REPLACE parziali 202610041006, 202610041207 e 202611041302. Verificato su utensilerialughese PROD
-- ( livello 202612151200 ): procedura presente e le otto *_view_static con le colonne del dev. Era un falso allarme, e
-- teneva nascosti i buchi veri in mezzo a quelli finti.
--
-- Cosa fa: registra in __patch__ gli id che la 202612151000 sostituisce, col testo e la nota che lo dicono, solo se e'
-- registrato l'ultimo blocco della 202612151000 ( la 202612151017: la catena si ferma al primo errore, quindi se c'e'
-- quello ci sono tutti ) e solo quelli che mancano ( INSERT IGNORE ): dove la patch originale c'e' non cambia niente,
-- e un database costruito da zero, che le ha applicate tutte, non riceve niente.
--
-- Cosa NON fa: non tocca i buchi che la 202612151000 non copre, p.es. 202611241704-708 ( report dei magazzini ), che
-- vanno valutati uno per uno: quelli trovati il 21/12/2026 li chiude la 202612211100.
--
-- IDEMPOTENTE.

-- | 202612211000

-- gli id sostituiti dalla 202612151000, se c'e' il suo ultimo blocco ( la catena si ferma al primo errore )
INSERT IGNORE INTO `__patch__` ( id, patch, timestamp_esecuzione, note_esecuzione )
SELECT s.id, '-- sostituita dalla 202612151000', UNIX_TIMESTAMP(), 'sostituita dalla 202612151000, che ne ha rifatto le istruzioni ( patch 202612211000 )'
FROM (
    SELECT '202610041005' AS id UNION ALL SELECT '202610041006' UNION ALL SELECT '202610041205' UNION ALL
    SELECT '202610041206' UNION ALL SELECT '202610041207' UNION ALL SELECT '202611041301' UNION ALL
    SELECT '202611041302' UNION ALL SELECT '202611121286' UNION ALL SELECT '202611121287' UNION ALL
    SELECT '202611121288' UNION ALL SELECT '202611121289' UNION ALL SELECT '202611121290' UNION ALL
    SELECT '202611121291' UNION ALL SELECT '202611121301' UNION ALL SELECT '202611121302' UNION ALL
    SELECT '202611121303' UNION ALL SELECT '202611121304' UNION ALL SELECT '202611121305' UNION ALL
    SELECT '202611121306' UNION ALL SELECT '202611121401' UNION ALL SELECT '202612141300'
) AS s
WHERE EXISTS ( SELECT 1 FROM `__patch__` AS p WHERE p.id = '202612151017' );

-- | FINE
