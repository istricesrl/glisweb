# GHSA-8xf4-w7qw-pjjw — firebase/php-jwt: Key/algorithm type confusion

| | |
|---|---|
| componente | `firebase/php-jwt` ( Composer ) |
| gravita' | critica, CVSS 3.1 9.1 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:N` ); l'advisory stesso nota che puo' essere un uso scorretto della libreria piu' che un difetto suo |
| versioni affette | fino alla 5.x ( `<6.0.0` ) |
| versioni corrette | 6.0.0 |
| pubblicata | 2022-03-30 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non usa firebase/php-jwt e il suo JWT accetta solo HS256 con una sola chiave; restano deploy con versioni vecchie della libreria |


riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-8xf4-w7qw-pjjw>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2021-46743>
- advisory: <https://github.com/advisories/GHSA-8xf4-w7qw-pjjw>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-2kqm-ps5x-s4f5`
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2021-46743>

effetti
=======
Un attaccante puo' falsificare token che risultano validi sotto la chiave sbagliata, e quindi farsi riconoscere come un utente qualunque o con privilegi alti.

come si sfrutta
===============
Confusione di algoritmo ( ad esempio RS256 / HS256 ) tramite l'header `kid`, quando l'applicazione carica insieme chiavi di tipo diverso in un portachiavi: l'attaccante firma in HS256 usando come segreto la chiave pubblica RSA.

esposizione del framework
=========================
Il framework non usa `firebase/php-jwt`: non e' in `composer.json` ne' nel `composer.lock`. I token JWT li fa con codice proprio, `_src/_lib/_jwt.tools.php`: `getJwt()` firma sempre e solo HS256 ( `hash_hmac( 'sha256', ... )` ) e `checkJwt()` ricalcola la firma con la chiave segreta e la confronta con `hash_equals()`, senza leggere l'algoritmo dall'header del token. Non c'e' scelta dell'algoritmo ne' un portachiavi di piu' chiavi, quindi i due problemi ( chiave debole, confusione di algoritmo ) non hanno dove nascere. Il codice e' chiamato da `_src/_config/_200.auth.php`, `_210.auth.php`, `_220.auth.php`, `_src/_api/_log.php` e dalla registrazione ( `_mod/_0350.registrazione` ).

estensione sui deploy
=====================
Colpiti 9 deploy con firebase/php-jwt < 6.0.0 ( versioni molto vecchie, per lo piu' dipendenza di altre librerie ).

come ci siamo protetti
======================
**Nessuna modifica al framework**: `checkJwt()` non legge l'algoritmo dal token e usa un'unica chiave. Sui deploy con la libreria si aggiorna alla 6.0.0 o successiva ( la 7.x richiede PHP piu' recente: controllare prima ), e si indica sempre l'algoritmo atteso a `JWT::decode()`.

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non usa firebase/php-jwt e il suo JWT accetta solo HS256 con una sola chiave; restano deploy con versioni vecchie della libreria
