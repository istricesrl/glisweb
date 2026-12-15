-- 2026-12-15 — __patch_statiche_forma__: collation del parametro, e un errore ferma la patch
--
-- Diagnosi di utensilerialughese del 15/12/2026, ordine del capitano WEB03 ( posta 20261215-100039-t1p4 ): la procedura
-- confrontava il parametro tabella, che prende la collation del database ( utf8_unicode_ci su molti deploy ), con
-- information_schema.tables.table_name, che e' utf8_general_ci. Ne usciva l'errore 1267 ( illegal mix of collations ),
-- il CONTINUE HANDLER lo inghiottiva, il corpo veniva saltato e mysqlPatchApply() segnava la patch OK senza che avesse
-- fatto niente. Sui database utf8_general_ci il problema non c'era. Stessa cura della 202611241700: COLLATE esplicito
-- sul parametro.
--
-- Cosa fa: ridefinisce la procedura ( la stessa correzione e' fatta nelle sei patch che la creano ) col controllo di
-- esistenza fuori dall'handler e un SIGNAL su ogni errore che non sia il "gia' fatto" ( 1060, 1061 ), quindi una patch
-- che non riesce non risulta piu' OK; poi rilancia tutte le istruzioni passate dalla procedura nelle patch 202610041206,
-- 202611041301, 202611121287-291, 202611121301-306, 202611121401 e 202612141300, nello stesso ordine, con ADD COLUMN e
-- ADD KEY in IF NOT EXISTS e DROP INDEX in IF EXISTS; in fondo ripopola offerte_view_static e articoli_view_static
-- dalle viste ( le colonne per nome, quelle della 202612141301 ), al posto dei REPLACE parziali 202610041006,
-- 202610041207, 202611041302 e 202612141301. Dove le correzioni erano gia' passate le istruzioni non cambiano niente.
--
-- I blocchi non si applicano da soli: 202612151015 e 202612151017 presuppongono le colonne aggiunte da 202612151001 e
-- 202612151004, e un deploy sotto 202612141301 che li lancia senza la catena intera si ferma sul SIGNAL ( nota di
-- polmasi, 15/12/2026 ). Su MySQL il DROP INDEX IF EXISTS della 202612151013 lo risolve mysqlPatchTranslate().
--
-- IDEMPOTENTE.

-- | 202612151000

-- la procedura che, se la statica c'e', prova un'istruzione: tollera il "gia' fatto", ogni altro errore ferma la patch
CREATE OR REPLACE PROCEDURE `__patch_statiche_forma__`( IN tabella VARCHAR(64) CHARSET utf8 COLLATE utf8_general_ci, IN istruzione LONGTEXT )
BEGIN

    DECLARE messaggio TEXT DEFAULT NULL;
    DECLARE numero INT DEFAULT 0;

    -- il controllo di esistenza sta fuori dall'handler: se fallisce ( p.es. 1267, collation del parametro diversa da
    -- quella di information_schema ) deve fermare la patch, non farla risultare OK senza aver fatto niente ( 15/12/2026 )
    IF EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = tabella ) THEN

        BEGIN
            DECLARE CONTINUE HANDLER FOR SQLEXCEPTION
                BEGIN
                    GET DIAGNOSTICS CONDITION 1 numero = MYSQL_ERRNO, messaggio = MESSAGE_TEXT;
                END;
            SET @statiche_forma_sql = istruzione;
            PREPARE prova FROM @statiche_forma_sql;
            IF messaggio IS NULL THEN
                EXECUTE prova;
                DEALLOCATE PREPARE prova;
            END IF;
        END;

        -- si tollera solo il "gia' fatto" ( 1060 colonna duplicata, 1061 chiave duplicata ), il resto ferma la patch
        IF messaggio IS NOT NULL AND numero NOT IN ( 1060, 1061 ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = messaggio;
        END IF;

    END IF;

END;

-- | 202612151001

-- articoli_view_static: le tre colonne con cui comincia la vista e nome a varchar(512) ( erano 1201, 1202 e 1203 ) ( era la 202610041206 )
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'ALTER TABLE `articoli_view_static`
	ADD COLUMN IF NOT EXISTS `tipologia_listino` char(64) DEFAULT NULL FIRST,
	ADD COLUMN IF NOT EXISTS `pubblicazione` char(32) DEFAULT NULL FIRST,
	ADD COLUMN IF NOT EXISTS `id_tipologia_pubblicazione` bigint(20) DEFAULT NULL FIRST,
	MODIFY `nome` varchar(512) DEFAULT NULL' );

-- | 202612151002

-- articoli_view_static: categorie da char(255) a text ( era la 202611041301 )
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'ALTER TABLE `articoli_view_static` MODIFY `categorie` text DEFAULT NULL' );

-- | 202612151003

-- anagrafica_view_static: le colonne nuove della vista, allo stesso posto ( era la 202611121287 )
CALL `__patch_statiche_forma__`( 'anagrafica_view_static', 'ALTER TABLE `anagrafica_view_static`
	ADD COLUMN IF NOT EXISTS `id_account_proprietario` bigint(20) DEFAULT NULL AFTER `data_archiviazione`,
	ADD COLUMN IF NOT EXISTS `id_gruppo_proprietario` bigint(20) DEFAULT NULL AFTER `id_account_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_proprietario` bigint(20) DEFAULT NULL AFTER `id_gruppo_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_gruppo` bigint(20) DEFAULT NULL AFTER `id_diritto_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_altri` bigint(20) DEFAULT NULL AFTER `id_diritto_gruppo`' );

-- | 202612151004

-- articoli_view_static: le colonne nuove della vista, allo stesso posto; prima le colonne del canone che la statica ( era la 202611121288 )
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'ALTER TABLE `articoli_view_static`
	ADD COLUMN IF NOT EXISTS `id_tipologia_pubblicazione` bigint(20) DEFAULT NULL FIRST,
	ADD COLUMN IF NOT EXISTS `pubblicazione` char(32) DEFAULT NULL AFTER `id_tipologia_pubblicazione`,
	ADD COLUMN IF NOT EXISTS `tipologia_listino` char(64) DEFAULT NULL AFTER `pubblicazione`,
	ADD COLUMN IF NOT EXISTS `codice` char(32) DEFAULT NULL AFTER `id`,
	ADD COLUMN IF NOT EXISTS `id_prodotto` bigint(20) DEFAULT NULL AFTER `codice`,
	ADD COLUMN IF NOT EXISTS `prodotto` char(255) DEFAULT NULL AFTER `id_prodotto`,
	ADD COLUMN IF NOT EXISTS `ordine` int(11) DEFAULT NULL AFTER `prodotto`,
	ADD COLUMN IF NOT EXISTS `ean` char(32) DEFAULT NULL AFTER `ordine`,
	ADD COLUMN IF NOT EXISTS `isbn` char(32) DEFAULT NULL AFTER `ean`,
	ADD COLUMN IF NOT EXISTS `codice_produttore` char(64) DEFAULT NULL AFTER `isbn`,
	ADD COLUMN IF NOT EXISTS `id_reparto` bigint(20) DEFAULT NULL AFTER `codice_produttore`,
	ADD COLUMN IF NOT EXISTS `id_taglia` bigint(20) DEFAULT NULL AFTER `id_reparto`,
	ADD COLUMN IF NOT EXISTS `id_colore` bigint(20) DEFAULT NULL AFTER `id_taglia`,
	ADD COLUMN IF NOT EXISTS `id_periodicita` bigint(20) DEFAULT NULL AFTER `id_colore`,
	ADD COLUMN IF NOT EXISTS `periodicita` char(32) DEFAULT NULL AFTER `id_periodicita`,
	ADD COLUMN IF NOT EXISTS `id_tipologia_rinnovo` bigint(20) DEFAULT NULL AFTER `periodicita`,
	ADD COLUMN IF NOT EXISTS `tipologia_rinnovo` char(32) DEFAULT NULL AFTER `id_tipologia_rinnovo`,
	ADD COLUMN IF NOT EXISTS `larghezza` decimal(12,5) DEFAULT NULL AFTER `tipologia_rinnovo`,
	ADD COLUMN IF NOT EXISTS `lunghezza` decimal(12,5) DEFAULT NULL AFTER `larghezza`,
	ADD COLUMN IF NOT EXISTS `altezza` decimal(12,5) DEFAULT NULL AFTER `lunghezza`,
	ADD COLUMN IF NOT EXISTS `id_udm_dimensioni` bigint(20) DEFAULT NULL AFTER `altezza`,
	ADD COLUMN IF NOT EXISTS `udm_dimensioni` char(32) DEFAULT NULL AFTER `id_udm_dimensioni`,
	ADD COLUMN IF NOT EXISTS `peso` decimal(12,5) DEFAULT NULL AFTER `udm_dimensioni`,
	ADD COLUMN IF NOT EXISTS `id_udm_peso` bigint(20) DEFAULT NULL AFTER `peso`,
	ADD COLUMN IF NOT EXISTS `udm_peso` char(32) DEFAULT NULL AFTER `id_udm_peso`,
	ADD COLUMN IF NOT EXISTS `volume` decimal(12,5) DEFAULT NULL AFTER `udm_peso`,
	ADD COLUMN IF NOT EXISTS `id_udm_volume` bigint(20) DEFAULT NULL AFTER `volume`,
	ADD COLUMN IF NOT EXISTS `udm_volume` char(32) DEFAULT NULL AFTER `id_udm_volume`,
	ADD COLUMN IF NOT EXISTS `capacita` decimal(12,5) DEFAULT NULL AFTER `udm_volume`,
	ADD COLUMN IF NOT EXISTS `id_udm_capacita` bigint(20) DEFAULT NULL AFTER `capacita`,
	ADD COLUMN IF NOT EXISTS `udm_capacita` char(32) DEFAULT NULL AFTER `id_udm_capacita`,
	ADD COLUMN IF NOT EXISTS `durata` decimal(12,5) DEFAULT NULL AFTER `udm_capacita`,
	ADD COLUMN IF NOT EXISTS `id_udm_durata` bigint(20) DEFAULT NULL AFTER `durata`,
	ADD COLUMN IF NOT EXISTS `udm_durata` char(32) DEFAULT NULL AFTER `id_udm_durata`,
	ADD COLUMN IF NOT EXISTS `nome` varchar(512) DEFAULT NULL AFTER `udm_durata`,
	ADD COLUMN IF NOT EXISTS `note` text AFTER `nome`,
	ADD COLUMN IF NOT EXISTS `note_codifica` text AFTER `note`,
	ADD COLUMN IF NOT EXISTS `id_categorie` text DEFAULT NULL AFTER `note_codifica`,
	ADD COLUMN IF NOT EXISTS `categorie` text DEFAULT NULL AFTER `id_categorie`,
	ADD COLUMN IF NOT EXISTS `prezzi` text DEFAULT NULL AFTER `categorie`,
	ADD COLUMN IF NOT EXISTS `data_archiviazione` date DEFAULT NULL AFTER `prezzi`,
	ADD COLUMN IF NOT EXISTS `note_archiviazione` text AFTER `data_archiviazione`,
	ADD COLUMN IF NOT EXISTS `id_account_proprietario` bigint(20) DEFAULT NULL AFTER `note_archiviazione`,
	ADD COLUMN IF NOT EXISTS `id_gruppo_proprietario` bigint(20) DEFAULT NULL AFTER `id_account_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_proprietario` bigint(20) DEFAULT NULL AFTER `id_gruppo_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_gruppo` bigint(20) DEFAULT NULL AFTER `id_diritto_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_altri` bigint(20) DEFAULT NULL AFTER `id_diritto_gruppo`,
	ADD COLUMN IF NOT EXISTS `id_account_inserimento` bigint(20) DEFAULT NULL AFTER `id_diritto_altri`,
	ADD COLUMN IF NOT EXISTS `timestamp_inserimento` int(11) DEFAULT NULL AFTER `id_account_inserimento`,
	ADD COLUMN IF NOT EXISTS `id_account_aggiornamento` bigint(20) DEFAULT NULL AFTER `timestamp_inserimento`,
	ADD COLUMN IF NOT EXISTS `timestamp_aggiornamento` int(11) DEFAULT NULL AFTER `id_account_aggiornamento`,
	ADD COLUMN IF NOT EXISTS `__label__` text AFTER `timestamp_aggiornamento`' );

-- | 202612151005

-- attivita_view_static: le colonne nuove della vista, allo stesso posto; prima le colonne del canone che la statica ( era la 202611121289 )
CALL `__patch_statiche_forma__`( 'attivita_view_static', 'ALTER TABLE `attivita_view_static`
	ADD COLUMN IF NOT EXISTS `id_tipologia` bigint(20) DEFAULT NULL AFTER `id`,
	ADD COLUMN IF NOT EXISTS `tipologia` char(64) DEFAULT NULL AFTER `id_tipologia`,
	ADD COLUMN IF NOT EXISTS `codice` char(32) DEFAULT NULL AFTER `tipologia`,
	ADD COLUMN IF NOT EXISTS `id_cliente` bigint(20) DEFAULT NULL AFTER `codice`,
	ADD COLUMN IF NOT EXISTS `codice_cliente` char(64) DEFAULT NULL AFTER `id_cliente`,
	ADD COLUMN IF NOT EXISTS `cliente` char(255) DEFAULT NULL AFTER `codice_cliente`,
	ADD COLUMN IF NOT EXISTS `id_contatto` bigint(20) DEFAULT NULL AFTER `cliente`,
	ADD COLUMN IF NOT EXISTS `contatto` char(255) DEFAULT NULL AFTER `id_contatto`,
	ADD COLUMN IF NOT EXISTS `id_indirizzo` bigint(20) DEFAULT NULL AFTER `contatto`,
	ADD COLUMN IF NOT EXISTS `indirizzo` text AFTER `id_indirizzo`,
	ADD COLUMN IF NOT EXISTS `id_luogo` bigint(20) DEFAULT NULL AFTER `indirizzo`,
	ADD COLUMN IF NOT EXISTS `luogo` char(255) DEFAULT NULL AFTER `id_luogo`,
	ADD COLUMN IF NOT EXISTS `id_messaggio` bigint(20) DEFAULT NULL AFTER `luogo`,
	ADD COLUMN IF NOT EXISTS `id_asset` bigint(20) DEFAULT NULL AFTER `id_messaggio`,
	ADD COLUMN IF NOT EXISTS `asset` char(255) DEFAULT NULL AFTER `id_asset`,
	ADD COLUMN IF NOT EXISTS `data_riferimento` date DEFAULT NULL AFTER `asset`,
	ADD COLUMN IF NOT EXISTS `ora_inizio_riferimento` time DEFAULT NULL AFTER `data_riferimento`,
	ADD COLUMN IF NOT EXISTS `ora_fine_riferimento` time DEFAULT NULL AFTER `ora_inizio_riferimento`,
	ADD COLUMN IF NOT EXISTS `anagrafica_riferimento` char(255) DEFAULT NULL AFTER `ora_fine_riferimento`,
	ADD COLUMN IF NOT EXISTS `data_scadenza` date DEFAULT NULL AFTER `anagrafica_riferimento`,
	ADD COLUMN IF NOT EXISTS `ora_scadenza` time DEFAULT NULL AFTER `data_scadenza`,
	ADD COLUMN IF NOT EXISTS `data_programmazione` date DEFAULT NULL AFTER `ora_scadenza`,
	ADD COLUMN IF NOT EXISTS `ora_inizio_programmazione` time DEFAULT NULL AFTER `data_programmazione`,
	ADD COLUMN IF NOT EXISTS `ora_fine_programmazione` time DEFAULT NULL AFTER `ora_inizio_programmazione`,
	ADD COLUMN IF NOT EXISTS `id_anagrafica_programmazione` bigint(20) DEFAULT NULL AFTER `ora_fine_programmazione`,
	ADD COLUMN IF NOT EXISTS `anagrafica_programmazione` char(255) DEFAULT NULL AFTER `id_anagrafica_programmazione`,
	ADD COLUMN IF NOT EXISTS `ore_programmazione` decimal(5,2) DEFAULT NULL AFTER `anagrafica_programmazione`,
	ADD COLUMN IF NOT EXISTS `se_confermata` tinyint(1) DEFAULT NULL AFTER `ore_programmazione`,
	ADD COLUMN IF NOT EXISTS `data_attivita` date DEFAULT NULL AFTER `se_confermata`,
	ADD COLUMN IF NOT EXISTS `giorno_attivita` int(2) DEFAULT NULL AFTER `data_attivita`,
	ADD COLUMN IF NOT EXISTS `mese_attivita` int(2) DEFAULT NULL AFTER `giorno_attivita`,
	ADD COLUMN IF NOT EXISTS `anno_attivita` int(4) DEFAULT NULL AFTER `mese_attivita`,
	ADD COLUMN IF NOT EXISTS `ora_inizio` time DEFAULT NULL AFTER `anno_attivita`,
	ADD COLUMN IF NOT EXISTS `latitudine_ora_inizio` decimal(11,7) DEFAULT NULL AFTER `ora_inizio`,
	ADD COLUMN IF NOT EXISTS `longitudine_ora_inizio` decimal(11,7) DEFAULT NULL AFTER `latitudine_ora_inizio`,
	ADD COLUMN IF NOT EXISTS `data_fine` date DEFAULT NULL AFTER `longitudine_ora_inizio`,
	ADD COLUMN IF NOT EXISTS `ora_fine` time DEFAULT NULL AFTER `data_fine`,
	ADD COLUMN IF NOT EXISTS `latitudine_ora_fine` decimal(11,7) DEFAULT NULL AFTER `ora_fine`,
	ADD COLUMN IF NOT EXISTS `longitudine_ora_fine` decimal(11,7) DEFAULT NULL AFTER `latitudine_ora_fine`,
	ADD COLUMN IF NOT EXISTS `id_anagrafica` bigint(20) DEFAULT NULL AFTER `longitudine_ora_fine`,
	ADD COLUMN IF NOT EXISTS `anagrafica` char(255) DEFAULT NULL AFTER `id_anagrafica`,
	ADD COLUMN IF NOT EXISTS `id_account` bigint(20) DEFAULT NULL AFTER `anagrafica`,
	ADD COLUMN IF NOT EXISTS `ore` decimal(5,2) DEFAULT NULL AFTER `id_account`,
	ADD COLUMN IF NOT EXISTS `id_articolo` bigint(20) DEFAULT NULL AFTER `ore`,
	ADD COLUMN IF NOT EXISTS `quantita_prevista` decimal(9,2) DEFAULT NULL AFTER `id_articolo`,
	ADD COLUMN IF NOT EXISTS `nome` char(255) DEFAULT NULL AFTER `quantita_prevista`,
	ADD COLUMN IF NOT EXISTS `id_documento` bigint(20) DEFAULT NULL AFTER `nome`,
	ADD COLUMN IF NOT EXISTS `documento` char(255) DEFAULT NULL AFTER `id_documento`,
	ADD COLUMN IF NOT EXISTS `id_corrispondenza` bigint(20) DEFAULT NULL AFTER `documento`,
	ADD COLUMN IF NOT EXISTS `corrispondenza` char(255) DEFAULT NULL AFTER `id_corrispondenza`,
	ADD COLUMN IF NOT EXISTS `id_progetto` bigint(20) DEFAULT NULL AFTER `corrispondenza`,
	ADD COLUMN IF NOT EXISTS `progetto` char(255) DEFAULT NULL AFTER `id_progetto`,
	ADD COLUMN IF NOT EXISTS `id_contratto` bigint(20) DEFAULT NULL AFTER `progetto`,
	ADD COLUMN IF NOT EXISTS `contratto` char(255) DEFAULT NULL AFTER `id_contratto`,
	ADD COLUMN IF NOT EXISTS `discipline` char(255) DEFAULT NULL AFTER `contratto`,
	ADD COLUMN IF NOT EXISTS `id_matricola` bigint(20) DEFAULT NULL AFTER `discipline`,
	ADD COLUMN IF NOT EXISTS `id_immobile` bigint(20) DEFAULT NULL AFTER `id_matricola`,
	ADD COLUMN IF NOT EXISTS `id_step` bigint(20) DEFAULT NULL AFTER `id_immobile`,
	ADD COLUMN IF NOT EXISTS `step` char(255) DEFAULT NULL AFTER `id_step`,
	ADD COLUMN IF NOT EXISTS `id_pianificazione` bigint(20) DEFAULT NULL AFTER `step`,
	ADD COLUMN IF NOT EXISTS `id_todo` bigint(20) DEFAULT NULL AFTER `id_pianificazione`,
	ADD COLUMN IF NOT EXISTS `todo` char(255) DEFAULT NULL AFTER `id_todo`,
	ADD COLUMN IF NOT EXISTS `id_mastro_provenienza` bigint(20) DEFAULT NULL AFTER `todo`,
	ADD COLUMN IF NOT EXISTS `mastro_provenienza` char(64) DEFAULT NULL AFTER `id_mastro_provenienza`,
	ADD COLUMN IF NOT EXISTS `id_mastro_destinazione` bigint(20) DEFAULT NULL AFTER `mastro_provenienza`,
	ADD COLUMN IF NOT EXISTS `mastro_destinazione` char(64) DEFAULT NULL AFTER `id_mastro_destinazione`,
	ADD COLUMN IF NOT EXISTS `codice_archivium` char(32) DEFAULT NULL AFTER `mastro_destinazione`,
	ADD COLUMN IF NOT EXISTS `token` char(128) DEFAULT NULL AFTER `codice_archivium`,
	ADD COLUMN IF NOT EXISTS `id_account_proprietario` bigint(20) DEFAULT NULL AFTER `token`,
	ADD COLUMN IF NOT EXISTS `id_gruppo_proprietario` bigint(20) DEFAULT NULL AFTER `id_account_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_proprietario` bigint(20) DEFAULT NULL AFTER `id_gruppo_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_gruppo` bigint(20) DEFAULT NULL AFTER `id_diritto_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_altri` bigint(20) DEFAULT NULL AFTER `id_diritto_gruppo`,
	ADD COLUMN IF NOT EXISTS `id_account_inserimento` bigint(20) DEFAULT NULL AFTER `id_diritto_altri`,
	ADD COLUMN IF NOT EXISTS `timestamp_inserimento` int(11) DEFAULT NULL AFTER `id_account_inserimento`,
	ADD COLUMN IF NOT EXISTS `id_account_aggiornamento` bigint(20) DEFAULT NULL AFTER `timestamp_inserimento`,
	ADD COLUMN IF NOT EXISTS `timestamp_aggiornamento` int(11) DEFAULT NULL AFTER `id_account_aggiornamento`,
	ADD COLUMN IF NOT EXISTS `data_archiviazione` date DEFAULT NULL AFTER `timestamp_aggiornamento`,
	ADD COLUMN IF NOT EXISTS `__label__` text AFTER `data_archiviazione`' );

-- | 202612151006

-- documenti_view_static: le colonne nuove della vista, allo stesso posto; prima le colonne del canone che la statica ( era la 202611121290 )
CALL `__patch_statiche_forma__`( 'documenti_view_static', 'ALTER TABLE `documenti_view_static`
	ADD COLUMN IF NOT EXISTS `id_tipologia` bigint(20) DEFAULT NULL AFTER `id`,
	ADD COLUMN IF NOT EXISTS `tipologia` char(255) DEFAULT NULL AFTER `id_tipologia`,
	ADD COLUMN IF NOT EXISTS `codice` char(32) DEFAULT NULL AFTER `tipologia`,
	ADD COLUMN IF NOT EXISTS `numero` char(32) DEFAULT NULL AFTER `codice`,
	ADD COLUMN IF NOT EXISTS `sezionale` char(32) DEFAULT NULL AFTER `numero`,
	ADD COLUMN IF NOT EXISTS `numero_sezionale` varchar(65) DEFAULT NULL AFTER `sezionale`,
	ADD COLUMN IF NOT EXISTS `data` date DEFAULT NULL AFTER `numero_sezionale`,
	ADD COLUMN IF NOT EXISTS `nome` char(255) DEFAULT NULL AFTER `data`,
	ADD COLUMN IF NOT EXISTS `id_emittente` bigint(20) DEFAULT NULL AFTER `nome`,
	ADD COLUMN IF NOT EXISTS `emittente` varchar(320) DEFAULT NULL AFTER `id_emittente`,
	ADD COLUMN IF NOT EXISTS `id_referente_emittente` bigint(20) DEFAULT NULL AFTER `emittente`,
	ADD COLUMN IF NOT EXISTS `id_sede_emittente` bigint(20) DEFAULT NULL AFTER `id_referente_emittente`,
	ADD COLUMN IF NOT EXISTS `id_destinatario` bigint(20) DEFAULT NULL AFTER `id_sede_emittente`,
	ADD COLUMN IF NOT EXISTS `destinatario` varchar(320) DEFAULT NULL AFTER `id_destinatario`,
	ADD COLUMN IF NOT EXISTS `id_sede_destinatario` bigint(20) DEFAULT NULL AFTER `destinatario`,
	ADD COLUMN IF NOT EXISTS `id_destinatario_spedizione` bigint(20) DEFAULT NULL AFTER `id_sede_destinatario`,
	ADD COLUMN IF NOT EXISTS `destinatario_spedizione` varchar(320) DEFAULT NULL AFTER `id_destinatario_spedizione`,
	ADD COLUMN IF NOT EXISTS `id_sede_destinatario_spedizione` bigint(20) DEFAULT NULL AFTER `destinatario_spedizione`,
	ADD COLUMN IF NOT EXISTS `id_condizione_pagamento` bigint(20) DEFAULT NULL AFTER `id_sede_destinatario_spedizione`,
	ADD COLUMN IF NOT EXISTS `condizione_pagamento` char(32) DEFAULT NULL AFTER `id_condizione_pagamento`,
	ADD COLUMN IF NOT EXISTS `esigibilita` enum(\'I\',\'D\',\'S\') DEFAULT NULL AFTER `condizione_pagamento`,
	ADD COLUMN IF NOT EXISTS `cig` char(16) DEFAULT NULL AFTER `esigibilita`,
	ADD COLUMN IF NOT EXISTS `cup` char(16) DEFAULT NULL AFTER `cig`,
	ADD COLUMN IF NOT EXISTS `riferimento` char(255) DEFAULT NULL AFTER `cup`,
	ADD COLUMN IF NOT EXISTS `totale_lordo_finale` decimal(16,2) DEFAULT NULL AFTER `riferimento`,
	ADD COLUMN IF NOT EXISTS `totale_coupon` decimal(16,2) DEFAULT NULL AFTER `totale_lordo_finale`,
	ADD COLUMN IF NOT EXISTS `codice_sdi` char(64) DEFAULT NULL AFTER `totale_coupon`,
	ADD COLUMN IF NOT EXISTS `codice_archivium` char(64) DEFAULT NULL AFTER `codice_sdi`,
	ADD COLUMN IF NOT EXISTS `progressivo_invio` char(5) DEFAULT NULL AFTER `codice_archivium`,
	ADD COLUMN IF NOT EXISTS `timestamp_invio` int(11) DEFAULT NULL AFTER `progressivo_invio`,
	ADD COLUMN IF NOT EXISTS `data_consegna` date DEFAULT NULL AFTER `timestamp_invio`,
	ADD COLUMN IF NOT EXISTS `id_coupon` bigint(20) DEFAULT NULL AFTER `data_consegna`,
	ADD COLUMN IF NOT EXISTS `id_carrello` bigint(20) DEFAULT NULL AFTER `id_coupon`,
	ADD COLUMN IF NOT EXISTS `id_carrelli_articoli` bigint(20) DEFAULT NULL AFTER `id_carrello`,
	ADD COLUMN IF NOT EXISTS `id_mastro_provenienza` bigint(20) DEFAULT NULL AFTER `id_carrelli_articoli`,
	ADD COLUMN IF NOT EXISTS `mastro_provenienza` char(64) DEFAULT NULL AFTER `id_mastro_provenienza`,
	ADD COLUMN IF NOT EXISTS `id_mastro_destinazione` bigint(20) DEFAULT NULL AFTER `mastro_provenienza`,
	ADD COLUMN IF NOT EXISTS `mastro_destinazione` char(64) DEFAULT NULL AFTER `id_mastro_destinazione`,
	ADD COLUMN IF NOT EXISTS `id_causale` bigint(20) DEFAULT NULL AFTER `mastro_destinazione`,
	ADD COLUMN IF NOT EXISTS `id_trasportatore` bigint(20) DEFAULT NULL AFTER `id_causale`,
	ADD COLUMN IF NOT EXISTS `porto` enum(\'franco\',\'assegnato\',\'-\') DEFAULT NULL AFTER `id_trasportatore`,
	ADD COLUMN IF NOT EXISTS `id_pianificazione` bigint(20) DEFAULT NULL AFTER `porto`,
	ADD COLUMN IF NOT EXISTS `id_progetto` bigint(20) DEFAULT NULL AFTER `id_pianificazione`,
	ADD COLUMN IF NOT EXISTS `documenti_antecedenti` text AFTER `id_progetto`,
	ADD COLUMN IF NOT EXISTS `documenti_successivi` text AFTER `documenti_antecedenti`,
	ADD COLUMN IF NOT EXISTS `timestamp_chiusura` int(11) DEFAULT NULL AFTER `documenti_successivi`,
	ADD COLUMN IF NOT EXISTS `data_ora_chiusura` char(16) DEFAULT NULL AFTER `timestamp_chiusura`,
	ADD COLUMN IF NOT EXISTS `id_account_archiviazione` bigint(20) DEFAULT NULL AFTER `data_ora_chiusura`,
	ADD COLUMN IF NOT EXISTS `data_archiviazione` date DEFAULT NULL AFTER `id_account_archiviazione`,
	ADD COLUMN IF NOT EXISTS `id_account_proprietario` bigint(20) DEFAULT NULL AFTER `data_archiviazione`,
	ADD COLUMN IF NOT EXISTS `id_gruppo_proprietario` bigint(20) DEFAULT NULL AFTER `id_account_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_proprietario` bigint(20) DEFAULT NULL AFTER `id_gruppo_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_gruppo` bigint(20) DEFAULT NULL AFTER `id_diritto_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_altri` bigint(20) DEFAULT NULL AFTER `id_diritto_gruppo`,
	ADD COLUMN IF NOT EXISTS `id_account_inserimento` bigint(20) DEFAULT NULL AFTER `id_diritto_altri`,
	ADD COLUMN IF NOT EXISTS `timestamp_inserimento` int(11) DEFAULT NULL AFTER `id_account_inserimento`,
	ADD COLUMN IF NOT EXISTS `id_account_aggiornamento` bigint(20) DEFAULT NULL AFTER `timestamp_inserimento`,
	ADD COLUMN IF NOT EXISTS `timestamp_aggiornamento` int(11) DEFAULT NULL AFTER `id_account_aggiornamento`,
	ADD COLUMN IF NOT EXISTS `__label__` text AFTER `timestamp_aggiornamento`' );

-- | 202612151007

-- todo_view_static: le colonne nuove della vista, allo stesso posto; prima le colonne del canone che la statica ( era la 202611121291 )
CALL `__patch_statiche_forma__`( 'todo_view_static', 'ALTER TABLE `todo_view_static`
	ADD COLUMN IF NOT EXISTS `id_tipologia` bigint(20) DEFAULT NULL AFTER `id`,
	ADD COLUMN IF NOT EXISTS `tipologia` char(64) DEFAULT NULL AFTER `id_tipologia`,
	ADD COLUMN IF NOT EXISTS `codice` char(32) DEFAULT NULL AFTER `tipologia`,
	ADD COLUMN IF NOT EXISTS `se_agenda` tinyint(1) DEFAULT NULL AFTER `codice`,
	ADD COLUMN IF NOT EXISTS `id_anagrafica` bigint(20) DEFAULT NULL AFTER `se_agenda`,
	ADD COLUMN IF NOT EXISTS `anagrafica` char(255) DEFAULT NULL AFTER `id_anagrafica`,
	ADD COLUMN IF NOT EXISTS `id_cliente` bigint(20) DEFAULT NULL AFTER `anagrafica`,
	ADD COLUMN IF NOT EXISTS `cliente` char(255) DEFAULT NULL AFTER `id_cliente`,
	ADD COLUMN IF NOT EXISTS `id_indirizzo` bigint(20) DEFAULT NULL AFTER `cliente`,
	ADD COLUMN IF NOT EXISTS `indirizzo` char(255) DEFAULT NULL AFTER `id_indirizzo`,
	ADD COLUMN IF NOT EXISTS `id_luogo` bigint(20) DEFAULT NULL AFTER `indirizzo`,
	ADD COLUMN IF NOT EXISTS `luogo` char(255) DEFAULT NULL AFTER `id_luogo`,
	ADD COLUMN IF NOT EXISTS `timestamp_apertura` int(11) DEFAULT NULL AFTER `luogo`,
	ADD COLUMN IF NOT EXISTS `data_scadenza` date DEFAULT NULL AFTER `timestamp_apertura`,
	ADD COLUMN IF NOT EXISTS `ora_scadenza` time DEFAULT NULL AFTER `data_scadenza`,
	ADD COLUMN IF NOT EXISTS `data_programmazione` date DEFAULT NULL AFTER `ora_scadenza`,
	ADD COLUMN IF NOT EXISTS `ora_inizio_programmazione` time DEFAULT NULL AFTER `data_programmazione`,
	ADD COLUMN IF NOT EXISTS `ora_fine_programmazione` time DEFAULT NULL AFTER `ora_inizio_programmazione`,
	ADD COLUMN IF NOT EXISTS `anno_programmazione` year(4) DEFAULT NULL AFTER `ora_fine_programmazione`,
	ADD COLUMN IF NOT EXISTS `settimana_programmazione` int(11) DEFAULT NULL AFTER `anno_programmazione`,
	ADD COLUMN IF NOT EXISTS `ore_programmazione` decimal(5,2) DEFAULT NULL AFTER `settimana_programmazione`,
	ADD COLUMN IF NOT EXISTS `data_chiusura` date DEFAULT NULL AFTER `ore_programmazione`,
	ADD COLUMN IF NOT EXISTS `nome` char(255) DEFAULT NULL AFTER `data_chiusura`,
	ADD COLUMN IF NOT EXISTS `id_contatto` bigint(20) DEFAULT NULL AFTER `nome`,
	ADD COLUMN IF NOT EXISTS `id_progetto` bigint(20) DEFAULT NULL AFTER `id_contatto`,
	ADD COLUMN IF NOT EXISTS `progetto` char(255) DEFAULT NULL AFTER `id_progetto`,
	ADD COLUMN IF NOT EXISTS `discipline` char(255) DEFAULT NULL AFTER `progetto`,
	ADD COLUMN IF NOT EXISTS `id_documento` bigint(20) DEFAULT NULL AFTER `discipline`,
	ADD COLUMN IF NOT EXISTS `documento` char(255) DEFAULT NULL AFTER `id_documento`,
	ADD COLUMN IF NOT EXISTS `id_documenti_articoli` bigint(20) DEFAULT NULL AFTER `documento`,
	ADD COLUMN IF NOT EXISTS `documenti_articoli` char(255) DEFAULT NULL AFTER `id_documenti_articoli`,
	ADD COLUMN IF NOT EXISTS `id_istruzione` bigint(20) DEFAULT NULL AFTER `documenti_articoli`,
	ADD COLUMN IF NOT EXISTS `istruzione` char(255) DEFAULT NULL AFTER `id_istruzione`,
	ADD COLUMN IF NOT EXISTS `id_pianificazione` bigint(20) DEFAULT NULL AFTER `istruzione`,
	ADD COLUMN IF NOT EXISTS `id_immobile` bigint(20) DEFAULT NULL AFTER `id_pianificazione`,
	ADD COLUMN IF NOT EXISTS `data_archiviazione` date DEFAULT NULL AFTER `id_immobile`,
	ADD COLUMN IF NOT EXISTS `id_account_proprietario` bigint(20) DEFAULT NULL AFTER `data_archiviazione`,
	ADD COLUMN IF NOT EXISTS `id_gruppo_proprietario` bigint(20) DEFAULT NULL AFTER `id_account_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_proprietario` bigint(20) DEFAULT NULL AFTER `id_gruppo_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_gruppo` bigint(20) DEFAULT NULL AFTER `id_diritto_proprietario`,
	ADD COLUMN IF NOT EXISTS `id_diritto_altri` bigint(20) DEFAULT NULL AFTER `id_diritto_gruppo`,
	ADD COLUMN IF NOT EXISTS `id_account_inserimento` bigint(20) DEFAULT NULL AFTER `id_diritto_altri`,
	ADD COLUMN IF NOT EXISTS `timestamp_inserimento` int(11) DEFAULT NULL AFTER `id_account_inserimento`,
	ADD COLUMN IF NOT EXISTS `id_account_aggiornamento` bigint(20) DEFAULT NULL AFTER `timestamp_inserimento`,
	ADD COLUMN IF NOT EXISTS `timestamp_aggiornamento` int(11) DEFAULT NULL AFTER `id_account_aggiornamento`,
	ADD COLUMN IF NOT EXISTS `__label__` text DEFAULT NULL AFTER `timestamp_aggiornamento`' );

-- | 202612151008

-- anagrafica_view_static: i tipi di anagrafica ( era la 202611121301 )
CALL `__patch_statiche_forma__`( 'anagrafica_view_static', 'ALTER TABLE `anagrafica_view_static` MODIFY COLUMN `riferimento` char(255) DEFAULT NULL, MODIFY COLUMN `sesso` enum(\'m\',\'f\',\'-\') DEFAULT NULL, MODIFY COLUMN `anno_nascita` int(4) DEFAULT NULL, MODIFY COLUMN `mese_nascita` int(2) DEFAULT NULL, MODIFY COLUMN `giorno_nascita` int(2) DEFAULT NULL' );

-- | 202612151009

-- attivita_view_static: i codici a char(32) ( era la 202611121302 )
CALL `__patch_statiche_forma__`( 'attivita_view_static', 'ALTER TABLE `attivita_view_static` MODIFY COLUMN `codice` char(32) DEFAULT NULL, MODIFY COLUMN `codice_archivium` char(32) DEFAULT NULL' );

-- | 202612151010

-- offerte_view_static: il codice a char(32) ( era la 202611121303 )
CALL `__patch_statiche_forma__`( 'offerte_view_static', 'ALTER TABLE `offerte_view_static` MODIFY COLUMN `codice` char(32) DEFAULT NULL' );

-- | 202612151011

-- todo_view_static: i tipi di todo ( era la 202611121304 )
CALL `__patch_statiche_forma__`( 'todo_view_static', 'ALTER TABLE `todo_view_static` MODIFY COLUMN `anno_programmazione` year(4) DEFAULT NULL, MODIFY COLUMN `settimana_programmazione` int(11) DEFAULT NULL, MODIFY COLUMN `data_chiusura` date DEFAULT NULL, MODIFY COLUMN `data_archiviazione` date DEFAULT NULL' );

-- | 202612151012

-- todo_view_static: i timestamp, come nella vista ( era la 202611121305 )
CALL `__patch_statiche_forma__`( 'todo_view_static', 'ALTER TABLE `todo_view_static` ADD COLUMN IF NOT EXISTS `timestamp_inserimento` int(11) DEFAULT NULL AFTER `id_account_inserimento`, ADD COLUMN IF NOT EXISTS `timestamp_aggiornamento` int(11) DEFAULT NULL AFTER `id_account_aggiornamento`' );

-- | 202612151013

-- todo_view_static: codice e' UNIQUE come in todo ( era la 202611121306 )
CALL `__patch_statiche_forma__`( 'todo_view_static', 'ALTER TABLE `todo_view_static` DROP INDEX IF EXISTS `codice`, ADD UNIQUE KEY `codice` (`codice`)' );

-- | 202612151014

-- documenti_view_static: la KEY del filtro di classe ( era la 202611121401 )
CALL `__patch_statiche_forma__`( 'documenti_view_static', 'ALTER TABLE `documenti_view_static` ADD KEY IF NOT EXISTS `tipologia_data` (`id_tipologia`,`data_archiviazione`,`data`)' );

-- | 202612151015

-- articoli_view_static: id_categorie e categorie da char(255) a text ( era la 202612141300 )
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'ALTER TABLE `articoli_view_static` MODIFY `id_categorie` text DEFAULT NULL, MODIFY `categorie` text DEFAULT NULL' );

-- | 202612151016

-- offerte_view_static: il ripopolamento dalla vista ( era la 202610041006 )
CALL `__patch_statiche_forma__`( 'offerte_view_static', 'REPLACE INTO `offerte_view_static` ( `id`, `id_tipologia`, `tipologia`, `codice`, `numero`, `sezionale`, `data`, `nome`, `id_emittente`, `emittente`, `id_destinatario`, `destinatario`, `id_mastro_provenienza`, `mastro_provenienza`, `id_mastro_destinazione`, `mastro_destinazione`, `id_causale`, `porto`, `id_trasportatore`, `id_account_inserimento`, `id_account_aggiornamento`, `__label__`, `timestamp_inserimento`, `timestamp_aggiornamento` )
    SELECT offerte_view.`id`, offerte_view.`id_tipologia`, offerte_view.`tipologia`, offerte_view.`codice`, offerte_view.`numero`, offerte_view.`sezionale`, offerte_view.`data`, offerte_view.`nome`, offerte_view.`id_emittente`, offerte_view.`emittente`, offerte_view.`id_destinatario`, offerte_view.`destinatario`, offerte_view.`id_mastro_provenienza`, offerte_view.`mastro_provenienza`, offerte_view.`id_mastro_destinazione`, offerte_view.`mastro_destinazione`, offerte_view.`id_causale`, offerte_view.`porto`, offerte_view.`id_trasportatore`, offerte_view.`id_account_inserimento`, offerte_view.`id_account_aggiornamento`, offerte_view.`__label__`,
        coalesce( documenti.timestamp_inserimento, unix_timestamp() ),
        coalesce( documenti.timestamp_aggiornamento, unix_timestamp() )
    FROM offerte_view
        INNER JOIN documenti ON documenti.id = offerte_view.id' );

-- | 202612151017

-- articoli_view_static: il ripopolamento dalla vista ( erano le 202610041207, 202611041302 e 202612141301 )
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'REPLACE INTO `articoli_view_static` ( `id_tipologia_pubblicazione`, `pubblicazione`, `tipologia_listino`, `id`, `codice`, `id_prodotto`, `prodotto`, `ordine`, `ean`, `isbn`, `codice_produttore`, `id_reparto`, `id_taglia`, `id_colore`, `id_periodicita`, `periodicita`, `id_tipologia_rinnovo`, `tipologia_rinnovo`, `larghezza`, `lunghezza`, `altezza`, `id_udm_dimensioni`, `udm_dimensioni`, `peso`, `id_udm_peso`, `udm_peso`, `volume`, `id_udm_volume`, `udm_volume`, `capacita`, `id_udm_capacita`, `udm_capacita`, `durata`, `id_udm_durata`, `udm_durata`, `nome`, `note`, `note_codifica`, `id_categorie`, `categorie`, `prezzi`, `data_archiviazione`, `note_archiviazione`, `id_account_proprietario`, `id_gruppo_proprietario`, `id_diritto_proprietario`, `id_diritto_gruppo`, `id_diritto_altri`, `id_account_inserimento`, `timestamp_inserimento`, `id_account_aggiornamento`, `timestamp_aggiornamento`, `__label__` ) SELECT `id_tipologia_pubblicazione`, `pubblicazione`, `tipologia_listino`, `id`, `codice`, `id_prodotto`, `prodotto`, `ordine`, `ean`, `isbn`, `codice_produttore`, `id_reparto`, `id_taglia`, `id_colore`, `id_periodicita`, `periodicita`, `id_tipologia_rinnovo`, `tipologia_rinnovo`, `larghezza`, `lunghezza`, `altezza`, `id_udm_dimensioni`, `udm_dimensioni`, `peso`, `id_udm_peso`, `udm_peso`, `volume`, `id_udm_volume`, `udm_volume`, `capacita`, `id_udm_capacita`, `udm_capacita`, `durata`, `id_udm_durata`, `udm_durata`, `nome`, `note`, `note_codifica`, `id_categorie`, `categorie`, `prezzi`, `data_archiviazione`, `note_archiviazione`, `id_account_proprietario`, `id_gruppo_proprietario`, `id_diritto_proprietario`, `id_diritto_gruppo`, `id_diritto_altri`, `id_account_inserimento`, `timestamp_inserimento`, `id_account_aggiornamento`, `timestamp_aggiornamento`, `__label__` FROM `articoli_view`' );

-- | FINE
