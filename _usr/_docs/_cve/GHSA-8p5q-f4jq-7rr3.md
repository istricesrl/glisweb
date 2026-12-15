# GHSA-8p5q-f4jq-7rr3 — phpseclib/phpseclib: Improper Certificate Validation in phpseclib

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:H/A:N` ); CVE-2021-30130 |
| versioni affette | 2.0.0-2.0.30; 3.0.0-3.0.6 ( range della bozza `<2.0.31|>=3.0.0,<3.0.7`; l'advisory del progetto indica solo 3.0.0-3.0.6 ) |
| versioni corrette | 2.0.31; 3.0.7 |
| pubblicata | 2021-04-06 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non verifica firme RSA con phpseclib, e solo deploy con versioni vecchissime sono nel range |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-8p5q-f4jq-7rr3>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2021-30130>
- advisory: <https://github.com/phpseclib/phpseclib/pull/1635>
- advisory di phpseclib: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-8p5q-f4jq-7rr3>
- articolo: <https://dl.acm.org/doi/pdf/10.1145/3460120.3485382>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-mnsd-qtjt-pgcq`

effetti
=======
Verifica di firma troppo permissiva: con `RSA::SIGNATURE_RELAXED_PKCS1` la libreria puo' accettare firme RSA PKCS#1 v1.5 malformate ( Bleichenbacher e simili ), cioe' una firma falsificata puo' risultare valida. Il titolo della bozza ( "Improper Certificate Validation" ) e' quello dell'advisory GitHub Database; l'advisory del progetto parla di `SIGNATURE_RELAXED_PKCS1`.

come si sfrutta
===============
Serve che l'applicazione usi la modalita' `RSA::SIGNATURE_RELAXED_PKCS1` per verificare firme controllate dall'attaccante. L'attenuazione e' usare `RSA::SIGNATURE_PKCS1`.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `RSA::SIGNATURE_RELAXED_PKCS1` non e' usata. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 7 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( i 7 deploy colpiti sono tutti sul ramo 2.0, fra la 2.0.28 e la 2.0.30 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 2.0.31 e 3.0.7: sono versioni di diversi anni fa, e i deploy colpiti hanno quindi un lock molto vecchio. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non verifica firme RSA con phpseclib, e solo deploy con versioni vecchissime sono nel range
