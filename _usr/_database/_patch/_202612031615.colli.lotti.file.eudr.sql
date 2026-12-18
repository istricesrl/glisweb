-- 2026-12-03 — colli, lotti e file: SSCC, DDS e foto per riga di documento ( EUDR )
--
-- Richiesta da bernispa per la ricezione per lotti ( regolamento EUDR ): il bancale che arriva può portare
-- l'etichetta SSCC GS1, che si registra sul collo ma non ha legame col lotto; il fornitore può dichiarare per
-- ogni lotto il codice della sua DDS ( dichiarazione di dovuta diligenza ), spesso assente; e in ricezione
-- serve una foto per ogni riga del documento, che si appoggia a file come gli altri id_*.
--
-- Cosa fa: aggiunge `colli`.`sscc` ( char(18), dopo `codice`, KEY non unica ), `lotti`.`dds` ( char(64), dopo
-- `codice`, KEY ) e `file`.`id_documenti_articoli` ( bigint(20), dopo `id_documento`, UNIQUE unica_documenti_articoli
-- come gli altri id_* e vincolo file_ibfk_38 verso documenti_articoli in CASCADE ); ricrea colli_view, lotti_view
-- e file_view con le colonne nuove.
--
-- Cosa NON fa: non valida il formato di SSCC e DDS ( cifra di controllo GS1 ), non tocca i dati esistenti né
-- form e macro dei moduli.
--
-- IDEMPOTENTE.

-- | 202612031615

-- colli
ALTER TABLE `colli`
	ADD COLUMN IF NOT EXISTS `sscc` char(18) DEFAULT NULL AFTER `codice`,
	ADD KEY IF NOT EXISTS `sscc` (`sscc`);

-- | 202612031616

-- lotti
ALTER TABLE `lotti`
	ADD COLUMN IF NOT EXISTS `dds` char(64) DEFAULT NULL AFTER `codice`,
	ADD KEY IF NOT EXISTS `dds` (`dds`);

-- | 202612031617

-- file
ALTER TABLE `file`
	ADD COLUMN IF NOT EXISTS `id_documenti_articoli` bigint(20) DEFAULT NULL AFTER `id_documento`,
	ADD UNIQUE KEY IF NOT EXISTS `unica_documenti_articoli` (`id_documenti_articoli`,`id_ruolo`,`id_lingua`,`path`);

-- | 202612031618

-- file
ALTER TABLE `file` ADD CONSTRAINT `file_ibfk_38` FOREIGN KEY IF NOT EXISTS (`id_documenti_articoli`) REFERENCES `documenti_articoli` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- | 202612031619

-- colli_view
CREATE OR REPLACE VIEW `colli_view` AS
	SELECT
		colli.id,
		colli.id_genitore,
		colli.id_tipologia,
		tipologie_colli_path( colli.id_tipologia ) AS tipologia,
		colli.ordine,
		colli.codice,
		colli.sscc,
		colli.nome,
		colli.id_anagrafica,
		a2.denominazione AS anagrafica,
		colli.id_documento,
		colli.id_mittente,
		a3.denominazione AS mittente,
		colli.id_destinatario,
		a4.denominazione AS destinatario,
		colli.id_mastro,
		mastri_path( colli.id_mastro ) AS mastro,
		colli.raggruppamento,
		colli.larghezza,
		colli.lunghezza,
		colli.altezza,
		colli.id_udm_dimensioni,
		colli.peso,
		colli.id_udm_peso,
		colli.volume,
		colli.id_udm_volume,
		colli.pezzi,
		colli.note,
		GROUP_CONCAT( DISTINCT anagrafica.denominazione SEPARATOR '|' ) AS destinatari,
		colli.timestamp_chiusura,
		colli.note_chiusura,
		IF( colli.timestamp_chiusura IS NOT NULL AND colli.timestamp_chiusura > 0,
			'<i class="fa fa-check text-success"></i>', '' ) AS chiuso,    -- indicatore collo chiuso
		colli.timestamp_spedizione,
		colli.note_spedizione,
		colli.id_account_inserimento,
		colli.id_account_aggiornamento,
		CONCAT_WS( ' ', colli.codice, tipologie_colli_path( colli.id_tipologia ), colli.nome ) AS __label__
	FROM colli
		LEFT JOIN documenti_articoli ON documenti_articoli.id_collo = colli.id
		LEFT JOIN documenti ON documenti.id = documenti_articoli.id_packing_list
		LEFT JOIN anagrafica ON anagrafica.id = documenti.id_destinatario
		LEFT JOIN anagrafica a2 ON a2.id = colli.id_anagrafica
		LEFT JOIN anagrafica a3 ON a3.id = colli.id_mittente
		LEFT JOIN anagrafica a4 ON a4.id = colli.id_destinatario
	GROUP BY colli.id
;

-- | 202612031620

-- lotti_view
CREATE OR REPLACE VIEW `lotti_view` AS
	SELECT
		lotti.id,
		lotti.codice,
		lotti.dds,
		lotti.nome,
		lotti.id_articolo,
		concat_ws(
			' ',
			coalesce( articoli.codice, articoli.id ),
			prodotti.nome,
			articoli.nome,
			coalesce(
				concat(
					articoli.larghezza, 'x', articoli.lunghezza, 'x', articoli.altezza,
					udm_dimensioni.sigla
				),
				concat(
					articoli.peso,
					udm_peso.sigla
				),
				concat(
					articoli.volume,
					udm_volume.sigla
				),
				concat(
					articoli.capacita,
					udm_capacita.sigla
				),
				concat(
					articoli.durata,
					udm_durata.sigla
				),
				''
			)
		) AS articolo,
		lotti.id_produttore,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS produttore,
		lotti.note,
		lotti.data_produzione,
		lotti.data_scadenza,
		lotti.id_account_proprietario,
		lotti.id_gruppo_proprietario,
		lotti.id_diritto_proprietario,
		lotti.id_diritto_gruppo,
		lotti.id_diritto_altri,
		lotti.id_account_inserimento,
		lotti.id_account_aggiornamento,
		concat_ws(
			' ',
			lotti.codice,
			'/',
			coalesce( articoli.codice, articoli.id ),
			'/',
			prodotti.nome,
			articoli.nome,
			concat( 'scad. ', lotti.data_scadenza )
		) AS __label__
	FROM lotti
		LEFT JOIN articoli ON articoli.id = lotti.id_articolo
		LEFT JOIN udm AS udm_dimensioni ON udm_dimensioni.id = articoli.id_udm_dimensioni
		LEFT JOIN udm AS udm_peso ON udm_peso.id = articoli.id_udm_peso
		LEFT JOIN udm AS udm_volume ON udm_volume.id = articoli.id_udm_volume
		LEFT JOIN udm AS udm_capacita ON udm_capacita.id = articoli.id_udm_capacita
		LEFT JOIN udm AS udm_durata ON udm_durata.id = articoli.id_udm_durata
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto
		LEFT JOIN anagrafica AS a1 ON a1.id = lotti.id_produttore
;

-- | 202612031621

-- file_view
CREATE OR REPLACE VIEW `file_view` AS
	SELECT
		file.id,
		file.ordine,
		file.nome,
		file.id_anagrafica,
		file.id_annuncio,
		file.id_prodotto,
		file.id_articolo,
		file.id_lingua,
		lingue.iso6393alpha3 AS lingua,
		file.id_indirizzo,
		file.id_progetto,
		file.id_contratto,
		file.id_todo,
		file.id_immobile,
		file.id_vano,
		file.id_mailing,
		file.id_documento,
		file.id_documenti_articoli,
		file.id_pagina,
		file.id_categoria_prodotti,
		file.id_marchio,
		file.id_categoria_marchi,
		file.id_risorsa,
		file.id_categoria_risorse,
		file.id_notizia,
		file.id_categoria_notizie,
		file.id_categoria_annunci,
		file.id_categoria_progetti,
		file.id_edificio,
		file.id_valutazione,
		file.id_licenza,
		file.id_anagrafica_certificazioni,
		file.id_template,
		file.id_rinnovo,
		file.id_valutazione_certificazioni,
		file.id_mail_out,
		file.id_mail_sent,
		file.id_attivita,
		file.id_audio,
		file.id_video,
		file.id_immagine,
		file.id_ruolo,
		ruoli_file.nome AS ruolo,
		file.path,
		file.url,
		file.id_account_inserimento,
		file.id_account_aggiornamento,
		concat(
			coalesce(ruoli_file.nome, 'nessun ruolo'),
			' # ',
			coalesce(file.ordine, '§'),
			' / ',
			coalesce(file.nome, 'nessun nome'),
			' / ',
			coalesce(
				file.path,
				file.url,
				'nessun path'
			)
		) AS __label__
	FROM file
		LEFT JOIN ruoli_file ON ruoli_file.id = file.id_ruolo
		LEFT JOIN lingue ON lingue.id = file.id_lingua
;

-- | FINE FILE
