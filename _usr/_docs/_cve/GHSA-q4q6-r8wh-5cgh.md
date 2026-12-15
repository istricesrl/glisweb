# GHSA-q4q6-r8wh-5cgh — phpoffice/phpspreadsheet: SSRF/RCE in IOFactory::load when $filename is user controlled

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | critica, CVSS non indicato dall'advisory |
| versioni affette | fino alla 1.30.2; dalla 2.0.0 alla 2.1.14; dalla 2.2.0 alla 2.4.3; dalla 3.3.0 alla 3.10.3; dalla 4.0.0 alla 5.5.0 |
| versioni corrette | 1.30.3 ( altre linee: 2.1.15, 2.4.4, 3.10.4, 5.6.0 ) |
| pubblicata | 2026-04-28 |
| valutata | 2026-12-15 |
| esito | non esposto: nessun utente sceglie il percorso del file letto e `xlsLoad()` spegne i wrapper ftp e phar |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-q4q6-r8wh-5cgh>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-34084>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-q4q6-r8wh-5cgh>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-8cfg-tzhf-fr83`

effetti
=======
SSRF e, nel caso peggiore, esecuzione di codice: `IOFactory::load()` con `$filename` controllato dall'utente raggiunge wrapper come `ftp://`, `phar://`, `ssh2.sftp://` tramite `is_file()`.

come si sfrutta
===============
Si passa a `IOFactory::load()` un percorso con wrapper scelto dall'utente.

esposizione del framework
=========================
`xlsLoad()` e `IOFactory::load()` ricevono percorsi costruiti dal codice, non dagli utenti: il task `_src/_api/_task/_comuni.importazione.start.php` legge `DIR_BASE . $status['file']`, il file ISTAT scaricato dal task stesso. In piu' `xlsLoad()` spegne gli stream wrapper http, https, ftp, ftps e phar durante la lettura. Il framework non ha upload che finiscano in un reader di PhpSpreadsheet.

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Il rischio sui deploy dipende da quanti usano `xlsLoad()` ( l'unico punto di lettura standard ) senza versione corretta: la difesa e' nel framework, quindi vale ovunque sia aggiornato `_src/_lib/_xls.tools.php`.

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.30.3 ( altre linee: 2.1.15, 2.4.4, 3.10.4, 5.6.0 ) ). Per la lettura vale in ogni caso la difesa di `xlsLoad()` ( `_src/_lib/_xls.tools.php`, decisa il 29/10/2026, schede `CVE-2026-108358`, `CVE-2026-108359`, `CVE-2026-108360` ): ammette solo i reader Xlsx, Xls e Csv, azzera le opzioni libxml ( niente DTD ne' entita' esterne, `libxml_disable_entity_loader()` su PHP < 8 ) e spegne gli stream wrapper http, https, ftp, ftps e phar per la durata della lettura.

storia
======
- 2026-12-15: prima valutazione; non esposto: nessun utente sceglie il percorso del file letto e `xlsLoad()` spegne i wrapper ftp e phar
