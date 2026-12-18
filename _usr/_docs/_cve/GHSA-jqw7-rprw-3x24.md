# GHSA-jqw7-rprw-3x24 — phpmailer: backslash nel nome dell'allegato non protetto ( correzione incompleta di CVE-2020-13625 )

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | media, CVSS 3.1 5.3 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:L/A:N` ) |
| versioni affette | prima della 7.4.0 |
| versioni corrette | 7.4.0 |
| pubblicata | 2026-12-04 |
| valutata | 2026-12-15 |
| esito | non esposto in pratica: il nome dell'allegato e' il nome del file sul disco, scelto dal framework |

riferimenti ufficiali
=====================
- advisory di phpmailer: <https://github.com/PHPMailer/PHPMailer/security/advisories/GHSA-jqw7-rprw-3x24>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-jqw7-rprw-3x24>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-2r9k-94qj-6kdr`

effetti
=======
Un nome di allegato che contiene un backslash puo' chiudere la stringa quotata e aggiungere un secondo parametro `filename`, cosi' il client di posta mostra un nome e un'estensione diversi da quelli veri. Precondizione: il nome dell'allegato arriva dall'esterno.

come si sfrutta
===============
`quotedString()` protegge le virgolette ma non il backslash che le precede: `a\"` diventa una virgoletta chiusa seguita da testo libero. E' il caso lasciato aperto dalla correzione di CVE-2020-13625.

esposizione del framework
=========================
Il framework allega con `AddAttachment( $file, basename( $file ) )` ( `_src/_lib/_mail.tools.php` ): il nome e' il basename del percorso sul disco. Gli allegati sono file generati dal framework ( stampe, export ) o caricati nel back-office da utenti autenticati; un nome con backslash e virgolette dovrebbe arrivarci da uno di quei caricamenti, e l'effetto si limita al nome mostrato al destinatario.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' una versione corretta ( 7.5.0 ). Restano su versioni colpite i repository di sviluppo, fermi alla 6.12.0 per un `composer.lock` non aggiornato ( la 7.x gira anche su PHP 7.3 ), e i deploy legacy non ancora migrati.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione arriva con PHPMailer 7.4.0, gia' nei deploy aggiornati; dove resta la 6.x il rischio residuo e' accettato.

storia
======
- 2026-12-15: prima valutazione; non esposto in pratica: il nome dell'allegato e' il nome del file sul disco, scelto dal framework
