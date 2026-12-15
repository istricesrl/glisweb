# GHSA-48ww-9fvv-776g — phpmailer: risposte iniettate prima di STARTTLS lette come cifrate

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | bassa, CVSS 3.1 3.7 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:N/I:L/A:N` ) |
| versioni affette | fino alla 7.3.0 |
| versioni corrette | 7.4.0 |
| pubblicata | 2026-12-04 |
| valutata | 2026-12-15 |
| esito | esposto, rischio basso: il framework usa STARTTLS, ma serve un attaccante sulla rete fra il server e il relay SMTP |

riferimenti ufficiali
=====================
- advisory di phpmailer: <https://github.com/PHPMailer/PHPMailer/security/advisories/GHSA-48ww-9fvv-776g>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-48ww-9fvv-776g>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-21th-zvqq-b2bv`

effetti
=======
Un attaccante in mezzo fra il server e il relay SMTP puo' far leggere a PHPMailer, come risposte della sessione cifrata, righe che ha mandato in chiaro prima dell'avvio di TLS. Puo' cosi' falsare l'esito di qualche comando SMTP, ma non leggere ne' modificare il contenuto cifrato.

come si sfrutta
===============
Dopo `STARTTLS` PHPMailer non svuota il buffer di ricezione: quello che l'attaccante ha accodato prima della negoziazione resta li' e viene letto dopo come se arrivasse dal canale cifrato ( lo schema dei bug STARTTLS command injection ). Serve la posizione di man in the middle sulla connessione SMTP.

esposizione del framework
=========================
`mailSend()` ( `_src/_lib/_mail.tools.php` ) usa `IsSMTP()` e, con `SMTPSecure` a `tls`, passa da STARTTLS: il percorso e' in uso. La connessione pero' va dal server al relay configurato, e nessun input degli utenti la raggiunge: per sfruttarla bisogna gia' stare sulla rete in mezzo.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' una versione corretta ( 7.5.0 ). Restano su versioni colpite i repository di sviluppo, fermi alla 6.12.0 per un `composer.lock` non aggiornato ( la 7.x gira anche su PHP 7.3 ), e i deploy legacy non ancora migrati.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione arriva con PHPMailer 7.4.0, che il `composer.json` ammette ( `6.* || 7.*` ) e che i deploy aggiornati hanno gia'. Dove resta la 6.x il rischio e' accettato finche' non si aggiorna il `composer.lock`; dove il relay lo consente, `ssl` ( TLS implicito sulla 465 ) non e' affetto.

storia
======
- 2026-12-15: prima valutazione; esposto, rischio basso: il framework usa STARTTLS, ma serve un attaccante sulla rete fra il server e il relay SMTP
