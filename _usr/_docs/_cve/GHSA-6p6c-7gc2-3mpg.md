# GHSA-6p6c-7gc2-3mpg — phpmailer: header iniettati nel tipo MIME degli allegati

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | media, CVSS 3.1 5.4 ( `AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:L/A:N` ) |
| versioni affette | dalla 6.0.0 a prima della 7.4.0 |
| versioni corrette | 7.4.0 |
| pubblicata | 2026-12-04 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non passa mai il tipo MIME, che PHPMailer ricava dall'estensione |

riferimenti ufficiali
=====================
- advisory di phpmailer: <https://github.com/PHPMailer/PHPMailer/security/advisories/GHSA-6p6c-7gc2-3mpg>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-6p6c-7gc2-3mpg>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-bh9d-34gq-tsdz`

effetti
=======
Un valore di `$type` con CR/LF passato ad `addAttachment()` o `addStringAttachment()` aggiunge header nelle sotto-parti MIME del messaggio. Precondizione: il tipo dell'allegato arriva dall'esterno.

come si sfrutta
===============
Il parametro `$type` finisce nell'header `Content-Type` della parte MIME senza controlli: un a capo nel valore apre header nuovi. Chi non lo passa usa il tipo che PHPMailer ricava dal nome del file, che non e' affetto.

esposizione del framework
=========================
Il framework allega con `AddAttachment( $file, basename( $file ) )`, senza `$type`, sia in `mailSend()` sia nei task della coda.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' una versione corretta ( 7.5.0 ). Restano su versioni colpite i repository di sviluppo, fermi alla 6.12.0 per un `composer.lock` non aggiornato ( la 7.x gira anche su PHP 7.3 ), e i deploy legacy non ancora migrati.

come ci siamo protetti
======================
**Nessuna modifica al framework**: il parametro vulnerabile non e' usato.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non passa mai il tipo MIME, che PHPMailer ricava dall'estensione
