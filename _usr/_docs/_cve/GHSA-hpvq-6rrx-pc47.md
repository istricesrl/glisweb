# GHSA-hpvq-6rrx-pc47 — guzzlehttp/guzzle: Malformed bracketed host can bypass host-based checks in guzzlehttp/guzzle

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | media, CVSS 3.1 5.4 ( `AV:N/AC:H/PR:N/UI:N/S:C/C:L/I:L/A:N` ) |
| versioni affette | fino alla 7.16.2 |
| versioni corrette | 7.16.3 |
| pubblicata | 2026-11-17 |
| valutata | 2026-12-15 |
| esito | non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update` |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-hpvq-6rrx-pc47>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-hpvq-6rrx-pc47>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-ts7w-qjfc-3p2g`

effetti
=======
Un host fra parentesi che non e' un IP ( `[::1]:8080]`, `[127.0.0.1]`, `[localhost]` ) supera la validazione dell'host e puo' far raggiungere a PHP un host o una porta diversi da quelli che i controlli dell'applicazione hanno visto ( SSRF ).

come si sfrutta
===============
`StreamHandler` passa l'URI a PHP come testo, e PHP si connette all'host scritto fra le prime parentesi, sulla porta indicata dopo, qualunque cosa riportino `Uri::getHost()` e `Uri::getPort()`. Serve che un attaccante influenzi l'URI richiesto e che l'applicazione controlli l'host con un filtro proprio. Completa la correzione di GHSA-v5mv-p594-2x33.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle faccia richieste verso URI scelti da terzi con filtri sull'host: nei test del framework non succede. Rischio effettivo trascurabile, ma la versione nel `composer.lock` del framework ( guzzle 7.16.1 ) e' dentro l'intervallo affetto.

estensione sui deploy
=====================
Colpita anche la versione del `composer.lock` del framework ( guzzle 7.16.1 ), quindi ogni deploy che la installa: al 2026-12-15 17 deploy hanno versioni affette, fra i deploy aggiornati del framework e quelli legacy. L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione e' nella libreria. `composer update guzzlehttp/guzzle guzzlehttp/psr7` porta Guzzle a 7.17.4 e psr7 a 2.13.5 ( ultime della linea 7 / 2 ), che richiedono `php ^7.2.5 || ^8.0` e girano quindi anche su PHP 7.3; non servono vincoli nel `composer.json`, perche' la libreria e' transitiva. Nel frattempo il rischio e' accettato perche' il percorso non e' raggiunto da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update`
