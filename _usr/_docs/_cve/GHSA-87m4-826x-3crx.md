# GHSA-87m4-826x-3crx — phpoffice/phpspreadsheet: CVE-2026-34084 patch bypass

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | critica, CVSS non indicato dall'advisory |
| versioni affette | fino alla 1.30.4 |
| versioni corrette | 1.30.5 |
| pubblicata | 2026-06-07 |
| valutata | 2026-12-15 |
| esito | non esposto: nessun utente sceglie il percorso del file letto e `xlsLoad()` spegne il wrapper phar |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-87m4-826x-3crx>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-45034>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-87m4-826x-3crx>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-x678-4z45-v3d5`

effetti
=======
Bypass della correzione di CVE-2026-34084: `File::prohibitWrappers` non blocca `phar:///` e permette di raggiungere stream wrapper pericolosi con un percorso controllato dall'utente ( SSRF, nel caso peggiore esecuzione di codice via deserializzazione phar ).

come si sfrutta
===============
Si passa a `IOFactory::load()` un percorso con prefisso `phar:///` scelto dall'utente.

esposizione del framework
=========================
`xlsLoad()` e `IOFactory::load()` ricevono percorsi costruiti dal codice, non dagli utenti: il task `_src/_api/_task/_comuni.importazione.start.php` legge `DIR_BASE . $status['file']`, il file ISTAT scaricato dal task stesso. In piu' `xlsLoad()` spegne gli stream wrapper http, https, ftp, ftps e phar durante la lettura. Il framework non ha upload che finiscano in un reader di PhpSpreadsheet.

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Il rischio sui deploy dipende da quanti usano `xlsLoad()` ( l'unico punto di lettura standard ) senza versione corretta: la difesa e' nel framework, quindi vale ovunque sia aggiornato `_src/_lib/_xls.tools.php`.

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.30.5 ). Per la lettura vale in ogni caso la difesa di `xlsLoad()` ( `_src/_lib/_xls.tools.php`, decisa il 29/10/2026, schede `CVE-2026-108358`, `CVE-2026-108359`, `CVE-2026-108360` ): ammette solo i reader Xlsx, Xls e Csv, azzera le opzioni libxml ( niente DTD ne' entita' esterne, `libxml_disable_entity_loader()` su PHP < 8 ) e spegne gli stream wrapper http, https, ftp, ftps e phar per la durata della lettura.

storia
======
- 2026-12-15: prima valutazione; non esposto: nessun utente sceglie il percorso del file letto e `xlsLoad()` spegne il wrapper phar
