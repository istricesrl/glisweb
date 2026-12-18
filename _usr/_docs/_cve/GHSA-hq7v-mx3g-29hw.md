# GHSA-hq7v-mx3g-29hw — guzzlehttp/psr7: CRLF injection via URI host component

| | |
|---|---|
| componente | `guzzlehttp/psr7` ( Composer ) |
| gravita' | media, CVSS 3.1 5.3 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:L/A:N` ) |
| versioni affette | fino alla 2.10.1 |
| versioni corrette | 2.10.2 |
| pubblicata | 2026-05-25 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-hq7v-mx3g-29hw>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-49214>
- advisory: <https://github.com/guzzle/psr7/security/advisories/GHSA-hq7v-mx3g-29hw>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-gm5x-j3mz-71n9`

effetti
=======
Caratteri di controllo, spazi e DEL nell'host di un URI non venivano rifiutati: serializzando la richiesta in HTTP/1.x si puo' iniettare CRLF nell'header `Host` ( HTTP request smuggling / header injection ).

come si sfrutta
===============
Serve che un URL scelto dall'utente diventi un `Uri` o una `Request`, e che la richiesta sia serializzata ( `Message::toString()` o simile ) senza `Host` esplicito e scritta sulla rete.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle serializzi richieste PSR-7 costruite da URL di terzi: nei test del framework non succede. Il `composer.lock` attuale del framework ( psr7 2.13.2 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 14 deploy hanno ancora versioni colpite ( linea 1.x o 2.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie
