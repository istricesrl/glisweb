# GHSA-mh3j-5pvc-v99p — phpseclib/phpseclib: CWE-1333 ReDoS in phpseclib 4.0.4

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | medium |
| versioni affette | `>=3.0.0,<=3.0.59\|>=4.0.0,<=4.0.4` |
| versioni corrette | 3.0.60, 4.0.5 |
| pubblicata | 2026-12-21 |
| valutata | 2026-12-22 |
| esito | non esposto: il framework non usa `phpseclib`; la libreria arriva solo come dipendenza di SDK nei deploy che li installano, da aggiornare con composer al prossimo giro |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-mh3j-5pvc-v99p>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-mh3j-5pvc-v99p>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-xks1-43v4-4r48`

effetti
=======
Un'espressione regolare della libreria e' soggetta a backtracking catastrofico ( ReDoS ).

come si sfrutta
===============
Si fa analizzare alla libreria un input costruito ad arte ( chiave o certificato in formato testuale ): CPU al 100% per il worker.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: niente `X509`, `SSH2`, `SFTP`, `RSA`, `ASN1`. Il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria.

La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono, e nemmeno li' il codice di progetto la chiama ( verificato con `grep` fuori da `_ext/` ).

estensione sui deploy
=====================
Al 2026-12-22, 3 deploy con versioni colpite. L'elenco per deploy, con le versioni, sta nel rapporto di
cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**, che non usa la libreria. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-22: bozza automatica di cve-composer.py ( altre chiavi: PKSA-xks1-43v4-4r48 ), da valutare
- 2026-12-22: prima valutazione; non esposto: il framework non usa `phpseclib`; la libreria arriva solo come dipendenza di SDK nei deploy che li installano, da aggiornare con composer al prossimo giro
