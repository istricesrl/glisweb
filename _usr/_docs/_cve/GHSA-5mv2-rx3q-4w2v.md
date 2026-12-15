# GHSA-5mv2-rx3q-4w2v — twig/twig: Disallow non closures in the sort filter

| | |
|---|---|
| componente | `twig/twig` ( Composer ) |
| gravita' | alta, CVSS 3.1 8.8 |
| versioni affette | 2.0.0-2.14.10; 3.0.0-3.3.7 |
| versioni corrette | 2.14.11, 3.3.8 |
| pubblicata | 2022-02-10 |
| valutata | 2026-12-15 |
| esito | non esposto sulla versione attuale del framework ( Twig 2.16.1 ), restano deploy legacy con Twig vecchio |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-5mv2-rx3q-4w2v>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2022-23614>
- advisory: <https://symfony.com/blog/twig-security-release-disallow-non-closures-in-the-sort-filter>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-8kk8-h2xr-h5nx`
- advisory del progetto: <https://github.com/twigphp/Twig/security/advisories/GHSA-5mv2-rx3q-4w2v>

effetti
=======
Bypass della sandbox: il filtro `sort` accetta un callback non `Closure` ( p.es. il nome di una funzione PHP ) anche in sandbox, e lo esegue.

come si sfrutta
===============
Serve che la sandbox sia attiva e che l'attaccante scriva un template eseguito in sandbox.

esposizione del framework
=========================
Il `composer.lock` attuale ha Twig v2.16.1, oltre la 2.14.11. Il framework comunque non usa la sandbox ( nessuna `SandboxExtension` nel codice ).

estensione sui deploy
=====================
Restano su versioni colpite 12 deploy ( dato della bozza del 2026-12-15 ), legacy con Twig vecchio. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione e' gia' nel lock. I deploy legacy la prendono con `composer update twig/twig`.

storia
======
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( Twig 2.16.1 ), restano deploy legacy con Twig vecchio ( altre chiavi: CVE-2022-23614, PKSA-8kk8-h2xr-h5nx )
