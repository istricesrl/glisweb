# GHSA-69mx-xjj2-3m35 — phpmailer: CR/LF accettati in dominio, selettore e identita' DKIM

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | media, CVSS 4.0 6.3 ( `AV:N/AC:H/AT:P/PR:N/UI:N/VC:N/VI:L/VA:N/SC:N/SI:N/SA:N` ) |
| versioni affette | prima della 7.4.0 |
| versioni corrette | 7.4.0 |
| pubblicata | 2026-12-04 |
| valutata | 2026-12-15 |
| esito | non esposto: dominio, selettore e identita' DKIM vengono dalla configurazione, non da input esterno |

riferimenti ufficiali
=====================
- advisory di phpmailer: <https://github.com/PHPMailer/PHPMailer/security/advisories/GHSA-69mx-xjj2-3m35>
- GitHub Advisory Database: <https://github.com/advisories/GHSA-69mx-xjj2-3m35>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-56fq-xq4n-gc7r`

effetti
=======
Valori con CR/LF in `DKIM_domain`, `DKIM_selector` o `DKIM_identity` aggiungono header al messaggio. Precondizione: quei valori arrivano dall'esterno.

come si sfrutta
===============
I tre valori finiscono nell'header `DKIM-Signature` senza controlli sugli a capo.

esposizione del framework
=========================
Il framework firma con `DKIM_selector = 'glisweb'` ( costante ), `DKIM_domain` preso dal dominio del mittente configurato e `DKIM_identity` uguale al mittente, e solo se esiste la chiave del dominio in `etc/secret/`. Mittente e dominio li decide la configurazione del deploy, non chi usa il sito.

estensione sui deploy
=====================
I deploy aggiornati del framework hanno gia' una versione corretta ( 7.5.0 ). Restano su versioni colpite i repository di sviluppo, fermi alla 6.12.0 per un `composer.lock` non aggiornato ( la 7.x gira anche su PHP 7.3 ), e i deploy legacy non ancora migrati.

come ci siamo protetti
======================
**Nessuna modifica al framework**: i valori vulnerabili non ricevono input esterno.

storia
======
- 2026-12-15: prima valutazione; non esposto: dominio, selettore e identita' DKIM vengono dalla configurazione, non da input esterno
