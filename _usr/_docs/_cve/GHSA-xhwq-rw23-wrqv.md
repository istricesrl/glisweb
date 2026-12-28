# GHSA-xhwq-rw23-wrqv — phpseclib/phpseclib: No size limit on RSA and DSA public keys: one signature check with an attacker's key (CSR, certificate, SSH host key, JWK) costs seconds to minutes of CPU

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | high |
| versioni affette | `>=0.2.0,<=1.0.32\|>=2.0.0,<=2.0.57\|>=3.0.0,<=3.0.59\|>=4.0.0,<=4.0.4` |
| versioni corrette | 1.0.33, 2.0.58, 3.0.60, 4.0.5 |
| pubblicata | 2026-12-21 |
| valutata | 2026-12-22 |
| esito | non esposto: il framework non usa `phpseclib`; la libreria arriva solo come dipendenza di SDK nei deploy che li installano, da aggiornare con composer al prossimo giro |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-xhwq-rw23-wrqv>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-xhwq-rw23-wrqv>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-n28x-2d63-y9w8`

effetti
=======
Nessun limite alla dimensione delle chiavi pubbliche RSA e DSA: una chiave enorme fa consumare CPU senza fine alle operazioni di verifica.

come si sfrutta
===============
Si fa caricare o verificare alla libreria una chiave pubblica gigantesca ( in un certificato, in un handshake SSH ): denial of service.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: niente `X509`, `SSH2`, `SFTP`, `RSA`, `ASN1`. Il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria.

La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono, e nemmeno li' il codice di progetto la chiama ( verificato con `grep` fuori da `_ext/` ).

estensione sui deploy
=====================
Al 2026-12-22, 11 deploy con versioni colpite. L'elenco per deploy, con le versioni, sta nel rapporto di
cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**, che non usa la libreria. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-22: bozza automatica di cve-composer.py ( altre chiavi: PKSA-n28x-2d63-y9w8 ), da valutare
- 2026-12-22: prima valutazione; non esposto: il framework non usa `phpseclib`; la libreria arriva solo come dipendenza di SDK nei deploy che li installano, da aggiornare con composer al prossimo giro
