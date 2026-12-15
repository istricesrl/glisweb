# GHSA-cwxw-98qj-8qjx — guzzlehttp/guzzle: Dot-only cookie domains match all hosts

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | media, CVSS 3.1 5.8 ( `AV:N/AC:L/PR:N/UI:N/S:C/C:N/I:L/A:N` ) |
| versioni affette | fino alla 7.12.0 |
| versioni corrette | 7.12.1 |
| pubblicata | 2026-06-18 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-cwxw-98qj-8qjx>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-55767>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-cwxw-98qj-8qjx>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-93qv-9n9h-6k6p`

effetti
=======
Un cookie con `Domain` fatto di soli punti ( `Domain=.` ) viene accettato e trattato come valido per qualunque host: puo' essere iniettato in richieste verso servizi non correlati ( fissazione di sessione ).

come si sfrutta
===============
`SetCookie::matchesDomain()` normalizza il dominio a stringa vuota e `validate()` rifiutava solo la stringa vuota stretta. Serve un'origine controllata dall'attaccante, richiesta con un cookie jar condiviso con altri host.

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
