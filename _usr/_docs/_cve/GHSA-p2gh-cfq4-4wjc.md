# GHSA-p2gh-cfq4-4wjc — google/protobuf: Protobuf: Denial of Service issue through malicious messages containing negative varints or deep recursion

| | |
|---|---|
| componente | `google/protobuf` ( Composer ) |
| gravita' | alta ( CVSS non indicato dall'advisory ) |
| versioni affette | fino alla 4.33.5 ( `<4.33.6` ) |
| versioni corrette | 4.33.6; 5.34.0-RC1 |
| pubblicata | 2026-03-25 |
| valutata | 2026-12-15 |
| esito | non esposto: google/protobuf non e' nel lock di glisweb e il framework non legge messaggi protobuf; restano deploy che lo portano come dipendenza di altre librerie |


riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-p2gh-cfq4-4wjc>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-6409>
- advisory: <https://github.com/advisories/GHSA-p2gh-cfq4-4wjc>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-tcfz-w4fm-hhk9`
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-6409>

effetti
=======
Denial of service: un messaggio malformato fa andare in crash l'applicazione e ne toglie la disponibilita'.

come si sfrutta
===============
La libreria PHP di Protobuf, parsando messaggi non fidati, non gestisce correttamente i `varint` negativi e la ricorsione profonda: un messaggio costruito ad arte provoca il crash. Serve che l'applicazione legga messaggi protobuf forniti da un attaccante.

esposizione del framework
=========================
`google/protobuf` non e' in `composer.json` ne' nel `composer.lock`; `grep` su `_src/` e `_mod/` non trova uso di classi protobuf o gRPC. Nessun percorso del framework legge messaggi protobuf da input di utenti.

estensione sui deploy
=====================
Colpiti 12 deploy che hanno google/protobuf < 4.33.6, come dipendenza indiretta ( tipicamente client di servizi Google ). Il rischio dipende da dove la libreria legge dati non fidati, e di solito sono risposte di servizi remoti.

come ci siamo protetti
======================
**Nessuna modifica al framework**. Dove la libreria e' presente si aggiorna a 4.33.6 o successiva con `composer update google/protobuf`; prima si controlla il `require php` del pacchetto, perche' le linee recenti richiedono un PHP piu' recente della 7.3.

storia
======
- 2026-12-15: prima valutazione; non esposto: google/protobuf non e' nel lock di glisweb e il framework non legge messaggi protobuf; restano deploy che lo portano come dipendenza di altre librerie
