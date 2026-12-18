# GHSA-2528-jw5q-ww88 — phpseclib/phpseclib: phpseclib a large prime can cause a denial of service

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:H` ); CVE-2024-27354 |
| versioni affette | 0.1.1-1.0.22; 2.0.0-2.0.46; 3.0.0-3.0.35 |
| versioni corrette | 1.0.23; 2.0.47; 3.0.36 |
| pubblicata | 2024-03-02 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non genera ne' verifica numeri primi con phpseclib; restano solo deploy con versioni vecchie della libreria |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-2528-jw5q-ww88>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-27354>
- advisory: <https://github.com/advisories/GHSA-hg35-mp25-qf6h>
- correzione: <https://github.com/phpseclib/phpseclib/commit/ad5dbdf2129f5e0fb644637770b7f33de8ca8575>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-t5xz-td8w-f35v`

effetti
=======
Denial of service: `isPrime()` e `randomPrime()` accettano numeri enormi senza limiti e consumano CPU per tempi lunghissimi. Nessun effetto su riservatezza e integrita'.

come si sfrutta
===============
Serve che l'applicazione passi a `isPrime()`/`randomPrime()` un numero scelto dall'attaccante, tipicamente da un certificato o una chiave caricati. L'advisory indica come attenuazione l'estensione GMP.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `BigInteger::isPrime()` e `randomPrime()` non sono chiamate dal framework. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 9 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.23, 2.0.47 e 3.0.36. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non genera ne' verifica numeri primi con phpseclib; restano solo deploy con versioni vecchie della libreria
