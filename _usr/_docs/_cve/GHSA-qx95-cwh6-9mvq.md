# GHSA-qx95-cwh6-9mvq — tecnickcom/tcpdf: TCPDF missing character escape on error messages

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
- GitHub Advisory Database: <https://github.com/advisories/GHSA-qx95-cwh6-9mvq>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-56527>
- advisory: <https://github.com/advisories/GHSA-qx95-cwh6-9mvq>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-ys59-hzk7-wxt5`
- advisory del progetto: <https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-qx95-cwh6-9mvq>

effetti
=======
La funzione `Error()` di TCPDF stampa il messaggio d'errore senza `htmlspecialchars()`: se il messaggio contiene dati ostili finisce nell'uscita come HTML ( XSS riflesso ). CVSS non indicato dall'advisory.

come si sfrutta
===============
Serve provocare un errore di TCPDF il cui messaggio contenga markup ( p.es. un nome di file o un valore passato dall'utente ) e che l'errore venga mostrato in un browser.

esposizione del framework
=========================
Il framework usa TCPDF solo da `_src/_lib/_pdf.tools.php`: `pdfInit()` crea l'oggetto, `pdfHtmlColumns()` scrive il testo con `writeHTMLCell()` ( le chiamate a `writeHTML()` sono commentate ) e `pdfOutput()` genera il file. I chiamanti sono le stampe dei moduli assistenza, ritiro hardware e etichette ( `_api/_print/` ), lanciate da utenti autenticati del back-office. Il codice del framework non chiama `Image()`, `ImageSVG()`, `setSignature()` ne' `unserializeTCPDFtag()`. Un errore di TCPDF nelle stampe fa fallire la generazione del file; non e' un percorso verso gli utenti anonimi.

estensione sui deploy
=====================
Il `composer.lock` attuale del framework ha TCPDF 6.11.4, fuori dall'intervallo colpito. Restano su versioni colpite 14 deploy ( dato della bozza automatica del 2026-12-15 ), fermi a una 6.x vecchia per un `composer.lock` non aggiornato o legacy non ancora migrati. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione c'e' gia' nella 6.11.4 del `composer.lock`, e il `composer.json` ammette `^6.11`. Dove resta una versione colpita basta `composer update tecnickcom/tcpdf` ( resta nella serie 6.x, che gira su PHP 7.3 e 8; la 7.0 vuole PHP 8.2 e non si adotta ).

storia
======
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( TCPDF 6.11.4 ), restano deploy vecchi ( altre chiavi: CVE-2024-56527, PKSA-ys59-hzk7-wxt5 )
