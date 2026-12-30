# GHSA-p23h-7qxh-jj2j — phpmailer/phpmailer: Infinite loop and memory exhaustion in `base64EncodeWrapMB()` when untrusted header text is encoded with an ISO-2022 / JIS-family `CharSet`

| | |
|---|---|
| componente | `phpmailer/phpmailer` ( Composer ) |
| gravita' | media, CVSS 3.1 5.9 ( `AV:N/AC:H/PR:N/UI:N/S:U/C:N/I:N/A:H` ) |
| versioni affette | fino alla 7.5.0 compresa |
| versioni corrette | 7.5.1 e successive ( al 2026-12-30 l'ultima e' la 7.5.3 ) |
| pubblicata | 2026-12-28 |
| valutata | 2026-12-30 |
| esito | non esposto: `mailSend()` fissa `CharSet = 'UTF-8'`, e il difetto si presenta solo coi set di caratteri ISO-2022 / JIS |

riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-p23h-7qxh-jj2j>
- advisory: <https://github.com/PHPMailer/PHPMailer/security/advisories/GHSA-p23h-7qxh-jj2j>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-pw3p-wnwk-mfk3`

effetti
=======
Un oggetto, un nome visualizzato, il nome di un allegato o il valore di un'intestazione aggiuntiva di poche decine di byte tengono il processo che costruisce il messaggio in un ciclo senza fine: sotto Apache fino a `max_execution_time`, in un processo da riga di comando fino a `memory_limit`, che cresce senza limite se e' `-1`. Solo disponibilita': il messaggio non parte, e richieste ripetute occupano tutti i processi PHP. Precondizione: `CharSet` impostato a un set di caratteri della famiglia ISO-2022 / JIS ( `ISO-2022-JP`, `ISO-2022-KR`, `CP50220`, `CP50221`, `CP50222`, `JIS` e varianti ).

come si sfrutta
===============
`encodeHeader()` sceglie la codifica base64 e passa il testo a `base64EncodeWrapMB()`, che stima quanti caratteri mettere per riga dal rapporto fra caratteri e byte. Nei set di caratteri ISO-2022 i byte di shift e di escape occupano spazio ma non contano come caratteri, quindi un testo fatto quasi solo di quei byte porta la stima a zero, e il ciclo non avanza piu'.

esposizione del framework
=========================
`mailSend()` ( `_src/_lib/_mail.tools.php` ), l'unico punto in cui il framework crea un oggetto PHPMailer, imposta sempre `CharSet = 'UTF-8'`. Ne' lo standard ne' i moduli lo cambiano, e non c'e' una configurazione per farlo. Con UTF-8 il rapporto fra caratteri e byte non scende mai sotto la soglia, e il ciclo avanza: l'oggetto e i nomi che arrivano dai form ci passano, ma non fanno danno.

Resta esposto solo un progetto che crei un suo oggetto PHPMailer con un set di caratteri ISO-2022 / JIS e ci metta testo scritto dall'esterno.

estensione sui deploy
=====================
Al 2026-12-30, 16 deploy avevano versioni colpite. L'elenco per deploy, con le versioni, sta nel rapporto di cve-composer.py sul server, non qui: questa documentazione e' pubblica. I deploy aggiornati del framework hanno gia' la 7.5.3; restano sulla 7.5.0 i repository di sviluppo, per un `composer.lock` non aggiornato, e su versioni piu' vecchie i deploy legacy non ancora migrati.

come ci siamo protetti
======================
**Nessuna modifica al framework**: il set di caratteri della posta e' fisso a UTF-8, e la correzione arriva con PHPMailer 7.5.1, che il vincolo `6.* || 7.*` del `composer.json` installa al primo `composer update`. Un progetto che cambiasse il set di caratteri dovrebbe prima aggiornare PHPMailer, o togliere i caratteri di controllo dal testo esterno prima di convertirlo.

storia
======
- 2026-12-30: bozza automatica di cve-composer.py ( altre chiavi: PKSA-pw3p-wnwk-mfk3 ), da valutare
- 2026-12-30: valutata; non esposto: il framework usa solo UTF-8
