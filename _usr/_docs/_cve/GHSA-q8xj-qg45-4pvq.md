# GHSA-q8xj-qg45-4pvq — guzzlehttp/guzzle: Response header lines misread as separate headers in guzzlehttp/guzzle

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | bassa, CVSS 3.1 3.7 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:N/I:L/A:N` ) |
| versioni affette | fino alla 7.17.3; da 8.0.0 alla 8.6.3 |
| versioni corrette | 7.17.4; 8.6.4 |
| pubblicata | 2026-12-07 |
| valutata | 2026-12-15 |
| esito | non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update` |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-q8xj-qg45-4pvq>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-q8xj-qg45-4pvq>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-3vmw-783p-b41f`

effetti
=======
Righe di una risposta HTTP che non sono header validi vengono lette come header a se': una risposta puo' sembrare portare un header, o uno status, che chi l'ha spedita non ha mandato come tale.

come si sfrutta
===============
Una riga di continuazione ( che comincia con spazio o tabulazione ) arriva a Guzzle da libcurl precedenti alla 8.18.0 e da PHP precedenti a 8.1.32, 8.2.28, 8.3.19, 8.4.5, e viene letta come header proprio; un nome con caratteri di controllo viene normalizzato. Serve un server, o un intermediario, che controlli la risposta.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle legga risposte HTTP di server non fidati: nei test del framework non succede. Rischio effettivo trascurabile, ma la versione nel `composer.lock` del framework ( guzzle 7.16.1 ) e' dentro l'intervallo affetto.

estensione sui deploy
=====================
Colpita anche la versione del `composer.lock` del framework ( guzzle 7.16.1 ), quindi ogni deploy che la installa: al 2026-12-15 17 deploy hanno versioni affette, fra i deploy aggiornati del framework e quelli legacy. L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione e' nella libreria. `composer update guzzlehttp/guzzle guzzlehttp/psr7` porta Guzzle a 7.17.4 e psr7 a 2.13.5 ( ultime della linea 7 / 2 ), che richiedono `php ^7.2.5 || ^8.0` e girano quindi anche su PHP 7.3; non servono vincoli nel `composer.json`, perche' la libreria e' transitiva. Nel frattempo il rischio e' accettato perche' il percorso non e' raggiunto da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update`
