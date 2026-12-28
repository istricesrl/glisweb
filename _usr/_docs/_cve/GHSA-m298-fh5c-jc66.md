# GHSA-m298-fh5c-jc66 — phpmailer/phpmailer: Object injection via local phar file

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | critica, CVSS 3.1 9.8 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H` ) |
| versioni affette | da 6.1.8 a 6.4.0 ( `>=6.1.8, <6.4.1` ) |
| versioni corrette | 6.4.1 |
| pubblicata | 2021-04-29 |
| valutata | 2026-12-15 |
| esito | non esposto: il lock attuale ha phpmailer 6.12.0 e gli allegati di `mailSend()` sono percorsi decisi dal codice, non da utenti anonimi; restano i deploy con versioni 6.1.8-6.4.0 |


riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-m298-fh5c-jc66>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2020-36326>
- advisory: <https://github.com/PHPMailer/PHPMailer/releases/tag/v6.4.1>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-1pdn-z57v-5nzg`
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2020-36326>
- issue precedente da cui nasce ( reintroduzione ): CVE-2018-19296

effetti
=======
Un file attaccato alla mail puo' essere eseguito come codice tramite il supporto `phar://` di PHP ( deserializzazione di metadati phar ), con esecuzione di codice sul server.

come si sfrutta
===============
PHPMailer 6.1.8 ha reintrodotto per errore la possibilita' di passare a `addAttachment()` un percorso che sembra un URL ( `phar://...` ). Serve che l'attaccante controlli il percorso dell'allegato, e che riesca a mettere sul server un file phar.

esposizione del framework
=========================
`mailSend()` ( `_src/_lib/_mail.tools.php`, riga dell'allegato ) chiama `AddAttachment()` solo dopo `fullPath()`, `file_exists()` e `is_readable()` sul percorso ricevuto in `$attach`. Il percorso arriva dal codice chiamante ( macro, job di invio, coda ), non da un campo libero di utenti anonimi. Il lock attuale ha la 6.12.0, che e' corretta.

estensione sui deploy
=====================
Colpiti i deploy con phpmailer fra la 6.1.8 e la 6.4.0: 8 deploy legacy. Sono i meno recenti: per loro l'aggiornamento di phpmailer e' l'intervento.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione ( 6.4.1, con rifiuto di percorsi che sembrano URL ) e' contenuta in tutte le versioni ammesse dal `composer.json`. Sui deploy legacy si aggiorna phpmailer; i percorsi degli allegati non vanno mai costruiti da input di utenti.

storia
======
- 2026-12-15: prima valutazione; non esposto: il lock attuale ha phpmailer 6.12.0 e gli allegati di `mailSend()` sono percorsi decisi dal codice, non da utenti anonimi; restano i deploy con versioni 6.1.8-6.4.0
