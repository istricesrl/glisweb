# GHSA-c2p3-7m5p-cv8x — symfony/yaml: CVE-2026-45133: YAML Parser Stack Exhaustion via Unbounded Recursion in Nested Blocks, Sequences, and Mappings

| | |
|---|---|
| componente | `symfony/yaml` ( Composer ) |
| gravita' | bassa ( CVSS non indicato dall'advisory ) |
| versioni affette | 5.4.0-5.4.51 e tutte le versioni precedenti; 6.4.0-6.4.39; 7.4.0-7.4.11; 8.0.0-8.0.11 |
| versioni corrette | 5.4.52, 6.4.40, 7.4.12, 8.0.12 |
| pubblicata | 2026-05-27 |
| valutata | 2026-12-15 |
| esito | non esposto sulla versione attuale del framework ( yaml 5.4.54 ), restano deploy vecchi |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-c2p3-7m5p-cv8x>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-45133>
- advisory: <https://symfony.com/cve-2026-45133>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-b14r-zh1d-vdrc`
- advisory del progetto: <https://github.com/symfony/symfony/security/advisories/GHSA-c2p3-7m5p-cv8x>

effetti
=======
Stack exhaustion: blocchi, sequenze e mappe molto annidati causano ricorsione illimitata e fermano il processo. La correzione impone un limite di 128 livelli di default. CVE indicato dall'advisory: CVE-2026-45133.

come si sfrutta
===============
Serve far parsare a Symfony YAML un documento con annidamento profondo di blocchi.

esposizione del framework
=========================
Il `composer.lock` attuale ha symfony/yaml v5.4.54, che e' gia' corretto ( 5.4.54 >= 5.4.52 ). Il framework usa `\Symfony\Component\Yaml\Parser` in tre macro di menu ( `_mod/_PA000.pagine/_src/_inc/_macro/_contenuti.pagine.form.menu.php`, `_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.categorie.prodotti.form.menu.php`, `_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.categorie.notizie.form.menu.php` ): ognuna fa `parse( file_get_contents( .../etc/template.yaml ) )`. Il percorso dipende da `$_REQUEST['pagine']['template']` ( utente del back-end ), ma il contenuto e' il `template.yaml` del deploy, scritto dagli sviluppatori: nessun utente lo carica. Gli altri file di configurazione ( `_src/_config.php`, `_src/_api/_pages.php` ) sono letti con `yaml_parse()` dell'estensione PECL, non con Symfony. Il framework non ha endpoint che parsino YAML ricevuto da utenti.

estensione sui deploy
=====================
Restano su versioni colpite 11 deploy ( dato della bozza del 2026-12-15 ), legacy con symfony/yaml vecchio o aggiornati fermi a una 5.4 precedente. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la 5.4.54 del lock contiene gia' la correzione ( 5.4.52 o successive ). I deploy colpiti si aggiornano con `composer update symfony/yaml` ( la 5.4 gira su PHP 7.3 ).

storia
======
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( yaml 5.4.54 ), restano deploy vecchi ( altre chiavi: CVE-2026-45133, PKSA-b14r-zh1d-vdrc )
