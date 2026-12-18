# GHSA-f2wf-25xc-69c9 — guzzlehttp/guzzle: Failure to strip the Cookie header on change in host or HTTP downgrade

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` ) |
| versioni affette | 7.0.0-7.4.3; 4.0.0-6.5.6 |
| versioni corrette | 6.5.7; 7.4.4 |
| pubblicata | 2022-06-09 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 10 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-f2wf-25xc-69c9>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2022-31042>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-f2wf-25xc-69c9>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-fvw5-9t6n-nwvr`

effetti
=======
L'header `Cookie` aggiunto a mano viene rimandato anche dopo un redirect verso un altro host o da https a http: il cookie puo' essere letto da chi non doveva.

come si sfrutta
===============
Un `Cookie` aggiunto a mano alla richiesta iniziale non veniva tolto quando il redirect cambia host o declassa lo schema; il middleware lo toglieva solo per i cookie che gestiva lui. Serve un server che risponda con il redirect.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle spedisca un header `Cookie` fisso su richieste che seguono redirect: nei test del framework non succede. Il `composer.lock` attuale del framework ( guzzle 7.16.1 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 10 deploy hanno ancora versioni colpite ( linea 6.x o 7.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 10 deploy con versioni vecchie
