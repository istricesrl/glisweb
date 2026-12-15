# GHSA-h95v-h523-3mw8 — guzzlehttp/guzzle: URI fragments disclosed in redirect Referer headers in guzzlehttp/guzzle

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | media, CVSS 3.1 5.9 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:H/I:N/A:N` ) |
| versioni affette | fino alla 7.15.0 |
| versioni corrette | 7.15.1 |
| pubblicata | 2026-07-18 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-h95v-h523-3mw8>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-67354>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-h95v-h523-3mw8>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-fy2t-3c5f-827y`

effetti
=======
Il fragment dell'URI ( dopo `#` ) puo' finire nel `Referer` generato in un redirect: chi controlla la destinazione lo legge.

come si sfrutta
===============
Solo con l'opzione `referer` del redirect attiva ( non e' di default ) e redirect allo stesso schema; vale per cURL e stream handler. Serve che l'attaccante controlli la destinazione del redirect e che il fragment contenga dati sensibili.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle attivi l'opzione `referer` nei redirect: nei test del framework non succede. Il `composer.lock` attuale del framework ( guzzle 7.16.1 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 14 deploy hanno ancora versioni colpite ( linea 6.x o 7.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie
