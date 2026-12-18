# GHSA-q7rv-6hp3-vh96 — guzzlehttp/psr7: Inproper parsing of HTTP headers

| | |
|---|---|
| componente | `guzzlehttp/psr7` ( Composer ) |
| gravita' | media, CVSS 3.1 5.3 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:L/A:N` ) |
| versioni affette | fino alla 1.8.3; 2.0.0-2.1.0 |
| versioni corrette | 1.8.4; 2.1.1 |
| pubblicata | 2022-03-20 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 10 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-q7rv-6hp3-vh96>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2022-24775>
- advisory: <https://github.com/guzzle/psr7/security/advisories/GHSA-q7rv-6hp3-vh96>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-gvzg-s447-b5b5`

effetti
=======
Un `\r` nei nomi o nei valori degli header non veniva rifiutato: si possono iniettare header.

come si sfrutta
===============
Serve che dati non fidati finiscano in nomi o valori di header di una richiesta o risposta PSR-7. Non ci sono workaround.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle metta dati di terzi negli header PSR-7: nei test del framework non succede. Il `composer.lock` attuale del framework ( psr7 2.13.2 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 10 deploy hanno ancora versioni colpite ( linea 1.x o 2.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 10 deploy con versioni vecchie
