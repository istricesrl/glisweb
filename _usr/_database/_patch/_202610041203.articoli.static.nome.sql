-- 2026-10-04 — articoli_view_static.nome da char(128) a varchar(512)
--
-- nome nella vista e' prodotto + articolo e supera i 128 caratteri: su polmasi prod il ripopolamento della
-- statica ( _202610041200, blocco 1202 ) e' fallito con 1406 su 8 articoli. Si allarga la colonna e si ripopola.
--
-- Dal 17/11/2026 qui stanno anche le colonne di _202610041200, e tutto passa dalla procedura di _202611121300: su un
-- DB legacy senza la statica i blocchi si fermavano in 1146, adesso si saltano. La procedura si crea nel 1205, piu'
-- in alto di tutti i blocchi vecchi, perche' la trovi anche un deploy fermo a meta'.

-- | 202610041203

-- vuota dal 17/11/2026: si fermava in 1146 su un DB legacy senza articoli_view_static; sta nel 202610041206

-- | 202610041204

-- vuota dal 17/11/2026: si fermava in 1146 su un DB legacy senza articoli_view_static; sta nel 202610041207

-- | 202610041205

-- la procedura che, se la tabella c'e', prova un'istruzione: tollera il "gia' fatto" ( 1060, 1061 ), ogni
-- altro errore ferma la patch ( 15/12/2026 ); e' quella di _202611121300, creata in un blocco piu' alto di tutti quelli vecchi del file perche' la trovi anche un
-- deploy fermo a meta' ( 17/11/2026 )
CREATE OR REPLACE PROCEDURE `__patch_statiche_forma__`( IN tabella VARCHAR(64) CHARSET utf8 COLLATE utf8_general_ci, IN istruzione LONGTEXT )
BEGIN

    DECLARE messaggio TEXT DEFAULT NULL;
    DECLARE numero INT DEFAULT 0;
    DECLARE condizioni INT DEFAULT 0;

    -- il controllo di esistenza sta fuori dall'handler: se fallisce ( p.es. 1267, collation del parametro diversa da
    -- quella di information_schema ) deve fermare la patch, non farla risultare OK senza aver fatto niente ( 15/12/2026 )
    IF EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = tabella ) THEN

        BEGIN
            DECLARE CONTINUE HANDLER FOR SQLEXCEPTION
                BEGIN
                    GET DIAGNOSTICS condizioni = NUMBER;
                    GET DIAGNOSTICS CONDITION condizioni numero = MYSQL_ERRNO, messaggio = MESSAGE_TEXT;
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

-- | 202610041206

-- articoli_view_static: le tre colonne con cui comincia la vista e nome a varchar(512) ( erano 1201, 1202 e 1203 )
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'ALTER TABLE `articoli_view_static`
	ADD COLUMN IF NOT EXISTS `tipologia_listino` char(64) DEFAULT NULL FIRST,
	ADD COLUMN IF NOT EXISTS `pubblicazione` char(32) DEFAULT NULL FIRST,
	ADD COLUMN IF NOT EXISTS `id_tipologia_pubblicazione` bigint(20) DEFAULT NULL FIRST,
	MODIFY `nome` varchar(512) DEFAULT NULL' );

-- | 202610041207

-- articoli_view_static: il ripopolamento ( era il 1204 )
CALL `__patch_statiche_forma__`( 'articoli_view_static', 'REPLACE INTO `articoli_view_static` ( `id_tipologia_pubblicazione`, `pubblicazione`, `tipologia_listino`, `id`, `codice`, `id_prodotto`, `prodotto`, `ordine`, `ean`, `isbn`, `id_reparto`, `id_taglia`, `id_colore`, `id_periodicita`, `periodicita`, `id_tipologia_rinnovo`, `tipologia_rinnovo`, `larghezza`, `lunghezza`, `altezza`, `id_udm_dimensioni`, `udm_dimensioni`, `peso`, `id_udm_peso`, `udm_peso`, `volume`, `id_udm_volume`, `udm_volume`, `capacita`, `id_udm_capacita`, `udm_capacita`, `durata`, `id_udm_durata`, `udm_durata`, `nome`, `id_categorie`, `categorie`, `prezzi`, `data_archiviazione`, `id_account_inserimento`, `timestamp_inserimento`, `id_account_aggiornamento`, `timestamp_aggiornamento`, `__label__` )
	SELECT `id_tipologia_pubblicazione`, `pubblicazione`, `tipologia_listino`, `id`, `codice`, `id_prodotto`, `prodotto`, `ordine`, `ean`, `isbn`, `id_reparto`, `id_taglia`, `id_colore`, `id_periodicita`, `periodicita`, `id_tipologia_rinnovo`, `tipologia_rinnovo`, `larghezza`, `lunghezza`, `altezza`, `id_udm_dimensioni`, `udm_dimensioni`, `peso`, `id_udm_peso`, `udm_peso`, `volume`, `id_udm_volume`, `udm_volume`, `capacita`, `id_udm_capacita`, `udm_capacita`, `durata`, `id_udm_durata`, `udm_durata`, `nome`, `id_categorie`, `categorie`, `prezzi`, `data_archiviazione`, `id_account_inserimento`, `timestamp_inserimento`, `id_account_aggiornamento`, `timestamp_aggiornamento`, `__label__` FROM `articoli_view`' );

-- | FINE
