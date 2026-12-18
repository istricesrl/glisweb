# GHSA-wv76-v8xg-gx83 — predis: parsing quadratico dei set RESP3

| | |
|---|---|
| componente | `predis/predis` ( Composer ) |
| gravita' | bassa, CVSS 3.1 3.7 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:N/I:N/A:L` ) |
| versioni affette | dalla 3.0.0-alpha1 a prima della 3.8.1 |
| versioni corrette | 3.8.1 |
| pubblicata | 2026-12-14 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework usa il protocollo RESP2, il default |

riferimenti ufficiali
=====================
- advisory di predis: <https://github.com/predis/predis/security/advisories/GHSA-wv76-v8xg-gx83>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-wv76-v8xg-gx83>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-2579-w4mt-p2q2`

effetti
=======
Una risposta Redis che contiene un set RESP3 molto grande tiene occupato il processo PHP per un tempo quadratico nel numero degli elementi. Solo disponibilita'. Precondizione: client configurato con `protocol => 3`.

come si sfrutta
===============
Il parser RESP3 costruisce i set aggiungendo un elemento alla volta con un controllo di unicita' lineare. Il parser RESP2 non e' affetto.

esposizione del framework
=========================
Il framework apre `Predis\Client` con `scheme`, `host`, `port` e `database` ( `_src/_config/_045.cache.php` ), senza `protocol`: resta RESP2.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' la 3.8.1. I repository di sviluppo sono alla 3.7.0, per un `composer.lock` non aggiornato ( la 3.8.1 gira anche su PHP 7.3 ), e i deploy legacy alla 2.x.

come ci siamo protetti
======================
**Nessuna modifica al framework**: il protocollo vulnerabile non e' attivo; la 3.8.1 e' gia' nei deploy aggiornati.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework usa il protocollo RESP2, il default
