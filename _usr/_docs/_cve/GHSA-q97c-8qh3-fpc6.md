# GHSA-q97c-8qh3-fpc6 — phpseclib/phpseclib: phpseclib 3.0.56 — non-constant-time X25519 scalar multiplication permits full private-key recovery

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | media, CVSS 3.1 6.3 ( `AV:L/AC:H/PR:L/UI:N/S:U/C:H/I:H/A:N` ); CVE-2026-84308 |
| versioni affette | fino alla 3.0.56; 4.0.0 |
| versioni corrette | 3.0.57; 4.0.1 |
| pubblicata | 2026-08-26 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non usa X25519 di phpseclib, e l'attacco richiede un osservatore locale con misure fini dei tempi |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-q97c-8qh3-fpc6>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-84308>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-q97c-8qh3-fpc6>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-12sz-bcny-pk4m`

effetti
=======
Recupero della chiave privata: la moltiplicazione scalare X25519 in PHP puro non e' a tempo costante ( riduzioni modulari dipendenti dal dato ), e chi osserva i tempi di ogni passo ricava la chiave privata di 251 bit.

come si sfrutta
===============
Serve un osservatore locale con risoluzione per passo ( vettore `AV:L`, `PR:L` ) che misuri i tempi di una operazione X25519 con la chiave segreta.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `Crypt\EC` con curva Curve25519 non e' usata. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 3 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 3.0.57 e 4.0.1. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non usa X25519 di phpseclib, e l'attacco richiede un osservatore locale con misure fini dei tempi
