--
-- INDICI
-- questo file contiene le query per la creazione degli indici delle tabelle
-- 
-- TODO documentare
--

-- | 030000000010

-- __mappatura_id__
ALTER TABLE `__mappatura_id__`
	ADD PRIMARY KEY (`tabella`, `vecchio_id`),
	ADD UNIQUE KEY `nuovo_id` (`tabella`, `nuovo_id`);

-- | 030000000020

-- __mappatura_id_orfani__
ALTER TABLE `__mappatura_id_orfani__`
	ADD PRIMARY KEY (`id`),
	ADD KEY `tabella` (`tabella`, `colonna`);

-- | 030000000021

-- __mappatura_id_orfani__
ALTER TABLE `__mappatura_id_orfani__` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000100

-- account
ALTER TABLE `account`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`username`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_mail` (`id_mail`),
	ADD KEY `id_affiliazione` (`id_affiliazione`),
	ADD KEY `id_url` (`id_url`),
	ADD KEY `id_organizzazione` (`id_organizzazione`),
	ADD KEY `se_attivo` (`se_attivo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`, `id_anagrafica`, `username`, `id_mail`, `id_affiliazione`, `password`, `se_attivo`, `token`),
	ADD KEY `indice_token` (`id`,`token`);

-- | 030000000101

-- account
ALTER TABLE `account` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000120

-- account_gruppi
ALTER TABLE `account_gruppi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_account`,`id_gruppo`),
	ADD KEY `id_account` (`id_account`),
	ADD KEY `id_gruppo` (`id_gruppo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_account`,`id_gruppo`,`ordine`);

-- | 030000000121

-- account_gruppi
ALTER TABLE `account_gruppi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000130

-- account_gruppi_attribuzione
ALTER TABLE `account_gruppi_attribuzione`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_account`,`id_gruppo`,`entita`), 
	ADD KEY `id_account` (`id_account`), 
	ADD KEY `id_gruppo` (`id_gruppo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`id_account`,`id_gruppo`,`ordine`,`entita`);

-- | 030000000131

-- account_gruppi_attribuzione
ALTER TABLE `account_gruppi_attribuzione` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000400

-- anagrafica
ALTER TABLE `anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`codice`),
	ADD UNIQUE KEY `unica_persone` (`nome`,`cognome`,`codice_fiscale`),
	ADD UNIQUE KEY `unica_professionisti` (`nome`,`cognome`,`partita_iva`,`codice_fiscale`),
	ADD UNIQUE KEY `unica_aziende` (`denominazione`,`partita_iva`,`codice_fiscale`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_badge` (`id_badge`),
	ADD KEY `id_pec_sdi` (`id_pec_sdi`),
	ADD KEY `codice_archivium` (`codice_archivium`),
	ADD KEY `partita_iva` (`partita_iva`),
	ADD KEY `codice_fiscale` (`codice_fiscale`),
	ADD KEY `id_regime` (`id_regime`),
	ADD KEY `id_rappresentante_fiscale` (`id_rappresentante_fiscale`),
	ADD KEY `id_stato_nascita` (`id_stato_nascita`),
	ADD KEY `id_comune_nascita` (`id_comune_nascita`),
	ADD KEY `id_ranking` (`id_ranking`),	
	ADD KEY `id_agente` (`id_agente`),
	ADD KEY `id_responsabile_operativo` (`id_responsabile_operativo`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `se_importata` (`se_importata`),
	ADD KEY `se_stampa_privacy` (`se_stampa_privacy`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `indice` (`id`,`codice`,`nome`,`cognome`,`id_tipologia`,`denominazione`,`se_stampa_privacy`,`codice_fiscale`,`partita_iva`),
	ADD KEY `indice_riferimento` (`id`,`riferimento`),
	ADD KEY `indice_archiviazione` (`id`,`data_archiviazione`);

-- | 030000000401

-- anagrafica
ALTER TABLE `anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;	

-- | 030000000500

-- anagrafica_categorie
ALTER TABLE `anagrafica_categorie`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`id_categoria`),
	ADD KEY `id_anagrafica` (`id_anagrafica`), 
	ADD KEY `id_categoria` (`id_categoria`), 
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_anagrafica`,`id_categoria`,`ordine`);

-- | 030000000501

-- anagrafica_categorie
ALTER TABLE `anagrafica_categorie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000600

-- anagrafica_certificazioni
-- tipologia: tabella gestita
-- verifica: 2022-02-03 11:12 Chiara GDL
ALTER TABLE `anagrafica_certificazioni`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`id_certificazione`, `codice`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_certificazione` (`id_certificazione`), 
	ADD KEY `id_anagrafica` (`id_anagrafica`), 
	ADD KEY `id_emittente` (`id_emittente`), 
	ADD KEY `nome` (`nome`), 
	ADD KEY `codice` (`codice`), 
	ADD KEY `data_emissione` (`data_emissione`), 
	ADD KEY `data_scadenza` (`data_scadenza`), 
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_anagrafica`,`id_certificazione`,`codice`, `id_emittente`, `nome`, `data_emissione`, `data_scadenza`);

-- | 030000000601

-- anagrafica_certificazioni
-- tipologia: tabella gestita
ALTER TABLE `anagrafica_certificazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000700

-- anagrafica_cittadinanze
-- tipologia: tabella gestita
-- verifica: 2021-05-20 21:26 Fabio Mosti
ALTER TABLE `anagrafica_cittadinanze`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`id_stato`), 
	ADD KEY `id_anagrafica` (`id_anagrafica`), 
	ADD KEY `id_stato` (`id_stato`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_anagrafica`,`id_stato`,`ordine`,`data_inizio`,`data_fine`);

-- | 030000000701

-- anagrafica_cittadinanze
-- tipologia: tabella gestita
ALTER TABLE `anagrafica_cittadinanze` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000800

-- anagrafica_consensi
-- tipologia: tabella gestita
-- verifica: 2022-08-23 11:12 Chiara GDL
ALTER TABLE `anagrafica_consensi`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_anagrafica`, `id_consenso`), 
	ADD UNIQUE KEY `unica_mail` (`id_mail`, `id_consenso`), 
	ADD KEY `id_account` (`id_account`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_mail` (`id_mail`),
	ADD KEY `id_consenso` (`id_consenso`),
	ADD KEY `se_prestato` (`se_prestato`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`, `id_account`,`id_anagrafica`, `id_consenso`, `se_prestato` );

-- | 030000000801

-- anagrafica_consensi
-- tipologia: tabella gestita
ALTER TABLE `anagrafica_consensi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000900

-- anagrafica_indirizzi
ALTER TABLE `anagrafica_indirizzi`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `codice` (`codice`),
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`id_indirizzo`), 
	ADD UNIQUE KEY `id_anagrafica_indirizzo` (`id_anagrafica`,`indirizzo`,`civico`,`cap`,`id_comune`),
	ADD KEY `id_anagrafica` (`id_anagrafica`), 
	ADD KEY `id_indirizzo` (`id_indirizzo`), 
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_anagrafica`,`id_indirizzo`,`id_ruolo`),
	ADD KEY `id_tipologia` (`id_tipologia`);

-- | 030000000901

-- anagrafica_indirizzi
ALTER TABLE `anagrafica_indirizzi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000920

-- anagrafica_organizzazioni
ALTER TABLE `anagrafica_organizzazioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`id_organizzazione`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_organizzazione` (`id_organizzazione`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_anagrafica`,`id_organizzazione`,`id_ruolo`);

-- | 030000000921

-- anagrafica_organizzazioni
ALTER TABLE `anagrafica_organizzazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000000940

-- anagrafica_progetti
ALTER TABLE `anagrafica_progetti`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`id_progetto`,`id_ruolo`), 
	ADD KEY `id_anagrafica` (`id_anagrafica`), 
	ADD KEY `id_progetto` (`id_progetto`), 
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `se_attesa` (`se_attesa`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_anagrafica`,`id_progetto`,`id_ruolo`,`ordine`),
	ADD KEY `id_todo` (`id_todo`),
	ADD KEY `id_account_archiviazione` (`id_account_archiviazione`);

-- | 030000000941

-- anagrafica_progetti
ALTER TABLE `anagrafica_progetti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000001200

-- anagrafica_settori
-- tipologia: tabella gestita
-- verifica: 2021-05-23 15:28 Fabio Mosti
ALTER TABLE `anagrafica_settori`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`id_settore`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_settore` (`id_settore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_anagrafica`,`id_settore`,`ordine`);

-- | 030000001201

-- anagrafica_settori
-- tipologia: tabella gestita
ALTER TABLE `anagrafica_settori` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000001250

-- annunci
ALTER TABLE `annunci`
	ADD PRIMARY KEY (`id`), 
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_categoria_prodotti` (`id_categoria_prodotti`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_udm` (`id_udm`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000001251

-- annunci
ALTER TABLE `annunci` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000001270

-- annunci_categorie
ALTER TABLE `annunci_categorie`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_annuncio`,`id_categoria`),
	ADD KEY `id_annuncio` (`id_annuncio`),
	ADD KEY `id_categoria` (`id_categoria`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_annuncio`,`id_categoria`,`ordine`);

-- | 030000001271

-- annunci_categorie
ALTER TABLE `annunci_categorie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000001300

-- articoli
ALTER TABLE `articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_reparto` (`id_reparto`),
	ADD KEY `id_taglia` (`id_taglia`),
	ADD KEY `id_colore` (`id_colore`),
	ADD KEY `id_periodicita` (`id_periodicita`),
	ADD KEY `id_tipologia_rinnovo` (`id_tipologia_rinnovo`),
	ADD KEY `id_udm_dimensioni` (`id_udm_dimensioni`),
	ADD KEY `id_udm_peso` (`id_udm_peso`),
	ADD KEY `id_udm_volume` (`id_udm_volume`),
	ADD KEY `id_udm_capacita` (`id_udm_capacita`),
	ADD KEY `id_udm_durata` (`id_udm_durata`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000001301

-- articoli
ALTER TABLE `articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;


-- | 030000001700

-- asset
ALTER TABLE `asset`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_tipologia`,`codice`),
	ADD UNIQUE KEY `targa` (`targa`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `codice` (`codice`),
	ADD KEY `id_condizione` (`id_condizione`),
	ADD KEY `id_produttore` (`id_produttore`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`id_tipologia`,`codice`,`targa`,`data_archiviazione`);

-- | 030000001701

-- asset
ALTER TABLE `asset` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000001800

-- attivita
ALTER TABLE `attivita`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_codice` (`codice`),
	ADD UNIQUE KEY `unica_codice_archivium` (`codice_archivium`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_mail` (`id_mail`),
	ADD KEY `id_account` (`id_account`),
	ADD KEY `id_cliente` (`id_cliente`),
	ADD KEY `id_contatto` (`id_contatto`),
	ADD KEY `id_indirizzo` (`id_indirizzo`),
	ADD KEY `id_luogo` (`id_luogo`),
	ADD KEY `id_asset` (`id_asset`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_contratto` (`id_contratto`),
	ADD KEY `id_todo` (`id_todo`),
	ADD KEY `id_step` (`id_step`),
	ADD KEY `id_pianificazione` (`id_pianificazione`),
	ADD KEY `id_matricola` (`id_matricola`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `id_messaggio` (`id_messaggio`),
	ADD KEY `id_mailing` (`id_mailing`),
	ADD KEY `id_banner` (`id_banner`),
	ADD KEY `id_pubblicazione` (`id_pubblicazione`),
	ADD KEY `id_redirect` (`id_redirect`),
	ADD KEY `id_documento` (`id_documento`),
	ADD KEY `id_corrispondenza` (`id_corrispondenza`),
	ADD KEY `id_pagamento` (`id_pagamento`),
	ADD KEY `id_mastro_provenienza` (`id_mastro_provenienza`),
	ADD KEY `id_mastro_destinazione` (`id_mastro_destinazione`),
	ADD KEY `id_oggetto` (`id_oggetto`),
	ADD KEY `id_anagrafica_programmazione` (`id_anagrafica_programmazione`),
	ADD KEY `id_account_archiviazione` (`id_account_archiviazione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`id_anagrafica`,`id_cliente`,`id_contatto`,`id_progetto`,`id_todo`),
	ADD KEY `indice_scadenza` (`id`,`id_tipologia`,`id_anagrafica`,`id_cliente`,`id_progetto`,`id_todo`,`data_scadenza`,`ora_scadenza`),
	ADD KEY `indice_programmazione` (`id`,`id_tipologia`,`id_anagrafica`,`id_cliente`,`id_progetto`,`id_todo`,`data_programmazione`,`ora_inizio_programmazione`,`ora_fine_programmazione`),
	ADD KEY `indice_attivita` (`id`,`id_tipologia`,`id_anagrafica`,`id_cliente`,`id_progetto`,`id_todo`,`data_attivita`,`ora_inizio`,`ora_fine`),
	ADD KEY `indice_mastri` (`id`,`id_tipologia`,`id_mastro_provenienza`,`id_mastro_destinazione`),
	ADD KEY `indice_sostituti` (`id`,`id_tipologia`,`id_anagrafica`,`id_cliente`,`id_progetto`,`id_todo`,`timestamp_calcolo_sostituti`),
	ADD KEY `indice_token` (`id`,`token`);

-- | 030000001801

-- attivita
ALTER TABLE `attivita` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000001900

-- attivita_asset
ALTER TABLE `attivita_asset`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_attivita`,`id_asset`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_attivita` (`id_attivita`),
	ADD KEY `id_asset` (`id_asset`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_attivita`,`id_asset`);

-- | 030000001901

-- attivita_asset
ALTER TABLE `attivita_asset` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002000

-- attivita_matricole
-- tipologia: tabella gestita
ALTER TABLE `attivita_matricole`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_attivita`,`id_matricola`,`id_ruolo`), 
	ADD KEY `id_attivita` (`id_attivita`), 
	ADD KEY `id_matricola` (`id_matricola`), 
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_attivita`,`id_matricola`,`id_ruolo`);

-- | 030000002001

-- attivita_matricole
-- tipologia: tabella gestita
ALTER TABLE `attivita_matricole` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002100

-- audio
ALTER TABLE `audio`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_anagrafica` (`id_anagrafica`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_annuncio` (`id_annuncio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_prodotto` (`id_prodotto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_articolo` (`id_articolo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_indirizzo` (`id_indirizzo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_progetto` (`id_progetto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_immobile` (`id_immobile`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_vano` (`id_vano`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_pagina` (`id_pagina`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_file` (`id_file`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_prodotti` (`id_categoria_prodotti`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_marchio` (`id_marchio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_marchi` (`id_categoria_marchi`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_risorsa` (`id_risorsa`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_risorse` (`id_categoria_risorse`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_notizia` (`id_notizia`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_notizie` (`id_categoria_notizie`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_annunci` (`id_categoria_annunci`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_progetti` (`id_categoria_progetti`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_edificio` (`id_edificio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_valutazione` (`id_valutazione`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_video` (`id_video`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_immagine` (`id_immagine`,`id_ruolo`,`id_lingua`,`path`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`nome`,`id_lingua`,`id_ruolo`,`path`);

-- | 030000002101

-- audio
ALTER TABLE `audio` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002250

-- badge
-- tipologia: tabella gestita
ALTER TABLE `badge`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`rfid`),
	ADD UNIQUE KEY `unica_codice` (`id_tipologia`,`codice`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `codice` (`codice`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_contratto` (`id_contratto`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`nome`,`id_anagrafica`,`id_contratto`,`rfid`);

-- | 030000002251

-- badge
-- tipologia: tabella gestita
ALTER TABLE `badge` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002300

-- banner
-- tipologia: tabella gestita
ALTER TABLE `banner`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_inserzionista` (`id_inserzionista`),
	ADD KEY `id_affiliazione` (`id_affiliazione`),
	ADD KEY `larghezza` (`larghezza`),
	ADD KEY `altezza` (`altezza`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`ordine`,`nome`,`id_inserzionista`,`id_affiliazione`,`larghezza`,`altezza`);

-- | 030000002301

-- banner
-- tipologia: tabella gestita
ALTER TABLE `banner` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002400

-- banner_azioni
-- tipologia: tabella gestita
-- verifica: 2022-07-21 10:22 Chiara GDL
ALTER TABLE `banner_azioni`
	ADD PRIMARY KEY (`id`), 
	ADD KEY `id_banner` (`id_banner`), 
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `azione` (`azione`),
	ADD KEY `timestamp_azione` (`timestamp_azione`),
	ADD KEY `token` (`token`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_pagina`,`id_banner`,`azione`,`timestamp_azione`,`token`);

-- | 030000002401

-- banner_azioni
-- tipologia: tabella gestita
ALTER TABLE `banner_azioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002500

-- banner_pagine
-- tipologia: tabella gestita
-- verifica: 2022-07-21 10:22 Chiara GDL
ALTER TABLE `banner_pagine`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_pagina`,`id_banner`), 
	ADD KEY `id_banner` (`id_banner`), 
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `se_presente` (`se_presente`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_pagina`,`id_banner`,`se_presente`);

-- | 030000002501

-- banner_pagine
-- tipologia: tabella gestita
ALTER TABLE `banner_pagine` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002600

-- banner_zone
-- tipologia: tabella gestita
-- verifica: 2022-08-04 10:22 Chiara GDL
ALTER TABLE `banner_zone`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_banner`,`id_zona`), 
	ADD KEY `ordine` (`ordine`), 
	ADD KEY `id_banner` (`id_banner`), 
	ADD KEY `id_zona` (`id_zona`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_banner`,`id_zona`);

-- | 030000002601

-- banner_zone
-- tipologia: tabella gestita
ALTER TABLE `banner_zone` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002650

-- barcode
-- tipologia: tabella gestita
ALTER TABLE `barcode`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `barcode` (`barcode`), 
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_udm` (`id_udm`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_articolo`,`id_prodotto`,`barcode`,`id_udm`,`quantita`);

-- | 030000002651

-- barcode
-- tipologia: tabella gestita
ALTER TABLE `barcode` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002700

-- campagne
ALTER TABLE `campagne`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_valuta` (`id_valuta`),
	ADD KEY `budget` (`budget`),
	ADD KEY `utm_campaign` (`utm_campaign`),
	ADD KEY `data_inizio` (`data_inizio`),
	ADD KEY `data_fine` (`data_fine`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`id_tipologia`,`ordine`,`codice`,`nome`,`id_valuta`,`budget`,`data_inizio`,`data_fine`);

-- | 030000002701

-- campagne
ALTER TABLE `campagne` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002900

-- caratteristiche
ALTER TABLE `caratteristiche`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD UNIQUE KEY `nome_id_genitore` (`nome`,`id_genitore`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `nome` (`nome`),
	ADD KEY `se_prodotti` (`se_prodotti`),
	ADD KEY `se_articoli` (`se_articoli`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`,`se_prodotti`,`se_articoli`,`se_immobili`,`se_edifici`,`se_indirizzi`,`se_vani`,`se_valutazioni`);

-- | 030000002901

-- caratteristiche
ALTER TABLE `caratteristiche` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002920

-- prodotti_caratteristiche
ALTER TABLE `prodotti_caratteristiche`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_prodotto`,`id_caratteristica`,`id_lingua`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_caratteristica` (`id_caratteristica`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_prodotto`,`id_caratteristica`,`id_lingua`);

-- | 030000002921

-- prodotti_caratteristiche
ALTER TABLE `prodotti_caratteristiche` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000002930

-- articoli_caratteristiche
ALTER TABLE `articoli_caratteristiche`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_articolo`,`id_caratteristica`,`id_lingua`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_caratteristica` (`id_caratteristica`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_articolo`,`id_caratteristica`,`id_lingua`,`se_assente`);

-- | 030000002931

-- articoli_caratteristiche
ALTER TABLE `articoli_caratteristiche` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003050

-- carrelli_articoli
ALTER TABLE `carrelli_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_carrello`,`id_articolo`,`destinatario_id_anagrafica`),
	ADD KEY `id_carrello` (`id_carrello`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_listino` (`id_listino`),
	ADD KEY `id_iva` (`id_iva`),
	ADD KEY `id_pagamento` (`id_pagamento`),
	ADD KEY `id_rinnovo` (`id_rinnovo`),
	ADD KEY `id_mastro_provenienza` (`id_mastro_provenienza`),
	ADD KEY `id_coupon` (`id_coupon`),
	ADD KEY `destinatario_id_tipologia_anagrafica` (`destinatario_id_tipologia_anagrafica`),
	ADD KEY `destinatario_id_anagrafica` (`destinatario_id_anagrafica`),
	ADD KEY `destinatario_id_account` (`destinatario_id_account`),
	ADD KEY `destinatario_id_comune` (`destinatario_id_comune`),
	ADD KEY `destinatario_id_provincia` (`destinatario_id_provincia`),
	ADD KEY `destinatario_id_stato` (`destinatario_id_stato`),
	ADD KEY `destinatario_id_comune_nascita` (`destinatario_id_comune_nascita`),
	ADD KEY `destinatario_id_provincia_nascita` (`destinatario_id_provincia_nascita`),
	ADD KEY `destinatario_id_stato_nascita` (`destinatario_id_stato_nascita`),
	ADD KEY `id_account_evasione` (`id_account_evasione`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_carrello`,`id_articolo`,`destinatario_id_anagrafica`);

-- | 030000003051

-- carrelli_articoli
ALTER TABLE `carrelli_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003060

-- carrelli_consensi
-- tipologia: tabella gestita
-- verifica: 2026-10-12 punto 6, riga 30
ALTER TABLE `carrelli_consensi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_carrello`,`id_consenso`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_carrello` (`id_carrello`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_account` (`id_account`),
	ADD KEY `id_consenso` (`id_consenso`),
	ADD KEY `se_prestato` (`se_prestato`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_carrello`,`id_anagrafica`,`id_account`,`id_consenso`,`se_prestato`);

-- | 030000003061

-- carrelli_consensi
-- tipologia: tabella gestita
ALTER TABLE `carrelli_consensi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003065

-- distinta
ALTER TABLE `distinta`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_articolo`,`id_componente`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_componente` (`id_componente`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_articolo`,`id_componente`,`quantita`);

-- | 030000003066

-- distinta
ALTER TABLE `distinta` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003070

-- carrelli_documenti
-- tipologia: tabella gestita
-- verifica: 2022-08-22 11:45 Chiara GDL
ALTER TABLE `carrelli_documenti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_carrello`,`id_documento`),
	ADD KEY `id_carrello` (`id_carrello`),  
	ADD KEY `id_documento` (`id_documento`),  
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`, `id_carrello`,  `id_documento`, `id_account_inserimento`, `id_account_aggiornamento` );

-- | 030000003071

-- carrelli_documenti
-- tipologia: tabella gestita
ALTER TABLE `carrelli_documenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003080

-- casse_previdenziali
-- tipologia: tabella standard
ALTER TABLE `casse_previdenziali`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `indice` (`id`,`codice`,`nome`);

-- | 030000003081

-- casse_previdenziali
-- tipologia: tabella standard
ALTER TABLE `casse_previdenziali` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003100

-- categorie_anagrafica
ALTER TABLE `categorie_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `se_lead` (`se_lead`),
	ADD KEY `se_prospect` (`se_prospect`),
	ADD KEY `se_cliente` (`se_cliente`),
	ADD KEY `se_fornitore` (`se_fornitore`),
	ADD KEY `se_produttore` (`se_produttore`),
	ADD KEY `se_corriere` (`se_corriere`),
	ADD KEY `se_collaboratore` (`se_collaboratore`),
	ADD KEY `se_interno` (`se_interno`),
	ADD KEY `se_esterno` (`se_esterno`),
	ADD KEY `se_concorrente` (`se_concorrente`),
	ADD KEY `se_partner` (`se_partner`),
	ADD KEY `se_gestita` (`se_gestita`),
	ADD KEY `se_amministrazione` (`se_amministrazione`),
	ADD KEY `se_produzione` (`se_produzione`),
	ADD KEY `se_commerciale` (`se_commerciale`),
	ADD KEY `se_logistica` (`se_logistica`),
	ADD KEY `se_annunci` (`se_annunci`),
	ADD KEY `se_contratti` (`se_contratti`),
	ADD KEY `se_didattica` (`se_didattica`),
	ADD KEY `se_immobili` (`se_immobili`),
	ADD KEY `se_notizie` (`se_notizie`),
	ADD KEY `se_organizzazioni` (`se_organizzazioni`),
	ADD KEY `se_progetti` (`se_progetti`),
	ADD KEY `se_relazioni` (`se_relazioni`),
	ADD KEY `se_risorse` (`se_risorse`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`,`se_lead`,`se_prospect`,`se_cliente`,`se_fornitore`,`se_produttore`,`se_corriere`,`se_collaboratore`,`se_interno`,`se_esterno`,`se_concorrente`,`se_partner`);

-- | 030000003101

-- categorie_anagrafica
ALTER TABLE `categorie_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003300

-- categorie_annunci
ALTER TABLE `categorie_annunci`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`,`id_sito`,`id_pagina`);

-- | 030000003301

-- categorie_annunci
ALTER TABLE `categorie_annunci` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003400

-- categorie_conversazioni
ALTER TABLE `categorie_conversazioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`);

-- | 030000003401

-- categorie_conversazioni
ALTER TABLE `categorie_conversazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003500

-- categorie_marchi
ALTER TABLE `categorie_marchi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`,`id_sito`,`id_pagina`);

-- | 030000003501

-- categorie_marchi
ALTER TABLE `categorie_marchi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003700

-- categorie_notizie
ALTER TABLE `categorie_notizie`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`,`id_sito`,`id_pagina`);

-- | 030000003701

-- categorie_notizie
ALTER TABLE `categorie_notizie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000003900

-- categorie_prodotti
ALTER TABLE `categorie_prodotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`,`id_sito`,`id_pagina`);

-- | 030000003901

-- categorie_prodotti
ALTER TABLE `categorie_prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000004300

-- categorie_progetti
ALTER TABLE `categorie_progetti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `se_ordinario` (`se_ordinario`),
	ADD KEY `se_straordinario` (`se_straordinario`),
	ADD KEY `se_disciplina` (`se_disciplina`),
	ADD KEY `se_classe` (`se_classe`),
	ADD KEY `se_fascia` (`se_fascia`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`,`id_sito`,`id_pagina`);

-- | 030000004301

-- categorie_progetti
ALTER TABLE `categorie_progetti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000004500

-- categorie_risorse
ALTER TABLE `categorie_risorse`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`,`id_sito`,`id_pagina`);

-- | 030000004501

-- categorie_risorse
ALTER TABLE `categorie_risorse` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000004600

-- causali
ALTER TABLE `causali`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `se_trasporto` (`se_trasporto`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`nome`,`se_trasporto`);

-- | 030000004601

-- causali
ALTER TABLE `causali` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000004700

-- certificazioni
ALTER TABLE `certificazioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`nome`);

-- | 030000004701

-- certificazioni
ALTER TABLE `certificazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT; 

-- | 030000004800

-- chiavi
ALTER TABLE `chiavi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `seriale` (`seriale`),
	ADD KEY `id_licenza` (`id_licenza`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`nome`,`id_licenza`,`seriale`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000004801

-- chiavi
ALTER TABLE `chiavi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000005000

-- classi_energetiche
ALTER TABLE `classi_energetiche`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `nome` (`nome`),
	ADD KEY `indice` (`id`,`nome`,`ep_min`,`ep_max`,`hex`);

-- | 030000005001

-- classi_energetiche
ALTER TABLE `classi_energetiche` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000005050

-- colli
ALTER TABLE `colli`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `codice` (`codice`),
	ADD KEY `sscc` (`sscc`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_documento` (`id_documento`),
	ADD KEY `id_mittente` (`id_mittente`),
	ADD KEY `id_destinatario` (`id_destinatario`),
	ADD KEY `id_mastro` (`id_mastro`),
	ADD KEY `id_udm_dimensioni` (`id_udm_dimensioni`),
	ADD KEY `id_udm_peso` (`id_udm_peso`),
	ADD KEY `id_udm_volume` (`id_udm_volume`),
	ADD KEY `indice` (`id`,`id_genitore`,`id_tipologia`,`ordine`,`codice`,`nome`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000005051

-- colli
ALTER TABLE `colli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000005100

-- colori
ALTER TABLE `colori`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `unica_css` (`codice_css`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`codice_css`,`hex`);

-- | 030000005101

-- colori
ALTER TABLE `colori` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000005300

-- comuni
ALTER TABLE `comuni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_istat` (`codice_istat`),
	ADD UNIQUE KEY `unica_catasto` (`codice_catasto`),
	ADD KEY `id_provincia` (`id_provincia`),
	ADD KEY `id_successore` (`id_successore`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `indice` (`id`,`nome`,`id_provincia`,`codice_istat`,`codice_catasto`);

-- | 030000005301

-- comuni
ALTER TABLE `comuni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000006000

-- condizioni_pagamento
-- tipologia: tabella standard
ALTER TABLE `condizioni_pagamento`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `indice` (`id`,`codice`,`nome`);

-- | 030000006001

-- condizioni_pagamento
-- tipologia: tabella standard
ALTER TABLE `condizioni_pagamento` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000006050

-- condizioni
ALTER TABLE `condizioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `se_asset` (`se_asset`),
	ADD KEY `se_catalogo` (`se_catalogo`),
	ADD KEY `se_immobili` (`se_immobili`),
	ADD KEY `indice` (`id`,`nome`,`se_asset`,`se_catalogo`,`se_immobili`);

-- | 030000006051

-- condizioni
ALTER TABLE `condizioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000006200

-- consensi
ALTER TABLE `consensi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `indice` (`id`,`codice`,`nome`);

-- | 030000006201

-- consensi
ALTER TABLE `consensi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000006300

-- consensi_moduli
ALTER TABLE `consensi_moduli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_consenso`,`id_lingua`,`modulo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `id_consenso` (`id_consenso`),
	ADD KEY `modulo` (`modulo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`nome`,`id_lingua`,`id_consenso`,`modulo`);

-- | 030000006301

-- consensi_moduli
ALTER TABLE `consensi_moduli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000006500

-- consensi_contatti
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 51
ALTER TABLE `consensi_contatti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_contatto`,`id_consenso`,`modulo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_contatto` (`id_contatto`),
	ADD KEY `id_consenso` (`id_consenso`),
	ADD KEY `modulo` (`modulo`),
	ADD KEY `se_prestato` (`se_prestato`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_contatto`,`id_consenso`,`modulo`,`se_prestato`);

-- | 030000006501

-- consensi_contatti
ALTER TABLE `consensi_contatti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000006700

-- contatti
ALTER TABLE `contatti`
	ADD PRIMARY KEY (`id`), 
	ADD KEY `id_tipologia` (`id_tipologia`), 
	ADD KEY `nome` (`nome`), 
	ADD KEY `id_anagrafica` (`id_anagrafica`), 
	ADD KEY `id_campagna` (`id_campagna`),
	ADD KEY `id_sito` (`id_sito`),	
	ADD KEY `utm_id` ( `utm_id` ),
	ADD KEY `utm_source` ( `utm_source` ),
	ADD KEY `utm_medium` ( `utm_medium` ),
	ADD KEY `utm_campaign` ( `utm_campaign` ),
	ADD KEY `utm_term` ( `utm_term` ),
	ADD KEY `utm_content` ( `utm_content` ),
	ADD KEY `modulo` (`modulo`), 
	ADD KEY `timestamp_contatto` (`timestamp_contatto`), 
	ADD KEY `id_account_archiviazione` (`id_account_archiviazione`), 
	ADD KEY `data_archiviazione` (`data_archiviazione`), 
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`, `id_tipologia`, `nome`, `id_anagrafica`, `id_campagna`, `id_sito`, `modulo`, `timestamp_contatto`);

-- | 030000006701

-- contatti
ALTER TABLE `contatti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000006900

-- contenuti
ALTER TABLE `contenuti`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica_anagrafica` (`id_anagrafica`,`id_lingua`),
	ADD UNIQUE KEY `unica_prodotto` (`id_prodotto`,`id_lingua`),
	ADD UNIQUE KEY `unica_articolo` (`id_articolo`,`id_lingua`),
	ADD UNIQUE KEY `unica_categoria_prodotti` (`id_categoria_prodotti`,`id_lingua`),
	ADD UNIQUE KEY `unica_caratteristica` (`id_caratteristica`,`id_lingua`),
	ADD UNIQUE KEY `unica_marchio` (`id_marchio`,`id_lingua`),
	ADD UNIQUE KEY `unica_categoria_marchi` (`id_categoria_marchi`,`id_lingua`),
	ADD UNIQUE KEY `unica_file` (`id_file`,`id_lingua`),
	ADD UNIQUE KEY `unica_immagine` (`id_immagine`,`id_lingua`),
	ADD UNIQUE KEY `unica_video` (`id_video`,`id_lingua`),
	ADD UNIQUE KEY `unica_audio` (`id_audio`,`id_lingua`),
	ADD UNIQUE KEY `unica_risorsa` (`id_risorsa`,`id_lingua`),
	ADD UNIQUE KEY `unica_categoria_risorse` (`id_categoria_risorse`,`id_lingua`),
	ADD UNIQUE KEY `unica_pagina` (`id_pagina`,`id_lingua`),
	ADD UNIQUE KEY `unica_popup` (`id_popup`,`id_lingua`),
	ADD UNIQUE KEY `unica_indirizzo` (`id_indirizzo`,`id_lingua`),
	ADD UNIQUE KEY `unica_notizia` (`id_notizia`,`id_lingua`),
	ADD UNIQUE KEY `unica_categoria_notizie` (`id_categoria_notizie`,`id_lingua`),
	ADD UNIQUE KEY `unica_template` (`id_template`,`id_lingua`),
	ADD UNIQUE KEY `unica_colore` (`id_colore`,`id_lingua`),
	ADD UNIQUE KEY `unica_banner` (`id_banner`,`id_lingua`),
	ADD UNIQUE KEY `unica_edificio` (`id_edificio`,`id_lingua`),
	ADD UNIQUE KEY `unica_immobile` (`id_immobile`,`id_lingua`),
	ADD UNIQUE KEY `unica_vano` (`id_vano`,`id_lingua`),
	ADD UNIQUE KEY `unica_annuncio` (`id_annuncio`,`id_lingua`),
	ADD UNIQUE KEY `unica_categoria_annunci` (`id_categoria_annunci`,`id_lingua`),
	ADD UNIQUE KEY `unica_mailing` (`id_mailing`,`id_lingua`),
	ADD UNIQUE KEY `unica_progetto` (`id_progetto`,`id_lingua`),
	ADD UNIQUE KEY `unica_categoria_progetti` (`id_categoria_progetti`,`id_lingua`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `indice` (`id`,`id_lingua`,`title`,`h1`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000006901

-- contenuti
ALTER TABLE `contenuti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;


-- | 030000007100

-- continenti
ALTER TABLE `continenti`
	ADD PRIMARY KEY (`id`),
	ADD KEY `codice` (`codice`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `indice` (`id`,`codice`,`nome`);

-- | 030000007101

-- continenti
ALTER TABLE `continenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000007200

-- contratti
ALTER TABLE `contratti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` ( `codice` ),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_account_archiviazione` (`id_account_archiviazione`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` ( `id`, `id_tipologia`, `codice`, `nome`, `id_immobile`, `id_progetto`, `data_archiviazione` );

-- | 030000007201

-- contratti
ALTER TABLE `contratti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000007400

-- contratti_progetti
ALTER TABLE `contratti_progetti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_contratto`, `id_progetto`, `id_ruolo`),
	ADD KEY `id_contratto` (`id_contratto`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `id_account_archiviazione` (`id_account_archiviazione`),
	ADD KEY `indice` (`id`, `id_contratto`, `id_progetto`, `id_ruolo`, `ordine`);

-- | 030000007401

-- contratti_progetti
ALTER TABLE `contratti_progetti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000007500

-- conversazioni
-- tipologia: tabella gestita
-- verifica: 2022-08-31 11:50 Chiara GDL
ALTER TABLE `conversazioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` ( `codice` ),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_annuncio` (`id_annuncio`),
	ADD KEY `timestamp_apertura` (`timestamp_apertura`),
	ADD KEY `timestamp_chiusura` (`timestamp_chiusura`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` ( `id`, `codice`, `nome`, `id_annuncio`, `timestamp_apertura`, `timestamp_chiusura` );

-- | 030000007501

-- conversazioni
-- tipologia: tabella gestita
ALTER TABLE `conversazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000007600

-- conversazioni_account
-- tipologia: tabella gestita
ALTER TABLE `conversazioni_account`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_conversazione`,`id_account`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_conversazione` (`id_conversazione`),
	ADD KEY `id_account` (`id_account`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `timestamp_lettura` (`timestamp_lettura`), 
	ADD KEY `timestamp_entrata` (`timestamp_entrata`), 
	ADD KEY `timestamp_uscita` (`timestamp_uscita`), 
	ADD KEY `indice` (`id`,`ordine`,`id_conversazione`,`id_account`,`id_ruolo`,`timestamp_lettura`,`timestamp_entrata`,`timestamp_uscita`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000007601

-- conversazioni_account
-- tipologia: tabella gestita
ALTER TABLE `conversazioni_account` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000007700

-- conversazioni_categorie
ALTER TABLE `conversazioni_categorie`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_conversazione`,`id_categoria`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_conversazione` (`id_conversazione`),
	ADD KEY `id_categoria` (`id_categoria`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_conversazione`,`id_categoria`);

-- | 030000007701

-- conversazioni_categorie
ALTER TABLE `conversazioni_categorie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000007800

-- corrispondenza
ALTER TABLE `corrispondenza`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_mittente` (`id_mittente`),
	ADD KEY `id_organizzazione_mittente` (`id_organizzazione_mittente`),
	ADD KEY `id_commesso` (`id_commesso`),
	ADD KEY `destinatario_id_anagrafica` (`destinatario_id_anagrafica`),
	ADD KEY `destinatario_id_tipologia_anagrafica` (`destinatario_id_tipologia_anagrafica`),
	ADD KEY `destinatario_id_comune` (`destinatario_id_comune`),
	ADD KEY `destinatario_id_provincia` (`destinatario_id_provincia`),
	ADD KEY `destinatario_id_stato` (`destinatario_id_stato`),
	ADD KEY `id_formato` (`id_formato`),
	ADD KEY `id_peso` (`id_peso`),
	ADD KEY `id_udm_peso` (`id_udm_peso`),
	ADD KEY `id_distinta_spedizione` (`id_distinta_spedizione`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`nome`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000007801

-- corrispondenza
ALTER TABLE `corrispondenza` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000007900

-- costi_contratti
ALTER TABLE `costi_contratti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_contratto`,`id_tipologia`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_contratto` (`id_contratto`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`id_contratto`,`costo_orario`);

-- | 030000007901

-- costi_contratti
ALTER TABLE `costi_contratti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000008000

-- coupon
ALTER TABLE `coupon`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `causale_id_contratto` (`causale_id_contratto`),
	ADD KEY `causale_id_rinnovo` (`causale_id_rinnovo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`codice`,`nome`,`id_anagrafica`,`sconto_percentuale`,`sconto_fisso`,`se_multiuso`,`se_globale`,`se_vincolato`,`timestamp_inizio`,`timestamp_fine`);

-- | 030000008001

-- coupon
ALTER TABLE `coupon` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000008100

-- coupon_articoli
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 62
ALTER TABLE `coupon_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_coupon`,`id_articolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_coupon` (`id_coupon`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `gruppo_alternative` (`gruppo_alternative`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_coupon`,`id_articolo`,`gruppo_alternative`);

-- | 030000008101

-- coupon_articoli
-- tipologia: tabella gestita
ALTER TABLE `coupon_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000008200

-- coupon_categorie_prodotti
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 63
ALTER TABLE `coupon_categorie_prodotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_coupon`,`id_categoria`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_coupon` (`id_coupon`),
	ADD KEY `id_categoria` (`id_categoria`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_coupon`,`id_categoria`);

-- | 030000008201

-- coupon_categorie_prodotti
-- tipologia: tabella gestita
ALTER TABLE `coupon_categorie_prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000008400
 
-- coupon_listini
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 64
ALTER TABLE `coupon_listini`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_coupon`,`id_listino`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_coupon` (`id_coupon`),
	ADD KEY `id_listino` (`id_listino`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_coupon`,`id_listino`);

-- | 030000008401

-- coupon_listini
-- tipologia: tabella gestita
ALTER TABLE `coupon_listini` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000008600

-- coupon_marchi
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 65
ALTER TABLE `coupon_marchi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_coupon`,`id_marchio`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_coupon` (`id_coupon`),
	ADD KEY `id_marchio` (`id_marchio`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_coupon`,`id_marchio`);

-- | 030000008601

-- coupon_marchi
-- tipologia: tabella gestita
ALTER TABLE `coupon_marchi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000008800

-- coupon_prodotti
-- tipologia: tabella gestita
-- verifica: 2026-10-13 punto 6, riga 66
ALTER TABLE `coupon_prodotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_coupon`,`id_prodotto`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_coupon` (`id_coupon`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_coupon`,`id_prodotto`);

-- | 030000008801

-- coupon_prodotti
-- tipologia: tabella gestita
ALTER TABLE `coupon_prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000008900

-- crediti
-- tipologia: tabella gestita
-- verifica: 2026-10-14 punto 6, riga 67
ALTER TABLE `crediti`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_pianificazione` (`id_pianificazione`),
	ADD KEY `id_documenti_articolo` (`id_documenti_articolo`),
	ADD KEY `id_account_emittente` (`id_account_emittente`),
	ADD KEY `id_account_destinatario` (`id_account_destinatario`),
	ADD KEY `id_mastro_provenienza` (`id_mastro_provenienza`),
	ADD KEY `id_mastro_destinazione` (`id_mastro_destinazione`),
	ADD KEY `data` (`data`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`nome`,`id_pianificazione`,`id_documenti_articolo`,`id_account_emittente`,`id_account_destinatario`,`id_mastro_provenienza`,`id_mastro_destinazione`,`quantita`,`data`);

-- | 030000008901

-- crediti
-- tipologia: tabella gestita
ALTER TABLE `crediti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000008950

-- dichiarazioni_intento
-- tipologia: tabella gestita
-- verifica: 2026-10-14 punto 6, riga 68
ALTER TABLE `dichiarazioni_intento`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`protocollo`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `data_protocollo` (`data_protocollo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_anagrafica`,`protocollo`,`data_protocollo`,`anno`,`data_inizio`,`data_fine`,`importo`);

-- | 030000008951

-- dichiarazioni_intento
ALTER TABLE `dichiarazioni_intento` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000008970

-- diritti
-- tipologia: tabella standard
ALTER TABLE `diritti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `indice` (`id`,`nome`);

-- | 030000008971

-- diritti
-- tipologia: tabella standard
ALTER TABLE `diritti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000009000

-- disponibilita
ALTER TABLE `disponibilita`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `se_catalogo` (`se_catalogo`),
	ADD KEY `se_immobili` (`se_immobili`),
	ADD KEY `indice` (`id`,`nome`,`se_catalogo`,`se_immobili`);

-- | 030000009001

-- disponibilita
ALTER TABLE `disponibilita` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000009800

-- documenti
ALTER TABLE `documenti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_emittente`,`id_tipologia`,`numero`,`sezionale`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD UNIQUE KEY `unica_codice_archivium` (`codice_archivium`),
	ADD UNIQUE KEY `unica_codice_sdi` (`codice_sdi`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_emittente` (`id_emittente`),
	ADD KEY `id_referente_emittente` (`id_referente_emittente`),
	ADD KEY `id_sede_emittente` (`id_sede_emittente`),
	ADD KEY `id_destinatario` (`id_destinatario`),
	ADD KEY `id_sede_destinatario` (`id_sede_destinatario`),
	ADD KEY `id_destinatario_spedizione` (`id_destinatario_spedizione`),
	ADD KEY `id_sede_destinatario_spedizione` (`id_sede_destinatario_spedizione`),
	ADD KEY `id_condizione_pagamento` (`id_condizione_pagamento`),
	ADD KEY `cig` (`cig`),
	ADD KEY `cup` (`cup`),
	ADD KEY `id_coupon` (`id_coupon`),
	ADD KEY `id_carrello` (`id_carrello`),
	ADD KEY `id_carrelli_articoli` (`id_carrelli_articoli`),
	ADD KEY `id_mastro_provenienza` (`id_mastro_provenienza`),
	ADD KEY `id_mastro_destinazione` (`id_mastro_destinazione`),
	ADD KEY `id_causale` (`id_causale`),
	ADD KEY `id_trasportatore` (`id_trasportatore`),
	ADD KEY `porto` (`porto`),
	ADD KEY `id_pianificazione` (`id_pianificazione`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_account_archiviazione` (`id_account_archiviazione`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `tipologia_data` (`id_tipologia`,`data`),
	ADD KEY `indice` (`id`,`id_tipologia`,`numero`,`sezionale`,`data`,`id_emittente`,`id_sede_emittente`,`id_destinatario`,`id_sede_destinatario`,`id_coupon`,`id_carrelli_articoli`);

-- | 030000009801

-- documenti
ALTER TABLE `documenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000010000

-- documenti_articoli
ALTER TABLE `documenti_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_tipologia_documento` (`id_tipologia_documento`),
	ADD KEY `id_caratteristica` (`id_caratteristica`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_documento` (`id_documento`),
	ADD KEY `id_missione` (`id_missione`),
	ADD KEY `id_packing_list` (`id_packing_list`),
	ADD KEY `id_emittente` (`id_emittente`),
	ADD KEY `id_destinatario` (`id_destinatario`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_lotto` (`id_lotto`),
	ADD KEY `id_matricola` (`id_matricola`),
	ADD KEY `id_udm` (`id_udm`),
	ADD KEY `id_mastro_provenienza` (`id_mastro_provenienza`),
	ADD KEY `id_mastro_destinazione` (`id_mastro_destinazione`),
	ADD KEY `id_collo` (`id_collo`),
	ADD KEY `id_listino` (`id_listino`),
	ADD KEY `id_carrello` (`id_carrello`),
	ADD KEY `id_carrelli_articoli` (`id_carrelli_articoli`),
	ADD KEY `id_rinnovo` (`id_rinnovo`),
	ADD KEY `id_reparto` (`id_reparto`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_todo` (`id_todo`),
	ADD KEY `id_attivita` (`id_attivita`),
	ADD KEY `id_pianificazione` (`id_pianificazione`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `data` (`data`),
	ADD KEY `quantita` (`quantita`),
	ADD KEY `costo_netto_totale` (`costo_netto_totale`),
	ADD KEY `importo_netto_totale` (`importo_netto_totale`),
	ADD KEY `importo_lordo_totale` (`importo_lordo_totale`),
	ADD KEY `importo_lordo_finale` (`importo_lordo_finale`),
	ADD KEY `indice` (`id`,`id_genitore`,`id_tipologia_documento`,`ordine`,`id_documento`,`data`,`id_emittente`,`id_destinatario`,`id_reparto`,`id_progetto`,`id_todo`,`id_attivita`,`id_articolo`,`id_mastro_provenienza`,`id_mastro_destinazione`,`id_carrello`),
	ADD KEY `indice_progetto_quantita` (`id`,`id_genitore`,`id_tipologia_documento`,`ordine`,`id_documento`,`data`,`id_emittente`,`id_destinatario`,`id_reparto`,`id_progetto`,`id_articolo`,`id_mastro_provenienza`,`id_mastro_destinazione`,`id_udm`,`quantita`),
	ADD KEY `indice_progetto_valore` (`id`,`id_genitore`,`id_tipologia_documento`,`ordine`,`id_documento`,`data`,`id_emittente`,`id_destinatario`,`id_reparto`,`id_progetto`,`id_articolo`,`id_mastro_provenienza`,`id_mastro_destinazione`,`id_listino`,`importo_netto_totale`,`id_matricola`),
	ADD KEY `indice_todo_quantita` (`id`,`id_genitore`,`id_tipologia_documento`,`ordine`,`id_documento`,`data`,`id_emittente`,`id_destinatario`,`id_reparto`,`id_todo`,`id_articolo`,`id_mastro_provenienza`,`id_mastro_destinazione`,`id_udm`,`quantita`),
	ADD KEY `indice_todo_valore` (`id`,`id_genitore`,`id_tipologia_documento`,`ordine`,`id_documento`,`data`,`id_emittente`,`id_destinatario`,`id_reparto`,`id_todo`,`id_articolo`,`id_mastro_provenienza`,`id_mastro_destinazione`,`id_listino`,`importo_netto_totale`,`id_matricola`),
	ADD KEY `indice_attivita_quantita` (`id`,`id_genitore`,`id_tipologia_documento`,`ordine`,`id_documento`,`data`,`id_emittente`,`id_destinatario`,`id_reparto`,`id_attivita`,`id_articolo`,`id_mastro_provenienza`,`id_mastro_destinazione`,`id_udm`,`quantita`),
	ADD KEY `indice_attivita_valore` (`id`,`id_genitore`,`id_tipologia_documento`,`ordine`,`id_documento`,`data`,`id_emittente`,`id_destinatario`,`id_reparto`,`id_attivita`,`id_articolo`,`id_mastro_provenienza`,`id_mastro_destinazione`,`id_listino`,`importo_netto_totale`,`id_matricola`);

-- | 030000010001

-- documenti_articoli
ALTER TABLE `documenti_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000010050

-- documenti_casse_previdenziali
-- tipologia: tabella gestita
ALTER TABLE `documenti_casse_previdenziali`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_documento`,`id_cassa_previdenziale`,`id_iva`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_documento` (`id_documento`),
	ADD KEY `id_cassa_previdenziale` (`id_cassa_previdenziale`),
	ADD KEY `id_iva` (`id_iva`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_documento`,`id_cassa_previdenziale`,`aliquota`,`imponibile`,`importo`,`id_iva`,`se_ritenuta`);

-- | 030000010051

-- documenti_casse_previdenziali
-- tipologia: tabella gestita
ALTER TABLE `documenti_casse_previdenziali` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000010100

-- documenti_ritenute
-- tipologia: tabella gestita
ALTER TABLE `documenti_ritenute`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_documento`,`id_ritenuta`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_documento` (`id_documento`),
	ADD KEY `id_ritenuta` (`id_ritenuta`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_documento`,`id_ritenuta`,`aliquota`,`causale_pagamento`,`importo`);

-- | 030000010101

-- documenti_ritenute
-- tipologia: tabella gestita
ALTER TABLE `documenti_ritenute` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000012000

-- edifici
-- tipologia: tabella gestita
-- verifica: 2026-10-15 punto 6, riga 74
ALTER TABLE `edifici`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_indirizzo` (`id_indirizzo`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`, `id_genitore`, `id_tipologia`, `codice`, `nome`, `id_indirizzo`);

-- | 030000012001

-- edifici
-- tipologia: tabella gestita
ALTER TABLE `edifici`  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000012010

-- edifici_anagrafica
ALTER TABLE `edifici_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_edificio`,`id_anagrafica`,`id_ruolo`),
	ADD KEY `id_edificio` (`id_edificio`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_edificio`,`id_anagrafica`,`id_ruolo`);

-- | 030000012011

-- edifici_anagrafica
ALTER TABLE `edifici_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000012050

-- edifici_caratteristiche
ALTER TABLE `edifici_caratteristiche`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_edificio`,`id_caratteristica`,`id_lingua`),
	ADD KEY `id_edificio` (`id_edificio`),
	ADD KEY `id_caratteristica` (`id_caratteristica`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_edificio`,`id_caratteristica`,`id_lingua`,`se_assente`);

-- | 030000012051

-- edifici_caratteristiche
ALTER TABLE `edifici_caratteristiche` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015000

-- file
ALTER TABLE `file`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_anagrafica` (`id_anagrafica`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_annuncio` (`id_annuncio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_prodotto` (`id_prodotto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_articolo` (`id_articolo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_indirizzo` (`id_indirizzo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_progetto` (`id_progetto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_contratto` (`id_contratto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_todo` (`id_todo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_immobile` (`id_immobile`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_vano` (`id_vano`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_mailing` (`id_mailing`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_documento` (`id_documento`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_documenti_articoli` (`id_documenti_articoli`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_pagina` (`id_pagina`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_prodotti` (`id_categoria_prodotti`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_marchio` (`id_marchio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_marchi` (`id_categoria_marchi`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_risorsa` (`id_risorsa`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_risorse` (`id_categoria_risorse`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_notizia` (`id_notizia`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_notizie` (`id_categoria_notizie`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_annunci` (`id_categoria_annunci`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_progetti` (`id_categoria_progetti`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_edificio` (`id_edificio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_valutazione` (`id_valutazione`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_licenza` (`id_licenza`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_anagrafica_certificazioni` (`id_anagrafica_certificazioni`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_template` (`id_template`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_rinnovo` (`id_rinnovo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_valutazione_certificazioni` (`id_valutazione_certificazioni`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_mail_out` (`id_mail_out`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_mail_sent` (`id_mail_sent`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_attivita` (`id_attivita`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_audio` (`id_audio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_video` (`id_video`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_immagine` (`id_immagine`,`id_ruolo`,`id_lingua`,`path`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `path` (`path`),
	ADD KEY `url` (`url`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`nome`,`id_lingua`,`id_ruolo`,`path`,`url`);

-- | 030000015001

-- file
ALTER TABLE `file` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015100

-- formati_tipologie_corrispondenza
ALTER TABLE `formati_tipologie_corrispondenza`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_udm_dimensioni` (`id_udm_dimensioni`),
	ADD KEY `indice` (`id`,`id_tipologia`,`nome`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000015101

-- formati_tipologie_corrispondenza
ALTER TABLE `formati_tipologie_corrispondenza` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015120

-- funnel
ALTER TABLE `funnel`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `id_campagna` (`id_campagna`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`nome`,`id_campagna`);

-- | 030000015121

-- funnel
-- tipologia: tabella gestita
ALTER TABLE `funnel` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015150

-- giorni
ALTER TABLE `giorni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `indice` (`id`,`nome`);

-- | 030000015151

-- giorni
ALTER TABLE `giorni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015200

-- gruppi
ALTER TABLE `gruppi`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `nome` (`nome`),
	ADD KEY `id_genitore` (`id_genitore`), 
	ADD KEY `id_organizzazione` (`id_organizzazione`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`id_genitore`,`id_organizzazione`,`nome`);

-- | 030000015201

-- gruppi
ALTER TABLE `gruppi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015400

-- iban
ALTER TABLE `iban`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`iban`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_anagrafica` (`id_anagrafica`), 
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_anagrafica`,`intestazione`,`iban`);

-- | 030000015401

-- iban
ALTER TABLE `iban` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015600

-- immagini
ALTER TABLE `immagini`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_anagrafica` (`id_anagrafica`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_annuncio` (`id_annuncio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_prodotto` (`id_prodotto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_articolo` (`id_articolo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_contatto` (`id_contatto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_indirizzo` (`id_indirizzo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_progetto` (`id_progetto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_contratto` (`id_contratto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_immobile` (`id_immobile`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_vano` (`id_vano`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_pagina` (`id_pagina`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_file` (`id_file`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_prodotti` (`id_categoria_prodotti`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_marchio` (`id_marchio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_marchi` (`id_categoria_marchi`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_risorsa` (`id_risorsa`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_risorse` (`id_categoria_risorse`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_notizia` (`id_notizia`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_notizie` (`id_categoria_notizie`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_annunci` (`id_categoria_annunci`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_progetti` (`id_categoria_progetti`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_edificio` (`id_edificio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_valutazione` (`id_valutazione`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_rinnovo` (`id_rinnovo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_banner` (`id_banner`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_audio` (`id_audio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_video` (`id_video`,`id_ruolo`,`id_lingua`,`path`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `path` (`path`),
	ADD KEY `path_alternativo` (`path_alternativo`),
	ADD KEY `token` (`token`),
	ADD KEY `timestamp_scalamento` (`timestamp_scalamento`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`nome`,`id_lingua`,`id_ruolo`,`path`,`path_alternativo`,`token`,`timestamp_scalamento`);

-- | 030000015601

-- immagini
ALTER TABLE `immagini` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015700

-- immobili
ALTER TABLE `immobili`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_tipologia`,`id_edificio`,`scala`,`piano`,`interno`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_edificio` (`id_edificio`),
	ADD KEY `nome` (`nome`),
	ADD KEY `scala` (`scala`),
	ADD KEY `piano` (`piano`),
	ADD KEY `interno` (`interno`),
	ADD KEY `catasto_foglio` (`catasto_foglio`),
	ADD KEY `catasto_particella` (`catasto_particella`),
	ADD KEY `catasto_sub` (`catasto_sub`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`nome`,`id_edificio`);

-- | 030000015701

-- immobili
ALTER TABLE `immobili` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015710

-- immobili_anagrafica
ALTER TABLE `immobili_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_immobile`,`id_anagrafica`,`id_ruolo`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_immobile`,`id_anagrafica`,`id_ruolo`);

-- | 030000015711

-- immobili_anagrafica
ALTER TABLE `immobili_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015750

-- immobili_caratteristiche
ALTER TABLE `immobili_caratteristiche`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_immobile`,`id_caratteristica`,`id_lingua`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `id_caratteristica` (`id_caratteristica`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_immobile`,`id_caratteristica`,`id_lingua`,`se_assente`);

-- | 030000015751

-- immobili_caratteristiche
ALTER TABLE `immobili_caratteristiche` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015800

-- indirizzi
ALTER TABLE `indirizzi`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_comune`,`indirizzo`,`civico`,`cap`),
	ADD KEY `id_tipologia` (`id_tipologia`), 
	ADD KEY `id_comune` (`id_comune`), 
	ADD KEY `id_zona` (`id_zona`),
	ADD KEY `timestamp_geolocalizzazione` (`timestamp_geolocalizzazione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`id_comune`,`indirizzo`,`civico`,`cap`,`timestamp_geolocalizzazione`);

-- | 030000015801

-- indirizzi
ALTER TABLE `indirizzi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000015850

-- indirizzi_caratteristiche
ALTER TABLE `indirizzi_caratteristiche`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_indirizzo`,`id_caratteristica`,`id_lingua`),
	ADD KEY `id_indirizzo` (`id_indirizzo`),
	ADD KEY `id_caratteristica` (`id_caratteristica`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_indirizzo`,`id_caratteristica`,`id_lingua`,`se_assente`);

-- | 030000015851

-- indirizzi_caratteristiche
ALTER TABLE `indirizzi_caratteristiche` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000016000

-- iva
ALTER TABLE `iva`
	ADD PRIMARY KEY (`id`),
	ADD KEY `codice` (`codice`),
	ADD KEY `aliquota` (`aliquota`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `indice` (`id`,`codice`,`nome`,`aliquota`,`data_archiviazione`);

-- | 030000016001

-- iva
ALTER TABLE `iva` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000016200

-- job
ALTER TABLE `job`
	ADD PRIMARY KEY (`id`),
	ADD KEY `token` (`token`),
	ADD KEY `timestamp_apertura` (`timestamp_apertura`),
	ADD KEY `timestamp_esecuzione` (`timestamp_esecuzione`),
	ADD KEY `timestamp_completamento` (`timestamp_completamento`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`nome`,`job`,`totale`,`corrente`,`iterazioni`,`delay`,`token`,`timestamp_apertura`,`timestamp_esecuzione`,`timestamp_completamento`);

-- | 030000016201

-- job
ALTER TABLE `job` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000016700

-- licenze_software
-- tipologia: tabella gestita
-- verifica: 2026-10-16 punto 6, riga 88
ALTER TABLE `licenze_software`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_licenza`,`id_software`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_licenza` (`id_licenza`),
	ADD KEY `id_software` (`id_software`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_licenza`,`id_software`);

-- | 030000016701

-- licenze_software
-- tipologia: tabella gestita
ALTER TABLE `licenze_software` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000016800

-- lingue
ALTER TABLE `lingue`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_nome` (`nome`),
	ADD KEY `iso6391alpha2` (`iso6391alpha2`),
	ADD KEY `iso6393alpha3` (`iso6393alpha3`),
	ADD UNIQUE KEY `unica_ietf` (`ietf`),
	ADD KEY `indice` (`id`,`nome`,`iso6391alpha2`,`iso6393alpha3`,`ietf`);

-- | 030000016801

-- lingue
ALTER TABLE `lingue` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000017000

-- liste
ALTER TABLE `liste`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`codice`,`nome`);


-- | 030000017001

-- liste
ALTER TABLE `liste` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000017100

-- liste_mail
ALTER TABLE `liste_mail`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_lista`,`id_mail`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_lista` (`id_lista`),
	ADD KEY `id_mail` (`id_mail`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_lista`,`id_mail`);

-- | 030000017101

-- liste_mail
ALTER TABLE `liste_mail` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000017200

-- listini
ALTER TABLE `listini`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD UNIQUE KEY `unica` (`id_valuta`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_emittente` (`id_emittente`),
	ADD KEY `id_valuta` (`id_valuta`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`id_tipologia`,`codice`,`nome`);

-- | 030000017201

-- listini
ALTER TABLE `listini` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000017400

-- listini_clienti
ALTER TABLE `listini_clienti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_listino`,`id_cliente`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_listino` (`id_listino`),
	ADD KEY `id_cliente` (`id_cliente`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_listino`,`id_cliente`);

-- | 030000017401

-- listini_clienti
ALTER TABLE `listini_clienti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000017490

-- listini_zone
ALTER TABLE `listini_zone`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_listino`,`id_zona`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_listino` (`id_listino`),
	ADD KEY `id_zona` (`id_zona`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_listino`,`id_zona`);

-- | 030000017491

-- listini_zone
ALTER TABLE `listini_zone` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000017800

-- lotti
-- tipologia: tabella gestita
-- verifica: 2026-10-20 punto 6, riga 108
ALTER TABLE `lotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_articolo`,`codice`),
	ADD KEY `codice` (`codice`),
	ADD KEY `dds` (`dds`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_produttore` (`id_produttore`),
	ADD KEY `data_scadenza` (`data_scadenza`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`codice`,`nome`,`id_articolo`,`id_produttore`,`data_scadenza`);

-- | 030000017801

-- lotti
ALTER TABLE `lotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000018000

-- luoghi
-- tipologia: tabella gestita
-- verifica: 2026-10-19 punto 6, riga 95
ALTER TABLE `luoghi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_indirizzo` (`id_indirizzo`),
	ADD KEY `id_edificio` (`id_edificio`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `id_vano` (`id_vano`),
	ADD KEY `url` (`url`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`, `id_genitore`, `id_tipologia`, `nome`, `id_indirizzo`, `id_edificio`, `id_immobile`, `id_vano`);

-- | 030000018001

-- luoghi
ALTER TABLE `luoghi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000018200

-- macro
ALTER TABLE `macro`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_pagina` (`id_pagina`,`macro`),
	ADD UNIQUE KEY `unica_prodotto` (`id_prodotto`,`macro`),
	ADD UNIQUE KEY `unica_articolo` (`id_articolo`,`macro`),
	ADD UNIQUE KEY `unica_categoria_prodotti` (`id_categoria_prodotti`,`macro`),
	ADD UNIQUE KEY `unica_marchio` (`id_marchio`,`macro`),
	ADD UNIQUE KEY `unica_categoria_marchi` (`id_categoria_marchi`,`macro`),
	ADD UNIQUE KEY `unica_notizia` (`id_notizia`,`macro`),
	ADD UNIQUE KEY `unica_annuncio` (`id_annuncio`,`macro`),
	ADD UNIQUE KEY `unica_categoria_notizie` (`id_categoria_notizie`,`macro`),
	ADD UNIQUE KEY `unica_categoria_annunci` (`id_categoria_annunci`,`macro`),
	ADD UNIQUE KEY `unica_risorsa` (`id_risorsa`,`macro`),
	ADD UNIQUE KEY `unica_categoria_risorse` (`id_categoria_risorse`,`macro`),
	ADD UNIQUE KEY `unica_progetto` (`id_progetto`,`macro`),
	ADD UNIQUE KEY `unica_categoria_progetti` (`id_categoria_progetti`,`macro`),
	ADD UNIQUE KEY `unica_pianificazione` (`id_pianificazione`,`macro`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `macro` (`macro`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`macro`);

-- | 030000018201

-- macro
ALTER TABLE `macro` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000018600

-- mail
ALTER TABLE `mail`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`indirizzo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_anagrafica`,`id_ruolo`,`indirizzo`,`se_notifiche`,`se_pec`);

-- | 030000018601

-- mail
ALTER TABLE `mail` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000018800

-- mail_out
ALTER TABLE `mail_out`
	ADD PRIMARY KEY (`id`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_mailing` (`id_mailing`),
	ADD KEY `token` (`token`),
	ADD KEY `timestamp_invio` (`timestamp_invio`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_mailing`,`tentativi`,`token`,`timestamp_invio`); 

-- | 030000018801

-- mail_out
ALTER TABLE `mail_out` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000018900

-- mail_sent
ALTER TABLE `mail_sent`
	ADD PRIMARY KEY (`id`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_mailing` (`id_mailing`),
	ADD KEY `token` (`token`),
	ADD KEY `timestamp_invio` (`timestamp_invio`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_mailing`,`tentativi`,`token`,`timestamp_invio`);

-- | 030000018901

-- mail_sent
ALTER TABLE `mail_sent` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000018950

-- mail_status
ALTER TABLE `mail_status`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`indirizzo`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `dominio` (`dominio`),
	ADD KEY `timestamp_verifica` (`timestamp_verifica`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`indirizzo`,`id_tipologia`,`timestamp_verifica`);

-- | 030000018951

-- mail_status
ALTER TABLE `mail_status` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000019000

-- mailing
ALTER TABLE `mailing`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`nome`,`timestamp_invio`);

-- | 030000019001

-- mailing
ALTER TABLE `mailing` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000019050

-- mailing_liste
ALTER TABLE `mailing_liste`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_lista`,`id_mailing`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_lista` (`id_lista`),
	ADD KEY `id_mailing` (`id_mailing`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_lista`,`id_mailing`);

-- | 030000019051

-- mailing_liste
ALTER TABLE `mailing_liste` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000019100

-- mailing_mail
ALTER TABLE `mailing_mail`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_mail` (`id_mailing`,`id_mail`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_mail` (`id_mail`),
	ADD KEY `id_mailing` (`id_mailing`),
	ADD KEY `id_mail_out` (`id_mail_out`),
	ADD KEY `id_mail_sent` (`id_mail_sent`),
	ADD KEY `token` (`token`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_mail`,`id_mailing`,`id_mail_out`,`id_mail_sent`,`token`);

-- | 030000019101

-- mailing_mail
ALTER TABLE `mailing_mail` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000020200

-- marchi
ALTER TABLE `marchi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `id_produttore` (`id_produttore`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`nome`,`id_produttore`,`id_sito`,`id_pagina`);

-- | 030000020201

-- marchi
ALTER TABLE `marchi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000020400

-- marchi_categorie
ALTER TABLE `marchi_categorie`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_marchio`,`id_categoria`),
	ADD KEY `id_marchio` (`id_marchio`),
	ADD KEY `id_categoria` (`id_categoria`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_marchio`,`id_categoria`,`ordine`);

-- | 030000020401

-- marchi_categorie
ALTER TABLE `marchi_categorie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000020600

-- mastri
ALTER TABLE `mastri`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_account` (`id_account`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_anagrafica_indirizzi` (`id_anagrafica_indirizzi`),
	ADD KEY `id_indirizzo` (`id_indirizzo`),
	ADD KEY `id_edificio` (`id_edificio`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `id_vano` (`id_vano`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`id_tipologia`,`codice`,`nome`);

-- | 030000020601

-- mastri
ALTER TABLE `mastri` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000020700

-- mastri_articoli
ALTER TABLE `mastri_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_mastro`,`id_articolo`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_mastro` (`id_mastro`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_udm` (`id_udm`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`codice`,`id_mastro`,`id_articolo`,`id_ruolo`);

-- | 030000020701

-- mastri_articoli
ALTER TABLE `mastri_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000020750

-- mastri_tipologie_asset
ALTER TABLE `mastri_tipologie_asset`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_mastro`,`id_tipologia`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_mastro` (`id_mastro`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_mastro`,`id_tipologia`);

-- | 030000020751

-- mastri_tipologie_asset
ALTER TABLE `mastri_tipologie_asset` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000020800

-- mastri_tipologie_veicoli
ALTER TABLE `mastri_tipologie_veicoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_mastro`,`id_tipologia`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_mastro` (`id_mastro`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_mastro`,`id_tipologia`);

-- | 030000020801

-- mastri_tipologie_veicoli
ALTER TABLE `mastri_tipologie_veicoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000021000

-- matricole
-- tipologia: tabella gestita
-- verifica: 2026-10-20 punto 6, riga 108
ALTER TABLE `matricole`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_articolo`,`matricola`),
	ADD UNIQUE KEY `unica_scadenza` (`id_articolo`,`data_scadenza`),
	ADD KEY `matricola` (`matricola`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_lotto` (`id_lotto`),
	ADD KEY `id_marchio` (`id_marchio`),
	ADD KEY `id_produttore` (`id_produttore`),
	ADD KEY `id_condizione` (`id_condizione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`matricola`,`nome`,`id_articolo`,`id_lotto`,`id_marchio`,`id_produttore`);

-- | 030000021001

-- matricole
ALTER TABLE `matricole` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000021600

-- menu
ALTER TABLE `menu`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_pagina` (`id_pagina`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_prodotto` (`id_prodotto`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_categoria_prodotti` (`id_categoria_prodotti`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_marchio` (`id_marchio`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_categoria_marchi` (`id_categoria_marchi`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_notizia` (`id_notizia`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_annuncio` (`id_annuncio`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_categoria_notizie` (`id_categoria_notizie`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_categoria_annunci` (`id_categoria_annunci`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_risorsa` (`id_risorsa`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_categoria_risorse` (`id_categoria_risorse`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_progetto` (`id_progetto`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD UNIQUE KEY `unica_categoria_progetti` (`id_categoria_progetti`,`id_lingua`,`menu`,`nome`,`ancora`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `menu` (`menu`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`nome`,`id_lingua`,`menu`);

-- | 030000021601

-- menu
ALTER TABLE `menu` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000021700

-- messaggi
-- tipologia: tabella gestita
ALTER TABLE `messaggi`
	ADD PRIMARY KEY (`id`), 
	ADD KEY `id_conversazione` (`id_conversazione`), 
	ADD KEY `id_account` (`id_account`), 
	ADD KEY `timestamp_invio` (`timestamp_invio`), 
	ADD KEY `indice` (`id`,`id_conversazione`,`id_account`,`timestamp_invio`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000021701

-- messaggi
ALTER TABLE `messaggi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000021750

-- messaggi_account
-- tipologia: tabella gestita
ALTER TABLE `messaggi_account`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_messaggio`,`id_account`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account` (`id_account`),
	ADD KEY `id_messaggio` (`id_messaggio`),
	ADD KEY `timestamp_lettura` (`timestamp_lettura`), 
	ADD KEY `indice` (`id`,`ordine`,`id_account`,`id_messaggio`,`timestamp_lettura`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000021751

-- messaggi_account
-- tipologia: tabella gestita
ALTER TABLE `messaggi_account` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000021800

-- metadati
ALTER TABLE `metadati`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_anagrafica` (`id_anagrafica`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_account` (`id_account`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_pagina` (`id_pagina`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_prodotto` (`id_prodotto`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_articolo` (`id_articolo`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_categoria_prodotti` (`id_categoria_prodotti`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_marchio` (`id_marchio`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_categoria_marchi` (`id_categoria_marchi`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_notizia` (`id_notizia`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_annuncio` (`id_annuncio`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_categoria_notizie` (`id_categoria_notizie`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_categoria_annunci` (`id_categoria_annunci`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_risorsa` (`id_risorsa`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_categoria_risorse` (`id_categoria_risorse`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_immagine` (`id_immagine`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_video` (`id_video`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_audio` (`id_audio`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_file` (`id_file`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_documento` (`id_documento`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_documenti_articoli` (`id_documenti_articoli`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_asset` (`id_asset`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_progetto` (`id_progetto`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_categoria_progetti` (`id_categoria_progetti`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_indirizzo` (`id_indirizzo`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_edificio` (`id_edificio`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_immobile` (`id_immobile`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_vano` (`id_vano`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_contratto` (`id_contratto`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_valutazione` (`id_valutazione`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_rinnovo` (`id_rinnovo`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_attivita` (`id_attivita`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_tipologia_attivita` (`id_tipologia_attivita`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_banner` (`id_banner`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_pianificazione` (`id_pianificazione`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_todo` (`id_todo`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_tipologia_todo` (`id_tipologia_todo`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_tipologia_contratti` (`id_tipologia_contratti`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_carrello` (`id_carrello`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_tipologia_corrispondenza` (`id_tipologia_corrispondenza`,`id_lingua`,`nome`),
	ADD UNIQUE KEY `unica_peso_tipologie_corrispondenza` (`id_peso_tipologie_corrispondenza`,`id_lingua`,`nome`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000021801

-- metadati
ALTER TABLE `metadati` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000021810

-- metadati_articoli
ALTER TABLE `metadati_articoli`
 	ADD PRIMARY KEY (`id`), 
 	ADD UNIQUE KEY `unica_articolo` (`id_lingua`,`id_articolo`,`nome`), 
 	ADD KEY `id_lingua` (`id_lingua`), 
 	ADD KEY `id_articolo` (`id_articolo`), 
	ADD KEY `indice` (`id`,`id_lingua`,`id_articolo`,`nome`,`testo` (255)),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000021811

-- metadati_articoli
ALTER TABLE `metadati_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000021820

-- metadati_prodotti
ALTER TABLE `metadati_prodotti`
 	ADD PRIMARY KEY (`id`), 
 	ADD UNIQUE KEY `unica_prodotto` (`id_lingua`,`id_prodotto`,`nome`), 
 	ADD KEY `id_lingua` (`id_lingua`), 
 	ADD KEY `id_prodotto` (`id_prodotto`), 
	ADD KEY `indice` (`id`,`id_lingua`,`id_prodotto`,`nome`,`testo` (255)),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000021821

-- metadati_prodotti
ALTER TABLE `metadati_prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000021900

-- modalita_pagamento
ALTER TABLE `modalita_pagamento`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `nome` (`nome`),
	ADD KEY `codice_sdi` (`codice_sdi`),
	ADD KEY `indice` (`id`,`nome`,`codice_sdi`);

-- | 030000021901

-- modalita_pagamento
ALTER TABLE `modalita_pagamento` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000021950

-- modalita_spedizione
ALTER TABLE `modalita_spedizione`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_tipologia`,`id_zona`,`id_prodotto`,`id_articolo`,`id_categoria_prodotti`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_zona` (`id_zona`),
	ADD KEY `id_valuta` (`id_valuta`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_iva` (`id_iva`),
	ADD KEY `id_categoria_prodotti` (`id_categoria_prodotti`),
	ADD KEY `lotto_spedizione` (`lotto_spedizione`),
	ADD KEY `importo_netto` (`importo_netto`),
	ADD KEY `giorni_spedizione` (`giorni_spedizione`),
	ADD KEY `giorni_consegna` (`giorni_consegna`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`id_zona`,`id_prodotto`,`id_articolo`,`id_categoria_prodotti`,`importo_netto`);

-- | 030000021951

-- modalita_spedizione
ALTER TABLE `modalita_spedizione` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000022000

-- notizie
ALTER TABLE `notizie`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`nome`,`id_sito`,`id_pagina`);

-- | 030000022001

-- notizie
ALTER TABLE `notizie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000022200

-- notizie_categorie
ALTER TABLE `notizie_categorie`
 	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_notizia`,`id_categoria`),
	ADD KEY `id_notizia` (`id_notizia`),
	ADD KEY `id_categoria` (`id_categoria`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_notizia`,`id_categoria`,`ordine`);

-- | 030000022201

-- notizie_categorie
ALTER TABLE `notizie_categorie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000022300

-- orari
ALTER TABLE `orari`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_tipologia_contratti` (`id_tipologia_contratti`), 
	ADD KEY `id_periodicita` (`id_periodicita`), 
	ADD KEY `id_giorno` (`id_giorno`), 
	ADD KEY `ora_inizio` (`ora_inizio`),
	ADD KEY `ora_fine` (`ora_fine`), 
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`id_tipologia_contratti`,`id_periodicita`,`id_giorno`,`ora_inizio`,`ora_fine`);

-- | 030000022301

-- orari
ALTER TABLE `orari` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000022400

-- orari_contratti
ALTER TABLE `orari_contratti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_lavoro` (`id_contratto`,`turno`,`id_giorno`,`ora_inizio`,`ora_fine`,`se_lavoro`),
	ADD UNIQUE KEY `unica_disponibile` (`id_contratto`,`turno`,`id_giorno`,`ora_inizio`,`ora_fine`,`se_disponibile`),
	ADD KEY `id_contratto` (`id_contratto`),
	ADD KEY `id_giorno` (`id_giorno`),
	ADD KEY `id_costo` (`id_costo`),
	ADD KEY `se_lavoro` (`se_lavoro`),
	ADD KEY `se_disponibile` (`se_disponibile`),
	ADD KEY `turno` (`turno`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_contratto`,`turno`,`id_giorno`,`ora_inizio`,`ora_fine`,`id_costo`,`se_lavoro`,`se_disponibile`);

-- | 030000022401

-- orari_contratti
ALTER TABLE `orari_contratti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000022800

-- organizzazioni
ALTER TABLE `organizzazioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`id_anagrafica`);

-- | 030000022801

-- organizzazioni
ALTER TABLE `organizzazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000023100

-- pagamenti
ALTER TABLE `pagamenti`
 	ADD PRIMARY KEY (`id`),
	ADD KEY `codice` (`codice`),
	ADD UNIQUE KEY `unica` (`id_documento`,`data_scadenza`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_modalita_pagamento` (`id_modalita_pagamento`),
	ADD KEY `id_documento` (`id_documento`),
	ADD KEY `id_rinnovo` (`id_rinnovo`),
	ADD KEY `id_carrelli_articoli` (`id_carrelli_articoli`),
	ADD KEY `id_creditore` (`id_creditore`),
	ADD KEY `id_debitore` (`id_debitore`),
	ADD KEY `id_mastro_provenienza` (`id_mastro_provenienza`),
	ADD KEY `id_mastro_destinazione` (`id_mastro_destinazione`),
	ADD KEY `id_iban` (`id_iban`),
	ADD KEY `id_coupon` (`id_coupon`),
	ADD KEY `id_listino` (`id_listino`),
	ADD KEY `id_pianificazione` (`id_pianificazione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `id_carrello` (`id_carrello`);

-- | 030000023101

-- pagamenti
ALTER TABLE `pagamenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000023200

-- pagine
ALTER TABLE `pagine`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_pagina_contenuti` (`id_pagina_contenuti`),
	ADD KEY `se_sitemap` (`se_sitemap`),
	ADD KEY `se_cacheable` (`se_cacheable`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`codice`,`nome`,`id_sito`);

-- | 030000023201

-- pagine
ALTER TABLE `pagine` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000023500

-- periodi
ALTER TABLE `periodi`
	ADD PRIMARY KEY (`id`), 
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_contratto` (`id_contratto`),
	ADD KEY `data_inizio` (`data_inizio`),
	ADD KEY `data_fine` (`data_fine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`id_genitore`,`id_tipologia`,`nome`,`id_contratto`,`data_inizio`,`data_fine`);

-- | 030000023501

-- periodi
-- tipologia: tabella di supporto
ALTER TABLE `periodi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000023600

-- periodicita
ALTER TABLE `periodicita`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `indice` (`id`,`nome`,`giorni`);

-- | 030000023601

-- periodicita
ALTER TABLE `periodicita` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000023700

-- pesi_tipologie_corrispondenza
ALTER TABLE `pesi_tipologie_corrispondenza`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_tipologia`,`nome`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `indice` (`id`,`id_tipologia`,`nome`,`grammi_min`,`grammi_max`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000023701

-- pesi_tipologie_corrispondenza
ALTER TABLE `pesi_tipologie_corrispondenza` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000023800

-- pianificazioni
ALTER TABLE `pianificazioni`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_todo` (`id_todo`),
	ADD KEY `id_attivita` (`id_attivita`),
	ADD KEY `id_contratto` (`id_contratto`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_periodicita` (`id_periodicita`),
	ADD KEY `nome` (`nome`),
	ADD KEY `token` (`token`),
	ADD KEY `data_fine` (`data_fine`),
	ADD KEY `data_inizio` (`data_inizio`),
	ADD KEY `data_elaborazione` (`data_elaborazione`),
	ADD KEY `timestamp_elaborazione` (`timestamp_elaborazione`),
	ADD KEY `entita` (`entita`),
	ADD KEY `model_id_luogo` (`model_id_luogo`),
	ADD KEY `model_id_anagrafica` (`model_id_anagrafica`),
	ADD KEY `model_id_anagrafica_programmazione` (`model_id_anagrafica_programmazione`),
	ADD KEY `model_id_articolo` (`model_id_articolo`),
	ADD KEY `model_id_attivita` (`model_id_attivita`),
	ADD KEY `model_id_cliente` (`model_id_cliente`),
	ADD KEY `model_id_causale` (`model_id_causale`),
	ADD KEY `model_id_collo` (`model_id_collo`),
	ADD KEY `model_id_condizione_pagamento` (`model_id_condizione_pagamento`),
	ADD KEY `model_id_contatto` (`model_id_contatto`),
	ADD KEY `model_id_coupon` (`model_id_coupon`),
	ADD KEY `model_id_destinatario` (`model_id_destinatario`),
	ADD KEY `model_id_documento` (`model_id_documento`),
	ADD KEY `model_id_emittente` (`model_id_emittente`),
	ADD KEY `model_id_genitore` (`model_id_genitore`),
	ADD KEY `model_id_iban` (`model_id_iban`),
	ADD KEY `model_id_indirizzo` (`model_id_indirizzo`),
	ADD KEY `model_id_immobile` (`model_id_immobile`),
	ADD KEY `model_id_licenza` (`model_id_licenza`),
	ADD KEY `model_id_listino` (`model_id_listino`),
	ADD KEY `model_id_mastro_destinazione` (`model_id_mastro_destinazione`),
	ADD KEY `model_id_mastro_provenienza` (`model_id_mastro_provenienza`),
	ADD KEY `model_id_matricola` (`model_id_matricola`),
	ADD KEY `model_id_modalita_pagamento` (`model_id_modalita_pagamento`),
	ADD KEY `model_id_prodotto` (`model_id_prodotto`),
	ADD KEY `model_id_progetto` (`model_id_progetto`),
	ADD KEY `model_id_reparto` (`model_id_reparto`),
	ADD KEY `model_id_sede_destinatario` (`model_id_sede_destinatario`),
	ADD KEY `model_id_sede_emittente` (`model_id_sede_emittente`),
	ADD KEY `model_id_tipologia` (`model_id_tipologia`),
	ADD KEY `model_id_todo` (`model_id_todo`),
	ADD KEY `model_id_trasportatore` (`model_id_trasportatore`),
	ADD KEY `model_id_udm` (`model_id_udm`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`nome`,`id_periodicita`,`cadenza`,`se_lunedi`,`se_martedi`,`se_mercoledi`,`se_giovedi`,`se_venerdi`,`se_sabato`,`se_domenica`,`schema_ripetizione`,`data_elaborazione`,`giorni_estensione`,`data_fine`,`token`);

-- | 030000023801

-- pianificazioni
ALTER TABLE `pianificazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000024000

-- popup
-- tipologia: tabella gestita
ALTER TABLE `popup`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `html_id` (`html_id`),
	ADD KEY `template` (`template`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `se_ovunque` (`se_ovunque`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`nome`,`html_id`,`n_secondi`,`n_scroll`,`template`,`schema_html`);

-- | 030000024001

-- popup
-- tipologia: tabella gestita
ALTER TABLE `popup` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000024200

-- popup_pagine
-- tipologia: tabella gestita
-- verifica: 2021-10-04 16:53 Fabio Mosti
ALTER TABLE `popup_pagine`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_pagina`,`id_popup`), 
	ADD KEY `id_popup` (`id_popup`), 
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `se_presente` (`se_presente`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_pagina`,`id_popup`,`se_presente`);

-- | 030000024201

-- popup_pagine
-- tipologia: tabella gestita
ALTER TABLE `popup_pagine` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000025000

-- prezzi
-- tipologia: tabella gestita
-- verifica: 2026-10-22 punto 6, riga 130
ALTER TABLE `prezzi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_articolo` (`id_listino`,`id_articolo`,`qta_min`,`data_inizio`),
	ADD UNIQUE KEY `unica_prodotto` (`id_listino`,`id_prodotto`,`qta_min`,`data_inizio`),
	ADD KEY `id_listino` (`id_listino`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_iva` (`id_iva`),
	ADD KEY `id_reparto` (`id_reparto`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_listino`,`id_prodotto`,`id_articolo`,`qta_min`,`qta_max`,`data_inizio`,`data_fine`,`prezzo`,`id_iva`);

-- | 030000025001

-- prezzi
ALTER TABLE `prezzi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000026000

-- prodotti
ALTER TABLE `prodotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_marchio` (`id_marchio`),
	ADD KEY `id_produttore` (`id_produttore`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`nome`,`id_marchio`,`id_sito`,`id_pagina`);

-- | 030000026001

-- prodotti
ALTER TABLE `prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000026400

-- prodotti_categorie
ALTER TABLE `prodotti_categorie`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_prodotto`,`id_categoria`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_categoria` (`id_categoria`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_prodotto`,`id_categoria`,`ordine`);

-- | 030000026401

-- prodotti_categorie
ALTER TABLE `prodotti_categorie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000027000

-- progetti
ALTER TABLE `progetti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_periodo` (`id_periodo`),
	ADD KEY `id_cliente` (`id_cliente`),
	ADD KEY `id_indirizzo` (`id_indirizzo`),
	ADD KEY `id_pianificazione` (`id_pianificazione`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_periodicita_prevista` (`id_periodicita_prevista`),
	ADD KEY `data_accettazione` (`data_accettazione`),
	ADD KEY `id_periodicita_accettazione` (`id_periodicita_accettazione`),
	ADD KEY `data_apertura` (`data_apertura`),
	ADD KEY `data_chiusura` (`data_chiusura`),
	ADD KEY `se_sitemap` (`se_sitemap`),
	ADD KEY `se_cacheable` (`se_cacheable`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`nome`,`id_cliente`,`id_sito`,`id_pagina`,`data_accettazione`,`data_apertura`,`data_chiusura`,`data_archiviazione`);

-- | 030000027001

-- progetti
ALTER TABLE `progetti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000027200

-- progetti_anagrafica
-- tipologia: tabella gestita
-- verifica: 2021-10-08 15:00 Fabio Mosti
ALTER TABLE `progetti_anagrafica`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_progetto`,`id_anagrafica`,`id_ruolo`), 
	ADD KEY `id_progetto` (`id_progetto`), 
	ADD KEY `id_anagrafica` (`id_anagrafica`), 
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `se_sostituto` (`se_sostituto`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_progetto`,`id_anagrafica`,`id_ruolo`);

-- | 030000027201

-- progetti_anagrafica
-- tipologia: tabella gestita
ALTER TABLE `progetti_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000027300

-- progetti_articoli
-- tipologia: tabella gestita
-- verifica: 2021-04-14 14:58 Chiara GDL
ALTER TABLE `progetti_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_progetto`,`id_articolo`, `id_ruolo`),
	ADD KEY `id_ruolo` (`id_ruolo`), 
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_articolo` (`id_articolo`),	
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_progetto`,`id_articolo`, `id_ruolo`,`ordine`);
	

-- | 030000027301

-- progetti_articoli
-- tipologia: tabella gestita
ALTER TABLE `progetti_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000027400

-- progetti_categorie
ALTER TABLE `progetti_categorie`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_progetto`,`id_categoria`), 
	ADD KEY `id_progetto` (`id_progetto`), 
	ADD KEY `id_categoria` (`id_categoria`), 
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_progetto`,`id_categoria`,`ordine`);

-- | 030000027401

-- progetti_categorie
ALTER TABLE `progetti_categorie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000027600

-- progetti_certificazioni
-- tipologia: tabella gestita
-- verifica: 2022-02-03 11:12 Chiara GDL
ALTER TABLE `progetti_certificazioni`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_progetto`,`id_certificazione`,`id_ruolo`), 
	ADD KEY `id_progetto` (`id_progetto`), 
	ADD KEY `id_certificazione` (`id_certificazione`), 
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `nome` (`nome`),
	ADD KEY `se_richiesta` (`se_richiesta`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_progetto`,`id_certificazione`,`id_ruolo`);

-- | 030000027601

-- progetti_certificazioni
-- tipologia: tabella gestita
ALTER TABLE `progetti_certificazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000027800

-- progetti_matricole
-- tipologia: tabella gestita
-- verifica: 2021-10-08 15:00 Fabio Mosti
ALTER TABLE `progetti_matricole`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_progetto`,`id_matricola`,`id_ruolo`), 
	ADD KEY `id_progetto` (`id_progetto`), 
	ADD KEY `id_matricola` (`id_matricola`), 
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_progetto`,`id_matricola`,`id_ruolo`);

-- | 030000027801

-- progetti_matricole
-- tipologia: tabella gestita
ALTER TABLE `progetti_matricole` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000028000

-- provincie
ALTER TABLE `provincie`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_regione`,`nome`),
	ADD UNIQUE KEY `unica_sigla` (`sigla`),
	ADD UNIQUE KEY `unica_codice_istat` (`codice_istat`),
	ADD KEY `id_regione` (`id_regione`),
	ADD KEY `id_successore` (`id_successore`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `nome` (`nome`),
	ADD KEY `indice` (`id`,`nome`,`id_regione`,`sigla`,`codice_istat`);

-- | 030000028001

-- provincie
ALTER TABLE `provincie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000028400

-- pubblicazioni
ALTER TABLE `pubblicazioni`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_popup` (`id_popup`),
	ADD KEY `id_banner` (`id_banner`),
	ADD KEY `spazio` (`spazio`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_categoria_prodotti` (`id_categoria_prodotti`),
	ADD KEY `id_marchio` (`id_marchio`),
	ADD KEY `id_categoria_marchi` (`id_categoria_marchi`),
	ADD KEY `id_notizia` (`id_notizia`),
	ADD KEY `id_categoria_notizie` (`id_categoria_notizie`),
	ADD KEY `id_annuncio` (`id_annuncio`),
	ADD KEY `id_categoria_annunci` (`id_categoria_annunci`),
	ADD KEY `id_risorsa` (`id_risorsa`),
	ADD KEY `id_categoria_risorse` (`id_categoria_risorse`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_categoria_progetti` (`id_categoria_progetti`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `template` (`template`),
	ADD KEY `timestamp_inizio` (`timestamp_inizio`),
	ADD KEY `timestamp_fine` (`timestamp_fine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`ordine`,`id_sito`,`timestamp_inizio`,`timestamp_fine`);
	
-- | 030000028401

-- pubblicazioni
ALTER TABLE `pubblicazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000028500

-- pubblicazioni_gruppi
ALTER TABLE `pubblicazioni_gruppi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_pubblicazione`,`id_gruppo`),
	ADD KEY `id_pubblicazione` (`id_pubblicazione`),
	ADD KEY `id_gruppo` (`id_gruppo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_pubblicazione`,`id_gruppo`);

-- | 030000028501

-- pubblicazioni_gruppi
ALTER TABLE `pubblicazioni_gruppi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000028600

-- ranking
ALTER TABLE `ranking`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `se_cliente` (`se_cliente`),
	ADD KEY `se_fornitore` (`se_fornitore`),
	ADD KEY `se_produttore` (`se_produttore`),
	ADD KEY `se_corriere` (`se_corriere`),
	ADD KEY `se_collaboratore` (`se_collaboratore`),
	ADD KEY `se_partner` (`se_partner`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`ordine`,`nome`,`se_cliente`,`se_fornitore`,`se_produttore`,`se_corriere`,`se_collaboratore`,`se_partner`);

-- | 030000028601

-- ranking
ALTER TABLE `ranking` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000028900

-- recensioni
ALTER TABLE `recensioni`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_account` (`id_account`),
	ADD KEY `id_annuncio` (`id_annuncio`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `id_categoria_prodotti` (`id_categoria_prodotti`),
	ADD KEY `id_marchio` (`id_marchio`),
	ADD KEY `id_categoria_marchi` (`id_categoria_marchi`),
	ADD KEY `id_risorsa` (`id_risorsa`),
	ADD KEY `id_categoria_risorse` (`id_categoria_risorse`),
	ADD KEY `id_notizia` (`id_notizia`),
	ADD KEY `id_categoria_notizie` (`id_categoria_notizie`),
	ADD KEY `id_categoria_annunci` (`id_categoria_annunci`),
	ADD KEY `id_categoria_progetti` (`id_categoria_progetti`),
	ADD KEY `se_approvata` (`se_approvata`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000028901

-- recensioni
ALTER TABLE `recensioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000029400

-- redirect
ALTER TABLE `redirect`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_sito`,`sorgente`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`codice_stato_http`,`sorgente`,`destinazione`);

-- | 030000029401

-- redirect
ALTER TABLE `redirect` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000029460

-- redirect_azioni
ALTER TABLE `redirect_azioni`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_redirect` (`id_redirect`),
	ADD KEY `azione` (`azione`),
	ADD KEY `timestamp_azione` (`timestamp_azione`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000029461

-- redirect_azioni
ALTER TABLE `redirect_azioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000029800

-- regimi
ALTER TABLE `regimi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `nome` (`nome`),
	ADD UNIQUE KEY `codice_sdi` (`codice_sdi`),
	ADD KEY `indice` (`id`,`nome`,`codice_sdi`);

-- | 030000029801

-- regimi
ALTER TABLE `regimi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030200

-- regioni
ALTER TABLE `regioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`codice_istat`),
	ADD UNIQUE KEY `unica_nome` (`id_stato`,`nome`),
	ADD KEY `id_stato` (`id_stato`),
	ADD KEY `id_successore` (`id_successore`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `indice` (`id`,`nome`,`id_stato`,`codice_istat`);

-- | 030000030201

-- regioni
ALTER TABLE `regioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030300

-- relazioni_anagrafica
ALTER TABLE `relazioni_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_anagrafica`,`id_anagrafica_collegata`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_anagrafica_collegata` (`id_anagrafica_collegata`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_anagrafica`,`id_anagrafica_collegata`,`id_ruolo`);

-- | 030000030301

-- relazioni_anagrafica
ALTER TABLE `relazioni_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030320

-- relazioni_articoli
ALTER TABLE `relazioni_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_articolo` (`id_articolo`,`id_articolo_collegato`,`id_ruolo`),
	ADD UNIQUE KEY `unica_prodotto` (`id_articolo`,`id_prodotto_collegato`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_articolo_collegato` (`id_articolo_collegato`),
	ADD KEY `id_prodotto_collegato` (`id_prodotto_collegato`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_articolo`,`id_articolo_collegato`,`id_prodotto_collegato`,`id_ruolo`);

-- | 030000030321

-- relazioni_articoli
ALTER TABLE `relazioni_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030350

-- relazioni_categorie_progetti
ALTER TABLE `relazioni_categorie_progetti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_categoria`,`id_categoria_collegata`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_categoria` (`id_categoria`),
	ADD KEY `id_categoria_collegata` (`id_categoria_collegata`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_categoria`,`id_categoria_collegata`,`id_ruolo`);


-- | 030000030351

-- relazioni_categorie_progetti
ALTER TABLE `relazioni_categorie_progetti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030400

-- relazioni_documenti
ALTER TABLE `relazioni_documenti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_documento`,`id_documento_collegato`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_documento` (`id_documento`),
	ADD KEY `id_documento_collegato` (`id_documento_collegato`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_documento`,`id_documento_collegato`,`id_ruolo`);

-- | 030000030401

-- relazioni_documenti
ALTER TABLE `relazioni_documenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030410

-- relazioni_documenti_articoli
ALTER TABLE `relazioni_documenti_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_documenti_articolo`,`id_documenti_articolo_collegato`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_documenti_articolo` (`id_documenti_articolo`),
	ADD KEY `id_documenti_articolo_collegato` (`id_documenti_articolo_collegato`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_documenti_articolo`,`id_documenti_articolo_collegato`,`id_ruolo`);

-- | 030000030411

-- relazioni_documenti_articoli
-- tipologia: tabella gestita
ALTER TABLE `relazioni_documenti_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030440

-- relazioni_pagamenti
-- tipologia: tabella gestita
-- verifica: 2022-01-17 16:12 Chiara GDL
ALTER TABLE `relazioni_pagamenti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_pagamento`,`id_pagamento_collegato`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_pagamento` (`id_pagamento`),
	ADD KEY `id_pagamento_collegato` (`id_pagamento_collegato`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_pagamento`,`id_pagamento_collegato`,`id_ruolo`);

-- | 030000030441

-- relazioni_pagamenti
-- tipologia: tabella gestita
ALTER TABLE `relazioni_pagamenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030470

-- relazioni_prodotti
ALTER TABLE `relazioni_prodotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_prodotto` (`id_prodotto`,`id_prodotto_collegato`,`id_ruolo`),
	ADD UNIQUE KEY `unica_articolo` (`id_prodotto`,`id_articolo_collegato`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_prodotto_collegato` (`id_prodotto_collegato`),
	ADD KEY `id_articolo_collegato` (`id_articolo_collegato`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_prodotto`,`id_prodotto_collegato`,`id_articolo_collegato`,`id_ruolo`);

-- | 030000030471

-- relazioni_prodotti
ALTER TABLE `relazioni_prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030490

-- relazioni_progetti
ALTER TABLE `relazioni_progetti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_progetto`,`id_progetto_collegato`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_progetto_collegato` (`id_progetto_collegato`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_progetto`,`id_progetto_collegato`,`id_ruolo`);

-- | 030000030491

-- relazioni_progetti
-- tipologia: tabella gestita
ALTER TABLE `relazioni_progetti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030500

-- relazioni_software
ALTER TABLE `relazioni_software`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_software`,`id_software_collegato`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_software` (`id_software`),
	ADD KEY `id_software_collegato` (`id_software_collegato`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_software`,`id_software_collegato`,`id_ruolo`);
	

-- | 030000030501

-- relazioni_software
-- tipologia: tabella gestita
ALTER TABLE `relazioni_software` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030600

-- relazioni_step
ALTER TABLE `relazioni_step`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_step`,`id_step_collegato`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_step` (`id_step`),
	ADD KEY `id_step_collegato` (`id_step_collegato`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_step`,`id_step_collegato`,`id_ruolo`);

-- | 030000030601

-- relazioni_step
-- tipologia: tabella gestita
ALTER TABLE `relazioni_step` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000030800

-- reparti
ALTER TABLE `reparti` 
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `id_iva` (`id_iva`), 
	ADD KEY `id_settore` (`id_settore`), 
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`), 
	ADD KEY `indice` (`id`,`nome`,`id_iva`,`id_settore`);

-- | 030000030801

-- reparti
ALTER TABLE `reparti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000031550

-- rinnovi_documenti_articoli
-- tipologia: tabella gestita
-- verifica: 2022-03-08 15:59 Chiara GDL
ALTER TABLE `rinnovi_documenti_articoli`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unico` (`id_documenti_articolo`,`id_rinnovo`),
	ADD KEY `id_rinnovo` (`id_rinnovo`),
	ADD KEY `id_documenti_articolo` (`id_documenti_articolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);
	

-- | 030000031551

-- rinnovi_documenti_articoli
-- tipologia: tabella gestita
ALTER TABLE `rinnovi_documenti_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000032000

-- risorse
ALTER TABLE `risorse`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `codice` (`codice`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_testata` (`id_testata`),
	ADD KEY `giorno_pubblicazione` (`giorno_pubblicazione`),
	ADD KEY `mese_pubblicazione` (`mese_pubblicazione`),
	ADD KEY `anno_pubblicazione` (`anno_pubblicazione`),
	ADD KEY `se_sitemap` (`se_sitemap`),
	ADD KEY `se_cacheable` (`se_cacheable`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_pagina` (`id_pagina`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`nome`,`id_testata`,`anno_pubblicazione`,`id_sito`,`id_pagina`,`data_archiviazione`);

-- | 030000032001

-- risorse
ALTER TABLE `risorse` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000032100

-- risorse_account
ALTER TABLE `risorse_account`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_risorsa`,`id_account`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_risorsa` (`id_risorsa`),
	ADD KEY `id_account` (`id_account`),
	ADD KEY `id_carrelli_articoli` (`id_carrelli_articoli`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_risorsa`,`id_account`,`id_carrelli_articoli`);

-- | 030000032101

-- risorse_account
ALTER TABLE `risorse_account` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000032200

-- risorse_anagrafica
ALTER TABLE `risorse_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_risorsa`,`id_anagrafica`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_risorsa` (`id_risorsa`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_risorsa`,`id_anagrafica`,`id_ruolo`);

-- | 030000032201

-- risorse_anagrafica
ALTER TABLE `risorse_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000032400

-- risorse_categorie
-- tipologia: tabella gestita
-- verifica: 2021-10-09 17:48 Fabio Mosti
ALTER TABLE `risorse_categorie`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_risorsa`,`id_categoria`),
	ADD KEY `id_risorsa` (`id_risorsa`),
	ADD KEY `id_categoria` (`id_categoria`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_risorsa`,`id_categoria`,`ordine`);

-- | 030000032401

-- risorse_categorie
-- tipologia: tabella gestita
ALTER TABLE `risorse_categorie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000032500

-- risorse_organizzazioni
ALTER TABLE `risorse_organizzazioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_risorsa`,`id_organizzazione`,`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_risorsa` (`id_risorsa`),
	ADD KEY `id_organizzazione` (`id_organizzazione`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_risorsa`,`id_organizzazione`,`id_ruolo`);

-- | 030000032501

-- risorse_organizzazioni
ALTER TABLE `risorse_organizzazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000033000

-- ritenute
-- tipologia: tabella standard
ALTER TABLE `ritenute`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `nome` (`nome`),
	ADD UNIQUE KEY `codice_sdi` (`codice_sdi`),
	ADD KEY `indice` (`id`,`nome`,`codice_sdi`);

-- | 030000033001

-- ritenute
-- tipologia: tabella standard
ALTER TABLE `ritenute` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034100

-- ruoli_articoli
-- tipologia: tabella standard
-- verifica: 2021-10-09 18:11 Fabio Mosti
ALTER TABLE `ruoli_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034101

-- ruoli_articoli
-- tipologia: tabella standard
ALTER TABLE `ruoli_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034200

-- ruoli_audio
-- tipologia: tabella standard
ALTER TABLE `ruoli_audio`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034201

-- ruoli_audio
-- tipologia: tabella standard
ALTER TABLE `ruoli_audio` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034250

-- ruoli_categorie_progetti
-- tipologia: tabella standard
-- verifica: 2021-10-09 18:28 Fabio Mosti
ALTER TABLE `ruoli_categorie_progetti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034251

-- ruoli_categorie_progetti
-- tipologia: tabella standard
ALTER TABLE `ruoli_categorie_progetti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034272

-- ruoli_certificazioni
-- tipologia: tabella standard
ALTER TABLE `ruoli_certificazioni`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`nome`, `id_genitore`),
	ADD KEY `id_genitore` (`id_genitore`), 
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034273

-- ruoli_certificazioni
-- tipologia: tabella standard
ALTER TABLE `ruoli_certificazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034280

-- ruoli_conversazioni
-- tipologia: tabella standard
ALTER TABLE `ruoli_conversazioni`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`nome`, `id_genitore`),
	ADD KEY `id_genitore` (`id_genitore`), 
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034281

-- ruoli_conversazioni
-- tipologia: tabella standard
ALTER TABLE `ruoli_conversazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034300

-- ruoli_documenti
ALTER TABLE `ruoli_documenti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034301

-- ruoli_documenti
ALTER TABLE `ruoli_documenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034400

-- ruoli_file
-- tipologia: tabella standard
ALTER TABLE `ruoli_file`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034401

-- ruoli_file
-- tipologia: tabella standard
ALTER TABLE `ruoli_file` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034600

-- ruoli_immagini
-- tipologia: tabella standard
ALTER TABLE `ruoli_immagini`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034601

-- ruoli_immagini
-- tipologia: tabella standard
ALTER TABLE `ruoli_immagini` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034800

-- ruoli_indirizzi
-- tipologia: tabella standard
ALTER TABLE `ruoli_indirizzi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034801

-- ruoli_indirizzi
-- tipologia: tabella standard
ALTER TABLE `ruoli_indirizzi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034850

-- ruoli_mail
-- tipologia: tabella standard
ALTER TABLE `ruoli_mail`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034851

-- ruoli_mail
-- tipologia: tabella standard
ALTER TABLE `ruoli_mail` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034870

-- ruoli_mastri
-- tipologia: tabella standard
ALTER TABLE `ruoli_mastri`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034871

-- ruoli_mastri
ALTER TABLE `ruoli_mastri` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034900

-- ruoli_matricole
-- tipologia: tabella standard
ALTER TABLE `ruoli_matricole`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034901

-- ruoli_matricole
-- tipologia: tabella standard
ALTER TABLE `ruoli_matricole` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000034950

-- ruoli_pagamenti
-- tipologia: tabella standard
ALTER TABLE `ruoli_pagamenti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`, `id_genitore`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000034951

-- ruoli_pagamenti
-- tipologia: tabella standard
ALTER TABLE `ruoli_pagamenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000035000

-- ruoli_prodotti
-- tipologia: tabella standard
ALTER TABLE `ruoli_prodotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000035001

-- ruoli_prodotti
-- tipologia: tabella standard
ALTER TABLE `ruoli_prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000035100

-- ruoli_progetti
-- tipologia: tabella standard
ALTER TABLE `ruoli_progetti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000035101

-- ruoli_progetti
-- tipologia: tabella standard
ALTER TABLE `ruoli_progetti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000035120

-- ruoli_risorse
-- tipologia: tabella standard
ALTER TABLE `ruoli_risorse`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`, `id_genitore`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000035121

-- ruoli_risorse
-- tipologia: tabella standard
ALTER TABLE `ruoli_risorse` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000035150

-- ruoli_software
-- tipologia: tabella standard
ALTER TABLE `ruoli_software`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`, `id_genitore`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000035151

-- ruoli_software
-- tipologia: tabella standard
ALTER TABLE `ruoli_software` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000035170

-- ruoli_step
-- tipologia: tabella standard
ALTER TABLE `ruoli_step`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`, `id_genitore`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000035171

-- ruoli_step
-- tipologia: tabella standard
ALTER TABLE `ruoli_step` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000035200

-- ruoli_video
-- tipologia: tabella standard
ALTER TABLE `ruoli_video`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000035201

-- ruoli_video
-- tipologia: tabella standard
ALTER TABLE `ruoli_video` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000036000

-- sconti
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
ALTER TABLE `sconti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_tipologia`,`nome`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_valuta` (`id_valuta`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`nome`,`id_valuta`,`sconto_percentuale`,`sconto_fisso`,`qta_min`,`timestamp_inizio`,`timestamp_fine`);

-- | 030000036001

-- sconti
-- tipologia: tabella gestita
ALTER TABLE `sconti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000036200

-- sconti_articoli
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
ALTER TABLE `sconti_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_sconto`,`id_articolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sconto` (`id_sconto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_sconto`,`id_articolo`);

-- | 030000036201

-- sconti_articoli
-- tipologia: tabella gestita
ALTER TABLE `sconti_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000036300

-- sconti_categorie_prodotti
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
ALTER TABLE `sconti_categorie_prodotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_sconto`,`id_categoria`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sconto` (`id_sconto`),
	ADD KEY `id_categoria` (`id_categoria`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_sconto`,`id_categoria`);

-- | 030000036301

-- sconti_categorie_prodotti
-- tipologia: tabella gestita
ALTER TABLE `sconti_categorie_prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000036400

-- sconti_listini
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
ALTER TABLE `sconti_listini`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_sconto`,`id_listino`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sconto` (`id_sconto`),
	ADD KEY `id_listino` (`id_listino`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_sconto`,`id_listino`);

-- | 030000036401

-- sconti_listini
-- tipologia: tabella gestita
ALTER TABLE `sconti_listini` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000036500

-- sconti_marchi
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
ALTER TABLE `sconti_marchi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_sconto`,`id_marchio`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sconto` (`id_sconto`),
	ADD KEY `id_marchio` (`id_marchio`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_sconto`,`id_marchio`);

-- | 030000036501

-- sconti_marchi
-- tipologia: tabella gestita
ALTER TABLE `sconti_marchi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000036600

-- sconti_prodotti
-- tipologia: tabella gestita
-- verifica: 2026-10-29 punto 6, righe 177-179
ALTER TABLE `sconti_prodotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_sconto`,`id_prodotto`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_sconto` (`id_sconto`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_sconto`,`id_prodotto`);

-- | 030000036601

-- sconti_prodotti
-- tipologia: tabella gestita
ALTER TABLE `sconti_prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000037000

-- settori
ALTER TABLE `settori`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`ateco`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`ateco`,`soprannome`);

-- | 030000037001

-- settori
ALTER TABLE `settori` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000041000

-- sms_out
ALTER TABLE `sms_out`
	ADD PRIMARY KEY (`id`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `token` (`token`),
	ADD KEY `timestamp_invio` (`timestamp_invio`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`tentativi`,`token`,`timestamp_invio`);

-- | 030000041001

-- sms_out
ALTER TABLE `sms_out` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000041200

-- sms_sent
ALTER TABLE `sms_sent`
	ADD PRIMARY KEY (`id`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `token` (`token`),
	ADD KEY `timestamp_invio` (`timestamp_invio`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`tentativi`,`token`,`timestamp_invio`);

-- | 030000041201

-- sms_sent
ALTER TABLE `sms_sent` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000041400

-- software
ALTER TABLE `software`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`codice`,`nome`,`id_prodotto`,`id_articolo`);

-- | 030000041401

-- software
-- tipologia: tabella gestita
ALTER TABLE `software` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000042000

-- stati
ALTER TABLE `stati`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`codice_istat`),
	ADD UNIQUE KEY `unica_iso31661alpha2` (`iso31661alpha2`),
	ADD UNIQUE KEY `unica_iso31661alpha3` (`iso31661alpha3`),
	ADD KEY `id_continente` (`id_continente`),
	ADD KEY `id_successore` (`id_successore`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `indice` (`id`,`nome`,`id_continente`,`iso31661alpha2`,`iso31661alpha3`,`codice_istat`);

-- | 030000042001

-- stati
ALTER TABLE `stati` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000042200

-- stati_lingue
-- tipologia: tabella standard
-- verifica: 2021-10-12 15:42 Fabio Mosti
ALTER TABLE `stati_lingue`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_stato`,`id_lingua`),
	ADD KEY `id_stato` (`id_stato`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `indice` (`id`,`id_stato`,`id_lingua`,`ordine`);

-- | 030000042201

-- stati_lingue
-- tipologia: tabella standard
ALTER TABLE `stati_lingue` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000042500

-- step
ALTER TABLE `step`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_funnel`,`nome`),
	ADD KEY `id_funnel` (`id_funnel`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `nome` (`nome`),
	ADD KEY `indice` (`id`,`id_funnel`,`ordine`,`nome`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000042501

-- step
ALTER TABLE `step` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000043000

-- task
ALTER TABLE `task`
	ADD PRIMARY KEY (`id`),
	ADD KEY `minuto` (`minuto`),
	ADD KEY `ora` (`ora`),
	ADD KEY `giorno_del_mese` (`giorno_del_mese`),
	ADD KEY `mese` (`mese`),
	ADD KEY `giorno_della_settimana` (`giorno_della_settimana`),
	ADD KEY `settimana` (`settimana`),
	ADD KEY `task` (`task`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `token` (`token`),
	ADD KEY `timestamp_esecuzione` (`timestamp_esecuzione`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`minuto`,`ora`,`giorno_del_mese`,`mese`,`giorno_della_settimana`,`settimana`,`task`,`data_archiviazione`,`token`,`timestamp_esecuzione`);

-- | 030000043001

-- task
ALTER TABLE `task` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000043600

-- telefoni
ALTER TABLE `telefoni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_anagrafica` (`id_anagrafica`,`numero`),
	ADD UNIQUE KEY `unica_organizzazione` (`id_organizzazione`,`numero`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_organizzazione` (`id_organizzazione`),
	ADD KEY `numero` (`numero`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`ordine`,`id_anagrafica`,`id_organizzazione`,`numero`,`se_notifiche`);

-- | 030000043601

-- telefoni
ALTER TABLE `telefoni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000044000

-- template
ALTER TABLE `template`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`codice`,`nome`,`tipo`,`se_mail`,`se_sms`);

-- | 030000044001

-- template
ALTER TABLE `template` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000045000

-- testate
ALTER TABLE `testate`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`nome`);

-- | 030000045001

-- testate
-- tipologia: tabella gestita
ALTER TABLE `testate` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050000

-- tipologie_anagrafica
ALTER TABLE `tipologie_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`sigla`,`se_persona_fisica`,`se_persona_giuridica`,`se_pubblica_amministrazione`);

-- | 030000050001

-- tipologie_anagrafica
ALTER TABLE `tipologie_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050100

-- tipologie_annunci
ALTER TABLE `tipologie_annunci`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000050101

-- tipologie_annunci
ALTER TABLE `tipologie_annunci` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050200

-- tipologie_asset
ALTER TABLE `tipologie_asset`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_veicoli`);

-- | 030000050201

-- tipologie_asset
ALTER TABLE `tipologie_asset` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050400

-- tipologie_attivita
ALTER TABLE `tipologie_attivita`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_anagrafica`,`se_agenda`,`se_sistema`,`se_stampa`,`se_corsi`);

-- | 030000050401

-- tipologie_attivita
ALTER TABLE `tipologie_attivita` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050430

-- tipologie_attivita_inps
ALTER TABLE `tipologie_attivita_inps`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `codice_inps` (`codice_inps`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`codice_inps`,`se_quadratura`);

-- | 030000050431

-- tipologie_attivita_inps
ALTER TABLE `tipologie_attivita_inps` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050450

-- tipologie_badge
ALTER TABLE `tipologie_badge`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000050451

-- tipologie_badge
-- tipologia: tabella assistita
ALTER TABLE `tipologie_badge` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050500

-- tipologie_banner
ALTER TABLE `tipologie_banner`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000050501

-- tipologie_banner
-- tipologia: tabella assistita
ALTER TABLE `tipologie_banner` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050550

-- tipologie_campagne
ALTER TABLE `tipologie_campagne`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000050551

-- tipologie_campagne
-- tipologia: tabella assistita
ALTER TABLE `tipologie_campagne` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050600

-- tipologie_chiavi
ALTER TABLE `tipologie_chiavi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000050601

-- tipologie_chiavi
-- tipologia: tabella assistita
ALTER TABLE `tipologie_chiavi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050700

-- tipologie_colli
ALTER TABLE `tipologie_colli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_udm_dimensioni` (`id_udm_dimensioni`),
	ADD KEY `id_udm_peso` (`id_udm_peso`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000050701

-- tipologie_colli
ALTER TABLE `tipologie_colli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050800

-- tipologie_contatti
ALTER TABLE `tipologie_contatti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000050801

-- tipologie_contatti
ALTER TABLE `tipologie_contatti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000050900

-- tipologie_contratti
ALTER TABLE `tipologie_contratti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`se_tesseramento`,`se_abbonamento`,`se_iscrizione`,`se_affiliazione`,`se_acquisto`,`se_locazione`,`se_libero`,`se_prenotazione`,`se_scalare`,`se_immobili`,`se_online`);

-- | 030000050901

-- tipologie_contratti
ALTER TABLE `tipologie_contratti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000051000

-- tipologie_corrispondenza
ALTER TABLE `tipologie_corrispondenza`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_massivo`,`se_corrispondenza`,`se_atto`,`se_ricevuta_ritorno`);

-- | 030000051001

-- tipologie_corrispondenza
ALTER TABLE `tipologie_corrispondenza` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000052600

-- tipologie_documenti
ALTER TABLE `tipologie_documenti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `codice_sdi` (`codice_sdi`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`sigla`,`html_entity`,`se_fattura`,`se_nota_credito`,`se_nota_debito`,`se_pro_forma`,`se_offerta`,`se_ordine`,`se_missione`,`se_ricevuta`,`se_trasporto`,`se_ecommerce`);

-- | 030000052601

-- tipologie_documenti
ALTER TABLE `tipologie_documenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000052700

-- tipologie_documenti_articoli
-- verifica: 2026-10-14 punto 6, riga 203
ALTER TABLE `tipologie_documenti_articoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`sigla`,`html_entity`,`font_awesome`,`se_raggruppamento`,`se_somma`,`se_alternativa`,`se_dettaglio`,`se_evasione`);

-- | 030000052701

-- tipologie_documenti_articoli
ALTER TABLE `tipologie_documenti_articoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000052800

-- tipologie_edifici
ALTER TABLE `tipologie_edifici`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000052801

-- tipologie_edifici
-- tipologia: tabella di supporto
ALTER TABLE `tipologie_edifici` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000052900

-- tipologie_immobili
ALTER TABLE `tipologie_immobili`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_residenziale`,`se_commerciale`);

-- | 030000052901

-- tipologie_immobili
-- tipologia: tabella di supporto
ALTER TABLE `tipologie_immobili` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000053000

-- tipologie_indirizzi
ALTER TABLE `tipologie_indirizzi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000053001

-- tipologie_indirizzi
ALTER TABLE `tipologie_indirizzi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000053200

-- tipologie_licenze
ALTER TABLE `tipologie_licenze`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000053201

-- tipologie_licenze
-- tipologia: tabella gestita
ALTER TABLE `tipologie_licenze` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000053300

-- tipologie_luoghi
ALTER TABLE `tipologie_luoghi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000053301

-- tipologie_luoghi
-- tipologia: tabella gestita
ALTER TABLE `tipologie_luoghi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000053400

-- tipologie_mastri
ALTER TABLE `tipologie_mastri`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_magazzino`,`se_conto`,`se_registro`,`se_credito`);

-- | 030000053401

-- tipologie_mastri
-- tipologia: tabella assistita
ALTER TABLE `tipologie_mastri` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000053600

-- tipologie_listini
ALTER TABLE `tipologie_listini`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000053601

-- tipologie_listini
ALTER TABLE `tipologie_listini` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000053700

-- tipologie_mail_status
ALTER TABLE `tipologie_mail_status`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `indice` (`id`,`ordine`,`codice`,`nome`,`se_recapitabile`);

-- | 030000053701

-- tipologie_mail_status
ALTER TABLE `tipologie_mail_status` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000053800

-- tipologie_notizie
ALTER TABLE `tipologie_notizie`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000053801

-- tipologie_notizie
ALTER TABLE `tipologie_notizie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000054000

-- tipologie_pagamenti
ALTER TABLE `tipologie_pagamenti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000054001

-- tipologie_pagamenti
ALTER TABLE `tipologie_pagamenti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000054100

-- tipologie_periodi
ALTER TABLE `tipologie_periodi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_corsi`,`se_tesseramenti`,`se_abbonamenti`);

-- | 030000054101

-- tipologie_periodi
-- tipologia: tabella gestita
ALTER TABLE `tipologie_periodi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000054200

-- tipologie_popup
ALTER TABLE `tipologie_popup`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000054201

-- tipologie_popup
-- tipologia: tabella assistita
ALTER TABLE `tipologie_popup` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000054600

-- tipologie_prodotti
ALTER TABLE `tipologie_prodotti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`se_colori`,`se_taglie`,`se_periodicita`,`se_tipologia_rinnovo`,`se_dimensioni`,`se_volume`,`se_capacita`,`se_peso`,`se_imballo`,`se_prodotto`,`se_servizio`);

-- | 030000054601

-- tipologie_prodotti
ALTER TABLE `tipologie_prodotti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000055000

-- tipologie_progetti
ALTER TABLE `tipologie_progetti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_produzione`,`se_contratto`,`se_pacchetto`,`se_progetto`,`se_consuntivo`,`se_forfait`,`se_didattica`);

-- | 030000055001

-- tipologie_progetti
ALTER TABLE `tipologie_progetti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000055400

-- tipologie_pubblicazioni
ALTER TABLE `tipologie_pubblicazioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_bozza`,`se_pubblicato`,`se_evidenza`,`se_anteprima`);

-- | 030000055401

-- tipologie_pubblicazioni
ALTER TABLE `tipologie_pubblicazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000055700

-- tipologie_rinnovi
ALTER TABLE `tipologie_rinnovi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_tesseramenti`,`se_iscrizioni`,`se_abbonamenti`,`se_licenze`,`se_contratti`,`se_progetti`);

-- | 030000055701

-- tipologie_rinnovi
ALTER TABLE `tipologie_rinnovi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000055800

-- tipologie_risorse
ALTER TABLE `tipologie_risorse`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000055801

-- tipologie_risorse
-- tipologia: tabella assistita
ALTER TABLE `tipologie_risorse` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000055900

-- tipologie_sconti
ALTER TABLE `tipologie_sconti`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000055901

-- tipologie_sconti
ALTER TABLE `tipologie_sconti` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000056000

-- tipologie_spedizioni
ALTER TABLE `tipologie_spedizioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000056001

-- tipologie_spedizioni
ALTER TABLE `tipologie_spedizioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000056200

-- tipologie_telefoni
ALTER TABLE `tipologie_telefoni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000056201

-- tipologie_telefoni
ALTER TABLE `tipologie_telefoni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000056600

-- tipologie_todo
ALTER TABLE `tipologie_todo`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_agenda`,`se_ticket`,`se_ordinaria`,`se_straordinaria`,`se_commerciale`,`se_produzione`,`se_amministrazione`,`se_risorse_umane`,`se_logistica`,`se_corsi`);

-- | 030000056601

-- tipologie_todo
ALTER TABLE `tipologie_todo` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000056800

-- tipologie_url
ALTER TABLE `tipologie_url`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000056801

-- tipologie_url
ALTER TABLE `tipologie_url` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000056850

-- tipologie_vani
ALTER TABLE `tipologie_vani`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000056851

-- tipologie_vani
ALTER TABLE `tipologie_vani` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000056900

-- tipologie_veicoli
ALTER TABLE `tipologie_veicoli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`);

-- | 030000056901

-- tipologie_veicoli
ALTER TABLE `tipologie_veicoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000056950

-- tipologie_zone
ALTER TABLE `tipologie_zone`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`ordine`,`nome`,`html_entity`,`font_awesome`,`se_ecommerce`,`se_commerciale`,`se_immobiliare`);

-- | 030000056951

-- tipologie_zone
-- tipologia: tabella gestita
ALTER TABLE `tipologie_zone` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000060000

-- todo
ALTER TABLE `todo`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`codice`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_cliente` (`id_cliente`),
	ADD KEY `id_contatto` (`id_contatto`),
	ADD KEY `id_indirizzo` (`id_indirizzo`),
	ADD KEY `id_luogo` (`id_luogo`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_pianificazione` (`id_pianificazione`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `id_documento` (`id_documento`),
	ADD KEY `id_documenti_articoli` (`id_documenti_articoli`),
	ADD KEY `id_istruzione` (`id_istruzione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`id_anagrafica`,`id_cliente`,`id_contatto`,`id_luogo`,`id_progetto`,`id_pianificazione`,`data_chiusura`),
	ADD KEY `indice_scadenza` (`id`,`id_tipologia`,`id_anagrafica`,`id_cliente`,`id_progetto`,`data_scadenza`,`ora_scadenza`),
	ADD KEY `indice_programmazione` (`id`,`id_tipologia`,`id_anagrafica`,`id_cliente`,`id_luogo`,`id_progetto`,`data_programmazione`,`ora_inizio_programmazione`,`ora_fine_programmazione`,`anno_programmazione`,`settimana_programmazione`),
	ADD KEY `indice_archiviazione` (`id`,`id_tipologia`,`id_anagrafica`,`id_cliente`,`id_progetto`,`data_archiviazione`); 

-- | 030000060001

-- todo
ALTER TABLE `todo` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000060100

-- todo_matricole
-- tipologia: tabella gestita
ALTER TABLE `todo_matricole`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_todo`,`id_matricola`,`id_ruolo`), 
	ADD KEY `id_todo` (`id_todo`), 
	ADD KEY `id_matricola` (`id_matricola`), 
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_todo`,`id_matricola`,`id_ruolo`);

-- | 030000060101

-- todo_matricole
-- tipologia: tabella gestita
ALTER TABLE `todo_matricole` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000062000

-- udm
ALTER TABLE `udm`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD UNIQUE KEY `sigla` (`sigla`),
	ADD KEY `id_base` (`id_base`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_base`,`nome`,`sigla`,`conversione`);

-- | 030000062001

-- udm
ALTER TABLE `udm` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000062600

-- url
ALTER TABLE `url`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_anagrafica` (`id_anagrafica`,`url`),
	ADD UNIQUE KEY `unica_organizzazione` (`id_organizzazione`,`url`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_organizzazione` (`id_organizzazione`),
	ADD KEY `url` (`url`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`ordine`,`nome`,`id_anagrafica`,`id_organizzazione`,`url`);

-- | 030000062601

-- url
ALTER TABLE `url` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000062900

-- valutazioni
-- tipologia: tabella gestita
-- verifica: 2022-04-28 Chiara GDL
ALTER TABLE `valutazioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_immobile` (`id_immobile`,`timestamp_valutazione`),
	ADD UNIQUE KEY `unica_matricola` (`id_matricola`,`timestamp_valutazione`),
	ADD UNIQUE KEY `unica_anagrafica` (`id_anagrafica`,`timestamp_valutazione`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `id_matricola` (`id_matricola`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_valutatore` (`id_valutatore`),
	ADD KEY `id_condizione` (`id_condizione`),
	ADD KEY `id_disponibilita` (`id_disponibilita`),
	ADD KEY `id_classe_energetica` (`id_classe_energetica`),
	ADD KEY `id_valuta` (`id_valuta`),
	ADD KEY `timestamp_valutazione` (`timestamp_valutazione`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_immobile`,`id_matricola`,`id_anagrafica`,`id_valutatore`,`id_condizione`,`id_disponibilita`,`id_classe_energetica`,`timestamp_valutazione`); 

-- | 030000062901

-- valutazioni
-- tipologia: tabella gestita
ALTER TABLE `valutazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000062925

-- valutazioni_caratteristiche
ALTER TABLE `valutazioni_caratteristiche`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_valutazione`,`id_caratteristica`,`id_lingua`),
	ADD KEY `id_valutazione` (`id_valutazione`),
	ADD KEY `id_caratteristica` (`id_caratteristica`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_valutazione`,`id_caratteristica`,`id_lingua`,`se_assente`);

-- | 030000062926

-- valutazioni_caratteristiche
ALTER TABLE `valutazioni_caratteristiche` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000062950

-- valutazioni_certificazioni
-- tipologia: tabella gestita
-- verifica: 2022-05-23 Chiara GDL
ALTER TABLE `valutazioni_certificazioni`
	ADD PRIMARY KEY (`id`), 
	ADD UNIQUE KEY `unica` (`id_valutazione`,`id_certificazione`, `codice`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_certificazione` (`id_certificazione`), 
	ADD KEY `id_valutazione` (`id_valutazione`), 
	ADD KEY `id_emittente` (`id_emittente`), 
	ADD KEY `nome` (`nome`), 
	ADD KEY `codice` (`codice`),
	ADD KEY `data_emissione` (`data_emissione`), 
	ADD KEY `data_scadenza` (`data_scadenza`), 
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_valutazione`,`id_certificazione`,`codice`, `id_emittente`, `nome`, `data_emissione`, `data_scadenza`);

-- | 030000062951

-- valutazioni_certificazioni
-- tipologia: tabella gestita
ALTER TABLE `valutazioni_certificazioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000063000

-- valute
ALTER TABLE `valute`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`iso4217`),
	ADD UNIQUE KEY `unica_nome` (`nome`),
	ADD KEY `indice` (`id`,`nome`,`iso4217`,`decimali`);

-- | 030000063001

-- valute
ALTER TABLE `valute` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000063200

-- vani
ALTER TABLE `vani`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_immobile`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_immobile` (`id_immobile`),
	ADD KEY `nome` (`nome`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`nome`,`id_immobile`);

-- | 030000063201

-- vani
ALTER TABLE `vani` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000063210

-- vani_anagrafica
ALTER TABLE `vani_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_vano`,`id_anagrafica`,`id_ruolo`),
	ADD KEY `id_vano` (`id_vano`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_vano`,`id_anagrafica`,`id_ruolo`);

-- | 030000063211

-- vani_anagrafica
ALTER TABLE `vani_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000063250

-- vani_caratteristiche
ALTER TABLE `vani_caratteristiche`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_vano`,`id_caratteristica`,`id_lingua`),
	ADD KEY `id_vano` (`id_vano`),
	ADD KEY `id_caratteristica` (`id_caratteristica`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_vano`,`id_caratteristica`,`id_lingua`,`se_assente`);

-- | 030000063251

-- vani_caratteristiche
ALTER TABLE `vani_caratteristiche` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000063500

-- taglie
ALTER TABLE `taglie`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`nome`),
	ADD KEY `id_tipologia_prodotti` (`id_tipologia_prodotti`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`nome`,`id_tipologia_prodotti`,`sesso`,`taglia_internazionale`);

-- | 030000063501

-- taglie
ALTER TABLE `taglie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
-- | 030000064000

-- veicoli
ALTER TABLE `veicoli`
	ADD PRIMARY KEY (`id`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_costruttore` (`id_costruttore`),
	ADD KEY `targa` (`targa`),
	ADD KEY `nome` (`nome`),
	ADD KEY `data_archiviazione` (`data_archiviazione`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`targa`,`nome`,`data_archiviazione`);

-- | 030000064001

-- veicoli
ALTER TABLE `veicoli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000065000

-- video
ALTER TABLE `video`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_anagrafica` (`id_anagrafica`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_annuncio` (`id_annuncio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_prodotto` (`id_prodotto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_articolo` (`id_articolo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_indirizzo` (`id_indirizzo`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_progetto` (`id_progetto`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_immobile` (`id_immobile`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_vano` (`id_vano`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_pagina` (`id_pagina`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_file` (`id_file`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_prodotti` (`id_categoria_prodotti`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_marchio` (`id_marchio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_marchi` (`id_categoria_marchi`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_risorsa` (`id_risorsa`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_risorse` (`id_categoria_risorse`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_notizia` (`id_notizia`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_notizie` (`id_categoria_notizie`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_annunci` (`id_categoria_annunci`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_categoria_progetti` (`id_categoria_progetti`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_edificio` (`id_edificio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_valutazione` (`id_valutazione`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_audio` (`id_audio`,`id_ruolo`,`id_lingua`,`path`),
	ADD UNIQUE KEY `unica_immagine` (`id_immagine`,`id_ruolo`,`id_lingua`,`path`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_lingua` (`id_lingua`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`nome`,`id_lingua`,`id_ruolo`,`path`);

-- | 030000065001

-- video
ALTER TABLE `video` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000100000

-- zone
-- tipologia: tabella assistita
-- verifica: 2022-06-16 13:16 Chiara GDL
ALTER TABLE `zone`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_genitore`,`id_tipologia`,`codice`,`nome`);
    

-- | 030000100001

-- zone
-- tipologia: tabella assistita
ALTER TABLE `zone` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000100100

-- zone_cap
-- tipologia: tabella gestita
-- verifica: 2022-06-16 13:16 Chiara GDL
ALTER TABLE `zone_cap`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_zona`,`cap`), 
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`), 
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`, `id_zona`,`cap`);

-- | 030000100101

-- zone_cap
-- tipologia: tabella gestita
ALTER TABLE `zone_cap` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000100200

-- zone_indirizzi
-- tipologia: tabella gestita
-- verifica: 2022-06-16 13:16 Chiara GDL
ALTER TABLE `zone_indirizzi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_zona`,`id_indirizzo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_indirizzo` (`id_indirizzo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`, `id_zona`,`id_indirizzo`);

-- | 030000100201

-- zone_indirizzi
-- tipologia: tabella gestita
ALTER TABLE `zone_indirizzi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000100300

-- zone_provincie
-- tipologia: tabella gestita
-- verifica: 2026-11-12 punto 7b
ALTER TABLE `zone_provincie`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_zona`,`id_provincia`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_provincia` (`id_provincia`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`, `id_zona`,`id_provincia`);

-- | 030000100301

-- zone_provincie
-- tipologia: tabella gestita
ALTER TABLE `zone_provincie` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000100400

-- zone_stati
-- tipologia: tabella gestita
-- verifica: 2022-06-16 13:16 Chiara GDL
ALTER TABLE `zone_stati`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_zona`,`id_stato`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_stato` (`id_stato`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`, `id_zona`,`id_stato`);

-- | 030000100401

-- zone_stati
-- tipologia: tabella gestita
ALTER TABLE `zone_stati` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000999000

-- test
ALTER TABLE `test`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`codice`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`codice`,`nome`);

-- | 030000999001

-- test
ALTER TABLE `test` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000999002

-- carrelli
ALTER TABLE `carrelli`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`codice`),
	ADD UNIQUE KEY `session` (`session`),
	ADD KEY `id_sito` (`id_sito`),
	ADD KEY `id_listino` (`id_listino`),
	ADD KEY `id_zona` (`id_zona`),
	ADD KEY `id_campagna` (`id_campagna`),
	ADD KEY `id_reseller` (`id_reseller`),
	ADD KEY `id_affiliato` (`id_affiliato`),
	ADD KEY `id_affiliazione` (`id_affiliazione`),
	ADD KEY `fatturazione_id_tipologia_documento` (`fatturazione_id_tipologia_documento`),
	ADD KEY `id_coupon` (`id_coupon`),
	ADD KEY `ordine_pagamento` (`ordine_pagamento`),
	ADD KEY `utm_id` (`utm_id`),
	ADD KEY `utm_source` (`utm_source`),
	ADD KEY `utm_medium` (`utm_medium`),
	ADD KEY `utm_campaign` (`utm_campaign`),
	ADD KEY `utm_term` (`utm_term`),
	ADD KEY `utm_content` (`utm_content`),
	ADD KEY `destinatario_id_tipologia_anagrafica` (`destinatario_id_tipologia_anagrafica`),
	ADD KEY `destinatario_id_anagrafica` (`destinatario_id_anagrafica`),
	ADD KEY `destinatario_id_account` (`destinatario_id_account`),
	ADD KEY `destinatario_id_comune` (`destinatario_id_comune`),
	ADD KEY `destinatario_id_provincia` (`destinatario_id_provincia`),
	ADD KEY `destinatario_id_stato` (`destinatario_id_stato`),
	ADD KEY `destinatario_id_comune_nascita` (`destinatario_id_comune_nascita`),
	ADD KEY `destinatario_id_provincia_nascita` (`destinatario_id_provincia_nascita`),
	ADD KEY `destinatario_id_stato_nascita` (`destinatario_id_stato_nascita`),
	ADD KEY `intestazione_id_tipologia_anagrafica` (`intestazione_id_tipologia_anagrafica`),
	ADD KEY `intestazione_id_anagrafica` (`intestazione_id_anagrafica`),
	ADD KEY `intestazione_id_account` (`intestazione_id_account`),
	ADD KEY `intestazione_id_comune` (`intestazione_id_comune`),
	ADD KEY `intestazione_id_provincia` (`intestazione_id_provincia`),
	ADD KEY `intestazione_id_stato` (`intestazione_id_stato`),
	ADD KEY `intestazione_id_comune_nascita` (`intestazione_id_comune_nascita`),
	ADD KEY `intestazione_id_provincia_nascita` (`intestazione_id_provincia_nascita`),
	ADD KEY `intestazione_id_stato_nascita` (`intestazione_id_stato_nascita`),
	ADD KEY `id_account_evasione` (`id_account_evasione`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`codice`,`id_sito`,`id_listino`,`intestazione_id_anagrafica`,`destinatario_id_anagrafica`,`prezzo_lordo_finale`,`provider_checkout`,`timestamp_checkout`,`provider_pagamento`,`timestamp_pagamento`,`status_pagamento`,`timestamp_evasione`);

-- | 030000999003

-- rinnovi
ALTER TABLE `rinnovi`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica_codice` (`codice`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_periodicita` (`id_periodicita`),
	ADD KEY `id_progetto` (`id_progetto`),
	ADD KEY `id_contratto` (`id_contratto`),
	ADD KEY `id_pianificazione` (`id_pianificazione`),
	ADD KEY `id_categoria_progetti` (`id_categoria_progetti`),
	ADD KEY `id_licenza` (`id_licenza`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_periodo` (`id_periodo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`id_progetto`,`id_contratto`,`id_categoria_progetti`,`id_licenza`,`data_inizio`,`data_fine`,`se_automatico`);

-- | 030000999004

-- licenze
ALTER TABLE `licenze`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `codice` (`codice`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_rivenditore` (`id_rivenditore`),
	ADD KEY `id_account_proprietario` (`id_account_proprietario`),
	ADD KEY `id_gruppo_proprietario` (`id_gruppo_proprietario`),
	ADD KEY `id_diritto_proprietario` (`id_diritto_proprietario`),
	ADD KEY `id_diritto_gruppo` (`id_diritto_gruppo`),
	ADD KEY `id_diritto_altri` (`id_diritto_altri`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`id_tipologia`,`codice`,`nome`,`id_anagrafica`,`id_rivenditore`);

-- | 030000999005

-- contratti_anagrafica
ALTER TABLE `contratti_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_contratto`,`id_anagrafica`,`id_ruolo`),
	ADD KEY `id_contratto` (`id_contratto`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_contratto`,`id_anagrafica`,`id_ruolo`);

-- | 030000999010

-- ruoli_anagrafica
-- NB: senza questa PRIMARY KEY il vincolo notizie_anagrafica.id_ruolo -> ruoli_anagrafica.id
-- non si puo' creare ( errno 150 ), e la ricostruzione dai patch si ferma li'.
ALTER TABLE `ruoli_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_genitore`,`nome`),
	ADD KEY `id_genitore` (`id_genitore`),
	ADD KEY `indice` (`id`,`id_genitore`,`nome`,`html_entity`,`font_awesome`);

-- | 030000999011

-- ruoli_anagrafica
ALTER TABLE `ruoli_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000999012

-- notizie_anagrafica
ALTER TABLE `notizie_anagrafica`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id_notizia`,`id_anagrafica`,`id_ruolo`),
	ADD KEY `id_notizia` (`id_notizia`),
	ADD KEY `id_anagrafica` (`id_anagrafica`),
	ADD KEY `id_ruolo` (`id_ruolo`),
	ADD KEY `ordine` (`ordine`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
	ADD KEY `indice` (`id`,`ordine`,`id_notizia`,`id_anagrafica`,`id_ruolo`);

-- | 030000999013

-- notizie_anagrafica
ALTER TABLE `notizie_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000999020

-- istruzioni
ALTER TABLE `istruzioni`
	ADD PRIMARY KEY (`id`),
	ADD UNIQUE KEY `unica` (`id`,`id_tipologia`,`nome`),
	ADD KEY `id_tipologia` (`id_tipologia`),
	ADD KEY `id_prodotto` (`id_prodotto`),
	ADD KEY `id_articolo` (`id_articolo`),
	ADD KEY `id_account_inserimento` (`id_account_inserimento`),
	ADD KEY `id_account_aggiornamento` (`id_account_aggiornamento`);

-- | 030000999021

-- istruzioni
ALTER TABLE `istruzioni` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;


-- | 030000999102

-- carrelli
ALTER TABLE `carrelli` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000999103

-- rinnovi
ALTER TABLE `rinnovi` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000999104

-- licenze
ALTER TABLE `licenze` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | 030000999105

-- contratti_anagrafica
ALTER TABLE `contratti_anagrafica` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

-- | FINE FILE
