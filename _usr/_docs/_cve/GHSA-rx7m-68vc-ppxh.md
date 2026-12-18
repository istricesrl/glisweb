# GHSA-rx7m-68vc-ppxh — phpoffice/phpspreadsheet: PhpSpreadsheet vulnerable to SSRF when reading and displaying a processed HTML document in the browser

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | alta, CVSS non indicato dall'advisory ( il testo cita 3.1 7.5, `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` ) |
| versioni affette | dalla 4.0.0 fino alla 5.0.0 esclusa; dalla 3.0.0 fino alla 3.10.0 esclusa; dalla 2.3.0 fino alla 2.4.0 esclusa; dalla 2.2.0 fino alla 2.3.0 esclusa; dalla 2.1.0 fino alla 2.1.12 esclusa; dalla 2.0.0 fino alla 2.1.0 esclusa; prima della 1.30.0 |
| versioni corrette | 1.30.0 ( altre linee: 2.1.12, 2.4.0, 3.10.0, 5.0.0 ) |
| pubblicata | 2025-08-03 |
| valutata | 2026-12-15 |
| esito | non esposto: il reader Html non e' usato ne' ammesso da `xlsLoad()` |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-rx7m-68vc-ppxh>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2025-54370>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-rx7m-68vc-ppxh>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-64jn-3d9t-gncx`

effetti
=======
SSRF leggendo un file HTML: il reader Html con `Drawing::setPath` richiede URL scelti dal file.

come si sfrutta
===============
Si fa leggere al server un HTML con immagini che puntano a URL interni.

esposizione del framework
=========================
Il framework non usa ne' `Writer\Html` ne' `Reader\Html` ( `grep` su `_src/_lib/`, `_src/_api/`, `_src/_config/`, `_mod/`, `src/`, `mod/` fuori da `_lib/_ext/`: nessun risultato ). La scrittura e' solo `Writer\Xlsx` ( `array2xlsFile()` in `_src/_lib/_xls.tools.php` e i quattro report `_mod/_0200.attivita/_src/_api/_print/_report.ore.*.csv.php` ) e la lettura passa da `xlsLoad()`, che non ammette il reader Html. Il reader Html e' escluso dalla whitelist di `xlsLoad()` ( solo Xlsx, Xls, Csv ).

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Nei deploy il percorso colpito non e' raggiunto dal codice standard; un progetto che usasse `Writer\Html` o `Reader\Html` nel proprio `src/` o `mod/` andrebbe controllato caso per caso.

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.30.0 ( altre linee: 2.1.12, 2.4.0, 3.10.0, 5.0.0 ) ). Per la lettura vale in ogni caso la difesa di `xlsLoad()` ( `_src/_lib/_xls.tools.php`, decisa il 29/10/2026, schede `CVE-2026-108358`, `CVE-2026-108359`, `CVE-2026-108360` ): ammette solo i reader Xlsx, Xls e Csv, azzera le opzioni libxml ( niente DTD ne' entita' esterne, `libxml_disable_entity_loader()` su PHP < 8 ) e spegne gli stream wrapper http, https, ftp, ftps e phar per la durata della lettura.

storia
======
- 2026-12-15: prima valutazione; non esposto: il reader Html non e' usato ne' ammesso da `xlsLoad()`
