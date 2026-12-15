# GHSA-w95c-7994-ghpr — tecnickcom/tcpdf: TCPDF has incorrect comparison

| | |
|---|---|
| componente | `tecnickcom/tcpdf` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` ) |
| versioni affette | fino alla 6.7.x ( `<6.8.0` ) |
| versioni corrette | 6.8.0 |
| pubblicata | 2024-12-27 |
| valutata | 2026-12-15 |
| esito | non esposto: la funzione e' disattivata di default e il framework non la attiva; restano deploy vecchi |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-w95c-7994-ghpr>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2024-56522>
- advisory: <https://github.com/advisories/GHSA-w95c-7994-ghpr>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-wb9y-hg45-chz4`
- advisory del progetto: <https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-w95c-7994-ghpr>

effetti
=======
In `unserializeTCPDFtag()` il confronto dell'hash e' fatto con `!=`, lasco e non a tempo costante: un attaccante puo' ricavare per tentativi l'hash e far deserializzare dati da lui scelti.

come si sfrutta
===============
Serve che l'HTML passi a TCPDF dei tag serializzati ( funzione attiva solo con `K_TCPDF_CALLS_IN_HTML` a `true` ) e che l'attaccante possa misurare i tempi di risposta.

esposizione del framework
=========================
Il framework usa TCPDF solo da `_src/_lib/_pdf.tools.php`: `pdfInit()` crea l'oggetto, `pdfHtmlColumns()` scrive il testo con `writeHTMLCell()` ( le chiamate a `writeHTML()` sono commentate ) e `pdfOutput()` genera il file. I chiamanti sono le stampe dei moduli assistenza, ritiro hardware e etichette ( `_api/_print/` ), lanciate da utenti autenticati del back-office. Il codice del framework non chiama `Image()`, `ImageSVG()`, `setSignature()` ne' `unserializeTCPDFtag()`. `K_TCPDF_CALLS_IN_HTML` e' `false` nella configurazione standard di TCPDF, e il framework non lo imposta: `unserializeTCPDFtag()` non e' raggiungibile.

estensione sui deploy
=====================
Il `composer.lock` attuale del framework ha TCPDF 6.11.4, fuori dall'intervallo colpito. Restano su versioni colpite 14 deploy ( dato della bozza automatica del 2026-12-15 ), fermi a una 6.x vecchia per un `composer.lock` non aggiornato o legacy non ancora migrati. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione c'e' gia' nella 6.11.4 del `composer.lock`, e il `composer.json` ammette `^6.11`. Dove resta una versione colpita basta `composer update tecnickcom/tcpdf` ( resta nella serie 6.x, che gira su PHP 7.3 e 8; la 7.0 vuole PHP 8.2 e non si adotta ).

storia
======
- 2026-12-15: prima valutazione; non esposto: la funzione e' disattivata di default e il framework non la attiva; restano deploy vecchi ( altre chiavi: CVE-2024-56522, PKSA-wb9y-hg45-chz4 )
