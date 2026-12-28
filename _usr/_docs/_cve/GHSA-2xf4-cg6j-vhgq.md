# GHSA-2xf4-cg6j-vhgq — symfony/polyfill-intl-idn: CVE-2026-46644: symfony/polyfill-intl-idn accepts xn-- labels whose Punycode payload decodes to ASCII-only: insecure equivalence

| | |
|---|---|
| componente | `symfony/polyfill-intl-idn` ( Composer ) |
| gravita' | bassa ( CVSS non indicato dall'advisory ) |
| versioni affette | 1.17.1-1.38.0 ( `>=1.17.1 <1.38.1` ) |
| versioni corrette | 1.38.1 ( richiede PHP 7.2 o superiore ) |
| pubblicata | 2026-05-28 |
| valutata | 2026-12-15 |
| esito | non esposto: il pacchetto non e' nel lock del framework e il codice non converte domini da input di utenti |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-2xf4-cg6j-vhgq>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-46644>
- advisory: <https://symfony.com/cve-2026-46644>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-dwsq-ppd2-mb1x`
- advisory del progetto: <https://github.com/symfony/polyfill/security/advisories/GHSA-2xf4-cg6j-vhgq>

effetti
=======
`Idn::process()` accetta etichette `xn--` con un payload ASCII: la conversione IDN produce un dominio diverso da quello atteso. L'advisory indica come rischio il bypass di blacklist, il parsing incoerente e SSRF.

come si sfrutta
===============
Serve che un'applicazione converta con il polyfill un nome di dominio dato dall'utente e lo usi per un controllo ( blacklist, allowlist ) o per una richiesta di rete.

esposizione del framework
=========================
symfony/polyfill-intl-idn non e' nel `composer.lock` di glisweb ( 0 occorrenze ). Il codice del framework non chiama `idn_to_ascii()` ne' `idn_to_utf8()`; lo fanno PHPMailer ( `PHPMailer.php` ) e Guzzle, che usano l'estensione intl e passano dal polyfill solo se l'estensione manca. L'indirizzo di posta convertito e' quello configurato o inserito da utenti autenticati, e non decide nessun controllo di sicurezza.

estensione sui deploy
=====================
Restano su versioni colpite 7 deploy ( dato della bozza del 2026-12-15 ) che hanno il polyfill nel lock ( dipendenza transitiva ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: il pacchetto non e' una dipendenza diretta. Dove c'e', `composer update symfony/polyfill-intl-idn` porta alla 1.38.1.

storia
======
- 2026-12-15: prima valutazione; non esposto: il pacchetto non e' nel lock del framework e il codice non converte domini da input di utenti ( altre chiavi: CVE-2026-46644, PKSA-dwsq-ppd2-mb1x )
