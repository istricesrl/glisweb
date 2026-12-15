# GHSA-2q52-x2ff-qgfr — twig/twig: Possible sandbox bypass when using a source policy

| | |
|---|---|
| componente | `twig/twig` ( Composer ) |
| gravita' | alta, CVSS 3.1 8.8 ( `AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H` ) |
| versioni affette | 2.16.0-2.16.1 ( tutta la 2.16 ); 3.9.0-3.25.x |
| versioni corrette | 3.26.0; sulla 2.x non c'e' una versione corretta ( la 2.16.1 e' l'ultima 2.x ) |
| pubblicata | 2026-06-05 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non usa la sandbox ( ne' `SourcePolicyInterface` ), ma la 2.16.1 del lock e' colpita e sulla 2.x non c'e' correzione |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-2q52-x2ff-qgfr>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-24425>
- advisory: <https://symfony.com/cve-2026-24425>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-gw7n-z4yx-7xjt`
- advisory del progetto: <https://github.com/twigphp/Twig/security/advisories/GHSA-2q52-x2ff-qgfr>

effetti
=======
Bypass della sandbox di Twig: un template eseguito in sandbox puo' passare a `sort`, `filter`, `map` e `reduce` un callback che non e' una `Closure` ( p.es. una stringa col nome di una funzione PHP ) e farlo eseguire, uscendo dai limiti della policy.

come si sfrutta
===============
Serve che la sandbox sia attivata tramite `SourcePolicyInterface` ( policy per sorgente ) e che l'attaccante possa scrivere un template che finisce in quella sandbox.

esposizione del framework
=========================
Il framework non usa la sandbox di Twig: nel codice non ci sono `SandboxExtension`, `SandboxSecurityPolicy` ne' `SourcePolicyInterface` ( le occorrenze di "sandbox" sono gli URL dei servizi di pagamento di prova ). `_src/_api/_pages.php` crea `\Twig\Environment` con `FilesystemLoader` e aggiunge solo `StringLoaderExtension` e `DebugExtension`. Senza sandbox il bypass non toglie nessun limite che il framework abbia messo. Resta un rischio di fondo del progetto, indipendente da queste schede: nei template legacy ( `_src/_templates/` ) il contenuto delle pagine, scritto dal back-office e salvato nel database, passa da `template_from_string()` e quindi e' compilato come Twig senza sandbox. Lo scrivono solo utenti autenticati del back-office, ma un Twig di quel tipo equivale a eseguire codice.

estensione sui deploy
=====================
Il `composer.lock` attuale ha Twig v2.16.1, che rientra nell'intervallo; la correzione e' solo nella 3.26.0, che richiede PHP 8.1. Sono colpiti 15 deploy ( dato della bozza del 2026-12-15 ): tutti quelli che hanno la 2.16 o una 3.x < 3.26. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: non e' necessaria perche' la sandbox non e' in uso. Il `composer.json` ammette `^2.16 || ^3.31.1`: i deploy su PHP 8.1 o superiore possono passare alla 3.x con `composer update twig/twig`; sui deploy PHP 7.3 la 2.x resta senza correzione, e se un giorno si adottasse la sandbox bisognerebbe prima passare alla 3.26+.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non usa la sandbox ( ne' `SourcePolicyInterface` ), ma la 2.16.1 del lock e' colpita e sulla 2.x non c'e' correzione ( altre chiavi: CVE-2026-24425, PKSA-gw7n-z4yx-7xjt )
