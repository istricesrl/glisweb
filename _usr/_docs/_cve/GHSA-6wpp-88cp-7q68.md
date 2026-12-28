# GHSA-6wpp-88cp-7q68 — phpoffice/phpspreadsheet: XSS via NumberFormat @ Text Substitution in HTML Writer

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | media, CVSS non indicato dall'advisory |
| versioni affette | fino alla 1.30.3; dalla 2.0.0 alla 2.1.15; dalla 2.2.0 alla 2.4.4; dalla 3.3.0 alla 3.10.4; dalla 4.0.0 alla 5.6.0 |
| versioni corrette | 1.30.4 ( altre linee: 2.1.16, 2.4.5, 3.10.5, 5.7.0 ) |
| pubblicata | 2026-04-26 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non usa il writer Html di PhpSpreadsheet |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-6wpp-88cp-7q68>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-35453>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-6wpp-88cp-7q68>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-jtdk-dcr5-f11n`

effetti
=======
XSS: un formato numero con `@` fa uscire nel Writer Html contenuto non filtrato, eseguito dal browser di chi vede l'HTML generato.

come si sfrutta
===============
Si fa generare in HTML un foglio con un formato numero costruito; lo script gira nel browser di chi apre il risultato.

esposizione del framework
=========================
Il framework non usa ne' `Writer\Html` ne' `Reader\Html` ( `grep` su `_src/_lib/`, `_src/_api/`, `_src/_config/`, `_mod/`, `src/`, `mod/` fuori da `_lib/_ext/`: nessun risultato ). La scrittura e' solo `Writer\Xlsx` ( `array2xlsFile()` in `_src/_lib/_xls.tools.php` e i quattro report `_mod/_0200.attivita/_src/_api/_print/_report.ore.*.csv.php` ) e la lettura passa da `xlsLoad()`, che non ammette il reader Html.

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Nei deploy il percorso colpito non e' raggiunto dal codice standard; un progetto che usasse `Writer\Html` o `Reader\Html` nel proprio `src/` o `mod/` andrebbe controllato caso per caso.

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.30.4 ( altre linee: 2.1.16, 2.4.5, 3.10.5, 5.7.0 ) ).

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non usa il writer Html di PhpSpreadsheet
