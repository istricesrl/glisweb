# GHSA-923g-j88x-j34q — twig/twig: Sandbox does not protect against resource exhaustion

| | |
|---|---|
| componente | `twig/twig` ( Composer ) |
| gravita' | media ( CVSS non indicato dall'advisory ) |
| versioni affette | tutta la 1.x e la 2.x; 3.0.0-3.25.x ( `<3.26.0` ) |
| versioni corrette | 3.26.0; sulla 2.x non c'e' una versione corretta |
| pubblicata | 2026-05-20 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non usa la sandbox; un template ostile potrebbe esaurire le risorse anche senza questo advisory |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-923g-j88x-j34q>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-46627>
- advisory: <https://symfony.com/cve-2026-46627>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-kvv6-36cr-fkzb`
- advisory del progetto: <https://github.com/twigphp/Twig/security/advisories/GHSA-923g-j88x-j34q>

effetti
=======
La sandbox di Twig non protegge dall'esaurimento di risorse: un template ostile eseguito in sandbox puo' consumare memoria o CPU fino a fermare il processo. L'advisory lo tratta come limite noto per progetto e raccomanda di limitare le risorse a livello di processo ( `memory_limit`, `max_execution_time` ).

come si sfrutta
===============
Serve poter scrivere un template eseguito dal framework ( p.es. un ciclo molto grande o una concatenazione che cresce ): la sandbox non lo ferma.

esposizione del framework
=========================
Il framework non usa la sandbox di Twig: nel codice non ci sono `SandboxExtension`, `SandboxSecurityPolicy` ne' `SourcePolicyInterface` ( le occorrenze di "sandbox" sono gli URL dei servizi di pagamento di prova ). `_src/_api/_pages.php` crea `\Twig\Environment` con `FilesystemLoader` e aggiunge solo `StringLoaderExtension` e `DebugExtension`. Poiche' non c'e' sandbox, l'esaurimento di risorse da template e' possibile in ogni caso a chi puo' scrivere un template Twig; l'advisory non aggiunge un percorso nuovo. Resta un rischio di fondo del progetto, indipendente da queste schede: nei template legacy ( `_src/_templates/` ) il contenuto delle pagine, scritto dal back-office e salvato nel database, passa da `template_from_string()` e quindi e' compilato come Twig senza sandbox. Lo scrivono solo utenti autenticati del back-office, ma un Twig di quel tipo equivale a eseguire codice. I limiti di processo di PHP ( `memory_limit`, `max_execution_time` ) sono quelli che l'advisory raccomanda e restano la difesa.

estensione sui deploy
=====================
Il `composer.lock` attuale ha Twig v2.16.1, colpito. Sono colpiti 27 deploy ( dato della bozza del 2026-12-15 ): qualunque Twig sotto la 3.26.0, quindi tutti. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione ( 3.26.0 ) non cambierebbe nulla senza sandbox. La difesa e' il limite di processo di PHP, comune a tutti i deploy.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non usa la sandbox; un template ostile potrebbe esaurire le risorse anche senza questo advisory ( altre chiavi: CVE-2026-46627, PKSA-kvv6-36cr-fkzb )
