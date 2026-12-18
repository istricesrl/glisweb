# GHSA-x6g4-fwcc-jj8w — symfony/dom-crawler: CVE-2026-45071: XXE (Local File Disclosure) in DomCrawler::addXmlContent() via validateOnParse = true

| | |
|---|---|
| componente | `symfony/dom-crawler` ( Composer ) |
| gravita' | bassa ( CVSS non indicato dall'advisory ) |
| versioni affette | 5.4.0-5.4.51 e tutte le versioni precedenti; 6.4.0-6.4.39; 7.4.0-7.4.11; 8.0.0-8.0.11 |
| versioni corrette | 5.4.52, 6.4.40, 7.4.12, 8.0.12 |
| pubblicata | 2026-05-27 |
| valutata | 2026-12-15 |
| esito | non esposto: libreria di test, non usata dal codice del framework; il lock ha gia' la 5.4.52 |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-x6g4-fwcc-jj8w>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-45071>
- advisory: <https://symfony.com/cve-2026-45071>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-5r1g-c7b7-y1zg`
- advisory del progetto: <https://github.com/symfony/symfony/security/advisories/GHSA-x6g4-fwcc-jj8w>

effetti
=======
XXE ( XML external entity ): `Crawler::addXmlContent()` con `validateOnParse = true` risolve entita' esterne in un XML ostile e puo' leggere file locali del server. CVE indicato dall'advisory: CVE-2026-45071.

come si sfrutta
===============
Serve far passare a `addXmlContent()` un XML ostile con una entita' esterna.

esposizione del framework
=========================
Il codice del framework non usa `DomCrawler`, `Crawler`, `BrowserKit` ne' `HttpBrowser`. symfony/dom-crawler e' dipendenza di Codeception ( `lib-innerbrowser`, `browser-kit` ) e serve ai test funzionali, che non girano nelle pagine. Il `composer.lock` attuale ha la 5.4.52, gia' corretta ( richiede PHP 7.2.5 o superiore ). Nel lock sta fra i pacchetti normali e non fra quelli di sviluppo, per cui finisce anche sui deploy.

estensione sui deploy
=====================
Restano su versioni colpite 11 deploy ( dato della bozza del 2026-12-15 ), con una 5.4 precedente alla 5.4.52 o piu' vecchi. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione e' gia' nel lock. I deploy colpiti si aggiornano con `composer update symfony/dom-crawler`.

storia
======
- 2026-12-15: prima valutazione; non esposto: libreria di test, non usata dal codice del framework; il lock ha gia' la 5.4.52 ( altre chiavi: CVE-2026-45071, PKSA-5r1g-c7b7-y1zg )
