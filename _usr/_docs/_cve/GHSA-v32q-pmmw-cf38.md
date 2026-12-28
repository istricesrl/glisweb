# GHSA-v32q-pmmw-cf38 — predis: iniezione di comandi in cluster e replication ( `AbstractAggregateConnection::write()` )

| | |
|---|---|
| componente | `predis/predis` ( Composer ) |
| gravita' | critica, CVSS 3.1 9.8 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H` ) |
| versioni affette | fino alla 3.6.0 |
| versioni corrette | 3.6.1 |
| pubblicata | 2026-09-17 |
| valutata | 2026-12-15 |
| esito | non esposto: nessun deploy aggiornato e' in versione colpita, e il framework non usa connessioni aggregate |

riferimenti ufficiali
=====================
- advisory di predis: <https://github.com/predis/predis/security/advisories/GHSA-v32q-pmmw-cf38>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-v32q-pmmw-cf38>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-f9j7-4qg7-xnh7`

effetti
=======
Su connessioni cluster o replication, un valore che contiene `\r\n` viene rispezzato in piu' comandi Redis, quindi chi controlla un valore scritto in cache puo' eseguire comandi arbitrari sul server Redis. Precondizione: connessione aggregata ( cluster o replication ) e valori che arrivano dall'esterno.

come si sfrutta
===============
`AbstractAggregateConnection::write()` riparsa il buffer gia' serializzato spezzandolo sugli a capo per smistarlo ai nodi, e un a capo dentro un valore diventa un confine fra comandi. La connessione singola non passa da li'.

esposizione del framework
=========================
Il framework apre un `Predis\Client` su un server solo ( `_src/_config/_045.cache.php` ), senza cluster ne' replication: la classe vulnerabile non e' istanziata. Le versioni dei deploy aggiornati e dei repository di sviluppo ( 3.7.0, 3.8.1 ) sono fuori dall'intervallo; i deploy legacy ( 2.x ) ci sono dentro, ma con la stessa connessione singola.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' la 3.8.1. I repository di sviluppo sono alla 3.7.0, per un `composer.lock` non aggiornato ( la 3.8.1 gira anche su PHP 7.3 ), e i deploy legacy alla 2.x.

come ci siamo protetti
======================
**Nessuna modifica al framework**: il percorso vulnerabile non e' usato, e le versioni correnti sono gia' corrette.

storia
======
- 2026-12-15: prima valutazione; non esposto: nessun deploy aggiornato e' in versione colpita, e il framework non usa connessioni aggregate
