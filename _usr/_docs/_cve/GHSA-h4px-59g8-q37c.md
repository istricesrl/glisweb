# GHSA-h4px-59g8-q37c — commonmark: `max_delimiters_per_line` sottoconta le sequenze lunghe di delimitatori

| | |
|---|---|
| componente | `league/commonmark` ( Composer ) |
| gravita' | bassa, CVSS 3.1 3.7 |
| versioni affette | dalla 2.6.0 a prima della 2.10.8 |
| versioni corrette | 2.10.8 |
| pubblicata | 2026-11-24 |
| valutata | 2026-12-15 |
| esito | non esposto: la 1.6.7 installata non e' colpita, e commonmark converte solo la documentazione |

riferimenti ufficiali
=====================
- advisory di commonmark: <https://github.com/thephpleague/commonmark/security/advisories/GHSA-h4px-59g8-q37c>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-h4px-59g8-q37c>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-m1cp-gj4q-vmzp`

effetti
=======
Il limite `max_delimiters_per_line`, pensato contro il denial of service, conta una sequenza lunga di delimitatori come uno solo, e quindi non ferma l'input che dovrebbe fermare. Precondizione: versione 2.6 o successiva e markdown scritto da altri.

come si sfrutta
===============
Il contatore del limite incrementa una volta per sequenza invece che una per carattere.

esposizione del framework
=========================
La serie 1.x non ha l'opzione, e la versione installata ( 1.6.7 ) e' fuori dall'intervallo. In piu' commonmark converte solo i sorgenti della documentazione, da riga di comando.

estensione sui deploy
=====================
Tutti i deploy che hanno commonmark sono alla 1.6.7, l'ultima della serie 1.x: e' quella che si installa su PHP 7.3. La 2.10 arriva col passaggio a PHP 8; i deploy legacy non hanno la libreria.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la versione installata non e' colpita.

storia
======
- 2026-12-15: prima valutazione; non esposto: la 1.6.7 installata non e' colpita, e commonmark converte solo la documentazione
