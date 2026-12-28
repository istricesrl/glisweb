# GHSA-cwmx-hcrq-mhc3 — guzzlehttp/guzzle: Cross-domain cookie leakage

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | alta, CVSS 3.1 8.0 ( `AV:N/AC:H/PR:N/UI:R/S:C/C:H/I:H/A:N` ) |
| versioni affette | fino alla 6.5.5; 7.0.0-7.4.2 |
| versioni corrette | 6.5.6; 7.4.3 |
| pubblicata | 2022-05-25 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 10 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-cwmx-hcrq-mhc3>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2022-29248>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-cwmx-hcrq-mhc3>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-6d8m-6kgw-18zr`

effetti
=======
Un server malevolo puo' impostare cookie per domini che non gli appartengono ( cross-domain cookie ), p.es. per far entrare il client nel proprio account e leggerne il traffico.

come si sfrutta
===============
Il middleware dei cookie non controllava che il `Domain` del `Set-Cookie` coincidesse col server. Il middleware e' spento di default: sono toccati solo i client creati con `['cookies' => true]` o con il middleware aggiunto a mano, che parlano con piu' domini.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle usi il cookie jar di Guzzle: nei test del framework non succede. Il `composer.lock` attuale del framework ( guzzle 7.16.1 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 10 deploy hanno ancora versioni colpite ( linea 6.x o 7.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 10 deploy con versioni vecchie
