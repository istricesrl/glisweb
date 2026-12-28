# GHSA-jr68-w5cp-4rp7 — phpmailer: domini IDN convertiti in punycode come ISO-8859-1

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | media |
| versioni affette | dalla 5.2.14 a prima della 7.4.0 |
| versioni corrette | 7.4.0 |
| pubblicata | 2026-12-04 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework imposta `CharSet` a UTF-8 prima di aggiungere i destinatari |

riferimenti ufficiali
=====================
- advisory di phpmailer: <https://github.com/PHPMailer/PHPMailer/security/advisories/GHSA-jr68-w5cp-4rp7>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-jr68-w5cp-4rp7>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-myn3-jcvj-22v7`

effetti
=======
Con `CharSet` lasciato al default `iso-8859-1`, un dominio internazionale scritto in UTF-8 viene convertito in punycode leggendone i byte come ISO-8859-1, e il messaggio parte verso un dominio diverso, registrabile da un terzo. Precondizione: `CharSet` al default e destinatari con domini IDN.

come si sfrutta
===============
La conversione in punycode usa la codifica dichiarata in `CharSet`: se non coincide con quella reale dell'indirizzo il dominio risultante e' un altro. Chi imposta `CharSet = 'UTF-8'` non e' affetto.

esposizione del framework
=========================
`mailSend()` ( `_src/_lib/_mail.tools.php` ) assegna `CharSet = 'UTF-8'` prima di `AddAddress()`, `AddCC()` e `AddBCC()`, e cosi' fanno i task della coda che la usano.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' una versione corretta ( 7.5.0 ). Restano su versioni colpite i repository di sviluppo, fermi alla 6.12.0 per un `composer.lock` non aggiornato ( la 7.x gira anche su PHP 7.3 ), e i deploy legacy non ancora migrati.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la codifica e' gia' quella giusta.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework imposta `CharSet` a UTF-8 prima di aggiungere i destinatari
