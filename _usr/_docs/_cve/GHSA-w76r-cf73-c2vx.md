# GHSA-w76r-cf73-c2vx — tcpdf: SSRF: segue i redirect quando carica risorse remote

| | |
|---|---|
| componente | `tecnickcom/tcpdf` ( Composer ) |
| gravita' | media, CVSS 4.0 6.9 ( `AV:N/AC:L/AT:N/PR:N/UI:N/VC:N/VI:N/VA:N/SC:L/SI:L/SA:N` ) |
| versioni affette | prima della 7.0.0 |
| versioni corrette | 7.0.0 ( la serie 6.x e' deprecata e non avra' la correzione ) |
| pubblicata | 2026-11-02 |
| valutata | 2026-12-15 |
| esito | esposto, rischio basso: l'HTML delle stampe puo' contenere immagini remote, ma lo scrivono solo utenti autenticati del back-office |

riferimenti ufficiali
=====================
- advisory di tcpdf: <https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-w76r-cf73-c2vx>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-w76r-cf73-c2vx>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-2q83-1815-s24b`

effetti
=======
Quando carica un'immagine, un SVG o un font remoto, TCPDF segue i redirect HTTP verso qualunque host, compresi gli indirizzi interni, quindi chi sceglie l'URL della risorsa puo' far fare al server richieste verso la rete interna ( SSRF ). Precondizione: nel documento da stampare finisce un URL remoto scelto da chi attacca.

come si sfrutta
===============
Il caricamento delle risorse remote ( `Image()`, `ImageSVG()`, i tag `img`, `link` e `svg` di `writeHTML()`, i font ) usa cURL con `CURLOPT_FOLLOWLOCATION`: il controllo sull'host si fa sull'URL iniziale, non su quello di arrivo.

esposizione del framework
=========================
Le stampe del framework ( `_src/_api/_print/`, `_mod/*/_src/_api/_print/` ) scrivono il testo con `writeHTMLCell()` attraverso `pdfHtmlColumns()` ( `_src/_lib/_pdf.tools.php` ), e in quell'HTML finiscono anche campi dei record ( descrizioni, note ). Un `<img src="http://...">` in un campo viene caricato da TCPDF. Quei campi pero' li scrivono gli utenti autenticati del back-office, non i visitatori del sito.

estensione sui deploy
=====================
Tutti i deploy sono su TCPDF 6.x ( i deploy aggiornati alla 6.11.4, quelli legacy a versioni piu' vecchie ): la serie 6.x e' deprecata e non avra' la correzione, e la 7.0 vuole PHP 8.2.

come ci siamo protetti
======================
**Nessuna modifica al framework, per ora**: l'HTML che arriva a TCPDF lo scrivono solo utenti autenticati, e la correzione richiede la 7.0, che vuole PHP 8.2. Il passaggio alla 7.x ( API compatibile ) e' in programma col passaggio a PHP 8; nel frattempo resta da valutare se togliere i tag `img` remoti dall'HTML delle stampe.

Dal 2026-12-21 l'advisory e' in `config.audit.ignore` del `composer.json`, con il rimando a questa scheda: Composer 2.9
blocca le versioni con advisory aperte, e tenere tcpdf `^6.11` bloccava l'intera risoluzione, tenendo twig alla 3.22.2,
colpita dalle CVE del 21/12 e corretta nella 3.32.1 ( fabiomosti su cloudpanel03 ). L'ignore va tolto col passaggio
alla 7.x.

storia
======
- 2026-12-15: prima valutazione; esposto, rischio basso: l'HTML delle stampe puo' contenere immagini remote, ma lo scrivono solo utenti autenticati del back-office
- 2026-12-21: messa in `config.audit.ignore` del `composer.json`: col blocco delle advisory di Composer 2.9 teneva twig sotto la 3.32.1
