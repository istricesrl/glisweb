# GHSA-w3p9-g4p2-h3rr — phpseclib/phpseclib: phpseclib unbounded PBKDF iteration count in encrypted key/PFX/CMS parsing enables CPU-exhaustion DoS

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:H` ); CVE non indicato dall'advisory |
| versioni affette | 1.0.0-1.0.30; 2.0.0-2.0.55; 3.0.0-3.0.57; 4.0.0-4.0.2 |
| versioni corrette | 1.0.31; 2.0.56; 3.0.58; 4.0.3 |
| pubblicata | 2026-11-02 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non apre chiavi cifrate, PFX o CMS con phpseclib |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-w3p9-g4p2-h3rr>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-w3p9-g4p2-h3rr>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-h7cz-q7zq-mdkt`

effetti
=======
Denial of service: caricando una chiave PKCS#8 cifrata, un PKCS#12 o una struttura CMS con password, la libreria esegue il numero di iterazioni PBKDF letto dal file, senza limite: un valore vicino a `PHP_INT_MAX` blocca un processo PHP per minuti od ore.

come si sfrutta
===============
L'attaccante deve far elaborare all'applicazione un file con password e un `iterationCount` enorme; basta un file piccolo.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. Il caricamento di chiavi cifrate, PFX o CMS con password non e' raggiunto. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 11 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.31, 2.0.56, 3.0.58 e 4.0.3. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non apre chiavi cifrate, PFX o CMS con phpseclib
