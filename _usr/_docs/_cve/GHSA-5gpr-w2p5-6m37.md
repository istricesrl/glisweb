# GHSA-5gpr-w2p5-6m37 — phpoffice/phpspreadsheet: Absolute path traversal and Server-Side Request Forgery when opening XLSX file

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.7 ( `AV:N/AC:L/PR:L/UI:N/S:C/C:H/I:N/A:N` ) |
| versioni affette | dalla 2.0.0 fino alla 2.1.1 esclusa; prima della 1.29.2; dalla 2.2.0 fino alla 2.3.0 esclusa |
| versioni corrette | 1.29.2 ( altre linee: 2.1.1, 2.3.0 ) |
| pubblicata | 2024-10-07 |
| valutata | 2026-12-15 |
| esito | esposto, rischio basso: il reader Xlsx e' ammesso, ma `xlsLoad()` legge solo valori e nessun utente sceglie il file |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-5gpr-w2p5-6m37>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-45290>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-5gpr-w2p5-6m37>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-xk3k-rd1m-pxmg`

effetti
=======
Aprendo un XLSX con riferimenti a media o immagini esterni, il reader puo' leggere file locali ( path traversal assoluto, anche con `php://filter` ) o fare richieste in uscita ( SSRF ). Riservatezza compromessa nel caso peggiore.

come si sfrutta
===============
Si costruisce un XLSX il cui drawing punta a un percorso assoluto o a un URL; chi lo fa aprire al server ottiene la lettura del file o la richiesta di rete.

esposizione del framework
=========================
Il reader Xlsx e' ammesso e raggiunto da `xlsLoad()`, ma il percorso del file non e' scelto dagli utenti ( il task dei comuni legge il file ISTAT ) e `xlsLoad()` spegne i wrapper di rete e phar. Resta teoricamente la lettura locale di immagini collegate da un XLSX ostile; `xlsLoad()` restituisce solo valori di celle e non espone il contenuto dei media, per cui l'esito e' di rischio basso.

estensione sui deploy
=====================
Al 2026-12-15, 14 deploy con versioni colpite, compreso il framework stesso ( `composer.lock` fermo alla 1.25.2, colpita ). L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. Il rischio sui deploy dipende da quanti usano `xlsLoad()` ( l'unico punto di lettura standard ) senza versione corretta: la difesa e' nel framework, quindi vale ovunque sia aggiornato `_src/_lib/_xls.tools.php`.

come ci siamo protetti
======================
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.29.2 ( altre linee: 2.1.1, 2.3.0 ) ). Per la lettura vale in ogni caso la difesa di `xlsLoad()` ( `_src/_lib/_xls.tools.php`, decisa il 29/10/2026, schede `CVE-2026-108358`, `CVE-2026-108359`, `CVE-2026-108360` ): ammette solo i reader Xlsx, Xls e Csv, azzera le opzioni libxml ( niente DTD ne' entita' esterne, `libxml_disable_entity_loader()` su PHP < 8 ) e spegne gli stream wrapper http, https, ftp, ftps e phar per la durata della lettura.

storia
======
- 2026-12-15: prima valutazione; esposto, rischio basso: il reader Xlsx e' ammesso, ma `xlsLoad()` legge solo valori e nessun utente sceglie il file
