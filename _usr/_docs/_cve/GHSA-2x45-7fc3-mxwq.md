# GHSA-2x45-7fc3-mxwq — firebase/php-jwt: php-jwt contains weak encryption

| | |
|---|---|
| componente | `firebase/php-jwt` ( Composer ) |
| gravita' | bassa secondo la classificazione dell'advisory, CVSS 3.1 6.5 ( `AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:L/A:N` ) |
| versioni affette | fino alla 6.11.x ( `<7.0.0` ) |
| versioni corrette | 7.0.0 |
| pubblicata | 2025-07-31 |
| valutata | 2026-12-15 |
| esito | non esposto: il framework non usa firebase/php-jwt, i JWT sono fatti con codice proprio ( `_src/_lib/_jwt.tools.php` ); restano deploy che la includono come dipendenza |


riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-2x45-7fc3-mxwq>
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2025-45769>
- advisory: <https://github.com/advisories/GHSA-2x45-7fc3-mxwq>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-y2cr-5h3j-g3ys`
- NVD: <https://nvd.nist.gov/vuln/detail/CVE-2025-45769>

effetti
=======
L'advisory dice solo che php-jwt 6.11.0 contiene "cifratura debole": il dettaglio non e' indicato dall'advisory. Secondo il CVE e' la mancanza di un controllo sulla lunghezza minima della chiave per gli algoritmi HMAC, che permette di usare chiavi corte e quindi facili da indovinare.

come si sfrutta
===============
Non indicato dall'advisory. Il presupposto e' che l'applicazione firmi i token con una chiave HMAC corta; l'attaccante potrebbe allora ricavarla e falsificare token.

esposizione del framework
=========================
Il framework non usa `firebase/php-jwt`: non e' in `composer.json` ne' nel `composer.lock`. I token JWT li fa con codice proprio, `_src/_lib/_jwt.tools.php`: `getJwt()` firma sempre e solo HS256 ( `hash_hmac( 'sha256', ... )` ) e `checkJwt()` ricalcola la firma con la chiave segreta e la confronta con `hash_equals()`, senza leggere l'algoritmo dall'header del token. Non c'e' scelta dell'algoritmo ne' un portachiavi di piu' chiavi, quindi i due problemi ( chiave debole, confusione di algoritmo ) non hanno dove nascere. Il codice e' chiamato da `_src/_config/_200.auth.php`, `_210.auth.php`, `_220.auth.php`, `_src/_api/_log.php` e dalla registrazione ( `_mod/_0350.registrazione` ). La lunghezza della chiave segreta e' una scelta di configurazione ( `auth.jwt.secret` nello shadow ): conviene tenerla lunga e casuale.

estensione sui deploy
=====================
Colpiti 12 deploy che portano firebase/php-jwt < 7.0.0, non come dipendenza del framework ma di altre librerie o di personalizzazioni.

come ci siamo protetti
======================
**Nessuna modifica al framework**: non usandolo, non c'e' niente da correggere. La 7.0.0 e' la versione che applica il controllo sulla lunghezza della chiave; se un deploy usa php-jwt direttamente, aggiornare e usare chiavi lunghe ( almeno 32 byte per HS256 ).

storia
======
- 2026-12-15: prima valutazione; non esposto: il framework non usa firebase/php-jwt, i JWT sono fatti con codice proprio ( `_src/_lib/_jwt.tools.php` ); restano deploy che la includono come dipendenza
