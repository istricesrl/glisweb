# GHSA-v66g-p9x6-v98p — phpoffice/phpspreadsheet: Unauthenticated Cross-Site-Scripting (XSS) in sample file

| | |
|---|---|
| componente | `phpoffice/phpspreadsheet` ( Composer ) |
| gravita' | media, CVSS 3.1 6.1 ( `AV:N/AC:L/PR:N/UI:R/S:C/C:L/I:L/A:N` ) |
| versioni affette | dalla 2.0.0 fino alla 2.1.1 esclusa; prima della 1.29.2; dalla 2.2.0 fino alla 2.3.0 esclusa |
| versioni corrette | 1.29.2 ( altre linee: 2.1.1, 2.3.0 ) |
| pubblicata | 2024-10-06 |
| valutata | 2026-12-15 |
| esito | non esposto: il file di sample colpito non e' presente nel framework |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-v66g-p9x6-v98p>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-45060>
- advisory: <https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-v66g-p9x6-v98p>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-dvbq-8ft2-ngrw`

effetti
=======
XSS in un file di sample ( `45_Quadratic_equation_solver.php` ).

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
**Nessuna modifica al framework in questa valutazione.** Il vincolo e' la versione di PHP: il framework gira anche su PHP 7.3 ( `composer.json` `"php": ">=7.3"` ) e la 1.25.2 del `composer.lock` e' l'ultima phpspreadsheet installabile su 7.3 ( 1.25.x richiede `^7.3 || ^8.0`, dalla 1.26.0 serve PHP 7.4, dalla 2.0.0 PHP 8 ), quindi su 7.3 **non esiste una versione corretta**. Dove PHP e' 7.4 o superiore il `composer.json` ammette gia' `^1.25 || ^2 || ^3 || ^4 || ^5` e un `composer update` porta una versione corretta ( 1.29.2 ( altre linee: 2.1.1, 2.3.0 ) ).

storia
======
- 2026-12-15: prima valutazione; non esposto: il file di sample colpito non e' presente nel framework
