# GHSA-r854-jrxh-36qx — phpseclib/phpseclib: Variable-time HMAC comparison in SSH2::get_binary_packet() uses != instead of hash_equals()

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | bassa, CVSS 3.1 3.7 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:L/I:N/A:N` ); CVE-2026-40194 |
| versioni affette | 0.1.1-1.0.27; 2.0.0-2.0.52; 3.0.0-3.0.50 |
| versioni corrette | 1.0.28; 2.0.53; 3.0.51 |
| pubblicata | 2026-04-10 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non usa `phpseclib\Net\SSH2`; rischio comunque basso per la disconnessione al primo errore di MAC |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-r854-jrxh-36qx>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-40194>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-r854-jrxh-36qx>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-zh4j-by9m-7mz8`

effetti
=======
Confronto dell'HMAC a tempo variabile in `SSH2::get_binary_packet()` ( `!=` al posto di `hash_equals()` ): in teoria rivela informazione sull'HMAC. L'advisory stessa lo classifica come difesa in profondita', perche' SSH si disconnette al primo MAC errato e le chiavi sono per sessione.

come si sfrutta
===============
Un attaccante di rete dovrebbe inviare pacchetti con HMAC alterato misurando i tempi, ma la connessione cade al primo errore: lo sfruttamento pratico e' escluso dal protocollo.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `Net\SSH2` non e' usata. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 11 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.28, 2.0.53 e 3.0.51. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non usa `phpseclib\Net\SSH2`; rischio comunque basso per la disconnessione al primo errore di MAC
