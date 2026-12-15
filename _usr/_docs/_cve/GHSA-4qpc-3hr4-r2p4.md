# GHSA-4qpc-3hr4-r2p4 — symfony/yaml: CVE-2026-45304: YAML Parser Exponential Memory Allocation via Recursive Collection-Alias Expansion ("Billion Laughs")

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
- GitHub Advisory Database: <https://github.com/advisories/GHSA-4qpc-3hr4-r2p4>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-45304>
- advisory: <https://symfony.com/cve-2026-45304>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-v5yj-8nmz-sk2q`
- advisory del progetto: <https://github.com/symfony/symfony/security/advisories/GHSA-4qpc-3hr4-r2p4>

effetti
=======
Billion Laughs: con alias YAML su collezioni annidate il parser espande dati in modo esponenziale ed esaurisce la memoria. La correzione mette un limite di 128 espansioni e il flag `PARSE_EXCEPTION_ON_ALIAS`. CVE indicato dall'advisory: CVE-2026-45304.

come si sfrutta
===============
Serve far parsare a Symfony YAML un documento con alias a catena.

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
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( yaml 5.4.54 ), restano deploy vecchi ( altre chiavi: CVE-2026-45304, PKSA-v5yj-8nmz-sk2q )
