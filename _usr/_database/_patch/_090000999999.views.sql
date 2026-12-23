--
-- VISTE
-- =====
-- questo file contiene le query per la creazione delle viste
-- 
-- TODO documentare
--

-- | 090000000100

-- account_view
CREATE OR REPLACE VIEW account_view AS                        --
	SELECT                                                    --
		account.id,                                           --
		account.id_anagrafica,                                --
		coalesce(                                             --
            anagrafica.denominazione,                         --
            concat(                                           --
                anagrafica.cognome, ' ', anagrafica.nome      --
            ), NULL                                           --
        ) AS anagrafica,                                      -- denominazione o cognome e nome dell'anagrafica
		account.id_mail,                                      --
		mail.indirizzo AS mail,                               -- indirizzo email
		account.id_affiliazione,                              --
		contratti.codice AS codice_affiliazione,              -- codice del contratto di affiliazione
		account.id_organizzazione,                            --
		organizzazioni_path(                                  --
            account.id_organizzazione                         --
        ) AS organizzazione,                                  -- percorso del nodo dell'organizzazione
		account.username,                                     --
		account.password,                                     --
		account.se_attivo,                                    --
		account.se_badge_login,                               --
		account.token,                                        --
		account.timestamp_login,                              --
		account.timestamp_cambio_password,                    --
		group_concat(                                         --
            gruppi.nome ORDER BY gruppi.id SEPARATOR '|'      --
        ) AS gruppi,                                          -- nomi dei gruppi separati da |
		concat(                                               --
            '|', group_concat(                                --
                gruppi.id ORDER BY gruppi.id SEPARATOR '|'    --
            ), '|'                                            --
        ) AS id_gruppi,                                       -- id dei gruppi separati da | e racchiusi tra |
		group_concat(                                         --
			DISTINCT                                          --
			concat(                                           --
                aga.entita,                                   --
                '#',                                          --
                aga.id_gruppo                                 --
            )                                                 --
			ORDER BY                                          --
                aga.entita,                                   --
                aga.id_gruppo                                 --
			SEPARATOR '|'                                     --
        ) AS id_gruppi_attribuzione,                          -- entita#id_gruppo separati da |
		account.id_account_inserimento,                       --
		account.id_account_aggiornamento,                     --
		account.username AS __label__                         -- etichetta per le tendine e le liste
	FROM account                                              --
		LEFT JOIN anagrafica                                  --
            ON anagrafica.id = account.id_anagrafica          --
		LEFT JOIN mail                                        --
            ON mail.id = account.id_mail                      --
		LEFT JOIN contratti                                   --
            ON contratti.id = account.id_affiliazione         --
		LEFT JOIN account_gruppi                              --
            ON account_gruppi.id_account = account.id         --
		LEFT JOIN account_gruppi_attribuzione AS aga          --
            ON aga.id_account = account.id                    --
		LEFT JOIN gruppi                                      --
            ON gruppi.id = account_gruppi.id_gruppo           --
	GROUP BY account.id                                       --
;                                                             --

-- | 090000000200

-- account_gruppi_view
CREATE OR REPLACE VIEW account_gruppi_view AS                 --
	SELECT                                                    --
		account_gruppi.id,                                    --
		account_gruppi.id_account,                            --
		account.username AS account,                          -- username dell'account
		account_gruppi.id_gruppo,                             --
		gruppi.nome AS gruppo,                                -- nome del gruppo
		account_gruppi.ordine,                                --
		account_gruppi.se_amministratore,                     --
		account_gruppi.id_account_inserimento,                --
		account_gruppi.id_account_aggiornamento,              --
		concat(                                               --
			account.username,                                 --
			' / ',                                            --
			gruppi.nome                                       --
		) AS __label__                                        -- etichetta per le tendine e le liste
	FROM account_gruppi                                       --
		LEFT JOIN account                                     --
            ON account.id = account_gruppi.id_account         --
		LEFT JOIN gruppi                                      --
            ON gruppi.id = account_gruppi.id_gruppo           --
;                                                             --

-- | 090000000300

-- account_gruppi_attribuzione_view
CREATE OR REPLACE VIEW account_gruppi_attribuzione_view AS
	SELECT
		aga.id,
		aga.id_account,
		aga.id_gruppo,
		aga.ordine,
		aga.entita,
		aga.id_account_inserimento,
		aga.id_account_aggiornamento,
		concat(
			account.username,
			' / ',
			gruppi.nome,
			' / ',
			aga.entita
		) AS __label__
	FROM account_gruppi_attribuzione AS aga
		LEFT JOIN account 
			ON account.id = aga.id_account
		LEFT JOIN gruppi 
			ON gruppi.id = aga.id_gruppo
;

-- | 090000000500

-- anagrafica_categorie_view
CREATE OR REPLACE VIEW anagrafica_categorie_view AS           --
	SELECT                                                    --
		anagrafica_categorie.id,                              --
		anagrafica_categorie.ordine,                          --
		anagrafica_categorie.id_anagrafica,                   --
		coalesce(                                         	  --
			a1.denominazione,                             	  --
			concat( a1.cognome, ' ', a1.nome ),           	  --
			''                                            	  --
		) AS anagrafica,                                      --
		anagrafica_categorie.id_categoria,                    --
		categorie_anagrafica_path(                        	  --
			anagrafica_categorie.id_categoria             	  --
		) AS categoria,                                       --
		anagrafica_categorie.id_account_inserimento,          --
		anagrafica_categorie.id_account_aggiornamento,        --
		concat(                                               --
			coalesce(                                         --
                a1.denominazione,                             --
                concat( a1.cognome, ' ', a1.nome ),           --
                ''                                            --
            ),                                                --
			' / ',                                            --
			categorie_anagrafica_path(                        --
                anagrafica_categorie.id_categoria             --
            )                                                 --
		) AS __label__                                        -- etichetta per le tendine e le liste
	FROM anagrafica_categorie                                 --
		LEFT JOIN anagrafica AS a1                            --
            ON a1.id = anagrafica_categorie.id_anagrafica     --
;                                                             --

-- | 090000000601

-- anagrafica_certificazioni_view
-- tipologia: tabella gestita
-- verifica: 2022-02-03 11:12 Chiara GDL
CREATE OR REPLACE VIEW `anagrafica_certificazioni_view` AS
	SELECT
		anagrafica_certificazioni.id,
		anagrafica_certificazioni.ordine,
		anagrafica_certificazioni.id_anagrafica,
		coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS anagrafica,
		anagrafica_certificazioni.id_certificazione,
		certificazioni.nome AS certificazione,
		anagrafica_certificazioni.id_emittente,
		coalesce( emittente.denominazione , concat( emittente.cognome, ' ', emittente.nome ), '' ) AS emittente,
		anagrafica_certificazioni.nome,
		anagrafica_certificazioni.codice,
		anagrafica_certificazioni.data_emissione,
		anagrafica_certificazioni.data_scadenza,
		anagrafica_certificazioni.note,
		from_unixtime( anagrafica_certificazioni.timestamp_inserimento, '%Y-%m-%d %H:%i' ) AS data_ora_inserimento,
		concat(
			coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			' / ',
			concat_ws( ' - ', certificazioni.nome, anagrafica_certificazioni.codice )
		) AS __label__
	FROM anagrafica_certificazioni
		INNER JOIN anagrafica ON anagrafica.id = anagrafica_certificazioni.id_anagrafica
		LEFT JOIN anagrafica AS emittente ON emittente.id = anagrafica_certificazioni.id_emittente
		LEFT JOIN certificazioni ON certificazioni.id = anagrafica_certificazioni.id_certificazione		
;

-- | 090000000701

-- anagrafica_cittadinanze_view
-- tipologia: tabella gestita
-- verifica: 2021-05-20 21:47 Fabio Mosti
CREATE OR REPLACE VIEW `anagrafica_cittadinanze_view` AS
	SELECT
		anagrafica_cittadinanze.id,
		anagrafica_cittadinanze.id_anagrafica,
		anagrafica_cittadinanze.id_stato,
		anagrafica_cittadinanze.data_inizio,
		anagrafica_cittadinanze.data_fine,
		anagrafica_cittadinanze.id_account_inserimento,
		anagrafica_cittadinanze.id_account_aggiornamento,
		concat(
			coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			' / ',
			stati.nome
		) AS __label__
	FROM anagrafica_cittadinanze
		INNER JOIN anagrafica ON anagrafica.id = anagrafica_cittadinanze.id_anagrafica
		INNER JOIN stati ON stati.id = anagrafica_cittadinanze.id_stato
;

-- | 090000000801

-- anagrafica_consensi_view
-- tipologia: tabella gestita
-- verifica: 2022-08-23 11:12 Chiara GDL
CREATE OR REPLACE VIEW `anagrafica_consensi_view` AS
	SELECT
		anagrafica_consensi.id,
		anagrafica_consensi.id_account,
		anagrafica_consensi.id_anagrafica,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		anagrafica_consensi.id_mail,
		mail.indirizzo AS mail,
		anagrafica_consensi.id_consenso,
		anagrafica_consensi.se_prestato,
		anagrafica_consensi.timestamp_consenso,
		anagrafica_consensi.id_account_inserimento,
		anagrafica_consensi.id_account_aggiornamento,
		concat( 'consenso per ', anagrafica_consensi.id_consenso, ' di ', coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), mail.indirizzo, '' ) ) AS __label__
	FROM anagrafica_consensi
		LEFT JOIN anagrafica AS a1 ON a1.id = anagrafica_consensi.id_anagrafica
		LEFT JOIN mail ON mail.id = anagrafica_consensi.id_mail
;

-- | 090000000900

-- anagrafica_indirizzi_view
CREATE OR REPLACE VIEW anagrafica_indirizzi_view AS           --
	SELECT                                                    --
		anagrafica_indirizzi.id,                              --
		anagrafica_indirizzi.id_anagrafica,                   --
		coalesce(                                             --
            a1.denominazione,                                 --
            concat(                                           --
                a1.cognome, ' ', a1.nome                      --
            ),                                                --
            ''                                                --
        ) AS anagrafica,                                      -- denominazione o cognome e nome dell'anagrafica
        a1.codice AS codice_anagrafica,                       -- codice dell'anagrafica
		anagrafica_indirizzi.id_indirizzo,                    --
		anagrafica_indirizzi.id_ruolo,                        --
		ri1.nome AS ruolo,                                    -- nome del ruolo dell'indirizzo
        anagrafica_indirizzi.interno,                         --
        anagrafica_indirizzi.indirizzo,                       --
        anagrafica_indirizzi.civico,                          --
        anagrafica_indirizzi.id_comune,                       --
        comuni.nome AS comune,                                -- nome del comune
        comuni.id_provincia AS id_provincia,                  -- chiave esterna per la provincia
        provincie.sigla AS sigla_provincia,                   -- sigla della provincia
        provincie.nome AS provincia,                          -- nome della provincia
        provincie.codice_istat AS codice_istat_provincia,     -- codice ISTAT della provincia
        comuni.codice_istat AS codice_istat_comune,           -- codice ISTAT del comune
        anagrafica_indirizzi.localita,                        --
        anagrafica_indirizzi.cap,                             --
        concat_ws(                                            --
            ' ',                                              --
            tipologie_indirizzi_path(                         --
                anagrafica_indirizzi.id_tipologia             --
            ),                                                -- tipologia dell'indirizzo
            anagrafica_indirizzi.indirizzo,                   --
            anagrafica_indirizzi.civico,                      --
            anagrafica_indirizzi.cap,                         --
            comuni.nome,                                      --
            provincie.sigla                                   --
        ) AS indirizzo_completo,                              -- indirizzo completo
        anagrafica_indirizzi.latitudine,                      --
        anagrafica_indirizzi.longitudine,                     --
        anagrafica_indirizzi.timestamp_geolocalizzazione,     --
        from_unixtime(                                        --
            anagrafica_indirizzi.timestamp_geolocalizzazione, --
            '%Y-%m-%d %H:%i'                                  --
        ) AS data_ora_geolocalizzazione,                      -- data e ora dell'ultima geolocalizzazione
		anagrafica_indirizzi.timestamp_elaborazione,          --
        from_unixtime(                                        --
            anagrafica_indirizzi.timestamp_elaborazione,      --
            '%Y-%m-%d %H:%i'                                  --
        ) AS data_ora_elaborazione,                           -- data e ora dell'ultima elaborazione
		anagrafica_indirizzi.id_account_inserimento,          --
		anagrafica_indirizzi.id_account_aggiornamento,        --
        concat(                                               --
            coalesce(                                         --
                a1.denominazione,                             --
                concat( a1.cognome, ' ', a1.nome ),           --
                ''                                            --
            ),                                                --
            ' - ',                                            --
            concat_ws(                                        --
                ' ',                                          --
                ri1.nome,                                     --
                anagrafica_indirizzi.indirizzo,               --
                anagrafica_indirizzi.civico,                  --
                comuni.nome,                                  --
                provincie.sigla,                              --
                anagrafica_indirizzi.cap                      --
            )                                                 --
        ) AS __label__                                        -- etichetta per le tendine e le liste
    FROM anagrafica_indirizzi                                 --
		INNER JOIN anagrafica AS a1                           --
            ON a1.id = anagrafica_indirizzi.id_anagrafica     --
		LEFT JOIN anagrafica_categorie AS ac1                 --
            ON ac1.id_anagrafica = a1.id                      --
		LEFT JOIN categorie_anagrafica AS ca1                 --
            ON ca1.id = ac1.id_categoria                      --
		LEFT JOIN ruoli_indirizzi AS ri1                      --
            ON ri1.id = anagrafica_indirizzi.id_ruolo         --
		LEFT JOIN tipologie_indirizzi AS ti1                  --
            ON ti1.id = anagrafica_indirizzi.id_tipologia     --
		LEFT JOIN comuni                                      --
            ON comuni.id = anagrafica_indirizzi.id_comune     --
		LEFT JOIN provincie                                   --
            ON provincie.id = comuni.id_provincia             --
    GROUP BY anagrafica_indirizzi.id                          --
;                                                             --

-- | 090000000921

-- anagrafica_organizzazioni_view
-- tipologia: tabella gestita
-- verifica: 2026-10-20 Fabio Mosti
--
-- vista di anagrafica_organizzazioni: chi sta in quale nodo, con quale ruolo
--
CREATE OR REPLACE VIEW `anagrafica_organizzazioni_view` AS
	SELECT
		anagrafica_organizzazioni.id,
		anagrafica_organizzazioni.ordine,
		anagrafica_organizzazioni.id_anagrafica,
		coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS anagrafica,
		anagrafica_organizzazioni.id_organizzazione,
		organizzazioni_path( anagrafica_organizzazioni.id_organizzazione ) AS organizzazione,
		anagrafica_organizzazioni.id_ruolo,
		ruoli_anagrafica.nome AS ruolo,
		anagrafica_organizzazioni.note,
		anagrafica_organizzazioni.id_account_inserimento,
		anagrafica_organizzazioni.id_account_aggiornamento,
		concat_ws(
			' / ',
			organizzazioni_path( anagrafica_organizzazioni.id_organizzazione ),
			coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			ruoli_anagrafica.nome
		) AS __label__
	FROM anagrafica_organizzazioni
		LEFT JOIN anagrafica ON anagrafica.id = anagrafica_organizzazioni.id_anagrafica
		LEFT JOIN ruoli_anagrafica ON ruoli_anagrafica.id = anagrafica_organizzazioni.id_ruolo
;

-- | 090000000941

-- anagrafica_progetti_view
CREATE OR REPLACE VIEW anagrafica_progetti_view AS
	SELECT
		anagrafica_progetti.id,
		anagrafica_progetti.id_anagrafica,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		anagrafica_progetti.id_progetto,
		progetti.nome AS progetto,
		anagrafica_progetti.id_ruolo,
		ruoli_progetti.nome as ruolo,
		anagrafica_progetti.ordine,
		anagrafica_progetti.se_attesa,
		anagrafica_progetti.id_account_inserimento,
		anagrafica_progetti.id_account_aggiornamento,
 		concat_ws(
			' ',
			progetti.nome,
			coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ),
			ruoli_progetti.nome
		) AS __label__
	FROM anagrafica_progetti
		LEFT JOIN anagrafica AS a1 ON a1.id = anagrafica_progetti.id_anagrafica
		LEFT JOIN progetti ON progetti.id = anagrafica_progetti.id_progetto
		LEFT JOIN ruoli_progetti ON ruoli_progetti.id = anagrafica_progetti.id_ruolo
;

-- | 090000000961

-- attesa_view
-- vista virtuale: la lista di attesa sono le righe di anagrafica_progetti con se_attesa ( canone, punto 6 ); il modulo
-- _0635.attesa legge da qui e scrive su anagrafica_progetti. Oltre alle colonne della relazione espone quelle che
-- servono all'elenco e al suo export, che rilegge le colonne dalla vista: la disciplina del corso, le note, le mail e
-- i telefoni dell'anagrafica
--
-- NOTA disciplina e' la radice dell'albero delle categorie_progetti con se_disciplina, raggiunta risalendo
-- id_genitore per quattro livelli e non con categorie_progetti_path_find_ancestor(), che costa ~25 ms a chiamata
-- ( su 297 righe la vista passava da 0,02 a 9 secondi ); un quinto livello comparirebbe come nome intermedio
-- NOTA mail e telefoni sono tutti quelli dell'anagrafica separati da " | ", come in anagrafica_view
-- NOTA data_lezione e ora_lezione vengono dalla todo di anagrafica_progetti.id_todo, che oggi nessun modulo valorizza
--
-- ripristinata il 2026-09-30 dalla versione di prima del 02/03/2026; il 2026-11-12 ( schema canonico, punto 6 )
-- ha preso la forma della patch di polmasi del 28/09/2026, che ne era un sovrainsieme
CREATE OR REPLACE VIEW attesa_view AS
	SELECT
		anagrafica_progetti.id,
		anagrafica_progetti.id_anagrafica,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		anagrafica_progetti.id_progetto,
		progetti.nome AS progetto,
		todo.data_programmazione AS data_lezione,
		todo.ora_inizio_programmazione AS ora_lezione,
		anagrafica_progetti.id_ruolo,
		ruoli_progetti.nome as ruolo,
		anagrafica_progetti.ordine,
		anagrafica_progetti.se_attesa,
		from_unixtime( anagrafica_progetti.timestamp_inserimento, '%Y-%m-%d %H:%i' ) AS data_ora_inserimento,
		anagrafica_progetti.id_account_inserimento,
		anagrafica_progetti.id_account_aggiornamento,
		concat_ws(
			' ',
			progetti.nome,
			coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ),
			ruoli_progetti.nome
		) AS __label__,
		anagrafica_progetti.note,
		(
			SELECT group_concat( DISTINCT coalesce( g4.nome, g3.nome, g2.nome, g1.nome, categorie_progetti.nome ) SEPARATOR ', ' )
			FROM progetti_categorie
				INNER JOIN categorie_progetti ON categorie_progetti.id = progetti_categorie.id_categoria AND categorie_progetti.se_disciplina = 1
				LEFT JOIN categorie_progetti AS g1 ON g1.id = categorie_progetti.id_genitore
				LEFT JOIN categorie_progetti AS g2 ON g2.id = g1.id_genitore
				LEFT JOIN categorie_progetti AS g3 ON g3.id = g2.id_genitore
				LEFT JOIN categorie_progetti AS g4 ON g4.id = g3.id_genitore
			WHERE progetti_categorie.id_progetto = anagrafica_progetti.id_progetto
		) AS disciplina,
		(
			SELECT group_concat( DISTINCT mail.indirizzo SEPARATOR ' | ' )
			FROM mail
			WHERE mail.id_anagrafica = anagrafica_progetti.id_anagrafica
		) AS mail,
		(
			SELECT group_concat( DISTINCT telefoni.numero SEPARATOR ' | ' )
			FROM telefoni
			WHERE telefoni.id_anagrafica = anagrafica_progetti.id_anagrafica
		) AS telefoni
	FROM anagrafica_progetti
		LEFT JOIN anagrafica AS a1 ON a1.id = anagrafica_progetti.id_anagrafica
		LEFT JOIN progetti ON progetti.id = anagrafica_progetti.id_progetto
		LEFT JOIN ruoli_progetti ON ruoli_progetti.id = anagrafica_progetti.id_ruolo
		LEFT JOIN todo ON todo.id = anagrafica_progetti.id_todo
	WHERE anagrafica_progetti.se_attesa IS NOT NULL
;

-- | 090000001000

-- anagrafica_view
-- estratta dal database e dichiarata qui il 2026-08-28: non era mai stata nei patch,
-- mentre anagrafica_view_static lo era gia'. E' quell'asimmetria ad aver permesso
-- alle due di divergere, rompendo la REPLACE che tiene allineata la statica.
CREATE OR REPLACE VIEW `anagrafica_view` AS
	SELECT
		`anagrafica`.`id` AS `id`,
		`anagrafica`.`id_tipologia` AS `id_tipologia`,
		`tipologie_anagrafica`.`nome` AS `tipologia`,
		`anagrafica`.`codice` AS `codice`,
		`anagrafica`.`riferimento` AS `riferimento`,
		`anagrafica`.`nome` AS `nome`,
		`anagrafica`.`cognome` AS `cognome`,
		`anagrafica`.`denominazione` AS `denominazione`,
		`anagrafica`.`soprannome` AS `soprannome`,
		`anagrafica`.`sesso` AS `sesso`,
		`anagrafica`.`codice_fiscale` AS `codice_fiscale`,
		`anagrafica`.`partita_iva` AS `partita_iva`,
		`anagrafica`.`id_ranking` AS `id_ranking`,
		`ranking`.`nome` AS `ranking`,
		`anagrafica`.`recapiti` AS `recapiti`,
		NULL AS `id_stato`,
		NULL AS `id_provincia`,
		max(`categorie_anagrafica`.`se_prospect`) AS `se_prospect`,
		max(`categorie_anagrafica`.`se_lead`) AS `se_lead`,
		max(`categorie_anagrafica`.`se_cliente`) AS `se_cliente`,
		max(`categorie_anagrafica`.`se_fornitore`) AS `se_fornitore`,
		max(`categorie_anagrafica`.`se_produttore`) AS `se_produttore`,
		max(`categorie_anagrafica`.`se_collaboratore`) AS `se_collaboratore`,
		max(`categorie_anagrafica`.`se_interno`) AS `se_interno`,
		max(`categorie_anagrafica`.`se_esterno`) AS `se_esterno`,
		max(`categorie_anagrafica`.`se_commerciale`) AS `se_commerciale`,
		max(`categorie_anagrafica`.`se_concorrente`) AS `se_concorrente`,
		max(`categorie_anagrafica`.`se_gestita`) AS `se_gestita`,
		max(`categorie_anagrafica`.`se_amministrazione`) AS `se_amministrazione`,
		max(`categorie_anagrafica`.`se_notizie`) AS `se_notizie`,
		group_concat(distinct `categorie_anagrafica_path`(`categorie_anagrafica`.`id`) separator ' | ') AS `categorie`,
		group_concat(distinct `telefoni`.`numero` separator ' | ') AS `telefoni`,
		group_concat(distinct `mail`.`indirizzo` separator ' | ') AS `mail`,
		`anagrafica`.`anno_nascita` AS `anno_nascita`,
		`anagrafica`.`mese_nascita` AS `mese_nascita`,
		`anagrafica`.`giorno_nascita` AS `giorno_nascita`,
		concat_ws('-',`anagrafica`.`anno_nascita`,lpad(`anagrafica`.`mese_nascita`,2,'0'),lpad(`anagrafica`.`giorno_nascita`,2,'0')) AS `data_nascita`,
		`anagrafica`.`id_comune_nascita` AS `id_comune_nascita`,
		`anagrafica`.`data_archiviazione` AS `data_archiviazione`,
		`anagrafica`.`id_account_proprietario` AS `id_account_proprietario`,
		`anagrafica`.`id_gruppo_proprietario` AS `id_gruppo_proprietario`,
		`anagrafica`.`id_diritto_proprietario` AS `id_diritto_proprietario`,
		`anagrafica`.`id_diritto_gruppo` AS `id_diritto_gruppo`,
		`anagrafica`.`id_diritto_altri` AS `id_diritto_altri`,
		`anagrafica`.`id_account_inserimento` AS `id_account_inserimento`,
		`anagrafica`.`timestamp_inserimento` AS `timestamp_inserimento`,
		`anagrafica`.`id_account_aggiornamento` AS `id_account_aggiornamento`,
		`anagrafica`.`timestamp_aggiornamento` AS `timestamp_aggiornamento`,
		concat_ws(' ',`anagrafica`.`codice`,coalesce(`anagrafica`.`soprannome`,`anagrafica`.`denominazione`,concat_ws(' ',coalesce(`anagrafica`.`cognome`,''),coalesce(`anagrafica`.`nome`,'')),'')) AS `__label__`
	FROM
		((((((`anagrafica`
		left join `tipologie_anagrafica` on(`tipologie_anagrafica`.`id` = `anagrafica`.`id_tipologia`))
		left join `ranking` on(`ranking`.`id` = `anagrafica`.`id_ranking`))
		left join `anagrafica_categorie` on(`anagrafica_categorie`.`id_anagrafica` = `anagrafica`.`id`))
		left join `categorie_anagrafica` on(`categorie_anagrafica`.`id` = `anagrafica_categorie`.`id_categoria`))
		left join `telefoni` on(`telefoni`.`id_anagrafica` = `anagrafica`.`id`))
		left join `mail` on(`mail`.`id_anagrafica` = `anagrafica`.`id`))
		group by `anagrafica`.`id`
;

-- | 090000001201

-- anagrafica_settori_view
-- tipologia: tabella gestita
-- verifica: 2021-05-23 15:35 Fabio Mosti
CREATE OR REPLACE VIEW `anagrafica_settori_view` AS
	SELECT
		anagrafica_settori.id,
		anagrafica_settori.id_anagrafica,
		anagrafica_settori.id_settore,
		settori.ateco,
		settori.nome AS settore,
		anagrafica_settori.ordine,
		anagrafica_settori.id_account_inserimento,
		anagrafica_settori.id_account_aggiornamento,
		concat(
			coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			' / ',
			concat_ws( ' ', settori.ateco, coalesce( settori.soprannome, settori.nome ) )
		) AS __label__
	FROM anagrafica_settori
		LEFT JOIN anagrafica ON anagrafica.id = anagrafica_settori.id_anagrafica
		LEFT JOIN settori ON settori.id = anagrafica_settori.id_settore
;

-- il settore si etichetta con codice ATECO e soprannome ( o nome ), come in settori_view; il percorso completo ( settori_path ) è
-- troppo lungo per un'etichetta

-- | 090000001251

-- annunci_view
-- tipologia: tabella gestita
-- verifica: 2021-10-01 10:49 Fabio Mosti
CREATE OR REPLACE VIEW `annunci_view` AS
	SELECT
		annunci.id,
		annunci.id_tipologia,
		-- tipologie_annunci.nome AS tipologia, ...
		annunci.nome,
		group_concat( categorie_annunci.nome SEPARATOR '|' ) AS categorie,
		annunci.id_account_proprietario,
		annunci.id_gruppo_proprietario,
		annunci.id_diritto_proprietario,
		annunci.id_diritto_gruppo,
		annunci.id_diritto_altri,
		annunci.id_account_inserimento,
		annunci.id_account_aggiornamento,
		annunci.nome AS __label__
	FROM annunci
		-- LEFT JOIN tipologie_annunci ON tipologie_annunci.id = annunci.id_tipologia
		LEFT JOIN annunci_categorie ON annunci_categorie.id_annuncio = annunci.id
		LEFT JOIN categorie_annunci ON categorie_annunci.id = annunci_categorie.id_categoria
	GROUP BY annunci.id
;

-- | 090000001255

-- caratteristiche_prodotti
--
-- vista di compatibilita': fino al 01/10/2026 caratteristiche_prodotti era la tabella dell'albero dei prodotti, ora
-- l'albero sta in caratteristiche e questa vista lo espone con i nomi di colonna di allora, cosi' il codice dei
-- progetti che la legge o ci scrive ( anche con INSERT ... ON DUPLICATE KEY UPDATE ) continua a funzionare
--
-- NOTA solo-legacy ( canone, punto 6, 12/11/2026 ): la usano il modulo _4100.prodotti di glisweb e il codice custom dei
-- progetti che lo hanno; latest non la legge da nessuna parte ( articoli_view legge caratteristiche ). E' deprecata e
-- si toglie, con caratteristiche_prodotti_view e il trio caratteristiche_prodotti_path*, quando _4100 lascia glisweb e
-- il custom dei progetti e' passato a caratteristiche
--
-- ci si scrive solo finche' ogni colonna e' una colonna di caratteristiche: una sola colonna derivata ( c'era NULL AS
-- se_categoria, uscita il 06/11/2026 ) la rende non inseribile, ogni INSERT prende l'errore 1471, e su
-- utensilerialughese l'import delle macchine ha svuotato le caratteristiche di 135 schede
CREATE OR REPLACE VIEW `caratteristiche_prodotti` AS
	SELECT
		caratteristiche.id,
		caratteristiche.id_genitore,
		caratteristiche.nome,
		caratteristiche.font_awesome,
		caratteristiche.html_entity,
		caratteristiche.se_prodotti AS se_prodotto,
		caratteristiche.se_articoli AS se_articolo,
		caratteristiche.id_account_inserimento,
		caratteristiche.timestamp_inserimento,
		caratteristiche.id_account_aggiornamento,
		caratteristiche.timestamp_aggiornamento
	FROM caratteristiche
;

-- | 090000001261

-- annunci_categorie_view
-- tipologia: tabella gestita
-- verifica: 2021-10-01 12:39 Fabio Mosti
CREATE OR REPLACE VIEW `annunci_categorie_view` AS
	SELECT
		annunci_categorie.id,
		annunci_categorie.id_annuncio,
		annunci.nome AS annuncio,
		annunci_categorie.id_categoria,
		categorie_annunci_path( annunci_categorie.id_categoria ) AS categoria,
		annunci_categorie.ordine,
		annunci_categorie.id_account_inserimento,
		annunci_categorie.id_account_aggiornamento,
		concat(
			annunci.nome,
			' / ',
			categorie_annunci_path( annunci_categorie.id_categoria )
		) AS __label__
	FROM annunci_categorie
		LEFT JOIN annunci ON annunci.id = annunci_categorie.id_annuncio
;

-- | 090000001300

-- articoli_view
CREATE OR REPLACE VIEW `articoli_view` AS
	SELECT
		-- PUBBLICAZIONE: SOTTOQUERY, NON JOIN ( 2026-10-04 )
		--
		-- prima erano due LEFT JOIN su pubblicazioni ( dell'articolo e del prodotto ): un articolo con
		-- piu' pubblicazioni usciva una volta per pubblicazione, e su glisweb la vista dava 7.920 righe
		-- per 132 articoli. La statica, che ha id come chiave primaria, non si riusciva piu' a
		-- riempire. Si prende la prima pubblicazione dell'articolo, se no la prima del prodotto; la prima e' quella
		-- che viene prima nell'ordine ( punto 6e ), su qualunque sito.
		coalesce(
			( SELECT pa.id_tipologia FROM pubblicazioni AS pa WHERE pa.id_articolo = articoli.id ORDER BY pa.ordine IS NULL, pa.ordine, pa.id LIMIT 1 ),
			( SELECT pp.id_tipologia FROM pubblicazioni AS pp WHERE pp.id_prodotto = articoli.id_prodotto ORDER BY pp.ordine IS NULL, pp.ordine, pp.id LIMIT 1 )
		) AS id_tipologia_pubblicazione,
		( SELECT tp.nome FROM tipologie_pubblicazioni AS tp WHERE tp.id = coalesce(
				( SELECT pa.id_tipologia FROM pubblicazioni AS pa WHERE pa.id_articolo = articoli.id ORDER BY pa.ordine IS NULL, pa.ordine, pa.id LIMIT 1 ),
				( SELECT pp.id_tipologia FROM pubblicazioni AS pp WHERE pp.id_prodotto = articoli.id_prodotto ORDER BY pp.ordine IS NULL, pp.ordine, pp.id LIMIT 1 )
			) ) AS pubblicazione,
		-- TIPOLOGIA DI VOCE A LISTINO: SOTTOQUERY, NON JOIN
		--
		-- prima erano tre LEFT JOIN su articoli_caratteristiche piu' un max( CASE ... ) sotto il
		-- GROUP BY. Funziona, ma moltiplica le righe per le caratteristiche di ogni articolo, e
		-- quando quella tabella si riempie la vista non si regge piu': l'08/09/2026, con le 7.580
		-- righe arrivate dalla migrazione del catalogo, la vista e' passata da meno di un secondo
		-- a cinque. La sottoquery scalare da' lo stesso valore e non tocca la cardinalita'
		( SELECT tipo_voce.nome
			FROM articoli_caratteristiche AS ac_tipo
			INNER JOIN caratteristiche AS tipo_voce ON tipo_voce.id = ac_tipo.id_caratteristica
			INNER JOIN caratteristiche AS radice_tipo ON radice_tipo.id = tipo_voce.id_genitore
			WHERE ac_tipo.id_articolo = articoli.id
			AND radice_tipo.nome = 'TIPO DI VOCE A LISTINO'
			LIMIT 1
		) AS tipologia_listino,
		articoli.id,
		articoli.codice,
		articoli.id_prodotto,
		prodotti.nome AS prodotto,
		articoli.ordine,
		articoli.ean,
		articoli.isbn,
		articoli.codice_produttore,
		articoli.id_reparto,
		articoli.id_taglia,
		articoli.id_colore,
		articoli.id_periodicita,
		periodicita.nome AS periodicita,
		articoli.id_tipologia_rinnovo,
		tipologie_rinnovi.nome AS tipologia_rinnovo,
		articoli.larghezza,
		articoli.lunghezza,
		articoli.altezza,
		articoli.id_udm_dimensioni,
		udm_dimensioni.sigla AS udm_dimensioni,
		articoli.peso,
		articoli.id_udm_peso,
		udm_peso.sigla AS udm_peso,
		articoli.volume,
		articoli.id_udm_volume,
		udm_volume.sigla AS udm_volume,
		articoli.capacita,
		articoli.id_udm_capacita,
		udm_capacita.sigla AS udm_capacita,
		articoli.durata,
		articoli.id_udm_durata,
		udm_durata.sigla AS udm_durata,
		concat_ws(
			' ',
			prodotti.nome,
			nullif( articoli.nome, prodotti.nome ),
			coalesce(
				concat(
					concat_ws( 'x', articoli.larghezza, articoli.lunghezza, articoli.altezza ),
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
		) AS nome,
		articoli.note,
		articoli.note_codifica,
		-- CATEGORIE E PREZZI: SOTTOQUERY, NON JOIN PIU' GROUP BY
		--
		-- stessa ragione della sottoquery di tipologia_listino qui sopra, ma il guasto era peggiore:
		-- il GROUP BY impedisce all'ottimizzatore di spingere dentro la vista una condizione
		-- espressa con un SEGNAPOSTO, e il framework interroga sempre con statement preparati.
		-- Misurato l'08/09/2026: SELECT * ... WHERE id = ? passava da 2,36 secondi a 0,032, e un
		-- elenco di venti righe da 2,76 a 0,26 - perche' categorie_prodotti_path(), che e' una
		-- funzione ricorsiva, adesso viene chiamata solo per le righe che si mostrano davvero e
		-- non per tutte quelle della vista.
		--
		-- il coalesce a stringa vuota NON e' pignoleria: con la LEFT JOIN un articolo senza
		-- categorie dava '' e non NULL, perche' categorie_prodotti_path( NULL ) torna '' e il
		-- group_concat trovava comunque una riga. id_categorie invece resta NULL come prima.
		( SELECT group_concat( DISTINCT pc.id_categoria SEPARATOR ' | ' )
			FROM prodotti_categorie AS pc
			WHERE pc.id_prodotto = articoli.id_prodotto
		) AS id_categorie,
		coalesce( ( SELECT group_concat( DISTINCT categorie_prodotti_path( pc.id_categoria ) SEPARATOR ' | ' )
			FROM prodotti_categorie AS pc
			WHERE pc.id_prodotto = articoli.id_prodotto
		), '' ) AS categorie,
		coalesce( ( SELECT group_concat( DISTINCT concat_ws( ' ', l.nome, v.iso4217, format( p.prezzo, 2, 'it_IT' ) ) SEPARATOR ' | ' )
			FROM prezzi AS p
			LEFT JOIN listini AS l ON l.id = p.id_listino
			LEFT JOIN valute AS v ON v.id = l.id_valuta
			WHERE p.id_articolo = articoli.id
		), '' ) AS prezzi,
		coalesce( articoli.data_archiviazione, prodotti.data_archiviazione ) AS data_archiviazione,
		articoli.note_archiviazione,
		articoli.id_account_proprietario,                     --
		articoli.id_gruppo_proprietario,                      --
		articoli.id_diritto_proprietario,                     --
		articoli.id_diritto_gruppo,                           --
		articoli.id_diritto_altri,                            --
		articoli.id_account_inserimento,                      --
		articoli.timestamp_inserimento,                       --
		articoli.id_account_aggiornamento,                    --
		articoli.timestamp_aggiornamento,                     --
		concat_ws(
			' ',
			articoli.ean,
			articoli.codice,
			'/',
			prodotti.nome,
			nullif( articoli.nome, prodotti.nome ),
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
		) AS __label__
	FROM articoli
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto
		LEFT JOIN udm AS udm_dimensioni ON udm_dimensioni.id = articoli.id_udm_dimensioni
		LEFT JOIN udm AS udm_peso ON udm_peso.id = articoli.id_udm_peso
		LEFT JOIN udm AS udm_volume ON udm_volume.id = articoli.id_udm_volume
		LEFT JOIN udm AS udm_capacita ON udm_capacita.id = articoli.id_udm_capacita
		LEFT JOIN udm AS udm_durata ON udm_durata.id = articoli.id_udm_durata
		LEFT JOIN periodicita ON periodicita.id = articoli.id_periodicita
		LEFT JOIN tipologie_rinnovi ON tipologie_rinnovi.id = articoli.id_tipologia_rinnovo
;

-- | 090000001601

-- articoli_caratteristiche_view
-- tipologia: tabella gestita
-- verifica: 2021-05-26 12:01 Fabio Mosti
CREATE OR REPLACE VIEW `articoli_caratteristiche_view` AS
	SELECT
		articoli_caratteristiche.id,
		articoli_caratteristiche.ordine,
		articoli_caratteristiche.id_articolo,
		articoli_caratteristiche.id_caratteristica,
		articoli_caratteristiche.id_lingua,
		caratteristiche.nome AS caratteristica,
		articoli_caratteristiche.valore,
		articoli_caratteristiche.note,
		articoli_caratteristiche.se_assente,
		articoli_caratteristiche.id_account_inserimento,
		articoli_caratteristiche.id_account_aggiornamento,
		concat(
			articoli_caratteristiche.id_articolo,
			' / ',
			caratteristiche.nome
		) AS __label__
	FROM articoli_caratteristiche
		LEFT JOIN caratteristiche ON caratteristiche.id = articoli_caratteristiche.id_caratteristica
;

-- | 090000001701

-- asset_view
CREATE OR REPLACE VIEW `asset_view` AS
	SELECT
		asset.id,
		asset.id_genitore,
		asset.id_tipologia,
		tipologie_asset_path( asset.id_tipologia ) AS tipologia,
		asset.codice,
		asset.nome,
		asset.id_condizione,
		condizioni.nome AS condizione,
		asset.id_produttore,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS produttore,
		asset.modello,
		asset.targa,
		asset.hostname,
		asset.ip_address,
		asset.cespite,
		asset.note,
		asset.data_archiviazione,
		asset.note_archiviazione,
		asset.id_account_proprietario,
		asset.id_gruppo_proprietario,
		asset.id_diritto_proprietario,
		asset.id_diritto_gruppo,
		asset.id_diritto_altri,
		asset.id_account_inserimento,
		asset.timestamp_inserimento,
		asset.id_account_aggiornamento,
		asset.timestamp_aggiornamento,
		concat_ws( ' ', concat( '#', asset.codice ), asset_path( asset.id ) ) AS __label__
	FROM asset
		LEFT JOIN condizioni ON condizioni.id = asset.id_condizione
		LEFT JOIN anagrafica AS a1 ON a1.id = asset.id_produttore
;

-- | 090000001800

-- attivita_view
CREATE OR REPLACE VIEW `attivita_view` AS                     --
	SELECT	                                                  --
		attivita.id,                                          --
		attivita.id_tipologia,                                --
		tipologie_attivita.nome AS tipologia,                 -- nome della tipologia
		attivita.codice,                                      --
		attivita.id_cliente,                                  --
		a2.codice AS codice_cliente,                          -- codice del cliente
		coalesce(                                             --
            a2.denominazione,                                 --
            concat(                                           --
                a2.cognome, ' ', a2.nome                      --
            ), ''                                             --
        ) AS cliente,                                         -- denominazione o cognome e nome del cliente
		attivita.id_contatto,                                 --
		c1.nome AS contatto,                                  -- nome del contatto
		attivita.id_indirizzo,                                --
		indirizzi.indirizzo AS indirizzo,                     -- indirizzo
		attivita.id_luogo,                                    --
		luoghi_path(                                          --
            coalesce(                                         --
                attivita.id_luogo, todo.id_luogo              --
            )                                                 --
        ) AS luogo,                                           -- percorso del luogo
		attivita.id_messaggio,                                --
		attivita.id_asset,                                    --
		concat_ws( ' ', coalesce( asset.codice, asset.id ), asset.nome ) AS asset, -- codice ( o id ) e nome dell'asset su cui si svolge l'attività
        coalesce(                                             --
            attivita.data_attivita,                           --
            attivita.data_programmazione                      --
        ) AS data_riferimento,                                -- data di riferimento per ordinamento
		coalesce(                                             --
            attivita.ora_inizio,                              --
            attivita.ora_inizio_programmazione                --
        ) AS ora_inizio_riferimento,                          -- ora di inizio di riferimento
		coalesce(                                             --
            attivita.ora_fine,                                --
            attivita.ora_fine_programmazione                  --
        ) AS ora_fine_riferimento,                            -- ora di fine di riferimento
		coalesce(                                             --
            a1.denominazione,                                 --
            concat(                                           --
                a1.cognome, ' ', a1.nome                      --
            ),                                                --
            a3.denominazione,                                 --
            concat(                                           --
                a3.cognome, ' ', a3.nome                      --
            ),                                                --
            ''                                                --
        ) AS anagrafica_riferimento,                          -- denominazione o cognome e nome dell'anagrafica di programmazione o di esecuzione
		attivita.data_scadenza,                               --
		attivita.ora_scadenza,                                --
		attivita.data_programmazione,                         --
		attivita.ora_inizio_programmazione,                   --
		attivita.ora_fine_programmazione,                     --
		attivita.id_anagrafica_programmazione,                --
		coalesce(                                             --
            a3.denominazione,                                 --
            concat(                                           --
                a3.cognome, ' ', a3.nome                      --
            ),                                                --
            ''                                                --
        ) AS anagrafica_programmazione,                       -- denominazione o cognome e nome dell'anagrafica di programmazione
		attivita.ore_programmazione,                          --
		attivita.se_confermata,                               --
		attivita.data_attivita,                               --
		day( data_attivita ) as giorno_attivita,              -- giorno di attivita
		month( data_attivita ) as mese_attivita,              -- mese di attivita
		year( data_attivita ) as anno_attivita,               -- anno di attivita
		attivita.ora_inizio,                                  --
		attivita.latitudine_ora_inizio,                       --
		attivita.longitudine_ora_inizio,                      --
		attivita.data_fine,                                   --
		attivita.ora_fine,                                    --
		attivita.latitudine_ora_fine,                         --
		attivita.longitudine_ora_fine,                        --
		attivita.note_fine,                                   --
		attivita.id_anagrafica,                               --
		coalesce(                                             --
            a1.denominazione,                                 --
            concat( a1.cognome, ' ', a1.nome ),               --
            ''                                                --
        ) AS anagrafica,                                      -- denominazione o cognome e nome dell'anagrafica
		attivita.id_account,                                  --
		attivita.ore,                                         --
        da.id_articolo,                                       -- id dell'articolo previsto
        da.quantita AS quantita_prevista,                     -- quantità prevista
		attivita.nome,                                        --
		attivita.id_documento,                                --
		concat(                                               --
			td.sigla,                                         --
			' ',                                              --
			documenti.numero,                                 --
			'/',                                              --
			documenti.sezionale,                              --
			' del ',                                          --
			documenti.data                                    --
		) AS documento,                                       -- tipologia, numero, sezionale e data del documento
		attivita.id_corrispondenza,                           --
		concat_ws(                                            --
            ' ',                                              --
            'da',                                             --
            coalesce(                                         --
                a4.denominazione,                             --
                concat( a4.cognome, ' ', a4.nome ),           --
                ''                                            --
            ),                                                --
            concat(                                           --
                '(',                                          --
                organizzazioni_path(                          --
                    cr.id_organizzazione_mittente             --
                ),                                            --   
                ')'                                           --
            ),                                                --
            tipologie_corrispondenza_path(                    --
                cr.id_tipologia                               --
            ),                                                --
            'per',                                            --
            coalesce(                                         --
                cr.destinatario_denominazione,                --
                concat(                                       --
                    cr.destinatario_cognome,                  --
                    ' ',                                      --
                    cr.destinatario_nome                      --
                ),                                            --
                ''                                            --
            )                                                 --
        ) AS corrispondenza,                                  -- descrizione della corrispondenza
		attivita.id_progetto,                                 --
		progetti.nome AS progetto,                            -- nome del progetto
		attivita.id_contratto,                                --
		concat_ws(                                            --
            ' ',                                              --
            tc.nome,                                          --
            c.nome                                            --
        ) AS contratto,                                       -- tipologia e nome del contratto
		group_concat(                                         --
            DISTINCT                                          --
            if(                                               --
                d.id,                                         --
                categorie_progetti_path( d.id ),              --
                null                                          --
            )                                                 --
            SEPARATOR ' | '                                   --
        ) AS discipline,                                      -- elenco delle discipline del progetto separate da |
		attivita.id_matricola,                                --
        attivita.id_immobile,                                 --
        attivita.id_step,                                     --
        step.nome AS step,                                    -- nome dello step
		attivita.id_pianificazione,                           --
		attivita.id_todo,                                     --
		todo.nome AS todo,                                    -- nome del todo
		attivita.id_mastro_provenienza,                       --
		m1.nome AS mastro_provenienza,                        --
		attivita.id_mastro_destinazione,                      --
		m2.nome AS mastro_destinazione,                       --
		attivita.codice_archivium,                            --
		attivita.token,                                       --
		attivita.id_account_proprietario,                     --
		attivita.id_gruppo_proprietario,                      --
		attivita.id_diritto_proprietario,                     --
		attivita.id_diritto_gruppo,                           --
		attivita.id_diritto_altri,                            --
		attivita.id_account_inserimento,                      --
		attivita.timestamp_inserimento,                       --
		attivita.id_account_aggiornamento,                    --
		attivita.timestamp_aggiornamento,                     --
		attivita.data_archiviazione,                          --
		concat(                                               --
			attivita.nome,                                    --
			' / ',                                            --
			attivita.ore,                                     --
			' / ',                                            --
			coalesce(                                         --
                a1.denominazione,                             --
                concat(                                       --
                    a1.cognome,                               --
                    ' ',                                      --
                    a1.nome                                   --
                ),                                            --
                ''                                            --
            )                                                 --
		) AS __label__                                        -- etichetta per le tendine e le liste
	FROM attivita                                             --
		LEFT JOIN tipologie_attivita                          --
            ON tipologie_attivita.id = attivita.id_tipologia  --
		LEFT JOIN anagrafica AS a1                            --
            ON a1.id = attivita.id_anagrafica                 --
		LEFT JOIN anagrafica AS a2                            --
            ON a2.id = attivita.id_cliente                    --
		LEFT JOIN anagrafica AS a3                            --
            ON a3.id = attivita.id_anagrafica_programmazione  --
		LEFT JOIN anagrafica AS a4                            --
            ON a4.id = attivita.id_corrispondenza             --
		LEFT JOIN contatti AS c1                              --
            ON c1.id = attivita.id_contatto                   --
		LEFT JOIN todo                                        --
            ON todo.id = attivita.id_todo                     --
		LEFT JOIN step                                        --
            ON step.id = attivita.id_step                     --
		LEFT JOIN progetti_categorie AS pc                    --
            ON pc.id_progetto = attivita.id_progetto          --
		LEFT JOIN progetti                                    --
            ON progetti.id = coalesce(                        --
                attivita.id_progetto,                         --
                todo.id_progetto                              --
            )                                                 --
		LEFT JOIN categorie_progetti                          --
            ON categorie_progetti.id = pc.id_categoria        --
		LEFT JOIN categorie_progetti AS d                     --
            ON d.id = pc.id_categoria                         --
                AND d.se_disciplina = 1                       --
		LEFT JOIN indirizzi                                   --
            ON indirizzi.id = attivita.id_indirizzo           --
		LEFT JOIN mastri AS m1                                --
            ON m1.id = attivita.id_mastro_provenienza         --
		LEFT JOIN mastri AS m2                                --
            ON m2.id = attivita.id_mastro_destinazione        --
		LEFT JOIN documenti                                   --
            ON documenti.id = attivita.id_documento           --
		LEFT JOIN tipologie_documenti AS td                   --
            ON td.id = documenti.id_tipologia                 --
		LEFT JOIN contratti AS c                              --
            ON c.id = attivita.id_contratto                   --
		LEFT JOIN tipologie_contratti AS tc                   --
            ON tc.id = c.id_tipologia                         --
		LEFT JOIN corrispondenza AS cr                        --
            ON cr.id = attivita.id_corrispondenza             --
		LEFT JOIN organizzazioni AS o                         --
            ON o.id = cr.id_organizzazione_mittente           --
		LEFT JOIN tipologie_corrispondenza AS tc2             --
            ON tc2.id = cr.id_tipologia                       --
		LEFT JOIN asset                                       --
            ON asset.id = attivita.id_asset                   --
		LEFT JOIN documenti_articoli AS da                    --
            ON da.id = todo.id_documenti_articoli             --
	GROUP BY attivita.id                                      --
;                                                             --

-- | 090000001900

-- attivita_asset_view
CREATE OR REPLACE VIEW `attivita_asset_view` AS
	SELECT
		attivita_asset.id,
		attivita_asset.ordine,
		attivita_asset.id_attivita,
		attivita.nome AS attivita,
		attivita_asset.id_asset,
		asset_path( attivita_asset.id_asset ) AS asset,
		attivita_asset.id_account_inserimento,
		attivita_asset.id_account_aggiornamento,
		concat_ws( ' / ', attivita.nome, asset_path( attivita_asset.id_asset ) ) AS __label__
	FROM attivita_asset
		LEFT JOIN attivita ON attivita.id = attivita_asset.id_attivita
;

-- | 090000002000

-- attivita_matricole_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW attivita_matricole_view AS
	SELECT
		attivita_matricole.id,
		attivita_matricole.ordine,
		attivita_matricole.id_attivita,
		attivita.nome AS attivita,
		attivita_matricole.id_matricola,
		matricole.matricola AS matricola,
		attivita_matricole.id_ruolo,
		ruoli_matricole_path( attivita_matricole.id_ruolo ) AS ruolo,
		attivita_matricole.note,
		attivita_matricole.id_account_inserimento,
		attivita_matricole.id_account_aggiornamento,
 		concat_ws(
			' ',
			attivita.nome,
			matricole.matricola,
			ruoli_matricole_path( attivita_matricole.id_ruolo )
		) AS __label__
	FROM attivita_matricole
		LEFT JOIN attivita ON attivita.id = attivita_matricole.id_attivita
		LEFT JOIN matricole ON matricole.id = attivita_matricole.id_matricola
;

-- | 090000002100

-- audio_view
CREATE OR REPLACE VIEW `audio_view` AS
	SELECT
		audio.id,
		audio.ordine,
		audio.nome,
		audio.id_anagrafica,
		audio.id_annuncio,
		audio.id_prodotto,
		audio.id_articolo,
		audio.id_lingua,
		lingue.nome AS lingua,
		audio.id_indirizzo,
		audio.id_progetto,
		audio.id_immobile,
		audio.id_vano,
		audio.id_pagina,
		audio.id_file,
		audio.id_categoria_prodotti,
		audio.id_marchio,
		audio.id_categoria_marchi,
		audio.id_risorsa,
		audio.id_categoria_risorse,
		audio.id_notizia,
		audio.id_categoria_notizie,
		audio.id_categoria_annunci,
		audio.id_categoria_progetti,
		audio.id_edificio,
		audio.id_valutazione,
		audio.id_video,
		audio.id_immagine,
		audio.id_ruolo,
		ruoli_audio.nome AS ruolo,
		audio.path,
		audio.embed,
		audio.codice_embed,
		audio.embed_custom,
		audio.target,
		audio.note,
		audio.id_account_inserimento,
		audio.id_account_aggiornamento,
		concat(
			ruoli_audio.nome,
			' # ',
			audio.ordine,
			' / ',
			audio.nome
		) AS __label__
	FROM audio
		LEFT JOIN lingue ON lingue.id = audio.id_lingua
		LEFT JOIN ruoli_audio ON ruoli_audio.id = audio.id_ruolo
;

-- | 090000002251

-- badge_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `badge_view` AS
	SELECT
		badge.id,
		badge.id_tipologia,
		tipologie_badge.nome AS tipologia,
		badge.codice,
		badge.nome,
		badge.id_anagrafica,
		concat_ws(
			' ',
			anagrafica.codice,
			coalesce(
				anagrafica.soprannome,
				anagrafica.denominazione,
				concat_ws(' ', coalesce( anagrafica.cognome, ''),
				coalesce( anagrafica.nome, '') ),
				''
			)
		) AS anagrafica,
		badge.id_contratto,
		contratti.nome AS contratto,
		badge.rfid,
		badge.note,
		badge.id_account_proprietario,
		badge.id_gruppo_proprietario,
		badge.id_diritto_proprietario,
		badge.id_diritto_gruppo,
		badge.id_diritto_altri,
		badge.id_account_inserimento,
		badge.id_account_aggiornamento,
		concat_ws(
			' | ',
			lpad( badge.id, 8, 0),
			coalesce( badge.codice, badge.rfid, badge.nome ),
			if(
				badge.id_anagrafica IS NULL,
				'NON ASSEGNATO',
				concat_ws(
					' ',
					anagrafica.codice,
					coalesce(
						anagrafica.soprannome,
						anagrafica.denominazione,
						concat_ws(' ', coalesce( anagrafica.cognome, ''),
						coalesce( anagrafica.nome, '') ),
						''
					)
				)
			)
		) AS __label__
	FROM badge
		LEFT JOIN tipologie_badge ON tipologie_badge.id = badge.id_tipologia
		LEFT JOIN anagrafica ON anagrafica.id = badge.id_anagrafica
		LEFT JOIN contratti ON contratti.id = badge.id_contratto
;

-- | 090000002301

-- banner_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `banner_view` AS
	SELECT
		banner.id,
		banner.id_tipologia,
		tipologie_banner_path( banner.id_tipologia ) AS tipologia,
		banner.ordine,
		banner.nome,
		banner.id_inserzionista,
		coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS inserzionista,
		banner.id_affiliazione,
		contratti.nome AS affiliazione,
		banner.larghezza,
		banner.altezza,
		banner.note,
		banner.id_account_inserimento,
		banner.id_account_aggiornamento,
		concat( banner.nome, ' ', banner.larghezza, 'x', banner.altezza ) AS __label__
	FROM banner
		LEFT JOIN anagrafica ON anagrafica.id = banner.id_inserzionista
		LEFT JOIN contratti ON contratti.id = banner.id_affiliazione
	;

-- | 090000002401

-- banner_azioni
-- tipologia: tabella gestita
-- verifica: 2022-07-21 10:22 Chiara GDL
CREATE OR REPLACE VIEW `banner_azioni_view` AS
	SELECT
		banner_azioni.id,
		banner_azioni.id_banner,
		banner_azioni.id_pagina,
		banner_azioni.azione,
		banner_azioni.timestamp_azione,
		banner_azioni.token,
		banner_azioni.id_account_inserimento,
		banner_azioni.id_account_aggiornamento,
		concat(
			banner_azioni.azione,
			' di ',
			banner.nome
		) AS __label__
	FROM banner_azioni
		LEFT JOIN banner ON banner.id = banner_azioni.id_banner
;

-- | 090000002501

-- banner_pagine_view
-- tipologia: tabella gestita
-- verifica: 2022-07-21 10:22 Chiara GDL
CREATE OR REPLACE VIEW `banner_pagine_view` AS
	SELECT
		banner_pagine.id,
		banner_pagine.id_banner,
		banner_pagine.id_pagina,
		banner_pagine.se_presente,
		banner_pagine.id_account_inserimento,
		banner_pagine.id_account_aggiornamento,
		concat(
			banner.nome,
			' / ',
			pagine_path( banner_pagine.id_pagina ),
			' / ',
			coalesce( banner_pagine.se_presente, 0 )
		) AS __label__
	FROM banner_pagine
		LEFT JOIN banner ON banner.id = banner_pagine.id_banner
;

-- | 090000002601

-- banner_zone_view
-- tipologia: tabella gestita
-- verifica: 2022-08-04 10:22 Chiara GDL
CREATE OR REPLACE VIEW `banner_zone_view` AS
	SELECT
		banner_zone.id,
		banner_zone.ordine,
		banner_zone.id_banner,
		banner_zone.id_zona,
		banner_zone.id_account_inserimento,
		banner_zone.id_account_aggiornamento,
		concat(
			banner.nome,
			' / ',
			zone_path( banner_zone.id_zona )
		) AS __label__
	FROM banner_zone
		LEFT JOIN banner ON banner.id = banner_zone.id_banner
;

-- | 090000002651

-- barcode_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `barcode_view` AS
	SELECT
		barcode.id,
		barcode.id_articolo,
		concat_ws( ' ', prodotti.nome, articoli.nome ) AS articolo,
		coalesce( barcode.id_prodotto, articoli.id_prodotto ) AS id_prodotto,
		prodotti.nome AS prodotto,
		barcode.barcode,
		barcode.id_udm,
		udm.sigla AS udm,
		barcode.quantita,
		barcode.note,
		barcode.id_account_inserimento,
		barcode.id_account_aggiornamento,
		concat_ws(
			' / ',
			concat_ws( ' ', prodotti.nome, articoli.nome ),
			barcode.barcode,
			concat_ws( ' ', barcode.quantita, udm.sigla )
		) AS __label__
	FROM barcode
		LEFT JOIN articoli ON articoli.id = barcode.id_articolo
		LEFT JOIN prodotti ON prodotti.id = coalesce( barcode.id_prodotto, articoli.id_prodotto )
		LEFT JOIN udm ON udm.id = barcode.id_udm
;

-- | 090000002701

-- campagne_view
CREATE OR REPLACE VIEW `campagne_view` AS
	SELECT
		campagne.id,
		campagne.id_genitore,
		campagne.id_tipologia,
		tipologie_campagne_path( campagne.id_tipologia ) AS tipologia,
		campagne.ordine,
		campagne.codice,
		campagne.nome,
		campagne.id_valuta,
		valute.iso4217 AS valuta,
		campagne.testo,
		campagne.note,
		campagne.budget,
		campagne.utm_id,
		campagne.utm_source,
		campagne.utm_medium,
		campagne.utm_campaign,
		campagne.utm_term,
		campagne.utm_content,
		campagne.data_inizio,
		campagne.data_fine,
		( SELECT count( contatti.id ) FROM contatti WHERE contatti.id_campagna = campagne.id ) AS n_contatti,
		( SELECT count( carrelli.id ) FROM carrelli WHERE carrelli.id_campagna = campagne.id ) AS n_carrelli,
		campagne.id_account_proprietario,
		campagne.id_gruppo_proprietario,
		campagne.id_diritto_proprietario,
		campagne.id_diritto_gruppo,
		campagne.id_diritto_altri,
		campagne.id_account_inserimento,
		campagne.id_account_aggiornamento,
		campagne_path( campagne.id ) AS __label__
	FROM campagne
		LEFT JOIN valute ON valute.id = campagne.id_valuta
;

-- | 090000002900

-- caratteristiche_view
CREATE OR REPLACE VIEW `caratteristiche_view` AS
	SELECT
		caratteristiche.id,
		caratteristiche.id_genitore,
		caratteristiche.ordine,
		caratteristiche.codice,
		caratteristiche.nome,
		caratteristiche.font_awesome,
		caratteristiche.html_entity,
		caratteristiche.se_prodotti,
		caratteristiche.se_articoli,
		caratteristiche.se_immobili,
		caratteristiche.se_edifici,
		caratteristiche.se_indirizzi,
		caratteristiche.se_vani,
		caratteristiche.se_valutazioni,
		caratteristiche.id_account_inserimento,
		caratteristiche.id_account_aggiornamento,
		caratteristiche_path(
            caratteristiche.id
        ) AS __label__
	FROM caratteristiche
;

-- | 090000003001

-- caratteristiche_prodotti_view
--
-- l'albero delle caratteristiche con i nomi di colonna di caratteristiche_prodotti; l'etichetta e' il PERCORSO, come
-- per tutte le viste ad albero: senza il gruppo davanti, in un elenco "Attacco mandrino" compare quattro volte
-- identico e non si sa quale scegliere
--
-- NOTA solo-legacy come caratteristiche_prodotti ( vedi sopra ): la legge il REST /api/caratteristiche_prodotti per la
-- tendina del form delle caratteristiche di _4100.prodotti; NULL AS se_categoria e' uscita il 12/11/2026, la colonna
-- non esiste piu' da nessuna parte
CREATE OR REPLACE VIEW `caratteristiche_prodotti_view` AS
	SELECT
		caratteristiche.id,
		caratteristiche.id_genitore,
		caratteristiche.nome,
		caratteristiche.html_entity,
		caratteristiche.font_awesome,
		caratteristiche.se_prodotti AS se_prodotto,
		caratteristiche.se_articoli AS se_articolo,
		caratteristiche.id_account_inserimento,
		caratteristiche.id_account_aggiornamento,
		caratteristiche_path(
            caratteristiche.id
        ) AS __label__
	FROM caratteristiche
;

-- | 090000003002

-- carrelli_view
-- tipologia: tabella gestita
-- verifica: 2026-11-11 punto 6, riga 243
CREATE OR REPLACE VIEW `carrelli_view` AS
	SELECT
		carrelli.id,
		carrelli.codice,
		carrelli.nome,
		carrelli.id_sito,
		coalesce( carrelli.intestazione_nome, carrelli.destinatario_nome ) AS cliente_nome,
		coalesce( carrelli.intestazione_cognome, carrelli.destinatario_cognome ) AS cliente_cognome,
		coalesce( carrelli.intestazione_denominazione, carrelli.destinatario_denominazione ) AS cliente_denominazione,
		coalesce( carrelli.intestazione_mail, carrelli.destinatario_mail ) AS cliente_mail,
		coalesce( carrelli.intestazione_mobile, carrelli.destinatario_mobile ) AS cliente_mobile,
		carrelli.id_listino,
		carrelli.id_zona,
		carrelli.id_campagna,
		carrelli.id_reseller,
		carrelli.id_affiliato,
		carrelli.id_affiliazione,
		carrelli.session,
		carrelli.fatturazione_id_tipologia_documento,
		carrelli.fatturazione_sezionale,
		carrelli.fatturazione_strategia,
		carrelli.note_fatturazione,
		carrelli.prezzo_netto_totale,
		carrelli.prezzo_lordo_totale,
		carrelli.costo_spedizione_netto,
		carrelli.costo_spedizione_lordo,
		carrelli.sconto_percentuale,
		carrelli.sconto_valore,
		carrelli.id_coupon,
		carrelli.codice_coupon,
		carrelli.sconto_percentuale_coupon,
		carrelli.sconto_valore_coupon,
		carrelli.prezzo_netto_finale,
		carrelli.prezzo_lordo_finale,
		carrelli.provider_checkout,
		carrelli.timestamp_checkout,
		from_unixtime( carrelli.timestamp_checkout, '%Y-%m-%d %H:%i' ) AS data_ora_checkout,
		carrelli.provider_pagamento,
		carrelli.timestamp_pagamento,
		from_unixtime( carrelli.timestamp_pagamento, '%Y-%m-%d %H:%i' ) AS data_ora_pagamento,
		carrelli.codice_pagamento,
		carrelli.ordine_pagamento,
		carrelli.status_pagamento,
		carrelli.importo_pagamento,
		carrelli.utm_id,
		carrelli.utm_source,
		carrelli.utm_medium,
		carrelli.utm_campaign,
		carrelli.utm_term,
		carrelli.utm_content,
		carrelli.spam_score,
		carrelli.spam_check,
		carrelli.destinatario_nome,
		carrelli.destinatario_cognome,
		carrelli.destinatario_denominazione,
		carrelli.destinatario_id_tipologia_anagrafica,
		carrelli.destinatario_id_anagrafica,
		carrelli.destinatario_id_account,
		carrelli.destinatario_indirizzo,
		carrelli.destinatario_cap,
		carrelli.destinatario_citta,
		carrelli.destinatario_id_comune,
		carrelli.destinatario_id_provincia,
		carrelli.destinatario_id_stato,
		carrelli.destinatario_telefono,
		carrelli.destinatario_mobile,
		carrelli.destinatario_fax,
		carrelli.destinatario_mail,
		carrelli.destinatario_codice_fiscale,
		carrelli.destinatario_partita_iva,
		carrelli.destinatario_id_comune_nascita,
		carrelli.destinatario_id_provincia_nascita,
		carrelli.destinatario_id_stato_nascita,
		carrelli.destinatario_giorno_nascita,
		carrelli.destinatario_mese_nascita,
		carrelli.destinatario_anno_nascita,
		coalesce( concat( carrelli.destinatario_nome, ' ', carrelli.destinatario_cognome ), carrelli.destinatario_denominazione ) AS destinatario,
		carrelli.intestazione_nome,
		carrelli.intestazione_cognome,
		carrelli.intestazione_denominazione,
		carrelli.intestazione_id_tipologia_anagrafica,
		carrelli.intestazione_id_anagrafica,
		carrelli.intestazione_id_account,
		carrelli.intestazione_indirizzo,
		carrelli.intestazione_cap,
		carrelli.intestazione_citta,
		carrelli.intestazione_id_comune,
		carrelli.intestazione_id_provincia,
		carrelli.intestazione_id_stato,
		carrelli.intestazione_telefono,
		carrelli.intestazione_mobile,
		carrelli.intestazione_fax,
		carrelli.intestazione_mail,
		carrelli.intestazione_codice_fiscale,
		carrelli.intestazione_partita_iva,
		carrelli.intestazione_sdi,
		carrelli.intestazione_pec,
		carrelli.intestazione_id_comune_nascita,
		carrelli.intestazione_id_provincia_nascita,
		carrelli.intestazione_id_stato_nascita,
		carrelli.intestazione_giorno_nascita,
		carrelli.intestazione_mese_nascita,
		carrelli.intestazione_anno_nascita,
		coalesce( concat( carrelli.intestazione_nome, ' ', carrelli.intestazione_cognome ), carrelli.intestazione_denominazione ) AS intestazione,
		carrelli.id_account_evasione,
		carrelli.timestamp_evasione,
		from_unixtime( carrelli.timestamp_evasione, '%Y-%m-%d %H:%i' ) AS data_ora_evasione,
		carrelli.note_evasione,
		carrelli.id_account_inserimento,
		carrelli.timestamp_inserimento,
		from_unixtime( carrelli.timestamp_inserimento, '%Y-%m-%d %H:%i' ) AS data_ora_inserimento,
		carrelli.id_account_aggiornamento,
		carrelli.timestamp_aggiornamento,
		from_unixtime( carrelli.timestamp_aggiornamento, '%Y-%m-%d %H:%i' ) AS data_ora_aggiornamento,
		coalesce( carrelli.codice, carrelli.id ) AS __label__
	FROM carrelli;

-- | 090000003051

-- carrelli_articoli_view
-- tipologia: tabella gestita
-- verifica: 2026-10-12 punto 6, riga 29
CREATE OR REPLACE VIEW `carrelli_articoli_view` AS
	SELECT
		carrelli_articoli.id,
		carrelli_articoli.ordine,
		carrelli_articoli.id_carrello,
		carrelli_articoli.id_articolo,
		carrelli_articoli.id_listino,
		carrelli_articoli.id_iva,
		carrelli_articoli.id_pagamento,
		carrelli_articoli.id_rinnovo,
		carrelli_articoli.id_mastro_provenienza,
		carrelli_articoli.categorie,
		carrelli_articoli.prodotto,
		carrelli_articoli.descrizione,
		carrelli_articoli.prezzo_netto_unitario,
		carrelli_articoli.prezzo_lordo_unitario,
		carrelli_articoli.quantita,
		carrelli_articoli.prezzo_netto_totale,
		carrelli_articoli.prezzo_lordo_totale,
		carrelli_articoli.costo_spedizione_netto,
		carrelli_articoli.costo_spedizione_lordo,
		carrelli_articoli.sconto_percentuale,
		carrelli_articoli.sconto_valore,
		carrelli_articoli.id_coupon,
		carrelli_articoli.coupon_percentuale,
		carrelli_articoli.coupon_valore,
		carrelli_articoli.prezzo_netto_finale,
		carrelli_articoli.prezzo_lordo_finale,
		carrelli_articoli.note,
		carrelli_articoli.destinatario_nome,
		carrelli_articoli.destinatario_cognome,
		carrelli_articoli.destinatario_denominazione,
		carrelli_articoli.destinatario_id_tipologia_anagrafica,
		carrelli_articoli.destinatario_id_anagrafica,
		carrelli_articoli.destinatario_id_account,
		carrelli_articoli.destinatario_indirizzo,
		carrelli_articoli.destinatario_cap,
		carrelli_articoli.destinatario_citta,
		carrelli_articoli.destinatario_id_comune,
		carrelli_articoli.destinatario_id_provincia,
		carrelli_articoli.destinatario_id_stato,
		carrelli_articoli.destinatario_telefono,
		carrelli_articoli.destinatario_mobile,
		carrelli_articoli.destinatario_fax,
		carrelli_articoli.destinatario_mail,
		carrelli_articoli.destinatario_codice_fiscale,
		carrelli_articoli.destinatario_partita_iva,
		carrelli_articoli.destinatario_id_comune_nascita,
		carrelli_articoli.destinatario_id_provincia_nascita,
		carrelli_articoli.destinatario_id_stato_nascita,
		carrelli_articoli.destinatario_giorno_nascita,
		carrelli_articoli.destinatario_mese_nascita,
		carrelli_articoli.destinatario_anno_nascita,
		carrelli_articoli.id_account_evasione,
		carrelli_articoli.note_evasione,
		carrelli_articoli.id_account_inserimento,
		carrelli_articoli.id_account_aggiornamento,
		concat_ws(
			' / ',
			carrelli_articoli.id_carrello,
			carrelli_articoli.id_articolo
		) AS __label__
	FROM carrelli_articoli;

-- | 090000003061

-- carrelli_consensi_view
-- tipologia: tabella gestita
-- verifica: 2026-10-12 punto 6, riga 30
CREATE OR REPLACE VIEW `carrelli_consensi_view` AS
	SELECT
		carrelli_consensi.id,
		carrelli_consensi.ordine,
		carrelli_consensi.id_carrello,
		carrelli_consensi.id_anagrafica,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		carrelli_consensi.id_account,
		carrelli_consensi.id_consenso,
		consensi.nome AS consenso,
		carrelli_consensi.note,
		carrelli_consensi.se_prestato,
		carrelli_consensi.timestamp_consenso,
		carrelli_consensi.id_account_inserimento,
		carrelli_consensi.id_account_aggiornamento,
		concat( 'consenso ', coalesce( consensi.nome, carrelli_consensi.id_consenso ), ' carrello #', coalesce( carrelli.codice, carrelli_consensi.id_carrello, '' ) ) AS __label__
	FROM carrelli_consensi
		LEFT JOIN anagrafica AS a1 ON a1.id = carrelli_consensi.id_anagrafica
		LEFT JOIN carrelli ON carrelli.id = carrelli_consensi.id_carrello
		LEFT JOIN consensi ON consensi.id = carrelli_consensi.id_consenso;

-- | 090000003071

-- carrelli_documenti_view
-- tipologia: tabella gestita
-- verifica: 2022-08-22 11:45 Chiara GDL
CREATE OR REPLACE VIEW carrelli_documenti_view AS
	SELECT
		carrelli_documenti.id,
		carrelli_documenti.id_carrello,
		carrelli_documenti.id_documento,
		carrelli_documenti.id_account_inserimento,
		carrelli_documenti.id_account_aggiornamento,
		concat_ws(
			' / ',
			carrelli_documenti.id_carrello,
			carrelli_documenti.id_documento
		) AS __label__
	FROM carrelli_documenti
;

-- | 090000003081

-- casse_previdenziali_view
-- tipologia: tabella standard
-- funzione: espone le casse previdenziali con l'etichetta codice - nome per le tendine dei dati fiscali
CREATE OR REPLACE VIEW `casse_previdenziali_view` AS
	SELECT
		casse_previdenziali.id,
		casse_previdenziali.codice,
		casse_previdenziali.nome,
		concat( casse_previdenziali.codice, ' - ', casse_previdenziali.nome ) AS __label__
	FROM casse_previdenziali
;

-- | 090000003100

-- categorie_anagrafica_view
CREATE OR REPLACE VIEW categorie_anagrafica_view AS           --
	SELECT                                                    --
		categorie_anagrafica.id,                              --
		categorie_anagrafica.id_genitore,                     --
		categorie_anagrafica.ordine,                          --
		categorie_anagrafica.codice,                          --
		categorie_anagrafica.nome,                            --
		categorie_anagrafica.se_lead,                         --
		categorie_anagrafica.se_prospect,                     --
		categorie_anagrafica.se_cliente,                      --
		categorie_anagrafica.se_fornitore,                    --
		categorie_anagrafica.se_produttore,                   --
		categorie_anagrafica.se_corriere,                     --
		categorie_anagrafica.se_collaboratore,                --
		categorie_anagrafica.se_interno,                      --
		categorie_anagrafica.se_esterno,                      --
		categorie_anagrafica.se_concorrente,                  --
		categorie_anagrafica.se_partner,                      --
		categorie_anagrafica.se_gestita,                      --
		categorie_anagrafica.se_amministrazione,              --
		categorie_anagrafica.se_produzione,                   --
		categorie_anagrafica.se_commerciale,                  --
		categorie_anagrafica.se_logistica,                    --
		categorie_anagrafica.se_annunci,                      --
		categorie_anagrafica.se_contratti,                    --
		categorie_anagrafica.se_didattica,                    --
		categorie_anagrafica.se_immobili,                     --
		categorie_anagrafica.se_notizie,                      --
		categorie_anagrafica.se_organizzazioni,               --
		categorie_anagrafica.se_progetti,                     --
		categorie_anagrafica.se_relazioni,                    --
		categorie_anagrafica.se_risorse,                      --
		count( c1.id ) AS figli,                              -- conteggio dei figli
		count( ac.id ) AS membri,                             -- conteggio dei membri
		categorie_anagrafica.id_account_inserimento,          --
		categorie_anagrafica.id_account_aggiornamento,        --
	 	categorie_anagrafica_path(                            --
            categorie_anagrafica.id ) AS __label__            -- etichetta per le tendine e le liste
	FROM categorie_anagrafica                                 --
		LEFT JOIN categorie_anagrafica AS c1                  --
            ON c1.id_genitore = categorie_anagrafica.id       --
		LEFT JOIN anagrafica_categorie AS ac                  --
            ON ac.id_categoria = categorie_anagrafica.id      --
	GROUP BY categorie_anagrafica.id                          --
;                                                             --

-- | 090000003301

-- categorie_annunci
CREATE OR REPLACE VIEW categorie_annunci_view AS
	SELECT
		categorie_annunci.id,
		categorie_annunci.id_genitore,
		categorie_annunci.ordine,
		categorie_annunci.codice,
		categorie_annunci.nome,
		categorie_annunci.template,
		categorie_annunci.schema_html,
		categorie_annunci.tema_css,
		categorie_annunci.se_sitemap,
		categorie_annunci.se_cacheable,
		categorie_annunci.id_sito,
		categorie_annunci.id_pagina,
		categorie_annunci.data_archiviazione,
		count( c1.id ) AS figli,
		count( annunci_categorie.id ) AS membri,
		categorie_annunci.id_account_inserimento,
		categorie_annunci.id_account_aggiornamento,
		categorie_annunci_path( categorie_annunci.id ) AS __label__
	FROM categorie_annunci
		LEFT JOIN categorie_annunci AS c1 ON c1.id_genitore = categorie_annunci.id
		LEFT JOIN annunci_categorie ON annunci_categorie.id_categoria = categorie_annunci.id
	GROUP BY categorie_annunci.id
;

-- | 090000003400

-- categorie_conversazioni_view
CREATE OR REPLACE VIEW categorie_conversazioni_view AS
	SELECT
		categorie_conversazioni.id,
		categorie_conversazioni.id_genitore,
		categorie_conversazioni.ordine,
		categorie_conversazioni.codice,
		categorie_conversazioni.nome,
		count( c1.id ) AS figli,
		count( conversazioni_categorie.id ) AS membri,
		categorie_conversazioni.id_account_inserimento,
		categorie_conversazioni.id_account_aggiornamento,
		categorie_conversazioni_path( categorie_conversazioni.id ) AS __label__
	FROM categorie_conversazioni
		LEFT JOIN categorie_conversazioni AS c1 ON c1.id_genitore = categorie_conversazioni.id
		LEFT JOIN conversazioni_categorie ON conversazioni_categorie.id_categoria = categorie_conversazioni.id
	GROUP BY categorie_conversazioni.id
;

-- | 090000003500

-- categorie_marchi_view
CREATE OR REPLACE VIEW categorie_marchi_view AS
	SELECT
		categorie_marchi.id,
		categorie_marchi.id_genitore,
		categorie_marchi.ordine,
		categorie_marchi.codice,
		categorie_marchi.nome,
		categorie_marchi.template,
		categorie_marchi.schema_html,
		categorie_marchi.tema_css,
		categorie_marchi.se_sitemap,
		categorie_marchi.se_cacheable,
		categorie_marchi.id_sito,
		categorie_marchi.id_pagina,
		categorie_marchi.data_archiviazione,
		count( c1.id ) AS figli,
		count( marchi_categorie.id ) AS membri,
		categorie_marchi.id_account_inserimento,
		categorie_marchi.id_account_aggiornamento,
		categorie_marchi_path( categorie_marchi.id ) AS __label__
	FROM categorie_marchi
		LEFT JOIN categorie_marchi AS c1 ON c1.id_genitore = categorie_marchi.id
		LEFT JOIN marchi_categorie ON marchi_categorie.id_categoria = categorie_marchi.id
	GROUP BY categorie_marchi.id
;

-- | 090000003700

-- categorie_notizie_view
CREATE OR REPLACE VIEW categorie_notizie_view AS
	SELECT
		categorie_notizie.id,
		categorie_notizie.id_genitore,
		categorie_notizie.ordine,
		categorie_notizie.codice,
		categorie_notizie.nome,
		categorie_notizie.template,
		categorie_notizie.schema_html,
		categorie_notizie.tema_css,
		categorie_notizie.se_sitemap,
		categorie_notizie.se_cacheable,
		categorie_notizie.id_sito,
		categorie_notizie.id_pagina,
		categorie_notizie.data_archiviazione,
		count( c1.id ) AS figli,
		count( notizie_categorie.id ) AS membri,
		categorie_notizie.id_account_inserimento,
		categorie_notizie.id_account_aggiornamento,
		categorie_notizie_path( categorie_notizie.id ) AS __label__
	FROM categorie_notizie
		LEFT JOIN categorie_notizie AS c1 ON c1.id_genitore = categorie_notizie.id
		LEFT JOIN notizie_categorie ON notizie_categorie.id_categoria = categorie_notizie.id
	GROUP BY categorie_notizie.id
;

-- | 090000003900

-- categorie_prodotti_view
CREATE OR REPLACE VIEW categorie_prodotti_view AS
	SELECT
		categorie_prodotti.id,
		categorie_prodotti.id_genitore,
		categorie_prodotti.ordine,
		categorie_prodotti.codice,
		categorie_prodotti.nome,
		categorie_prodotti.template,
		categorie_prodotti.schema_html,
		categorie_prodotti.tema_css,
		categorie_prodotti.se_sitemap,
		categorie_prodotti.se_cacheable,
		categorie_prodotti.id_sito,
		categorie_prodotti.id_pagina,
		categorie_prodotti.data_archiviazione,
		count( c1.id ) AS figli,
		count( prodotti_categorie.id ) AS membri,
		categorie_prodotti.id_account_inserimento,
		categorie_prodotti.id_account_aggiornamento,
		categorie_prodotti_path( categorie_prodotti.id ) AS __label__
	FROM categorie_prodotti
		LEFT JOIN categorie_prodotti AS c1 ON c1.id_genitore = categorie_prodotti.id
		LEFT JOIN prodotti_categorie ON prodotti_categorie.id_categoria = categorie_prodotti.id
	GROUP BY categorie_prodotti.id
;

-- | 090000004301

-- categorie_progetti_view
CREATE OR REPLACE VIEW categorie_progetti_view AS
	SELECT
		categorie_progetti.id,
		categorie_progetti.id_genitore,
		categorie_progetti.ordine,
		categorie_progetti.codice,
		categorie_progetti.nome,
		categorie_progetti.se_ordinario,
		categorie_progetti.se_straordinario,
		categorie_progetti.se_disciplina,
		categorie_progetti.se_classe,
		categorie_progetti.se_fascia,
		categorie_progetti.template,
		categorie_progetti.schema_html,
		categorie_progetti.tema_css,
		categorie_progetti.se_sitemap,
		categorie_progetti.se_cacheable,
		categorie_progetti.id_sito,
		categorie_progetti.id_pagina,
		categorie_progetti.data_archiviazione,
		count( c1.id ) AS figli,
		count( progetti_categorie.id ) AS membri,
		categorie_progetti.id_account_inserimento,
		categorie_progetti.id_account_aggiornamento,
		categorie_progetti_path( categorie_progetti.id ) AS __label__
	FROM categorie_progetti
		LEFT JOIN categorie_progetti AS c1 ON c1.id_genitore = categorie_progetti.id
		LEFT JOIN progetti_categorie ON progetti_categorie.id_categoria = categorie_progetti.id
	GROUP BY categorie_progetti.id
;

-- | 090000004501

-- categorie_risorse_view
CREATE OR REPLACE VIEW categorie_risorse_view AS
	SELECT
		categorie_risorse.id,
		categorie_risorse.id_genitore,
		categorie_risorse.ordine,
		categorie_risorse.codice,
		categorie_risorse.nome,
		categorie_risorse.template,
		categorie_risorse.schema_html,
		categorie_risorse.tema_css,
		categorie_risorse.se_sitemap,
		categorie_risorse.se_cacheable,
		categorie_risorse.id_sito,
		categorie_risorse.id_pagina,
		categorie_risorse.data_archiviazione,
		count( c1.id ) AS figli,
		count( risorse_categorie.id ) AS membri,
		categorie_risorse.id_account_inserimento,
		categorie_risorse.id_account_aggiornamento,
		categorie_risorse_path( categorie_risorse.id ) AS __label__
	FROM categorie_risorse
		LEFT JOIN categorie_risorse AS c1 ON c1.id_genitore = categorie_risorse.id
		LEFT JOIN risorse_categorie ON risorse_categorie.id_categoria = categorie_risorse.id
	GROUP BY categorie_risorse.id
;

-- | 090000004601

-- causali_view
CREATE OR REPLACE VIEW causali_view AS
	SELECT
		causali.id,
		causali.nome,
		causali.se_trasporto,
		causali.id_account_inserimento,
		causali.id_account_aggiornamento,
		causali.nome AS __label__
	FROM causali
;

-- | 090000004701
-- certificazioni_view
CREATE OR REPLACE VIEW certificazioni_view AS
	SELECT
		certificazioni.id,
		certificazioni.nome,
		certificazioni.se_identificazione,
		certificazioni.se_medico,
		certificazioni.se_sportivo,
		certificazioni.se_agonistico,
		certificazioni.se_didattica,
		certificazioni.se_immobili,
		certificazioni.nome AS __label__
	FROM certificazioni
;

-- | 090000004801

-- chiavi_view
CREATE OR REPLACE VIEW chiavi_view AS
	SELECT
		chiavi.id,
		chiavi.id_tipologia,
		tipologie_chiavi.nome AS tipologia,
		chiavi.codice,
		chiavi.nome,
		chiavi.id_licenza,
		licenze.nome AS licenza,
		chiavi.seriale,
		chiavi.id_account_proprietario,
		chiavi.id_gruppo_proprietario,
		chiavi.id_diritto_proprietario,
		chiavi.id_diritto_gruppo,
		chiavi.id_diritto_altri,
		chiavi.id_account_inserimento,
		chiavi.id_account_aggiornamento,
		chiavi.nome AS __label__
	FROM chiavi
		LEFT JOIN tipologie_chiavi ON tipologie_chiavi.id = chiavi.id_tipologia
		LEFT JOIN licenze ON licenze.id = chiavi.id_licenza
;

-- | 090000005001

-- classi_energetiche_view
CREATE OR REPLACE VIEW classi_energetiche_view AS
	SELECT
		classi_energetiche.id,
		classi_energetiche.nome,
		classi_energetiche.ep_min,
		classi_energetiche.ep_max,
		classi_energetiche.hex,
		classi_energetiche.nome AS __label__
	FROM classi_energetiche
;

-- | 090000005101

-- colori_view
-- tipologia: tabella assistita
CREATE OR REPLACE VIEW `colori_view` AS
	SELECT
		colori.id,
		colori.id_genitore,
		colori.nome,
		colori.codice_css,
		colori.hex,
		colori.r,
		colori.g,
		colori.b,
		colori.ral,
		colori.pantone,
		colori.c,
		colori.m,
		colori.y,
		colori.k,
		colori.css,
		colori.id_account_inserimento,
		colori.id_account_aggiornamento,
		colori_path( colori.id ) AS __label__
	FROM colori
;

-- | 090000005300

-- comuni_view
CREATE OR REPLACE VIEW comuni_view AS                         --
	SELECT                                                    --
		comuni.id,                                            --
		comuni.id_provincia,                                  --
		provincie.nome AS provincia,                          --
		provincie.sigla AS sigla_provincia,                   --
		provincie.id_regione,                                 --
		regioni.nome AS regione,                              --
		regioni.id_stato,                                     --
		stati.nome AS stato,                                  --
		comuni.nome,                                          --
		comuni.codice_istat,                                  --
		comuni.codice_catasto,                                --
		comuni.data_archiviazione,                            --
		comuni.id_successore,                                 --
		concat(                                               --
			comuni.nome, ' ',                                 --
			coalesce(                                         --
                concat( '(', provincie.sigla, ') '),          --
                ' '                                           --
            ),                                                --
			stati.nome                                        --
		) AS __label__                                        -- etichetta per le tendine e le liste
	FROM comuni                                               --
		INNER JOIN provincie                                  --
            ON provincie.id = comuni.id_provincia             --
		INNER JOIN regioni                                    --
            ON regioni.id = provincie.id_regione              --
		INNER JOIN stati                                      --
            ON stati.id = regioni.id_stato                    --
;                                                             --

-- | 090000006000

-- condizioni_pagamento_view
-- tipologia: tabella standard
-- funzione: espone le condizioni di pagamento con l'etichetta codice - nome per le tendine dei documenti
CREATE OR REPLACE VIEW `condizioni_pagamento_view` AS
	SELECT
		condizioni_pagamento.id,
		condizioni_pagamento.codice,
		condizioni_pagamento.nome,
		condizioni_pagamento.note,
		concat( condizioni_pagamento.codice, ' - ', condizioni_pagamento.nome ) AS __label__
	FROM condizioni_pagamento
;

-- | 090000006001

-- condizioni_view
CREATE OR REPLACE VIEW condizioni_view AS
	SELECT
		condizioni.id,
		condizioni.nome,
		condizioni.se_asset,
		condizioni.se_catalogo,
		condizioni.se_immobili,
		condizioni.nome AS __label__
	FROM condizioni
;

-- | 090000006200

-- consensi_view
-- tipologia: tabella standard
-- funzione: espone i consensi con il nome come etichetta per le tendine dei form privacy
CREATE OR REPLACE VIEW `consensi_view` AS
	SELECT
		consensi.id,
		consensi.codice,
		consensi.nome,
		consensi.note,
		consensi.nome AS __label__
	FROM consensi
;

-- | 090000006300

-- consensi_moduli_view
-- tipologia: tabella assistita
-- funzione: espone i consensi chiesti dai moduli col codice e il nome del consenso e la lingua
CREATE OR REPLACE VIEW `consensi_moduli_view` AS
	SELECT
		consensi_moduli.id,
		consensi_moduli.ordine,
		consensi_moduli.nome,
		consensi_moduli.id_lingua,
		lingue.ietf AS lingua,
		consensi_moduli.id_consenso,
		consensi.codice AS codice_consenso,
		consensi.nome AS consenso,
		consensi_moduli.modulo,
		consensi_moduli.azione,
		consensi_moduli.informativa,
		consensi_moduli.pagina,
		consensi_moduli.note,
		consensi_moduli.se_richiesto,
		consensi_moduli.id_account_inserimento,
		consensi_moduli.id_account_aggiornamento,
		concat_ws( ' ', consensi_moduli.modulo, lingue.ietf, consensi.nome ) AS __label__
	FROM consensi_moduli
		LEFT JOIN consensi ON consensi.id = consensi_moduli.id_consenso
		LEFT JOIN lingue ON lingue.id = consensi_moduli.id_lingua
;

-- | 090000006500

-- consensi_contatti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 51
CREATE OR REPLACE VIEW `consensi_contatti_view` AS
	SELECT
		consensi_contatti.id,
		consensi_contatti.ordine,
		consensi_contatti.id_contatto,
		consensi_contatti.id_consenso,
		consensi.nome AS consenso,
		consensi_contatti.modulo,
		consensi_contatti.note,
		consensi_contatti.se_prestato,
		consensi_contatti.timestamp_consenso,
		consensi_contatti.id_account_inserimento,
		consensi_contatti.id_account_aggiornamento,
		concat( 'consenso ', coalesce( consensi.nome, consensi_contatti.id_consenso ), ' contatto #', coalesce( consensi_contatti.id_contatto, '' ), ' modulo ', coalesce( consensi_contatti.modulo, '' ) ) AS __label__
	FROM consensi_contatti
		LEFT JOIN consensi ON consensi.id = consensi_contatti.id_consenso;

-- | 090000006700

-- contatti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 52
CREATE OR REPLACE VIEW contatti_view AS
	SELECT
		contatti.id,
		contatti.id_tipologia,
		tipologie_contatti.nome AS tipologia,
		contatti.nome,
		contatti.id_anagrafica,
		coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS anagrafica,
		contatti.id_campagna,
		campagne.nome AS campagna,
		contatti.id_sito,
		contatti.utm_id,
		contatti.utm_source,
		contatti.utm_medium,
		contatti.utm_campaign,
		contatti.utm_term,
		contatti.utm_content,
		contatti.modulo,
		contatti.timestamp_contatto,
		from_unixtime( contatti.timestamp_contatto, '%Y-%m-%d %H:%i' ) AS data_ora_contatto,
		contatti.id_account_archiviazione,
		contatti.data_archiviazione,
		contatti.id_account_proprietario,
		contatti.id_gruppo_proprietario,
		contatti.id_diritto_proprietario,
		contatti.id_diritto_gruppo,
		contatti.id_diritto_altri,
		contatti.id_account_inserimento,
		contatti.id_account_aggiornamento,
		concat(
			tipologie_contatti.nome,
			' / ',
			contatti.nome
		) AS __label__
	FROM contatti
		LEFT JOIN tipologie_contatti ON tipologie_contatti.id = contatti.id_tipologia
		LEFT JOIN anagrafica ON anagrafica.id = contatti.id_anagrafica
		LEFT JOIN campagne ON campagne.id = contatti.id_campagna
;

-- | 090000006900

-- contenuti_view
CREATE OR REPLACE VIEW contenuti_view AS                        --
	SELECT                                                      --
		contenuti.id,                                           --
		contenuti.id_lingua,                                    --
		contenuti.id_anagrafica,                                --
		contenuti.id_prodotto,                                  --
		contenuti.id_articolo,                                  --
		contenuti.id_categoria_prodotti,                        --
		contenuti.id_caratteristica,                            --
		contenuti.id_marchio,                                   --
		contenuti.id_categoria_marchi,                          --
		contenuti.id_file,                                      --
		contenuti.id_immagine,                                  --
		contenuti.id_video,                                     --
		contenuti.id_audio,                                     --
		contenuti.id_risorsa,                                   --
		contenuti.id_categoria_risorse,                         --
		contenuti.id_pagina,                                    --
		contenuti.id_popup,                                     --
		contenuti.id_indirizzo,                                 --
		contenuti.id_edificio,                                  --
		contenuti.id_immobile,                                  --
		contenuti.id_vano,                                      --
		contenuti.id_notizia,                                   --
		contenuti.id_annuncio,                                  --
		contenuti.id_categoria_notizie,                         --
		contenuti.id_categoria_annunci,                         --
		contenuti.id_template,                                  --
		contenuti.id_mailing,                                   --
		contenuti.id_colore,                                    --
		contenuti.id_progetto,                                  --
		contenuti.id_categoria_progetti,                        --
		contenuti.id_banner,                                    --
		contenuti.title,                                        --
		contenuti.h1,                                           --
		contenuti.robots,                                       --
		contenuti.id_account_inserimento,                       --
		contenuti.id_account_aggiornamento,                     --
		concat(                                                 --
			contenuti.h1,                                       --
			' / ',                                              --
			lingue.nome                                         --
		) AS __label__                                          -- etichetta per le tendine e le liste
	FROM contenuti                                              --
		LEFT JOIN lingue                                        --
            ON lingue.id = contenuti.id_lingua                  --
;                                                               --

-- | 090000007101

-- continenti_view
-- tipologia: tabella di supporto
CREATE OR REPLACE VIEW continenti_view AS
	SELECT
		continenti.id,
		continenti.codice,
		continenti.nome,
		continenti.nome AS __label__
	FROM continenti
;

-- | 090000007200

-- contratti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 55
CREATE OR REPLACE VIEW `contratti_view` AS
	SELECT
		contratti.id,
		contratti.id_tipologia,
		tipologie_contratti.nome AS tipologia,
		contratti.codice,
		contratti.nome,
		contratti.id_immobile,
		concat_ws(
			' ',
			tipologie_immobili.nome, 
			coalesce(
			concat('scala ', immobili.scala), 
			''
			), 
			coalesce(
			concat('piano ', immobili.piano), 
			''
			), 
			coalesce(
			concat('int. ', immobili.interno), 
			''
			),
			tipologie_edifici.nome,
			edifici.nome,
			tipologie_indirizzi.nome,
			indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS immobile,
		contratti.id_progetto,
		progetti.nome AS progetto,
		contratti.id_account_archiviazione,
		contratti.data_archiviazione,
		contratti.id_account_proprietario,
		contratti.id_gruppo_proprietario,
		contratti.id_diritto_proprietario,
		contratti.id_diritto_gruppo,
		contratti.id_diritto_altri,
		contratti.id_account_inserimento,
		contratti.id_account_aggiornamento,
        coalesce( min(rinnovi.data_inizio), '-' ) AS data_inizio,
        coalesce( max(rinnovi.data_fine), '-' ) AS data_fine,
		group_concat( DISTINCT coalesce( proponente.denominazione , concat( proponente.cognome, ' ', proponente.nome ) )  SEPARATOR ', ' ) AS proponenti,
		group_concat( DISTINCT contraente.id SEPARATOR ', ' ) AS id_contraenti,
		group_concat( DISTINCT contraente.codice  SEPARATOR ', ' ) AS codici_contraenti,
		group_concat( DISTINCT coalesce( contraente.denominazione , concat( contraente.cognome, ' ', contraente.nome ) )  SEPARATOR ', ' ) AS contraenti,
		group_concat( DISTINCT licenze.codice SEPARATOR ', ' ) AS licenze,
		max( licenze.postazioni ) AS postazioni,
		group_concat( DISTINCT tipologie_licenze.nome SEPARATOR ', ' ) AS tipologia_licenza,
		group_concat( DISTINCT concat_ws( ' ', licenze.codice, tipologie_licenze.nome, licenze.nome ) SEPARATOR ' | ' ) AS dettagli_licenze,
		concat_ws( 
			' ', 
			tipologie_contratti.nome, 
			contratti.nome, 
			progetti.nome,
			concat( 'dal ', coalesce( date_format( min(rinnovi.data_inizio), '%d/%m/%Y' ), '-' ) ),
			concat( 'al ', coalesce( date_format( max(rinnovi.data_fine), '%d/%m/%Y' ), '-' ) ),
			group_concat( 
				DISTINCT coalesce( contraente.denominazione , concat( contraente.cognome, ' ', contraente.nome ), NULL )  SEPARATOR ', ' 
			) 
		) AS __label__
	FROM contratti
        LEFT JOIN tipologie_contratti ON tipologie_contratti.id = contratti.id_tipologia
        LEFT JOIN progetti ON progetti.id = contratti.id_progetto
		LEFT JOIN immobili ON immobili.id = contratti.id_immobile
		LEFT JOIN tipologie_immobili ON tipologie_immobili.id = immobili.id_tipologia
		LEFT JOIN edifici ON edifici.id = immobili.id_edificio
		LEFT JOIN tipologie_edifici ON tipologie_edifici.id = edifici.id_tipologia
		LEFT JOIN indirizzi ON indirizzi.id = edifici.id_indirizzo
		LEFT JOIN tipologie_indirizzi ON tipologie_indirizzi.id = indirizzi.id_tipologia
		LEFT JOIN zone_indirizzi ON zone_indirizzi.id_indirizzo = indirizzi.id 
		LEFT JOIN zone ON zone.id = zone_indirizzi.id_zona
		LEFT JOIN comuni ON comuni.id = indirizzi.id_comune
		LEFT JOIN provincie ON provincie.id = comuni.id_provincia
		LEFT JOIN ruoli_anagrafica AS ruoli_proponenti ON ruoli_proponenti.se_proponente IS NOT NULL
		LEFT JOIN contratti_anagrafica AS proponenti ON proponenti.id_contratto = contratti.id AND proponenti.id_ruolo = ruoli_proponenti.id
		LEFT JOIN anagrafica AS proponente ON proponente.id = proponenti.id_anagrafica 
		LEFT JOIN ruoli_anagrafica AS ruoli_contraenti ON ruoli_contraenti.se_contraente IS NOT NULL
		LEFT JOIN contratti_anagrafica AS contraenti ON contraenti.id_contratto = contratti.id AND contraenti.id_ruolo = ruoli_contraenti.id
		LEFT JOIN anagrafica AS contraente ON contraente.id = contraenti.id_anagrafica
        LEFT JOIN rinnovi ON rinnovi.id_contratto = contratti.id
		LEFT JOIN licenze ON licenze.id = rinnovi.id_licenza
		LEFT JOIN tipologie_licenze ON tipologie_licenze.id = licenze.id_tipologia
	GROUP BY contratti.id, licenze.codice
;

-- | 090000007301

-- contratti_anagrafica_view
-- tipologia: tabella gestita
-- verifica: 2026-11-11 punto 6, riga 245
CREATE OR REPLACE VIEW `contratti_anagrafica_view` AS
	SELECT
		contratti_anagrafica.id,
		contratti_anagrafica.ordine,
		contratti_anagrafica.id_contratto,
		contratti.codice,
		contratti.nome,
		contratti_anagrafica.id_anagrafica,
		coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS anagrafica,
		contratti_anagrafica.id_ruolo,
		ruoli_anagrafica.nome AS ruolo,
		ruoli_anagrafica.se_proponente,
		ruoli_anagrafica.se_contraente,
		contratti_anagrafica.note,
		tipologie_contratti.id AS id_tipologia,
		tipologie_contratti.nome AS tipologia,
		tipologie_contratti.se_abbonamento,
		tipologie_contratti.se_iscrizione,
		tipologie_contratti.se_tesseramento,
		tipologie_contratti.se_immobili,
		tipologie_contratti.se_acquisto,
		tipologie_contratti.se_locazione,
		contratti.id_progetto,
		progetti.nome AS progetto,
		min( rinnovi.data_inizio ) AS data_inizio,
		max( rinnovi.data_fine ) AS data_fine,
		contratti_anagrafica.id_account_inserimento,
		contratti_anagrafica.id_account_aggiornamento,
		concat_ws(
			' ',
			'contratto',
			coalesce( nullif( contratti.codice, '' ), nullif( contratti.nome, '' ), contratti.id ),
			coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			ruoli_anagrafica.nome
		) AS __label__
	FROM contratti_anagrafica
		LEFT JOIN contratti ON contratti.id = contratti_anagrafica.id_contratto
		LEFT JOIN tipologie_contratti ON tipologie_contratti.id = contratti.id_tipologia
		LEFT JOIN ruoli_anagrafica ON ruoli_anagrafica.id = contratti_anagrafica.id_ruolo
		LEFT JOIN anagrafica ON anagrafica.id = contratti_anagrafica.id_anagrafica
		LEFT JOIN rinnovi ON rinnovi.id_contratto = contratti.id
		LEFT JOIN progetti ON progetti.id = contratti.id_progetto
	GROUP BY contratti_anagrafica.id
;

-- | 090000007401

-- contratti_progetti_view
-- tipologia: tabella gestita
-- verifica: 2022-02-21 11:50 Chiara GDL
CREATE OR REPLACE VIEW contratti_progetti_view AS 
	SELECT 
		contratti_progetti.id,
		contratti_progetti.id_contratto,
		contratti.codice,
		contratti_progetti.id_progetto,
		coalesce( progetti.nome, '' ) AS progetto,
		contratti_progetti.id_ruolo,
		ruoli_progetti.nome AS ruolo,
		contratti_progetti.ordine,
		contratti_progetti.id_account_inserimento,
		contratti_progetti.id_account_aggiornamento,
		contratti_progetti.id_account_archiviazione,
		tipologie_contratti.se_abbonamento,
		tipologie_contratti.se_iscrizione,
		tipologie_contratti.se_tesseramento,
		tipologie_contratti.se_immobili,
		tipologie_contratti.se_acquisto,
		tipologie_contratti.se_locazione,
		tipologie_contratti.se_libero,
		tipologie_contratti.se_prenotazione,
		tipologie_contratti.se_scalare,
		tipologie_contratti.se_affiliazione,
		tipologie_contratti.nome AS tipologia,
		min( rinnovi.data_inizio ) AS data_inizio,
		max( rinnovi.data_fine ) AS data_fine,
		concat( 'contratto ', contratti.nome, ' - ', coalesce( progetti.nome, '' ), ' ruolo ', ruoli_progetti.nome  ) AS __label__
	FROM contratti_progetti
		LEFT JOIN contratti ON contratti.id = contratti_progetti.id_contratto
		LEFT JOIN tipologie_contratti ON tipologie_contratti.id = contratti.id_tipologia
		LEFT JOIN ruoli_progetti ON ruoli_progetti.id = contratti_progetti.id_ruolo
		LEFT JOIN progetti ON progetti.id = contratti_progetti.id_progetto
		LEFT JOIN rinnovi ON rinnovi.id_contratto = contratti.id
	GROUP BY contratti_progetti.id
;

-- | 090000007501

-- conversazioni_view
-- tipologia: tabella gestita
-- verifica: 2022-08-31 11:50 Chiara GDL
CREATE OR REPLACE VIEW conversazioni_view AS
	SELECT
		conversazioni.id,
		conversazioni.codice,
		conversazioni.nome,
		conversazioni.id_annuncio,
		conversazioni.note,
		conversazioni.timestamp_apertura,
		conversazioni.timestamp_chiusura,
		conversazioni.id_account_proprietario,
		conversazioni.id_gruppo_proprietario,
		conversazioni.id_diritto_proprietario,
		conversazioni.id_diritto_gruppo,
		conversazioni.id_diritto_altri,
		conversazioni.id_account_inserimento,
		conversazioni.timestamp_inserimento,
		conversazioni.id_account_aggiornamento,
		conversazioni.timestamp_aggiornamento,
		conversazioni.nome AS __label__
	FROM
		conversazioni
;

-- | 090000007601

-- conversazioni_account_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW conversazioni_account_view AS
	SELECT
		conversazioni_account.id,
		conversazioni_account.ordine,
		conversazioni_account.id_conversazione,
		conversazioni_account.id_account,
		conversazioni_account.id_ruolo,
		ruoli_conversazioni.nome AS ruolo,
		conversazioni_account.timestamp_lettura,
		conversazioni_account.timestamp_entrata,
		conversazioni_account.timestamp_uscita,
		conversazioni_account.id_account_inserimento,
		conversazioni_account.timestamp_inserimento,
		conversazioni_account.id_account_aggiornamento,
		conversazioni_account.timestamp_aggiornamento,
		concat_ws( ' - ', conversazioni_account.id_conversazione, conversazioni_account.id_account, ruoli_conversazioni.nome ) AS __label__
	FROM conversazioni_account
		LEFT JOIN ruoli_conversazioni ON ruoli_conversazioni.id = conversazioni_account.id_ruolo
;

-- | 090000007701

-- conversazioni_categorie_view
CREATE OR REPLACE VIEW `conversazioni_categorie_view` AS
	SELECT
		conversazioni_categorie.id,
		conversazioni_categorie.ordine,
		conversazioni_categorie.id_conversazione,
		conversazioni.nome AS conversazione,
		conversazioni_categorie.id_categoria,
		categorie_conversazioni_path( conversazioni_categorie.id_categoria ) AS categoria,
		conversazioni_categorie.id_account_inserimento,
		conversazioni_categorie.id_account_aggiornamento,
		concat(
			conversazioni.nome,
			' / ',
			categorie_conversazioni_path( conversazioni_categorie.id_categoria )
		) AS __label__
	FROM conversazioni_categorie
		LEFT JOIN conversazioni ON conversazioni.id = conversazioni_categorie.id_conversazione
;

-- | 090000007801

-- corrispondenza_view
CREATE OR REPLACE VIEW `corrispondenza_view` AS
	SELECT
		corrispondenza.id,
		corrispondenza.id_tipologia,
		tipologie_corrispondenza_path( corrispondenza.id_tipologia ) AS tipologia,
		corrispondenza.codice,
		corrispondenza.nome,
		corrispondenza.id_mittente,
		coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS mittente,
		corrispondenza.id_organizzazione_mittente,
		organizzazioni_path( corrispondenza.id_organizzazione_mittente ) AS organizzazione_mittente,
		corrispondenza.id_commesso,
		coalesce( commessi.denominazione , concat( commessi.cognome, ' ', commessi.nome ), '' ) AS commesso,
		corrispondenza.destinatario_id_anagrafica,
		coalesce( corrispondenza.destinatario_denominazione , concat( corrispondenza.destinatario_cognome, ' ', corrispondenza.destinatario_nome ), '' ) AS destinatario,
		coalesce(
			concat( corrispondenza.destinatario_indirizzo, ' ', corrispondenza.destinatario_civico, ', ', corrispondenza.destinatario_cap, ' ', coalesce( corrispondenza.destinatario_citta, '' ), comuni.nome, ' ', provincie.sigla ),
			concat( comuni.nome, ' ', provincie.sigla ),
			concat_ws( ' ', corrispondenza.destinatario_cap, stati.nome ),
			''
		) AS destinazione,
		corrispondenza.id_formato,
		formati_tipologie_corrispondenza.nome AS formato,
		corrispondenza.id_peso,
		pesi_tipologie_corrispondenza.nome AS peso_tipologia,
		corrispondenza.peso,
		corrispondenza.id_udm_peso,
		corrispondenza.quantita,
		corrispondenza.id_distinta_spedizione,
		corrispondenza.timestamp_consegna,
		corrispondenza.timestamp_elaborazione,
		corrispondenza.timestamp_gestione,
		corrispondenza.id_account_proprietario,
		corrispondenza.id_gruppo_proprietario,
		corrispondenza.id_diritto_proprietario,
		corrispondenza.id_diritto_gruppo,
		corrispondenza.id_diritto_altri,
		corrispondenza.id_account_inserimento,
		corrispondenza.timestamp_inserimento,
		corrispondenza.id_account_aggiornamento,
		corrispondenza.timestamp_aggiornamento,
		concat_ws(
			' ',
			'da',
			coalesce( anagrafica.denominazione , concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			concat( '(', organizzazioni_path( corrispondenza.id_organizzazione_mittente ), ')' ),
			tipologie_corrispondenza_path( corrispondenza.id_tipologia ),
			'per',
			coalesce( corrispondenza.destinatario_denominazione , concat( corrispondenza.destinatario_cognome, ' ', corrispondenza.destinatario_nome ), '' )
		) AS __label__
	FROM corrispondenza
		INNER JOIN tipologie_corrispondenza ON tipologie_corrispondenza.id = corrispondenza.id_tipologia
		LEFT JOIN formati_tipologie_corrispondenza ON formati_tipologie_corrispondenza.id = corrispondenza.id_formato
		LEFT JOIN pesi_tipologie_corrispondenza ON pesi_tipologie_corrispondenza.id = corrispondenza.id_peso
		LEFT JOIN anagrafica ON anagrafica.id = corrispondenza.id_mittente
		LEFT JOIN anagrafica AS commessi ON commessi.id = corrispondenza.id_commesso
		LEFT JOIN comuni ON comuni.id = corrispondenza.destinatario_id_comune
		LEFT JOIN provincie ON provincie.id = coalesce( corrispondenza.destinatario_id_provincia, comuni.id_provincia )
		LEFT JOIN stati ON stati.id = corrispondenza.destinatario_id_stato
	WHERE tipologie_corrispondenza.se_corrispondenza = 1
;

-- | 090000007901

-- costi_contratti_view
-- ripristinata il 2026-09-30 dallo schema del 2021 ( _usr/_database/mysql.schema.sql, 0e99bca51 )
CREATE OR REPLACE VIEW `costi_contratti_view` AS
	SELECT
		costi_contratti.id,
		costi_contratti.id_tipologia,
		costi_contratti.id_contratto,
		costi_contratti.costo_orario,
		costi_contratti.note,
		concat(
			if( tipologie_attivita_inps.codice IS NOT NULL, concat( tipologie_attivita_inps.codice, ' - ' ), '' ),
			tipologie_attivita_inps.nome
		) AS __label__
	FROM costi_contratti
		LEFT JOIN tipologie_attivita_inps ON tipologie_attivita_inps.id = costi_contratti.id_tipologia
;

-- | 090000008001

-- coupon_view
-- ripristinata il 2026-09-30 dalla versione di prima del 02/03/2026, con il codice che il cliente digita; dal
-- 2026-10-13 non porta piu' le discipline e le aree del contratto di causale, che erano di un solo deploy e vanno
-- in un report custom
CREATE OR REPLACE VIEW `coupon_view` AS
	SELECT
		coupon.id,
		coupon.codice,
		coupon.nome,
		coupon.id_anagrafica,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		coupon.causale_id_contratto,
		coupon.causale_id_rinnovo,
		coupon.sconto_percentuale,
		coupon.sconto_fisso,
		coupon.causale,
		coupon.note,
		coupon.se_multiuso,
		coupon.se_globale,
		coupon.se_vincolato,
		coupon.timestamp_inizio,
		from_unixtime( coupon.timestamp_inizio, '%Y-%m-%d' ) AS data_ora_inizio,
		coupon.timestamp_fine,
		from_unixtime( coupon.timestamp_fine, '%Y-%m-%d' ) AS data_ora_fine,
		coupon.id_account_inserimento,
		coupon.timestamp_inserimento,
		coupon.id_account_aggiornamento,
		coupon.timestamp_aggiornamento,
		concat_ws( ' ', coupon.codice, coupon.nome ) AS __label__
	FROM coupon
		LEFT JOIN anagrafica AS a1 ON a1.id = coupon.id_anagrafica
;

-- | 090000008101

-- coupon_articoli_view
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 62
CREATE OR REPLACE VIEW `coupon_articoli_view` AS
	SELECT
		coupon_articoli.id,
		coupon_articoli.ordine,
		coupon_articoli.id_coupon,
		coupon_articoli.id_articolo,
		concat_ws( ' ', prodotti.nome, articoli.nome ) AS articolo,
		coupon_articoli.gruppo_alternative,
		coupon_articoli.id_account_inserimento,
		coupon_articoli.id_account_aggiornamento,
		CONCAT(
			coupon.nome,
			' / ',
			concat_ws( ' ', prodotti.nome, articoli.nome )
		) AS __label__
	FROM coupon_articoli
		LEFT JOIN coupon ON coupon.id = coupon_articoli.id_coupon
		LEFT JOIN articoli ON articoli.id = coupon_articoli.id_articolo
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto
;

-- | 090000008201

-- coupon_categorie_prodotti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 63
CREATE OR REPLACE VIEW `coupon_categorie_prodotti_view` AS
	SELECT
		coupon_categorie_prodotti.id,
		coupon_categorie_prodotti.ordine,
		coupon_categorie_prodotti.id_coupon,
		coupon_categorie_prodotti.id_categoria,
		categorie_prodotti.nome AS categoria,
		coupon_categorie_prodotti.id_account_inserimento,
		coupon_categorie_prodotti.id_account_aggiornamento,
		CONCAT(
			coupon.nome,
			' / ',
			categorie_prodotti.nome
		) AS __label__
	FROM coupon_categorie_prodotti
		LEFT JOIN coupon ON coupon_categorie_prodotti.id_coupon = coupon.id
		LEFT JOIN categorie_prodotti ON categorie_prodotti.id = coupon_categorie_prodotti.id_categoria
;

-- | 090000008401

-- coupon_listini_view
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 64
CREATE OR REPLACE VIEW `coupon_listini_view` AS
	SELECT
		coupon_listini.id,
		coupon_listini.ordine,
		coupon_listini.id_coupon,
		coupon_listini.id_listino,
		listini.nome AS listino,
		coupon_listini.id_account_inserimento,
		coupon_listini.id_account_aggiornamento,
		CONCAT(
			coupon.nome,
			' / ',
			listini.nome
		) AS __label__
	FROM coupon_listini
		LEFT JOIN coupon ON coupon.id = coupon_listini.id_coupon
		LEFT JOIN listini ON listini.id = coupon_listini.id_listino
;

-- | 090000008601

-- coupon_marchi_view
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 65
CREATE OR REPLACE VIEW `coupon_marchi_view` AS
	SELECT
		coupon_marchi.id,
		coupon_marchi.ordine,
		coupon_marchi.id_coupon,
		coupon_marchi.id_marchio,
		marchi.nome AS marchio,
		coupon_marchi.id_account_inserimento,
		coupon_marchi.id_account_aggiornamento,
		CONCAT(
			coupon.nome,
			' / ',
			marchi.nome
		) AS __label__
	FROM coupon_marchi
		LEFT JOIN coupon ON coupon.id = coupon_marchi.id_coupon
		LEFT JOIN marchi ON marchi.id = coupon_marchi.id_marchio
;

-- | 090000008801

-- coupon_prodotti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 66
CREATE OR REPLACE VIEW `coupon_prodotti_view` AS
	SELECT
		coupon_prodotti.id,
		coupon_prodotti.ordine,
		coupon_prodotti.id_coupon,
		coupon_prodotti.id_prodotto,
		prodotti.nome AS prodotto,
		coupon_prodotti.id_account_inserimento,
		coupon_prodotti.id_account_aggiornamento,
		CONCAT(
			coupon.nome,
			' / ',
			prodotti.nome
		) AS __label__
	FROM coupon_prodotti
		LEFT JOIN coupon ON coupon.id = coupon_prodotti.id_coupon
		LEFT JOIN prodotti ON prodotti.id = coupon_prodotti.id_prodotto
;

-- | 090000008901

-- crediti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-14 punto 6, riga 67
CREATE OR REPLACE VIEW `crediti_view` AS
	SELECT
		crediti.id,
		crediti.nome,
		crediti.id_pianificazione,
		crediti.id_documenti_articolo,
		concat(
			tipologie_documenti.sigla,
			' ',
			documenti.numero,
			'/',
			year( documenti.data ),
			' del ',
			documenti.data,
			' ',
			documenti_articoli.id_articolo
		) AS riga_documento,
		crediti.id_account_emittente,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS account_emittente,
		crediti.id_account_destinatario,
		coalesce( a2.denominazione , concat( a2.cognome, ' ', a2.nome ), '' ) AS account_destinatario,
		crediti.id_mastro_provenienza,
		mastri_path( m1.id ) AS mastro_provenienza,
		crediti.id_mastro_destinazione,
		mastri_path( m2.id ) AS mastro_destinazione,
		crediti.quantita,
		crediti.note,
		crediti.data,
		crediti.id_account_proprietario,
		crediti.id_gruppo_proprietario,
		crediti.id_diritto_proprietario,
		crediti.id_diritto_gruppo,
		crediti.id_diritto_altri,
		crediti.id_account_inserimento,
		crediti.id_account_aggiornamento,
		concat(
			crediti.data,
			' / ',
			tipologie_documenti.sigla,
			' / ',
			crediti.quantita,
			' x ',
			documenti_articoli.id_articolo,
			' / ',
			crediti.nome
		) AS __label__
	FROM crediti
		LEFT JOIN documenti_articoli ON documenti_articoli.id = crediti.id_documenti_articolo
		LEFT JOIN documenti ON documenti.id = documenti_articoli.id_documento
		LEFT JOIN tipologie_documenti ON tipologie_documenti.id = documenti.id_tipologia
		LEFT JOIN account AS acc1 ON acc1.id = crediti.id_account_emittente
		LEFT JOIN anagrafica AS a1 ON a1.id = acc1.id_anagrafica
		LEFT JOIN account AS acc2 ON acc2.id = crediti.id_account_destinatario
		LEFT JOIN anagrafica AS a2 ON a2.id = acc2.id_anagrafica
		LEFT JOIN mastri AS m1 ON m1.id = crediti.id_mastro_provenienza
		LEFT JOIN mastri AS m2 ON m2.id = crediti.id_mastro_destinazione
;

-- | 090000008950

-- dichiarazioni_intento_view
-- tipologia: tabella gestita
-- verifica: 2026-10-14 punto 6, riga 68
CREATE OR REPLACE VIEW `dichiarazioni_intento_view` AS
	SELECT
		dichiarazioni_intento.id,
		dichiarazioni_intento.id_anagrafica,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		dichiarazioni_intento.protocollo,
		dichiarazioni_intento.data_protocollo,
		dichiarazioni_intento.anno,
		dichiarazioni_intento.data_inizio,
		dichiarazioni_intento.data_fine,
		dichiarazioni_intento.importo,
		dichiarazioni_intento.note,
		dichiarazioni_intento.id_account_inserimento,
		dichiarazioni_intento.id_account_aggiornamento,
		concat_ws( ' ', dichiarazioni_intento.protocollo, 'del', dichiarazioni_intento.data_protocollo ) AS __label__
	FROM dichiarazioni_intento
		LEFT JOIN anagrafica AS a1 ON a1.id = dichiarazioni_intento.id_anagrafica
;

-- | 090000008970

-- diritti_view
-- tipologia: tabella standard
-- funzione: espone la scala dei diritti di riga, che il codice integra per nome in $cf['auth']['rights']
CREATE OR REPLACE VIEW `diritti_view` AS
	SELECT
		diritti.id,
		diritti.nome,
		diritti.nome AS __label__
	FROM diritti
;

-- | 090000009001

-- disponibilita_view
CREATE OR REPLACE VIEW disponibilita_view AS
	SELECT
		disponibilita.id,
		disponibilita.nome,
		disponibilita.se_catalogo,
		disponibilita.se_immobili,
		disponibilita.nome AS __label__
	FROM disponibilita
;

-- | 090000009002

-- distinta_view
CREATE OR REPLACE VIEW `distinta_view` AS
	SELECT
		distinta.id,
		distinta.ordine,
		distinta.id_articolo,
		concat_ws( ' ', p1.nome, a1.nome ) AS articolo,
		distinta.id_componente,
		concat_ws( ' ', p2.nome, a2.nome ) AS componente,
		distinta.quantita,
		distinta.id_account_inserimento,
		distinta.id_account_aggiornamento,
		concat_ws(
			' / ',
			concat_ws( ' ', p1.nome, a1.nome ),
			concat_ws( ' ', p2.nome, a2.nome )
		) AS __label__
	FROM distinta
		LEFT JOIN articoli AS a1 ON a1.id = distinta.id_articolo
		LEFT JOIN prodotti AS p1 ON p1.id = a1.id_prodotto
		LEFT JOIN articoli AS a2 ON a2.id = distinta.id_componente
		LEFT JOIN prodotti AS p2 ON p2.id = a2.id_prodotto
;

-- | 090000009750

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

-- | 090000009800

-- documenti_view
CREATE OR REPLACE VIEW `documenti_view` AS
    SELECT
		documenti.id,
		documenti.id_tipologia,
		tipologie_documenti.nome AS tipologia,
		documenti.codice,
		documenti.numero,
		documenti.sezionale,
		concat_ws(
			'/',
			documenti.numero,
			documenti.sezionale
		) AS numero_sezionale,
		documenti.data,
		documenti.nome,
		documenti.id_emittente,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS emittente,
		documenti.id_referente_emittente,
		documenti.id_sede_emittente,
		documenti.id_destinatario,
		coalesce( a2.denominazione , concat( a2.cognome, ' ', a2.nome ), documenti.destinatario, '' ) AS destinatario,
		documenti.id_sede_destinatario,
		documenti.id_destinatario_spedizione,
		coalesce( a3.denominazione , concat( a3.cognome, ' ', a3.nome ), '' ) AS destinatario_spedizione,
		documenti.id_sede_destinatario_spedizione,
		documenti.id_condizione_pagamento,
		condizioni_pagamento.codice AS condizione_pagamento,
		documenti.esigibilita,
		documenti.cig,
		documenti.cup,
		documenti.riferimento,
		-- Il totale di un documento e' quello che vale la prestazione, non i soli contanti.
		--
		-- Fix 2026-09-08. `importo_lordo_finale` e' la sola parte pagata in denaro: una ricevuta
		-- saldata per intero con un coupon ci metteva dentro ZERO. E non in modo coerente, perche'
		-- il ripiego su `importo_lordo_totale` scattava solo con NULL e mai con `0.00`, che i vari
		-- flussi di checkout scrivono uno per uno: due ricevute della stessa tornata finivano cosi'
		-- a dichiarare l'importo in due modi diversi ( segreteria Polisportiva Masi, 08/09/2026 ).
		--
		-- Il coupon e' un modo di pagare, non uno sconto sul dovuto: va sommato al contante. E'
		-- la stessa somma che la stampa della ricevuta usa da sempre come totale pagato
		-- ( coupon_valore + importo_lordo_finale ). Il ripiego sul nominale resta per il solo caso
		-- in cui non si sa ne' quanto e' stato incassato ne' quanto coperto dal buono: la rata
		-- pianificata e non ancora saldata.
		--
		-- NOTA per chi tocchera' questa vista: la `sum()` sta dentro un GROUP BY che ha in JOIN
		-- anche `relazioni_documenti` ( r1/r2 ), quindi su un documento con N pagamenti e M
		-- documenti collegati il totale risulta moltiplicato per M. Difetto reale ma indipendente
		-- da questo, e non verificabile qui: su questo deploy `relazioni_documenti` e' vuota.
		sum(
			CASE WHEN pagamenti.importo_lordo_finale IS NULL AND pagamenti.coupon_valore IS NULL
			     THEN coalesce( pagamenti.importo_lordo_totale, 0 )
			     ELSE coalesce( pagamenti.importo_lordo_finale, 0 ) + coalesce( pagamenti.coupon_valore, 0 )
			END
		) AS totale_lordo_finale,
		sum( coalesce( pagamenti.coupon_valore, 0 ) ) AS totale_coupon,
		documenti.codice_sdi,
		documenti.codice_archivium,
		documenti.progressivo_invio,
		documenti.timestamp_invio,
		documenti.data_consegna,
		documenti.id_coupon,
		documenti.id_carrello,
		documenti.id_carrelli_articoli,
		documenti.id_mastro_provenienza,
		m1.nome AS mastro_provenienza,
		documenti.id_mastro_destinazione,
		m2.nome AS mastro_destinazione,
		documenti.id_causale,
		documenti.id_trasportatore,
		documenti.porto,
		documenti.numero_colli,
		documenti.numero_pallet,
		documenti.id_pianificazione,
		documenti.id_progetto,
		group_concat( DISTINCT d1.codice SEPARATOR ' | ' ) AS documenti_antecedenti,
		group_concat( DISTINCT d2.codice SEPARATOR ' | ' ) AS documenti_successivi,
		documenti.timestamp_chiusura,
		from_unixtime( documenti.timestamp_chiusura, '%Y-%m-%d %H:%i' ) AS data_ora_chiusura,
		documenti.id_account_archiviazione,
		documenti.data_archiviazione,
		documenti.id_account_proprietario,
		documenti.id_gruppo_proprietario,
		documenti.id_diritto_proprietario,
		documenti.id_diritto_gruppo,
		documenti.id_diritto_altri,
		documenti.id_account_inserimento,
		documenti.timestamp_inserimento,
		documenti.id_account_aggiornamento,
		documenti.timestamp_aggiornamento,
		concat_ws(
			' ',
			tipologie_documenti.sigla,
			concat_ws(
				'/',
				documenti.numero,
				documenti.sezionale
			),
			concat( 'del ', documenti.data ),
			concat(
				'per ',
				coalesce(
					a2.denominazione,
					concat(
						a2.cognome,
						' ',
						a2.nome
					),
					''
				)
			)
		) AS __label__
    FROM
		documenti
		LEFT JOIN anagrafica AS a1 ON a1.id = documenti.id_emittente
		LEFT JOIN anagrafica AS a2 ON a2.id = documenti.id_destinatario
		LEFT JOIN anagrafica AS a3 ON a3.id = documenti.id_destinatario_spedizione
		LEFT JOIN tipologie_documenti ON tipologie_documenti.id = documenti.id_tipologia
		LEFT JOIN condizioni_pagamento ON condizioni_pagamento.id = documenti.id_condizione_pagamento
		LEFT JOIN mastri AS m1 ON m1.id = documenti.id_mastro_provenienza
		LEFT JOIN mastri AS m2 ON m2.id = documenti.id_mastro_destinazione
		LEFT JOIN pagamenti ON pagamenti.id_documento = documenti.id
		LEFT JOIN relazioni_documenti AS r1 ON r1.id_documento = documenti.id
		LEFT JOIN documenti AS d1 ON d1.id = r1.id_documento_collegato
		LEFT JOIN relazioni_documenti AS r2 ON r2.id_documento_collegato = documenti.id
		LEFT JOIN documenti AS d2 ON d2.id = r2.id_documento
	GROUP BY
		documenti.id
;

-- | 090000010000

-- documenti_articoli_view
CREATE OR REPLACE VIEW `documenti_articoli_view` AS
    SELECT
		documenti_articoli.id,
		documenti_articoli.id_genitore,
        documenti_articoli.codice,
		coalesce( documenti_articoli.id_tipologia_documento, documenti.id_tipologia ) AS id_tipologia,
		tipologie_documenti.nome AS tipologia,
		documenti_articoli.id_tipologia AS id_tipologia_riga,
		tipologie_documenti_articoli.nome AS tipologia_riga,
		documenti_articoli.id_caratteristica,
		caratteristiche.nome AS caratteristica,
		documenti_articoli.ordine,
		documenti_articoli.id_documento,
		documenti.codice AS codice_documento,
        concat(
			tipologie_documenti.sigla,
			' ',
			documenti.numero,
			'/',
			documenti.sezionale,
			' del ',
			documenti.data
		) AS documento,
		coalesce( documenti_articoli.data, documenti.data ) AS data,
		documenti_articoli.id_packing_list,
		documenti_articoli.id_missione,
		coalesce( documenti_articoli.id_emittente, documenti.id_emittente ) AS id_emittente,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS emittente,
		coalesce( documenti_articoli.id_destinatario, documenti.id_destinatario ) AS id_destinatario,
		coalesce( a2.denominazione , concat( a2.cognome, ' ', a2.nome ), '' ) AS destinatario,
		documenti_articoli.id_reparto,
		documenti_articoli.id_progetto,
		documenti_articoli.id_todo,
		documenti_articoli.id_attivita,
		documenti_articoli.id_articolo,
		udm_riga.sigla AS udm,
				concat_ws(
			' ',
			coalesce( articoli.codice, articoli.id ),
			'/',
			prodotti.nome,
			nullif( articoli.nome, prodotti.nome ),
			coalesce(
				concat(
					articoli.larghezza, 'x', articoli.lunghezza, 'x', articoli.altezza,
					' ',
					udm_dimensioni.sigla
				),
				concat(
					articoli.peso,
					' ',
					udm_peso.sigla
				),
				concat(
					articoli.volume,
					' ',
					udm_volume.sigla
				),
				concat(
					articoli.capacita,
					' ',
					udm_capacita.sigla
				),
				concat(
					articoli.durata,
					' ',
					udm_durata.sigla
				),
				''
			)
		) AS articolo,
		documenti_articoli.id_prodotto,
		IF( documenti_articoli.id_articolo IS NOT NULL ,prodotti.nome, p.nome ) AS prodotto,
		documenti_articoli.id_mastro_provenienza,
		mastri_path( m1.id ) AS mastro_provenienza,
		documenti_articoli.id_mastro_destinazione,
		mastri_path( m2.id ) AS mastro_destinazione,
		documenti_articoli.id_udm,
		documenti_articoli.quantita,
        -- LA QUANTITA' DELLE SOTTO RIGHE: SOTTOQUERY, NON JOIN PIU' GROUP BY
        --
        -- era una LEFT JOIN su se stessa piu' un sum() sotto GROUP BY, ed e' l'unica ragione per
        -- cui questa vista aveva un GROUP BY. Costava carissimo, ma solo dove non si vedeva: con
        -- un valore letterale nel WHERE l'ottimizzatore spinge la condizione dentro la vista e
        -- legge una riga sola, con un SEGNAPOSTO non ci riesce e materializza tutte le righe
        -- passando per venti join. Il framework interroga SEMPRE con statement preparati, quindi
        -- pagava sempre il prezzo pieno.
        --
        -- Misurato l'08/09/2026 su 50.213 righe: SELECT * ... WHERE id = ? passa da 11,1 secondi a
        -- 0,012, e la tendina delle righe genitore da 9,0 a 0,17. Le due versioni danno righe
        -- identiche, verificate una per una.
        ( SELECT coalesce( sum( sotto_righe.quantita ), 0 )
            FROM documenti_articoli AS sotto_righe
           WHERE sotto_righe.id_genitore = documenti_articoli.id
        ) AS sotto_righe_quantita,
		documenti_articoli.id_listino,		
		documenti_articoli.id_pianificazione,
		listini.id_valuta,
		valute.utf8 AS valuta,
		documenti_articoli.importo_netto_totale,
		documenti_articoli.sconto_percentuale,
		documenti_articoli.sconto_valore,
		documenti_articoli.id_lotto,
		lotti.codice AS lotto,
		documenti_articoli.id_matricola,
		matricole.matricola AS matricola,
		documenti_articoli.id_rinnovo,
		documenti_articoli.id_collo,
		colli.codice AS codice_collo,
		colli.nome AS nome_collo,
        colli.ordine AS ordine_collo,
		coalesce( lotti.data_scadenza, matricole.data_scadenza ) AS data_scadenza,
		documenti_articoli.nome,
		documenti_articoli.data_consegna,
		documenti_articoli.timestamp_chiusura,
		documenti_articoli.note_chiusura,
        documenti.data_archiviazione,
		documenti_articoli.id_account_inserimento,
		documenti_articoli.id_account_aggiornamento,
		concat_ws(
            ' / ',
			coalesce( documenti_articoli.data, documenti.data, NULL ),
			coalesce( tipologie_documenti.sigla, NULL ),
            concat(
			    coalesce( documenti.numero, NULL ),
                '/',
                coalesce( documenti.sezionale, NULL )
            ),
            concat(
                coalesce( documenti_articoli.quantita, 0 ),
                ' x ',
                coalesce( articoli.codice, documenti_articoli.id_articolo, '' )
            ),
			coalesce( documenti_articoli.nome, NULL ),
            concat(
                coalesce( documenti_articoli.importo_netto_totale, NULL ),
                ' ',
                coalesce( valute.utf8, '' )
            )
		) AS __label__
	FROM
		documenti_articoli
        LEFT JOIN documenti ON documenti.id = documenti_articoli.id_documento
		LEFT JOIN anagrafica AS a1 ON a1.id = coalesce( documenti_articoli.id_emittente, documenti.id_emittente )
		LEFT JOIN anagrafica AS a2 ON a2.id = coalesce( documenti_articoli.id_destinatario, documenti.id_destinatario )
		LEFT JOIN tipologie_documenti ON tipologie_documenti.id = coalesce( documenti_articoli.id_tipologia_documento, documenti.id_tipologia )
		LEFT JOIN listini ON listini.id = documenti_articoli.id_listino
		LEFT JOIN valute ON valute.id = listini.id_valuta
		LEFT JOIN mastri AS m1 ON m1.id = documenti_articoli.id_mastro_provenienza
		LEFT JOIN mastri AS m2 ON m2.id = documenti_articoli.id_mastro_destinazione
		LEFT JOIN lotti ON lotti.id = documenti_articoli.id_lotto
		LEFT JOIN matricole ON matricole.id = documenti_articoli.id_matricola
		LEFT JOIN articoli ON articoli.id = documenti_articoli.id_articolo
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto
		LEFT JOIN prodotti AS p ON p.id = documenti_articoli.id_prodotto
		LEFT JOIN colli ON colli.id = documenti_articoli.id_collo
		LEFT JOIN udm AS udm_dimensioni ON udm_dimensioni.id = articoli.id_udm_dimensioni
		LEFT JOIN udm AS udm_peso ON udm_peso.id = articoli.id_udm_peso
		LEFT JOIN udm AS udm_volume ON udm_volume.id = articoli.id_udm_volume
		LEFT JOIN udm AS udm_capacita ON udm_capacita.id = articoli.id_udm_capacita
		LEFT JOIN udm AS udm_durata ON udm_durata.id = articoli.id_udm_durata
		LEFT JOIN udm AS udm_riga ON udm_riga.id = documenti_articoli.id_udm
		LEFT JOIN tipologie_documenti_articoli ON tipologie_documenti_articoli.id = documenti_articoli.id_tipologia
		LEFT JOIN caratteristiche ON caratteristiche.id = documenti_articoli.id_caratteristica
;

-- | 090000010051

-- documenti_casse_previdenziali_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW documenti_casse_previdenziali_view AS
	SELECT
		documenti_casse_previdenziali.id,
		documenti_casse_previdenziali.ordine,
		documenti_casse_previdenziali.id_documento,
		documenti_casse_previdenziali.id_cassa_previdenziale,
		casse_previdenziali.codice AS cassa_previdenziale,
		documenti_casse_previdenziali.aliquota,
		documenti_casse_previdenziali.imponibile,
		documenti_casse_previdenziali.importo,
		documenti_casse_previdenziali.id_iva,
		iva.nome AS iva,
		documenti_casse_previdenziali.se_ritenuta,
		documenti_casse_previdenziali.riferimento_amministrazione,
		documenti_casse_previdenziali.id_account_inserimento,
		documenti_casse_previdenziali.id_account_aggiornamento,
		concat_ws( ' ', casse_previdenziali.codice, concat( documenti_casse_previdenziali.aliquota, '%' ) ) AS __label__
	FROM documenti_casse_previdenziali
		LEFT JOIN casse_previdenziali ON casse_previdenziali.id = documenti_casse_previdenziali.id_cassa_previdenziale
		LEFT JOIN iva ON iva.id = documenti_casse_previdenziali.id_iva
;

-- | 090000010101

-- documenti_ritenute_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW documenti_ritenute_view AS
	SELECT
		documenti_ritenute.id,
		documenti_ritenute.ordine,
		documenti_ritenute.id_documento,
		documenti_ritenute.id_ritenuta,
		ritenute.codice_sdi AS ritenuta,
		documenti_ritenute.aliquota,
		documenti_ritenute.causale_pagamento,
		documenti_ritenute.importo,
		documenti_ritenute.id_account_inserimento,
		documenti_ritenute.id_account_aggiornamento,
		concat_ws( ' ', ritenute.codice_sdi, concat( documenti_ritenute.aliquota, '%' ), documenti_ritenute.causale_pagamento ) AS __label__
	FROM documenti_ritenute
		LEFT JOIN ritenute ON ritenute.id = documenti_ritenute.id_ritenuta
;

-- | 090000012001

-- edifici
-- tipologia: tabella gestita
-- verifica: 2026-10-15 punto 6, riga 74
CREATE OR REPLACE VIEW edifici_view AS
	SELECT
		edifici.id,
		edifici.id_genitore,
		edifici.id_tipologia,
		tipologie_edifici.nome AS tipologia,
		edifici.codice,
		edifici.nome,
		edifici.id_indirizzo,
		concat_ws(
			' ',
			tipologie_indirizzi.nome,
			indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS indirizzo,
		edifici.piani,
		edifici.id_account_proprietario,
		edifici.id_gruppo_proprietario,
		edifici.id_diritto_proprietario,
		edifici.id_diritto_gruppo,
		edifici.id_diritto_altri,
		edifici.id_account_inserimento,
		edifici.id_account_aggiornamento,
		concat_ws(
			' ',
			tipologie_edifici.nome,
			edifici_path( edifici.id ),
			tipologie_indirizzi.nome,
			indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS __label__
	FROM edifici
		LEFT JOIN tipologie_edifici ON tipologie_edifici.id = edifici.id_tipologia
		LEFT JOIN indirizzi ON indirizzi.id = edifici.id_indirizzo
		LEFT JOIN tipologie_indirizzi ON tipologie_indirizzi.id = indirizzi.id_tipologia
		LEFT JOIN comuni ON comuni.id = indirizzi.id_comune
		LEFT JOIN provincie ON provincie.id = comuni.id_provincia
		LEFT JOIN regioni ON regioni.id = provincie.id_regione
		LEFT JOIN stati ON stati.id = regioni.id_stato
;

-- | 090000012011

-- edifici_anagrafica_view
CREATE OR REPLACE VIEW `edifici_anagrafica_view` AS
	SELECT
		edifici_anagrafica.id,
		edifici_anagrafica.ordine,
		edifici_anagrafica.id_edificio,
		edifici_anagrafica.id_anagrafica,
		coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS anagrafica,
		edifici_anagrafica.id_ruolo,
		ruoli_anagrafica.nome AS ruolo,
		edifici_anagrafica.note,
		edifici_anagrafica.id_account_inserimento,
		edifici_anagrafica.id_account_aggiornamento,
		concat_ws(
			' / ',
			edifici_path( edifici_anagrafica.id_edificio ),
			coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			ruoli_anagrafica.nome
		) AS __label__
	FROM edifici_anagrafica
		LEFT JOIN anagrafica ON anagrafica.id = edifici_anagrafica.id_anagrafica
		LEFT JOIN ruoli_anagrafica ON ruoli_anagrafica.id = edifici_anagrafica.id_ruolo
;

-- | 090000012051

-- edifici_caratteristiche_view
CREATE OR REPLACE VIEW `edifici_caratteristiche_view` AS
	SELECT
		edifici_caratteristiche.id,
		edifici_caratteristiche.ordine,
		edifici_caratteristiche.id_edificio,
		edifici_caratteristiche.id_caratteristica,
		edifici_caratteristiche.id_lingua,
		caratteristiche.nome AS caratteristica,
		edifici_caratteristiche.valore,
		edifici_caratteristiche.note,
		edifici_caratteristiche.se_assente,
		edifici_caratteristiche.id_account_inserimento,
		edifici_caratteristiche.id_account_aggiornamento,
		concat(
			edifici_path( edifici_caratteristiche.id_edificio ),
			' / ',
			caratteristiche.nome
		) AS __label__
	FROM edifici_caratteristiche
		LEFT JOIN caratteristiche ON caratteristiche.id = edifici_caratteristiche.id_caratteristica
;

-- | 090000015000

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

-- | 090000015101

-- formati_tipologie_corrispondenza_view
CREATE OR REPLACE VIEW `formati_tipologie_corrispondenza_view` AS
	SELECT
		formati_tipologie_corrispondenza.id,
		formati_tipologie_corrispondenza.id_tipologia,
		tipologie_corrispondenza_path( formati_tipologie_corrispondenza.id_tipologia ) AS tipologia,
		formati_tipologie_corrispondenza.nome,
		formati_tipologie_corrispondenza.altezza_min,
		formati_tipologie_corrispondenza.larghezza_min,
		formati_tipologie_corrispondenza.spessore_min,
		formati_tipologie_corrispondenza.altezza_max,
		formati_tipologie_corrispondenza.larghezza_max,
		formati_tipologie_corrispondenza.spessore_max,
		formati_tipologie_corrispondenza.id_udm_dimensioni,
		formati_tipologie_corrispondenza.id_account_inserimento,
		formati_tipologie_corrispondenza.id_account_aggiornamento,
		concat_ws(
			' ',
			tipologie_corrispondenza_path( formati_tipologie_corrispondenza.id_tipologia ),
			formati_tipologie_corrispondenza.nome
		) AS __label__
	FROM formati_tipologie_corrispondenza
;

-- | 090000015121

-- funnel_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW funnel_view AS
	SELECT
		funnel.id,
		funnel.nome,
		funnel.id_campagna,
		campagne.nome AS campagna,
		funnel.note,
		funnel.id_account_proprietario,
		funnel.id_gruppo_proprietario,
		funnel.id_diritto_proprietario,
		funnel.id_diritto_gruppo,
		funnel.id_diritto_altri,
		funnel.id_account_inserimento,
		funnel.id_account_aggiornamento,
		funnel.nome AS __label__
	FROM funnel
		LEFT JOIN campagne ON campagne.id = funnel.id_campagna
;

-- | 090000015150

-- giorni_view
-- tipologia: tabella di supporto
CREATE OR REPLACE VIEW `giorni_view` AS
	SELECT
		giorni.id,
		giorni.nome,
		giorni.nome AS __label__
	FROM giorni
;

-- | 090000015200

-- gruppi_view
CREATE OR REPLACE VIEW `gruppi_view` AS
	SELECT
		gruppi.id,
		gruppi.id_genitore,
		gruppi.id_organizzazione,
		gruppi.nome,
		gruppi.id_account_inserimento,
		gruppi.id_account_aggiornamento,
		gruppi_path( gruppi.id ) AS __label__
	FROM gruppi
;

-- | 090000015400

-- iban_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `iban_view` AS
	SELECT
		iban.id,
		iban.ordine,
		iban.id_anagrafica,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		iban.intestazione,
		iban.iban,
		iban.note,
		iban.id_account_inserimento,
		iban.id_account_aggiornamento,
		concat_ws(
			' ',
			iban.iban,
			iban.intestazione,
			coalesce(
				a1.denominazione,
				concat(
					a1.cognome,
					' ',
					a1.nome
				)
			)
		) AS __label__
	FROM iban
		LEFT JOIN anagrafica AS a1 ON a1.id = iban.id_anagrafica
;

-- | 090000015600

-- immagini_view
CREATE OR REPLACE VIEW `immagini_view` AS
	SELECT
		immagini.id,
		immagini.ordine,
		immagini.nome,
		immagini.id_anagrafica,
		immagini.id_annuncio,
		immagini.id_prodotto,
		immagini.id_articolo,
		immagini.id_lingua,
		lingue.nome AS lingua,
		immagini.id_contatto,
		immagini.id_indirizzo,
		immagini.id_progetto,
		immagini.id_contratto,
		immagini.id_immobile,
		immagini.id_vano,
		immagini.id_pagina,
		immagini.id_file,
		immagini.id_categoria_prodotti,
		immagini.id_marchio,
		immagini.id_categoria_marchi,
		immagini.id_risorsa,
		immagini.id_categoria_risorse,
		immagini.id_notizia,
		immagini.id_categoria_notizie,
		immagini.id_categoria_annunci,
		immagini.id_categoria_progetti,
		immagini.id_edificio,
		immagini.id_valutazione,
		immagini.id_rinnovo,
		immagini.id_banner,
		immagini.id_audio,
		immagini.id_video,
		immagini.id_ruolo,
		ruoli_immagini.nome AS ruolo,
		immagini.token,
		immagini.path,
		immagini.path_alternativo,
		immagini.orientamento,
		immagini.taglio,
		immagini.timestamp_scalamento,
		immagini.id_account_inserimento,
		immagini.id_account_aggiornamento,
		concat(
			ruoli_immagini.nome,
			' # ',
			immagini.ordine,
			' / ',
			immagini.nome,
			' / ',
			immagini.path
		) AS __label__
	FROM immagini
		LEFT JOIN lingue ON lingue.id = immagini.id_lingua
		LEFT JOIN ruoli_immagini ON ruoli_immagini.id = immagini.id_ruolo
;                                                               --

-- | 090000015701

-- immobili
-- tipologia: tabella gestita
-- verifica: 2026-10-16 punto 6, riga 81
CREATE OR REPLACE VIEW immobili_view AS
	SELECT
		immobili.id,
		immobili.id_tipologia,
		tipologie_immobili.nome AS tipologia,
		immobili.codice,
		immobili.nome,
		immobili.id_edificio,
		edifici.id_indirizzo,
		concat_ws(
			' ',
			tipologie_indirizzi.nome,
			indirizzi.indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS indirizzo,
		immobili.scala,
		immobili.piano,
		immobili.interno,
		immobili.campanello,
		immobili.catasto_foglio,
		immobili.catasto_particella,
		immobili.catasto_sub,
		immobili.catasto_categoria,
		immobili.catasto_classe,
		immobili.catasto_consistenza,
		immobili.catasto_superficie,
		immobili.catasto_rendita,
		(
			SELECT group_concat( zone_path( zone_indirizzi.id_zona ) SEPARATOR ' | ' )
			FROM zone_indirizzi
			WHERE zone_indirizzi.id_indirizzo = indirizzi.id
		) AS zone,
		immobili.id_account_proprietario,
		immobili.id_gruppo_proprietario,
		immobili.id_diritto_proprietario,
		immobili.id_diritto_gruppo,
		immobili.id_diritto_altri,
		immobili.id_account_inserimento,
		immobili.id_account_aggiornamento,
		concat_ws(
			' ',
			tipologie_immobili.nome,
			coalesce( concat( 'scala ', immobili.scala ), '' ),
			coalesce( concat( 'piano ', immobili.piano ), '' ),
			coalesce( concat( 'int. ', immobili.interno ), '' ),
			tipologie_edifici.nome,
			edifici.nome,
			tipologie_indirizzi.nome,
			indirizzi.indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS __label__
	FROM immobili
		LEFT JOIN tipologie_immobili ON tipologie_immobili.id = immobili.id_tipologia
		LEFT JOIN edifici ON edifici.id = immobili.id_edificio
		LEFT JOIN tipologie_edifici ON tipologie_edifici.id = edifici.id_tipologia
		LEFT JOIN indirizzi ON indirizzi.id = edifici.id_indirizzo
		LEFT JOIN tipologie_indirizzi ON tipologie_indirizzi.id = indirizzi.id_tipologia
		LEFT JOIN comuni ON comuni.id = indirizzi.id_comune
		LEFT JOIN provincie ON provincie.id = comuni.id_provincia
;

-- | 090000015711

-- immobili_anagrafica_view
CREATE OR REPLACE VIEW `immobili_anagrafica_view` AS
	SELECT
		immobili_anagrafica.id,
		immobili_anagrafica.ordine,
		immobili_anagrafica.id_immobile,
		immobili_anagrafica.id_anagrafica,
		coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS anagrafica,
		immobili_anagrafica.id_ruolo,
		ruoli_anagrafica.nome AS ruolo,
		immobili_anagrafica.note,
		immobili_anagrafica.id_account_inserimento,
		immobili_anagrafica.id_account_aggiornamento,
		concat_ws(
			' / ',
			immobili_anagrafica.id_immobile,
			coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			ruoli_anagrafica.nome
		) AS __label__
	FROM immobili_anagrafica
		LEFT JOIN anagrafica ON anagrafica.id = immobili_anagrafica.id_anagrafica
		LEFT JOIN ruoli_anagrafica ON ruoli_anagrafica.id = immobili_anagrafica.id_ruolo
;

-- | 090000015751

-- immobili_caratteristiche_view
CREATE OR REPLACE VIEW `immobili_caratteristiche_view` AS
	SELECT
		immobili_caratteristiche.id,
		immobili_caratteristiche.ordine,
		immobili_caratteristiche.id_immobile,
		immobili_caratteristiche.id_caratteristica,
		immobili_caratteristiche.id_lingua,
		caratteristiche.nome AS caratteristica,
		immobili_caratteristiche.valore,
		immobili_caratteristiche.note,
		immobili_caratteristiche.se_assente,
		immobili_caratteristiche.id_account_inserimento,
		immobili_caratteristiche.id_account_aggiornamento,
		concat(
			immobili_caratteristiche.id_immobile,
			' / ',
			caratteristiche.nome
		) AS __label__
	FROM immobili_caratteristiche
		LEFT JOIN caratteristiche ON caratteristiche.id = immobili_caratteristiche.id_caratteristica
;

-- | 090000015801

-- indirizzi_view
-- tipologia: tabella gestita
-- verifica: 2021-09-23 16:08 Fabio Mosti
CREATE OR REPLACE VIEW indirizzi_view AS
	SELECT
		indirizzi.id,
		indirizzi.id_tipologia,
		tipologie_indirizzi.nome AS tipologia,
		indirizzi.id_comune,
		comuni.nome AS comune,
		comuni.id_provincia,
		provincie.nome AS provincia,
		provincie.id_regione,
		regioni.nome AS regione,
		regioni.id_stato,
		stati.nome AS stato,
		indirizzi.localita,
		indirizzi.indirizzo,
		indirizzi.civico,
		indirizzi.cap,
		indirizzi.latitudine,
		indirizzi.longitudine,
		indirizzi.token,
		indirizzi.timestamp_geolocalizzazione,
		indirizzi.id_zona,
		indirizzi.id_account_proprietario,
		indirizzi.id_gruppo_proprietario,
		indirizzi.id_diritto_proprietario,
		indirizzi.id_diritto_gruppo,
		indirizzi.id_diritto_altri,
		indirizzi.id_account_inserimento,
		indirizzi.id_account_aggiornamento,
		concat_ws(
			' ',
			tipologie_indirizzi.nome,
			indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS __label__
	FROM indirizzi
		LEFT JOIN tipologie_indirizzi ON tipologie_indirizzi.id = indirizzi.id_tipologia
		LEFT JOIN comuni ON comuni.id = indirizzi.id_comune
		LEFT JOIN provincie ON provincie.id = comuni.id_provincia
		LEFT JOIN regioni ON regioni.id = provincie.id_regione
		LEFT JOIN stati ON stati.id = regioni.id_stato
;

-- | 090000015851

-- indirizzi_caratteristiche_view
CREATE OR REPLACE VIEW `indirizzi_caratteristiche_view` AS
	SELECT
		indirizzi_caratteristiche.id,
		indirizzi_caratteristiche.ordine,
		indirizzi_caratteristiche.id_indirizzo,
		indirizzi_caratteristiche.id_caratteristica,
		indirizzi_caratteristiche.id_lingua,
		caratteristiche.nome AS caratteristica,
		indirizzi_caratteristiche.valore,
		indirizzi_caratteristiche.note,
		indirizzi_caratteristiche.se_assente,
		indirizzi_caratteristiche.id_account_inserimento,
		indirizzi_caratteristiche.id_account_aggiornamento,
		concat(
			indirizzi_caratteristiche.id_indirizzo,
			' / ',
			caratteristiche.nome
		) AS __label__
	FROM indirizzi_caratteristiche
		LEFT JOIN caratteristiche ON caratteristiche.id = indirizzi_caratteristiche.id_caratteristica
;

-- | 090000016000

-- iva_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW iva_view AS
	SELECT
		iva.id,
		iva.codice,
		iva.nome,
		iva.aliquota,
		iva.descrizione,
		iva.data_archiviazione,
		iva.nome AS __label__
	FROM
		iva
;

-- | 090000016201

-- job_view
-- tipologia: tabella gestita
-- verifica: 2021-09-24 17:19 Fabio Mosti
CREATE OR REPLACE VIEW job_view AS
	SELECT
		job.id,
		job.nome,
		job.job,
		job.totale,
		job.corrente,
		job.iterazioni,
		job.delay,
		job.token,
		job.se_foreground,
		job.timestamp_apertura,
        -- concat( ( ( unix_timestamp() - job.timestamp_apertura ) / job.corrente ), 's' ) AS velocita,
        -- from_unixtime( ceil( unix_timestamp() + ( ( ( unix_timestamp() - job.timestamp_apertura ) / job.corrente ) * ( job.totale - job.corrente ) ) ), '%Y-%m-%d %H:%i' ) AS proiezione,
        concat( ( ( coalesce( job.timestamp_esecuzione, unix_timestamp() ) - job.timestamp_apertura ) / job.corrente ), 's' ) AS velocita,
        from_unixtime( ceil( coalesce( job.timestamp_esecuzione, unix_timestamp() ) + ( ( ( coalesce( job.timestamp_esecuzione, unix_timestamp() ) - job.timestamp_apertura ) / job.corrente ) * ( job.totale - job.corrente ) ) ), '%Y-%m-%d %H:%i' ) AS proiezione,
		from_unixtime( job.timestamp_apertura, '%Y-%m-%d %H:%i' ) AS data_ora_apertura,
		job.timestamp_esecuzione,
		from_unixtime( job.timestamp_esecuzione, '%Y-%m-%d %H:%i' ) AS data_ora_esecuzione,
		job.timestamp_completamento,
		from_unixtime( job.timestamp_completamento, '%Y-%m-%d %H:%i' ) AS data_ora_completamento,
		job.id_account_inserimento,
		job.id_account_aggiornamento,
		job.nome AS __label__
	FROM job
;

-- | 090000016601

-- licenze_view
-- tipologia: tabella gestita
-- verifica: 2026-11-11 punto 6, riga 246
CREATE OR REPLACE VIEW `licenze_view` AS
	SELECT
		licenze.id,
		licenze.id_tipologia,
		tipologie_licenze.nome AS tipologia,
		tipologie_licenze.giorni_validita,
		tipologie_licenze.giorni_rinnovo,
		licenze.codice,
		licenze.nome,
		coalesce( licenze.id_anagrafica, min( contratti_anagrafica.id_anagrafica ) ) AS id_anagrafica,
		group_concat( DISTINCT coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) SEPARATOR ', ' ) AS anagrafica,
		licenze.id_rivenditore,
		coalesce( a2.denominazione , concat( a2.cognome, ' ', a2.nome ), '' ) AS rivenditore,
		licenze.postazioni,
		licenze.testo,
		licenze.note,
		licenze.timestamp_distribuzione,
		min( rinnovi.data_inizio ) AS data_inizio,
		max( rinnovi.data_fine ) AS data_fine,
		max( rinnovi.id_contratto ) AS id_contratto,
		group_concat( DISTINCT tipologie_contratti.nome SEPARATOR ', ' ) AS tipologia_contratto,
		group_concat( DISTINCT concat_ws( '§', software.codice, software.nome ) SEPARATOR ' | ' ) AS software,
		licenze.id_account_proprietario,
		licenze.id_gruppo_proprietario,
		licenze.id_diritto_proprietario,
		licenze.id_diritto_gruppo,
		licenze.id_diritto_altri,
		licenze.id_account_inserimento,
		licenze.timestamp_inserimento,
		licenze.id_account_aggiornamento,
		licenze.timestamp_aggiornamento,
		concat_ws( ' ', coalesce( nullif( licenze.codice, '' ), nullif( licenze.nome, '' ), licenze.id ), tipologie_licenze.nome ) AS __label__
	FROM licenze
		LEFT JOIN tipologie_licenze ON tipologie_licenze.id = licenze.id_tipologia
		LEFT JOIN rinnovi ON rinnovi.id_licenza = licenze.id
		LEFT JOIN licenze_software ON licenze_software.id_licenza = licenze.id
		LEFT JOIN software ON software.id = licenze_software.id_software
		LEFT JOIN contratti ON contratti.id = rinnovi.id_contratto
		LEFT JOIN tipologie_contratti ON tipologie_contratti.id = contratti.id_tipologia
		LEFT JOIN contratti_anagrafica ON contratti_anagrafica.id_contratto = contratti.id
			AND contratti_anagrafica.id_ruolo IN ( SELECT id FROM ruoli_anagrafica WHERE se_contraente = 1 )
		LEFT JOIN anagrafica AS a1 ON a1.id = coalesce( licenze.id_anagrafica, contratti_anagrafica.id_anagrafica )
		LEFT JOIN anagrafica AS a2 ON a2.id = licenze.id_rivenditore
	GROUP BY licenze.id
;

-- | 090000016701

-- licenze_software_view
-- tipologia: tabella gestita
-- verifica: 2026-10-16 punto 6, riga 88
CREATE OR REPLACE VIEW `licenze_software_view` AS
	SELECT
		licenze_software.id,
		licenze_software.ordine,
		licenze_software.id_licenza,
		licenze_software.id_software,
		licenze_software.id_account_inserimento,
		licenze_software.id_account_aggiornamento,
		CONCAT(
			licenze.nome,
			' | ',
			software.nome
		) AS __label__
	FROM licenze_software
		LEFT JOIN licenze ON licenze.id = licenze_software.id_licenza
		LEFT JOIN software ON software.id = licenze_software.id_software
;

-- | 090000016800

-- lingue_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW lingue_view AS                         --
  SELECT                                                      --
    lingue.id,                                                --
    lingue.nome,                                              --
    lingue.note,                                              --
    lingue.iso6391alpha2,                                     --
    lingue.iso6393alpha3,                                     --
    lingue.ietf,                                              --
    lingue.nome AS __label__                                  -- etichetta per le tendine e le liste
  FROM lingue                                                 --
  ;                                                           --

-- | 090000017001

-- liste_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW liste_view AS                          --
  SELECT                                                      --
    liste.id,                                                 --
    liste.codice,                                             --
    liste.nome,                                               --
    liste.note,                                               --
    liste.id_account_proprietario,                            --
    liste.id_gruppo_proprietario,                             --
    liste.id_diritto_proprietario,                            --
    liste.id_diritto_gruppo,                                  --
    liste.id_diritto_altri,                                   --
    liste.nome AS __label__                                   -- etichetta per le tendine e le liste
  FROM liste                                                  --
  ;                                                           --

-- | 090000017101

-- liste_mail_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW liste_mail_view AS                                                --
  SELECT                                                                                 --
    liste_mail.id,                                                                       --
    liste_mail.ordine,                                                                   --
    liste_mail.id_lista,                                                                 --
    liste.nome AS lista,                                                                 --
    liste_mail.id_mail,                                                                  --
    mail.indirizzo AS mail,                                                              --
    mail.id_anagrafica,                                                                  --
    coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,  --
    a1.nome AS anagrafica_nome,                                                          --
    a1.cognome AS anagrafica_cognome,                                                    --
    a1.denominazione AS anagrafica_denominazione,                                        --
    a1.codice_fiscale AS anagrafica_codice_fiscale,                                      --
    a1.codice AS anagrafica_codice,                                                      --
    liste_mail.id_account_inserimento,                                                   --
    liste_mail.id_account_aggiornamento,                                                 --
    concat(                                                                              --
      liste.nome,                                                                        --
      ' / ',                                                                             --
      mail.indirizzo                                                                     --
    ) AS __label__                                                                       -- etichetta per le tendine e le liste
  FROM liste_mail                                                                        --
    LEFT JOIN liste ON liste.id = liste_mail.id_lista                                    --
    LEFT JOIN mail ON mail.id = liste_mail.id_mail                                       --
    LEFT JOIN anagrafica AS a1 ON a1.id = mail.id_anagrafica                             --
  ;                                                                                      --

-- | 090000017200

-- listini_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW listini_view AS                                                   --
  SELECT                                                                                 --
    listini.id,                                                                          --
    listini.id_genitore,                                                                 --
    listini.id_tipologia,                                                                --
    tipologie_listini_path( listini.id_tipologia ) AS tipologia,                         --
    listini.codice,                                                                      --
    listini.nome,                                                                        --
    listini.id_emittente,                                                                --
    coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS emittente,   --
    listini.id_valuta,                                                                   --
    valute.iso4217 AS valuta,                                                            --
    listini.sconto_su_genitore,                                                          --
    listini.note,                                                                        --
    listini.se_default_su_genitore,                                                      --
    listini.data_archiviazione,                                                          --
    listini.id_account_inserimento,                                                      --
    listini.id_account_aggiornamento,                                                    --
    concat_ws(                                                                           --
      ' ',                                                                               --
      listini.codice,                                                                    --
      listini_path( listini.id ),                                                        --
      valute.iso4217                                                                     --
    ) AS __label__                                                                       -- etichetta per le tendine e le liste
  FROM listini                                                                           --
    LEFT JOIN valute ON valute.id = listini.id_valuta                                    --
    LEFT JOIN anagrafica AS a1 ON a1.id = listini.id_emittente                           --
  ;                                                                                      --

-- | 090000017401

-- listini_clienti_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW listini_clienti_view AS                                           --
  SELECT                                                                                 --
    listini_clienti.id,                                                                  --
    listini_clienti.ordine,                                                              --
    listini_clienti.id_listino,                                                          --
    listini.codice AS listino_codice,                                                    --
    concat( listini.nome, ' ', valute.iso4217 ) AS listino,                              --
    listini_clienti.id_cliente,                                                          --
    coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS cliente,     --
    a1.nome AS cliente_nome,                                                             --
    a1.cognome AS cliente_cognome,                                                       --
    a1.denominazione AS cliente_denominazione,                                           --
    a1.codice_fiscale AS cliente_codice_fiscale,                                         --
    a1.codice AS cliente_codice,                                                         --
    listini_clienti.id_account_inserimento,                                              --
    listini_clienti.id_account_aggiornamento,                                            --
    concat(                                                                              --
      listini.nome,                                                                      --
      ' ',                                                                               --
      valute.iso4217,                                                                    --
      ' / ',                                                                             --
      coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' )               --
    ) AS __label__                                                                       -- etichetta per le tendine e le liste
  FROM listini_clienti                                                                   --
    LEFT JOIN listini ON listini.id = listini_clienti.id_listino                         --
    LEFT JOIN valute ON valute.id = listini.id_valuta                                    --
    LEFT JOIN anagrafica AS a1 ON a1.id = listini_clienti.id_cliente                     --
  ;                                                                                      --

-- | 090000017491

-- listini_zone_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW listini_zone_view AS                                              --
  SELECT                                                                                 --
    listini_zone.id,                                                                     --
    listini_zone.ordine,                                                                 --
    listini_zone.id_listino,                                                             --
    listini.codice AS listino_codice,                                                    --
    concat( listini.nome, ' ', valute.iso4217 ) AS listino,                              --
    listini_zone.id_zona,                                                                --
    zone.nome AS zona,                                                                   --
    listini_zone.id_account_inserimento,                                                 --
    listini_zone.id_account_aggiornamento,                                               --
    concat(                                                                              --
      listini.nome,                                                                      --
      ' ',                                                                               --
      valute.iso4217,                                                                    --
      ' / ',                                                                             --
      zone.nome                                                                          --
    ) AS __label__                                                                       -- etichetta per le tendine e le liste
  FROM listini_zone                                                                      --
    LEFT JOIN listini ON listini.id = listini_zone.id_listino                            --
    LEFT JOIN valute ON valute.id = listini.id_valuta                                    --
    LEFT JOIN zone ON zone.id = listini_zone.id_zona                                     --
  ;                                                                                      --

-- | 090000017801

-- lotti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-20 punto 6, riga 108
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

-- | 090000018001

-- luoghi
-- tipologia: tabella gestita
-- verifica: 2026-10-19 punto 6, riga 95
CREATE OR REPLACE VIEW `luoghi_view` AS
	SELECT
		luoghi.id,
		luoghi.id_genitore,
		luoghi.id_tipologia,
		tipologie_luoghi_path( luoghi.id_tipologia ) AS tipologia,
		luoghi.nome,
		luoghi.id_indirizzo,
		concat_ws(
			' ',
			tipologie_indirizzi.nome,
			indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS indirizzo,
		luoghi.id_edificio,
		luoghi.id_immobile,
		luoghi.id_vano,
		luoghi.url,
		luoghi.id_account_proprietario,
		luoghi.id_gruppo_proprietario,
		luoghi.id_diritto_proprietario,
		luoghi.id_diritto_gruppo,
		luoghi.id_diritto_altri,
		luoghi.id_account_inserimento,
		luoghi.id_account_aggiornamento,
		luoghi_path( luoghi.id ) AS __label__
	FROM luoghi
		LEFT JOIN indirizzi ON indirizzi.id = luoghi.id_indirizzo
		LEFT JOIN tipologie_indirizzi ON tipologie_indirizzi.id = indirizzi.id_tipologia
		LEFT JOIN comuni ON comuni.id = indirizzi.id_comune
		LEFT JOIN provincie ON provincie.id = comuni.id_provincia
;

-- | 090000018200

-- macro_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW macro_view AS                                                     --
  SELECT                                                                                 --
    macro.id,                                                                            --
    macro.ordine,                                                                        --
    macro.id_pagina,                                                                     --
    macro.id_prodotto,                                                                   --
    macro.id_articolo,                                                                   --
    macro.id_categoria_prodotti,                                                         --
    macro.id_marchio,                                                                    --
    macro.id_categoria_marchi,                                                           --
    macro.id_notizia,                                                                    --
    macro.id_annuncio,                                                                   --
    macro.id_categoria_notizie,                                                          --
    macro.id_categoria_annunci,                                                          --
    macro.id_risorsa,                                                                    --
    macro.id_categoria_risorse,                                                          --
    macro.id_progetto,                                                                   --
    macro.id_categoria_progetti,                                                         --
    macro.id_pianificazione,                                                             --
    macro.macro,                                                                         --
    macro.id_account_inserimento,                                                        --
    macro.id_account_aggiornamento,                                                      --
    macro.macro AS __label__                                                             -- etichetta per le tendine e le liste
  FROM macro                                                                             --
  ;                                                                                      --

-- | 090000018600

-- mail_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `mail_view` AS
	SELECT
		mail.id,
		mail.ordine,
		mail.id_anagrafica,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		mail.id_ruolo,
		ruoli_mail.nome AS ruolo,
		mail.indirizzo,
		mail.server,
		mail.note,
		mail.se_notifiche,
		mail.se_pec,
		mail.id_account_inserimento,
		mail.id_account_aggiornamento,
		concat_ws(
			' ',
			coalesce(
				a1.denominazione,
				concat(
					a1.cognome,
					' ',
					a1.nome
				)
			),
			mail.indirizzo
		) AS __label__
	FROM mail
		LEFT JOIN anagrafica AS a1 ON a1.id = mail.id_anagrafica
		LEFT JOIN ruoli_mail ON ruoli_mail.id = mail.id_ruolo
;

-- | 090000018800

-- mail_out_view
CREATE OR REPLACE VIEW `mail_out_view` AS
	SELECT
		mail_out.id,
		mail_out.ordine,
		mail_out.id_mailing,
		mailing.nome AS mailing,
		mail_out.mittente,
		mail_out.destinatari,
		mail_out.destinatari_cc,
		mail_out.destinatari_bcc,
		mail_out.oggetto,
		mail_out.allegati,
		mail_out.headers,
		mail_out.server,
		mail_out.tentativi,
		mail_out.token,
		mail_out.timestamp_elaborazione,
		mail_out.timestamp_composizione,
		mail_out.timestamp_invio,
		from_unixtime( mail_out.timestamp_invio, '%Y-%m-%d %H:%i' ) AS data_ora_invio,
		mail_out.id_account_inserimento,
		mail_out.id_account_aggiornamento,
		concat(
			mail_out.id,
			' / ',
			mail_out.oggetto,
			if( mail_out.token = 'TROPPI_TENTATIVI', concat( ' ( ferma dopo ', mail_out.tentativi, ' tentativi )' ), '' )
		) AS __label__
	FROM mail_out
		LEFT JOIN mailing ON mailing.id = mail_out.id_mailing
;

-- | 090000018900

-- mail_sent_view
CREATE OR REPLACE VIEW `mail_sent_view` AS
	SELECT
		mail_sent.id,
		mail_sent.ordine,
		mail_sent.id_mailing,
		mailing.nome AS mailing,
		mail_sent.mittente,
		mail_sent.destinatari,
		mail_sent.destinatari_cc,
		mail_sent.destinatari_bcc,
		mail_sent.oggetto,
		mail_sent.allegati,
		mail_sent.headers,
		mail_sent.server,
		mail_sent.tentativi,
		mail_sent.token,
		mail_sent.timestamp_elaborazione,
		mail_sent.timestamp_composizione,
		mail_sent.timestamp_invio,
		from_unixtime( mail_sent.timestamp_invio, '%Y-%m-%d %H:%i' ) AS data_ora_invio,
		mail_sent.id_account_inserimento,
		mail_sent.id_account_aggiornamento,
		concat(
			mail_sent.id,
			' / ',
			mail_sent.oggetto
		) AS __label__
	FROM mail_sent
		LEFT JOIN mailing ON mailing.id = mail_sent.id_mailing
;

-- | 090000018901

-- mail_status_view
CREATE OR REPLACE VIEW `mail_status_view` AS
	SELECT
		mail_status.id,
		mail_status.id_tipologia,
		tipologie_mail_status.nome AS tipologia,
		mail_status.indirizzo,
		mail_status.dominio,
		mail_status.stato,
		mail_status.motivo,
		mail_status.punteggio,
		mail_status.tentativi,
		mail_status.se_accept_all,
		mail_status.se_ruolo,
		mail_status.se_temporanea,
		mail_status.se_gratuita,
		mail_status.timestamp_verifica,
		from_unixtime( mail_status.timestamp_verifica, '%Y-%m-%d %H:%i' ) AS data_ora_verifica,
		mail_status.id_account_inserimento,
		mail_status.id_account_aggiornamento,
		concat_ws(
			' ',
			mail_status.indirizzo,
			tipologie_mail_status.nome
		) AS __label__
	FROM mail_status
		LEFT JOIN tipologie_mail_status ON tipologie_mail_status.id = mail_status.id_tipologia
;

-- | 090000019001

-- mailing_view
CREATE OR REPLACE VIEW `mailing_view` AS
	SELECT
		mailing.id,
		mailing.nome,
		mailing.note,
		mailing.timestamp_invio,
		from_unixtime( mailing.timestamp_invio, '%Y-%m-%d %H:%i' ) AS data_ora_invio,
		mailing.id_account_proprietario,
		mailing.id_gruppo_proprietario,
		mailing.id_diritto_proprietario,
		mailing.id_diritto_gruppo,
		mailing.id_diritto_altri,
		mailing.id_account_inserimento,
		mailing.id_account_aggiornamento,
		mailing.nome AS __label__
	FROM mailing
;

-- | 090000019051

-- mailing_liste_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW mailing_liste_view AS                                             --
  SELECT                                                                                 --
    mailing_liste.id,                                                                    --
    mailing_liste.ordine,                                                                --
    mailing_liste.id_lista,                                                              --
    liste.nome AS lista,                                                                 --
    mailing_liste.id_mailing,                                                            --
    mailing.nome AS mailing,                                                             --
    mailing_liste.id_account_inserimento,                                                --
    mailing_liste.id_account_aggiornamento,                                              --
    concat(                                                                              --
      mailing.nome,                                                                      --
      ' / ',                                                                             --
      liste.nome                                                                         --
    ) AS __label__                                                                       -- etichetta per le tendine e le liste
  FROM mailing_liste                                                                     --
    LEFT JOIN liste ON liste.id = mailing_liste.id_lista                                 --
    LEFT JOIN mailing ON mailing.id = mailing_liste.id_mailing                           --
  ;                                                                                      --

-- | 090000019101

-- mailing_mail_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW mailing_mail_view AS                                              --
  SELECT                                                                                 --
    mailing_mail.id,                                                                     --
    mailing_mail.ordine,                                                                 --
    mailing_mail.id_mail,                                                                --
    mail.indirizzo AS mail,                                                              --
    mail.id_anagrafica,                                                                  --
    coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,  --
    mailing_mail.id_mailing,                                                             --
    mailing.nome AS mailing,                                                             --
    mailing_mail.id_mail_out,                                                            --
    mailing_mail.id_mail_sent,                                                           --
    mailing_mail.timestamp_generazione,                                                  --
    from_unixtime( mailing_mail.timestamp_generazione, '%Y-%m-%d %H:%i' ) AS data_ora_generazione,--
    mailing_mail.timestamp_invio,                                                        --
    from_unixtime( mailing_mail.timestamp_invio, '%Y-%m-%d %H:%i' ) AS data_ora_invio,   --
    mailing_mail.id_account_inserimento,                                                 --
    mailing_mail.id_account_aggiornamento,                                               --
    concat(                                                                              --
      mailing.nome,                                                                      --
      ' / ',                                                                             --
      mail.indirizzo                                                                     --
    ) AS __label__                                                                       -- etichetta per le tendine e le liste
  FROM mailing_mail                                                                      --
    LEFT JOIN mailing ON mailing.id = mailing_mail.id_mailing                            --
    LEFT JOIN mail ON mail.id = mailing_mail.id_mail                                     --
    LEFT JOIN anagrafica AS a1 ON a1.id = mail.id_anagrafica                             --
  ;                                                                                      --

-- | 090000020200

-- marchi_view
CREATE OR REPLACE VIEW `marchi_view` AS
	SELECT
		marchi.id,
		marchi.nome,
		marchi.id_produttore,
		produttori.denominazione AS produttore,
		marchi.note,
		marchi.template,
		marchi.schema_html,
		marchi.tema_css,
		marchi.se_sitemap,
		marchi.se_cacheable,
		marchi.id_sito,
		marchi.id_pagina,
		marchi.data_archiviazione,
		marchi.id_account_proprietario,
		marchi.id_gruppo_proprietario,
		marchi.id_diritto_proprietario,
		marchi.id_diritto_gruppo,
		marchi.id_diritto_altri,
		marchi.id_account_inserimento,
		marchi.id_account_aggiornamento,
		marchi.nome AS __label__
	FROM marchi
		LEFT JOIN anagrafica AS produttori ON produttori.id = marchi.id_produttore
;

-- | 090000020400

-- marchi_categorie_view
CREATE OR REPLACE VIEW `marchi_categorie_view` AS
	SELECT
		marchi_categorie.id,
		marchi_categorie.ordine,
		marchi_categorie.id_marchio,
		marchi.nome AS marchio,
		marchi_categorie.id_categoria,
		categorie_marchi_path( marchi_categorie.id_categoria ) AS categoria,
		marchi_categorie.id_account_inserimento,
		marchi_categorie.id_account_aggiornamento,
		concat(
			marchi.nome,
			' / ',
			categorie_marchi_path( marchi_categorie.id_categoria )
		) AS __label__
	FROM marchi_categorie
		LEFT JOIN marchi ON marchi.id = marchi_categorie.id_marchio
;

-- | 090000020601

-- mastri_view
-- tipologia: tabella gestita
-- verifica: 2026-10-19 punto 6, riga 105
CREATE OR REPLACE VIEW `mastri_view` AS
	SELECT
		mastri.id,
		mastri.id_genitore,
		mastri.id_tipologia,
		tipologie_mastri.nome AS tipologia,
		mastri.codice,
		mastri.nome,
		coalesce( mastri.id_anagrafica, anagrafica_indirizzi.id_anagrafica ) AS id_anagrafica,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), a2.denominazione, concat( a2.cognome, ' ', a2.nome ), '' ) AS anagrafica,
		mastri.id_account,
		account.username AS account,
		mastri.id_progetto,
		progetti.nome AS progetto,
		mastri.id_anagrafica_indirizzi,
		coalesce( mastri.id_indirizzo, anagrafica_indirizzi.id_indirizzo ) AS id_indirizzo,
		concat_ws(
			' ',
			tipologie_indirizzi.nome,
			indirizzi.indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS indirizzo,
		mastri.id_edificio,
		mastri.id_immobile,
		mastri.id_vano,
		mastri.prefisso_modula,
		mastri.codice_modula,
		tipologie_mastri.se_magazzino,
		tipologie_mastri.se_conto,
		tipologie_mastri.se_registro,
		tipologie_mastri.se_credito,
		mastri.data_archiviazione,
		mastri.id_account_proprietario,
		mastri.id_gruppo_proprietario,
		mastri.id_diritto_proprietario,
		mastri.id_diritto_gruppo,
		mastri.id_diritto_altri,
		mastri.id_account_inserimento,
		mastri.id_account_aggiornamento,
		concat_ws( ' ', mastri.codice, mastri_path( mastri.id ) ) AS __label__
	FROM mastri
		LEFT JOIN tipologie_mastri ON tipologie_mastri.id = mastri.id_tipologia
		LEFT JOIN anagrafica_indirizzi ON anagrafica_indirizzi.id = mastri.id_anagrafica_indirizzi
		LEFT JOIN anagrafica AS a1 ON a1.id = anagrafica_indirizzi.id_anagrafica
		LEFT JOIN anagrafica AS a2 ON a2.id = mastri.id_anagrafica
		LEFT JOIN account ON account.id = mastri.id_account
		LEFT JOIN progetti ON progetti.id = mastri.id_progetto
		LEFT JOIN indirizzi ON indirizzi.id = coalesce( mastri.id_indirizzo, anagrafica_indirizzi.id_indirizzo )
		LEFT JOIN tipologie_indirizzi ON tipologie_indirizzi.id = indirizzi.id_tipologia
		LEFT JOIN comuni ON comuni.id = indirizzi.id_comune
		LEFT JOIN provincie ON provincie.id = comuni.id_provincia
;

-- | 090000020602

-- mastri_articoli_view
CREATE OR REPLACE VIEW `mastri_articoli_view` AS
	SELECT
		mastri_articoli.id,
		mastri_articoli.ordine,
		mastri_articoli.codice,
		mastri_articoli.id_mastro,
		mastri_path( mastri_articoli.id_mastro ) AS mastro,
		mastri_articoli.id_articolo,
		concat_ws( ' ', coalesce( articoli.codice, articoli.id ), prodotti.nome, articoli.nome ) AS articolo,
		mastri_articoli.id_ruolo,
		ruoli_mastri.nome AS ruolo,
		mastri_articoli.scorta_minima,
		mastri_articoli.scorta_massima,
		mastri_articoli.id_udm,
		udm.sigla AS udm,
		mastri_articoli.note,
		mastri_articoli.id_account_inserimento,
		mastri_articoli.id_account_aggiornamento,
		concat_ws(
			' / ',
			mastri_path( mastri_articoli.id_mastro ),
			concat_ws( ' ', coalesce( articoli.codice, articoli.id ), prodotti.nome, articoli.nome )
		) AS __label__
	FROM mastri_articoli
		LEFT JOIN articoli ON articoli.id = mastri_articoli.id_articolo
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto
		LEFT JOIN ruoli_mastri ON ruoli_mastri.id = mastri_articoli.id_ruolo
		LEFT JOIN udm ON udm.id = mastri_articoli.id_udm
;

-- | 090000020750

-- mastri_tipologie_asset_view
-- la colonna `tipologie` porta su OGNI riga l'elenco completo delle tipologie associate a quel
-- mastro, separate da virgola: serve agli elenchi, dove interessa sapere con che mezzi si arriva
-- a una collocazione senza doverne leggere le righe una per una. La grana della vista resta
-- quella della tabella ( una riga per associazione, GROUP BY sulla chiave primaria ) perche' il
-- controller standard fa SELECT * FROM <tabella>_view WHERE id = ? per caricare il record
CREATE OR REPLACE VIEW `mastri_tipologie_asset_view` AS
    SELECT
        mastri_tipologie_asset.id,
        mastri_tipologie_asset.ordine,
        mastri_tipologie_asset.id_mastro,
        mastri_path( mastri_tipologie_asset.id_mastro ) AS mastro,
        mastri_tipologie_asset.id_tipologia,
        tipologie_asset_path( mastri_tipologie_asset.id_tipologia ) AS tipologia,
        group_concat(
            DISTINCT tipologie_asset_path( altre.id_tipologia )
            ORDER BY tipologie_asset_path( altre.id_tipologia )
            SEPARATOR ', '
        ) AS tipologie,
        mastri_tipologie_asset.note,
        mastri_tipologie_asset.id_account_inserimento,
        mastri_tipologie_asset.id_account_aggiornamento,
        concat_ws(
            ' / ',
            mastri_path( mastri_tipologie_asset.id_mastro ),
            group_concat(
                DISTINCT tipologie_asset_path( altre.id_tipologia )
                ORDER BY tipologie_asset_path( altre.id_tipologia )
                SEPARATOR ', '
            )
        ) AS __label__
    FROM mastri_tipologie_asset
    LEFT JOIN mastri_tipologie_asset AS altre ON altre.id_mastro = mastri_tipologie_asset.id_mastro
    GROUP BY mastri_tipologie_asset.id
;

-- | 090000020800

-- mastri_tipologie_veicoli_view
-- la tabella associa a un mastro una TIPOLOGIA di veicolo, non un veicolo: il join era su
-- `veicoli` e faceva combaciare l'id_tipologia con un id di veicolo, restituendo una targa a
-- caso o NULL ( e la maschera, che riempie la tendina da tipologie_veicoli, scriveva altro )
-- la colonna `tipologie` porta su OGNI riga l'elenco completo delle tipologie associate a quel
-- mastro, separate da virgola: serve agli elenchi, dove interessa sapere con che mezzi si arriva
-- a una collocazione senza doverne leggere le righe una per una. La grana della vista resta
-- quella della tabella ( una riga per associazione, GROUP BY sulla chiave primaria ) perche' il
-- controller standard fa SELECT * FROM <tabella>_view WHERE id = ? per caricare il record
CREATE OR REPLACE VIEW `mastri_tipologie_veicoli_view` AS
    SELECT
        mastri_tipologie_veicoli.id,
        mastri_tipologie_veicoli.ordine,
        mastri_tipologie_veicoli.id_mastro,
        mastri_path( mastri_tipologie_veicoli.id_mastro ) AS mastro,
        mastri_tipologie_veicoli.id_tipologia,
        tipologie_veicoli_path( mastri_tipologie_veicoli.id_tipologia ) AS tipologia,
        group_concat(
            DISTINCT tipologie_veicoli_path( altre.id_tipologia )
            ORDER BY tipologie_veicoli_path( altre.id_tipologia )
            SEPARATOR ', '
        ) AS tipologie,
        mastri_tipologie_veicoli.note,
        mastri_tipologie_veicoli.id_account_inserimento,
        mastri_tipologie_veicoli.id_account_aggiornamento,
        concat_ws(
            ' / ',
            mastri_path( mastri_tipologie_veicoli.id_mastro ),
            group_concat(
                DISTINCT tipologie_veicoli_path( altre.id_tipologia )
                ORDER BY tipologie_veicoli_path( altre.id_tipologia )
                SEPARATOR ', '
            )
        ) AS __label__
    FROM mastri_tipologie_veicoli
    LEFT JOIN mastri_tipologie_veicoli AS altre ON altre.id_mastro = mastri_tipologie_veicoli.id_mastro
    GROUP BY mastri_tipologie_veicoli.id
;

-- | 090000021001

-- matricole_view
-- tipologia: tabella gestita
-- verifica: 2026-10-20 punto 6, riga 108
CREATE OR REPLACE VIEW `matricole_view` AS
	SELECT
		matricole.id,
		matricole.matricola,
		matricole.nome,
		matricole.id_articolo,
		concat_ws(
			' ',
			articoli.id,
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
		matricole.id_lotto,
		lotti.codice AS lotto,
		matricole.id_marchio,
		marchi.nome AS marchio,
		matricole.id_produttore,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS produttore,
		matricole.id_condizione,
		condizioni.nome AS condizione,
		matricole.note,
		matricole.data_scadenza,
		matricole.id_account_proprietario,
		matricole.id_gruppo_proprietario,
		matricole.id_diritto_proprietario,
		matricole.id_diritto_gruppo,
		matricole.id_diritto_altri,
		matricole.id_account_inserimento,
		matricole.id_account_aggiornamento,
		concat_ws(
			' ',
			matricole.matricola,
			'/',
			articoli.id,
			'/',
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
			),
			concat( 'scad. ', matricole.data_scadenza )
		) AS __label__
	FROM matricole
		LEFT JOIN articoli ON articoli.id = matricole.id_articolo
		LEFT JOIN udm AS udm_dimensioni ON udm_dimensioni.id = articoli.id_udm_dimensioni
		LEFT JOIN udm AS udm_peso ON udm_peso.id = articoli.id_udm_peso
		LEFT JOIN udm AS udm_volume ON udm_volume.id = articoli.id_udm_volume
		LEFT JOIN udm AS udm_capacita ON udm_capacita.id = articoli.id_udm_capacita
		LEFT JOIN udm AS udm_durata ON udm_durata.id = articoli.id_udm_durata
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto
		LEFT JOIN lotti ON lotti.id = matricole.id_lotto
		LEFT JOIN marchi ON marchi.id = matricole.id_marchio
		LEFT JOIN anagrafica AS a1 ON a1.id = matricole.id_produttore
		LEFT JOIN condizioni ON condizioni.id = matricole.id_condizione
;

-- | 090000021600

-- menu_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW menu_view AS                                                      --
  SELECT                                                                                 --
    menu.id,                                                                             --
    menu.ordine,                                                                         --
    menu.nome,                                                                           --
    menu.id_pagina,                                                                      --
    menu.id_prodotto,                                                                    --
    menu.id_categoria_prodotti,                                                          --
    menu.id_marchio,                                                                     --
    menu.id_categoria_marchi,                                                            --
    menu.id_notizia,                                                                     --
    menu.id_annuncio,                                                                    --
    menu.id_categoria_notizie,                                                           --
    menu.id_categoria_annunci,                                                           --
    menu.id_risorsa,                                                                     --
    menu.id_categoria_risorse,                                                           --
    menu.id_progetto,                                                                    --
    menu.id_categoria_progetti,                                                          --
    coalesce(                                                                            --
      t01.id_sito,                                                                       --
      t02.id_sito,                                                                       --
      t03.id_sito,                                                                       --
      t04.id_sito,                                                                       --
      t05.id_sito,                                                                       --
      t06.id_sito,                                                                       --
      t07.id_sito,                                                                       --
      t08.id_sito,                                                                       --
      t09.id_sito,                                                                       --
      t10.id_sito,                                                                       --
      t11.id_sito,                                                                       --
      t12.id_sito,                                                                       --
      t13.id_sito                                                                        --
    ) AS id_sito,                                                                        --
    menu.id_lingua,                                                                      --
    lingue.ietf,                                                                         --
    menu.menu,                                                                           --
    menu.ancora,                                                                         --
    menu.target,                                                                         --
    menu.sottopagine,                                                                    --
    menu.id_account_inserimento,                                                         --
    menu.id_account_aggiornamento,                                                       --
    concat_ws( ' / ', menu.menu, menu.ordine, lingue.ietf, menu.nome ) AS __label__      -- etichetta per le tendine e le liste
  FROM menu                                                                              --
    LEFT JOIN lingue ON lingue.id = menu.id_lingua                                       --
    LEFT JOIN pagine AS t01 ON t01.id = menu.id_pagina                                   --
    LEFT JOIN prodotti AS t02 ON t02.id = menu.id_prodotto                               --
    LEFT JOIN categorie_prodotti AS t03 ON t03.id = menu.id_categoria_prodotti           --
    LEFT JOIN marchi AS t04 ON t04.id = menu.id_marchio                                  --
    LEFT JOIN categorie_marchi AS t05 ON t05.id = menu.id_categoria_marchi               --
    LEFT JOIN notizie AS t06 ON t06.id = menu.id_notizia                                 --
    LEFT JOIN annunci AS t07 ON t07.id = menu.id_annuncio                                --
    LEFT JOIN categorie_notizie AS t08 ON t08.id = menu.id_categoria_notizie             --
    LEFT JOIN categorie_annunci AS t09 ON t09.id = menu.id_categoria_annunci             --
    LEFT JOIN risorse AS t10 ON t10.id = menu.id_risorsa                                 --
    LEFT JOIN categorie_risorse AS t11 ON t11.id = menu.id_categoria_risorse             --
    LEFT JOIN progetti AS t12 ON t12.id = menu.id_progetto                               --
    LEFT JOIN categorie_progetti AS t13 ON t13.id = menu.id_categoria_progetti           --
  ;                                                                                      --

-- | 090000021701

-- messaggi_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `messaggi_view` AS
	SELECT
		messaggi.id,
		messaggi.id_conversazione,
		conversazioni.nome AS conversazione,
		messaggi.id_account,
		account.username AS account,
		messaggi.testo,
		messaggi.timestamp_invio,
		messaggi.id_account_inserimento,
		messaggi.timestamp_inserimento,
		messaggi.id_account_aggiornamento,
		messaggi.timestamp_aggiornamento,
		concat_ws( ' - ', conversazioni.nome, account.username, from_unixtime( messaggi.timestamp_invio, '%Y-%m-%d %H:%i' ) ) AS __label__
	FROM messaggi
		LEFT JOIN conversazioni ON conversazioni.id = messaggi.id_conversazione
		LEFT JOIN account ON account.id = messaggi.id_account
;

-- | 090000021751

-- messaggi_account_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `messaggi_account_view` AS
	SELECT
		messaggi_account.id,
		messaggi_account.ordine,
		messaggi_account.id_account,
		account.username AS account,
		messaggi_account.id_messaggio,
		messaggi_account.timestamp_lettura,
		messaggi_account.id_account_inserimento,
		messaggi_account.timestamp_inserimento,
		messaggi_account.id_account_aggiornamento,
		messaggi_account.timestamp_aggiornamento,
		concat_ws( ' - ', messaggi_account.id_messaggio, account.username, from_unixtime( messaggi_account.timestamp_lettura, '%Y-%m-%d %H:%i' ) ) AS __label__
	FROM messaggi_account
		LEFT JOIN account ON account.id = messaggi_account.id_account
;

-- | 090000021800

-- metadati_view
CREATE OR REPLACE VIEW `metadati_view` AS
	SELECT
		metadati.id,
		metadati.id_lingua,
		lingue.ietf,
		metadati.id_anagrafica,
		metadati.id_account,
		metadati.id_pagina,
		metadati.id_prodotto,
		metadati.id_articolo,
		metadati.id_categoria_prodotti,
		metadati.id_marchio,
		metadati.id_categoria_marchi,
		metadati.id_notizia,
		metadati.id_annuncio,
		metadati.id_categoria_notizie,
		metadati.id_categoria_annunci,
		metadati.id_risorsa,
		metadati.id_categoria_risorse,
		metadati.id_immagine,
		metadati.id_video,
		metadati.id_audio,
		metadati.id_file,
		metadati.id_documento,
		metadati.id_documenti_articoli,
		metadati.id_asset,
		metadati.id_progetto,
		metadati.id_categoria_progetti,
		metadati.id_indirizzo,
		metadati.id_edificio,
		metadati.id_immobile,
		metadati.id_vano,
		metadati.id_contratto,
		metadati.id_valutazione,
		metadati.id_rinnovo,
		metadati.id_attivita,
		metadati.id_tipologia_attivita,
		metadati.id_banner,
		metadati.id_pianificazione,
		metadati.id_todo,
		metadati.id_tipologia_todo,
		metadati.id_tipologia_contratti,
		metadati.id_carrello,
		metadati.id_tipologia_corrispondenza,
		metadati.id_peso_tipologie_corrispondenza,
		metadati.nome,
		metadati.testo,
		metadati.id_account_inserimento,
		metadati.id_account_aggiornamento,
		concat_ws( ' ', metadati.nome, concat( '( ', lingue.ietf, ' )' ), ':', metadati.testo ) AS __label__
	FROM metadati
		LEFT JOIN lingue ON lingue.id = metadati.id_lingua
;

-- | 090000021801

-- metadati_articoli_view
CREATE OR REPLACE VIEW `metadati_articoli_view` AS
	SELECT
		metadati_articoli.id,
		metadati_articoli.id_lingua,
		lingue.nome AS lingua,
		metadati_articoli.id_articolo,
		concat_ws( ' ', prodotti.nome, articoli.nome ) AS articolo,
		metadati_articoli.nome,
		metadati_articoli.id_account_inserimento,
		metadati_articoli.id_account_aggiornamento,
		concat_ws(
			' / ',
			concat_ws( ' ', prodotti.nome, articoli.nome ),
			metadati_articoli.nome
		) AS __label__
	FROM metadati_articoli
		LEFT JOIN lingue ON lingue.id = metadati_articoli.id_lingua
		LEFT JOIN articoli ON articoli.id = metadati_articoli.id_articolo
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto
;

-- | 090000021802

-- metadati_prodotti_view
CREATE OR REPLACE VIEW `metadati_prodotti_view` AS
	SELECT
		metadati_prodotti.id,
		metadati_prodotti.id_lingua,
		lingue.nome AS lingua,
		metadati_prodotti.id_prodotto,
		prodotti.nome AS prodotto,
		metadati_prodotti.nome,
		metadati_prodotti.id_account_inserimento,
		metadati_prodotti.id_account_aggiornamento,
		concat_ws(
			' / ',
			prodotti.nome,
			metadati_prodotti.nome
		) AS __label__
	FROM metadati_prodotti
		LEFT JOIN lingue ON lingue.id = metadati_prodotti.id_lingua
		LEFT JOIN prodotti ON prodotti.id = metadati_prodotti.id_prodotto
;

-- | 090000021900

-- modalita_pagamento_view
-- tipologia: tabella standard
-- funzione: espone le modalita' di pagamento con l'etichetta codice SdI - nome per le tendine
CREATE OR REPLACE VIEW `modalita_pagamento_view` AS
	SELECT
		modalita_pagamento.id,
		modalita_pagamento.nome,
		modalita_pagamento.codice_sdi,
		concat( modalita_pagamento.codice_sdi, ' - ', modalita_pagamento.nome ) AS __label__
	FROM modalita_pagamento
;

-- | 090000021951

-- modalita_spedizione_view
-- tipologia: tabella assistita
-- verifica: 2026-10-20 punto 6, riga 115
CREATE OR REPLACE VIEW `modalita_spedizione_view` AS
	SELECT
		modalita_spedizione.id,
		modalita_spedizione.id_tipologia,
		modalita_spedizione.id_zona,
		zone.nome AS zona,
		modalita_spedizione.id_valuta,
		valute.utf8 AS valuta,
		modalita_spedizione.id_prodotto,
		modalita_spedizione.id_articolo,
		modalita_spedizione.id_iva,
		iva.nome AS iva,
		modalita_spedizione.id_categoria_prodotti,
		modalita_spedizione.lotto_spedizione,
		modalita_spedizione.importo_netto,
		modalita_spedizione.giorni_spedizione,
		modalita_spedizione.giorni_consegna,
		concat( zone.nome, ' - ', coalesce( prodotti.codice, articoli.codice, modalita_spedizione.id_prodotto, modalita_spedizione.id_articolo ) ) AS __label__
	FROM modalita_spedizione
		LEFT JOIN prodotti ON prodotti.id = modalita_spedizione.id_prodotto
		LEFT JOIN articoli ON articoli.id = modalita_spedizione.id_articolo
		LEFT JOIN zone ON zone.id = modalita_spedizione.id_zona
		LEFT JOIN iva ON iva.id = modalita_spedizione.id_iva
		LEFT JOIN valute ON valute.id = modalita_spedizione.id_valuta
;

-- | 090000022000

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

-- | 090000022100

-- notizie_anagrafica_view
CREATE OR REPLACE VIEW `notizie_anagrafica_view` AS
	SELECT
		notizie_anagrafica.id,
		notizie_anagrafica.ordine,
		notizie_anagrafica.id_notizia,
		notizie.nome AS notizia,
		notizie_anagrafica.id_anagrafica,
		coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS anagrafica,
		notizie_anagrafica.id_ruolo,
		ruoli_anagrafica.nome AS ruolo,
		notizie_anagrafica.note,
		notizie_anagrafica.id_account_inserimento,
		notizie_anagrafica.id_account_aggiornamento,
		concat_ws(
			' / ',
			notizie.nome,
			coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			ruoli_anagrafica.nome
		) AS __label__
	FROM notizie_anagrafica
		LEFT JOIN notizie ON notizie.id = notizie_anagrafica.id_notizia
		LEFT JOIN anagrafica ON anagrafica.id = notizie_anagrafica.id_anagrafica
		LEFT JOIN ruoli_anagrafica ON ruoli_anagrafica.id = notizie_anagrafica.id_ruolo
;

-- | 090000022201

-- notizie_categorie_view
-- tipologia: tabella gestita
-- le associazioni fra notizie e categorie, col percorso completo della categoria; modello di annunci_categorie_view
CREATE OR REPLACE VIEW `notizie_categorie_view` AS
	SELECT
		notizie_categorie.id,
		notizie_categorie.id_notizia,
		notizie.nome AS notizia,
		notizie_categorie.id_categoria,
		categorie_notizie_path( notizie_categorie.id_categoria ) AS categoria,
		notizie_categorie.ordine,
		notizie_categorie.id_account_inserimento,
		notizie_categorie.id_account_aggiornamento,
		concat(
			notizie.nome,
			' / ',
			categorie_notizie_path( notizie_categorie.id_categoria )
		) AS __label__
	FROM notizie_categorie
		LEFT JOIN notizie ON notizie.id = notizie_categorie.id_notizia
;

-- | 090000022250

-- offerte_view
-- tutte le offerte, emesse e ricevute ( decisione di Fabio, 03/10/2026 ); ricavata il 2026-10-04 dalla vecchia
-- offerte_attive_view ( tolta dal canone in d975b4a15 ) togliendo il filtro sull'emittente gestito, che adesso
-- applica l'elenco ( _offerte.commerciale.view.php ); materializzata in offerte_view_static
--
-- NOTA solo-legacy, deprecata ( schema canonico, punto 6, 12/11/2026 ): la leggono soltanto _0400.documenti di glisweb
-- e la sua statica; in latest le offerte sono una classe di righe di documenti, e _DO040.offerte le prende da
-- documenti_view_static restringendo su id_tipologia. Una classe di righe si filtra, non si materializza ( Fabio,
-- 12/11/2026 ): vista e statica si tolgono quando _0400 lascia glisweb
CREATE OR REPLACE VIEW `offerte_view` AS
    SELECT
		documenti.id,
		documenti.id_tipologia,
		tipologie_documenti.nome AS tipologia,
		documenti.codice,
		documenti.numero,
		documenti.sezionale,
		documenti.data,
		documenti.nome,
		documenti.id_emittente,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS emittente,
		documenti.id_destinatario,
		coalesce( a2.denominazione , concat( a2.cognome, ' ', a2.nome ), '' ) AS destinatario,
		documenti.id_mastro_provenienza,
		m1.nome AS mastro_provenienza,
		documenti.id_mastro_destinazione,
		m2.nome AS mastro_destinazione,
		documenti.id_causale,
		documenti.porto,
		documenti.id_trasportatore,
		documenti.id_account_inserimento,
		documenti.timestamp_inserimento,
		documenti.id_account_aggiornamento,
		documenti.timestamp_aggiornamento,
		concat(
			documenti.nome,
			' ',
			tipologie_documenti.sigla,
			' ',
			documenti.numero,
			'/',
			year( documenti.data ),
			' del ',
			documenti.data,
			' per ',
			coalesce(
				a2.denominazione,
				concat(
					a2.cognome,
					' ',
					a2.nome
				),
				''
			)
		) AS __label__
    FROM documenti
		LEFT JOIN anagrafica AS a1 ON a1.id = documenti.id_emittente
		LEFT JOIN anagrafica AS a2 ON a2.id = documenti.id_destinatario
		LEFT JOIN tipologie_documenti ON tipologie_documenti.id = documenti.id_tipologia
		LEFT JOIN mastri AS m1 ON m1.id = documenti.id_mastro_provenienza
		LEFT JOIN mastri AS m2 ON m2.id = documenti.id_mastro_destinazione
   	WHERE tipologie_documenti.se_offerta IS NOT NULL
;

-- | 090000022301

-- orari_view
-- tipologia: tabella gestita
-- le fasce orarie con la tipologia di contratto, la periodicità e il giorno; l'etichetta dice tipologia, giorno e
-- fascia, perché il nome è facoltativo
CREATE OR REPLACE VIEW `orari_view` AS
	SELECT
		orari.id,
		orari.nome,
		orari.id_tipologia_contratti,
		tipologie_contratti_path( orari.id_tipologia_contratti ) AS tipologia_contratti,
		orari.id_periodicita,
		periodicita.nome AS periodicita,
		orari.id_giorno,
		giorni.nome AS giorno,
		orari.ora_inizio,
		orari.ora_fine,
		orari.note,
		orari.id_account_inserimento,
		orari.id_account_aggiornamento,
		concat_ws(
			' ',
			tipologie_contratti_path( orari.id_tipologia_contratti ),
			giorni.nome,
			concat_ws( '-', orari.ora_inizio, orari.ora_fine )
		) AS __label__
	FROM orari
		LEFT JOIN periodicita ON periodicita.id = orari.id_periodicita
		LEFT JOIN giorni ON giorni.id = orari.id_giorno
;

-- | 090000022401

-- orari_contratti_view
-- tipologia: tabella gestita
-- le fasce dei turni di un contratto di lavoro col giorno e la tipologia di attivita' INPS del costo; l'etichetta dice
-- turno, giorno e fascia
CREATE OR REPLACE VIEW `orari_contratti_view` AS
	SELECT
		orari_contratti.id,
		orari_contratti.id_contratto,
		orari_contratti.turno,
		orari_contratti.id_giorno,
		giorni.nome AS giorno,
		orari_contratti.ora_inizio,
		orari_contratti.ora_fine,
		orari_contratti.id_costo,
		tipologie_attivita_inps.nome AS costo,
		orari_contratti.se_lavoro,
		orari_contratti.se_disponibile,
		orari_contratti.id_account_inserimento,
		orari_contratti.id_account_aggiornamento,
		concat_ws(
			' ',
			concat( 'turno ', orari_contratti.turno ),
			giorni.nome,
			concat_ws( '-', orari_contratti.ora_inizio, orari_contratti.ora_fine )
		) AS __label__
	FROM orari_contratti
		LEFT JOIN giorni ON giorni.id = orari_contratti.id_giorno
		LEFT JOIN costi_contratti ON costi_contratti.id = orari_contratti.id_costo
		LEFT JOIN tipologie_attivita_inps ON tipologie_attivita_inps.id = costi_contratti.id_tipologia
;

-- | 090000022801

-- organizzazioni_view
-- tipologia: tabella gestita
-- verifica: 2026-10-20 Fabio Mosti
--
-- vista dei nodi delle organizzazioni; l'etichetta e' il percorso del nodo nell'albero ( organizzazioni_path )
--
CREATE OR REPLACE VIEW `organizzazioni_view` AS
	SELECT
		organizzazioni.id,
		organizzazioni.id_genitore,
		organizzazioni.ordine,
		organizzazioni.nome,
		organizzazioni.id_anagrafica,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		organizzazioni.note,
		organizzazioni.id_account_proprietario,
		organizzazioni.id_gruppo_proprietario,
		organizzazioni.id_diritto_proprietario,
		organizzazioni.id_diritto_gruppo,
		organizzazioni.id_diritto_altri,
		organizzazioni.id_account_inserimento,
		organizzazioni.id_account_aggiornamento,
		organizzazioni_path( organizzazioni.id ) AS __label__
	FROM organizzazioni
		LEFT JOIN anagrafica AS a1 ON a1.id = organizzazioni.id_anagrafica
;

-- | 090000023100

-- pagamenti_view
CREATE OR REPLACE VIEW `pagamenti_view` AS
	SELECT
		pagamenti.id,
		coalesce( pagamenti.id_tipologia, documenti.id_tipologia ) AS id_tipologia,
		pagamenti.codice,
		pagamenti.id_modalita_pagamento,
		concat(modalita_pagamento.codice_sdi, ' - ' ,modalita_pagamento.nome) AS modalita_pagamento,
		tipologie_pagamenti.nome AS tipologia,
		pagamenti.ordine,
		pagamenti.nome,
		pagamenti.note,
		pagamenti.note_pagamento,
		coalesce( pagamenti.id_documento, carrelli_documenti.id_documento, documenti_articoli.id_documento ) AS id_documento,
		pagamenti.id_carrello,
		pagamenti.id_carrelli_articoli,
        concat(
			tipologie_documenti.sigla,
			' ',
			documenti.numero,
			'/',
			year( documenti.data ),
			' del ',
			documenti.data
		) AS documento,
		tipologie_documenti.id AS id_tipologia_documento,
		group_concat( DISTINCT carrelli_articoli.id_articolo SEPARATOR '|' ) AS id_articoli,
		group_concat( DISTINCT COALESCE( categorie_progetti.id, cp_disc.id ) SEPARATOR '|' ) AS id_categorie_progetti,
		group_concat( DISTINCT COALESCE( categorie_progetti.nome, cp_disc.nome ) SEPARATOR '|' ) AS categorie_progetti,
		group_concat( DISTINCT COALESCE( categorie_progetti_path_find_ancestor( categorie_progetti.id ), categorie_progetti_path_find_ancestor( cp_disc.id ) ) ) AS id_aree,
		group_concat( DISTINCT COALESCE( aree.nome, aree_abb.nome ) ) AS aree,
		group_concat( DISTINCT concat( pagamenti.id_coupon, ':', pagamenti.coupon_valore ) SEPARATOR '|' ) AS dettagli_coupon,
		pagamenti.id_mastro_provenienza,
		m1.nome AS mastro_provenienza,
		pagamenti.id_mastro_destinazione,
		m2.nome AS mastro_destinazione,
		coalesce( documenti.id_emittente, pagamenti.id_creditore ) AS id_emittente,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS emittente,
		coalesce( documenti.id_destinatario, pagamenti.id_debitore ) AS id_destinatario,
		coalesce( a2.denominazione , concat( a2.cognome, ' ', a2.nome ), '' ) AS destinatario,
		pagamenti.id_iban,
		iban.iban AS iban,
		pagamenti.importo_lordo_totale,
		pagamenti.id_coupon,
		pagamenti.coupon_valore,
		pagamenti.importo_lordo_finale,
		pagamenti.id_listino,
		listini.nome AS listino,
		pagamenti.id_pianificazione,
		pagamenti.data_scadenza,
		day( pagamenti.data_scadenza ) as giorno_scadenza,
		month( pagamenti.data_scadenza ) as mese_scadenza,
		year( pagamenti.data_scadenza ) as anno_scadenza,
        documenti.data_archiviazione,
		pagamenti.timestamp_pagamento,
		from_unixtime( pagamenti.timestamp_pagamento, '%Y-%m-%d' ) AS data_ora_pagamento,
		day( from_unixtime( pagamenti.timestamp_pagamento, '%Y-%m-%d' ) ) as giorno_pagamento,
		month( from_unixtime( pagamenti.timestamp_pagamento, '%Y-%m-%d' ) ) as mese_pagamento,
		year( from_unixtime( pagamenti.timestamp_pagamento, '%Y-%m-%d' ) ) as anno_pagamento,
		pagamenti.id_account_proprietario,
		pagamenti.id_gruppo_proprietario,
		pagamenti.id_diritto_proprietario,
		pagamenti.id_diritto_gruppo,
		pagamenti.id_diritto_altri,
		pagamenti.id_account_inserimento,
		pagamenti.id_account_aggiornamento,
		pagamenti.nome AS __label__
	FROM pagamenti
		LEFT JOIN tipologie_pagamenti ON tipologie_pagamenti.id = pagamenti.id_tipologia
		LEFT JOIN mastri AS m1 ON m1.id = pagamenti.id_mastro_provenienza
		LEFT JOIN mastri AS m2 ON m2.id = pagamenti.id_mastro_destinazione
		LEFT JOIN listini ON listini.id = pagamenti.id_listino
		LEFT JOIN modalita_pagamento ON modalita_pagamento.id = pagamenti.id_modalita_pagamento
		LEFT JOIN carrelli_articoli ON carrelli_articoli.id = pagamenti.id_carrelli_articoli
		LEFT JOIN carrelli ON carrelli.id = pagamenti.id_carrello
		LEFT JOIN carrelli_documenti ON carrelli_documenti.id_carrello = carrelli.id
		LEFT JOIN documenti_articoli ON documenti_articoli.id_carrelli_articoli = carrelli_articoli.id
		LEFT JOIN documenti ON documenti.id = coalesce( pagamenti.id_documento, carrelli_documenti.id_documento, documenti_articoli.id_documento )
		LEFT JOIN tipologie_documenti ON tipologie_documenti.id = documenti.id_tipologia
		LEFT JOIN anagrafica AS a1 ON a1.id = coalesce( documenti.id_emittente, pagamenti.id_creditore )
		LEFT JOIN anagrafica AS a2 ON a2.id = coalesce( documenti.id_destinatario, pagamenti.id_debitore )
		LEFT JOIN iban ON iban.id = pagamenti.id_iban
		LEFT JOIN coupon ON coupon.id = pagamenti.id_coupon
		LEFT JOIN contratti ON contratti.id = coupon.causale_id_contratto
		-- LEFT JOIN progetti ON progetti.id = contratti.id_progetto
		LEFT JOIN articoli ON articoli.id = carrelli_articoli.id_articolo
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto
		LEFT JOIN progetti ON IF( prodotti.id IS NOT NULL, progetti.id_prodotto = prodotti.id, progetti.id = contratti.id_progetto )
		LEFT JOIN progetti_categorie ON progetti_categorie.id_progetto = progetti.id
		LEFT JOIN categorie_progetti ON ( categorie_progetti.id = progetti_categorie.id_categoria AND categorie_progetti.se_disciplina = 1 )
		LEFT JOIN categorie_progetti AS aree ON aree.id = categorie_progetti_path_find_ancestor( categorie_progetti.id )
		LEFT JOIN tipologie_contratti AS tc_abb ON tc_abb.id_prodotto = prodotti.id AND tc_abb.se_abbonamento = 1
		-- la disciplina dell'abbonamento è memorizzata come metadati 'abbonamento|discipline' (multi-valore), non su tipologie_contratti.id_categoria_progetti
		LEFT JOIN metadati AS m_abb_disc ON m_abb_disc.id_tipologia_contratti = tc_abb.id AND m_abb_disc.nome = 'abbonamento|discipline'
		LEFT JOIN categorie_progetti AS cp_disc ON cp_disc.id = CAST( m_abb_disc.testo AS UNSIGNED ) AND cp_disc.se_disciplina = 1
		LEFT JOIN categorie_progetti AS aree_abb ON aree_abb.id = categorie_progetti_path_find_ancestor( cp_disc.id )
--	WHERE
--		tipologie_documenti.se_fattura = 1
--		OR
--		tipologie_documenti.se_nota_credito = 1
--		OR
--		tipologie_documenti.se_ricevuta = 1
--		OR
--		tipologie_documenti.se_pro_forma = 1
	GROUP BY pagamenti.id
;

-- | 090000023200

-- pagine_view
CREATE OR REPLACE VIEW pagine_view AS
	SELECT
		pagine.id,
		pagine.id_genitore,
		pagine.ordine,
		pagine.codice,
		pagine.nome,
		pagine.note,
		pagine.id_pagina_contenuti,
		pagine.template,
		pagine.schema_html,
		pagine.tema_css,
		pagine.se_sitemap,
		pagine.se_cacheable,
		pagine.id_sito,
		pagine.data_archiviazione,
		count( p1.id ) AS figli,
		pagine.id_account_proprietario,
		pagine.id_gruppo_proprietario,
		pagine.id_diritto_proprietario,
		pagine.id_diritto_gruppo,
		pagine.id_diritto_altri,
		pagine.id_account_inserimento,
		pagine.id_account_aggiornamento,
		pagine_path( pagine.id ) AS __label__
	FROM pagine
		LEFT JOIN pagine AS p1 ON p1.id_genitore = pagine.id
	GROUP BY pagine.id
;

-- | 090000023501

-- periodi_view
-- tipologia: tabella di supporto
-- verifica: 2022-05-24 12:57 Chiara GDL
-- i periodi con la tipologia; l'etichetta dice nome e date, e se il nome manca usa la tipologia al suo posto
CREATE OR REPLACE VIEW `periodi_view` AS
	SELECT
		periodi.id,
		periodi.id_genitore,
		periodi.id_tipologia,
		tipologie_periodi_path( periodi.id_tipologia ) AS tipologia,
		periodi.nome,
		periodi.id_contratto,
		periodi.data_inizio,
		periodi.data_fine,
		periodi.note,
		periodi.id_account_inserimento,
		periodi.id_account_aggiornamento,
		concat_ws(
			' ',
			coalesce( periodi.nome, tipologie_periodi_path( periodi.id_tipologia ) ),
			concat( 'dal ', periodi.data_inizio ),
			concat( 'al ', periodi.data_fine )
		) AS __label__
	FROM periodi
;

-- | 090000023701

-- pesi_tipologie_corrispondenza_view
CREATE OR REPLACE VIEW `pesi_tipologie_corrispondenza_view` AS
	SELECT
		pesi_tipologie_corrispondenza.id,
		pesi_tipologie_corrispondenza.id_tipologia,
		tipologie_corrispondenza_path( pesi_tipologie_corrispondenza.id_tipologia ) AS tipologia,
		pesi_tipologie_corrispondenza.nome,
		pesi_tipologie_corrispondenza.grammi_min,
		pesi_tipologie_corrispondenza.grammi_max,
		concat_ws(
			' ',
			tipologie_corrispondenza_path( pesi_tipologie_corrispondenza.id_tipologia ),
			pesi_tipologie_corrispondenza.nome,
			'da',
			pesi_tipologie_corrispondenza.grammi_min,
			'a',
			pesi_tipologie_corrispondenza.grammi_max
		) AS __label__
	FROM pesi_tipologie_corrispondenza
;

-- | 090000023800

-- pianificazioni_view
CREATE OR REPLACE VIEW `pianificazioni_view` AS
	SELECT
		pianificazioni.id,
		pianificazioni.id_genitore,
		pianificazioni.id_progetto,
		pianificazioni.id_todo,
		pianificazioni.id_attivita,
		pianificazioni.id_contratto,
		pianificazioni.id_anagrafica,
		pianificazioni.nome,
		pianificazioni.note,
		pianificazioni.id_periodicita,
		periodicita.nome AS periodicita,
		pianificazioni.cadenza,
		pianificazioni.se_lunedi,
		pianificazioni.se_martedi,
		pianificazioni.se_mercoledi,
		pianificazioni.se_giovedi,
		pianificazioni.se_venerdi,
		pianificazioni.se_sabato,
		pianificazioni.se_domenica,
		pianificazioni.schema_ripetizione,
		pianificazioni.data_avvio,
		pianificazioni.data_inizio,
		pianificazioni.data_elaborazione,
		pianificazioni.timestamp_elaborazione,
		from_unixtime( pianificazioni.timestamp_elaborazione, '%Y-%m-%d %H:%i' ) AS data_ora_elaborazione,
		pianificazioni.data_ultimo_oggetto,
		pianificazioni.giorni_elaborazione,
		pianificazioni.giorni_estensione,
		pianificazioni.data_fine,
		pianificazioni.entita,
		pianificazioni.model_id_anagrafica,
		pianificazioni.model_id_anagrafica_programmazione,
		pianificazioni.model_id_articolo,
		pianificazioni.model_id_attivita,
		pianificazioni.model_id_causale,
		pianificazioni.model_id_cliente,
		pianificazioni.model_id_collo,
		pianificazioni.model_id_condizione_pagamento,
		pianificazioni.model_id_contatto,
		pianificazioni.model_id_coupon,
		pianificazioni.model_id_destinatario,
		pianificazioni.model_id_documento,
		pianificazioni.model_id_emittente,
		pianificazioni.model_id_genitore,
		pianificazioni.model_id_iban,
		pianificazioni.model_id_indirizzo,
		pianificazioni.model_id_immobile,
		pianificazioni.model_id_licenza,
		pianificazioni.model_id_listino,
		pianificazioni.model_id_luogo,
		pianificazioni.model_id_mastro_destinazione,
		pianificazioni.model_id_mastro_provenienza,
		pianificazioni.model_id_matricola,
		pianificazioni.model_id_modalita_pagamento,
		pianificazioni.model_id_prodotto,
		pianificazioni.model_id_progetto,
		pianificazioni.model_id_reparto,
		pianificazioni.model_id_sede_destinatario,
		pianificazioni.model_id_sede_emittente,
		pianificazioni.model_id_tipologia,
		pianificazioni.model_id_todo,
		pianificazioni.model_id_trasportatore,
		pianificazioni.model_id_udm,
		pianificazioni.model_anno_programmazione,
		pianificazioni.model_codice,
		pianificazioni.model_data,
		pianificazioni.model_data_fine,
		pianificazioni.model_data_inizio,
		pianificazioni.model_data_programmazione,
		pianificazioni.model_esigibilita,
		pianificazioni.model_importo_netto_totale,
		pianificazioni.model_importo_lordo_totale,
		pianificazioni.model_importo_lordo_finale,
		pianificazioni.model_nome,
		pianificazioni.model_note,
		pianificazioni.model_note_cliente,
		pianificazioni.model_note_programmazione,
		pianificazioni.model_numero,
		pianificazioni.model_ora_inizio_programmazione,
		pianificazioni.model_ora_fine_programmazione,
		pianificazioni.model_ore_programmazione,
		pianificazioni.model_porto,
		pianificazioni.model_quantita,
		pianificazioni.model_riferimento,
		pianificazioni.model_sconto_percentuale,
		pianificazioni.model_sconto_valore,
		pianificazioni.model_se_automatico,
		pianificazioni.model_sezionale,
		pianificazioni.model_settimana_programmazione,
		pianificazioni.model_specifiche,
		pianificazioni.model_data_scadenza,
		pianificazioni.offset_giorni,
		pianificazioni.offset_fine_mese,
		pianificazioni.iterazioni,
		pianificazioni.delay,
		pianificazioni.token,
		pianificazioni.id_account_proprietario,
		pianificazioni.id_gruppo_proprietario,
		pianificazioni.id_diritto_proprietario,
		pianificazioni.id_diritto_gruppo,
		pianificazioni.id_diritto_altri,
		pianificazioni.id_account_inserimento,
		pianificazioni.id_account_aggiornamento,
		concat_ws(
			' ',
			pianificazioni.nome,
			periodicita.nome,
			pianificazioni.cadenza
		) AS __label__
	FROM pianificazioni
		LEFT JOIN periodicita ON periodicita.id = pianificazioni.id_periodicita
;

-- | 090000024001

-- popup_view
-- tipologia: tabella gestita
-- verifica: 2021-10-04 17:02 Fabio Mosti
CREATE OR REPLACE VIEW `popup_view` AS
	SELECT
		popup.id,
		popup.id_tipologia,
		tipologie_popup_path( popup.id_tipologia ) AS tipologia,
		popup.nome,
		popup.html_id,
		popup.n_secondi,
		popup.n_scroll,
		popup.note,
		popup.template,
		popup.schema_html,
		popup.id_sito,
		popup.se_ovunque,
		popup.id_account_inserimento,
		popup.id_account_aggiornamento,
		popup.nome AS __label__
	FROM popup
	;

-- | 090000024201

-- popup_pagine_view
-- tipologia: tabella gestita
-- verifica: 2021-10-04 17:02 Fabio Mosti
CREATE OR REPLACE VIEW `popup_pagine_view` AS
	SELECT
		popup_pagine.id,
		popup_pagine.id_popup,
		popup_pagine.id_pagina,
		popup_pagine.se_presente,
		popup_pagine.id_account_inserimento,
		popup_pagine.id_account_aggiornamento,
		concat(
			popup.nome,
			' / ',
			pagine_path( popup_pagine.id_pagina ),
			' / ',
			coalesce( popup_pagine.se_presente, 0 )
		) AS __label__
	FROM popup_pagine
		LEFT JOIN popup ON popup.id = popup_pagine.id_popup
;

-- | 090000025000

-- prezzi_view
-- tipologia: tabella gestita
-- verifica: 2026-10-22 punto 6, riga 130
CREATE OR REPLACE VIEW `prezzi_view` AS
	SELECT
		prezzi.id,
		prezzi.id_listino,
		listini.nome AS listino,
		valute.utf8 AS valuta,
		prezzi.id_prodotto,
		prodotti.codice AS codice_prodotto,
		prodotti.nome AS prodotto,
		prezzi.id_articolo,
		articoli.codice AS codice_articolo,
		articoli.nome AS articolo,
		prezzi.qta_min,
		prezzi.qta_max,
		prezzi.data_inizio,
		prezzi.data_fine,
		prezzi.fascia,
		prezzi.prefisso,
		prezzi.prezzo,
		prezzi.suffisso,
		prezzi.id_iva,
		iva.nome AS iva,
		prezzi.sconto_articoli,
		prezzi.provvigione_percentuale,
		prezzi.provvigione_fissa,
		prezzi.id_reparto,
		reparti.nome AS reparto,
		prezzi.note,
		prezzi.id_account_inserimento,
		prezzi.id_account_aggiornamento,
		concat_ws(
			' ',
			listini.nome,
			prodotti.nome,
			articoli.nome,
			prezzi.prefisso,
			prezzi.prezzo,
			prezzi.suffisso,
			iva.nome
		) AS __label__
	FROM prezzi
		LEFT JOIN listini ON listini.id = prezzi.id_listino
		LEFT JOIN valute ON valute.id = listini.id_valuta
		LEFT JOIN prodotti ON prodotti.id = prezzi.id_prodotto
		LEFT JOIN articoli ON articoli.id = prezzi.id_articolo
		LEFT JOIN iva ON iva.id = prezzi.id_iva
		LEFT JOIN reparti ON reparti.id = prezzi.id_reparto
;															  --

-- | 090000025501

-- istruzioni_view
CREATE OR REPLACE VIEW `istruzioni_view` AS
	SELECT
		istruzioni.id,
		istruzioni.id_tipologia,
		istruzioni.id_prodotto,
		prodotti.nome AS prodotto,
		istruzioni.id_articolo,
		articoli.nome AS articolo,
		istruzioni.nome,
		istruzioni.id_account_inserimento,
		istruzioni.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( prodotti.nome, articoli.nome ),
			istruzioni.nome
		) AS __label__
	FROM istruzioni
		LEFT JOIN prodotti ON prodotti.id = istruzioni.id_prodotto
		LEFT JOIN articoli ON articoli.id = istruzioni.id_articolo
;

-- | 090000026000

-- prodotti_view
CREATE OR REPLACE VIEW `prodotti_view` AS
	SELECT
		-- PUBBLICAZIONE: SOTTOQUERY, NON JOIN ( 22/10/2026 )
		--
		-- prima era una LEFT JOIN su pubblicazioni: un prodotto con piu' pubblicazioni usciva una volta per
		-- pubblicazione ( su utensilerialughese cinque righe doppie ). Si prende la prima pubblicazione del
		-- prodotto, come in articoli_view, la prima nell'ordine.
		( SELECT pp.id_tipologia FROM pubblicazioni AS pp WHERE pp.id_prodotto = prodotti.id ORDER BY pp.ordine IS NULL, pp.ordine, pp.id LIMIT 1 ) AS id_tipologia_pubblicazione,
		( SELECT tp.nome FROM tipologie_pubblicazioni AS tp WHERE tp.id = (
				SELECT pp.id_tipologia FROM pubblicazioni AS pp WHERE pp.id_prodotto = prodotti.id ORDER BY pp.ordine IS NULL, pp.ordine, pp.id LIMIT 1
			) ) AS pubblicazione,
		prodotti.id,
		prodotti.id_tipologia,
		tipologie_prodotti.nome AS tipologia,
		tipologie_prodotti.se_prodotto,
		tipologie_prodotti.se_servizio,
		prodotti.codice,
		prodotti.nome,
		prodotti.id_marchio,
		marchi.nome AS marchio,
		prodotti.id_produttore,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS produttore,
		prodotti.codice_produttore,
		prodotti.note,
		prodotti.note_codifica,
		-- SOTTOQUERY E NON JOIN PIU' GROUP BY: vedi la nota in articoli_view. Misurato
		-- l'08/09/2026: SELECT * ... WHERE id = ? da 0,81 secondi a 0,011, un elenco di venti
		-- righe da 0,74 a 0,017.
		coalesce( ( SELECT group_concat( DISTINCT categorie_prodotti_path( pc.id_categoria ) SEPARATOR ' | ' )
			FROM prodotti_categorie AS pc
		   WHERE pc.id_prodotto = prodotti.id
		), '' ) AS categorie,
		prodotti.template,
		prodotti.schema_html,
		prodotti.tema_css,
		prodotti.se_sitemap,
		prodotti.se_cacheable,
		prodotti.id_sito,
		prodotti.id_pagina,
		prodotti.data_archiviazione,
		prodotti.id_account_proprietario,
		prodotti.id_gruppo_proprietario,
		prodotti.id_diritto_proprietario,
		prodotti.id_diritto_gruppo,
		prodotti.id_diritto_altri,
		prodotti.id_account_inserimento,
		prodotti.id_account_aggiornamento,
		concat_ws(
			' ',
			prodotti.codice,
			prodotti.nome
		) AS __label__
	FROM prodotti
		LEFT JOIN tipologie_prodotti ON tipologie_prodotti.id = prodotti.id_tipologia
		LEFT JOIN marchi ON marchi.id = prodotti.id_marchio
		LEFT JOIN anagrafica AS a1 ON a1.id = prodotti.id_produttore
;

-- | 090000026201

-- prodotti_caratteristiche_view
-- tipologia: tabella gestita
-- verifica: 2021-10-04 19:40 Fabio Mosti
CREATE OR REPLACE VIEW `prodotti_caratteristiche_view` AS
	SELECT
		prodotti_caratteristiche.id,
		prodotti_caratteristiche.ordine,
		prodotti_caratteristiche.id_prodotto,
		prodotti_caratteristiche.id_caratteristica,
		prodotti_caratteristiche.id_lingua,
		caratteristiche.nome AS caratteristica,
		prodotti_caratteristiche.valore,
		prodotti_caratteristiche.note,
		prodotti_caratteristiche.id_account_inserimento,
		prodotti_caratteristiche.id_account_aggiornamento,
		concat(
			prodotti_caratteristiche.id_prodotto,
			' / ',
			caratteristiche.nome
		) AS __label__
	FROM prodotti_caratteristiche
		LEFT JOIN caratteristiche ON caratteristiche.id = prodotti_caratteristiche.id_caratteristica
;

-- | 090000026400

-- prodotti_categorie_view
CREATE OR REPLACE VIEW `prodotti_categorie_view` AS
	SELECT
		prodotti_categorie.id,
		prodotti_categorie.ordine,
		prodotti_categorie.id_prodotto,
		prodotti.nome AS prodotto,
		prodotti_categorie.id_categoria,
		categorie_prodotti_path( prodotti_categorie.id_categoria ) AS categoria,
		prodotti_categorie.id_account_inserimento,
		prodotti_categorie.id_account_aggiornamento,
		concat(
			prodotti.nome,
			' / ',
			categorie_prodotti_path( prodotti_categorie.id_categoria )
		) AS __label__
	FROM prodotti_categorie
		LEFT JOIN prodotti ON prodotti.id = prodotti_categorie.id_prodotto
;

-- | 090000027000

-- progetti_view
CREATE OR REPLACE VIEW `progetti_view` AS
	SELECT
		progetti.id,
		progetti.id_tipologia,
		tipologie_progetti_path( tipologie_progetti.id ) AS tipologia,
		progetti.codice,
		progetti.nome,
		a1.id_ranking,
		ranking.nome AS ranking,
		progetti.id_prodotto,
		progetti.id_articolo,
		progetti.id_periodo,
		progetti.id_cliente,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS cliente,
		progetti.id_indirizzo,
		progetti.id_pianificazione,
		progetti.note,
		progetti.entrate_previste,
		progetti.ore_previste,
		progetti.uscite_previste,
		progetti.id_periodicita_prevista,
		progetti.data_accettazione,
		progetti.entrate_accettazione,
		progetti.id_periodicita_accettazione,
		progetti.data_apertura,
		progetti.data_consegna,
		progetti.data_chiusura,
		progetti.entrate_totali,
		progetti.ore_totali,
		progetti.uscite_totali,
		-- SOTTOQUERY E NON JOIN PIU' GROUP BY: vedi la nota in articoli_view ( 22/10/2026, come prodotti_view )
		coalesce( ( SELECT group_concat( DISTINCT categorie_progetti_path( pc.id_categoria ) SEPARATOR ' | ' )
			FROM progetti_categorie AS pc
		   WHERE pc.id_progetto = progetti.id
		), '' ) AS categorie,
		progetti.template,
		progetti.schema_html,
		progetti.tema_css,
		progetti.se_sitemap,
		progetti.se_cacheable,
		progetti.id_sito,
		progetti.id_pagina,
		progetti.data_archiviazione,
		progetti.id_account_proprietario,
		progetti.id_gruppo_proprietario,
		progetti.id_diritto_proprietario,
		progetti.id_diritto_gruppo,
		progetti.id_diritto_altri,
		progetti.id_account_inserimento,
		progetti.id_account_aggiornamento,
		concat_ws(
			' ',
			progetti.codice,
			progetti.nome,
			coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' )
		) AS __label__
	FROM progetti
		LEFT JOIN tipologie_progetti ON tipologie_progetti.id = progetti.id_tipologia
		LEFT JOIN anagrafica AS a1 ON a1.id = progetti.id_cliente
		LEFT JOIN ranking ON ranking.id = a1.id_ranking
;

-- | 090000027201

-- progetti_anagrafica_view
-- tipologia: tabella gestita
-- verifica: 2021-10-08 15:07 Fabio Mosti
CREATE OR REPLACE VIEW progetti_anagrafica_view AS
	SELECT
		progetti_anagrafica.id,
		progetti_anagrafica.ordine,
		progetti_anagrafica.id_progetto,
		progetti.nome AS progetto,
		progetti_anagrafica.id_anagrafica,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		progetti_anagrafica.id_ruolo,
		ruoli_anagrafica.nome as ruolo,
		progetti_anagrafica.note,
		progetti_anagrafica.se_sostituto,
		progetti_anagrafica.id_account_inserimento,
		progetti_anagrafica.id_account_aggiornamento,
 		concat_ws(
			' ',
			progetti.nome,
			coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ),
			ruoli_anagrafica.nome
		) AS __label__
	FROM progetti_anagrafica
		LEFT JOIN progetti ON progetti.id = progetti_anagrafica.id_progetto
		LEFT JOIN anagrafica AS a1 ON a1.id = progetti_anagrafica.id_anagrafica
		LEFT JOIN ruoli_anagrafica ON ruoli_anagrafica.id = progetti_anagrafica.id_ruolo
;

-- | 090000027301

-- progetti_articoli_view
-- tipologia: tabella gestita
-- verifica: 2021-04-14 14:58 Chiara GDL
CREATE OR REPLACE VIEW `progetti_articoli_view` AS
	SELECT
		progetti_articoli.id,
		progetti_articoli.id_progetto,
		progetti.nome AS progetto,
		progetti_articoli.id_articolo,
		concat_ws( ' ', prodotti.nome, articoli.nome ) AS articolo,
		progetti_articoli.id_ruolo,
		progetti_articoli.ordine,
		progetti_articoli.id_account_inserimento,
		progetti_articoli.id_account_aggiornamento,
		concat_ws(
			' ',
			progetti.nome,
			concat_ws( ' ', prodotti.nome, articoli.nome ),
			ruoli_articoli.nome
		) AS __label__
	FROM progetti_articoli
		LEFT JOIN ruoli_articoli ON ruoli_articoli.id = progetti_articoli.id_ruolo
		LEFT JOIN progetti ON progetti.id = progetti_articoli.id_progetto
		LEFT JOIN articoli ON articoli.id = progetti_articoli.id_articolo
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto;

-- | 090000027401

-- progetti_categorie_view
-- tipologia: tabella gestita
-- verifica: 2021-10-08 15:07 Fabio Mosti
CREATE OR REPLACE VIEW progetti_categorie_view AS
	SELECT
		progetti_categorie.id,
		progetti_categorie.ordine,
		progetti_categorie.id_progetto,
		progetti.nome AS progetto,
		progetti_categorie.id_categoria,
		categorie_progetti_path( progetti_categorie.id_categoria ) AS categoria,
		progetti_categorie.id_account_inserimento,
		progetti_categorie.id_account_aggiornamento,
		concat(
			progetti.nome,
			' / ',
			categorie_progetti_path( progetti_categorie.id_categoria )
		) AS __label__
	FROM progetti_categorie
		LEFT JOIN progetti ON progetti.id = progetti_categorie.id_progetto
;

-- | 090000027601

-- progetti_certificazioni_view
-- tipologia: tabella gestita
-- verifica: 2022-02-03 11:12 Chiara GDL
CREATE OR REPLACE VIEW progetti_certificazioni_view AS
	SELECT
		progetti_certificazioni.id,
		progetti_certificazioni.ordine,
		progetti_certificazioni.id_progetto,
		progetti.nome AS progetto,
		progetti_certificazioni.id_certificazione,
		certificazioni.nome AS certificazione,
		progetti_certificazioni.id_ruolo,
		ruoli_certificazioni.nome AS ruolo,
		progetti_certificazioni.note,
		progetti_certificazioni.nome,
		progetti_certificazioni.se_richiesta,
		progetti_certificazioni.id_account_inserimento,
		progetti_certificazioni.id_account_aggiornamento,
 		concat_ws(
			' ',
			progetti.nome,
			'/',
			certificazioni.nome,
			ruoli_certificazioni.nome
		) AS __label__
	FROM progetti_certificazioni
		LEFT JOIN progetti ON progetti.id = progetti_certificazioni.id_progetto
		LEFT JOIN certificazioni ON certificazioni.id = progetti_certificazioni.id_certificazione
		LEFT JOIN ruoli_certificazioni ON ruoli_certificazioni.id = progetti_certificazioni.id_ruolo
;

-- | 090000027801

-- progetti_matricole_view
-- tipologia: tabella gestita
-- verifica: 2021-10-08 15:07 Fabio Mosti
CREATE OR REPLACE VIEW progetti_matricole_view AS
	SELECT
		progetti_matricole.id,
		progetti_matricole.ordine,
		progetti_matricole.id_progetto,
		progetti.nome AS progetto,
		progetti_matricole.id_matricola,
		matricole.matricola AS matricola,
		progetti_matricole.id_ruolo,
		ruoli_matricole_path( progetti_matricole.id_ruolo ) AS ruolo,
		progetti_matricole.note,
		progetti_matricole.id_account_inserimento,
		progetti_matricole.id_account_aggiornamento,
 		concat_ws(
			' ',
			progetti.nome,
			matricole.matricola,
			ruoli_matricole_path( progetti_matricole.id_ruolo )
		) AS __label__
	FROM progetti_matricole
		LEFT JOIN progetti ON progetti.id = progetti_matricole.id_progetto
		LEFT JOIN matricole ON matricole.id = progetti_matricole.id_matricola
;

-- | 090000028000

-- provincie_view
CREATE OR REPLACE VIEW provincie_view AS                      --
	SELECT                                                    --
		provincie.id,                                         --
		provincie.id_regione,                                 --
		regioni.nome AS regione,                              --
		regioni.id_stato,                                     --
		stati.nome AS stato,                                  --
		provincie.nome,                                       --
		provincie.sigla,                                      --
		provincie.codice_istat,                               --
		provincie.data_archiviazione,                         --
		provincie.id_successore,                              --
		concat_ws(                                            --
			' ',                                              --
			provincie.nome,                                   --
			concat( '(', provincie.sigla, ')' ),              --
			stati.nome                                        --
		) AS __label__                                        -- etichetta per le tendine e le liste
	FROM provincie                                            --
		INNER JOIN regioni                                    --
            ON regioni.id = provincie.id_regione              --
		INNER JOIN stati                                      --
            ON stati.id = regioni.id_stato                    --
;                                                             --

-- | 090000028400

-- pubblicazioni_view
CREATE OR REPLACE VIEW `pubblicazioni_view` AS
	SELECT
		pubblicazioni.id,
		pubblicazioni.id_tipologia,
		tipologie_pubblicazioni_path( pubblicazioni.id_tipologia ) AS tipologia,
		pubblicazioni.ordine,
		pubblicazioni.id_pagina,
		pubblicazioni.id_popup,
		pubblicazioni.id_banner,
		pubblicazioni.spazio,
		pubblicazioni.id_prodotto,
		pubblicazioni.id_articolo,
		pubblicazioni.id_categoria_prodotti,
		pubblicazioni.id_marchio,
		pubblicazioni.id_categoria_marchi,
		pubblicazioni.id_notizia,
		pubblicazioni.id_categoria_notizie,
		pubblicazioni.id_annuncio,
		pubblicazioni.id_categoria_annunci,
		pubblicazioni.id_risorsa,
		pubblicazioni.id_categoria_risorse,
		pubblicazioni.id_progetto,
		pubblicazioni.id_categoria_progetti,
		pubblicazioni.note,
		pubblicazioni.id_sito,
		pubblicazioni.template,
		pubblicazioni.schema_html,
		pubblicazioni.tema_css,
		pubblicazioni.se_sitemap,
		pubblicazioni.se_cacheable,
		pubblicazioni.timestamp_inizio,
		from_unixtime( pubblicazioni.timestamp_inizio, '%Y-%m-%d %H:%i' ) AS data_ora_inizio,
		pubblicazioni.timestamp_fine,
		from_unixtime( pubblicazioni.timestamp_fine, '%Y-%m-%d %H:%i' ) AS data_ora_fine,
		pubblicazioni.id_account_inserimento,
		pubblicazioni.id_account_aggiornamento,
		concat_ws(
			' ',
			tipologie_pubblicazioni_path( pubblicazioni.id_tipologia ),
			from_unixtime( pubblicazioni.timestamp_inizio, '%Y-%m-%d %H:%i' ),
			from_unixtime( pubblicazioni.timestamp_fine, '%Y-%m-%d %H:%i' )
		) AS __label__
	FROM pubblicazioni
;

-- | 090000028500

-- pubblicazioni_gruppi_view
-- tipologia: tabella gestita
-- verifica: 2026-11-12 punto 6, righe 248-250
CREATE OR REPLACE VIEW `pubblicazioni_gruppi_view` AS
	SELECT
		pubblicazioni_gruppi.id,
		pubblicazioni_gruppi.ordine,
		pubblicazioni_gruppi.id_pubblicazione,
		pubblicazioni_gruppi.id_gruppo,
		gruppi_path( pubblicazioni_gruppi.id_gruppo ) AS gruppo,
		pubblicazioni_gruppi.id_account_inserimento,
		pubblicazioni_gruppi.id_account_aggiornamento,
		concat_ws(
			' / ',
			pubblicazioni_gruppi.id_pubblicazione,
			gruppi_path( pubblicazioni_gruppi.id_gruppo )
		) AS __label__
	FROM pubblicazioni_gruppi
;

-- | 090000028600

-- ranking_view
CREATE OR REPLACE VIEW `ranking_view` AS
    SELECT
		ranking.id,
		ranking.ordine,
		ranking.nome,
		ranking.se_cliente,
		ranking.se_fornitore,
		ranking.se_produttore,
		ranking.se_corriere,
		ranking.se_collaboratore,
		ranking.se_partner,
		ranking.id_account_inserimento,
		ranking.id_account_aggiornamento,
		ranking.nome AS __label__
    FROM ranking
;

-- | 090000028901

CREATE OR REPLACE VIEW `recensioni_view` AS
    SELECT
		recensioni.id,
		recensioni.id_account,
		recensioni.id_annuncio,
		recensioni.id_prodotto,
		recensioni.id_articolo,
		recensioni.id_lingua,
		recensioni.id_progetto,
		recensioni.id_pagina,
		recensioni.id_categoria_prodotti,
		recensioni.id_marchio,
		recensioni.id_categoria_marchi,
		recensioni.id_risorsa,
		recensioni.id_categoria_risorse,
		recensioni.id_notizia,
		recensioni.id_categoria_notizie,
		recensioni.id_categoria_annunci,
		recensioni.id_categoria_progetti,
		recensioni.autore,
		recensioni.valutazione,
		recensioni.titolo,
		recensioni.se_approvata,
		recensioni.data,
		recensioni.id_account_inserimento,
		recensioni.id_account_aggiornamento,
		concat_ws(
			' / ',
			recensioni.autore,
			recensioni.titolo
		) AS __label__
	FROM recensioni
;

-- | 090000029000

-- redirect_view
CREATE OR REPLACE VIEW redirect_view AS                       --
  SELECT                                                      --
    redirect.id,                                              --
    redirect.id_sito,                                         --
    redirect.codice_stato_http,                               --
    redirect.sorgente,                                        --
    redirect.destinazione,                                    --
    redirect.se_query_string,                                 --
    redirect.id_account_inserimento,                          --
    redirect.id_account_aggiornamento,                        --
    concat_ws(                                                --
      ' ',                                                    --
      redirect.sorgente,                                      --
      redirect.codice_stato_http,                             --
      redirect.destinazione                                   --
    ) AS __label__                                            -- etichetta per le tendine e le liste
  FROM redirect                                               --
;                                                             --

-- | 090000029001

-- redirect_azioni_view
CREATE OR REPLACE VIEW `redirect_azioni_view` AS
	SELECT
		redirect_azioni.id,
		redirect_azioni.id_redirect,
		redirect.sorgente AS redirect,
		redirect_azioni.referral,
		redirect_azioni.azione,
		redirect_azioni.id_account_inserimento,
		redirect_azioni.id_account_aggiornamento,
		concat_ws(
			' ',
			redirect.sorgente,
			redirect_azioni.azione
		) AS __label__
	FROM redirect_azioni
		LEFT JOIN redirect ON redirect.id = redirect_azioni.id_redirect
;

-- | 090000029800

-- regimi_view
-- tipologia: tabella standard
-- funzione: espone i regimi fiscali con l'etichetta codice SdI - nome per le tendine
CREATE OR REPLACE VIEW `regimi_view` AS
	SELECT
		regimi.id,
		regimi.nome,
		regimi.codice_sdi,
		concat_ws( ' - ', regimi.codice_sdi, regimi.nome ) AS __label__
	FROM regimi
;

-- | 090000030201

-- regioni_view
-- tipologia: tabella standard
-- verifica: 2021-10-09 15:40 Fabio Mosti
CREATE OR REPLACE VIEW regioni_view AS
	SELECT
		regioni.id,
		regioni.id_stato,
		stati.nome AS stato,
		regioni.nome,
		regioni.codice_istat,
		regioni.data_archiviazione,
		regioni.id_successore,
		concat_ws(
			' ',
			regioni.nome,
			stati.nome
		) AS __label__
	FROM regioni
		INNER JOIN stati ON stati.id = regioni.id_stato
;

-- | 090000030300

-- relazioni_anagrafica_view
CREATE OR REPLACE VIEW `relazioni_anagrafica_view` AS
	SELECT
		relazioni_anagrafica.id,
		relazioni_anagrafica.ordine,
		relazioni_anagrafica.id_anagrafica,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		relazioni_anagrafica.id_anagrafica_collegata,
		coalesce( a2.denominazione, concat( a2.cognome, ' ', a2.nome ), '' ) AS anagrafica_collegata,
		relazioni_anagrafica.id_ruolo,
		ruoli_anagrafica.nome AS ruolo,
		relazioni_anagrafica.note,
		relazioni_anagrafica.id_account_inserimento,
		relazioni_anagrafica.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ),
			ruoli_anagrafica.nome,
			coalesce( a2.denominazione, concat( a2.cognome, ' ', a2.nome ), '' )
		) AS __label__
	FROM relazioni_anagrafica
		LEFT JOIN anagrafica AS a1 ON a1.id = relazioni_anagrafica.id_anagrafica
		LEFT JOIN anagrafica AS a2 ON a2.id = relazioni_anagrafica.id_anagrafica_collegata
		LEFT JOIN ruoli_anagrafica ON ruoli_anagrafica.id = relazioni_anagrafica.id_ruolo
;

-- | 090000030321

-- relazioni_articoli_view
CREATE OR REPLACE VIEW `relazioni_articoli_view` AS
	SELECT
		relazioni_articoli.id,
		relazioni_articoli.ordine,
		relazioni_articoli.id_articolo,
		coalesce( a1.nome, a1.codice, a1.id ) AS articolo,
		relazioni_articoli.id_articolo_collegato,
		coalesce( a2.nome, a2.codice, a2.id ) AS articolo_collegato,
		relazioni_articoli.id_prodotto_collegato,
		coalesce( p2.nome, p2.codice, p2.id ) AS prodotto_collegato,
		relazioni_articoli.id_ruolo,
		ruoli_articoli.nome AS ruolo,
		relazioni_articoli.note,
		relazioni_articoli.id_account_inserimento,
		relazioni_articoli.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( a1.nome, a1.codice, a1.id ),
			ruoli_articoli.nome,
			coalesce( a2.nome, a2.codice, a2.id, p2.nome, p2.codice, p2.id )
		) AS __label__
	FROM relazioni_articoli
		LEFT JOIN articoli AS a1 ON a1.id = relazioni_articoli.id_articolo
		LEFT JOIN articoli AS a2 ON a2.id = relazioni_articoli.id_articolo_collegato
		LEFT JOIN prodotti AS p2 ON p2.id = relazioni_articoli.id_prodotto_collegato
		LEFT JOIN ruoli_articoli ON ruoli_articoli.id = relazioni_articoli.id_ruolo
;

-- | 090000030351

-- relazioni_categorie_progetti_view
CREATE OR REPLACE VIEW `relazioni_categorie_progetti_view` AS
	SELECT
		relazioni_categorie_progetti.id,
		relazioni_categorie_progetti.ordine,
		relazioni_categorie_progetti.id_categoria,
		coalesce( categorie_progetti_path( relazioni_categorie_progetti.id_categoria ), '' ) AS categoria,
		relazioni_categorie_progetti.id_categoria_collegata,
		coalesce( categorie_progetti_path( relazioni_categorie_progetti.id_categoria_collegata ), '' ) AS categoria_collegata,
		relazioni_categorie_progetti.id_ruolo,
		ruoli_categorie_progetti.nome AS ruolo,
		relazioni_categorie_progetti.note,
		relazioni_categorie_progetti.id_account_inserimento,
		relazioni_categorie_progetti.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( categorie_progetti_path( relazioni_categorie_progetti.id_categoria ), '' ),
			ruoli_categorie_progetti.nome,
			coalesce( categorie_progetti_path( relazioni_categorie_progetti.id_categoria_collegata ), '' )
		) AS __label__
	FROM relazioni_categorie_progetti
		LEFT JOIN ruoli_categorie_progetti ON ruoli_categorie_progetti.id = relazioni_categorie_progetti.id_ruolo
;

-- | 090000030400

-- relazioni_documenti_view
CREATE OR REPLACE VIEW `relazioni_documenti_view` AS
	SELECT
		relazioni_documenti.id,
		relazioni_documenti.ordine,
		relazioni_documenti.id_documento,
		coalesce( d1.codice, d1.id ) AS documento,
		relazioni_documenti.id_documento_collegato,
		coalesce( d2.codice, d2.id ) AS documento_collegato,
		relazioni_documenti.id_ruolo,
		ruoli_documenti.nome AS ruolo,
		relazioni_documenti.note,
		relazioni_documenti.id_account_inserimento,
		relazioni_documenti.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( d1.codice, d1.id ),
			ruoli_documenti.nome,
			coalesce( d2.codice, d2.id )
		) AS __label__
	FROM relazioni_documenti
		LEFT JOIN documenti AS d1 ON d1.id = relazioni_documenti.id_documento
		LEFT JOIN documenti AS d2 ON d2.id = relazioni_documenti.id_documento_collegato
		LEFT JOIN ruoli_documenti ON ruoli_documenti.id = relazioni_documenti.id_ruolo
;

-- | 090000030411

-- relazioni_documenti_articoli_view
-- tipologia: tabella gestita
-- verifica: 2022-01-17 16:12 Chiara GDL
CREATE OR REPLACE VIEW `relazioni_documenti_articoli_view` AS
	SELECT
		relazioni_documenti_articoli.id,
		relazioni_documenti_articoli.ordine,
		relazioni_documenti_articoli.id_documenti_articolo,
		coalesce( r1.nome, r1.codice, r1.id ) AS documenti_articolo,
		relazioni_documenti_articoli.id_documenti_articolo_collegato,
		coalesce( r2.nome, r2.codice, r2.id ) AS documenti_articolo_collegato,
		relazioni_documenti_articoli.id_ruolo,
		ruoli_documenti.nome AS ruolo,
		relazioni_documenti_articoli.note,
		relazioni_documenti_articoli.id_account_inserimento,
		relazioni_documenti_articoli.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( r1.nome, r1.codice, r1.id ),
			ruoli_documenti.nome,
			coalesce( r2.nome, r2.codice, r2.id )
		) AS __label__
	FROM relazioni_documenti_articoli
		LEFT JOIN documenti_articoli AS r1 ON r1.id = relazioni_documenti_articoli.id_documenti_articolo
		LEFT JOIN documenti_articoli AS r2 ON r2.id = relazioni_documenti_articoli.id_documenti_articolo_collegato
		LEFT JOIN ruoli_documenti ON ruoli_documenti.id = relazioni_documenti_articoli.id_ruolo
;

-- | 090000030441

-- relazioni_pagamenti_view
-- tipologia: tabella gestita
-- verifica: 2022-01-17 16:12 Chiara GDL
CREATE OR REPLACE VIEW `relazioni_pagamenti_view` AS
	SELECT
		relazioni_pagamenti.id,
		relazioni_pagamenti.ordine,
		relazioni_pagamenti.id_pagamento,
		coalesce( p1.nome, p1.codice, p1.id ) AS pagamento,
		relazioni_pagamenti.id_pagamento_collegato,
		coalesce( p2.nome, p2.codice, p2.id ) AS pagamento_collegato,
		relazioni_pagamenti.id_ruolo,
		ruoli_pagamenti.nome AS ruolo,
		relazioni_pagamenti.note,
		relazioni_pagamenti.id_account_inserimento,
		relazioni_pagamenti.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( p1.nome, p1.codice, p1.id ),
			ruoli_pagamenti.nome,
			coalesce( p2.nome, p2.codice, p2.id )
		) AS __label__
	FROM relazioni_pagamenti
		LEFT JOIN pagamenti AS p1 ON p1.id = relazioni_pagamenti.id_pagamento
		LEFT JOIN pagamenti AS p2 ON p2.id = relazioni_pagamenti.id_pagamento_collegato
		LEFT JOIN ruoli_pagamenti ON ruoli_pagamenti.id = relazioni_pagamenti.id_ruolo
;

-- | 090000030470

-- relazioni_prodotti_view
CREATE OR REPLACE VIEW `relazioni_prodotti_view` AS
	SELECT
		relazioni_prodotti.id,
		relazioni_prodotti.ordine,
		relazioni_prodotti.id_prodotto,
		coalesce( p1.nome, p1.codice, p1.id ) AS prodotto,
		relazioni_prodotti.id_prodotto_collegato,
		coalesce( p2.nome, p2.codice, p2.id ) AS prodotto_collegato,
		relazioni_prodotti.id_articolo_collegato,
		coalesce( a2.nome, a2.codice, a2.id ) AS articolo_collegato,
		relazioni_prodotti.id_ruolo,
		ruoli_prodotti.nome AS ruolo,
		relazioni_prodotti.note,
		relazioni_prodotti.id_account_inserimento,
		relazioni_prodotti.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( p1.nome, p1.codice, p1.id ),
			ruoli_prodotti.nome,
			coalesce( p2.nome, p2.codice, p2.id, a2.nome, a2.codice, a2.id )
		) AS __label__
	FROM relazioni_prodotti
		LEFT JOIN prodotti AS p1 ON p1.id = relazioni_prodotti.id_prodotto
		LEFT JOIN prodotti AS p2 ON p2.id = relazioni_prodotti.id_prodotto_collegato
		LEFT JOIN articoli AS a2 ON a2.id = relazioni_prodotti.id_articolo_collegato
		LEFT JOIN ruoli_prodotti ON ruoli_prodotti.id = relazioni_prodotti.id_ruolo
;

-- | 090000030491

-- relazioni_progetti_view
-- tipologia: tabella gestita
-- verifica: 2022-01-17 16:12 Chiara GDL
CREATE OR REPLACE VIEW `relazioni_progetti_view` AS
	SELECT
		relazioni_progetti.id,
		relazioni_progetti.ordine,
		relazioni_progetti.id_progetto,
		coalesce( p1.nome, p1.id ) AS progetto,
		relazioni_progetti.id_progetto_collegato,
		coalesce( p2.nome, p2.id ) AS progetto_collegato,
		relazioni_progetti.id_ruolo,
		ruoli_progetti.nome AS ruolo,
		relazioni_progetti.note,
		relazioni_progetti.id_account_inserimento,
		relazioni_progetti.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( p1.nome, p1.id ),
			ruoli_progetti.nome,
			coalesce( p2.nome, p2.id )
		) AS __label__
	FROM relazioni_progetti
		LEFT JOIN progetti AS p1 ON p1.id = relazioni_progetti.id_progetto
		LEFT JOIN progetti AS p2 ON p2.id = relazioni_progetti.id_progetto_collegato
		LEFT JOIN ruoli_progetti ON ruoli_progetti.id = relazioni_progetti.id_ruolo
;

-- | 090000030501

-- relazioni_software_view
-- tipologia: tabella gestita
-- verifica: 2022-01-17 16:12 Chiara GDL
CREATE OR REPLACE VIEW `relazioni_software_view` AS
	SELECT
		relazioni_software.id,
		relazioni_software.ordine,
		relazioni_software.id_software,
		coalesce( s1.nome, s1.codice, s1.id ) AS software,
		relazioni_software.id_software_collegato,
		coalesce( s2.nome, s2.codice, s2.id ) AS software_collegato,
		relazioni_software.id_ruolo,
		ruoli_software.nome AS ruolo,
		relazioni_software.note,
		relazioni_software.id_account_inserimento,
		relazioni_software.id_account_aggiornamento,
		concat_ws(
			' / ',
			coalesce( s1.nome, s1.codice, s1.id ),
			ruoli_software.nome,
			coalesce( s2.nome, s2.codice, s2.id )
		) AS __label__
	FROM relazioni_software
		LEFT JOIN software AS s1 ON s1.id = relazioni_software.id_software
		LEFT JOIN software AS s2 ON s2.id = relazioni_software.id_software_collegato
		LEFT JOIN ruoli_software ON ruoli_software.id = relazioni_software.id_ruolo
;

-- | 090000030601

-- relazioni_step_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `relazioni_step_view` AS
	SELECT
		relazioni_step.id,
		relazioni_step.ordine,
		relazioni_step.id_step,
		s1.nome AS step,
		relazioni_step.id_step_collegato,
		s2.nome AS step_collegato,
		relazioni_step.id_ruolo,
		ruoli_step.nome AS ruolo,
		relazioni_step.note,
		relazioni_step.id_account_inserimento,
		relazioni_step.id_account_aggiornamento,
		concat_ws(
			' / ',
			concat_ws( ' > ', f1.nome, s1.nome ),
			ruoli_step.nome,
			concat_ws( ' > ', f2.nome, s2.nome )
		) AS __label__
	FROM relazioni_step
		LEFT JOIN step AS s1 ON s1.id = relazioni_step.id_step
		LEFT JOIN funnel AS f1 ON f1.id = s1.id_funnel
		LEFT JOIN step AS s2 ON s2.id = relazioni_step.id_step_collegato
		LEFT JOIN funnel AS f2 ON f2.id = s2.id_funnel
		LEFT JOIN ruoli_step ON ruoli_step.id = relazioni_step.id_ruolo
;

-- | 090000030800

-- reparti_view
-- tipologia: tabella assistita
CREATE OR REPLACE VIEW reparti_view AS
	SELECT
		reparti.id,
		reparti.nome,
		reparti.id_iva,
		iva.aliquota AS iva,
		reparti.id_settore,
		settori_path( reparti.id_settore ) AS settore,
		reparti.id_account_inserimento,
		reparti.id_account_aggiornamento,
		reparti.nome AS __label__
	FROM reparti
		LEFT JOIN iva ON iva.id = reparti.id_iva
;

-- | 090000031501

-- rinnovi_view
-- tipologia: tabella gestita
-- verifica: 2026-11-16 punto 7b, caso C6
CREATE OR REPLACE VIEW `rinnovi_view` AS
	SELECT
		rinnovi.id,
		rinnovi.id_tipologia,
		tipologie_rinnovi.nome AS tipologia,
		rinnovi.codice,
		rinnovi.id_periodicita,
		periodicita.nome AS periodicita,
		rinnovi.id_progetto,
		progetti.nome AS progetto,
		rinnovi.id_contratto,
		contratti.nome AS contratto,
		rinnovi.id_pianificazione,
		rinnovi.id_categoria_progetti,
		categorie_progetti_path( rinnovi.id_categoria_progetti ) AS categoria_progetti,
		rinnovi.id_licenza,
		licenze.nome AS licenza,
		licenze.codice AS codice_licenza,
		rinnovi.id_articolo,
		articoli.nome AS articolo,
		rinnovi.id_periodo,
		periodi.nome AS periodo,
		rinnovi.data_inizio,
		rinnovi.data_fine,
		rinnovi.data_ritiro,
		rinnovi.note,
		rinnovi.se_automatico,
		rinnovi.id_account_inserimento,
		rinnovi.id_account_aggiornamento,
		concat_ws(
			' ',
			'rinnovo',
			rinnovi.id,
			coalesce( contratti.nome, progetti.nome, licenze.nome ),
			'dal',
			rinnovi.data_inizio,
			'al',
			rinnovi.data_fine
		) AS __label__
	FROM rinnovi
		LEFT JOIN tipologie_rinnovi ON tipologie_rinnovi.id = rinnovi.id_tipologia
		LEFT JOIN periodicita ON periodicita.id = rinnovi.id_periodicita
		LEFT JOIN contratti ON contratti.id = rinnovi.id_contratto
		LEFT JOIN progetti ON progetti.id = coalesce( rinnovi.id_progetto, contratti.id_progetto )
		LEFT JOIN licenze ON licenze.id = rinnovi.id_licenza
		LEFT JOIN articoli ON articoli.id = rinnovi.id_articolo
		LEFT JOIN periodi ON periodi.id = rinnovi.id_periodo
;

-- | 090000031551

-- rinnovi_documenti_articoli_view
-- tipologia: tabella gestita
-- verifica: 2022-03-08 15:59 Chiara GDL
CREATE OR REPLACE VIEW rinnovi_documenti_articoli_view AS
	SELECT
	rinnovi_documenti_articoli.id_documenti_articolo,
	rinnovi_documenti_articoli.id_rinnovo,
	concat( rinnovi_documenti_articoli.id_rinnovo ,' - ', rinnovi_documenti_articoli.id_documenti_articolo) AS __label__
	FROM rinnovi_documenti_articoli
;

-- | 090000032001

-- risorse_view
CREATE OR REPLACE VIEW `risorse_view` AS
	SELECT
		risorse.id,
		risorse.id_tipologia,
		tipologie_risorse.nome AS tipologia,
		risorse.codice,
		risorse.nome,
		risorse.id_prodotto,
		risorse.id_articolo,
		risorse.id_testata,
		testate.nome AS testata,
		group_concat( DISTINCT categorie_risorse_path( categorie_risorse.id ) SEPARATOR ' | ' ) AS categorie,
		risorse.note,
		risorse.giorno_pubblicazione,
		risorse.mese_pubblicazione,
		risorse.anno_pubblicazione,
		risorse.template,
		risorse.schema_html,
		risorse.tema_css,
		risorse.se_sitemap,
		risorse.se_cacheable,
		risorse.id_sito,
		risorse.id_pagina,
		risorse.data_archiviazione,
		risorse.id_account_proprietario,
		risorse.id_gruppo_proprietario,
		risorse.id_diritto_proprietario,
		risorse.id_diritto_gruppo,
		risorse.id_diritto_altri,
		risorse.id_account_inserimento,
		risorse.id_account_aggiornamento,
		concat_ws(
			' ',
			risorse.codice,
			risorse.nome
		) AS __label__
	FROM risorse
		LEFT JOIN tipologie_risorse ON tipologie_risorse.id = risorse.id_tipologia
		LEFT JOIN testate ON testate.id = risorse.id_testata
		LEFT JOIN risorse_categorie ON risorse_categorie.id_risorsa = risorse.id
		LEFT JOIN categorie_risorse ON categorie_risorse.id = risorse_categorie.id_categoria
	GROUP BY risorse.id
;

-- | 090000032101

-- risorse_account_view
CREATE OR REPLACE VIEW `risorse_account_view` AS
	SELECT
		risorse_account.id,
		risorse_account.ordine,
		risorse_account.id_risorsa,
		risorse.nome AS risorsa,
		risorse_account.id_account,
		account.username AS account,
		risorse_account.id_carrelli_articoli,
		risorse_account.id_account_inserimento,
		risorse_account.id_account_aggiornamento,
		concat_ws(
			' ',
			risorse.nome,
			account.username
		) AS __label__
	FROM risorse_account
		LEFT JOIN risorse ON risorse.id = risorse_account.id_risorsa
		LEFT JOIN account ON account.id = risorse_account.id_account
;

-- | 090000032201

-- risorse_anagrafica_view
-- tipologia: tabella gestita
-- verifica: 2021-10-09 16:18 Fabio Mosti
CREATE OR REPLACE VIEW `risorse_anagrafica_view` AS
	SELECT
		risorse_anagrafica.id,
		risorse_anagrafica.ordine,
		risorse_anagrafica.id_risorsa,
		risorse.nome AS risorsa,
		risorse_anagrafica.id_anagrafica,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		risorse_anagrafica.id_ruolo,
		ruoli_anagrafica_path( risorse_anagrafica.id_ruolo ) AS ruolo,
		risorse_anagrafica.note,
		risorse_anagrafica.id_account_inserimento,
		risorse_anagrafica.id_account_aggiornamento,
		concat_ws(
			' ',
			risorse.nome,
			ruoli_anagrafica_path( risorse_anagrafica.id_ruolo ),
			coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' )
		) AS __label__
	FROM risorse_anagrafica
		LEFT JOIN risorse ON risorse.id = risorse_anagrafica.id_risorsa
		LEFT JOIN anagrafica AS a1 ON a1.id = risorse_anagrafica.id_anagrafica
;

-- | 090000032401

-- risorse_categorie_view
-- tipologia: tabella gestita
-- verifica: 2021-10-09 18:03 Fabio Mosti
CREATE OR REPLACE VIEW `risorse_categorie_view` AS
	SELECT
		risorse_categorie.id,
		risorse_categorie.ordine,
		risorse_categorie.id_risorsa,
		risorse.nome AS risorsa,
		risorse_categorie.id_categoria,
		categorie_risorse_path( risorse_categorie.id_categoria ) AS categoria,
		risorse_categorie.id_account_inserimento,
		risorse_categorie.id_account_aggiornamento,
		concat(
			risorse.nome,
			' / ',
			categorie_risorse_path( risorse_categorie.id_categoria )
		) AS __label__
	FROM risorse_categorie
		LEFT JOIN risorse ON risorse.id = risorse_categorie.id_risorsa
;

-- | 090000032501

-- risorse_organizzazioni_view
CREATE OR REPLACE VIEW `risorse_organizzazioni_view` AS
	SELECT
		risorse_organizzazioni.id,
		risorse_organizzazioni.ordine,
		risorse_organizzazioni.id_risorsa,
		risorse.nome AS risorsa,
		risorse_organizzazioni.id_organizzazione,
		organizzazioni_path( risorse_organizzazioni.id_organizzazione ) AS organizzazione,
		risorse_organizzazioni.id_ruolo,
		ruoli_risorse_path( risorse_organizzazioni.id_ruolo ) AS ruolo,
		risorse_organizzazioni.note,
		risorse_organizzazioni.id_account_inserimento,
		risorse_organizzazioni.id_account_aggiornamento,
		concat_ws(
			' / ',
			organizzazioni_path( risorse_organizzazioni.id_organizzazione ),
			risorse.nome,
			ruoli_risorse_path( risorse_organizzazioni.id_ruolo )
		) AS __label__
	FROM risorse_organizzazioni
		LEFT JOIN risorse ON risorse.id = risorse_organizzazioni.id_risorsa
;

-- | 090000033001

-- ritenute_view
-- tipologia: tabella standard
-- funzione: espone i tipi di ritenuta con l'etichetta codice SdI - nome per le tendine dei dati fiscali
CREATE OR REPLACE VIEW `ritenute_view` AS
	SELECT
		ritenute.id,
		ritenute.nome,
		ritenute.codice_sdi,
		concat( ritenute.codice_sdi, ' - ', ritenute.nome ) AS __label__
	FROM ritenute
;

-- | 090000034001

-- ruoli_anagrafica_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_anagrafica_view AS
	SELECT
		ruoli_anagrafica.id,
		ruoli_anagrafica.id_genitore,
		ruoli_anagrafica.nome,
		ruoli_anagrafica.html_entity,
		ruoli_anagrafica.font_awesome,
		ruoli_anagrafica.se_organizzazioni,
		ruoli_anagrafica.se_relazioni,
		ruoli_anagrafica.se_notizie,
		ruoli_anagrafica.se_risorse,
		ruoli_anagrafica.se_progetti,
		ruoli_anagrafica.se_immobili,
		ruoli_anagrafica.se_contratti,
		ruoli_anagrafica.se_produzione,
		ruoli_anagrafica.se_didattica,
		ruoli_anagrafica.se_proponente,
		ruoli_anagrafica.se_contraente,
		ruoli_anagrafica.se_sostituto,
	 	ruoli_anagrafica_path( ruoli_anagrafica.id ) AS __label__
	FROM ruoli_anagrafica
;

-- | 090000034101

-- ruoli_articoli_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_articoli_view AS
	SELECT
		ruoli_articoli.id,
		ruoli_articoli.id_genitore,
		ruoli_articoli.nome,
		ruoli_articoli.html_entity,
		ruoli_articoli.font_awesome,
		ruoli_articoli.se_relazioni,
	 	ruoli_articoli_path( ruoli_articoli.id ) AS __label__
	FROM ruoli_articoli
;

-- | 090000034200

-- ruoli_audio_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_audio_view AS
	SELECT
		ruoli_audio.id,
		ruoli_audio.id_genitore,
		ruoli_audio.nome,
		ruoli_audio.html_entity,
		ruoli_audio.font_awesome,
		ruoli_audio.se_anagrafica,
		ruoli_audio.se_annunci,
		ruoli_audio.se_prodotti,
		ruoli_audio.se_articoli,
		ruoli_audio.se_indirizzi,
		ruoli_audio.se_progetti,
		ruoli_audio.se_immobili,
		ruoli_audio.se_pagine,
		ruoli_audio.se_file,
		ruoli_audio.se_categorie_prodotti,
		ruoli_audio.se_marchi,
		ruoli_audio.se_categorie_marchi,
		ruoli_audio.se_risorse,
		ruoli_audio.se_categorie_risorse,
		ruoli_audio.se_notizie,
		ruoli_audio.se_categorie_notizie,
		ruoli_audio.se_categorie_annunci,
		ruoli_audio.se_categorie_progetti,
		ruoli_audio.se_edifici,
		ruoli_audio.se_valutazioni,
		ruoli_audio.se_video,
		ruoli_audio.se_immagini,
		ruoli_audio.se_vani,
	 	ruoli_audio_path( ruoli_audio.id ) AS __label__
	FROM ruoli_audio
;

-- | 090000034251

-- ruoli_categorie_progetti_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_categorie_progetti_view AS
	SELECT
		ruoli_categorie_progetti.id,
		ruoli_categorie_progetti.id_genitore,
		ruoli_categorie_progetti.nome,
		ruoli_categorie_progetti.html_entity,
		ruoli_categorie_progetti.font_awesome,
		ruoli_categorie_progetti.se_relazioni,
		ruoli_categorie_progetti.se_recuperi,
	 	ruoli_categorie_progetti_path( ruoli_categorie_progetti.id ) AS __label__
	FROM ruoli_categorie_progetti
;

-- | 090000034273

-- ruoli_certificazioni_view
-- tipologia: tabella di supporto
CREATE OR REPLACE VIEW ruoli_certificazioni_view AS
	SELECT
		ruoli_certificazioni.id,
		ruoli_certificazioni.id_genitore,
		ruoli_certificazioni.nome,
		ruoli_certificazioni.html_entity,
		ruoli_certificazioni.font_awesome,
	 	ruoli_certificazioni_path( ruoli_certificazioni.id ) AS __label__
	FROM ruoli_certificazioni
;

-- | 090000034281

-- ruoli_conversazioni_view
-- tipologia: tabella di supporto
CREATE OR REPLACE VIEW ruoli_conversazioni_view AS
	SELECT
		ruoli_conversazioni.id,
		ruoli_conversazioni.id_genitore,
		ruoli_conversazioni.nome,
		ruoli_conversazioni.html_entity,
		ruoli_conversazioni.font_awesome,
	 	ruoli_conversazioni_path( ruoli_conversazioni.id ) AS __label__
	FROM ruoli_conversazioni
;

-- | 090000034300

-- ruoli_documenti_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_documenti_view AS
	SELECT
		ruoli_documenti.id,
		ruoli_documenti.id_genitore,
		ruoli_documenti.nome,
		ruoli_documenti.html_entity,
		ruoli_documenti.font_awesome,
		ruoli_documenti.se_xml,
		ruoli_documenti.se_documenti_articoli,
		ruoli_documenti.se_relazioni,
	 	ruoli_documenti_path( ruoli_documenti.id ) AS __label__
	FROM ruoli_documenti
;

-- | 090000034401

-- ruoli_file_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_file_view AS
	SELECT
		ruoli_file.id,
		ruoli_file.id_genitore,
		ruoli_file.nome,
		ruoli_file.html_entity,
		ruoli_file.font_awesome,
		ruoli_file.se_anagrafica,
		ruoli_file.se_annunci,
		ruoli_file.se_prodotti,
		ruoli_file.se_articoli,
		ruoli_file.se_indirizzi,
		ruoli_file.se_progetti,
		ruoli_file.se_contratti,
		ruoli_file.se_todo,
		ruoli_file.se_immobili,
		ruoli_file.se_mailing,
		ruoli_file.se_documenti,
		ruoli_file.se_pagine,
		ruoli_file.se_categorie_prodotti,
		ruoli_file.se_marchi,
		ruoli_file.se_categorie_marchi,
		ruoli_file.se_risorse,
		ruoli_file.se_categorie_risorse,
		ruoli_file.se_notizie,
		ruoli_file.se_categorie_notizie,
		ruoli_file.se_categorie_annunci,
		ruoli_file.se_categorie_progetti,
		ruoli_file.se_edifici,
		ruoli_file.se_valutazioni,
		ruoli_file.se_licenze,
		ruoli_file.se_anagrafica_certificazioni,
		ruoli_file.se_template,
		ruoli_file.se_rinnovi,
		ruoli_file.se_valutazioni_certificazioni,
		ruoli_file.se_mail,
		ruoli_file.se_attivita,
		ruoli_file.se_audio,
		ruoli_file.se_video,
		ruoli_file.se_immagini,
		ruoli_file.se_vani,
	 	ruoli_file_path( ruoli_file.id ) AS __label__
	FROM ruoli_file
;

-- | 090000034600

-- ruoli_immagini_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_immagini_view AS
	SELECT
		ruoli_immagini.id,
		ruoli_immagini.id_genitore,
		ruoli_immagini.nome,
		ruoli_immagini.html_entity,
		ruoli_immagini.font_awesome,
		ruoli_immagini.se_anagrafica,
		ruoli_immagini.se_annunci,
		ruoli_immagini.se_prodotti,
		ruoli_immagini.se_articoli,
		ruoli_immagini.se_contatti,
		ruoli_immagini.se_indirizzi,
		ruoli_immagini.se_progetti,
		ruoli_immagini.se_contratti,
		ruoli_immagini.se_immobili,
		ruoli_immagini.se_pagine,
		ruoli_immagini.se_file,
		ruoli_immagini.se_categorie_prodotti,
		ruoli_immagini.se_marchi,
		ruoli_immagini.se_categorie_marchi,
		ruoli_immagini.se_risorse,
		ruoli_immagini.se_categorie_risorse,
		ruoli_immagini.se_notizie,
		ruoli_immagini.se_categorie_notizie,
		ruoli_immagini.se_categorie_annunci,
		ruoli_immagini.se_categorie_progetti,
		ruoli_immagini.se_edifici,
		ruoli_immagini.se_valutazioni,
		ruoli_immagini.se_rinnovi,
		ruoli_immagini.se_banner,
		ruoli_immagini.se_audio,
		ruoli_immagini.se_video,
		ruoli_immagini.se_vani,
	 	ruoli_immagini_path( ruoli_immagini.id ) AS __label__
	FROM ruoli_immagini
;

-- | 090000034800

-- ruoli_indirizzi_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_indirizzi_view AS
	SELECT
		ruoli_indirizzi.id,
		ruoli_indirizzi.id_genitore,
		ruoli_indirizzi.nome,
		ruoli_indirizzi.html_entity,
		ruoli_indirizzi.font_awesome,
		ruoli_indirizzi.se_sede_legale,
		ruoli_indirizzi.se_sede_operativa,
		ruoli_indirizzi.se_residenza,
		ruoli_indirizzi.se_domicilio,
	 	ruoli_indirizzi_path( ruoli_indirizzi.id ) AS __label__
	FROM ruoli_indirizzi
;

-- | 090000034801

-- ruoli_mail_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_mail_view AS
	SELECT
		ruoli_mail.id,
		ruoli_mail.id_genitore,
		ruoli_mail.nome,
		ruoli_mail.html_entity,
		ruoli_mail.font_awesome,
		ruoli_mail.se_commerciale,
		ruoli_mail.se_produzione,
		ruoli_mail.se_amministrazione,
		ruoli_mail.se_acquisti,
		ruoli_mail.se_ordini,
		ruoli_mail.se_helpdesk,
	 	ruoli_mail_path( ruoli_mail.id ) AS __label__
	FROM ruoli_mail
;

-- | 090000034871

-- ruoli_mastri_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_mastri_view AS
	SELECT
		ruoli_mastri.id,
		ruoli_mastri.id_genitore,
		ruoli_mastri.nome,
		ruoli_mastri.html_entity,
		ruoli_mastri.font_awesome,
	 	ruoli_mastri_path( ruoli_mastri.id ) AS __label__
	FROM ruoli_mastri
;

-- | 090000034901

-- ruoli_matricole_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_matricole_view AS
	SELECT
		ruoli_matricole.id,
		ruoli_matricole.id_genitore,
		ruoli_matricole.nome,
		ruoli_matricole.html_entity,
		ruoli_matricole.font_awesome,
		ruoli_matricole.se_attivita,
		ruoli_matricole.se_progetti,
		ruoli_matricole.se_todo,
	 	ruoli_matricole_path( ruoli_matricole.id ) AS __label__
	FROM ruoli_matricole
;

-- | 090000034950

-- ruoli_pagamenti_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_pagamenti_view AS
	SELECT
		ruoli_pagamenti.id,
		ruoli_pagamenti.id_genitore,
		ruoli_pagamenti.nome,
		ruoli_pagamenti.html_entity,
		ruoli_pagamenti.font_awesome,
		ruoli_pagamenti.se_relazioni,
	 	ruoli_pagamenti_path( ruoli_pagamenti.id ) AS __label__
	FROM ruoli_pagamenti
;

-- | 090000035000

-- ruoli_prodotti_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_prodotti_view AS
	SELECT
		ruoli_prodotti.id,
		ruoli_prodotti.id_genitore,
		ruoli_prodotti.nome,
		ruoli_prodotti.html_entity,
		ruoli_prodotti.font_awesome,
		ruoli_prodotti.se_relazioni,
		ruoli_prodotti_path( ruoli_prodotti.id ) AS __label__
	FROM ruoli_prodotti
;

-- | 090000035101

-- ruoli_progetti_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_progetti_view AS
	SELECT
		ruoli_progetti.id,
		ruoli_progetti.id_genitore,
		ruoli_progetti.nome,
		ruoli_progetti.html_entity,
		ruoli_progetti.font_awesome,
		ruoli_progetti.se_sottoprogetto,
		ruoli_progetti.se_proseguimento,
		ruoli_progetti.se_attesa,
		ruoli_progetti.se_relazioni,
		ruoli_progetti_path( ruoli_progetti.id ) AS __label__
	FROM ruoli_progetti
;

-- | 090000035120

-- ruoli_risorse_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_risorse_view AS
	SELECT
		ruoli_risorse.id,
		ruoli_risorse.id_genitore,
		ruoli_risorse.nome,
		ruoli_risorse.html_entity,
		ruoli_risorse.font_awesome,
		ruoli_risorse.se_organizzazioni,
	 	ruoli_risorse_path( ruoli_risorse.id ) AS __label__
	FROM ruoli_risorse
;

-- | 090000035150

-- ruoli_software_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_software_view AS
	SELECT
		ruoli_software.id,
		ruoli_software.id_genitore,
		ruoli_software.nome,
		ruoli_software.html_entity,
		ruoli_software.font_awesome,
		ruoli_software.se_relazioni,
	 	ruoli_software_path( ruoli_software.id ) AS __label__
	FROM ruoli_software
;

-- | 090000035170

-- ruoli_step_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_step_view AS
	SELECT
		ruoli_step.id,
		ruoli_step.id_genitore,
		ruoli_step.nome,
		ruoli_step.html_entity,
		ruoli_step.font_awesome,
		ruoli_step.se_relazioni,
	 	ruoli_step_path( ruoli_step.id ) AS __label__
	FROM ruoli_step
;

-- | 090000035200

-- ruoli_video_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW ruoli_video_view AS
	SELECT
		ruoli_video.id,
		ruoli_video.id_genitore,
		ruoli_video.nome,
		ruoli_video.html_entity,
		ruoli_video.font_awesome,
		ruoli_video.se_anagrafica,
		ruoli_video.se_pagine,
		ruoli_video.se_file,
		ruoli_video.se_prodotti,
		ruoli_video.se_articoli,
		ruoli_video.se_categorie_prodotti,
		ruoli_video.se_marchi,
		ruoli_video.se_categorie_marchi,
		ruoli_video.se_risorse,
		ruoli_video.se_categorie_risorse,
		ruoli_video.se_notizie,
		ruoli_video.se_annunci,
		ruoli_video.se_categorie_notizie,
		ruoli_video.se_categorie_annunci,
		ruoli_video.se_progetti,
		ruoli_video.se_categorie_progetti,
		ruoli_video.se_indirizzi,
		ruoli_video.se_edifici,
		ruoli_video.se_immobili,
		ruoli_video.se_valutazioni,
		ruoli_video.se_audio,
		ruoli_video.se_immagini,
		ruoli_video.se_vani,
		ruoli_video_path( ruoli_video.id ) AS __label__
	FROM ruoli_video
;

-- | 090000036001

-- sconti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
CREATE OR REPLACE VIEW `sconti_view` AS
	SELECT
		sconti.id,
		sconti.id_tipologia,
		tipologie_sconti.nome AS tipologia,
		sconti.nome,
		sconti.id_valuta,
		valute.iso4217 AS valuta,
		sconti.sconto_percentuale,
		sconti.sconto_fisso,
		sconti.qta_min,
		sconti.note,
		sconti.timestamp_inizio,
		from_unixtime( sconti.timestamp_inizio, '%Y-%m-%d' ) AS data_ora_inizio,
		sconti.timestamp_fine,
		from_unixtime( sconti.timestamp_fine, '%Y-%m-%d' ) AS data_ora_fine,
		sconti.id_account_inserimento,
		sconti.timestamp_inserimento,
		sconti.id_account_aggiornamento,
		sconti.timestamp_aggiornamento,
		concat_ws( ' ', sconti.id, sconti.nome ) AS __label__
	FROM sconti
		LEFT JOIN tipologie_sconti ON tipologie_sconti.id = sconti.id_tipologia
		LEFT JOIN valute ON valute.id = sconti.id_valuta
;

-- | 090000036201

-- sconti_articoli_view
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
CREATE OR REPLACE VIEW `sconti_articoli_view` AS
	SELECT
		sconti_articoli.id,
		sconti_articoli.ordine,
		sconti_articoli.id_sconto,
		sconti.nome AS sconto,
		sconti_articoli.id_articolo,
		articoli.id_prodotto,
		concat_ws( ' ', prodotti.nome, articoli.nome ) AS articolo,
		sconti_articoli.id_account_inserimento,
		sconti_articoli.id_account_aggiornamento,
		concat_ws( ' / ', sconti.nome, coalesce( articoli.codice, articoli.id ) ) AS __label__
	FROM sconti_articoli
		LEFT JOIN sconti ON sconti.id = sconti_articoli.id_sconto
		LEFT JOIN articoli ON articoli.id = sconti_articoli.id_articolo
		LEFT JOIN prodotti ON prodotti.id = articoli.id_prodotto
;

-- | 090000036301

-- sconti_categorie_prodotti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
CREATE OR REPLACE VIEW `sconti_categorie_prodotti_view` AS
	SELECT
		sconti_categorie_prodotti.id,
		sconti_categorie_prodotti.ordine,
		sconti_categorie_prodotti.id_sconto,
		sconti.nome AS sconto,
		sconti_categorie_prodotti.id_categoria,
		categorie_prodotti.nome AS categoria,
		sconti_categorie_prodotti.id_account_inserimento,
		sconti_categorie_prodotti.id_account_aggiornamento,
		concat_ws( ' / ', sconti.nome, categorie_prodotti.nome ) AS __label__
	FROM sconti_categorie_prodotti
		LEFT JOIN sconti ON sconti.id = sconti_categorie_prodotti.id_sconto
		LEFT JOIN categorie_prodotti ON categorie_prodotti.id = sconti_categorie_prodotti.id_categoria
;

-- | 090000036401

-- sconti_listini_view
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
CREATE OR REPLACE VIEW `sconti_listini_view` AS
	SELECT
		sconti_listini.id,
		sconti_listini.ordine,
		sconti_listini.id_sconto,
		sconti.nome AS sconto,
		sconti_listini.id_listino,
		listini.nome AS listino,
		sconti_listini.id_account_inserimento,
		sconti_listini.id_account_aggiornamento,
		concat_ws( ' / ', sconti.nome, listini.nome ) AS __label__
	FROM sconti_listini
		LEFT JOIN sconti ON sconti.id = sconti_listini.id_sconto
		LEFT JOIN listini ON listini.id = sconti_listini.id_listino
;

-- | 090000036501

-- sconti_marchi_view
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
CREATE OR REPLACE VIEW `sconti_marchi_view` AS
	SELECT
		sconti_marchi.id,
		sconti_marchi.ordine,
		sconti_marchi.id_sconto,
		sconti.nome AS sconto,
		sconti_marchi.id_marchio,
		marchi.nome AS marchio,
		sconti_marchi.id_account_inserimento,
		sconti_marchi.id_account_aggiornamento,
		concat_ws( ' / ', sconti.nome, marchi.nome ) AS __label__
	FROM sconti_marchi
		LEFT JOIN sconti ON sconti.id = sconti_marchi.id_sconto
		LEFT JOIN marchi ON marchi.id = sconti_marchi.id_marchio
;

-- | 090000036601

-- sconti_prodotti_view
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
CREATE OR REPLACE VIEW `sconti_prodotti_view` AS
	SELECT
		sconti_prodotti.id,
		sconti_prodotti.ordine,
		sconti_prodotti.id_sconto,
		sconti.nome AS sconto,
		sconti_prodotti.id_prodotto,
		prodotti.nome AS prodotto,
		sconti_prodotti.id_account_inserimento,
		sconti_prodotti.id_account_aggiornamento,
		concat_ws( ' / ', sconti.nome, prodotti.nome ) AS __label__
	FROM sconti_prodotti
		LEFT JOIN sconti ON sconti.id = sconti_prodotti.id_sconto
		LEFT JOIN prodotti ON prodotti.id = sconti_prodotti.id_prodotto
;

-- | 090000037000

-- settori_view
-- tipologia: tabella standard
-- funzione: espone i settori ATECO con l'etichetta codice e soprannome, o nome se il soprannome manca
CREATE OR REPLACE VIEW settori_view AS
	SELECT
		settori.id,
		settori.id_genitore,
		settori.nome,
		settori.soprannome,
		settori.ateco,
		concat( settori.ateco, ' ', coalesce( settori.soprannome, settori.nome ) ) AS __label__
	FROM settori
;

-- | 090000041000

-- sms_out_view
CREATE OR REPLACE VIEW `sms_out_view` AS
	SELECT
		sms_out.id,
		sms_out.ordine,
		sms_out.mittente,
		sms_out.destinatari,
		sms_out.corpo,
		sms_out.server,
		sms_out.tentativi,
		sms_out.token,
		sms_out.timestamp_elaborazione,
		sms_out.timestamp_composizione,
		sms_out.timestamp_invio,
		from_unixtime( sms_out.timestamp_invio, '%Y-%m-%d %H:%i' ) AS data_ora_invio,
		sms_out.id_account_inserimento,
		sms_out.id_account_aggiornamento,
		concat(
			sms_out.id,
			' / ',
			sms_out.corpo,
			if( sms_out.token = 'TROPPI_TENTATIVI', concat( ' ( fermo dopo ', sms_out.tentativi, ' tentativi )' ), '' )
		) AS __label__
	FROM sms_out
;

-- | 090000041200

-- sms_sent_view
CREATE OR REPLACE VIEW `sms_sent_view` AS
	SELECT
		sms_sent.id,
		sms_sent.ordine,
		sms_sent.mittente,
		sms_sent.destinatari,
		sms_sent.corpo,
		sms_sent.server,
		sms_sent.tentativi,
		sms_sent.token,
		sms_sent.timestamp_elaborazione,
		sms_sent.timestamp_composizione,
		sms_sent.timestamp_invio,
		from_unixtime( sms_sent.timestamp_invio, '%Y-%m-%d %H:%i' ) AS data_ora_invio,
		sms_sent.id_account_inserimento,
		sms_sent.id_account_aggiornamento,
		concat(
			sms_sent.id,
			' / ',
			sms_sent.corpo
		) AS __label__
	FROM sms_sent
;

-- | 090000041401

-- software_view
CREATE OR REPLACE VIEW software_view AS                                                  --
  SELECT                                                                                 --
    software.id,                                                                         --
    software.id_genitore,                                                                --
    software.codice,                                                                     --
    software.nome,                                                                       --
    software.id_prodotto,                                                                --
    prodotti.nome AS prodotto,                                                           -- nome del prodotto
    software.id_articolo,                                                                --
    concat_ws( ' - ', p2.nome, articoli.nome ) AS articolo,                              -- prodotto e articolo
    software.json,                                                                       --
    software.note,                                                                       --
    software.id_account_proprietario,                                                    --
    software.id_gruppo_proprietario,                                                     --
    software.id_diritto_proprietario,                                                    --
    software.id_diritto_gruppo,                                                          --
    software.id_diritto_altri,                                                           --
    software.id_account_inserimento,                                                     --
    software.id_account_aggiornamento,                                                   --
    concat_ws(                                                                           --
      ' ',                                                                               --
      software.codice,                                                                   --
      software_path( software.id )                                                       --
    ) AS __label__                                                                       -- etichetta per le tendine e le liste
  FROM software                                                                          --
    LEFT JOIN prodotti ON prodotti.id = software.id_prodotto                             --
    LEFT JOIN articoli ON articoli.id = software.id_articolo                             --
    LEFT JOIN prodotti AS p2 ON p2.id = articoli.id_prodotto                             --
;                                                                                        --

-- | 090000042000

-- stati_view
-- tipologia: tabella standard
CREATE OR REPLACE VIEW stati_view AS                          --
    SELECT                                                    --
		stati.id,                                             --
		stati.id_continente,                                  --
		continenti.nome AS continente,                        -- nome del continente
		stati.nome,                                           --
		stati.iso31661alpha2,                                 --
		stati.iso31661alpha3,                                 --
		stati.codice_istat,                                   --
		stati.data_archiviazione,                             --
		stati.id_successore,                                  --
		concat_ws(                                            --
			' ',                                              --
			continenti.nome,                                  --
			stati.nome                                        --
		) AS __label__                                        -- etichetta per le tendine e le liste
    FROM stati                                                --
    	INNER JOIN continenti                                 --
            ON continenti.id = stati.id_continente            --
;                                                             --

-- | 090000042201

-- stati_lingue_view
-- tipologia: tabella standard
-- verifica: 2021-10-12 15:33 Fabio Mosti
CREATE OR REPLACE VIEW stati_lingue_view AS
    SELECT
		stati_lingue.id,
		stati_lingue.ordine,
		stati_lingue.id_stato,
		stati.nome AS stato,
		stati_lingue.id_lingua,
		lingue.nome AS lingua,
		concat_ws(
			' ',
			stati.nome,
			lingue.nome
		) AS __label__
    FROM stati_lingue
    	INNER JOIN stati ON stati.id = stati_lingue.id_stato
    	INNER JOIN lingue ON lingue.id = stati_lingue.id_lingua
;

-- | 090000042501

-- step_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW step_view AS
	SELECT
		step.id,
		step.id_funnel,
		funnel.nome AS funnel,
		step.ordine,
		step.nome,
		step.note,
		step.id_account_inserimento,
		step.id_account_aggiornamento,
		concat_ws(
			' > ',
			funnel.nome,
			step.nome
		) AS __label__
	FROM step
		INNER JOIN funnel ON funnel.id = step.id_funnel
	ORDER BY step.id_funnel, step.ordine IS NULL, step.ordine, step.id
;

-- | 090000043001

-- task_view
-- tipologia: tabella assistita
-- verifica: 2021-06-30 11:57 Fabio Mosti
CREATE OR REPLACE VIEW task_view AS
	SELECT
		task.id,
		task.minuto,
		task.ora,
		task.giorno_del_mese,
		task.mese,
		task.giorno_della_settimana,
		task.settimana,
		task.task,
		task.data_archiviazione,
		task.note_archiviazione,
		task.iterazioni,
		task.delay,
		task.token,
		task.timestamp_esecuzione,
		from_unixtime( task.timestamp_esecuzione, '%Y-%m-%d %H:%i' ) AS data_ora_esecuzione,
		task.id_account_inserimento,
		task.id_account_aggiornamento,
		CONCAT(
			coalesce( task.minuto, '*' ),
			' / ',
			coalesce( task.ora, '*' ),
			' / ',
			coalesce( task.giorno_del_mese, '*' ),
			' / ',
			coalesce( task.mese, '*' ),
			' / ',
			coalesce( task.giorno_della_settimana, '*' ),
			' / ',
			coalesce( task.settimana, '*' ),
			' / ',
			task.task
		) AS __label__
	FROM task
;

-- | 090000043600

-- telefoni_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `telefoni_view` AS
	SELECT
		telefoni.id,
		telefoni.id_tipologia,
		tipologie_telefoni.nome AS tipologia,
		telefoni.ordine,
		telefoni.id_anagrafica,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		telefoni.id_organizzazione,
		organizzazioni.nome AS organizzazione,
		telefoni.numero,
		telefoni.note,
		telefoni.se_notifiche,
		telefoni.id_account_inserimento,
		telefoni.id_account_aggiornamento,
		concat_ws(
			' ',
			coalesce(
				a1.denominazione,
				concat(
					a1.cognome,
					' ',
					a1.nome
				),
				organizzazioni.nome
			),
			tipologie_telefoni.nome,
			telefoni.numero
		) AS __label__
	FROM telefoni
		LEFT JOIN tipologie_telefoni ON tipologie_telefoni.id = telefoni.id_tipologia
		LEFT JOIN anagrafica AS a1 ON a1.id = telefoni.id_anagrafica
		LEFT JOIN organizzazioni ON organizzazioni.id = telefoni.id_organizzazione
;

-- | 090000044001

-- template_view
CREATE OR REPLACE VIEW `template_view` AS
	SELECT
		template.id,
		template.codice,
		template.nome,
		template.tipo,
		template.note,
		template.se_mail,
		template.se_sms,
		template.id_account_inserimento,
		template.id_account_aggiornamento,
		template.codice AS __label__
	FROM template
;

-- | 090000045001

-- testate_view
CREATE OR REPLACE VIEW `testate_view` AS
	SELECT
		testate.id,
		testate.nome,
		testate.id_account_inserimento,
		testate.id_account_aggiornamento,
		testate.nome AS __label__
	FROM testate
;

-- | 090000050000

-- tipologie_anagrafica_view
CREATE OR REPLACE VIEW `tipologie_anagrafica_view` AS
	SELECT
		tipologie_anagrafica.id,
		tipologie_anagrafica.id_genitore,
		tipologie_anagrafica.ordine,
		tipologie_anagrafica.codice,
		tipologie_anagrafica.nome,
		tipologie_anagrafica.html_entity,
		tipologie_anagrafica.font_awesome,
		tipologie_anagrafica.sigla,
		radici.se_persona_fisica,
		radici.se_persona_giuridica,
		radici.se_pubblica_amministrazione,
		tipologie_anagrafica.id_account_inserimento,
		tipologie_anagrafica.id_account_aggiornamento,
		tipologie_anagrafica_path( tipologie_anagrafica.id ) AS __label__
	FROM tipologie_anagrafica
		-- i flag della natura sono quelli della radice, anche per le forme di cortesia aggiunte dall'utente
		LEFT JOIN tipologie_anagrafica AS radici ON radici.id = tipologie_anagrafica_path_find_ancestor( tipologie_anagrafica.id )
;

-- | 090000050001

-- tipologie_annunci_view
CREATE OR REPLACE VIEW `tipologie_annunci_view` AS
	SELECT
		tipologie_annunci.id,
		tipologie_annunci.id_genitore,
		tipologie_annunci.ordine,
		tipologie_annunci.codice,
		tipologie_annunci.nome,
		tipologie_annunci.html_entity,
		tipologie_annunci.font_awesome,
		tipologie_annunci_path( tipologie_annunci.id ) AS __label__
	FROM tipologie_annunci
;

-- | 090000050200

-- tipologie_asset_view
CREATE OR REPLACE VIEW `tipologie_asset_view` AS                --
	SELECT                                                    --
		tipologie_asset.id,                                     --
		tipologie_asset.id_genitore,                            --
		tipologie_asset.ordine,                                 --
		tipologie_asset.codice,                                 --
		tipologie_asset.nome,                                   --
		tipologie_asset.html_entity,                            --
		tipologie_asset.font_awesome,                           --
		radici.se_veicoli,                                      -- flag di classe, quello della radice
		tipologie_asset.id_account_inserimento,                 --
		tipologie_asset.id_account_aggiornamento,               --
		tipologie_asset_path( tipologie_asset.id ) AS __label__   -- etichetta per le tendine e le liste
	FROM tipologie_asset                                        --
		-- i flag di classe sono quelli della radice, anche per le tipologie aggiunte sotto dall'utente
		LEFT JOIN tipologie_asset AS radici ON radici.id = tipologie_asset_path_find_ancestor( tipologie_asset.id )
;                                                             --

-- | 090000050400

-- tipologie_attivita_view
CREATE OR REPLACE VIEW `tipologie_attivita_view` AS
	SELECT
		tipologie_attivita.id,
		tipologie_attivita.id_genitore,
		tipologie_attivita.ordine,
		tipologie_attivita.codice,
		tipologie_attivita.nome,
		tipologie_attivita.html_entity,
		tipologie_attivita.font_awesome,
		tipologie_attivita.se_anagrafica,
		tipologie_attivita.se_agenda,
		tipologie_attivita.se_sistema,
		tipologie_attivita.se_stampa,
		tipologie_attivita.se_corsi,
		tipologie_attivita.id_account_inserimento,
		tipologie_attivita.id_account_aggiornamento,
		tipologie_attivita_path( tipologie_attivita.id ) AS __label__
	FROM tipologie_attivita
;

-- | 090000050431

-- tipologie_attivita_inps_view
CREATE OR REPLACE VIEW `tipologie_attivita_inps_view` AS
	SELECT
		tipologie_attivita_inps.id,
		tipologie_attivita_inps.id_genitore,
		tipologie_attivita_inps.ordine,
		tipologie_attivita_inps.codice,
		tipologie_attivita_inps.nome,
		tipologie_attivita_inps.html_entity,
		tipologie_attivita_inps.font_awesome,
		tipologie_attivita_inps.codice_inps,
		tipologie_attivita_inps.se_quadratura,
		tipologie_attivita_inps.id_account_inserimento,
		tipologie_attivita_inps.id_account_aggiornamento,
		tipologie_attivita_inps_path( tipologie_attivita_inps.id ) AS __label__
	FROM tipologie_attivita_inps
;

-- | 090000050451

-- tipologie_badge_view
CREATE OR REPLACE VIEW `tipologie_badge_view` AS
	SELECT
		tipologie_badge.id,
		tipologie_badge.id_genitore,
		tipologie_badge.ordine,
		tipologie_badge.codice,
		tipologie_badge.nome,
		tipologie_badge.html_entity,
		tipologie_badge.font_awesome,
		tipologie_badge.id_account_inserimento,
		tipologie_badge.id_account_aggiornamento,
		tipologie_badge.nome AS __label__
	FROM tipologie_badge
;

-- | 090000050501

-- tipologie_banner_view
CREATE OR REPLACE VIEW `tipologie_banner_view` AS
	SELECT
		tipologie_banner.id,
		tipologie_banner.id_genitore,
		tipologie_banner.ordine,
		tipologie_banner.codice,
		tipologie_banner.nome,
		tipologie_banner.html_entity,
		tipologie_banner.font_awesome,
		tipologie_banner.id_account_inserimento,
		tipologie_banner.id_account_aggiornamento,
		tipologie_banner_path( tipologie_banner.id ) AS __label__
	FROM tipologie_banner
;

-- | 090000050551

-- tipologie_campagne_view
CREATE OR REPLACE VIEW `tipologie_campagne_view` AS
	SELECT
		tipologie_campagne.id,
		tipologie_campagne.id_genitore,
		tipologie_campagne.ordine,
		tipologie_campagne.codice,
		tipologie_campagne.nome,
		tipologie_campagne.html_entity,
		tipologie_campagne.font_awesome,
		tipologie_campagne.id_account_inserimento,
		tipologie_campagne.id_account_aggiornamento,
		tipologie_campagne_path( tipologie_campagne.id ) AS __label__
	FROM tipologie_campagne
;

-- | 090000050601

-- tipologie_chiavi_view
CREATE OR REPLACE VIEW `tipologie_chiavi_view` AS
	SELECT
		tipologie_chiavi.id,
		tipologie_chiavi.id_genitore,
		tipologie_chiavi.ordine,
		tipologie_chiavi.codice,
		tipologie_chiavi.nome,
		tipologie_chiavi.html_entity,
		tipologie_chiavi.font_awesome,
		tipologie_chiavi.id_account_inserimento,
		tipologie_chiavi.id_account_aggiornamento,
		tipologie_chiavi_path( tipologie_chiavi.id ) AS __label__
	FROM tipologie_chiavi
;

-- | 090000050700

-- tipologie_colli_view
CREATE OR REPLACE VIEW `tipologie_colli_view` AS
	SELECT
		tipologie_colli.id,
		tipologie_colli.id_genitore,
		tipologie_colli.ordine,
		tipologie_colli.codice,
		tipologie_colli.nome,
		tipologie_colli.larghezza,
		tipologie_colli.lunghezza,
		tipologie_colli.altezza,
		tipologie_colli.id_udm_dimensioni,
		udm_dimensioni.sigla AS udm_dimensioni,
		tipologie_colli.peso,
		tipologie_colli.id_udm_peso,
		udm_peso.sigla AS udm_peso,
		tipologie_colli.html_entity,
		tipologie_colli.font_awesome,
		tipologie_colli.id_account_inserimento,
		tipologie_colli.id_account_aggiornamento,
		tipologie_colli_path( tipologie_colli.id ) AS __label__
	FROM tipologie_colli
		LEFT JOIN udm AS udm_dimensioni ON udm_dimensioni.id = tipologie_colli.id_udm_dimensioni
		LEFT JOIN udm AS udm_peso ON udm_peso.id = tipologie_colli.id_udm_peso
;

-- | 090000050800

-- tipologie_contatti_view
CREATE OR REPLACE VIEW `tipologie_contatti_view` AS
	SELECT
		tipologie_contatti.id,
		tipologie_contatti.id_genitore,
		tipologie_contatti.ordine,
		tipologie_contatti.codice,
		tipologie_contatti.nome,
		tipologie_contatti.html_entity,
		tipologie_contatti.font_awesome,
		tipologie_contatti.id_account_inserimento,
		tipologie_contatti.id_account_aggiornamento,
		tipologie_contatti_path( tipologie_contatti.id ) AS __label__
	FROM tipologie_contatti
;

-- | 090000050901

-- tipologie_contratti_view
CREATE OR REPLACE VIEW `tipologie_contratti_view` AS
	SELECT
		tipologie_contratti.id,
		tipologie_contratti.id_genitore,
		tipologie_contratti.ordine,
		tipologie_contratti.codice,
		tipologie_contratti.nome,
		tipologie_contratti.id_prodotto,
		tipologie_contratti.id_articolo,
		tipologie_contratti.html_entity,
		tipologie_contratti.font_awesome,
		radici.se_tesseramento,
		radici.se_abbonamento,
		radici.se_iscrizione,
		radici.se_affiliazione,
		radici.se_acquisto,
		radici.se_locazione,
		tipologie_contratti.se_libero,
		tipologie_contratti.se_prenotazione,
		tipologie_contratti.se_scalare,
		tipologie_contratti.se_immobili,
		tipologie_contratti.se_online,
		tipologie_contratti.id_account_inserimento,
		tipologie_contratti.id_account_aggiornamento,
		tipologie_contratti_path( tipologie_contratti.id ) AS __label__
	FROM tipologie_contratti
		-- i flag di classe sono quelli della radice, anche per le tipologie aggiunte dall'utente
		LEFT JOIN tipologie_contratti AS radici ON radici.id = tipologie_contratti_path_find_ancestor( tipologie_contratti.id )
;

-- | 090000051001

-- tipologie_corrispondenza_view
CREATE OR REPLACE VIEW `tipologie_corrispondenza_view` AS
	SELECT
		tipologie_corrispondenza.id,
		tipologie_corrispondenza.id_genitore,
		tipologie_corrispondenza.ordine,
		tipologie_corrispondenza.codice,
		tipologie_corrispondenza.nome,
		tipologie_corrispondenza.html_entity,
		tipologie_corrispondenza.font_awesome,
		tipologie_corrispondenza.se_massivo,
		tipologie_corrispondenza.se_corrispondenza,
		tipologie_corrispondenza.se_atto,
		tipologie_corrispondenza.se_ricevuta_ritorno,
		tipologie_corrispondenza.id_account_inserimento,
		tipologie_corrispondenza.id_account_aggiornamento,
		tipologie_corrispondenza_path( tipologie_corrispondenza.id ) AS __label__
	FROM tipologie_corrispondenza
;

-- | 090000052600

-- tipologie_documenti_view
CREATE OR REPLACE VIEW `tipologie_documenti_view` AS
	SELECT
		tipologie_documenti.id,
		tipologie_documenti.id_genitore,
		tipologie_documenti.ordine,
		tipologie_documenti.codice,
		tipologie_documenti.codice_sdi,
		tipologie_documenti.nome,
		tipologie_documenti.sigla,
		tipologie_documenti.html_entity,
		tipologie_documenti.font_awesome,
		radici.se_fattura,
		radici.se_nota_credito,
		radici.se_nota_debito,
		radici.se_pro_forma,
		radici.se_offerta,
		radici.se_ordine,
		radici.se_missione,
		radici.se_ricevuta,
		tipologie_documenti.se_trasporto,
		tipologie_documenti.se_ecommerce,
		tipologie_documenti.numerazione,
		tipologie_documenti.stampa_pdf,
		tipologie_documenti_path( tipologie_documenti.id ) AS __label__
	FROM tipologie_documenti
		-- i flag di classe sono quelli della radice
		LEFT JOIN tipologie_documenti AS radici ON radici.id = tipologie_documenti_path_find_ancestor( tipologie_documenti.id )
;

-- | 090000052700

-- tipologie_documenti_articoli_view
CREATE OR REPLACE VIEW `tipologie_documenti_articoli_view` AS
	SELECT
		tipologie_documenti_articoli.id,
		tipologie_documenti_articoli.id_genitore,
		tipologie_documenti_articoli.ordine,
		tipologie_documenti_articoli.codice,
		tipologie_documenti_articoli.nome,
		tipologie_documenti_articoli.sigla,
		tipologie_documenti_articoli.html_entity,
		tipologie_documenti_articoli.font_awesome,
		tipologie_documenti_articoli.se_raggruppamento,
		tipologie_documenti_articoli.se_somma,
		tipologie_documenti_articoli.se_alternativa,
		tipologie_documenti_articoli.se_dettaglio,
		tipologie_documenti_articoli.se_evasione,
		tipologie_documenti_articoli.id_account_inserimento,
		tipologie_documenti_articoli.id_account_aggiornamento,
		tipologie_documenti_articoli_path( tipologie_documenti_articoli.id ) AS __label__
	FROM tipologie_documenti_articoli
;

-- | 090000052801

-- tipologie_edifici_view
CREATE OR REPLACE VIEW tipologie_edifici_view AS
	SELECT
	tipologie_edifici.id,
	tipologie_edifici.id_genitore,
	tipologie_edifici.ordine,
	tipologie_edifici.codice,
	tipologie_edifici.nome,
	tipologie_edifici.html_entity,
	tipologie_edifici.font_awesome,
	tipologie_edifici.id_account_inserimento,
	tipologie_edifici.id_account_aggiornamento,
	tipologie_edifici_path( tipologie_edifici.id )  AS __label__
	FROM tipologie_edifici
	;

-- | 090000052901

-- tipologie_immobili_view
CREATE OR REPLACE VIEW `tipologie_immobili_view` AS
	SELECT
		tipologie_immobili.id,
		tipologie_immobili.id_genitore,
		tipologie_immobili.ordine,
		tipologie_immobili.codice,
		tipologie_immobili.nome,
		tipologie_immobili.html_entity,
		tipologie_immobili.font_awesome,
		tipologie_immobili.se_residenziale,
		tipologie_immobili.se_commerciale,
		tipologie_immobili.id_account_inserimento,
		tipologie_immobili.id_account_aggiornamento,
		tipologie_immobili_path( tipologie_immobili.id ) AS __label__
	FROM tipologie_immobili
;

-- | 090000053000

-- tipologie_indirizzi_view
CREATE OR REPLACE VIEW `tipologie_indirizzi_view` AS          --
	SELECT                                                    --
		tipologie_indirizzi.id,                               --
		tipologie_indirizzi.id_genitore,                      --
		tipologie_indirizzi.ordine,                           --
		tipologie_indirizzi.codice,                           --
		tipologie_indirizzi.nome,                             --
		tipologie_indirizzi.html_entity,                      --
		tipologie_indirizzi.font_awesome,                     --
		tipologie_indirizzi_path(                             --
            tipologie_indirizzi.id                            --
        ) AS __label__                                        -- etichetta per le tendine e le liste
	FROM tipologie_indirizzi                                  --
;                                                             --

-- | 090000053201

-- tipologie_licenze_view
CREATE OR REPLACE VIEW `tipologie_licenze_view` AS
	SELECT
		tipologie_licenze.id,
		tipologie_licenze.id_genitore,
		tipologie_licenze.ordine,
		tipologie_licenze.codice,
		tipologie_licenze.nome,
		tipologie_licenze.giorni_validita,
		tipologie_licenze.giorni_rinnovo,
		tipologie_licenze.html_entity,
		tipologie_licenze.font_awesome,
		tipologie_licenze.id_account_inserimento,
		tipologie_licenze.id_account_aggiornamento,
		tipologie_licenze_path( tipologie_licenze.id ) AS __label__
	FROM tipologie_licenze
;

-- | 090000053301

-- tipologie_luoghi_view
CREATE OR REPLACE VIEW `tipologie_luoghi_view` AS
	SELECT
		tipologie_luoghi.id,
		tipologie_luoghi.id_genitore,
		tipologie_luoghi.ordine,
		tipologie_luoghi.codice,
		tipologie_luoghi.nome,
		tipologie_luoghi.html_entity,
		tipologie_luoghi.font_awesome,
		tipologie_luoghi.id_account_inserimento,
		tipologie_luoghi.id_account_aggiornamento,
		tipologie_luoghi_path( tipologie_luoghi.id ) AS __label__
	FROM tipologie_luoghi
;

-- | 090000053302

-- tipologie_mail_status_view
CREATE OR REPLACE VIEW `tipologie_mail_status_view` AS
	SELECT
		tipologie_mail_status.id,
		tipologie_mail_status.ordine,
		tipologie_mail_status.codice,
		tipologie_mail_status.nome,
		tipologie_mail_status.note,
		tipologie_mail_status.se_recapitabile,
		tipologie_mail_status.nome AS __label__
	FROM tipologie_mail_status
;

-- | 090000053401

-- tipologie_mastri_view
CREATE OR REPLACE VIEW `tipologie_mastri_view` AS
	SELECT
		tipologie_mastri.id,
		tipologie_mastri.id_genitore,
		tipologie_mastri.ordine,
		tipologie_mastri.codice,
		tipologie_mastri.nome,
		tipologie_mastri.html_entity,
		tipologie_mastri.font_awesome,
		tipologie_mastri.se_magazzino,
		tipologie_mastri.se_conto,
		tipologie_mastri.se_registro,
		tipologie_mastri.se_credito,
		tipologie_mastri.id_account_inserimento,
		tipologie_mastri.id_account_aggiornamento,
		tipologie_mastri_path( tipologie_mastri.id ) AS __label__
	FROM tipologie_mastri
;

-- | 090000053600

-- tipologie_listini_view
CREATE OR REPLACE VIEW `tipologie_listini_view` AS
	SELECT
		tipologie_listini.id,
		tipologie_listini.id_genitore,
		tipologie_listini.ordine,
		tipologie_listini.codice,
		tipologie_listini.nome,
		tipologie_listini.html_entity,
		tipologie_listini.font_awesome,
		tipologie_listini.id_account_inserimento,
		tipologie_listini.id_account_aggiornamento,
		tipologie_listini_path( tipologie_listini.id ) AS __label__
	FROM tipologie_listini
;

-- | 090000053800

-- tipologie_notizie_view
CREATE OR REPLACE VIEW `tipologie_notizie_view` AS
	SELECT
		tipologie_notizie.id,
		tipologie_notizie.id_genitore,
		tipologie_notizie.ordine,
		tipologie_notizie.codice,
		tipologie_notizie.nome,
		tipologie_notizie.html_entity,
		tipologie_notizie.font_awesome,
		tipologie_notizie.id_account_inserimento,
		tipologie_notizie.id_account_aggiornamento,
		tipologie_notizie_path( tipologie_notizie.id ) AS __label__
	FROM tipologie_notizie
;

-- | 090000054001

-- tipologie_pagamenti_view
CREATE OR REPLACE VIEW `tipologie_pagamenti_view` AS
	SELECT
		tipologie_pagamenti.id,
		tipologie_pagamenti.id_genitore,
		tipologie_pagamenti.ordine,
		tipologie_pagamenti.codice,
		tipologie_pagamenti.nome,
		tipologie_pagamenti.html_entity,
		tipologie_pagamenti.font_awesome,
		tipologie_pagamenti.id_account_inserimento,
		tipologie_pagamenti.id_account_aggiornamento,
		tipologie_pagamenti_path( tipologie_pagamenti.id ) AS __label__
	FROM tipologie_pagamenti
;

-- | 090000054101

-- tipologie_periodi_view
CREATE OR REPLACE VIEW `tipologie_periodi_view` AS
	SELECT
		tipologie_periodi.id,
		tipologie_periodi.id_genitore,
		tipologie_periodi.ordine,
		tipologie_periodi.codice,
		tipologie_periodi.nome,
		tipologie_periodi.html_entity,
		tipologie_periodi.font_awesome,
		tipologie_periodi.se_corsi,
		tipologie_periodi.se_tesseramenti,
		tipologie_periodi.se_abbonamenti,
		tipologie_periodi.id_account_inserimento,
		tipologie_periodi.id_account_aggiornamento,
		tipologie_periodi_path( tipologie_periodi.id ) AS __label__
	FROM tipologie_periodi
;

-- | 090000054201

-- tipologie_popup_view
CREATE OR REPLACE VIEW `tipologie_popup_view` AS
	SELECT
		tipologie_popup.id,
		tipologie_popup.id_genitore,
		tipologie_popup.ordine,
		tipologie_popup.codice,
		tipologie_popup.nome,
		tipologie_popup.html_entity,
		tipologie_popup.font_awesome,
		tipologie_popup.id_account_inserimento,
		tipologie_popup.id_account_aggiornamento,
		tipologie_popup_path( tipologie_popup.id ) AS __label__
	FROM tipologie_popup
;

-- | 090000054601

-- tipologie_prodotti_view
CREATE OR REPLACE VIEW `tipologie_prodotti_view` AS
	SELECT
		tipologie_prodotti.id,
		tipologie_prodotti.id_genitore,
		tipologie_prodotti.ordine,
		tipologie_prodotti.codice,
		tipologie_prodotti.nome,
		tipologie_prodotti.html_entity,
		tipologie_prodotti.font_awesome,
		tipologie_prodotti.se_colori,
		tipologie_prodotti.se_taglie,
		tipologie_prodotti.se_periodicita,
		tipologie_prodotti.se_tipologia_rinnovo,
		tipologie_prodotti.se_dimensioni,
		tipologie_prodotti.se_volume,
		tipologie_prodotti.se_capacita,
		tipologie_prodotti.se_peso,
		tipologie_prodotti.se_imballo,
		tipologie_prodotti.se_prodotto,
		tipologie_prodotti.se_servizio,
		tipologie_prodotti.id_account_inserimento,
		tipologie_prodotti.id_account_aggiornamento,
		tipologie_prodotti_path( tipologie_prodotti.id ) AS __label__
	FROM tipologie_prodotti
;

-- | 090000055001

-- tipologie_progetti_view
CREATE OR REPLACE VIEW `tipologie_progetti_view` AS
	SELECT
		tipologie_progetti.id,
		tipologie_progetti.id_genitore,
		tipologie_progetti.ordine,
		tipologie_progetti.codice,
		tipologie_progetti.nome,
		tipologie_progetti.html_entity,
		tipologie_progetti.font_awesome,
		tipologie_progetti.se_produzione,
		tipologie_progetti.se_contratto,
		tipologie_progetti.se_pacchetto,
		tipologie_progetti.se_progetto,
		tipologie_progetti.se_consuntivo,
		tipologie_progetti.se_forfait,
		tipologie_progetti.se_didattica,
		tipologie_progetti.id_account_inserimento,
		tipologie_progetti.id_account_aggiornamento,
		tipologie_progetti_path( tipologie_progetti.id ) AS __label__
	FROM tipologie_progetti
;

-- | 090000055400

-- tipologie_pubblicazioni_view
CREATE OR REPLACE VIEW `tipologie_pubblicazioni_view` AS
	SELECT
		tipologie_pubblicazioni.id,
		tipologie_pubblicazioni.id_genitore,
		tipologie_pubblicazioni.ordine,
		tipologie_pubblicazioni.codice,
		tipologie_pubblicazioni.nome,
		tipologie_pubblicazioni.html_entity,
		tipologie_pubblicazioni.font_awesome,
		tipologie_pubblicazioni.se_bozza,
		tipologie_pubblicazioni.se_pubblicato,
		tipologie_pubblicazioni.se_evidenza,
		tipologie_pubblicazioni.se_anteprima,
		tipologie_pubblicazioni.id_account_inserimento,
		tipologie_pubblicazioni.id_account_aggiornamento,
		tipologie_pubblicazioni_path( tipologie_pubblicazioni.id ) AS __label__
	FROM tipologie_pubblicazioni
;

-- | 090000055701

-- tipologie_rinnovi_view
CREATE OR REPLACE VIEW `tipologie_rinnovi_view` AS
	SELECT
		tipologie_rinnovi.id,
		tipologie_rinnovi.id_genitore,
		tipologie_rinnovi.ordine,
		tipologie_rinnovi.codice,
		tipologie_rinnovi.nome,
		tipologie_rinnovi.html_entity,
		tipologie_rinnovi.font_awesome,
		tipologie_rinnovi.se_tesseramenti,
		tipologie_rinnovi.se_iscrizioni,
		tipologie_rinnovi.se_abbonamenti,
		tipologie_rinnovi.se_licenze,
		tipologie_rinnovi.se_contratti,
		tipologie_rinnovi.se_progetti,
		tipologie_rinnovi.id_account_inserimento,
		tipologie_rinnovi.id_account_aggiornamento,
		tipologie_rinnovi_path( tipologie_rinnovi.id ) AS __label__
	FROM tipologie_rinnovi
;

-- | 090000055801

-- tipologie_risorse_view
CREATE OR REPLACE VIEW `tipologie_risorse_view` AS
	SELECT
		tipologie_risorse.id,
		tipologie_risorse.id_genitore,
		tipologie_risorse.ordine,
		tipologie_risorse.codice,
		tipologie_risorse.nome,
		tipologie_risorse.html_entity,
		tipologie_risorse.font_awesome,
		tipologie_risorse.id_account_inserimento,
		tipologie_risorse.id_account_aggiornamento,
		tipologie_risorse_path( tipologie_risorse.id ) AS __label__
	FROM tipologie_risorse
;

-- | 090000055901

-- tipologie_sconti_view
CREATE OR REPLACE VIEW `tipologie_sconti_view` AS
	SELECT
		tipologie_sconti.id,
		tipologie_sconti.id_genitore,
		tipologie_sconti.ordine,
		tipologie_sconti.codice,
		tipologie_sconti.nome,
		tipologie_sconti.html_entity,
		tipologie_sconti.font_awesome,
		tipologie_sconti.id_account_inserimento,
		tipologie_sconti.id_account_aggiornamento,
		tipologie_sconti_path( tipologie_sconti.id ) AS __label__
	FROM tipologie_sconti
;

-- | 090000056001

-- tipologie_spedizioni_view
CREATE OR REPLACE VIEW `tipologie_spedizioni_view` AS
	SELECT
		tipologie_spedizioni.id,
		tipologie_spedizioni.id_genitore,
		tipologie_spedizioni.ordine,
		tipologie_spedizioni.codice,
		tipologie_spedizioni.nome,
		tipologie_spedizioni.html_entity,
		tipologie_spedizioni.font_awesome,
		tipologie_spedizioni_path( tipologie_spedizioni.id ) AS __label__
	FROM tipologie_spedizioni
;

-- | 090000056200

-- tipologie_telefoni_view
CREATE OR REPLACE VIEW `tipologie_telefoni_view` AS           --
	SELECT                                                    --
		tipologie_telefoni.id,                                --
		tipologie_telefoni.id_genitore,                       --
		tipologie_telefoni.ordine,                            --
		tipologie_telefoni.codice,                            --
		tipologie_telefoni.nome,                              --
		tipologie_telefoni.html_entity,                       --
		tipologie_telefoni.font_awesome,                      --
		tipologie_telefoni.id_account_inserimento,            --
		tipologie_telefoni.id_account_aggiornamento,          --
		tipologie_telefoni_path(                              --
            tipologie_telefoni.id ) AS __label__              -- etichetta per le tendine e le liste
	FROM tipologie_telefoni                                   --
;                                                             --

-- | 090000056601

-- tipologie_todo_view
CREATE OR REPLACE VIEW `tipologie_todo_view` AS
	SELECT
		tipologie_todo.id,
		tipologie_todo.id_genitore,
		tipologie_todo.ordine,
		tipologie_todo.codice,
		tipologie_todo.nome,
		tipologie_todo.html_entity,
		tipologie_todo.font_awesome,
		tipologie_todo.se_agenda,
		tipologie_todo.se_ticket,
		tipologie_todo.se_ordinaria,
		tipologie_todo.se_straordinaria,
		tipologie_todo.se_commerciale,
		tipologie_todo.se_produzione,
		tipologie_todo.se_amministrazione,
		tipologie_todo.se_risorse_umane,
		tipologie_todo.se_logistica,
		tipologie_todo.se_corsi,
		tipologie_todo.id_account_inserimento,
		tipologie_todo.id_account_aggiornamento,
		tipologie_todo_path( tipologie_todo.id ) AS __label__
	FROM tipologie_todo
;

-- | 090000056800

-- tipologie_url_view
CREATE OR REPLACE VIEW `tipologie_url_view` AS                --
	SELECT                                                    --
		tipologie_url.id,                                     --
		tipologie_url.id_genitore,                            --
		tipologie_url.ordine,                                 --
		tipologie_url.codice,                                 --
		tipologie_url.nome,                                   --
		tipologie_url.html_entity,                            --
		tipologie_url.font_awesome,                           --
		tipologie_url.id_account_inserimento,                 --
		tipologie_url.id_account_aggiornamento,               --
		tipologie_url_path( tipologie_url.id ) AS __label__   -- etichetta per le tendine e le liste
	FROM tipologie_url                                        --
;                                                             --

-- | 090000056850

-- tipologie_vani_view
CREATE OR REPLACE VIEW `tipologie_vani_view` AS                --
	SELECT                                                    --
		tipologie_vani.id,                                     --
		tipologie_vani.id_genitore,                            --
		tipologie_vani.ordine,                                 --
		tipologie_vani.codice,                                 --
		tipologie_vani.nome,                                   --
		tipologie_vani.html_entity,                            --
		tipologie_vani.font_awesome,                           --
		tipologie_vani.id_account_inserimento,                 --
		tipologie_vani.id_account_aggiornamento,               --
		tipologie_vani_path( tipologie_vani.id ) AS __label__   -- etichetta per le tendine e le liste
	FROM tipologie_vani                                        --
;                                                             --

-- | 090000056900

-- tipologie_veicoli_view
CREATE OR REPLACE VIEW `tipologie_veicoli_view` AS                --
	SELECT                                                    --
		tipologie_veicoli.id,                                     --
		tipologie_veicoli.id_genitore,                            --
		tipologie_veicoli.ordine,                                 --
		tipologie_veicoli.codice,                                 --
		tipologie_veicoli.nome,                                   --
		tipologie_veicoli.html_entity,                            --
		tipologie_veicoli.font_awesome,                           --
		tipologie_veicoli.id_account_inserimento,                 --
		tipologie_veicoli.id_account_aggiornamento,               --
		tipologie_veicoli_path( tipologie_veicoli.id ) AS __label__   -- etichetta per le tendine e le liste
	FROM tipologie_veicoli                                        --
;                                                             --

-- | 090000056951

-- tipologie_zone_view
CREATE OR REPLACE VIEW `tipologie_zone_view` AS
	SELECT
		tipologie_zone.id,
		tipologie_zone.id_genitore,
		tipologie_zone.ordine,
		tipologie_zone.codice,
		tipologie_zone.nome,
		tipologie_zone.html_entity,
		tipologie_zone.font_awesome,
		tipologie_zone.se_ecommerce,
		tipologie_zone.se_commerciale,
		tipologie_zone.se_immobiliare,
		tipologie_zone.id_account_inserimento,
		tipologie_zone.id_account_aggiornamento,
		tipologie_zone_path( tipologie_zone.id ) AS __label__
	FROM tipologie_zone
;

-- | 090000060101

-- todo_matricole_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW todo_matricole_view AS
	SELECT
		todo_matricole.id,
		todo_matricole.ordine,
		todo_matricole.id_todo,
		todo.nome AS todo,
		todo_matricole.id_matricola,
		matricole.matricola AS matricola,
		todo_matricole.id_ruolo,
		ruoli_matricole_path( todo_matricole.id_ruolo ) AS ruolo,
		todo_matricole.note,
		todo_matricole.id_account_inserimento,
		todo_matricole.id_account_aggiornamento,
 		concat_ws(
			' ',
			todo.nome,
			matricole.matricola,
			ruoli_matricole_path( todo_matricole.id_ruolo )
		) AS __label__
	FROM todo_matricole
		LEFT JOIN todo ON todo.id = todo_matricole.id_todo
		LEFT JOIN matricole ON matricole.id = todo_matricole.id_matricola
;

-- | 090000062000

-- udm_view
-- tipologia: tabella assistita
CREATE OR REPLACE VIEW udm_view AS
	SELECT
		udm.id,
		coalesce( udm.id_base, udm.id ) AS id_base,
		udm.nome,
		udm.sigla,
		coalesce( udm.conversione, 1 ) AS conversione,
		udm.se_lunghezza,
		udm.se_volume,
		udm.se_peso,
		udm.se_tempo,
		udm.se_quantita,
		udm.se_area,
		udm.url_riferimento,
		udm.note,
		udm.id_account_inserimento,
		udm.id_account_aggiornamento,
		udm.sigla AS __label__
	FROM udm
;

-- | 090000062600

-- url_view
-- tipologia: tabella gestita
CREATE OR REPLACE VIEW `url_view` AS
	SELECT
		url.id,
		url.id_tipologia,
		tipologie_url.nome AS tipologia,
		url.ordine,
		url.nome,
		url.id_anagrafica,
		coalesce( a1.denominazione , concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		url.id_organizzazione,
		organizzazioni.nome AS organizzazione,
		url.url,
		url.note,
		url.id_account_inserimento,
		url.id_account_aggiornamento,
		concat_ws(
			' ',
			url.url,
			tipologie_url.nome,
			coalesce(
				a1.denominazione,
				concat(
					a1.cognome,
					' ',
					a1.nome
				),
				organizzazioni.nome
			)
		) AS __label__
	FROM url
		LEFT JOIN tipologie_url ON tipologie_url.id = url.id_tipologia
		LEFT JOIN anagrafica AS a1 ON a1.id = url.id_anagrafica
		LEFT JOIN organizzazioni ON organizzazioni.id = url.id_organizzazione
;

-- | 090000062901

-- valutazioni_view
-- tipologia: tabella gestita
-- verifica: 2022-04-28 Chiara GDL
CREATE OR REPLACE VIEW `valutazioni_view` AS
	SELECT
		valutazioni.id,
		valutazioni.id_immobile,
		concat_ws(
			' ',
			tipologie_immobili.nome,
			concat( 'scala ', immobili.scala ),
			concat( 'piano ', immobili.piano ),
			concat( 'int. ', immobili.interno ),
			tipologie_edifici.nome,
			edifici.nome,
			tipologie_indirizzi.nome,
			indirizzi.indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS immobile,
		valutazioni.id_matricola,
		matricole.matricola AS matricola,
		valutazioni.id_anagrafica,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS anagrafica,
		valutazioni.id_valutatore,
		coalesce( a2.denominazione, concat( a2.cognome, ' ', a2.nome ), '' ) AS valutatore,
		valutazioni.id_condizione,
		condizioni.nome AS condizione,
		valutazioni.id_disponibilita,
		disponibilita.nome AS disponibilita,
		valutazioni.id_classe_energetica,
		classi_energetiche.nome AS classe_energetica,
		valutazioni.id_valuta,
		valute.iso4217 AS valuta,
		valutazioni.importo,
		valutazioni.mq_commerciali,
		valutazioni.mq_calpestabili,
		valutazioni.note,
		valutazioni.timestamp_valutazione,
		valutazioni.id_account_proprietario,
		valutazioni.id_gruppo_proprietario,
		valutazioni.id_diritto_proprietario,
		valutazioni.id_diritto_gruppo,
		valutazioni.id_diritto_altri,
		valutazioni.id_account_inserimento,
		valutazioni.id_account_aggiornamento,
		concat_ws(
			' ',
			'valutazione',
			coalesce(
				nullif( concat_ws(
					' ',
					tipologie_immobili.nome,
					concat( 'scala ', immobili.scala ),
					concat( 'piano ', immobili.piano ),
					concat( 'int. ', immobili.interno ),
					tipologie_edifici.nome,
					edifici.nome,
					tipologie_indirizzi.nome,
					indirizzi.indirizzo,
					indirizzi.civico,
					indirizzi.cap,
					indirizzi.localita,
					comuni.nome,
					provincie.sigla
				), '' ),
				matricole.matricola,
				nullif( coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ) ), '' )
			),
			from_unixtime( valutazioni.timestamp_valutazione, '%Y-%m-%d' )
		) AS __label__
	FROM valutazioni
		LEFT JOIN immobili ON immobili.id = valutazioni.id_immobile
		LEFT JOIN tipologie_immobili ON tipologie_immobili.id = immobili.id_tipologia
		LEFT JOIN edifici ON edifici.id = immobili.id_edificio
		LEFT JOIN tipologie_edifici ON tipologie_edifici.id = edifici.id_tipologia
		LEFT JOIN indirizzi ON indirizzi.id = edifici.id_indirizzo
		LEFT JOIN tipologie_indirizzi ON tipologie_indirizzi.id = indirizzi.id_tipologia
		LEFT JOIN comuni ON comuni.id = indirizzi.id_comune
		LEFT JOIN provincie ON provincie.id = comuni.id_provincia
		LEFT JOIN matricole ON matricole.id = valutazioni.id_matricola
		LEFT JOIN anagrafica AS a1 ON a1.id = valutazioni.id_anagrafica
		LEFT JOIN anagrafica AS a2 ON a2.id = valutazioni.id_valutatore
		LEFT JOIN condizioni ON condizioni.id = valutazioni.id_condizione
		LEFT JOIN disponibilita ON disponibilita.id = valutazioni.id_disponibilita
		LEFT JOIN classi_energetiche ON classi_energetiche.id = valutazioni.id_classe_energetica
		LEFT JOIN valute ON valute.id = valutazioni.id_valuta
;

-- | 090000062926

-- valutazioni_caratteristiche_view
CREATE OR REPLACE VIEW `valutazioni_caratteristiche_view` AS
	SELECT
		valutazioni_caratteristiche.id,
		valutazioni_caratteristiche.ordine,
		valutazioni_caratteristiche.id_valutazione,
		valutazioni_caratteristiche.id_caratteristica,
		valutazioni_caratteristiche.id_lingua,
		caratteristiche.nome AS caratteristica,
		valutazioni_caratteristiche.valore,
		valutazioni_caratteristiche.note,
		valutazioni_caratteristiche.se_assente,
		valutazioni_caratteristiche.id_account_inserimento,
		valutazioni_caratteristiche.id_account_aggiornamento,
		concat(
			valutazioni_caratteristiche.id_valutazione,
			' / ',
			caratteristiche.nome
		) AS __label__
	FROM valutazioni_caratteristiche
		LEFT JOIN caratteristiche ON caratteristiche.id = valutazioni_caratteristiche.id_caratteristica
;

-- | 090000062951

-- valutazioni_certificazioni_view
-- tipologia: tabella gestita
-- verifica: 2022-05-23 Chiara GDL
CREATE OR REPLACE VIEW `valutazioni_certificazioni_view` AS
	SELECT
		valutazioni_certificazioni.id,
		valutazioni_certificazioni.ordine,
		valutazioni_certificazioni.id_valutazione,
		valutazioni_certificazioni.id_certificazione,
		certificazioni.nome AS certificazione,
		valutazioni_certificazioni.id_emittente,
		coalesce( emittente.denominazione , concat( emittente.cognome, ' ', emittente.nome ), '' ) AS emittente,
		valutazioni_certificazioni.nome,
		valutazioni_certificazioni.codice,
		valutazioni_certificazioni.data_emissione,
		valutazioni_certificazioni.data_scadenza,
		valutazioni_certificazioni.note,
		from_unixtime( valutazioni_certificazioni.timestamp_inserimento, '%Y-%m-%d %H:%i' ) AS data_ora_inserimento,
		concat(
			'valutazione ', valutazioni_certificazioni.id_valutazione,
			' / ',
			concat_ws( ' - ', certificazioni.nome, valutazioni_certificazioni.codice )
		) AS __label__
	FROM valutazioni_certificazioni
		LEFT JOIN anagrafica AS emittente ON emittente.id = valutazioni_certificazioni.id_emittente
		LEFT JOIN certificazioni ON certificazioni.id = valutazioni_certificazioni.id_certificazione
;

-- | 090000063000

-- valute_view
CREATE OR REPLACE VIEW `valute_view` AS
	SELECT
		valute.id,
		valute.nome,
		valute.iso4217,
		valute.decimali,
		valute.html_entity,
		valute.utf8,
		valute.iso4217 AS __label__
	FROM valute
;

-- | 090000063201

-- vani
-- tipologia: tabella gestita
-- verifica: 2026-10-16 punto 6, riga 81
CREATE OR REPLACE VIEW vani_view AS
	SELECT
		vani.id,
		vani.id_tipologia,
		tipologie_vani.nome AS tipologia,
		vani.codice,
		vani.nome,
		vani.id_immobile,
		concat_ws(
			' ',
			tipologie_immobili.nome,
			immobili.codice,
			immobili.nome,
			coalesce( concat( 'scala ', immobili.scala ), '' ),
			coalesce( concat( 'piano ', immobili.piano ), '' ),
			coalesce( concat( 'int. ', immobili.interno ), '' ),
			edifici.nome
		) AS immobile,
		vani.superficie,
		vani.id_account_proprietario,
		vani.id_gruppo_proprietario,
		vani.id_diritto_proprietario,
		vani.id_diritto_gruppo,
		vani.id_diritto_altri,
		vani.id_account_inserimento,
		vani.id_account_aggiornamento,
		concat_ws(
			' ',
			tipologie_vani.nome,
			vani.nome,
			'/',
			tipologie_immobili.nome,
			immobili.codice,
			immobili.nome,
			edifici.nome
		) AS __label__
	FROM vani
		LEFT JOIN tipologie_vani ON tipologie_vani.id = vani.id_tipologia
		LEFT JOIN immobili ON immobili.id = vani.id_immobile
		LEFT JOIN tipologie_immobili ON tipologie_immobili.id = immobili.id_tipologia
		LEFT JOIN edifici ON edifici.id = immobili.id_edificio
;

-- | 090000063211

-- vani_anagrafica_view
CREATE OR REPLACE VIEW `vani_anagrafica_view` AS
	SELECT
		vani_anagrafica.id,
		vani_anagrafica.ordine,
		vani_anagrafica.id_vano,
		vani_anagrafica.id_anagrafica,
		coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ) AS anagrafica,
		vani_anagrafica.id_ruolo,
		ruoli_anagrafica.nome AS ruolo,
		vani_anagrafica.note,
		vani_anagrafica.id_account_inserimento,
		vani_anagrafica.id_account_aggiornamento,
		concat_ws(
			' / ',
			vani_anagrafica.id_vano,
			coalesce( anagrafica.denominazione, concat( anagrafica.cognome, ' ', anagrafica.nome ), '' ),
			ruoli_anagrafica.nome
		) AS __label__
	FROM vani_anagrafica
		LEFT JOIN anagrafica ON anagrafica.id = vani_anagrafica.id_anagrafica
		LEFT JOIN ruoli_anagrafica ON ruoli_anagrafica.id = vani_anagrafica.id_ruolo
;

-- | 090000063251

-- vani_caratteristiche_view
CREATE OR REPLACE VIEW `vani_caratteristiche_view` AS
	SELECT
		vani_caratteristiche.id,
		vani_caratteristiche.ordine,
		vani_caratteristiche.id_vano,
		vani_caratteristiche.id_caratteristica,
		vani_caratteristiche.id_lingua,
		caratteristiche.nome AS caratteristica,
		vani_caratteristiche.valore,
		vani_caratteristiche.note,
		vani_caratteristiche.se_assente,
		vani_caratteristiche.id_account_inserimento,
		vani_caratteristiche.id_account_aggiornamento,
		concat(
			vani_caratteristiche.id_vano,
			' / ',
			caratteristiche.nome
		) AS __label__
	FROM vani_caratteristiche
		LEFT JOIN caratteristiche ON caratteristiche.id = vani_caratteristiche.id_caratteristica
;

-- | 090000063500

-- taglie_view
-- tipologia: tabella assistita
CREATE OR REPLACE VIEW `taglie_view` AS
	SELECT
		taglie.id,
		taglie.nome,
		taglie.id_tipologia_prodotti,
		tipologie_prodotti.nome AS tipologia,
		taglie.sesso,
		taglie.taglia_internazionale,
		taglie.taglia_it,
		taglie.taglia_eu,
		taglie.taglia_fr,
		taglie.taglia_uk,
		taglie.taglia_us,
		taglie.misura_min,
		taglie.misura_max,
		taglie.id_account_inserimento,
		taglie.id_account_aggiornamento,
		taglie.nome AS __label__
	FROM taglie
		LEFT JOIN tipologie_prodotti ON tipologie_prodotti.id = taglie.id_tipologia_prodotti
;

-- | 090000063600

-- periodicita_view
--
-- la TABELLA periodicita era gia' in queste patch, la VISTA no, e il framework la usa in otto
-- macro diverse ( articoli, contratti, pianificazioni, corsi, tesseramenti, abbonamenti, progetti ),
-- tre delle quali ordinano per giorni. Aggiunta l'08/09/2026.
CREATE OR REPLACE VIEW `periodicita_view` AS
	SELECT
		periodicita.id,
		periodicita.nome,
		periodicita.giorni,
		periodicita.nome AS __label__
	FROM periodicita
;
-- | 090000064000

-- veicoli_view
-- vista virtuale: i veicoli sono gli asset la cui tipologia sta in un ramo con se_veicoli sulla radice ( canone, riga
-- 236 ); il modulo VE000.veicoli legge da qui e scrive su asset. Non espone hostname e ip_address, che sono degli
-- asset informatici
CREATE OR REPLACE VIEW `veicoli_view` AS
	SELECT
		asset.id,
		asset.id_genitore,
		asset.id_tipologia,
		tipologie_asset_path( asset.id_tipologia ) AS tipologia,
		asset.codice,
		asset.nome,
		asset.id_condizione,
		condizioni.nome AS condizione,
		asset.id_produttore,
		coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ), '' ) AS produttore,
		asset.modello,
		asset.targa,
		asset.cespite,
		asset.note,
		asset.data_archiviazione,
		asset.note_archiviazione,
		asset.id_account_inserimento,
		asset.timestamp_inserimento,
		asset.id_account_aggiornamento,
		asset.timestamp_aggiornamento,
		concat_ws(
			' - ',
			coalesce( a1.denominazione, concat( a1.cognome, ' ', a1.nome ) ),
			asset.nome,
			asset.modello,
			asset.targa
		) AS __label__
	FROM asset
		INNER JOIN tipologie_asset AS radici ON radici.id = tipologie_asset_path_find_ancestor( asset.id_tipologia )
		LEFT JOIN condizioni ON condizioni.id = asset.id_condizione
		LEFT JOIN anagrafica AS a1 ON a1.id = asset.id_produttore
	WHERE radici.se_veicoli = 1
;

-- | 090000065000

-- video_view
CREATE OR REPLACE VIEW `video_view` AS
	SELECT
		video.id,
		video.ordine,
		video.nome,
		video.id_anagrafica,
		video.id_annuncio,
		video.id_prodotto,
		video.id_articolo,
		video.id_lingua,
		lingue.nome AS lingua,
		video.id_indirizzo,
		video.id_progetto,
		video.id_immobile,
		video.id_vano,
		video.id_pagina,
		video.id_file,
		video.id_categoria_prodotti,
		video.id_marchio,
		video.id_categoria_marchi,
		video.id_risorsa,
		video.id_categoria_risorse,
		video.id_notizia,
		video.id_categoria_notizie,
		video.id_categoria_annunci,
		video.id_categoria_progetti,
		video.id_edificio,
		video.id_valutazione,
		video.id_audio,
		video.id_immagine,
		video.id_ruolo,
		ruoli_video.nome AS ruolo,
		video.path,
		video.embed,
		video.codice_embed,
		video.embed_custom,
		video.target,
		video.orientamento,
		video.ratio,
		video.note,
		video.id_account_inserimento,
		video.id_account_aggiornamento,
		concat(
			ruoli_video.nome,
			' # ',
			video.ordine,
			' / ',
			video.nome
		) AS __label__
	FROM video
		LEFT JOIN lingue ON lingue.id = video.id_lingua
		LEFT JOIN ruoli_video ON ruoli_video.id = video.id_ruolo
;

-- | 090000100001

-- zone_view
-- tipologia: tabella assistita
CREATE OR REPLACE VIEW zone_view AS
	SELECT
		zone.id,
		zone.id_genitore,
		zone.id_tipologia,
		tipologie_zone.nome AS tipologia,
		tipologie_zone.se_ecommerce,
		tipologie_zone.se_commerciale,
		tipologie_zone.se_immobiliare,
		zone.codice,
		zone.nome,
		zone.note,
		zone.id_account_inserimento,
		zone.id_account_aggiornamento,
		zone_path( zone.id ) AS __label__
	FROM zone
		LEFT JOIN tipologie_zone ON tipologie_zone.id = zone.id_tipologia
;

-- | 090000100101

-- zone_cap_view
-- tipologia: tabella gestita
-- verifica: 2022-06-16 13:16 Chiara GDL
CREATE OR REPLACE VIEW zone_cap_view AS
	SELECT
		zone_cap.id,
		zone_cap.ordine,
		zone_cap.id_zona,
		zone_path( zone_cap.id_zona ) AS zona,
		zone_cap.cap,
		zone_cap.id_account_inserimento,
		zone_cap.id_account_aggiornamento,
		concat( zone_cap.cap, ' - ', zone_path( zone_cap.id_zona ) ) AS __label__
	FROM zone_cap
;

-- | 090000100201

-- zone_indirizzi_view
-- tipologia: tabella gestita
-- verifica: 2022-06-16 13:16 Chiara GDL
CREATE OR REPLACE VIEW zone_indirizzi_view AS
	SELECT
		zone_indirizzi.id,
		zone_indirizzi.ordine,
		zone_indirizzi.id_zona,
		zone_path( zone_indirizzi.id_zona ) AS zona,
		zone_indirizzi.id_indirizzo,
		concat_ws(
			' ',
			tipologie_indirizzi.nome,
			indirizzi.indirizzo,
			indirizzi.civico,
			indirizzi.cap,
			indirizzi.localita,
			comuni.nome,
			provincie.sigla
		) AS indirizzo,
		zone_indirizzi.id_account_inserimento,
		zone_indirizzi.id_account_aggiornamento,
		concat_ws(
			' - ',
			concat_ws(
				' ',
				tipologie_indirizzi.nome,
				indirizzi.indirizzo,
				indirizzi.civico,
				indirizzi.cap,
				indirizzi.localita,
				comuni.nome,
				provincie.sigla
			),
			zone_path( zone_indirizzi.id_zona )
		) AS __label__
	FROM zone_indirizzi
		LEFT JOIN indirizzi ON indirizzi.id = zone_indirizzi.id_indirizzo
		LEFT JOIN tipologie_indirizzi ON tipologie_indirizzi.id = indirizzi.id_tipologia
		LEFT JOIN comuni ON comuni.id = indirizzi.id_comune
		LEFT JOIN provincie ON provincie.id = comuni.id_provincia
;

-- | 090000100301

-- zone_provincie_view
-- tipologia: tabella gestita
-- verifica: 2026-11-12 punto 7b
CREATE OR REPLACE VIEW zone_provincie_view AS
	SELECT
		zone_provincie.id,
		zone_provincie.ordine,
		zone_provincie.id_zona,
		zone_path( zone_provincie.id_zona ) AS zona,
		zone_provincie.id_provincia,
		provincie.nome AS provincia,
		zone_provincie.id_account_inserimento,
		zone_provincie.id_account_aggiornamento,
		concat( provincie.nome, ' - ', zone_path( zone_provincie.id_zona ) ) AS __label__
	FROM zone_provincie
		LEFT JOIN provincie ON provincie.id = zone_provincie.id_provincia
;

-- | 090000100401

-- zone_stati_view
-- tipologia: tabella gestita
-- verifica: 2022-06-16 13:16 Chiara GDL
CREATE OR REPLACE VIEW zone_stati_view AS
	SELECT
		zone_stati.id,
		zone_stati.ordine,
		zone_stati.id_zona,
		zone_path( zone_stati.id_zona ) AS zona,
		zone_stati.id_stato,
		stati.nome AS stato,
		zone_stati.id_account_inserimento,
		zone_stati.id_account_aggiornamento,
		concat( stati.nome, ' - ', zone_path( zone_stati.id_zona ) ) AS __label__
	FROM zone_stati
		LEFT JOIN stati ON stati.id = zone_stati.id_stato
;

-- | 090000999000

-- test_view
CREATE OR REPLACE VIEW `test_view` AS
	SELECT
		test.id,
		test.codice,
		test.nome,
		test.id_account_inserimento,
		test.id_account_aggiornamento,
		concat_ws( ' ', test.codice, test.nome ) AS __label__
	FROM test
;

-- | 090000999200

-- __report_evasione_ordini__
-- Stato di avanzamento delle consegne, un DDT per riga: data, cliente e stato ricavato
-- dall'ultima attivita' collegata al documento. Grana: il documento.
-- NB: esiste anche __report_evasione_righe_ordini__, che risponde a una domanda diversa
-- ( di questo ordine cosa manca ) con grana di riga. I due nomi si somigliano perche' fino
-- al 2026-09-01 erano lo stesso nome su database diversi, con due definizioni incompatibili.
CREATE OR REPLACE VIEW `__report_evasione_ordini__` AS with a as (select `attivita`.`id_documento` AS `id_documento`,`attivita`.`id_tipologia` AS `id_tipologia`,row_number() over ( partition by `attivita`.`id_documento` order by `attivita`.`data_attivita` desc) AS `rank` from `attivita`)select `documenti`.`data` AS `data`,`anagrafica`.`codice` AS `codice`,concat_ws(' ',`anagrafica`.`nome`,`anagrafica`.`cognome`,`anagrafica`.`denominazione`) AS `cliente`,coalesce(`tipologie_attivita`.`nome`,'ancora da iniziare') AS `stato` from (((`documenti` join `anagrafica` on(`anagrafica`.`id` = `documenti`.`id_destinatario`)) left join `a` on(`a`.`id_documento` = `documenti`.`id` and `a`.`rank` = 1)) left join `tipologie_attivita` on(`tipologie_attivita`.`id` = `a`.`id_tipologia`)) where `documenti`.`id_tipologia` = 4 group by `documenti`.`id`
;

-- | 090000999201

-- __report_evasione_righe_ordini__
-- Evasione riga per riga: quanto e' stato ordinato, quanto evaso, quanto resta, con l'unita'
-- di misura. Grana: la riga d'ordine.
CREATE OR REPLACE VIEW `__report_evasione_righe_ordini__` AS select `ordine`.`id_documento` AS `id_documento`,`ordine`.`id_ordine` AS `id_ordine`,`ordine`.`codice_prodotto` AS `codice_prodotto`,`ordine`.`prodotto` AS `prodotto`,sum(`ordine`.`quantita_ordinata` / `udm`.`conversione`) AS `quantita_ordinata`,sum(`ordine`.`quantita_evasa` / `udm`.`conversione`) AS `quantita_evasa`,sum(`ordine`.`quantita_ordinata` / `udm`.`conversione`) - sum(`ordine`.`quantita_evasa` / `udm`.`conversione`) AS `quantita_da_evadere`,`udm`.`sigla` AS `udm` from ((select `relazioni_documenti`.`id_documento` AS `id_documento`,`documenti`.`id` AS `id_ordine`,coalesce(`documenti_articoli`.`id_prodotto`,`articoli`.`id_prodotto`) AS `codice_prodotto`,`prodotti`.`nome` AS `prodotto`,`documenti_articoli`.`id_articolo` AS `codice_articolo`,coalesce(`documenti_articoli`.`quantita` * `udm`.`conversione`,0) AS `quantita_ordinata`,0 AS `quantita_evasa`,`udm_base`.`sigla` AS `udm_base`,`udm`.`id` AS `id_udm` from (((((((`documenti` left join `relazioni_documenti` on(`relazioni_documenti`.`id_documento_collegato` = `documenti`.`id`)) left join `tipologie_documenti` on(`tipologie_documenti`.`id` = `documenti`.`id_tipologia`)) left join `documenti_articoli` on(`documenti_articoli`.`id_documento` = `documenti`.`id`)) left join `articoli` on(`articoli`.`id` = `documenti_articoli`.`id_articolo`)) left join `prodotti` on(`prodotti`.`id` = coalesce(`documenti_articoli`.`id_prodotto`,`articoli`.`id_prodotto`))) left join `udm` on(`udm`.`id` = `documenti_articoli`.`id_udm`)) left join `udm` `udm_base` on(`udm_base`.`id` = `udm`.`id_base`)) where `tipologie_documenti`.`se_ordine` is not null having `codice_prodotto` is not null union select `relazioni_documenti`.`id_documento` AS `id_documento`,`relazioni_documenti`.`id_documento_collegato` AS `id_ordine`,coalesce(`documenti_articoli`.`id_prodotto`,`articoli`.`id_prodotto`) AS `codice_prodotto`,`prodotti`.`nome` AS `prodotto`,`documenti_articoli`.`id_articolo` AS `codice_articolo`,0 AS `quantita_ordinata`,coalesce(`articoli`.`peso` * `udm`.`conversione` * `documenti_articoli`.`quantita`,0) AS `quantita_evasa`,`udm_base`.`sigla` AS `udm_base`,`udm`.`id` AS `id_udm` from (((((((`documenti` join `relazioni_documenti` on(`relazioni_documenti`.`id_documento` = `documenti`.`id`)) left join `tipologie_documenti` on(`tipologie_documenti`.`id` = `documenti`.`id_tipologia`)) left join `documenti_articoli` on(`documenti_articoli`.`id_documento` = `documenti`.`id`)) left join `articoli` on(`articoli`.`id` = `documenti_articoli`.`id_articolo`)) left join `prodotti` on(`prodotti`.`id` = coalesce(`documenti_articoli`.`id_prodotto`,`articoli`.`id_prodotto`))) left join `udm` on(`udm`.`id` = `articoli`.`id_udm_peso`)) left join `udm` `udm_base` on(`udm_base`.`id` = `udm`.`id_base`)) where `tipologie_documenti`.`se_trasporto` is not null having `codice_prodotto` is not null) `ordine` left join `udm` on(`udm`.`id` = (select coalesce(max(`documenti_articoli`.`id_udm`),max(`articoli`.`id_udm_peso`)) from (`documenti_articoli` left join `articoli` on(`articoli`.`id` = `ordine`.`codice_articolo`)) where `documenti_articoli`.`id_documento` in (`ordine`.`id_documento`,`ordine`.`id_ordine`) and (`documenti_articoli`.`id_prodotto` = `ordine`.`codice_prodotto` or `articoli`.`id` = `ordine`.`codice_articolo`)))) group by `ordine`.`id_documento`,`ordine`.`id_ordine`,`ordine`.`codice_prodotto`,`ordine`.`prodotto`,`udm`.`conversione`,`udm`.`sigla`
;

-- | 090000999210

-- todo_view
-- Le sei colonne che vengono da `istruzioni` ( id_documento .. istruzione ) erano il motivo per
-- cui questa vista aveva 40 colonne su connor e 34 altrove: vedi 2026090105.
CREATE OR REPLACE VIEW `todo_view` AS select `todo`.`id` AS `id`,`todo`.`id_tipologia` AS `id_tipologia`,`tipologie_todo`.`nome` AS `tipologia`,`tipologie_todo`.`se_agenda` AS `se_agenda`,`todo`.`codice` AS `codice`,`todo`.`nome` AS `nome`,`todo`.`id_anagrafica` AS `id_anagrafica`,coalesce(`a1`.`denominazione`,concat(`a1`.`cognome`,' ',`a1`.`nome`),'') AS `anagrafica`,`todo`.`id_cliente` AS `id_cliente`,coalesce(`a2`.`denominazione`,concat(`a2`.`cognome`,' ',`a2`.`nome`),'') AS `cliente`,`todo`.`id_contatto` AS `id_contatto`,`todo`.`id_indirizzo` AS `id_indirizzo`,concat_ws(' ',`indirizzi`.`indirizzo`,`indirizzi`.`civico`,`indirizzi`.`cap`,`indirizzi`.`localita`,`comuni`.`nome`,`provincie`.`sigla`) AS `indirizzo`,`todo`.`id_luogo` AS `id_luogo`,`luoghi_path`(`todo`.`id_luogo`) AS `luogo`,`todo`.`id_progetto` AS `id_progetto`,`progetti`.`nome` AS `progetto`,group_concat(distinct if(`d`.`id`,`categorie_progetti_path`(`d`.`id`),NULL) separator ' | ') AS `discipline`,`todo`.`id_pianificazione` AS `id_pianificazione`,`todo`.`id_immobile` AS `id_immobile`,`todo`.`id_documento` AS `id_documento`,concat(`tipologie_documenti`.`sigla`,' ',concat_ws('/',`documenti`.`numero`,`documenti`.`sezionale`),' del ',`documenti`.`data`) AS `documento`,`todo`.`id_documenti_articoli` AS `id_documenti_articoli`,if(`documenti_articoli`.`id` is null,NULL,concat_ws(' / ',coalesce(`documenti_articoli`.`data`,`documenti_righe`.`data`),`tipologie_documenti_articoli`.`sigla`,concat(`documenti_articoli`.`quantita`,' x ',coalesce(`articoli`.`codice`,`documenti_articoli`.`id_articolo`)))) AS `documenti_articoli`,`todo`.`id_istruzione` AS `id_istruzione`,concat(`istruzioni`.`id_tipologia`,coalesce(`istruzioni`.`id_prodotto`,`istruzioni`.`id_articolo`),`istruzioni`.`nome`) AS `istruzione`,`todo`.`timestamp_apertura` AS `timestamp_apertura`,`todo`.`data_scadenza` AS `data_scadenza`,`todo`.`ora_scadenza` AS `ora_scadenza`,`todo`.`data_programmazione` AS `data_programmazione`,`todo`.`ora_inizio_programmazione` AS `ora_inizio_programmazione`,`todo`.`ora_fine_programmazione` AS `ora_fine_programmazione`,`todo`.`anno_programmazione` AS `anno_programmazione`,`todo`.`settimana_programmazione` AS `settimana_programmazione`,`todo`.`ore_programmazione` AS `ore_programmazione`,`todo`.`data_chiusura` AS `data_chiusura`,`todo`.`data_archiviazione` AS `data_archiviazione`,`todo`.`id_account_proprietario` AS `id_account_proprietario`,`todo`.`id_gruppo_proprietario` AS `id_gruppo_proprietario`,`todo`.`id_diritto_proprietario` AS `id_diritto_proprietario`,`todo`.`id_diritto_gruppo` AS `id_diritto_gruppo`,`todo`.`id_diritto_altri` AS `id_diritto_altri`,`todo`.`id_account_inserimento` AS `id_account_inserimento`,`todo`.`timestamp_inserimento` AS `timestamp_inserimento`,`todo`.`id_account_aggiornamento` AS `id_account_aggiornamento`,`todo`.`timestamp_aggiornamento` AS `timestamp_aggiornamento`,concat(coalesce(`todo`.`nome`,`tipologie_todo`.`nome`),coalesce(concat(' per ',coalesce(`a2`.`denominazione`,concat(`a2`.`cognome`,' ',`a2`.`nome`))),''),coalesce(concat(' su ',coalesce(`progetti`.`codice`,`todo`.`id_progetto`),' ',`progetti`.`nome`),'')) AS `__label__` from ((((((((((((((((`todo` left join `anagrafica` `a1` on(`a1`.`id` = `todo`.`id_anagrafica`)) left join `anagrafica` `a2` on(`a2`.`id` = `todo`.`id_cliente`)) left join `indirizzi` on(`indirizzi`.`id` = `todo`.`id_indirizzo`)) left join `comuni` on(`comuni`.`id` = `indirizzi`.`id_comune`)) left join `provincie` on(`provincie`.`id` = `comuni`.`id_provincia`)) left join `tipologie_todo` on(`tipologie_todo`.`id` = `todo`.`id_tipologia`)) left join `progetti` on(`progetti`.`id` = `todo`.`id_progetto`)) left join `progetti_categorie` on(`progetti_categorie`.`id_progetto` = `progetti`.`id`)) left join `categorie_progetti` `d` on(`d`.`id` = `progetti_categorie`.`id_categoria` and `d`.`se_disciplina` = 1)) left join `documenti` on(`documenti`.`id` = `todo`.`id_documento`)) left join `tipologie_documenti` on(`tipologie_documenti`.`id` = `documenti`.`id_tipologia`)) left join `documenti_articoli` on(`documenti_articoli`.`id` = `todo`.`id_documenti_articoli`)) left join `documenti` `documenti_righe` on(`documenti_righe`.`id` = `documenti_articoli`.`id_documento`)) left join `tipologie_documenti` `tipologie_documenti_articoli` on(`tipologie_documenti_articoli`.`id` = coalesce(`documenti_articoli`.`id_tipologia_documento`,`documenti_righe`.`id_tipologia`))) left join `istruzioni` on(`istruzioni`.`id` = `todo`.`id_istruzione`)) left join `articoli` on(`articoli`.`id` = `documenti_articoli`.`id_articolo`)) group by `todo`.`id`
;

-- | FINE FILE
