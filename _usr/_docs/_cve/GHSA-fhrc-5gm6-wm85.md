# GHSA-fhrc-5gm6-wm85 — guzzlehttp/guzzle: Proxy credentials disclosed to tunneled origins by the stream handler in guzzlehttp/guzzle

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | bassa, CVSS 3.1 3.7 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:L/I:N/A:N` ) |
| versioni affette | da 7.3.0 alla 7.17.0; da 8.0.0 alla 8.6.0 |
| versioni corrette | 7.17.1; 8.6.1 |
| pubblicata | 2026-12-01 |
| valutata | 2026-12-15 |
| esito | non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update` |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-fhrc-5gm6-wm85>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-fhrc-5gm6-wm85>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-qbjw-g7cw-56zd`

effetti
=======
Le credenziali del proxy possono arrivare al server di destinazione di una richiesta https passata attraverso il proxy: un server di origine malevolo le legge dall'header `Proxy-Authorization`.

come si sfrutta
===============
Con `StreamHandler` ( l'handler PHP senza cURL ) e una richiesta https via proxy, PHP toglie dal tunnel `CONNECT` la riga `Proxy-Authorization` solo se e' la prima occorrenza del testo `proxy-authorization:`. Un header come `X-Proxy-Authorization`, o un valore che lo contiene, la fa passare al server di origine. Serve che l'attaccante controlli un header della richiesta o il server di destinazione, e che il proxy abbia credenziali.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle usa `StreamHandler`, cioe' senza l'estensione cURL, con un proxy autenticato: nei test del framework non succede. Rischio effettivo trascurabile, ma la versione nel `composer.lock` del framework ( guzzle 7.16.1 ) e' dentro l'intervallo affetto.

estensione sui deploy
=====================
Colpita anche la versione del `composer.lock` del framework ( guzzle 7.16.1 ), quindi ogni deploy che la installa: al 2026-12-15 7 deploy hanno versioni affette, fra i deploy aggiornati del framework e quelli legacy. L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione e' nella libreria. `composer update guzzlehttp/guzzle guzzlehttp/psr7` porta Guzzle a 7.17.4 e psr7 a 2.13.5 ( ultime della linea 7 / 2 ), che richiedono `php ^7.2.5 || ^8.0` e girano quindi anche su PHP 7.3; non servono vincoli nel `composer.json`, perche' la libreria e' transitiva. Nel frattempo il rischio e' accettato perche' il percorso non e' raggiunto da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update`
