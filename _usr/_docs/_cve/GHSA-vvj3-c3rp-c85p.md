# GHSA-vvj3-c3rp-c85p — phpunit/phpunit: Unsafe Deserialization in PHPT Code Coverage Handling

| | |
|---|---|
| componente | `phpunit/phpunit` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.8 ( `AV:L/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H` ) |
| versioni affette | fino alla 8.5.51; 9.0.0-9.6.32; 10.x fino alla 10.5.61; 11.x fino alla 11.5.49; 12.x fino alla 12.5.7 |
| versioni corrette | 8.5.52; 9.6.33; 10.5.62; 11.5.50; 12.5.8 |
| pubblicata | 2026-01-27 |
| valutata | 2026-12-15 |
| esito | non esposto: phpunit e' una dipendenza di test non caricata dalle pagine, il lock attuale ha la 9.6.38 ( corretta ), e servono accesso locale e test PHPT con coverage |


riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-vvj3-c3rp-c85p>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-24765>
- advisory: <https://github.com/sebastianbergmann/phpunit/security/advisories/GHSA-vvj3-c3rp-c85p>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-z3gr-8qht-p93v`
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-24765>

effetti
=======
Esecuzione di codice arbitrario con i privilegi di chi lancia i test.

come si sfrutta
===============
Il runner dei test PHPT, in `cleanupForCoverage()`, deserializza senza restrizioni un file `.coverage`: se un attaccante riesce a mettere un file `.coverage` malevolo accanto ai test prima dell'esecuzione con coverage attivo, il suo oggetto serializzato esegue codice nel `__wakeup()`. Serve poter scrivere file nel progetto ( shell, o una pull request non rivista lanciata in CI ).

esposizione del framework
=========================
PHPUnit arriva con Codeception ( `require` del `composer.json` ), viene usato solo da `_src/_sh/_codeception.run.sh` e non e' caricato dal bootstrap. Il lock attuale ha la 9.6.38, corretta ( >= 9.6.33 ). Il framework non usa test PHPT.

estensione sui deploy
=====================
Colpiti 13 deploy con phpunit < 9.6.33 ( o linee 10-12 non aggiornate ): in produzione non gira, il rischio e' solo dove si lanciano i test con coverage e si accettano file di terzi.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la versione del lock e' corretta. Sui deploy colpiti `composer update` ( phpunit 9.6.33+ gira anche su PHP 7.3 ). Regola operativa: non lanciare i test con coverage su codice di terzi non rivisto.

storia
======
- 2026-12-15: prima valutazione; non esposto: phpunit e' una dipendenza di test non caricata dalle pagine, il lock attuale ha la 9.6.38 ( corretta ), e servono accesso locale e test PHPT con coverage
