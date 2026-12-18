-- 2026-12-10 — barcode_articoli: collation esplicita
--
-- Segnalazione di bernispa del 10/12/2026 ( posta 20261210-155222-7xog ): la patch 202612101400 creava barcode_articoli
-- con DEFAULT CHARSET=utf8 e senza COLLATE, quindi la tabella prendeva la collation di default del server
-- ( utf8mb3_uca1400_ai_ci sui MariaDB recenti ) mentre articoli e' utf8_general_ci: un confronto fra le due tabelle
-- dava errore 1267 ( illegal mix of collations ). Stesso caso, e stessa cura, della 202611241700.
--
-- Cosa fa: porta barcode_articoli a utf8_general_ci; la 202612101400 ora la crea gia' cosi'.
--
-- IDEMPOTENTE.

-- | 202612101600

-- barcode_articoli: stessa collation di articoli
ALTER TABLE `barcode_articoli` CONVERT TO CHARACTER SET utf8 COLLATE utf8_general_ci;

-- | FINE
