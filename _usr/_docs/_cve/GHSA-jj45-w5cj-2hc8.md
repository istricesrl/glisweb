# GHSA-jj45-w5cj-2hc8 — commonmark: espressioni regolari inefficienti, denial of service

| | |
|---|---|
| componente | `league/commonmark` ( Composer ) |
| gravita' | media, CVSS 3.1 5.3 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:L` ) |
| versioni affette | fino alla 2.10.8 |
| versioni corrette | 2.10.9 |
| pubblicata | 2026-11-25 |
| valutata | 2026-12-15 |
| esito | non esposto: commonmark converte solo la documentazione, da riga di comando |

riferimenti ufficiali
=====================
- advisory di commonmark: <https://github.com/thephpleague/commonmark/security/advisories/GHSA-jj45-w5cj-2hc8>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-jj45-w5cj-2hc8>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-2bmm-q557-5vc9`

effetti
=======
Un documento markdown costruito ad arte tiene occupato il processo PHP per un tempo che cresce molto piu' che linearmente con la sua lunghezza; con PCRE JIT acceso servono comunque paragrafi di centinaia di KB. Solo disponibilita'. Precondizione: l'applicazione converte markdown scritto da altri.

come si sfrutta
===============
Alcune espressioni regolari del parser ( fra cui quelle degli autolink ) vanno in backtracking su input costruiti ad arte. Con PCRE JIT spento il costo cresce molto piu' in fretta.

esposizione del framework
=========================
La 1.6.7 installata e' nell'intervallo. Il framework pero' usa commonmark in un punto solo, `docsMarkdown2Html()` ( `_src/_lib/_docs.tools.php` ), chiamata da `_src/_cli/_docs.build.php` per generare i manuali da riga di comando: **nessuna richiesta HTTP converte markdown**, e il markdown convertito e' quello versionato degli sviluppatori.

estensione sui deploy
=====================
Tutti i deploy che hanno commonmark sono alla 1.6.7, l'ultima della serie 1.x: e' quella che si installa su PHP 7.3. La 2.10 arriva col passaggio a PHP 8; i deploy legacy non hanno la libreria.

come ci siamo protetti
======================
**Nessuna modifica al framework**: commonmark non riceve input che non sia degli sviluppatori. La versione corretta arriva col passaggio a PHP 8 ( `"league/commonmark": "^1.6 || ^2.10"` ).

storia
======
- 2026-12-15: prima valutazione; non esposto: commonmark converte solo la documentazione, da riga di comando
