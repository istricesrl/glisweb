# GHSA-9gpg-4h23-3w4q — predis: una transazione abortita in cluster lascia MULTI aperto

| | |
|---|---|
| componente | `predis/predis` ( Composer ) |
| gravita' | media, CVSS 3.1 4.8 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:L/I:L/A:N` ) |
| versioni affette | dalla 3.0.0-RC1 a prima della 3.7.0 |
| versioni corrette | 3.7.0 |
| pubblicata | 2026-10-08 |
| valutata | 2026-12-15 |
| esito | non esposto: nessun deploy e' in versione colpita, e il framework non usa il cluster |

riferimenti ufficiali
=====================
- advisory di predis: <https://github.com/predis/predis/security/advisories/GHSA-9gpg-4h23-3w4q>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-9gpg-4h23-3w4q>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-rsrk-k4fb-2km5`

effetti
=======
In modalita' cluster, una transazione abortita lascia `MULTI` aperto su un nodo, e i comandi successivi della stessa connessione finiscono nella transazione invece di essere eseguiti: letture e scritture si confondono. Precondizione: predis in modalita' cluster con transazioni.

come si sfrutta
===============
Nel percorso di abort della transazione su cluster manca il `DISCARD` sul nodo che ha gia' ricevuto `MULTI`. Chi usa un server singolo non e' affetto.

esposizione del framework
=========================
Il framework apre un `Predis\Client` su un server solo ( `_src/_config/_045.cache.php` ), senza cluster ne' transazioni. Le versioni installate sono la 3.7.0, la 3.8.1 e, nei deploy legacy, la 2.x: nessuna e' nell'intervallo.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' la 3.8.1. I repository di sviluppo sono alla 3.7.0, per un `composer.lock` non aggiornato ( la 3.8.1 gira anche su PHP 7.3 ), e i deploy legacy alla 2.x.

come ci siamo protetti
======================
**Nessuna modifica al framework**: nessuna versione installata e' colpita, e il percorso non e' usato.

storia
======
- 2026-12-15: prima valutazione; non esposto: nessun deploy e' in versione colpita, e il framework non usa il cluster
