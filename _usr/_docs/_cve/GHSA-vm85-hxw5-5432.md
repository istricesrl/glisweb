# GHSA-vm85-hxw5-5432 — guzzlehttp/psr7: CRLF injection in HTTP start-line serialization

| | |
|---|---|
| componente | `guzzlehttp/psr7` ( Composer ) |
| gravita' | media, CVSS 3.1 4.8 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:L/I:L/A:N` ) |
| versioni affette | fino alla 2.12.0 |
| versioni corrette | 2.12.1 |
| pubblicata | 2026-06-18 |
| valutata | 2026-12-15 |
| esito | non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-vm85-hxw5-5432>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-55766>
- advisory: <https://github.com/guzzle/psr7/security/advisories/GHSA-vm85-hxw5-5432>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-7qs6-zvnz-h66r`

effetti
=======
CR/LF in metodo, versione del protocollo o reason phrase non erano rifiutati: serializzando il messaggio come HTTP/1.x si iniettano righe di header.

come si sfrutta
===============
Serve che dati non fidati arrivino a quei campi e che il messaggio sia serializzato ( `Message::toString()` ) e scritto, inoltrato o rielaborato da software che non lo riconvalida; raggiungibile anche da `parseRequest()`/`parseResponse()` su messaggi grezzi malformati.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle serializzi messaggi PSR-7 con campi di terzi: nei test del framework non succede. Il `composer.lock` attuale del framework ( psr7 2.13.2 ) e' oltre la versione corretta.

estensione sui deploy
=====================
La versione attuale del framework non e' affetta. Al 2026-12-15 14 deploy hanno ancora versioni colpite ( linea 1.x o 2.x precedente alla corretta ). L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la protezione e' l'aggiornamento dei deploy. `composer update guzzlehttp/guzzle guzzlehttp/psr7` nei deploy con versioni vecchie, che al prossimo aggiornamento del framework prendono il `composer.lock` attuale. Nel frattempo il rischio e' accettato: la libreria e' solo una dipendenza dei test e non e' raggiunta da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non esposto: Guzzle e' solo una dipendenza dei test e il framework attuale ha gia' una versione corretta; restano 14 deploy con versioni vecchie
