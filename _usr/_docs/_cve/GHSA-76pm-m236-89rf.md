# GHSA-76pm-m236-89rf — predis/predis: Unread replies on persistent connections can leak or spoof responses across requests

| | |
|---|---|
| componente | `predis/predis` ( Composer ) |
| gravita' | medium |
| versioni affette | `>=1.1.10,<=3.8.2` |
| versioni corrette | `3.9.0` ( l'advisory non lo dice, lo dichiarano le note di rilascio della 3.9.0 ) |
| pubblicata | 2026-12-28 |
| valutata | 2026-12-29 |
| esito | non esposto: il framework non usa connessioni persistenti; corretto comunque con predis 3.9.0 |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-76pm-m236-89rf>
- advisory: <https://github.com/predis/predis/security/advisories/GHSA-76pm-m236-89rf>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-b9nx-czcm-7mvn`

effetti
=======
Con le connessioni persistenti, una richiesta che muore con un errore fatale ( `memory_limit`,
`max_execution_time` ) mentre legge una risposta di Redis lascia sul socket i byte non letti. La richiesta
successiva servita dallo stesso processo PHP riprende quel socket e legge quei byte come risposte ai propri
comandi: risposte sfasate, quindi dati di un'altra richiesta o valori sbagliati, finche' la connessione non si
chiude.

come si sfrutta
===============
Serve un deploy con `persistent` attivo, e poi provocare l'errore fatale a meta' lettura, per esempio con una
richiesta che fa leggere molto. Non e' un difetto che si raggiunge con la configurazione di default.

esposizione del framework
=========================
Il framework crea il client predis in un punto solo, `_src/_config/_045.cache.php`, con un `Predis\Client`
per ogni server di `redis.profile.servers`, e gli passa soltanto i parametri di connessione: `scheme` fisso a
`tcp`, `host`, `port` e `database` dalla configurazione. Non passa il secondo argomento, quello delle opzioni del
client, quindi niente `prefix`, `connections`, `commands`, `crc16`, `cluster`, `replication`, e niente
`persistent` fra i parametri. Nei `src/` e nei `mod/` dei deploy di web03 nessun file crea un altro client predis
( controllato il 2026-12-29 ).

Senza `persistent` ogni richiesta apre il suo socket e lo chiude: non c'e' niente da riprendere.

estensione sui deploy
=====================
Al 2026-12-29, 14 deploy con versioni colpite. L'elenco per deploy, con le versioni, sta nel rapporto di
cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
- il 2026-12-29 `predis/predis` portato a `3.9.0` su glisweb, che corregge questa e le altre due segnalazioni
  di predis di dicembre 2026; il `composer.json` chiede `"*"`, quindi i deploy la prendono col loro
  aggiornamento ( `_gw.upgrade.sh` lancia `composer update` ): al 2026-12-29 undici deploy di web03 l'avevano gia';
- nessuna modifica al codice: il framework non raggiunge il difetto ( vedi sopra ).

storia
======
- 2026-12-29: bozza automatica di cve-composer.py ( altre chiavi: PKSA-b9nx-czcm-7mvn ), da valutare
- 2026-12-29: valutata, non esposto: il framework non usa connessioni persistenti; corretto comunque con predis 3.9.0
