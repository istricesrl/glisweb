# GHSA-52m2-vc4m-jj33 — twig/twig: Possibility to load a template outside a configured directory when using the filesystem loader

| | |
|---|---|
| componente | `twig/twig` ( Composer ) |
| gravita' | alta, CVSS 3.1 7.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` ) |
| versioni affette | fino alla 1.44.6; 2.0.0-2.15.2; 3.0.0-3.4.2 |
| versioni corrette | 1.44.7, 2.15.3, 3.4.3 |
| pubblicata | 2022-09-30 |
| valutata | 2026-12-15 |
| esito | non esposto sulla versione attuale del framework ( Twig 2.16.1 ), restano deploy legacy con Twig vecchio |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-52m2-vc4m-jj33>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2022-39261>
- advisory: <https://symfony.com/blog/twig-security-release-possibility-to-load-a-template-outside-a-configured-directory-when-using-the-filesystem-loader>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-n7sg-8f52-pqtf`
- advisory del progetto: <https://github.com/twigphp/Twig/security/advisories/GHSA-52m2-vc4m-jj33>

effetti
=======
Con `FilesystemLoader`, un nome di template del tipo `@namespace/../file` esce dalla directory dei template e fa leggere un file fuori dal percorso previsto ( lettura di file del server ).

come si sfrutta
===============
Serve che il nome del template caricato derivi da input dell'utente senza validazione, e che usi un namespace Twig.

esposizione del framework
=========================
Il `composer.lock` attuale ha Twig v2.16.1, oltre la 2.15.3: la falla e' corretta. Nel codice letto, `_src/_api/_pages.php` carica i template dal percorso del template della pagina ( `FilesystemLoader` su `DIR_BASE . $ct['page']['template']['path']` ) e non dal nome fornito dall'utente.

estensione sui deploy
=====================
Restano su versioni colpite 12 deploy ( dato della bozza del 2026-12-15 ), legacy con Twig 1.x o 2.x vecchia. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la correzione e' gia' nel lock. I deploy legacy la prendono con `composer update twig/twig`.

storia
======
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( Twig 2.16.1 ), restano deploy legacy con Twig vecchio ( altre chiavi: CVE-2022-39261, PKSA-n7sg-8f52-pqtf )
