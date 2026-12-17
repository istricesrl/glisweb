-- 2026-11-12 — documenti_view_static: la KEY del filtro di classe
--
-- Schema canonico, punto 6, viste non di famiglia ( offerte_view ), decisione di Fabio del 12/11/2026 ( R1 ): una classe
-- di righe si filtra, non si materializza. Si materializza la vista della tabella base, e il modulo di una classe ( le
-- offerte di _DO040, le fatture di _DO010 ) la restringe su id_tipologia; la statica ha quindi la KEY del filtro di classe
-- accanto a quella dell'ordine dell'elenco. Con centinaia di migliaia di documenti, senza questa KEY l'elenco di una classe
-- ( id_tipologia IN ( ... ) AND data_archiviazione IS NULL ORDER BY data DESC ) scorre tutta la statica.
--
-- Cosa fa: aggiunge a documenti_view_static la KEY tipologia_data ( id_tipologia, data_archiviazione, data ), con la
-- procedura della 202611121300: una statica che su un deploy non c'e' si salta, e rilanciata l'ADD KEY da' 1061, che
-- la procedura tollera; ogni altro errore ferma la patch ( 15/12/2026 ).
--
-- Cosa NON fa: nessuna colonna nuova, nessun cambio a offerte_view / offerte_view_static ( deprecate, solo-legacy con
-- _0400.documenti: cambia solo la loro testata nei file base ).
--
-- IDEMPOTENTE.

-- | 202611121400

-- la procedura che, se la statica c'e', prova un'istruzione: tollera il "gia' fatto" ( 1060, 1061 ),
-- ogni altro errore ferma la patch ( 15/12/2026 )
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

-- | 202611121401

-- documenti_view_static: la KEY del filtro di classe
CALL `__patch_statiche_forma__`( 'documenti_view_static', 'ALTER TABLE `documenti_view_static` ADD KEY `tipologia_data` (`id_tipologia`,`data_archiviazione`,`data`)' );

-- | FINE FILE
