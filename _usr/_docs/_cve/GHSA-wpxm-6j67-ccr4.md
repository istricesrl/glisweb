# GHSA-wpxm-6j67-ccr4 — phpmailer: indirizzi iniettati in modalita' SMTPUTF8

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | media |
| versioni affette | dalla 6.10.0 a prima della 7.4.0 |
| versioni corrette | 7.4.0 |
| pubblicata | 2026-12-04 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non attiva SMTPUTF8 |

riferimenti ufficiali
=====================
- advisory di phpmailer: <https://github.com/PHPMailer/PHPMailer/security/advisories/GHSA-wpxm-6j67-ccr4>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-wpxm-6j67-ccr4>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-51px-gtvc-vk5w`

effetti
=======
Con SMTPUTF8 attivo, un indirizzo costruito ad arte puo' aggiungere destinatari: con i trasporti `mail`, `sendmail` e `qmail` quei destinatari ricevono davvero il messaggio, con `smtp` si falsano solo gli header. Precondizione: `UseSMTPUTF8` attivo e indirizzi che arrivano dall'esterno.

come si sfrutta
===============
In modalita' SMTPUTF8 il controllo sugli indirizzi e' piu' permissivo e un indirizzo che contiene separatori viene spezzato dopo la validazione in piu' indirizzi. Chi non attiva la modalita' non e' affetto.

esposizione del framework
=========================
Il framework non assegna mai `UseSMTPUTF8`, che resta spento, e manda sempre via `IsSMTP()`: il percorso vulnerabile non e' raggiunto.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' una versione corretta ( 7.5.0 ). Restano su versioni colpite i repository di sviluppo, fermi alla 6.12.0 per un `composer.lock` non aggiornato ( la 7.x gira anche su PHP 7.3 ), e i deploy legacy non ancora migrati.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la modalita' vulnerabile non e' attiva.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non attiva SMTPUTF8
