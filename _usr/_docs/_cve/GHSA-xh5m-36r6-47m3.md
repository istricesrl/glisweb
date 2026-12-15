# GHSA-xh5m-36r6-47m3 — phpoffice/phpspreadsheet: XLS/OLE sector-chain self-loop causes memory exhaustion

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:H` ) |
| versioni affette | fino alla 1.30.5; dalla 2.0.0 alla 2.1.17; dalla 2.2.0 alla 2.4.6; dalla 3.3.0 alla 3.10.6; dalla 4.0.0 alla 5.8.0 |
| versioni corrette | 1.30.6 ( altre linee: 2.1.18, 2.4.7, 3.10.7, 5.8.1 ) |
| pubblicata | 2026-07-19 |
| valutata | 2026-12-15 |
| esito | esposto, rischio basso: il reader e' raggiunto da `xlsLoad()` senza difese, ma lo standard legge solo il file ISTAT e il danno e' una indisponibilita' del singolo processo |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-xh5m-36r6-47m3>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-59933>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-xh5m-36r6-47m3>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-r22k-87hv-mfk4`

effetti
=======
Denial of service per memoria: una catena di settori OLE in un file XLS che gira in loop fa esaurire la memoria del reader Xls.

come si sfrutta
===============
Si fa leggere al server un XLS con la catena di settori ciclica.

esposizione del framework
=========================
Il reader ammesso e' raggiunto e il framework non ha difese contro file ostili di questo tipo ( limiti di righe, di memoria o di tempo sul reader ). Chi puo' farne leggere uno: un operatore con `GESTIONE_IMPORT` o il codice di un progetto che chiami `xlsLoad()` / `xls2csv()` su un file caricato. Lo standard legge solo il file ISTAT del task `_src/_api/_task/_comuni.importazione.start.php`, non un upload, quindi sul framework non c'e' un percorso aperto agli utenti, ma la mancanza di difesa resta. Danno limitato al processo PHP ( memoria o CPU ), niente accesso ai dati.

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Il rischio e' uguale ovunque la versione resti colpita, perche' la lettura XLSX/XLS non ha difese nel framework: vale per tutti i deploy che leggono fogli di calcolo con `xlsLoad()` o `xls2csv()` ( fra quelli standard, solo l'importazione dei comuni ISTAT ).

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.30.6 ( altre linee: 2.1.18, 2.4.7, 3.10.7, 5.8.1 ) ). Per la lettura vale in ogni caso la difesa di `xlsLoad()` ( `_src/_lib/_xls.tools.php`, decisa il 29/10/2026, schede `CVE-2026-108358`, `CVE-2026-108359`, `CVE-2026-108360` ): ammette solo i reader Xlsx, Xls e Csv, azzera le opzioni libxml ( niente DTD ne' entita' esterne, `libxml_disable_entity_loader()` su PHP < 8 ) e spegne gli stream wrapper http, https, ftp, ftps e phar per la durata della lettura.

storia
======
- 2026-12-15: prima valutazione; esposto, rischio basso: il reader e' raggiunto da `xlsLoad()` senza difese, ma lo standard legge solo il file ISTAT e il danno e' una indisponibilita' del singolo processo
