# GHSA-4p8j-vhjm-6pvw — tecnickcom/tcpdf: TCPDF lacks SVG sanitization

| | |
|---|---|
| componente | `tecnickcom/tcpdf` ( Composer ) |
| gravita' | media |
| versioni affette | fino alla 6.7.x ( `<6.8.0` ) |
| versioni corrette | 6.8.0 |
| pubblicata | 2024-12-27 |
| valutata | 2026-12-15 |
| esito | non esposto sulla versione attuale del framework ( TCPDF 6.11.4 ), restano deploy vecchi |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-4p8j-vhjm-6pvw>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-56519>
- advisory: <https://github.com/advisories/GHSA-4p8j-vhjm-6pvw>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-tdkc-7xrw-d14c`
- advisory del progetto: <https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-4p8j-vhjm-6pvw>

effetti
=======
`setSVGStyles()` non sanifica il valore di `font-family` letto da un SVG: un SVG costruito ad arte puo' iniettare contenuto nel flusso PDF generato. Gravita' dell'advisory: media; CVSS non indicato dall'advisory.

come si sfrutta
===============
Serve far passare a TCPDF un SVG ostile ( `ImageSVG()` o un SVG incorporato nell'HTML ) con un attributo `font-family` malformato.

esposizione del framework
=========================
Il framework usa TCPDF solo da `_src/_lib/_pdf.tools.php`: `pdfInit()` crea l'oggetto, `pdfHtmlColumns()` scrive il testo con `writeHTMLCell()` ( le chiamate a `writeHTML()` sono commentate ) e `pdfOutput()` genera il file. I chiamanti sono le stampe dei moduli assistenza, ritiro hardware e etichette ( `_api/_print/` ), lanciate da utenti autenticati del back-office. Il codice del framework non chiama `Image()`, `ImageSVG()`, `setSignature()` ne' `unserializeTCPDFtag()`. Il percorso colpito ( SVG ) non e' raggiunto dal codice del framework; resterebbe solo con un SVG dentro l'HTML delle stampe, scrivibile dai soli utenti del back-office.

estensione sui deploy
=====================
Il `composer.lock` attuale del framework ha TCPDF 6.11.4, fuori dall'intervallo colpito. Restano su versioni colpite 14 deploy ( dato della bozza automatica del 2026-12-15 ), fermi a una 6.x vecchia per un `composer.lock` non aggiornato o legacy non ancora migrati. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione c'e' gia' nella 6.11.4 del `composer.lock`, e il `composer.json` ammette `^6.11`. Dove resta una versione colpita basta `composer update tecnickcom/tcpdf` ( resta nella serie 6.x, che gira su PHP 7.3 e 8; la 7.0 vuole PHP 8.2 e non si adotta ).

storia
======
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( TCPDF 6.11.4 ), restano deploy vecchi ( altre chiavi: CVE-2024-56519, PKSA-tdkc-7xrw-d14c )
