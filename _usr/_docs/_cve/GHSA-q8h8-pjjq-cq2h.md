# GHSA-q8h8-pjjq-cq2h — guzzlehttp/guzzle: Malformed proxy URL can silently bypass the configured proxy in guzzlehttp/guzzle

| | |
|---|---|
| componente | `guzzlehttp/guzzle` ( Composer ) |
| gravita' | media, CVSS 3.1 5.9 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:H/I:N/A:N` ) |
| versioni affette | fino alla 7.16.4; da 8.0.0 alla 8.5.3 |
| versioni corrette | 7.16.5; 8.5.4 |
| pubblicata | 2026-11-20 |
| valutata | 2026-12-15 |
| esito | non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update` |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-q8h8-pjjq-cq2h>
- advisory: <https://github.com/guzzle/guzzle/security/advisories/GHSA-q8h8-pjjq-cq2h>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-3rbx-zm6m-g9fw`

effetti
=======
Un URL di proxy malformato puo' far ignorare il proxy in silenzio: la richiesta parte diretta, o verso un altro host, e riesce, senza alcun avviso. Chi conta sul proxy per mascherare l'origine o per filtrare l'uscita si ritrova senza.

come si sfrutta
===============
Gli handler cURL passano a libcurl l'URL del proxy come testo; alcune versioni di libcurl scartano quello che non sanno leggere ( credenziali con caratteri di controllo percent-encoded, p.es. un segreto letto da file col suo a-capo finale; host `.`; piu' di una `@` ) invece di fallire. Il proxy viene da opzione `proxy`, variabili d'ambiente `https_proxy` o dalle opzioni cURL grezze.

esposizione del framework
=========================
Il framework non usa Guzzle: `grep GuzzleHttp` fuori da `_src/_lib/_ext/` non trova niente in `_src/`, `_mod/`, `src/` ne' `mod/`. La libreria sta nel `composer.lock` solo come dipendenza transitiva di `codeception/module-phpbrowser` ( `^6.3|^7.0` ), richiesto dal `composer.json` per la suite `unit` ( `PhpBrowser`, `_usr/_test/_tests/unit.suite.yml` ). Pagine, API, cron e job non la caricano: gira solo quando si lanciano i test, verso gli URL scelti da chi li lancia. Nessun input degli utenti la raggiunge.

Il percorso colpito richiederebbe che chi usa Guzzle configuri un proxy per le richieste in uscita: nei test del framework non succede. Rischio effettivo trascurabile, ma la versione nel `composer.lock` del framework ( guzzle 7.16.1 ) e' dentro l'intervallo affetto.

estensione sui deploy
=====================
Colpita anche la versione del `composer.lock` del framework ( guzzle 7.16.1 ), quindi ogni deploy che la installa: al 2026-12-15 17 deploy hanno versioni affette, fra i deploy aggiornati del framework e quelli legacy. L'elenco per deploy sta nel rapporto di `cve-composer.py` sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione e' nella libreria. `composer update guzzlehttp/guzzle guzzlehttp/psr7` porta Guzzle a 7.17.4 e psr7 a 2.13.5 ( ultime della linea 7 / 2 ), che richiedono `php ^7.2.5 || ^8.0` e girano quindi anche su PHP 7.3; non servono vincoli nel `composer.json`, perche' la libreria e' transitiva. Nel frattempo il rischio e' accettato perche' il percorso non e' raggiunto da pagine e job.

storia
======
- 2026-12-15: prima valutazione; non raggiunto dal codice, ma la versione attuale del `composer.lock` e' affetta: Guzzle e' solo una dipendenza dei test; da aggiornare con `composer update`
