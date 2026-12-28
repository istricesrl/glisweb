# GHSA-f65j-m4c2-f5wp — twig/twig: CVE-2026-156286: Macros, and blocks defined in macros, ignore the strategy of an enclosing autoescape tag

| | |
|---|---|
| componente | `twig/twig` ( Composer ) |
| gravita' | low |
| versioni affette | `>=1.0.0,<2.0.0\|>=2.0.0,<3.0.0\|>=3.0.0,<3.32.1` |
| versioni corrette | 3.32.1 ( richiede PHP 8.1; nessuna correzione sui rami 1.x e 2.x ) |
| pubblicata | 2026-12-21 |
| valutata | 2026-12-22 |
| esito | accettata, non esposto: nessun template usa `{% autoescape %}` attorno a macro; la correzione ( 3.32.1 ) vuole PHP 8.1 |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-f65j-m4c2-f5wp>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-156286>
- advisory: <https://symfony.com/cve-2026-156286>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-z3tt-2wwq-j9dq`

effetti
=======
Le macro, e i blocchi definiti dentro una macro, ignorano la strategia di un tag `{% autoescape %}` che le racchiude: l'output esce con l'escaping di default invece di quello chiesto.

come si sfrutta
===============
Serve un template che dentro `{% autoescape 'js' %}` ( o un'altra strategia ) chiami una macro con dati controllati dall'utente: XSS nel contesto sbagliato.

esposizione del framework
=========================
Il framework usa Twig per tutto il rendering, ma non registra la `SandboxExtension` e nessun template dello standard ( `_src/_twig/`, `_src/_tpl/`, `_mod/` ) ne' dei deploy controllati ( `src/`, `mod/` ) usa i tag `{% sandbox %}`, `{% autoescape %}` o `{% embed %}`: il difetto sta in codice che da noi non gira. I template li scrivono gli sviluppatori, e i frammenti valutati con `template_from_string()` ( titoli, javascript di pagina ) vengono dalle definizioni delle pagine, non da utenti anonimi: nessuno conta su una sandbox per contenerli.

La correzione esiste solo dalla 3.32.1, che richiede PHP 8.1: sui rami 1.x e 2.x non arrivera'. Il framework deve restare compatibile con PHP 7.3 ( `composer.json`: `twig/twig ^2.16 || ^3.31.1` ), quindi sui deploy con PHP 7.3 resta la 2.16.1.

estensione sui deploy
=====================
Al 2026-12-22, 27 deploy con versioni colpite. L'elenco per deploy, con le versioni, sta nel rapporto di
cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Accettata, nessuna modifica**: le funzioni colpite non sono usate. Sui deploy con PHP 8.1 o superiore `composer update twig/twig` porta gia' una 3.32.1 o successiva, permessa dal vincolo di `composer.json`; sugli altri si resta sulla 2.x finche' non passano a PHP 8. Un template che introducesse `sandbox`, `autoescape` o `embed` va rivalutato contro questa scheda.

storia
======
- 2026-12-22: bozza automatica di cve-composer.py ( altre chiavi: CVE-2026-156286, PKSA-z3tt-2wwq-j9dq ), da valutare
- 2026-12-22: prima valutazione; accettata, non esposto: nessun template usa `{% autoescape %}` attorno a macro; la correzione ( 3.32.1 ) vuole PHP 8.1
