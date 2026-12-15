# GHSA-f7vp-7xgx-4w4r — guzzlehttp/guzzle: Noncanonical cookie domain keeps subdomain scope in guzzlehttp/guzzle

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | media, CVSS 3.1 6.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:L/A:N` ) |
| versioni affette | fino alla 7.15.1; 8.0.0 |
| versioni corrette | 7.15.2; 8.0.1 |
| pubblicata | 2026-07-26 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-f7vp-7xgx-4w4r>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-69245>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-f7vp-7xgx-4w4r>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-cnw1-2ytm-cgr8`

effetti
=======
Un `Domain` di cookie scritto in forme che libcurl legge come indirizzo IP ( `0x7f000001`, `192.168.0.%31` ) conserva lo scope sui sottodomini: il cookie va a host a cui non era destinato.

come si sfrutta
===============
`SetCookie::matchesDomain()` riconosce un IP dal testo del dominio e non coglie forme esadecimali, miste o percent-escaped. Serve un server che imposti il cookie e un host del dominio sotto controllo dell'attaccante.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle usi un cookie jar condiviso fra piu' host: nei test del framework non succede. Il `composer.lock` attuale del framework ( guzzle 7.16.1 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 14 deploy hanno ancora versioni colpite ( linea 6.x o 7.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie
