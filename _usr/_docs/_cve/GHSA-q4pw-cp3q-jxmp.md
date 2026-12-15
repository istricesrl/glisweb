# GHSA-q4pw-cp3q-jxmp — phpseclib/phpseclib: ChaCha20-Poly1305 decrypt skips the tag check on the libsodium engine when the Poly1305 key is auto-derived

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | alta ( CVSS non indicato dall'advisory ); CVE non indicato |
| versioni affette | 3.0.0-3.0.58; 4.0.0-4.0.3 |
| versioni corrette | 3.0.59; 4.0.4 |
| pubblicata | 2026-11-20 |
| valutata | 2026-12-15 |
| esito | non esposto: `Crypt\ChaCha20` con Poly1305 non e' usata dal framework |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-q4pw-cp3q-jxmp>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-q4pw-cp3q-jxmp>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-pk8b-hbrx-nn4d`

effetti
=======
Integrita' persa: con ChaCha20-Poly1305 su libsodium e chiave Poly1305 derivata automaticamente, `decrypt()` non controlla il tag di autenticazione e restituisce il testo in chiaro anche con tag errato o azzerato, cosi' il cifrato puo' essere modificato senza che nessuno se ne accorga.

come si sfrutta
===============
L'attaccante deve poter alterare un cifrato prodotto con ChaCha20-Poly1305 e farlo decifrare all'applicazione; il motore libsodium e' quello preferito quando `ext-sodium` e' presente, cioe' quasi sempre.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `Crypt\ChaCha20` non e' usata. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 3 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 3.0.59 e 4.0.4. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: `Crypt\ChaCha20` con Poly1305 non e' usata dal framework
