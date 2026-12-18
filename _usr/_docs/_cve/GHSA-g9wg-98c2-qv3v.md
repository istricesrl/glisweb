# GHSA-g9wg-98c2-qv3v — tecnickcom/tcpdf: TCPDF Cross-site Scripting vulnerability

| | |
|---|---|
| componente | `tecnickcom/tcpdf` ( Composer ) |
| gravita' | media, CVSS 3.1 6.1 ( `AV:N/AC:L/PR:N/UI:R/S:C/C:L/I:L/A:N` ) |
| versioni affette | fino alla 6.7.3 ( `<6.7.4` ) |
| versioni corrette | 6.7.4 |
| pubblicata | 2024-04-15 |
| valutata | 2026-12-15 |
| esito | non esposto sulla versione attuale del framework ( TCPDF 6.11.4 ), restano deploy vecchi |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-g9wg-98c2-qv3v>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-32489>
- advisory: <https://github.com/advisories/GHSA-g9wg-98c2-qv3v>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-d3g2-dzgm-n74r`
- advisory del progetto: <https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-g9wg-98c2-qv3v>

effetti
=======
Per una gestione errata della sintassi HTML, TCPDF puo' produrre un'uscita che contiene markup non voluto: l'advisory la classifica come XSS ( cross-site scripting ).

come si sfrutta
===============
Serve far arrivare a TCPDF un HTML costruito ad arte ( sintassi malformata ) e che l'uscita venga poi interpretata da un browser; un PDF non esegue script del sito, quindi l'effetto reale e' limitato ai casi in cui TCPDF stampa a video un messaggio o un frammento HTML.

esposizione del framework
=========================
Il framework usa TCPDF solo da `_src/_lib/_pdf.tools.php`: `pdfInit()` crea l'oggetto, `pdfHtmlColumns()` scrive il testo con `writeHTMLCell()` ( le chiamate a `writeHTML()` sono commentate ) e `pdfOutput()` genera il file. I chiamanti sono le stampe dei moduli assistenza, ritiro hardware e etichette ( `_api/_print/` ), lanciate da utenti autenticati del back-office. Il codice del framework non chiama `Image()`, `ImageSVG()`, `setSignature()` ne' `unserializeTCPDFtag()`. In pratica l'uscita del framework e' un file PDF scaricato, non una pagina HTML.

estensione sui deploy
=====================
Il `composer.lock` attuale del framework ha TCPDF 6.11.4, fuori dall'intervallo colpito. Restano su versioni colpite 14 deploy ( dato della bozza automatica del 2026-12-15 ), fermi a una 6.x vecchia per un `composer.lock` non aggiornato o legacy non ancora migrati. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione c'e' gia' nella 6.11.4 del `composer.lock`, e il `composer.json` ammette `^6.11`. Dove resta una versione colpita basta `composer update tecnickcom/tcpdf` ( resta nella serie 6.x, che gira su PHP 7.3 e 8; la 7.0 vuole PHP 8.2 e non si adotta ).

storia
======
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( TCPDF 6.11.4 ), restano deploy vecchi ( altre chiavi: CVE-2024-32489, PKSA-d3g2-dzgm-n74r )
