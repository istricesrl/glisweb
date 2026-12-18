# GHSA-gqx6-m769-3x35 — guzzlehttp/guzzle: URI fragments disclosed in stream handler request targets in guzzlehttp/guzzle

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | bassa, CVSS 3.1 3.7 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:L/I:N/A:N` ) |
| versioni affette | fino alla 7.16.2; da 8.0.0 alla 8.5.1 |
| versioni corrette | 7.16.3; 8.5.2 |
| pubblicata | 2026-11-17 |
| valutata | 2026-12-15 |
| esito | non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update` |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-gqx6-m769-3x35>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-gqx6-m769-3x35>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-w3q2-571g-f8mk`

effetti
=======
Il fragment dell'URI ( la parte dopo `#` ) finisce nel target della richiesta HTTP e quindi arriva a proxy e server, che non dovrebbero riceverlo.

come si sfrutta
===============
Solo con `StreamHandler` e l'opzione `stream_context` `http.request_fulluri` attiva: PHP spedisce l'URI com'e', fragment compreso. Gli handler cURL non sono affetti. Il danno dipende da cosa c'e' nel fragment.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle usa `StreamHandler` con `http.request_fulluri`: nei test del framework non succede. Rischio effettivo trascurabile, ma la versione nel `composer.lock` del framework ( guzzle 7.16.1 ) e' dentro l'intervallo affetto.

estensione sui deploy
=====================
Colpita anche la versione del `composer.lock` del framework ( guzzle 7.16.1 ), quindi ogni deploy che la installa: al 2026-12-15 17 deploy hanno versioni affette, fra i deploy aggiornati del framework e quelli legacy. L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione e' nella libreria. `composer update guzzlehttp/guzzle guzzlehttp/psr7` porta Guzzle a 7.17.4 e psr7 a 2.13.5 ( ultime della linea 7 / 2 ), che richiedono `php ^7.2.5 || ^8.0` e girano quindi anche su PHP 7.3; non servono vincoli nel `composer.json`, perche' la libreria e' transitiva. Nel frattempo il rischio e' accettato perche' il percorso non e' raggiunto da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update`
