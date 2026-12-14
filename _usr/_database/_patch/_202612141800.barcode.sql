-- 2026-12-14 — barcode: i codici a barre di articoli e prodotti, al posto di barcode_articoli
--
-- Decisione di Fabio del 14/12/2026 ( posta di bernispa 20261214-174821-oty4 ): la tabella si chiama barcode, e non
-- barcode_articoli, perché un barcode si può legare a un articolo o a un prodotto; un articolo o un prodotto possono
-- avere più barcode, ciascuno con quantità, unità di misura e note, e anche più d'uno per la stessa quantità. Resta
-- unico il barcode; cade il vincolo unica_articolo ( id_articolo, quantita ).
--
-- Cosa fa: crea barcode se non c'è, ci copia le righe di barcode_articoli con lo stesso id, poi toglie la vista e la
-- tabella vecchie. Non si fa con RENAME TABLE perché su un database che nasce da zero i file base creano già barcode e
-- la 202612101400 crea comunque barcode_articoli ( vuota ): copiare e togliere va bene in tutti e due i casi.
--
-- Niente CHECK su ( id_articolo IS NULL ) <> ( id_prodotto IS NULL ): MariaDB 11 rifiuta nel CHECK le colonne di una
-- chiave esterna con ON UPDATE CASCADE ( errore 1901 ), e il deploy del 14/12/2026 è tornato indietro su tutti i
-- canali. Che ci sia uno solo dei due lo garantiscono le macro dei form, l'importatore e la maschera dell'app.
--
-- Cosa NON fa: non crea barcode_view, che sta nel file base delle viste.
--
-- NON IDEMPOTENTE: la copia presuppone che barcode_articoli esista ancora.

-- | 202612141800

-- barcode: la tabella nuova, come nei file base
CREATE TABLE IF NOT EXISTS `barcode` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_articolo` bigint(20) DEFAULT NULL,
  `id_prodotto` bigint(20) DEFAULT NULL,
  `barcode` char(64) NOT NULL,
  `id_udm` bigint(20) DEFAULT NULL,
  `quantita` int(11) NOT NULL,
  `note` text DEFAULT NULL,
  `id_account_inserimento` bigint(20) DEFAULT NULL,
  `timestamp_inserimento` int(11) DEFAULT NULL,
  `id_account_aggiornamento` bigint(20) DEFAULT NULL,
  `timestamp_aggiornamento` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `barcode` (`barcode`),
  KEY `id_articolo` (`id_articolo`),
  KEY `id_prodotto` (`id_prodotto`),
  KEY `id_udm` (`id_udm`),
  KEY `id_account_inserimento` (`id_account_inserimento`),
  KEY `id_account_aggiornamento` (`id_account_aggiornamento`),
  KEY `indice` (`id`,`id_articolo`,`id_prodotto`,`barcode`,`id_udm`,`quantita`),
  CONSTRAINT `barcode_ibfk_01` FOREIGN KEY (`id_articolo`) REFERENCES `articoli` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `barcode_ibfk_02` FOREIGN KEY (`id_prodotto`) REFERENCES `prodotti` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `barcode_ibfk_03_nofollow` FOREIGN KEY (`id_udm`) REFERENCES `udm` (`id`) ON DELETE SET NULL ON UPDATE SET NULL,
  CONSTRAINT `barcode_ibfk_98_nofollow` FOREIGN KEY (`id_account_inserimento`) REFERENCES `account` (`id`) ON DELETE SET NULL ON UPDATE SET NULL,
  CONSTRAINT `barcode_ibfk_99_nofollow` FOREIGN KEY (`id_account_aggiornamento`) REFERENCES `account` (`id`) ON DELETE SET NULL ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- | 202612141801

-- barcode: le righe di barcode_articoli, con lo stesso id
INSERT INTO `barcode` ( `id`, `id_articolo`, `barcode`, `quantita`, `id_account_inserimento`, `timestamp_inserimento`, `id_account_aggiornamento`, `timestamp_aggiornamento` )
SELECT `id`, `id_articolo`, `barcode`, `quantita`, `id_account_inserimento`, `timestamp_inserimento`, `id_account_aggiornamento`, `timestamp_aggiornamento`
FROM `barcode_articoli`;

-- | 202612141802

-- barcode_articoli_view: sostituita da barcode_view
DROP VIEW IF EXISTS `barcode_articoli_view`;

-- | 202612141803

-- barcode_articoli: sostituita da barcode
DROP TABLE IF EXISTS `barcode_articoli`;

-- | FINE
