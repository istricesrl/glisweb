# GHSA-34xg-wgjx-8xph — guzzlehttp/psr7: Host confusion via authority reinterpretation

| | |
|---|---|
| componente | `guzzlehttp/psr7` ( Composer ) |
| gravita' | media, CVSS 3.1 5.3 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N` ) |
| versioni affette | fino alla 2.10.1 |
| versioni corrette | 2.10.2 |
| pubblicata | 2026-05-25 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-34xg-wgjx-8xph>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-48998>
- advisory: <https://github.com/guzzle/psr7/security/advisories/GHSA-34xg-wgjx-8xph>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-jj5t-2zs1-dcfm`

effetti
=======
Un valore di `Host` come `trusted.example@evil.example` e' letto come userinfo + host: l'URI della richiesta PSR-7 ha un host diverso da quello dell'header.

come si sfrutta
===============
Riguarda solo il lato in ingresso: la costruzione di un URI da `Host` o variabili server ( `ServerRequest::fromGlobals()` ). Serve un'applicazione che si fidi di quell'host per decisioni ( link, redirect, controlli ). Non tocca l'invio di richieste di Guzzle.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle costruisca richieste PSR-7 dall'input HTTP in ingresso: nei test del framework non succede. Il `composer.lock` attuale del framework ( psr7 2.13.2 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 14 deploy hanno ancora versioni colpite ( linea 1.x o 2.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie
