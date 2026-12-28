# GHSA-r57h-547h-w24f — phpoffice/phpspreadsheet: Bypass XSS sanitizer using the javascript protocol and special characters

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | media, CVSS 3.1 5.4 ( `AV:N/AC:L/PR:L/UI:R/S:C/C:L/I:L/A:N` ) |
| versioni affette | dalla 2.0.0 fino alla 2.1.8 esclusa; dalla 2.2.0 fino alla 2.3.7 esclusa; prima della 1.29.9; dalla 3.0.0 fino alla 3.9.0 esclusa |
| versioni corrette | 1.29.9 ( altre linee: 2.1.8, 2.3.7, 3.9.0 ) |
| pubblicata | 2025-02-01 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non usa il writer Html di PhpSpreadsheet |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-r57h-547h-w24f>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2025-23210>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-r57h-547h-w24f>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-8b16-mcgz-h4cz`

effetti
=======
Bypass del sanitizer XSS del Writer Html col protocollo `javascript`.

come si sfrutta
===============
Un hyperlink costruito con il protocollo `javascript` supera il filtro e esegue script nel browser.

esposizione del framework
=========================
Il framework non usa ne' `Writer\Html` ne' `Reader\Html` ( `grep` su `_src/_lib/`, `_src/_api/`, `_src/_config/`, `_mod/`, `src/`, `mod/` fuori da `_lib/_ext/`: nessun risultato ). La scrittura e' solo `Writer\Xlsx` ( `array2xlsFile()` in `_src/_lib/_xls.tools.php` e i quattro report `_mod/_0200.attivita/_src/_api/_print/_report.ore.*.csv.php` ) e la lettura passa da `xlsLoad()`, che non ammette il reader Html.

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Nei deploy il percorso colpito non e' raggiunto dal codice standard; un progetto che usasse `Writer\Html` o `Reader\Html` nel proprio `src/` o `mod/` andrebbe controllato caso per caso.

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.29.9 ( altre linee: 2.1.8, 2.3.7, 3.9.0 ) ).

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non usa il writer Html di PhpSpreadsheet
