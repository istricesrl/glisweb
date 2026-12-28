# GHSA-r4vx-8c4x-f5m8 — phpseclib/phpseclib: SFTP::get() runs a server-chosen local file name such as "system" as a PHP function

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | high |
| versioni affette | `>=1.0.20,<=1.0.32\|>=2.0.30,<=2.0.57\|>=3.0.0,<=3.0.59\|>=4.0.0,<=4.0.4` |
| versioni corrette | 1.0.33, 2.0.58, 3.0.60, 4.0.5 |
| pubblicata | 2026-12-21 |
| valutata | 2026-12-22 |
| esito | non esposto: il framework non usa `phpseclib`; la libreria arriva solo come dipendenza di SDK nei deploy che li installano, da aggiornare con composer al prossimo giro |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-r4vx-8c4x-f5m8>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-r4vx-8c4x-f5m8>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-snpr-wbmx-3qps`

effetti
=======
`SFTP::get()` puo' usare come nome di funzione PHP da chiamare un nome di file locale scelto dal server: un server SFTP ostile fa eseguire una funzione PHP sul client.

come si sfrutta
===============
Serve che l'applicazione scarichi file con `SFTP::get()` da un server SFTP controllato dall'attaccante, nella forma in cui la destinazione locale e' derivata dalla risposta del server.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: niente `X509`, `SSH2`, `SFTP`, `RSA`, `ASN1`. Il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria.

La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono, e nemmeno li' il codice di progetto la chiama ( verificato con `grep` fuori da `_ext/` ).

estensione sui deploy
=====================
Al 2026-12-22, 6 deploy con versioni colpite. L'elenco per deploy, con le versioni, sta nel rapporto di
cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**, che non usa la libreria. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-22: bozza automatica di cve-composer.py ( altre chiavi: PKSA-snpr-wbmx-3qps ), da valutare
- 2026-12-22: prima valutazione; non esposto: il framework non usa `phpseclib`; la libreria arriva solo come dipendenza di SDK nei deploy che li installano, da aggiornare con composer al prossimo giro
