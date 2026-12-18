# GHSA-25mq-v84q-4j7r — guzzlehttp/guzzle: CURLOPT_HTTPAUTH option not cleared on change of origin

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.7 ( `AV:N/AC:L/PR:L/UI:N/S:C/C:H/I:N/A:N` ) |
| versioni affette | fino alla 6.5.7; 7.0.0-7.4.4 |
| versioni corrette | 6.5.8; 7.4.5 |
| pubblicata | 2022-06-20 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 10 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-25mq-v84q-4j7r>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2022-31090>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-25mq-v84q-4j7r>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-k1b4-kshy-xgbh`

effetti
=======
L'header `Authorization` impostato con `CURLOPT_HTTPAUTH` viene rimandato anche dopo un redirect verso un'altra origine: le credenziali arrivano a un altro server.

come si sfrutta
===============
Con l'handler cURL e un `Authorization` dato via `CURLOPT_HTTPAUTH`/`CURLOPT_USERPWD`, un server che risponde con un redirect verso un'altra origine ( host, porta o schema ) riceve le credenziali. Prima si considerava solo il cambio di host.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle spedisca credenziali in `Authorization` su richieste che seguono redirect: nei test del framework non succede. Il `composer.lock` attuale del framework ( guzzle 7.16.1 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 10 deploy hanno ancora versioni colpite ( linea 6.x o 7.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 10 deploy con versioni vecchie
