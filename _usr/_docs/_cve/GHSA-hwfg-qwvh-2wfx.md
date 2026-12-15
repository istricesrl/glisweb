# GHSA-hwfg-qwvh-2wfx — symfony/yaml: Exponential and Quadratic Parse Times in the YAML Parser Let a Single Document Hold a Process

| | |
|---|---|
| componente | `symfony/yaml` ( Composer ) |
| gravita' | alta ( CVSS non indicato dall'advisory ) |
| versioni affette | 5.4.0-5.4.55 e tutte le versioni precedenti; 6.4.0-6.4.49; 7.4.0-7.4.22; 8.1.0-8.1.10 |
| versioni corrette | 5.4.56, 6.4.50, 7.4.23, 8.1.11 |
| pubblicata | 2026-11-04 |
| valutata | 2026-12-15 |
| esito | esposto, rischio basso: il lock ha la 5.4.54, colpita, ma il framework parsa solo i `template.yaml` del deploy, scritti dagli sviluppatori |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-hwfg-qwvh-2wfx>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2026-123792>
- advisory: <https://github.com/symfony/symfony/security/advisories/GHSA-hwfg-qwvh-2wfx>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-nktx-f1n1-b4yd`

effetti
=======
Denial of service: documenti YAML piccoli, ma costruiti ad arte, fanno impiegare al parser tempi esponenziali o quadratici e tengono occupato il processo. L'advisory dice che e' colpito qualunque codice che parsi YAML non fidato. CVE indicato dall'advisory: CVE-2026-123792.

come si sfrutta
===============
Serve far parsare a Symfony YAML un documento ostile ( p.es. annidamenti o alias particolari ).

esposizione del framework
=========================
Il `composer.lock` attuale ha symfony/yaml v5.4.54, che e' colpito ( <5.4.56 ). Il framework usa `\Symfony\Component\Yaml\Parser` in tre macro di menu ( `_mod/_PA000.pagine/_src/_inc/_macro/_contenuti.pagine.form.menu.php`, `_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.categorie.prodotti.form.menu.php`, `_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.categorie.notizie.form.menu.php` ): ognuna fa `parse( file_get_contents( .../etc/template.yaml ) )`. Il percorso dipende da `$_REQUEST['pagine']['template']` ( utente del back-end ), ma il contenuto e' il `template.yaml` del deploy, scritto dagli sviluppatori: nessun utente lo carica. Gli altri file di configurazione ( `_src/_config.php`, `_src/_api/_pages.php` ) sono letti con `yaml_parse()` dell'estensione PECL, non con Symfony. Il framework non ha endpoint che parsino YAML ricevuto da utenti. Il percorso colpito e' quindi raggiunto solo con YAML fidato: il rischio e' basso. symfony/yaml arriva nel lock anche come dipendenza di Codeception ( `>=2.7 <6.0` ) e lo troviamo nei deploy anche se la libreria di test non gira nelle pagine.

estensione sui deploy
=====================
Sono colpiti 14 deploy ( dato della bozza del 2026-12-15 ), fra cui i deploy aggiornati ( 5.4.54 ) e quelli legacy ( versioni piu' vecchie ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: il YAML parsato e' fidato. La correzione e' la 5.4.56, che richiede PHP 7.2.5 o superiore e quindi gira su PHP 7.3: `composer update symfony/yaml` basta, ma Codeception limita symfony/yaml a `<6.0`, quindi la linea utile e' la 5.4. Va fatto al prossimo aggiornamento del `composer.lock`.

storia
======
- 2026-12-15: prima valutazione; esposto, rischio basso: il lock ha la 5.4.54, colpita, ma il framework parsa solo i `template.yaml` del deploy, scritti dagli sviluppatori ( altre chiavi: CVE-2026-123792, PKSA-nktx-f1n1-b4yd )
