# GHSA-m63c-qqvj-57cp — phpmailer: header in piu' iniettati con un a capo nella priorita' ( Priority )

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | media, CVSS 4.0 6.3 ( `AV:N/AC:H/AT:P/PR:N/UI:N/VC:N/VI:L/VA:N/SC:N/SI:N/SA:N` ) |
| versioni affette | prima della 7.4.0 |
| versioni corrette | 7.4.0 |
| pubblicata | 2026-12-04 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non imposta mai `Priority` |

riferimenti ufficiali
=====================
- advisory di phpmailer: <https://github.com/PHPMailer/PHPMailer/security/advisories/GHSA-m63c-qqvj-57cp>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-m63c-qqvj-57cp>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-b33s-bn63-h4tb`

effetti
=======
Un valore di `Priority` che contiene CR/LF aggiunge al messaggio header arbitrari scelti da chi controlla quel valore. Precondizione: l'applicazione mette in `Priority` un dato che arriva dall'esterno.

come si sfrutta
===============
PHPMailer scrive `X-Priority` concatenando il valore della proprieta' senza controllarlo: un a capo dentro il valore chiude l'header e ne apre un altro. Chi non assegna `Priority`, o le assegna una costante, non e' affetto.

esposizione del framework
=========================
Il framework manda la posta da `mailSend()` ( `_src/_lib/_mail.tools.php` ) e dai due task della coda ( `_src/_api/_task/_mail.queue.send.php`, `_mod/_MA000.mail/_src/_api/_task/_mail.queue.send.php` ): **nessuno assegna `Priority`**, che resta al default ( nessun header `X-Priority` ).

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' una versione corretta ( 7.5.0 ). Restano su versioni colpite i repository di sviluppo, fermi alla 6.12.0 per un `composer.lock` non aggiornato ( la 7.x gira anche su PHP 7.3 ), e i deploy legacy non ancora migrati.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la proprieta' vulnerabile non e' usata.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non imposta mai `Priority`
