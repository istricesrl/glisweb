# GHSA-3qpq-r242-jqj7 — phpseclib/phpseclib: CVE-2024-27355 mitigation bypass — OID amplification DoS in ASN1::decodeOID()

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:H` ); CVE-2026-44167 |
| versioni affette | 0.1.1-1.0.28; 2.0.0-2.0.53; 3.0.0-3.0.51 |
| versioni corrette | 1.0.29; 2.0.54; 3.0.52 |
| pubblicata | 2026-04-27 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non decodifica ASN.1 non fidato con phpseclib; la libreria arriva solo come dipendenza di SDK |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-3qpq-r242-jqj7>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-44167>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-3qpq-r242-jqj7>
- correzione: <https://github.com/phpseclib/phpseclib/commit/d53d2021bcb9f6a04d5d44ec99e6bbef219a71bc>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-smrh-yx37-92ws`

effetti
=======
Denial of service: aggira la correzione di CVE-2024-27355 ( limite sulla lunghezza degli OID ) e permette di nuovo l'amplificazione di un OID in `ASN1::decodeOID()`, con consumo di CPU e memoria.

come si sfrutta
===============
L'attaccante deve far caricare all'applicazione un file ASN.1 non fidato ( certificato X.509, chiave PKCS8 ) con un OID costruito per amplificare il lavoro. Nessuna attenuazione indicata.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `ASN1::decodeOID()` non e' raggiunta. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 11 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.29, 2.0.54 e 3.0.52. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non decodifica ASN.1 non fidato con phpseclib; la libreria arriva solo come dipendenza di SDK
