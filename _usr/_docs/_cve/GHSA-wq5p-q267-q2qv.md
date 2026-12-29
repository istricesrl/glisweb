# GHSA-wq5p-q267-q2qv — predis/predis: String client options can be called as PHP functions

| | |
|---|---|
| componente | `predis/predis` ( Composer ) |
| gravita' | low |
| versioni affette | `<3.8.2` |
| versioni corrette | `3.8.2` |
| pubblicata | 2026-12-25 |
| valutata | 2026-12-29 |
| esito | non esposto: il framework non passa opzioni al client predis; corretto comunque con predis 3.9.0 |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-wq5p-q267-q2qv>
- advisory: <https://github.com/predis/predis/security/advisories/GHSA-wq5p-q267-q2qv>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-9dc3-9gw5-3ypy`

effetti
=======
Le opzioni `prefix`, `connections`, `commands` e `crc16` chiamavano come funzione PHP qualunque valore
richiamabile, stringhe comprese. Un valore uguale al nome di una funzione ( `var_dump`, `print_r` ) la eseguiva
col solo oggetto delle opzioni come argomento, e poteva scriverlo in uscita con le credenziali dentro; un prefisso
come `time` o `log` faceva fallire la costruzione del client. Non e' nota una strada verso l'esecuzione di codice.

come si sfrutta
===============
Serve controllare il valore di una di quelle opzioni, che di norma lo scrive l'applicazione stessa: e' un rischio
solo dove un'opzione del client nasce da un input esterno.

esposizione del framework
=========================
Il framework crea il client predis in un punto solo, `_src/_config/_045.cache.php`, con un `Predis\Client`
per ogni server di `redis.profile.servers`, e gli passa soltanto i parametri di connessione: `scheme` fisso a
`tcp`, `host`, `port` e `database` dalla configurazione. Non passa il secondo argomento, quello delle opzioni del
client, quindi niente `prefix`, `connections`, `commands`, `crc16`, `cluster`, `replication`, e niente
`persistent` fra i parametri. Nei `src/` e nei `mod/` dei deploy di web03 nessun file crea un altro client predis
( controllato il 2026-12-29 ).

Le quattro opzioni restano ai loro default e nessun valore esterno ci arriva.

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
- 2026-12-25: bozza automatica di cve-composer.py ( altre chiavi: PKSA-9dc3-9gw5-3ypy ), da valutare
- 2026-12-29: valutata, non esposto: il framework non passa opzioni al client predis; corretto comunque con predis 3.9.0
