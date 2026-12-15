# GHSA-wpwq-4j6v-78m3 — guzzlehttp/guzzle: Silent HTTPS proxy downgrade to cleartext

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | media, CVSS 3.1 5.9 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:H/I:N/A:N` ) |
| versioni affette | fino alla 7.12.0 |
| versioni corrette | 7.12.1 |
| pubblicata | 2026-06-18 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-wpwq-4j6v-78m3>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-55568>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-wpwq-4j6v-78m3>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-k22t-f949-t9g6`

effetti
=======
Un proxy `https://` puo' essere usato in chiaro senza errore quando libcurl non supporta i proxy HTTPS: il traffico verso il proxy non e' cifrato.

come si sfrutta
===============
Dipende dalla build di libcurl: prima della 7.50.2 un proxy `https://` e' trattato come `http://` senza avviso. Serve un attaccante sul percorso verso il proxy.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle configuri un proxy `https://` per le richieste in uscita: nei test del framework non succede. Il `composer.lock` attuale del framework ( guzzle 7.16.1 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 14 deploy hanno ancora versioni colpite ( linea 6.x o 7.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie
