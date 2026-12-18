# GHSA-77mr-wc79-m8j3 — phpmailer/phpmailer: Untrusted code may be run from an overridden address validator

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | alta, CVSS 3.1 8.1 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:H/I:H/A:H` ); l'advisory stesso la dice di impatto basso |
| versioni affette | fino alla 6.4.x ( `<6.5.0` ) |
| versioni corrette | 6.5.0 |
| pubblicata | 2021-06-16 |
| valutata | 2026-12-15 |
| esito | non esposto: il lock attuale ha phpmailer 6.12.0 e il framework non ridefinisce il validatore degli indirizzi; restano i deploy con versioni < 6.5.0 |


riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-77mr-wc79-m8j3>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2021-3603>
- advisory: <https://github.com/PHPMailer/PHPMailer/releases/tag/v6.5.0>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-m8by-bb7v-7qt5`
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2021-3603>
- release con la correzione: <https://github.com/PHPMailer/PHPMailer/releases/tag/v6.5.0>

effetti
=======
Se un attaccante riesce gia' a definire nell'applicazione una funzione globale chiamata `php`, PHPMailer la chiama al posto del validatore predefinito ogni volta che valida un indirizzo ( `validateAddress()` ). Esegue cosi' codice suo, ma per farlo deve gia' poter iniettare codice: l'advisory parla di impatto basso, e di semplice "percorso di innesco".

come si sfrutta
===============
Serve un'altra vulnerabilita' che permetta di dichiarare una funzione PHP di nome `php`. In configurazione predefinita ( nessuno schema di validazione indicato ) PHPMailer usava la stringa `php` come nome di callable, e se esisteva una funzione con quel nome la eseguiva.

esposizione del framework
=========================
`mailSend()` ( `_src/_lib/_mail.tools.php` ) crea `PHPMailer\PHPMailer\PHPMailer` e non imposta `PHPMailer::$validator`. Nel `composer.lock` di glisweb c'e' la 6.12.0, quindi la correzione c'e' gia'. Nessun input di utenti raggiunge la definizione di funzioni: il percorso colpito non e' sfruttabile senza un'esecuzione di codice precedente.

estensione sui deploy
=====================
Colpiti i deploy ancora su phpmailer < 6.5.0: 12 deploy legacy non ancora migrati. I deploy aggiornati del framework hanno una versione corretta.

come ci siamo protetti
======================
**Nessuna modifica al framework**: il `composer.json` ammette `6.* || 7.*` e le versioni in uso gia' contengono la correzione. Sui deploy legacy la soluzione e' l'aggiornamento di phpmailer ( la 6.x corretta gira anche su PHP 7.3 ); nel frattempo il rischio e' basso perche' presuppone gia' un'iniezione di codice.

storia
======
- 2026-12-15: prima valutazione; non esposto: il lock attuale ha phpmailer 6.12.0 e il framework non ridefinisce il validatore degli indirizzi; restano i deploy con versioni < 6.5.0
