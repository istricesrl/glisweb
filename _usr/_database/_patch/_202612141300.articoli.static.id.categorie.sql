-- 2026-12-14 — articoli_view_static.id_categorie ( e categorie ) da char(255) a text
--
-- id_categorie nella vista e' l'elenco degli id delle categorie dell'articolo, GROUP_CONCAT quindi mediumtext, e con
-- molte categorie supera i 255 caratteri: su utensilerialughese 1070 articoli su 3122 oltre i 255 ( il piu' lungo 425 ),
-- e fra l'11 e il 13/12/2026 895 errori 1406 Data too long, cioe' articoli che nella statica non si aggiornano. E' lo
-- stesso caso di categorie del 2026-11-04 ( _202611041300 ), che pero' aveva allargato solo categorie; e la 202611121288,
-- venuta dopo, dichiara ancora char(255) per tutte e due, quindi dove la colonna mancava categorie e' rinata stretta.
--
-- Si allargano tutte e due con __patch_statiche_forma__ ( dove la statica non c'e' si salta ). Il ripopolamento delle
-- righe rimaste indietro stava qui nella 202612141301, ed e' stato tolto il 17/12/2026: la 202612151017 svuota la
-- statica e la riempie fillStaticViews() dopo il ricaricamento delle viste, mentre quel REPLACE ... SELECT letto qui,
-- a meta' catena, trovava la vista articoli_view ancora vecchia ( le viste si ricaricano dopo l'ultima patch ) e su
-- MySQL 8.4 si fermava con 1054 su id_account_proprietario. Il
-- CREATE di _080000999999 e l'ADD COLUMN della 202611121288 sono corretti nello stesso commit, per i database nuovi.

-- | 202612141300

-- articoli_view_static: id_categorie e categorie da char(255) a text
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'ALTER TABLE `articoli_view_static` MODIFY `id_categorie` text DEFAULT NULL, MODIFY `categorie` text DEFAULT NULL' );

-- | FINE
