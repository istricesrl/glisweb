# GHSA-8pm4-gwh7-hq8h — phpmailer: ReDoS in html2text()

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | media, CVSS 3.1 5.3 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:L` ) |
| versioni affette | prima della 7.4.0 |
| versioni corrette | 7.4.0 |
| pubblicata | 2026-12-04 |
| valutata | 2026-12-15 |
| esito | esposto, rischio basso: `MsgHTML()` e' in uso, ma l'HTML del corpo lo costruiscono i template, che fanno l'escape dei dati degli utenti |

riferimenti ufficiali
=====================
- advisory di phpmailer: <https://github.com/PHPMailer/PHPMailer/security/advisories/GHSA-8pm4-gwh7-hq8h>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-8pm4-gwh7-hq8h>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-6c61-wy13-fpmh`

effetti
=======
Un corpo HTML costruito ad arte tiene occupato il processo che manda la posta per un tempo che cresce molto piu' che linearmente con la sua lunghezza. Solo disponibilita', e solo del processo di invio. Precondizione: l'applicazione passa a `msgHTML()` HTML che contiene markup scritto dall'esterno.

come si sfrutta
===============
`html2text()`, chiamata da `msgHTML()` per generare il testo alternativo, toglie i blocchi `head`, `title`, `style` e `script` con un'espressione regolare che va in backtracking catastrofico su tag aperti e mai chiusi.

esposizione del framework
=========================
`mailSend()` ( `_src/_lib/_mail.tools.php` ) chiama `MsgHTML( $corpo )`, quindi `html2text()` gira su ogni messaggio. Il corpo nasce dai template Twig della posta, che fanno l'escape delle variabili: il markup dei tag lo scrive lo sviluppatore, e un dato di un form arriva come testo ( `&lt;head` ), non come tag. Resta esposto un template che stampi dati esterni con `raw`. L'invio gira nel task della coda, non nella richiesta dell'utente.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' una versione corretta ( 7.5.0 ). Restano su versioni colpite i repository di sviluppo, fermi alla 6.12.0 per un `composer.lock` non aggiornato ( la 7.x gira anche su PHP 7.3 ), e i deploy legacy non ancora migrati.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione arriva con PHPMailer 7.4.0, gia' nei deploy aggiornati, e nei template della posta i dati esterni non passano da `raw`. Nota a margine: `MsgHTML()` riscrive l'`AltBody` che `mailSend()` ha appena generato con `Html2Text`, che quindi oggi non serve.

storia
======
- 2026-12-15: prima valutazione; esposto, rischio basso: `MsgHTML()` e' in uso, ma l'HTML del corpo lo costruiscono i template, che fanno l'escape dei dati degli utenti
