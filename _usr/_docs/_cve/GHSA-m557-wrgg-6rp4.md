# GHSA-m557-wrgg-6rp4 — phpseclib/phpseclib: X.509 certificate validation sends attacker-controlled outbound requests (server-side request forgery) via Authority Information Access

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | media, CVSS 3.1 5.8 ( `AV:N/AC:L/PR:N/UI:N/S:C/C:L/I:N/A:N` ); CVE-2026-55599 |
| versioni affette | 0.1.1-1.0.29; 2.0.0-2.0.54; 3.0.0-3.0.53 |
| versioni corrette | 1.0.30; 2.0.55; 3.0.54 |
| pubblicata | 2026-06-14 |
| valutata | 2026-12-15 |
| esito | non esposto: `X509::validateSignature()` non e' usata dal framework; la libreria arriva solo come dipendenza di SDK |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-m557-wrgg-6rp4>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-55599>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-m557-wrgg-6rp4>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-432p-hv1d-chf7`

effetti
=======
Server-side request forgery: validando un certificato non fidato, `validateSignature()` legge l'URL dell'estensione Authority Information Access e vi si connette, con host, porta e percorso scelti dall'attaccante ( loopback, metadata cloud, servizi interni ).

come si sfrutta
===============
L'attaccante fornisce un certificato con un AIA verso un indirizzo interno; il recupero e' attivo per impostazione predefinita e nessuna destinazione e' bloccata. Serve che l'applicazione validi certificati forniti da terzi.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `File\X509::validateSignature()` non e' chiamata. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 11 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.30, 2.0.55 e 3.0.54. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: `X509::validateSignature()` non e' usata dal framework; la libreria arriva solo come dipendenza di SDK
