-- 2026-12-23 — notizie_view: stato e finestra di pubblicazione
--
-- Richiesta da Fabio: nell'elenco delle notizie del back-end servono un filtro pubblicate / non pubblicate e le
-- colonne con l'inizio e la fine della pubblicazione, che finora si vedevano solo aprendo la scheda.
--
-- Cosa fa: ricrea notizie_view aggiungendo id_tipologia_pubblicazione, timestamp_inizio_pubblicazione e
-- timestamp_fine_pubblicazione, presi dalla prima pubblicazione della notizia in ordine di `ordine` ( la stessa
-- scelta di prodotti_view, con una sottoquery e non un JOIN per non moltiplicare le righe ), e se_pubblicata,
-- che vale 1 se la notizia ha almeno una pubblicazione la cui finestra comprende adesso ( estremi NULL = da
-- sempre / per sempre ), cioè la stessa condizione che usa il front-end in _310.pages.php.
--
-- Cosa NON fa: se_pubblicata non guarda la categoria né il sito, che il front-end richiede in più per mostrare
-- la notizia; non tocca tabelle né dati.
--
-- IDEMPOTENTE.

-- | 202612231200

-- notizie_view
CREATE OR REPLACE VIEW `notizie_view` AS
	SELECT
		notizie.id,
		notizie.id_tipologia,
		tipologie_notizie.nome AS tipologia,
		notizie.nome,
		group_concat( categorie_notizie.nome SEPARATOR '|' ) AS categorie,
		notizie.note,
		notizie.template,
		notizie.schema_html,
		notizie.tema_css,
		notizie.se_sitemap,
		notizie.se_cacheable,
		notizie.id_sito,
		notizie.id_pagina,
		notizie.data_archiviazione,
		notizie.id_account_proprietario,
		notizie.id_gruppo_proprietario,
		notizie.id_diritto_proprietario,
		notizie.id_diritto_gruppo,
		notizie.id_diritto_altri,
		notizie.id_account_inserimento,
		notizie.id_account_aggiornamento,
		( SELECT pp.id_tipologia FROM pubblicazioni AS pp WHERE pp.id_notizia = notizie.id ORDER BY pp.ordine IS NULL, pp.ordine, pp.id LIMIT 1 ) AS id_tipologia_pubblicazione,
		( SELECT pp.timestamp_inizio FROM pubblicazioni AS pp WHERE pp.id_notizia = notizie.id ORDER BY pp.ordine IS NULL, pp.ordine, pp.id LIMIT 1 ) AS timestamp_inizio_pubblicazione,
		( SELECT pp.timestamp_fine FROM pubblicazioni AS pp WHERE pp.id_notizia = notizie.id ORDER BY pp.ordine IS NULL, pp.ordine, pp.id LIMIT 1 ) AS timestamp_fine_pubblicazione,
		EXISTS(
			SELECT pp.id FROM pubblicazioni AS pp
			WHERE pp.id_notizia = notizie.id
				AND ( pp.timestamp_inizio IS NULL OR pp.timestamp_inizio < unix_timestamp() )
				AND ( pp.timestamp_fine IS NULL OR pp.timestamp_fine > unix_timestamp() )
		) AS se_pubblicata,
		notizie.nome AS __label__
	FROM notizie
		LEFT JOIN tipologie_notizie ON tipologie_notizie.id = notizie.id_tipologia
		LEFT JOIN notizie_categorie ON notizie_categorie.id_notizia = notizie.id
		LEFT JOIN categorie_notizie ON categorie_notizie.id = notizie_categorie.id_categoria
	GROUP BY notizie.id
;

-- | FINE
