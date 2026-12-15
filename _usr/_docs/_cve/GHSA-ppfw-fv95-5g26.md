# GHSA-ppfw-fv95-5g26 — phpseclib/phpseclib: SSH2 ping() reconnects and replays login credentials without checking the server host key

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | media, CVSS 3.1 5.9 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:H/I:N/A:N` ); CVE non indicato dall'advisory |
| versioni affette | fino alla 1.0.31; 2.0.0-2.0.56; 3.0.0-3.0.58; 4.0.0-4.0.3 |
| versioni corrette | 1.0.32; 2.0.57; 3.0.59; 4.0.4 |
| pubblicata | 2026-11-20 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework fa SFTP con l'estensione `ssh2`, non con `phpseclib\Net\SSH2` |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-ppfw-fv95-5g26>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-ppfw-fv95-5g26>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-6mz8-zz6m-8jbg`

effetti
=======
Furto di credenziali: se una connessione `SSH2` cade, `ping()` si ricollega e rigioca i `login()` precedenti, password in chiaro comprese, senza ricontrollare la chiave host. Un attaccante in grado di intercettare o reindirizzare il traffico riceve le credenziali anche se la chiave host era stata verificata alla prima connessione.

come si sfrutta
===============
Serve un attaccante sulla rete che risponda alla riconnessione con la propria chiave host, e un'applicazione che usi `Net\SSH2` con `ping()` e connessioni che possono cadere.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `Net\SSH2::ping()` non e' chiamata. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 11 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.32, 2.0.57, 3.0.59 e 4.0.4. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework fa SFTP con l'estensione `ssh2`, non con `phpseclib\Net\SSH2`
