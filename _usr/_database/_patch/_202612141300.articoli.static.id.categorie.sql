-- 2026-12-14 — articoli_view_static.id_categorie ( e categorie ) da char(255) a text
--
-- id_categorie nella vista e' l'elenco degli id delle categorie dell'articolo, GROUP_CONCAT quindi mediumtext, e con
-- molte categorie supera i 255 caratteri: su utensilerialughese 1070 articoli su 3122 oltre i 255 ( il piu' lungo 425 ),
-- e fra l'11 e il 13/12/2026 895 errori 1406 Data too long, cioe' articoli che nella statica non si aggiornano. E' lo
-- stesso caso di categorie del 2026-11-04 ( _202611041300 ), che pero' aveva allargato solo categorie; e la 202611121288,
-- venuta dopo, dichiara ancora char(255) per tutte e due, quindi dove la colonna mancava categorie e' rinata stretta.
--
-- Si allargano tutte e due con __patch_statiche_forma__ ( dove la statica non c'e' si salta ), poi si ripopolano le
-- righe rimaste indietro con REPLACE ... SELECT, come fa il framework a ogni salvataggio ( _mysql.tools.php ), ma
-- con le colonne per nome ( come la 202611041300 ): SELECT * conta sull'ordine, e una statica con le colonne in un
-- ordine diverso dalla vista farebbe fallire la patch. Il
-- CREATE di _080000999999 e l'ADD COLUMN della 202611121288 sono corretti nello stesso commit, per i database nuovi.

-- | 202612141300

-- articoli_view_static: id_categorie e categorie da char(255) a text
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'ALTER TABLE `articoli_view_static` MODIFY `id_categorie` text DEFAULT NULL, MODIFY `categorie` text DEFAULT NULL' );

-- | 202612141301

-- articoli_view_static: il ripopolamento delle righe che non si erano potute aggiornare
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'REPLACE INTO `articoli_view_static` ( `id_tipologia_pubblicazione`, `pubblicazione`, `tipologia_listino`, `id`, `codice`, `id_prodotto`, `prodotto`, `ordine`, `ean`, `isbn`, `codice_produttore`, `id_reparto`, `id_taglia`, `id_colore`, `id_periodicita`, `periodicita`, `id_tipologia_rinnovo`, `tipologia_rinnovo`, `larghezza`, `lunghezza`, `altezza`, `id_udm_dimensioni`, `udm_dimensioni`, `peso`, `id_udm_peso`, `udm_peso`, `volume`, `id_udm_volume`, `udm_volume`, `capacita`, `id_udm_capacita`, `udm_capacita`, `durata`, `id_udm_durata`, `udm_durata`, `nome`, `note`, `note_codifica`, `id_categorie`, `categorie`, `prezzi`, `data_archiviazione`, `note_archiviazione`, `id_account_proprietario`, `id_gruppo_proprietario`, `id_diritto_proprietario`, `id_diritto_gruppo`, `id_diritto_altri`, `id_account_inserimento`, `timestamp_inserimento`, `id_account_aggiornamento`, `timestamp_aggiornamento`, `__label__` ) SELECT `id_tipologia_pubblicazione`, `pubblicazione`, `tipologia_listino`, `id`, `codice`, `id_prodotto`, `prodotto`, `ordine`, `ean`, `isbn`, `codice_produttore`, `id_reparto`, `id_taglia`, `id_colore`, `id_periodicita`, `periodicita`, `id_tipologia_rinnovo`, `tipologia_rinnovo`, `larghezza`, `lunghezza`, `altezza`, `id_udm_dimensioni`, `udm_dimensioni`, `peso`, `id_udm_peso`, `udm_peso`, `volume`, `id_udm_volume`, `udm_volume`, `capacita`, `id_udm_capacita`, `udm_capacita`, `durata`, `id_udm_durata`, `udm_durata`, `nome`, `note`, `note_codifica`, `id_categorie`, `categorie`, `prezzi`, `data_archiviazione`, `note_archiviazione`, `id_account_proprietario`, `id_gruppo_proprietario`, `id_diritto_proprietario`, `id_diritto_gruppo`, `id_diritto_altri`, `id_account_inserimento`, `timestamp_inserimento`, `id_account_aggiornamento`, `timestamp_aggiornamento`, `__label__` FROM `articoli_view` WHERE char_length( `id_categorie` ) > 255 OR char_length( `categorie` ) > 255' );

-- | FINE
