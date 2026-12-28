# GHSA-h5jj-mmf9-4f37 — phpseclib/phpseclib: X509: certificate fetched via AIA caIssuers is added to the trusted CA set without CA/validity checks, letting any end-entity certificate from a trusted CA issue certificates that validateSignature() accepts

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | critical |
| versioni affette | `>=3.0.0,<=3.0.59` |
| versioni corrette | 3.0.60 |
| pubblicata | 2026-12-21 |
| valutata | 2026-12-22 |
| esito | non esposto: il framework non usa `phpseclib`; la libreria arriva solo come dipendenza di SDK nei deploy che li installano, da aggiornare con composer al prossimo giro |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-h5jj-mmf9-4f37>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-h5jj-mmf9-4f37>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-t1r1-s83d-4yzr`

effetti
=======
Nella validazione di una catena X.509 con `X509::validateSignature()`, se il certificato dell'emittente manca phpseclib lo scarica dall'URL AIA caIssuers e lo aggiunge all'insieme delle CA fidate senza controllare che sia una CA ne' che sia valido: qualunque certificato end-entity emesso da una CA fidata puo' a sua volta firmare certificati che la libreria accetta.

come si sfrutta
===============
Chi controlla un certificato foglia valido ( p.es. quello di un proprio dominio ) ne firma uno per un nome altrui, ci mette l'AIA che punta al proprio certificato e lo presenta a un'applicazione che valida catene con phpseclib: la catena risulta valida.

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
- 2026-12-22: bozza automatica di cve-composer.py ( altre chiavi: PKSA-t1r1-s83d-4yzr ), da valutare
- 2026-12-22: prima valutazione; non esposto: il framework non usa `phpseclib`; la libreria arriva solo come dipendenza di SDK nei deploy che li installano, da aggiornare con composer al prossimo giro
