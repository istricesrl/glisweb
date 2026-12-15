# GHSA-8q9g-2c37-97xp — commonmark: backtracking eccessivo nelle liste di attributi ( Attributes )

| | |
|---|---|
| componente | `league/commonmark` ( Composer ) |
| gravita' | media, CVSS 3.1 5.3 |
| versioni affette | dalla 2.0.0 a prima della 2.10.8 |
| versioni corrette | 2.10.8 |
| pubblicata | 2026-11-24 |
| valutata | 2026-12-15 |
| esito | non esposto: la 1.6.7 installata non e' colpita, e l'estensione Attributes non e' registrata |

riferimenti ufficiali
=====================
- advisory di commonmark: <https://github.com/thephpleague/commonmark/security/advisories/GHSA-8q9g-2c37-97xp>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-8q9g-2c37-97xp>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-r8hh-2rbv-9n38`

effetti
=======
Una lista di attributi costruita ad arte tiene occupato il processo PHP in backtracking. Solo disponibilita'. Precondizione: `AttributesExtension` registrata e markdown scritto da altri.

come si sfrutta
===============
L'espressione regolare che legge le liste di attributi `{ ... }` dell'estensione va in backtracking su input costruiti ad arte.

esposizione del framework
=========================
La versione installata ( 1.6.7 ) e' fuori dall'intervallo, il convertitore e' `GithubFlavoredMarkdownConverter` senza estensioni aggiunte, e converte solo i sorgenti della documentazione, da riga di comando.

estensione sui deploy
=====================
Tutti i deploy che hanno commonmark sono alla 1.6.7, l'ultima della serie 1.x: e' quella che si installa su PHP 7.3. La 2.10 arriva col passaggio a PHP 8; i deploy legacy non hanno la libreria.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la versione installata non e' colpita e l'estensione non e' usata.

storia
======
- 2026-12-15: prima valutazione; non esposto: la 1.6.7 installata non e' colpita, e l'estensione Attributes non e' registrata
