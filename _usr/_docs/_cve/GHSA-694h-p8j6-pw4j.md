# GHSA-694h-p8j6-pw4j — predis/predis: TLS settings not applied to discovered cluster and replication nodes

| | |
|---|---|
| componente | `predis/predis` ( Composer ) |
| gravita' | medium |
| versioni affette | `<3.8.2` |
| versioni corrette | `3.8.2` |
| pubblicata | 2026-12-25 |
| valutata | 2026-12-29 |
| esito | non esposto: il framework usa un solo nodo Redis per server, senza cluster ne' replica; corretto comunque con predis 3.9.0 |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-694h-p8j6-pw4j>
- advisory: <https://github.com/predis/predis/security/advisories/GHSA-694h-p8j6-pw4j>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-hqv4-17sz-1xjt`

effetti
=======
Con Redis Cluster o con la replica master/slave in autodiscovery, i nodi scoperti a runtime venivano collegati
in TCP in chiaro anche se i nodi configurati usavano TLS, perche' schema e opzioni `ssl` non venivano copiati.
La password, se stava nell'opzione `parameters`, passava in chiaro verso quei nodi insieme a comandi e risposte.

come si sfrutta
===============
Serve una posizione sulla rete fra l'applicazione e i nodi Redis scoperti, da cui leggere il traffico. Non c'e'
niente da mandare all'applicazione: basta osservare.

esposizione del framework
=========================
Il framework crea il client predis in un punto solo, `_src/_config/_045.cache.php`, con un `Predis\Client`
per ogni server di `redis.profile.servers`, e gli passa soltanto i parametri di connessione: `scheme` fisso a
`tcp`, `host`, `port` e `database` dalla configurazione. Non passa il secondo argomento, quello delle opzioni del
client, quindi niente `prefix`, `connections`, `commands`, `crc16`, `cluster`, `replication`, e niente
`persistent` fra i parametri. Nei `src/` e nei `mod/` dei deploy di web03 nessun file crea un altro client predis
( controllato il 2026-12-29 ).

Senza cluster e senza replica non ci sono nodi scoperti, e lo schema e' comunque `tcp`: il difetto non si
raggiunge.

estensione sui deploy
=====================
Al 2026-12-25, 14 deploy con versioni colpite. L'elenco per deploy, con le versioni, sta nel rapporto di
cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
- il 2026-12-29 `predis/predis` portato a `3.9.0` su glisweb, che corregge questa e le altre due segnalazioni
  di predis di dicembre 2026; il `composer.json` chiede `"*"`, quindi i deploy la prendono col loro
  aggiornamento ( `_gw.upgrade.sh` lancia `composer update` ): al 2026-12-29 undici deploy di web03 l'avevano gia';
- nessuna modifica al codice: il framework non raggiunge il difetto ( vedi sopra ).

storia
======
- 2026-12-25: bozza automatica di cve-composer.py ( altre chiavi: PKSA-hqv4-17sz-1xjt ), da valutare
- 2026-12-29: valutata, non esposto: il framework usa un solo nodo Redis per server, senza cluster ne' replica; corretto comunque con predis 3.9.0
