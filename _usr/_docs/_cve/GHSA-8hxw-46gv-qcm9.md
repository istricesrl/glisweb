# GHSA-8hxw-46gv-qcm9 — predis: espressione regolare quadratica nel parsing di MONITOR

| | |
|---|---|
| componente | `predis/predis` ( Composer ) |
| gravita' | media, CVSS 3.1 5.9 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:N/I:N/A:H` ) |
| versioni affette | dalla 0.7.2 alla 3.7.0 |
| versioni corrette | 3.7.1 |
| pubblicata | 2026-11-03 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non usa `MONITOR` |

riferimenti ufficiali
=====================
- advisory di predis: <https://github.com/predis/predis/security/advisories/GHSA-8hxw-46gv-qcm9>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-8hxw-46gv-qcm9>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-b567-hr8h-6y87`

effetti
=======
Un evento di `MONITOR` costruito ad arte tiene occupato il processo PHP che lo legge per un tempo quadratico nella sua lunghezza. Solo disponibilita'. Precondizione: l'applicazione usa `Client::monitor()` su un server Redis su cui un terzo puo' scrivere comandi.

come si sfrutta
===============
Il parser degli eventi di `MONITOR` usa un'espressione regolare che, su argomenti lunghi e costruiti ad arte, costa un tempo quadratico. Chi non chiama `monitor()` non e' affetto.

esposizione del framework
=========================
Il framework usa predis solo come cache e storage delle sessioni ( `_src/_config/_045.cache.php`, `_src/_lib/_redis.tools.php` ), con un client su un server solo: **`monitor()` non e' mai chiamato**.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' la 3.8.1. I repository di sviluppo sono alla 3.7.0, per un `composer.lock` non aggiornato ( la 3.8.1 gira anche su PHP 7.3 ), e i deploy legacy alla 2.x.

come ci siamo protetti
======================
**Nessuna modifica al framework**: il percorso vulnerabile non e' usato.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non usa `MONITOR`
