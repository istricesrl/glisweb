# GHSA-24cm-f9f7-mpgm — phpseclib/phpseclib: X509::validateURL() does not escape regex metacharacters in commonName

| | |
|---|---|
| componente | `phpseclib/phpseclib` ( Composer ) |
| gravita' | media, CVSS 3.1 5.9 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:N/I:H/A:N` ); CVE non indicato dall'advisory |
| versioni affette | fino alla 1.0.31; 2.0.0-2.0.56; 3.0.0-3.0.58 |
| versioni corrette | 1.0.32; 2.0.57; 3.0.59 |
| pubblicata | 2026-11-20 |
| valutata | 2026-12-15 |
| esito | non esposto: `X509::validateURL()` non e' usata dal framework; la libreria arriva solo come dipendenza di SDK nei deploy che li installano |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-24cm-f9f7-mpgm>
- advisory: <https://github.com/phpseclib/phpseclib/security/advisories/GHSA-24cm-f9f7-mpgm>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-kwny-fnyz-754p`

effetti
=======
Un certificato X.509 senza `subjectAltName` e con un `commonName` che contiene metacaratteri di espressione regolare ( p.es. `|` ) viene accettato per un host che non gli appartiene: la verifica del nome dell'host da parte di `validateURL()` si puo' aggirare. Impatto sull'integrita' della verifica ( I:H ), non sulla riservatezza.

come si sfrutta
===============
`X509::validateURL()` ricade sul `commonName` quando manca il `subjectAltName` e lo trasforma in espressione regolare escapando solo `.` e `*`. Un `commonName` come `bank.internal.test|evil.test` coincide con l'host `bank.internal.test`. Serve una CA che firmi il nome ( ad esempio una che controlla solo che il nome finisca col dominio del richiedente ) e un attaccante in grado di presentare il certificato alla vittima. E' la stessa famiglia di GHSA-ff7q-6vwh-v9m4, che aveva corretto solo il ramo `subjectAltName`.

esposizione del framework
=========================
Il framework non dichiara `phpseclib/phpseclib` ne' in `composer.json` ne' nel `composer.lock` e nessun file di `_src/`, `_mod/`, `src/`, `mod/` ( fuori da `_src/_lib/_ext/` ) usa `phpseclib`: il supporto SFTP di `_src/_lib/_ftp.tools.php` si appoggia all'estensione PHP `ssh2` ( `ssh2_connect()`, `ssh2_sftp()` ), non a questa libreria. `File\X509::validateURL()` non e' mai chiamata dal codice del framework. Il framework attuale quindi non e' esposto.

estensione sui deploy
=====================
Al 2026-12-15, 11 deploy con versioni colpite. La libreria non e' una dipendenza diretta del framework: arriva solo nei deploy che installano `google/apiclient` o `amzn/amazon-pay-api-sdk-php`, che la richiedono ( versioni osservate nei lock: 3.0.14, 3.0.19, 3.0.37 ). L'elenco per deploy sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica.

come ci siamo protetti
======================
**Nessuna modifica al framework**: la libreria non e' usata direttamente e non e' nel lock di glisweb. La correzione e' nelle versioni 1.0.32, 2.0.57 e 3.0.59. Il ramo 3.0.x ( `require php >=5.6.1` ) gira anche su PHP 7.3, quindi l'aggiornamento e' possibile su tutti i deploy; il ramo 4.x richiede PHP 8.1 e non serve. Nei deploy che la portano si aggiorna con `composer update phpseclib/phpseclib` ( o aggiornando il pacchetto che la richiede ) nel prossimo giro di aggiornamento.

storia
======
- 2026-12-15: prima valutazione; non esposto: `X509::validateURL()` non e' usata dal framework; la libreria arriva solo come dipendenza di SDK nei deploy che li installano
