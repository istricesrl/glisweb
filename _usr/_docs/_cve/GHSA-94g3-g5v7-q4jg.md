# GHSA-94g3-g5v7-q4jg — phpseclib/phpseclib: AES-CBC unpadding susceptible to padding oracle timing attack

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | alta ( CVSS non indicato dall'advisory ); CVE-2026-32935 |
| versioni affette | 0.1.1-1.0.26; 2.0.0-2.0.51; 3.0.0-3.0.49 |
| versioni corrette | 1.0.27; 2.0.52; 3.0.50 |
| pubblicata | 2026-03-19 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non cifra ne' decifra con phpseclib AES-CBC; la libreria arriva solo come dipendenza di SDK |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-94g3-g5v7-q4jg>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-32935>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-94g3-g5v7-q4jg>
- correzione: <https://github.com/phpseclib/phpseclib/commit/ccc21aef71eb170e9bf819b167e67d1fd9e6e788>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-km2b-zc3b-mjm3`

effetti
=======
Attacco a padding oracle a tempo: chi usa AES in modalita' CBC puo' rivelare, misurando i tempi di risposta alla rimozione del padding, il contenuto decifrato. Effetto sulla riservatezza dei dati cifrati con quella libreria.

come si sfrutta
===============
L'attaccante deve poter inviare molti testi cifrati all'applicazione e misurare con precisione i tempi di risposta. Attenuazione indicata: usare CTR, CFB o OFB al posto di CBC.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `Crypt\AES` in modalita' CBC non e' usata. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 11 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.27, 2.0.52 e 3.0.50. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non cifra ne' decifra con phpseclib AES-CBC; la libreria arriva solo come dipendenza di SDK
