# GHSA-c2w2-prh8-qm98 — guzzlehttp/psr7: Host Confusion via Weak URI Host Validation in guzzlehttp/psr7

| | |
|---|---|
| componente | `guzzlehttp/psr7` ( Composer ) |
| gravita' | media, CVSS 3.1 4.2 ( `AV:N/AC:H/PR:N/UI:R/S:U/C:L/I:L/A:N` ) |
| versioni affette | fino alla 2.12.2 |
| versioni corrette | 2.12.3 |
| pubblicata | 2026-06-23 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-c2w2-prh8-qm98>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-59882>
- advisory: <https://github.com/guzzle/psr7/security/advisories/GHSA-c2w2-prh8-qm98>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-vznr-tgp9-fd7d`

effetti
=======
La validazione dell'host accettava delimitatori di authority ( `/ ? # @ \` ), porte incorporate e parentesi IPv6 sbilanciate: `getHost()` puo' non coincidere con l'host realmente usato.

come si sfrutta
===============
`Uri::assertValidHost()` rifiutava solo i caratteri di controllo; l'host malformato passa da `new Uri()`, `Message::parseRequest()`, `ServerRequest::fromGlobals()` e `Uri::withHost()`. Serve un'applicazione che decida in base all'host.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle costruisca URI PSR-7 da input di terzi: nei test del framework non succede. Il `composer.lock` attuale del framework ( psr7 2.13.2 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 14 deploy hanno ancora versioni colpite ( linea 1.x o 2.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie
