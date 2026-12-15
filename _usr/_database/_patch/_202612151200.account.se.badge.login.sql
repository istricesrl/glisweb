-- 2026-12-15 — account: il flag se_badge_login per il login da badge
--
-- Decisione di Fabio del 15/12/2026: chi condivide un terminale con un lettore di QR in modalità tastiera può entrare
-- leggendo il proprio badge, senza digitare username e password a ogni cambio. Il badge porta un token JWT senza
-- scadenza, stampato come QR e letto nel campo badge del form di login ( _src/_config/_210.auth.php ); vale solo per
-- gli account che hanno il flag acceso, e il cambio password lo annulla ( timestamp_cambio_password > iat ).
--
-- Cosa fa: aggiunge `account`.`se_badge_login` ( tinyint(1), dopo `se_attivo` ).
--
-- Cosa NON fa: non accende il flag su nessun account, e non ricrea account_view, che sta nel file base delle viste.
--
-- IDEMPOTENTE.

-- | 202612151200

-- account
ALTER TABLE `account`
	ADD COLUMN IF NOT EXISTS `se_badge_login` tinyint(1) DEFAULT NULL AFTER `se_attivo`;

-- | FINE FILE
