# GHSA-2f25-pfq3-c7h8 — phpseclib/phpseclib: phpseclib vulnerable to denial of service

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:H` ); CVE-2023-49316 |
| versioni affette | 3.0.0-3.0.33 |
| versioni corrette | 3.0.34 |
| pubblicata | 2023-11-27 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non carica file ASN.1 ( certificati, chiavi ) con phpseclib |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-2f25-pfq3-c7h8>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2023-49316>
- advisory: <https://github.com/advisories/GHSA-jpr7-q523-hx25>
- correzione: <https://github.com/phpseclib/phpseclib/commit/964d78101a70305df33f442f5490f0adb3b7e77f>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-vpz8-6fv7-t3fd`

effetti
=======
Denial of service: caricando un file ASN.1 non fidato con interi `binaryField` molto grandi ( certificati X.509, chiavi RSA PKCS8 ) la libreria consuma CPU e memoria senza limite.

come si sfrutta
===============
L'attaccante deve far caricare all'applicazione un file ASN.1 costruito ad arte ( certificato, chiave pubblica o privata ). Nessuna attenuazione indicata dall'advisory.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. Il percorso colpito ( `ASN1::decodeBER()` su input esterni ) non e' raggiunto. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 1 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nella versione 3.0.34. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non carica file ASN.1 ( certificati, chiavi ) con phpseclib
