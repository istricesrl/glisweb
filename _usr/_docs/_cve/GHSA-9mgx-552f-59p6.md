# GHSA-9mgx-552f-59p6 — tecnickcom/tcpdf: TCPDF missing certificate validation

| | |
|---|---|
| componente | `tecnickcom/tcpdf` ( Composer ) |
| gravita' | alta |
| versioni affette | fino alla 6.7.x ( `<6.8.0` ) |
| versioni corrette | 6.8.0 |
| pubblicata | 2024-12-27 |
| valutata | 2026-12-15 |
| esito | non esposto sulla versione attuale del framework ( TCPDF 6.11.4 ), restano deploy vecchi |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-9mgx-552f-59p6>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-56521>
- advisory: <https://github.com/advisories/GHSA-9mgx-552f-59p6>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-98jj-zbnk-dgwp`
- advisory del progetto: <https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-9mgx-552f-59p6>

effetti
=======
Con libcurl, TCPDF impostava le opzioni `CURLOPT_SSL_VERIFYHOST` e `CURLOPT_SSL_VERIFYPEER` in modo insicuro: le richieste HTTPS che TCPDF fa per scaricare risorse remote non verificavano il certificato del server. Un attaccante in mezzo alla rete poteva cosi' sostituire la risorsa scaricata. CVSS non indicato dall'advisory.

come si sfrutta
===============
Serve un attaccante sulla rete fra il server e l'host da cui TCPDF scarica una risorsa ( p.es. un'immagine con URL remoto nell'HTML ), e che l'HTML delle stampe contenga un URL remoto.

esposizione del framework
=========================
Il framework usa TCPDF solo da `_src/_lib/_pdf.tools.php`: `pdfInit()` crea l'oggetto, `pdfHtmlColumns()` scrive il testo con `writeHTMLCell()` ( le chiamate a `writeHTML()` sono commentate ) e `pdfOutput()` genera il file. I chiamanti sono le stampe dei moduli assistenza, ritiro hardware e etichette ( `_api/_print/` ), lanciate da utenti autenticati del back-office. Il codice del framework non chiama `Image()`, `ImageSVG()`, `setSignature()` ne' `unserializeTCPDFtag()`. Le stampe non scaricano risorse remote per scelta del codice del framework; un URL remoto nell'HTML lo possono inserire solo utenti autenticati. Il lock attuale ha `CURLOPT_SSL_VERIFYHOST => 2` e `CURLOPT_SSL_VERIFYPEER => true` in `tcpdf_static.php`.

estensione sui deploy
=====================
Il `composer.lock` attuale del framework ha TCPDF 6.11.4, fuori dall'intervallo colpito. Restano su versioni colpite 14 deploy ( dato della bozza automatica del 2026-12-15 ), fermi a una 6.x vecchia per un `composer.lock` non aggiornato o legacy non ancora migrati. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione c'e' gia' nella 6.11.4 del `composer.lock`, e il `composer.json` ammette `^6.11`. Dove resta una versione colpita basta `composer update tecnickcom/tcpdf` ( resta nella serie 6.x, che gira su PHP 7.3 e 8; la 7.0 vuole PHP 8.2 e non si adotta ).

storia
======
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( TCPDF 6.11.4 ), restano deploy vecchi ( altre chiavi: CVE-2024-56521, PKSA-98jj-zbnk-dgwp )
