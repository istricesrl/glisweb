-- 2026-12-10 — barcode_articoli: i codici a barre delle confezioni di un articolo
--
-- Richiesta di Fabio del 10/12/2026 ( posta di bernispa 20261210-124940-brgh ): il riquadro barcode della scheda
-- dell'articolo ( _mod/_4100.prodotti ) passa nello standard. In bernispa le righe stavano in __report_barcode_qta__,
-- col barcode come chiave primaria; nello standard la tabella si chiama barcode_articoli, ha l'id numerico come le
-- altre tabelle gestite e il barcode in una colonna sua, unica.
--
-- Cosa fa: crea barcode_articoli con indici e chiavi esterne. Le viste stanno nel file base.
--
-- Cosa NON fa: non copia le righe di __report_barcode_qta__, che esiste solo in bernispa: la migrazione la fa quel
-- deploy, una tantum.
--
-- IDEMPOTENTE.

-- | 202612101400

-- barcode_articoli: i barcode delle confezioni, ciascuno con i pezzi che contiene
CREATE TABLE IF NOT EXISTS `barcode_articoli` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_articolo` bigint(20) NOT NULL,
  `barcode` char(64) NOT NULL,
  `quantita` int(11) NOT NULL,
  `id_account_inserimento` bigint(20) DEFAULT NULL,
  `timestamp_inserimento` int(11) DEFAULT NULL,
  `id_account_aggiornamento` bigint(20) DEFAULT NULL,
  `timestamp_aggiornamento` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `barcode` (`barcode`),
  UNIQUE KEY `unica_articolo` (`id_articolo`,`quantita`),
  KEY `id_account_inserimento` (`id_account_inserimento`),
  KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
  KEY `indice` (`id`,`id_articolo`,`barcode`,`quantita`),
  CONSTRAINT `barcode_articoli_ibfk_01` FOREIGN KEY (`id_articolo`) REFERENCES `articoli` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `barcode_articoli_ibfk_98_nofollow` FOREIGN KEY (`id_account_inserimento`) REFERENCES `account` (`id`) ON DELETE SET NULL ON UPDATE SET NULL,
  CONSTRAINT `barcode_articoli_ibfk_99_nofollow` FOREIGN KEY (`id_account_aggiornamento`) REFERENCES `account` (`id`) ON DELETE SET NULL ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- | FINE
