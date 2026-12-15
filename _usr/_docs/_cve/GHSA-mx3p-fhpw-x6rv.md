# GHSA-mx3p-fhpw-x6rv — tecnickcom/tcpdf: TCPDF vulnerable to Regular Expression Denial of Service

| | |
|---|---|
| componente | `tecnickcom/tcpdf` ( Composer ) |
| gravita' | media |
| versioni affette | fino alla 6.7.4 ( `<=6.7.4` ) |
| versioni corrette | 6.7.5 |
| pubblicata | 2024-04-19 |
| valutata | 2026-12-15 |
| esito | non esposto sulla versione attuale del framework ( TCPDF 6.11.4 ), restano deploy vecchi |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-mx3p-fhpw-x6rv>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-22640>
- advisory: <https://github.com/advisories/GHSA-mx3p-fhpw-x6rv>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-jwjn-w3mx-tq38`
- advisory del progetto: <https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-mx3p-fhpw-x6rv>

effetti
=======
ReDoS ( denial of service con espressione regolare ): con HTML non fidato che contiene un colore costruito ad arte, TCPDF consuma tempo di CPU in modo sproporzionato. CVSS non indicato dall'advisory.

come si sfrutta
===============
Serve far arrivare a TCPDF, in un attributo di colore dell'HTML, una stringa che fa degenerare l'espressione regolare.

esposizione del framework
=========================
Il framework usa TCPDF solo da `_src/_lib/_pdf.tools.php`: `pdfInit()` crea l'oggetto, `pdfHtmlColumns()` scrive il testo con `writeHTMLCell()` ( le chiamate a `writeHTML()` sono commentate ) e `pdfOutput()` genera il file. I chiamanti sono le stampe dei moduli assistenza, ritiro hardware e etichette ( `_api/_print/` ), lanciate da utenti autenticati del back-office. Il codice del framework non chiama `Image()`, `ImageSVG()`, `setSignature()` ne' `unserializeTCPDFtag()`. L'HTML delle stampe viene da dati inseriti da utenti autenticati; nessun utente anonimo lo raggiunge.

estensione sui deploy
=====================
Il `composer.lock` attuale del framework ha TCPDF 6.11.4, fuori dall'intervallo colpito. Restano su versioni colpite 14 deploy ( dato della bozza automatica del 2026-12-15 ), fermi a una 6.x vecchia per un `composer.lock` non aggiornato o legacy non ancora migrati. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione c'e' gia' nella 6.11.4 del `composer.lock`, e il `composer.json` ammette `^6.11`. Dove resta una versione colpita basta `composer update tecnickcom/tcpdf` ( resta nella serie 6.x, che gira su PHP 7.3 e 8; la 7.0 vuole PHP 8.2 e non si adotta ).

storia
======
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( TCPDF 6.11.4 ), restano deploy vecchi ( altre chiavi: CVE-2024-22640, PKSA-jwjn-w3mx-tq38 )
