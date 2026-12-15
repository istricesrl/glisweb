# GHSA-c6fv-7vh8-2rhr — phpoffice/phpspreadsheet: Unauthorized Reflected XSS in the Accounting.php file

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.1 ( `AV:N/AC:L/PR:N/UI:R/S:U/C:L/I:H/A:N` ) |
| versioni affette | dalla 2.2.0 alla 2.3.4; dalla 2.0.0 alla 2.1.5; fino alla 1.29.6; dalla 3.0.0 fino alla 3.7.0 esclusa |
| versioni corrette | 1.29.7 ( altre linee: 2.1.6, 2.3.5, 3.7.0 ) |
| pubblicata | 2025-01-03 |
| valutata | 2026-12-15 |
| esito | non esposto: il file di sample colpito non e' presente nel framework |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-c6fv-7vh8-2rhr>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-56366>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-c6fv-7vh8-2rhr>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-285y-y5bt-kvd9`

effetti
=======
XSS riflesso nel file di sample `Accounting.php`: un parametro finisce nella pagina senza escape.

come si sfrutta
===============
Si fa aprire a una vittima un link al sample con un parametro costruito.

esposizione del framework
=========================
I file di sample di PhpSpreadsheet non sono presenti: la cartella `samples/` non esiste in `_src/_lib/_ext/phpoffice/phpspreadsheet/` e il framework non li pubblica. Il percorso colpito non e' raggiungibile.

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Nei deploy il percorso colpito non e' raggiunto dal codice standard; un progetto che usasse `Writer\Html` o `Reader\Html` nel proprio `src/` o `mod/` andrebbe controllato caso per caso.

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.29.7 ( altre linee: 2.1.6, 2.3.5, 3.7.0 ) ).

storia
======
- 2026-12-15: prima valutazione; non esposto: il file di sample colpito non e' presente nel framework
