# GHSA-7q44-r25x-wm4q — phpmailer/phpmailer: RCE affecting Windows hosts via UNC paths to translation files

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | alta, CVSS 3.1 8.1 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:H/I:H/A:H` ) |
| versioni affette | solo la 6.4.1 ( `<6.5.0` secondo l'advisory, titolo riferito alla 6.4.1 ) |
| versioni corrette | 6.5.0 |
| pubblicata | 2021-06-16 |
| valutata | 2026-12-15 |
| esito | non esposto: il lock attuale ha phpmailer 6.12.0, il framework non chiama `setLanguage()` con input di utenti e il problema riguarda solo Windows |


riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-7q44-r25x-wm4q>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2021-34551>
- advisory: <https://github.com/PHPMailer/PHPMailer/releases/tag/v6.5.0>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-35kn-2ddp-d3p4`
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2021-34551>
- release con la correzione: <https://github.com/PHPMailer/PHPMailer/releases/tag/v6.5.0>

effetti
=======
Esecuzione di codice arbitrario con i privilegi del processo web/PHP, ma solo su server Windows.

come si sfrutta
===============
`setLanguage( $codice, $lang_path )` includeva i file di traduzione come codice PHP. Se `$lang_path` arriva da input non filtrato, si puo' passare un percorso UNC ( `\\host\share` ) verso un server remoto controllato dall'attaccante e far eseguire un suo script. Servono Windows, un `$lang_path` controllabile e la possibilita' di montare un percorso remoto.

esposizione del framework
=========================
`grep` su `_src/_lib/`, `_src/_api/`, `_src/_config/`, `_mod/`, `src/`: il framework non chiama `setLanguage()`, e `mailSend()` ( `_src/_lib/_mail.tools.php` ) non passa percorsi di lingua. I server del framework sono Linux/Debian, dove i percorsi UNC non esistono. Il lock attuale ha la 6.12.0.

estensione sui deploy
=====================
Colpiti i deploy ancora su phpmailer < 6.5.0: 12 deploy legacy; in pratica nessuno e' sfruttabile, per Linux e per l'assenza della chiamata.

come ci siamo protetti
======================
**Nessuna modifica al framework**. La 6.5.0 non tratta piu' i file di traduzione come codice PHP; le versioni correnti ammesse dal `composer.json` ( `6.* || 7.*` ) la includono. Sui deploy legacy si aggiorna phpmailer.

storia
======
- 2026-12-15: prima valutazione; non esposto: il lock attuale ha phpmailer 6.12.0, il framework non chiama `setLanguage()` con input di utenti e il problema riguarda solo Windows
