# GHSA-jwvc-hj95-82hh — guzzlehttp/psr7: Host Confusion via Incomplete Bracketed Host Validation in guzzlehttp/psr7

| | |
|---|---|
| componente | `guzzlehttp/psr7` ( Composer ) |
| gravita' | media, CVSS 3.1 4.8 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:L/I:L/A:N` ) |
| versioni affette | fino alla 2.13.3 |
| versioni corrette | 2.13.4 |
| pubblicata | 2026-11-17 |
| valutata | 2026-12-15 |
| esito | non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update` |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-jwvc-hj95-82hh>
- advisory: <https://github.com/guzzle/psr7/security/advisories/GHSA-jwvc-hj95-82hh>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-hrz5-55gq-w5ft`

effetti
=======
Un host con un punto di chiusura `]` seguito da altro testo ( `[::1]:8080]` ) e' accettato da `Uri`: `getHost()` e `getPort()` dicono una cosa e un trasporto che rilegge l'authority, come lo stream wrapper di PHP, ne capisce un'altra. Chi controlla l'host sull'oggetto PSR-7 puo' essere aggirato ( SSRF ).

come si sfrutta
===============
`Uri::withHost()`, `Uri::fromParts()` e le stringhe URI con userinfo o riferimento network-path accettano la forma; poi un trasporto che rilegge l'authority si connette a un altro host o porta. Serve che un attaccante scelga l'URI. Completa GHSA-c2w2-prh8-qm98.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle costruisca URI da input di terzi: nei test del framework non succede. Rischio effettivo trascurabile, ma la versione nel `composer.lock` del framework ( psr7 2.13.2 ) e' dentro l'intervallo affetto.

estensione sui deploy
=====================
Colpita anche la versione del `composer.lock` del framework ( psr7 2.13.2 ), quindi ogni deploy che la installa: al 2026-12-15 17 deploy hanno versioni affette, fra i deploy aggiornati del framework e quelli legacy. L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione e' nella libreria. `composer update guzzlehttp/guzzle guzzlehttp/psr7` porta Guzzle a 7.17.4 e psr7 a 2.13.5 ( ultime della linea 7 / 2 ), che richiedono `php ^7.2.5 || ^8.0` e girano quindi anche su PHP 7.3; non servono vincoli nel `composer.json`, perche' la libreria e' transitiva. Nel frattempo il rischio e' accettato perche' il percorso non e' raggiunto da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update`
