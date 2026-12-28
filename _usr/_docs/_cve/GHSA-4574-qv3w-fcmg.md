# GHSA-4574-qv3w-fcmg — codeception/codeception: Deserialization of Untrusted Data

| | |
|---|---|
| componente | `codeception/codeception` ( Composer ) |
| gravita' | critica, CVSS 3.1 9.8 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H` ) |
| versioni affette | 4.0.0-4.1.21; fino alla 3.1.2 |
| versioni corrette | 4.1.22; 3.1.3 |
| pubblicata | 2021-08-06 |
| valutata | 2026-12-15 |
| esito | non esposto: codeception e' una dipendenza di test, non gira nelle pagine, e il lock attuale ha la 4.2.2 ( corretta ); restano 7 deploy con versioni vecchie |


riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-4574-qv3w-fcmg>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2021-23420>
- advisory: <https://github.com/advisories/GHSA-4574-qv3w-fcmg>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-dsks-fhyg-ybv3`
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2021-23420>

effetti
=======
Esecuzione di comandi arbitrari sul sistema, ma solo dove l'applicazione deserializza input non validato.

come si sfrutta
===============
La classe `RunProcess` di Codeception puo' essere usata come gadget in una catena di deserializzazione: se l'applicazione chiama `unserialize()` su dati controllati dall'attaccante, quest'ultimo ottiene l'esecuzione di un comando. Serve quindi un punto di deserializzazione esterno a Codeception.

esposizione del framework
=========================
Codeception e' in `require` del `composer.json` ma serve solo ai test ( `_src/_sh/_codeception.run.sh` ), non viene caricato dal bootstrap delle pagine. Il lock attuale ha la 4.2.2, corretta ( >= 4.1.22 ). Su un deploy di produzione che non esegue test la classe non e' raggiunta da nessuna richiesta.

estensione sui deploy
=====================
Colpiti 7 deploy con codeception 4.0.0-4.1.21: in produzione la libreria non e' caricata, quindi il rischio e' solo dove i test girano.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la versione del lock e' corretta. Sui deploy colpiti si aggiorna codeception con `composer update`; i test girano solo fuori produzione.

storia
======
- 2026-12-15: prima valutazione; non esposto: codeception e' una dipendenza di test, non gira nelle pagine, e il lock attuale ha la 4.2.2 ( corretta ); restano 7 deploy con versioni vecchie
