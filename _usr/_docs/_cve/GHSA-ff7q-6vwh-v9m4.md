# GHSA-ff7q-6vwh-v9m4 — phpseclib/phpseclib: issues with X509 hostname verification

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` ); CVE-2023-52892 |
| versioni affette | fino alla 1.0.21; 2.0.0-2.0.45; 3.0.0-3.0.32 |
| versioni corrette | 1.0.22; 2.0.46; 3.0.33 |
| pubblicata | 2026-05-21 |
| valutata | 2026-12-15 |
| esito | non esposto: `X509::validateURL()` non e' usata dal framework; restano solo deploy con versioni vecchie della libreria |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-ff7q-6vwh-v9m4>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2023-52892>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-wc6m-wcx7-q5p2>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-4p7m-np8m-fq35`

effetti
=======
Confusione di nome nella verifica dell'host X.509: alcuni caratteri dei campi Subject Alternative Name ( come `+` ) hanno significato di espressione regolare, e un certificato puo' risultare valido per un host che non gli appartiene.

come si sfrutta
===============
L'attaccante deve ottenere un certificato firmato da una CA fidata con un SAN costruito ad arte, e presentarlo a un client che verifichi l'host con `validateURL()`. Il ramo `commonName` e' stato corretto solo dopo, in GHSA-24cm-f9f7-mpgm.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `File\X509::validateURL()` non e' chiamata. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 9 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.22, 2.0.46 e 3.0.33. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: `X509::validateURL()` non e' usata dal framework; restano solo deploy con versioni vecchie della libreria
