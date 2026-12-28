# GHSA-7cc9-j4mv-vcjp — phpoffice/phpspreadsheet: XXE in PHPSpreadsheet's XLSX reader

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` ) |
| versioni affette | dalla 3.3.0 fino alla 3.4.0 esclusa; dalla 2.2.0 fino alla 2.3.2 esclusa; dalla 2.0.0 fino alla 2.1.3 esclusa; prima della 1.29.4 |
| versioni corrette | 1.29.4 ( altre linee: 2.1.3, 2.3.2, 3.4.0 ) |
| pubblicata | 2024-11-16 |
| valutata | 2026-12-15 |
| esito | non esposto: `xlsLoad()` azzera le opzioni libxml e disabilita le entita' esterne |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-7cc9-j4mv-vcjp>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-48917>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-7cc9-j4mv-vcjp>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-gst3-cdk3-bpqt`

effetti
=======
XXE nel reader XLSX: lettura di file locali o richieste di rete attraverso entita' esterne, con perdita di riservatezza.

come si sfrutta
===============
Si fa aprire un XLSX con entita' XML esterne mascherate in modo da eludere il controllo precedente.

esposizione del framework
=========================
Il reader Xlsx e' ammesso e usato, ma da `xlsLoad()` ( `_src/_lib/_xls.tools.php` ), che prima di leggere azzera le opzioni libxml ( niente DTD, niente entita' esterne ) e su PHP < 8 chiama `libxml_disable_entity_loader( true )`; su PHP 8 le entita' esterne sono comunque disattivate di default. `xlsLoad()` e' chiamata da `_src/_api/_task/_comuni.importazione.start.php` ( task con `checkTaskPrivilege( 'GESTIONE_IMPORT' )`, che legge il file XLS scaricato da ISTAT, percorso non scelto dall'utente ) e da `xls2csv()`, senza chiamanti nel codice standard. Fuori da `xlsLoad()` c'e' solo `_src/_cli/_geografia.build.php`, da riga di comando, su un file ufficiale ISTAT scaricato in HTTPS.

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Il rischio sui deploy dipende da quanti usano `xlsLoad()` ( l'unico punto di lettura standard ) senza versione corretta: la difesa e' nel framework, quindi vale ovunque sia aggiornato `_src/_lib/_xls.tools.php`.

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.29.4 ( altre linee: 2.1.3, 2.3.2, 3.4.0 ) ). Per la lettura vale in ogni caso la difesa di `xlsLoad()` ( `_src/_lib/_xls.tools.php`, decisa il 29/10/2026, schede `CVE-2026-108358`, `CVE-2026-108359`, `CVE-2026-108360` ): ammette solo i reader Xlsx, Xls e Csv, azzera le opzioni libxml ( niente DTD ne' entita' esterne, `libxml_disable_entity_loader()` su PHP < 8 ) e spegne gli stream wrapper http, https, ftp, ftps e phar per la durata della lettura.

storia
======
- 2026-12-15: prima valutazione; non esposto: `xlsLoad()` azzera le opzioni libxml e disabilita le entita' esterne
