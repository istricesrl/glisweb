# GHSA-f2qx-66wf-wvvx — phpseclib/phpseclib: phpseclib does not properly limit the ASN1 OID length

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:H` ); CVE-2024-27355 |
| versioni affette | 0.1.1-1.0.22; 2.0.0-2.0.46; 3.0.0-3.0.35 ( la bozza indicava 1.0.0-1.0.22 ) |
| versioni corrette | 1.0.23; 2.0.47; 3.0.36 |
| pubblicata | 2024-03-02 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non carica file ASN.1 non fidati con phpseclib; restano solo deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-f2qx-66wf-wvvx>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-27355>
- advisory: <https://github.com/advisories/GHSA-jr22-8qgm-4q87>
- correzione: <https://github.com/phpseclib/phpseclib/commit/e32531001b4d62c66c3d824ccef54ffad835eb59>
- articolo: <https://www.usenix.org/system/files/conference/usenixsecurity25/sec25cycle1-prepub-599-shi-bing.pdf>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-jsh4-f6tg-bwyq`

effetti
=======
Denial of service: la libreria non limita la lunghezza di un OID ASN.1 e, caricando un certificato o una chiave non fidati, consuma CPU e memoria.

come si sfrutta
===============
L'attaccante deve far caricare all'applicazione un file ASN.1 ( certificato X.509, chiave PKCS8 ) con un OID molto lungo. Nessuna attenuazione indicata.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `ASN1::decodeOID()` non e' raggiunta. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 9 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.23, 2.0.47 e 3.0.36 ( seguita da GHSA-3qpq-r242-jqj7, che ne aggira il limite ). Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non carica file ASN.1 non fidati con phpseclib; restano solo deploy con versioni vecchie
