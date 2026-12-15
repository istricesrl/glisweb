# GHSA-2v3c-qxhr-7vpv — symfony/yaml: CVE-2026-109413: Unbounded Recursion in the YAML Inline Lexer Lets a Single Document Crash the Process

| | |
|---|---|
| componente | `symfony/yaml` ( Composer ) |
| gravita' | alta ( CVSS non indicato dall'advisory ) |
| versioni affette | 5.4.0-5.4.53 e tutte le versioni precedenti; 6.4.0-6.4.44; 7.4.0-7.4.17; 8.1.0-8.1.5 |
| versioni corrette | 5.4.54, 6.4.45, 7.4.18, 8.1.6 |
| pubblicata | 2026-10-27 |
| valutata | 2026-12-15 |
| esito | non esposto sulla versione attuale del framework ( yaml 5.4.54 ), restano deploy vecchi |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-2v3c-qxhr-7vpv>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-109413>
- advisory: <https://symfony.com/cve-2026-109413>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-xz3r-9gp4-4m1z`
- advisory del progetto: <https://github.com/symfony/symfony/security/advisories/GHSA-2v3c-qxhr-7vpv>

effetti
=======
Ricorsione illimitata nel lexer di `Inline`: un documento con `[[[[...]]]]` molto annidato manda in errore il processo ( stack esaurito ) invece di sollevare un'eccezione. CVE indicato dall'advisory: CVE-2026-109413.

come si sfrutta
===============
Serve far parsare a Symfony YAML un flusso inline con annidamento molto profondo.

esposizione del framework
=========================
Il `composer.lock` attuale ha symfony/yaml v5.4.54, che e' gia' corretto ( 5.4.54 >= 5.4.54 ). Il framework usa `\Symfony\Component\Yaml\Parser` in tre macro di menu ( `_mod/_PA000.pagine/_src/_inc/_macro/_contenuti.pagine.form.menu.php`, `_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.categorie.prodotti.form.menu.php`, `_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.categorie.notizie.form.menu.php` ): ognuna fa `parse( file_get_contents( .../etc/template.yaml ) )`. Il percorso dipende da `$_REQUEST['pagine']['template']` ( utente del back-end ), ma il contenuto e' il `template.yaml` del deploy, scritto dagli sviluppatori: nessun utente lo carica. Gli altri file di configurazione ( `_src/_config.php`, `_src/_api/_pages.php` ) sono letti con `yaml_parse()` dell'estensione PECL, non con Symfony. Il framework non ha endpoint che parsino YAML ricevuto da utenti.

estensione sui deploy
=====================
Restano su versioni colpite 11 deploy ( dato della bozza del 2026-12-15 ), legacy con symfony/yaml vecchio o aggiornati fermi a una 5.4 precedente. L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la 5.4.54 del lock contiene gia' la correzione. I deploy colpiti si aggiornano con `composer update symfony/yaml` ( la 5.4 gira su PHP 7.3 ).

storia
======
- 2026-12-15: prima valutazione; non esposto sulla versione attuale del framework ( yaml 5.4.54 ), restano deploy vecchi ( altre chiavi: CVE-2026-109413, PKSA-xz3r-9gp4-4m1z )
