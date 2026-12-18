# GHSA-2mrg-gjxq-2gvr — phpoffice/phpspreadsheet: Gnumeric reader unbounded gzip expansion causes memory exhaustion

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:H` ) |
| versioni affette | fino alla 1.30.5; dalla 2.0.0 alla 2.1.17; dalla 2.2.0 alla 2.4.6; dalla 3.3.0 alla 3.10.6; dalla 4.0.0 alla 5.8.0 |
| versioni corrette | 1.30.6 ( altre linee: 2.1.18, 2.4.7, 3.10.7, 5.8.1 ) |
| pubblicata | 2026-07-19 |
| valutata | 2026-12-15 |
| esito | non esposto: il reader Gnumeric non e' ammesso da `xlsLoad()` ne' usato altrove |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-2mrg-gjxq-2gvr>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-59932>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-2mrg-gjxq-2gvr>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-m9cr-9614-rsf7`

effetti
=======
Un file Gnumeric compresso gzip molto piccolo si espande senza limite durante la lettura e esaurisce la memoria di PHP: denial of service sul processo che lo legge. Nessuna perdita di dati.

come si sfrutta
===============
Si fa leggere al server un file Gnumeric ostile ( gzip bomb ) tramite il reader Gnumeric di PhpSpreadsheet, senza autenticazione se la pagina che lo legge e' pubblica.

esposizione del framework
=========================
La lettura passa da `xlsLoad()` ( `_src/_lib/_xls.tools.php` ), che ammette solo i reader Xlsx, Xls e Csv: il reader Gnumeric non puo' essere raggiunto. Nessun altro punto del framework lo usa.

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Il rischio sui deploy dipende da quanti usano `xlsLoad()` ( l'unico punto di lettura standard ) senza versione corretta: la difesa e' nel framework, quindi vale ovunque sia aggiornato `_src/_lib/_xls.tools.php`.

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.30.6 ( altre linee: 2.1.18, 2.4.7, 3.10.7, 5.8.1 ) ). Per la lettura vale in ogni caso la difesa di `xlsLoad()` ( `_src/_lib/_xls.tools.php`, decisa il 29/10/2026, schede `CVE-2026-108358`, `CVE-2026-108359`, `CVE-2026-108360` ): ammette solo i reader Xlsx, Xls e Csv, azzera le opzioni libxml ( niente DTD ne' entita' esterne, `libxml_disable_entity_loader()` su PHP < 8 ) e spegne gli stream wrapper http, https, ftp, ftps e phar per la durata della lettura.

storia
======
- 2026-12-15: prima valutazione; non esposto: il reader Gnumeric non e' ammesso da `xlsLoad()` ne' usato altrove
