---
name: glisweb
description: Bootstrap, configurazione e uso quotidiano di progetti basati sul framework PHP glisweb. Vale sui deploy che dichiarano una release in _etc/_current.release: su quelli che non ce l hanno le convenzioni descritte qui non esistono e non vanno applicate ( vedi la sezione "Release e version" ). Attivare quando si rileva _src/_config.php + _etc/_claude/_claude.framework.md nella cwd, quando l'utente chiede di "creare/inizializzare un progetto glisweb", "scaricare il framework glisweb", "aggiungere CLAUDE.md a un progetto glisweb", oppure quando si lavora in una directory con cartelle _src/, _mod/, _usr/ con convenzione underscore-prefix tipica di glisweb. Attivare anche prima di toccare src/config.yaml o src/config.json, di aggiungere una chiave di configurazione o un runlevel custom, o di gestire un valore che cambia fra DEV/TEST/PROD: la sezione "Configurazione multi-ambiente" contiene la convenzione profiles/profile e la coppia di runlevel N0/N5. Attivare inoltre prima di toccare uno dei cinque file di progetto ( CLAUDE.md, READ.md, TODO.md, DONE.md, CHAT.md ) o il burndown.md, quando si sta per scrivere a un cliente o si riporta una conversazione con lui ( mail, messaggi, telefonate ), e quando l'utente parla di "todo", "cose da fare", "backlog", "task aperti", "avanzamento" o "burndown", e quando chiede di "pulire le todo", fare il triage o la pulizia del TODO.md, trovare le voci già chiuse o i doppioni, oppure di "analizzare le todo" o di dire "come sono messe le todo" ( riferimenti/pulizia-todo.md e bin/applica-triage.py ). Attivare in particolare quando si CHIUDE una voce o si finisce un lavoro: la chiusura non si esaurisce nello spostamento in DONE.md, se è una cosa che il cliente vede o che stava aspettando la stessa riga va anche in CHAT.md, nella sezione "Da dirgli alla prossima occasione", il giorno stesso — vedi la sezione "Quando una voce chiude, il giro non finisce nel DONE.md". Attivare anche quando durante il lavoro nasce una domanda che solo il cliente può sciogliere: va scritta nello stesso turno nel CHAT.md, in "Da chiedergli alla prossima occasione", e non lasciata in conversazione — vedi "Quando nasce una domanda per il cliente". Per i dettagli: i cinque marcatori ([ ] da fare e nel carico, [=] in attesa di un altro e FUORI dal carico, [?] sospesa e FUORI dal carico, [v] fatta, [x] annullata), l'organizzazione del TODO per aree e non per data, i tre flag di urgenza/rilevanza/impatto e le regole di scrittura da cui dipendono i conteggi stanno nella sezione "I cinque file di un progetto" di _etc/_claude/_claude.framework.md. Attivare TASSATIVAMENTE ogni volta che si implementa, modifica o corregge una funzionalità, nello standard o in un progetto: applicazione e test vanno tenuti sempre allineati, la funzionalità nuova nasce col suo test e la modifica aggiorna i test relativi — vedi "TASSATIVO: applicazione e test sempre allineati". Attivare sempre prima di scrivere codice nuovo — una libreria, un modulo, un runlevel, un template, una query, uno script: vale la REGOLA D'ORO in cima al file, non si inventa niente se nel framework esiste già un pattern simile, lo si riusa. Attivare anche quando Claude Code avvisa che i file di istruzioni superano il limite ("instruction files add up to … over the 150.0k-char total limit"), quando un CLAUDE.md di progetto cresce o gli si vuole aggiungere una sezione lunga, e quando il contesto della sessione supera i 120k, e quando l'utente chiede "posso chiudere?", "abbiamo finito?", "posso fare clear?" ( si lancia bin/chiusura.py prima di rispondere ): la sezione "Il contesto costa" e riferimenti/contesto.md dicono come si lavora parsimoniosi e dove vanno le trattazioni. Attivare TASSATIVAMENTE quando si cambia, si ruota o si rigenera una password ( root dell'applicazione, DB, SSH, servizi ): va scritta nello stesso turno nel READ.md della root del deploy, nella sezione dell'accesso, e provata col login. Attivare infine prima di creare un backup o una copia di sicurezza di un file di progetto: i backup non vanno mai dentro la document root ma in <progetto>/var/<identificativo>/, e un nome tipo file.php.bak.<data> aggira il FilesMatch del .htaccess ed espone il sorgente.
---

# Skill `glisweb`

Aiuta Claude a riconoscere, inizializzare e usare correttamente un progetto basato sul framework PHP **glisweb**.

## ⚠ REGOLA D'ORO DEL PROGETTO: non inventare, riusa i pattern esistenti

**Non si inventa MAI niente se nel framework c'è già implementato qualcosa di simile.** La coerenza interna
del progetto è ESSENZIALE e i pattern di sviluppo devono RIPETERSI IL PIÙ POSSIBILE: si riusano i pattern
esistenti, oppure — se c'è davvero da creare qualcosa di nuovo — lo si fa **a partire da quelli**, rispettando
lo stile e la struttura del resto del codice.

**Vale da tutt'e due i lati**: quando si sviluppa il framework e quando si sviluppa un progetto che lo usa.
E il motivo non è estetico, e non è nemmeno solo il costo di manutenzione. Glisweb è facile da imparare e da
usare **perché ripete il più possibile schemi concettuali che chi sviluppa ha già appreso**: chi ha capito un
runlevel li ha capiti tutti, chi ha scritto una macro sa scrivere la successiva, chi ha attivato un modulo sa
attivarli tutti. Ogni soluzione nuova introdotta senza necessità toglie esattamente questa proprietà, e la
toglie a tutti quelli che verranno dopo, non solo a chi l'ha scritta.

Viene prima di ogni altra regola operativa di questo file, e vale per tutto: nomi, forma dei file, ordine dei
runlevel, firme delle funzioni, struttura dei template, formattazione, commenti, messaggi di log.

**Prima di scrivere una riga nuova, cerca il precedente.** È un passo obbligatorio, non un'ottimizzazione:

```bash
# c'è già una libreria/funzione che fa una cosa simile?
grep -rn "<parola chiave>" _src/_lib/ _mod/ src/ mod/ | head -30

# come si chiama e com'è fatto qualcosa dello stesso tipo?
ls _src/_lib/ _src/_config/ _mod/ _src/_twig/
```

Poi apri **due o tre esempi esistenti dello stesso tipo** e copiane la forma. Gli esempi canonici per i casi
più frequenti sono già citati in questo file: la coppia `N0`/`N5` per un namespace di configurazione (§4.2),
la tabella overrides per estendere una libreria standard (§5), `_mod/_<nome>/` per un modulo.

**La forma dell'esistente comanda, anche quando non ti piace.** Se il framework usa `array( … )` non scrivi
`[ … ]`; se usa uno spazio dentro le parentesi lo usi anche tu; se i file di un certo tipo si chiamano in un
certo modo, il tuo si chiama così. Una soluzione più elegante ma diversa dalle altre venti è **peggiore** di
una identica alle altre venti: il costo di leggere e manutenere venti varianti di uno stesso pattern supera
qualsiasi guadagno locale.

**Cosa vale come "qualcosa di simile".** Non deve fare la stessa cosa, deve essere dello **stesso tipo**: un
altro runlevel, un'altra libreria di quel gruppo, un altro modulo, un'altra pagina, un altro script di `_sh/`,
un altro job. Se non trovi nulla di simile, quasi sempre significa che non hai cercato abbastanza — è raro che
un'esigenza sia davvero senza precedenti in questo framework.

**Se un pattern esistente non va bene**, non deviare in silenzio: dillo all'utente, spiega perché il pattern
non regge in quel caso e proponi la variante minima che se ne discosta. Introdurre una soluzione nuova o
modificare il canone dev'essere una **scelta consapevole ed espressamente autorizzata**: la deroga si
chiede e si ottiene, non è un effetto collaterale.

## Release e version: come si capisce che framework ha in mano un deploy

Fonte autorevole: **`READ.md` del framework, sezione `/_etc/_current.release e /_etc/_current.version`**.
Leggila prima di dedurre alcunché dalle date dei file: le due numerazioni dicono cose diverse.

- **`_etc/_current.release`** — `major.minor.bugfix`, gitflow dalla 2.0.1: tag `X.Y.z` su `master`, il livello patch
  con `_src/_sh/_gw.release.sh` dopo i test verdi, minori e maggiori a mano con la release branch;
- **il framework si aggiorna solo in `dev/`** ( `_gw.upgrade.sh`, da `develop` o da `master` secondo
  `update.branch.conf` ); `test/` e `prod/` lo ricevono con `_deploy.run.sh`, che applica le patch del DB
  della destinazione, controlla e torna indietro se qualcosa non va. Dettaglio: capitolo 211 del manuale;
- **`_etc/_current.version`** — un timestamp (`20260908161248`). Lo scrive il git hook
  `.githooks/pre-commit` **a ogni commit sul repository di sviluppo del framework**, quindi si muove
  quotidianamente ma **solo dove il framework si sviluppa**, non sui deploy dei clienti.

A runtime `_src/_config/_030.common.php` confronta la version locale con quella pubblicata su
`https://glisweb.istricesrl.it/current.version`, e **`_src/_api/_status/_framework.php` dice se
l'installazione è aggiornata, obsoleta o di sviluppo**. Quando serve sapere com'è messo un deploy,
la risposta viene da lì, non da un `ls -l` su `_src/`.

⚠ **Trappola documentata**: `core.hooksPath` è configurazione locale della copia di lavoro e non
viaggia col repository. Finché non si esegue `sudo _src/_sh/_githooks.install.sh`, git cerca gli hook in
`.git/hooks/` e **la version resta ferma senza che nulla lo segnali** — si vedono commit recenti con
una version di mesi prima. Se le due cose non tornano, è quasi sempre questo, non un deploy vecchio.

### Quando questa skill vale, e quando no

Vale sui deploy che **dichiarano una release** in `_etc/_current.release`. Un deploy senza quel file
è su una versione anteriore all'introduzione della release: le convenzioni descritte qui — runlevel
`N0`/`N5`, `profiles`, `config.yaml`, `_mod/`, l'upgrade — lì non ci sono, e seguirle significa
cercare strutture inesistenti. In quel caso si guarda **com'è fatto quel codice** e si riusano i
suoi pattern, che è comunque la regola d'oro.

Il `CLAUDE.md` di quei progetti lo dichiara in testa. Se ci lavori e non lo dice, aggiungilo.

## ⚠ Il contesto costa: parsimonia di token e file di istruzioni snelli

Vale per **ogni** Claude che lavora su un deploy glisweb, e viene subito dopo la regola d'oro. Il
regolamento completo, con le misure che lo motivano, sta in **`riferimenti/contesto.md`** accanto a
questo file: **leggilo** la prima volta che lavori su un deploy, quando Claude Code avvisa che i file di
istruzioni superano il limite ( *"instruction files add up to … over the 150.0k-char total limit"* ) e
quando la statusline supera i 120k. L'essenziale sta anche nel file del framework, sezione *"Il contesto
costa"*.

In tre righe: **i file di istruzioni restano snelli** ( il `CLAUDE.md` di progetto tiene regole e
trappole, le trattazioni vanno in `var/personalizzazioni/<area>.md` rimandate dal `READ.md` ); **un
turno vale il contesto intero** ( comandi raggruppati, script che stampano il risultato, letture
strette ); **il punto fermo lo dichiara Claude, ed è una garanzia** ( alla domanda *"posso chiudere?"* si
lancia prima `bin/chiusura.py`, che raccoglie i fatti dal disco; `/clear` solo con commit pushati e PROD
allineata, tutto l'aperto — anche migliorie e osservazioni — già nel TODO, il filo del lavoro a metà in un
file, niente solo in conversazione; `/compact` alle soglie ).

## I cinque file di un progetto

`CLAUDE.md`, `READ.md`, `TODO.md`, `DONE.md`, `CHAT.md` nella root del deploy, che **non è versionata di
proposito** ( ci stanno le credenziali ). La sintesi sta nel file del framework, sezione *"I cinque file
di un progetto"*; il regolamento completo — marcatori, tre flag, TODO per aree, lock e sezioni per
destinatario del `CHAT.md`, concorrenza fra sessioni, chiusura di una voce in tre gesti — sta in
**`riferimenti/cinque-file.md`** accanto a questo file: **leggilo prima di scrivere in uno dei cinque**,
se non l'hai già fatto nella sessione.

Accanto ai cinque c'è il **`DEPLOY.md`**, il **diario dei deploy** `dev -> test` e `dev -> prod`: lo
scrive `_deploy.run.sh` a ogni deploy ( quando, quale canale, quanti file, dov'è il log completo ),
e a mano ci si aggiunge una riga sola quando un deploy fa qualcosa che lo script non vede ( un
passo a mano, un ritorno indietro ). Non è un log: l'elenco dei file trasferiti sta in
`var/deploy/`, e il diario resta leggibile con `less`. Dettaglio in `riferimenti/cinque-file.md`.
Dal 04/11/2026 c'è anche il **`DOWNTIME.md`**, i periodi di down del sito: lo genera il controllo
di uptime e non si modifica mai a mano.

⚠ **La cartella del progetto contiene solo i file canonici** ( dal 26/10/2026 ): i sei qui sopra,
quelli generati e le cartelle `dev/ prod/ test/ var/ backups/ disallineamenti/ .claude/`. Tutto
il resto — dump, copie, analisi, allegati, script di una volta — va in **`var/AAAAMMGG-scopo/`**.
L'elenco esatto lo tiene **`bin/cartella-progetto.py`**, e l'hook del server blocca i file nuovi
fuori elenco. Un progetto che ha bisogno di altro lo scrive in `.claude/cartella-progetto.consentiti`.

⚠ **I `.md` di progetto si leggono con `mcedit` e `less`, non in anteprima** ( Fabio, 26/10/2026 ):
righe di **100 caratteri al massimo** ( tranne le voci del `TODO.md`, una riga per voce, perché
gli strumenti leggono solo quella ), tabelle di **5 colonne al massimo** e **allineate nel testo**,
e il `READ.md` dice **com'è adesso**, la storia sta nel `DONE.md`. Prima di chiudere si passa
**`bin/md-leggibile.py`** ( `--allinea` sistema le tabelle da solo ). Regole complete in
`riferimenti/cinque-file.md`, *"Come si scrive un .md di progetto"*.

**Il `READ.md` del progetto porta gli accessi**, sezione *Accessi e credenziali*: almeno le **credenziali
di root dell'applicazione**, che servono a provare ogni parte del gestionale ( login, schede, form,
stampe ) senza chiedere a nessuno; poi DB, Adminer, SSH e servizi esterni. È il primo posto dove
cercarle, prima del config. **Se le credenziali di root non ci sono, vanno aggiunte**: un `READ.md` senza
accessi è incompleto. Regola di Fabio del 04/10/2026.
⚠ **`shadow.json` contiene l'HASH della password, non la password** ( `$2y$…`, `$argon2…`, 60+
caratteri ): **non si copia mai nel `READ.md` e non si consegna mai a nessuno come password** — il
05/10/2026 un hash è stato mandato al cliente come password di root. Se la password in chiaro non è
nel `READ.md`, **se ne genera una nuova** ( `password_hash()` di PHP ), si scrive l'hash in `shadow.json`
di dev e prod ( copia del vecchio in `var/` prima ), e la password in chiaro va nel `READ.md`; come si usano per le prove è più sotto, in *Le prove sull'applicazione le fa Claude*.
⚠ **TASSATIVO: chi cambia una password aggiorna il `READ.md` nello stesso turno**, nella sezione
dell'accesso all'applicazione ( o in quella del servizio toccato: DB, SSH, Adminer ). Lo si fa **prima di
qualunque altra cosa**, anche quando si tratta di una rotazione di sicurezza, e **per ogni installazione**
se dev e prod divergono, scrivendo su quali vale. Poi si **prova il login** con la password appena
scritta: se non entra, il `READ.md` è sbagliato. Regola di Fabio del 06/10/2026: il 04/10 la password di
root di un dev è stata ruotata senza scriverla, e per due giorni nessuno è più potuto entrare nel proprio
gestionale.

⚠ **Una voce che ha bisogno di più di due righe di note ha la sua cartella**, `var/todo/AAAAMMGG-<id>/`
con `proposta.md`, `compiti.md` e, se serve, `design.md` ( modelli in `templates/voce/` ). I passi si
scrivono `1.1 [ ] testo` e **non contano nel burndown**; il nome della cartella è l'id della voce.
Dettaglio in `riferimenti/cinque-file.md`, *"La cartella della voce"*.

⚠ **Ogni voce ha la sua definizione di fatto** ( Fabio, 17/12/2026 ): implicita quando il testo dice
già lo stato finale ( *"spostare la pagina x da z a k"* ), altrimenti esplicita in una nota
`-- fatto quando: …` scritta da chi apre la voce. Il test: *chi legge solo la riga sa dire se è fatta
senza chiedere?* Semplice non vuol dire poco urgente; l'implicita si legge alla lettera; si chiude solo
quando la definizione è soddisfatta tutta. Dettaglio in `riferimenti/cinque-file.md`, *"Quando è fatta"*.

⚠ **Chiudere una voce sono tre gesti nello stesso turno**: marcatore `[v]` o `[x]`, trasloco nel
`DONE.md` con com'è andata e perché ( e **sempre** la riga `-- READ: §N aggiornato ( … )` oppure
`-- READ: niente da cambiare`, col `READ.md` aggiornato prima di chiudere se il lavoro ha cambiato un
fatto stabile ), e — se il cliente la vede o l'aspettava — la stessa riga nel
`CHAT.md`, in `### Da dirgli alla prossima occasione`, **il giorno stesso**. Uno sviluppo finito e non
comunicato, per il cliente, non è finito. ⚠ Se la voce porta il tag `[gh#N]`, c'è un **quarto gesto**:
la issue GitHub si chiude **nello stesso turno** con `~/.claude/bin/issue-todo.py -C <deploy> --chiudi`,
senza aspettare il cron della notte ( vedi `riferimenti/cinque-file.md` ).

⚠ **Una domanda per il cliente si scrive quando nasce**: nello stesso turno va nel `CHAT.md`, in
`### Da chiedergli alla prossima occasione` della persona giusta, con data e voce di origine. Una
domanda rimasta solo in conversazione muore col `/clear`, e il dialogo col cliente perde continuità.

⚠ **`### Aspettiamo noi` contiene solo ciò che domani qualcuno deve scrivere o fare per quella
persona**: lo legge l'assistente generale ( `chat-progetti.py --aperte` ) e ogni voce stantia diventa
un falso "da mandare" davanti a Fabio. La voce si riscrive **a ogni messaggio mandato o ricevuto**, non
a fine lavoro ( mandata la risposta, si chiude o passa in `### Aspetta lui` ); si chiude subito quando
l'assistente generale o Fabio dicono che la cosa è fatta; e **a ogni apertura di sessione** si ripassano
quelle più vecchie di 7 giorni contro la posta e il `DONE.md`. Regola del 20/10/2026, dettaglio in
`riferimenti/cinque-file.md`.

⚠ **Un `TODO.md` si pota, e la pulizia ha una procedura sua**: quando l'utente chiede di "pulire le
todo", di fare il triage del TODO o di capire cosa è già chiuso, si legge **`riferimenti/pulizia-todo.md`**
( per "analizza le todo" o "come sono messe le todo?" basta la sua sezione sulla diagnosi, che non tocca il file )
e si applicano i verdetti con **`bin/applica-triage.py`** ( prova a secco, poi `--applica` ), mai a mano.
La forma del file la controlla **`bin/valida-todo.py`** ( marcatori, flag, `[=]` senza data, scadenze
tassative passate, segreti, contenitori, definizioni di fatto mancanti, cartelle delle voci ), e
`chiusura.py` lo lancia da solo.
Nel dubbio la voce resta aperta; i doppioni si uniscono solo dopo averli confrontati uno a uno; una voce
bloccata da una domanda non ancora mandata resta `[ ]` con la nota che rimanda al `CHAT.md`, e passa a
`[=]` solo quando la domanda parte.

## Commenti al codice

Come si commenta il framework — testata dei file, docblock di funzione con `@param` allineati, sezioni
sottolineate, etichette canoniche delle macro, testate degli script di shell e delle macro Twig, i
marcatori `TODO documentare` / `@todo` / `NOTA` / `⚠` — sta in **`riferimenti/commenti.md`**, ricavato
dai file già documentati. **Leggilo prima di commentare un file o di sciogliere un `TODO documentare`**.
Le due regole che si sbagliano di più: il commento dice **perché**, non ripete il codice; e un commit di
documentazione **non tocca una sola istruzione** ( si verifica confrontando i token al netto dei commenti ).

## ⚠ Regola fondamentale: governance cliente vs upstream

Esistono **due ruoli distinti** per i progetti glisweb, e il workflow per modificare il framework è
profondamente diverso fra i due:

| Ruolo | Cosa è | Dove |
|---|---|---|
| **Progetto cliente** (usa il framework) | La stragrande maggioranza dei progetti. Le `_*` sono framework standard, NON si modificano direttamente. Le modifiche custom vanno in `src/`, `mod/`, `var/`. | Tutto tranne i due path qui sotto. |
| **Progetto upstream** (sviluppa il framework) | Solo `glisweb.istricesrl.it` (composer `istricesrl/glisweb`) e `glisdev.istricesrl.com`. Qui le `_*` SONO il sorgente principale e si modificano direttamente. | `/var/www/glisweb.istricesrl.it/` e `/var/www/glisdev.istricesrl.com/`. |

### Perché glisweb e glisdev condividono gli inode

I due deploy upstream **non sono due copie**: la gran parte dei loro file è lo **stesso file**, condiviso
via hard link. `glisdev.istricesrl.com` è la versione instabile su cui si lavora, `glisweb.istricesrl.it`
quella distribuita. I link esistono per impedire che le due divergano in un **fork involontario**: una
modifica fatta da una parte è già dall'altra, perché è lo stesso file su disco.

La regola di cosa si condivide segue la solita convenzione dell'underscore: **le cartelle di framework
(`_src/`, `_mod/`, `_etc/`, `_usr/`) sono condivise**, quelle di istanza (`src/`, `mod/`, `etc/`, `usr/`,
`var/`, `tmp/`) no, insieme a `composer.lock`, `.gitignore`, `_etc/_current.version`,
`_etc/_current.release`, `_etc/_changelog.json` ( la cronologia è di ciascuna linea ), `_src/_lib/_ext`, `_src/_js/_lib/_ext`, `_usr/_docs/_html|_pdf`,
`_usr/_examples`, `_usr/_test`. Dentro l'area condivisa resta un pugno di file deliberatamente forkati,
quelli su cui il lavoro in corso è divergente. Fotografia al **2026-09-16: 1151 file condivisi** (erano
1115 il 2026-08-27) — è un numero che cambia di ora in ora, va riletto non citato.

⚠ **"le cartelle di framework sono condivise" è la regola, non una constatazione.** Il 2026-09-16 si è
scoperto che 62 sorgenti della documentazione (`_usr/_docs/_read/`, `_quickstart/`, `_img/`) e l'intera
catena che li genera (`_src/_sh/_docs.build.sh`, `_src/_cli/_docs.build.php`,
`_src/_lib/_docs.tools.php`) esistevano **solo su glisweb**, senza che nessun inventario lo segnalasse.
Prima di dare per condivisa un'area, si verifica. Vedi il punto cieco qui sotto.

⚠ **Non tutto ciò che manca da una parte è un buco.** Su latest mancano **di proposito**
`_src/_templates/` (templating vecchio), `_src/_html/` (deprecato, è la versione retrocompatibile di
`_src/_twig/`) e tutti i moduli di generazione vecchia (`_mod/_NNNN.*` e `_mod/_XNNN.*`). Quelli non si
linkano: si creerebbero da quella parte cartelle fantasma di componenti che latest non ha.

### Gli strumenti per il lavoro in parallelo

Stanno nella root di `glisdev.istricesrl.com` e si lanciano da lì. **Sono questi gli strumenti da usare:
non scriverne altri.**

| comando | cosa fa |
|---|---|
| `./sync-check.sh` | **lo strumento buono**: deriva l'insieme condiviso dal vivo e lo **classifica** — i file identici ma slegati li ricollega con `--ripara`, quelli divergenti non li tocca, perché lì ricollegare vuol dire buttare una delle due versioni. Sostituisce l'idea di un elenco statico di riferimento |
| `./sync-glisweb.sh` | inventario. Scrive `sync-glisweb.log` con l'elenco dei file **non** condivisi (`find -links 1`, più una lista di esclusioni) e di quelli condivisi. È il modo per accorgersi di un link rotto |
| `./sync-add.sh <path>` | aggiunge un singolo file all'insieme condiviso, linkandolo da glisweb |
| `./sync-tpl.sh` · `./sync-mod.sh <modulo>` · `./sync-bkg.sh` · `./sync-flags.sh` | `sync-add` in blocco su interi sottoalberi (template, un modulo, immagini di sfondo, bandiere) |
| `./resync.sh` | riporta in sincronia i file elencati in `resync.txt` facendo vincere la versione di **glisdev**: la sposta su glisweb e rilinka |
| `./resync-da-glisweb.sh` | stessa lista, ma fa vincere **glisweb**: cancella la copia di glisdev e rilinka |

Il flusso è: si forka un file semplicemente modificandolo in modo che perda il link, ci si lavora, e quando
è pronto lo si mette in `resync.txt` e si lancia lo script che fa vincere il lato giusto.

#### ⚠ Il punto cieco: gli strumenti guardano in una direzione sola

**Tutti e due gli inventari partono dall'albero di glisdev**, perché è lì che vivono:
`sync-glisweb.sh` fa `find . -type f -links 1` dalla propria root, e `sync-check.sh` itera
`find "$DEV/$radice" -type f` dove `$DEV` è il `dev/` di glisdev. Ne segue che **un file che esiste
soltanto su glisweb è invisibile a entrambi**: non compare fra i non condivisi, non compare da nessuna
parte, e il log dice "tutto a posto" perché guarda solo quello che glisdev già ha.

**Un `sync-glisweb.log` pulito non è una prova di allineamento.** Il 2026-09-16 la sezione dei non
sincronizzati aveva una riga sola mentre mancavano 62 sorgenti di documentazione e tre file di codice.
Quando si cerca un disallineamento il confronto va fatto **nei due versi**: si elenca il sottoalbero su
glisweb e per ogni voce si prova l'esistenza della stessa voce nel sottoalbero gemello di glisdev.

⚠ **Cancellare un hard link da una parte non distrugge il contenuto**: `rm` toglie quella sola voce di
directory, il file resta dall'altra parte con `links` sceso a 1. Il danno è più subdolo — il file
sparisce dalla vista di chi lavora sull'altro deploy, e il prossimo inventario lo classifica come "non
condiviso" invece che "cancellato", cioè come una cosa normale.

### Come si rompono i link senza accorgersene

Git non modifica i file sul posto: li sostituisce. Un `git checkout`, `merge`, `reset --hard`, `pull` o
`stash` che tocchi un file condiviso ne crea uno nuovo e **spezza il link**, in silenzio. Lo stesso fa
`sed -i`, che scrive un temporaneo e rinomina (verificato). Un editor che tronca e riscrive lo stesso
inode invece va bene.

Quindi:

1. modificare i file **sul posto**;
2. per aggiornare un branch remoto quando è un fast-forward, spingere il ref senza toccare la working
   copy — `git push origin <branch>:<destinazione>` invece di `checkout` + `merge` + `push`;
3. ⚠ **il commit va fatto su tutti e due i repository.** L'hard link propaga il **contenuto**, non
   lo **stato git**: git non sa niente degli hard link, quindi un file modificato da una parte
   compare come `M` (o `??`, se e' nuovo) anche dall'altra, e li' **nessuno lo vede**. Se resta
   cosi', il primo `checkout` o `reset` che passa di la' se lo porta via — e rompe pure il link.
   Quindi dopo aver lavorato su file condivisi: `git -C <l'altro deploy> status --short`, e si
   committa anche li'. Il 2026-09-16 e' successo **tre volte in una giornata**, sempre nella stessa
   direzione: lavoro su glisweb, modifiche non committate su glisdev;
4. **dopo qualunque operazione git su questi due deploy, lanciare `./sync-glisweb.sh`** e confrontare
   l'elenco dei non condivisi con quello che ci si aspetta; se un file è finito lì per sbaglio,
   rimetterlo in sincronia con `resync.sh` o `resync-da-glisweb.sh`.

**Dai progetti cliente è VIETATO modificare direttamente glisweb o glisdev** (file, git, hard link,
permessi, qualsiasi cosa). Anche se si ha accesso SSH/filesystem ai deploy upstream — non si fa.

Se da un progetto cliente serve correggere il framework standard, il workflow è:

1. **Modificare localmente** nel progetto cliente. Per quasi tutti i casi: creare un override custom senza
   underscore (es. `src/lib/example.php` per estendere `_src/_lib/_example.php`, vedi tabella overrides nel
   manuale framework). Per fix urgenti che toccano davvero un file `_*`, modificarlo *nel progetto cliente
   stesso*, lì localmente.
2. **Disallineamento subito, non la notte**: appena la modifica al file `_*` funziona sul deploy, si
   raccoglie il disallineamento a mano, senza aspettare l'aggiornamento notturno:
   `dev/_src/_sh/_gw.disallineamenti.sh` dalla root del deploy. Produce in `../disallineamenti/<ts>/` il
   file e il suo `.diff` rispetto allo standard installato.
3. **Commit e push su glisweb, lo stesso giorno**: il `.diff` si porta su `glisweb.istricesrl.it` (branch
   `develop`) con la procedura della skill `riallineamento`: **si applicano gli hunk, mai il file intero**,
   con `stat` degli inode prima e dopo ( glisweb e glisdev condividono i file ), `php -l`/`bash -n`,
   permessi su entrambi, un commit che spiega il perché e cita il deploy d'origine, push su `develop`. Se
   la modifica non è generalizzabile, non sale: si sposta in `src/`/`mod/` del progetto. Se si promuove
   codice che nel progetto vive in un `.add.php`, **lo si toglie dal progetto nello stesso gesto**: il
   `.add.php` si carica in più dello standard, e al primo aggiornamento ogni pagina va in
   `Cannot redeclare` ( vedi `_claude.framework.md`, sotto la tabella degli override ). Se tocca
   autenticazione, permessi, pagamenti o cancellazioni, o toglie righe che a monte esistono, si chiede
   prima di promuovere.
4. **Ridistribuzione subito dopo il push**: `./dev/_src/_sh/_gw.upgrade.sh "$(cat update.branch.conf)"`
   dalla root di **ogni** deploy che ha `update.branch.conf` ( mai su glisweb, glisdev, glistest ). Su
   ognuno si controlla `_etc/_current.version`, che il `.diff` del file promosso nella nuova cartella
   `disallineamenti/` sia vuoto o assente, e che `SMOKE_BASE_URL=https://<sito> _smoke.curl.sh status /` risponda 200 ( senza base lo script si ferma ). Solo a quel
   punto la modifica è davvero fatta.

**⚠ Perché subito ( Fabio, 12/10/2026 ).** L'aggiornamento notturno **reinstalla** l'albero `_*` da
`develop`: tutto quello che sul deploy non è ancora a monte sparisce dal sito e finisce in
`disallineamenti/`, dove resta finché qualcuno non lo promuove. Il 09/10 sono stati corretti dei file
standard su lughese, gimbe, polmasi e bernispa contando sul "ciclo normale"; nessun riallineamento è
passato prima della notte, l'aggiornamento del 10/10 li ha tolti tutti, e per un fine settimana i deploy
hanno girato di nuovo coi bug già corretti ( le caratteristiche dei prodotti che non si salvavano, i CSV,
i vincoli dei form ). Contare sul giro notturno vuol dire perdere la correzione **la notte stessa**.
Corollario: una modifica allo standard non si dichiara chiusa finché non è su `develop` e ridistribuita.

**Anti-pattern da NON fare mai, da un progetto cliente:**

- modificare a mano i file di `/var/www/glisweb.istricesrl.it/` o `/var/www/glisdev.istricesrl.com/`
  invece di partire dal `.diff` del disallineamento, o copiarci il file intero dal deploy. Si scavalca la
  valutazione hunk per hunk, si rompono gli hard link e si sovrascrivono le modifiche arrivate nel
  frattempo da altri deploy: è così che sono nati i revert incrociati.
- Aprire PR o pushare verso il framework **fuori dal giro** disallineamento → commit e push su glisweb →
  ridistribuzione. Il giro si fa subito, ma si fa tutto.
- Toccare gli hard link fra `glisweb` e `glisdev` da un progetto cliente. La gestione degli hard link è
  competenza esclusiva dei manutentori upstream.

**Come capire in che ruolo sei:**

```bash
# Sei nel progetto upstream se composer name è quello del framework
grep -q '"name": "istricesrl/glisweb"' composer.json && echo "UPSTREAM" || echo "CLIENTE"

# In alternativa, controlla il path della cwd:
pwd | grep -qE '/var/www/(glisweb\.istricesrl\.it|glisdev\.istricesrl\.com)' \
  && echo "UPSTREAM" || echo "CLIENTE"
```

Se il check dice **CLIENTE**, applica questa regola in modo assoluto: nessuna modifica all'upstream, per
nessun motivo. Se dice **UPSTREAM**, vedi sezione "Modalità B — Operatività" e il manuale framework per
le specificità della valutazione disallineamenti e del rispetto degli hard link fra glisweb e glisdev.

## L'underscore e' riservato a standard e custom

**Scelta di design, non trappola** ( Fabio, 26/11/2026 ): nei percorsi del framework il carattere `_` serve
**solo** a distinguere lo standard dal custom. La controparte custom di un file si ricava togliendo
**tutti** gli underscore dal percorso, cartelle e nome del file compresi ( `path2custom()`,
`_src/_config.php` ); `glob2custom()` li rende facoltativi ( `{,_}` ) quando servono tutte e due le
versioni. Quindi: lo standard porta l'underscore davanti a ogni componente ( `_src/_tpl/_lydia/`,
`_inc/_page.head.twig` ), e **nessun nome, standard o custom, usa l'underscore come separatore** — si
usano punto e trattino. Un nome nuovo con un `_` in mezzo va rifiutato in revisione, come una violazione
del canone. Il capitolo di riferimento e' `_usr/_docs/_read/030.cartelle.md`.

## La mappa delle cartelle: tre famiglie, non due

Le cartelle di primo livello della document root si dividono in **tre** famiglie. La distinzione fra
le prime due è la regola dell'underscore, che tutti conoscono; è la terza quella che si dimentica, ed
è quella che genera i fraintendimenti.

| famiglia | esempi | chi le scrive | all'aggiornamento | in git |
|---|---|---|---|---|
| standard | `_etc/ _mod/ _src/ _usr/` | chi sviluppa il framework | **sovrascritte** | sì |
| custom | `etc/ mod/ src/ usr/` | chi sviluppa il progetto | restano | sì |
| stato del deploy | `var/ tmp/` | il framework, a runtime | restano | **no** |

**`var/` e `tmp/` non sono cartelle custom.** Non sono la controparte senza underscore di niente, non
contengono codice e **non contengono configurazione**. Contengono lo stato locale di quel deploy.

Cosa c'è in ciascuna, in una riga:

| cartella | cosa ci sta |
|---|---|
| `_etc/` | configurazione di supporto: dizionari di traduzione, liste di sicurezza, robots, Doxygen, release e version |
| `_src/` | il codice: `_config.php` (bootstrap), `_api/` (entry point HTTP), `_cli/` (entry point da riga di comando), `_config/` (runlevel), `_lib/` (librerie), `_sh/` (script di shell), `_twig/` e `_tpl/` (template) |
| `_mod/` | i moduli; un modulo è attivo **solo se esiste** la cartella omonima in `mod/` |
| `_usr/` | quello che non è codice: `_config/` ( modelli di configurazione ), `_database/_patch/`, `_deploy/` ( modelli per il deploy ), `_docs/`, `_examples/` |
| `var/` | stato locale: log, cache, spool, sitemap, marcatori. **Gitignored, escluso dal deploy** |
| `tmp/` | temporanei di lavoro, senza aspettativa di sopravvivenza |

### ⚠ `var/` non è il posto della configurazione

La configurazione sta in **`etc/`** e **`src/`**. In `var/` si trovano però alcuni file `.conf`, e il
nome inganna: **non sono configurazione, sono marcatori di stato locale**. Due tipi:

- **marcatori a contenuto nullo**, dove il segnale è la sola esistenza del file: `var/docs.build.conf`
  (0 byte) abilita la generazione della documentazione dello standard, `var/geografia.build.conf`
  (0 byte) la rigenerazione dei dati geografici;
- **stato locale derivato**, che ha contenuto ma è la copia locale di un dato calcolato altrove e
  rigenerabile: `var/latest.release.conf`, `var/latest.version.conf`, `var/geografia.latest.conf`.

Il motivo sta nel commento di `_src/_sh/_geografia.build.sh`: *«il marcatore sta in `var/` e non in
`etc/` perché `etc/` viene deployato, quindi un marcatore creato qui accenderebbe lo script anche
altrove; `var/` è escluso dal deploy e ignorato da git»*. La regola per qualunque marcatore nuovo:

- descrive il **comportamento** e deve arrivare agli altri deploy → è configurazione, va in `etc/` o
  `src/`, si versiona;
- accende o spegne qualcosa **su questa macchina soltanto**, o è una copia di un dato ricavabile → è
  stato, va in `var/`, non si versiona.

Un marcatore messo in `etc/` per ordine è un marcatore che prima o poi accende una funzione su un
deploy cliente che non l'ha mai chiesta.

### ⚠ Le due cartelle `var/` non sono la stessa cosa

| percorso | dov'è | cosa contiene |
|---|---|---|
| `<progetto>/dev/var/` | **dentro** la document root | stato del deploy: log, cache, marcatori, spool |
| `<progetto>/var/` | **fuori** dalla document root | materiale di progetto: copie di sicurezza, allegati, analisi, dump |

Un marcatore di build messo in `<progetto>/var/` non verrebbe mai letto: il codice li risolve relativi
alla document root, e `docsBuildPath()` aborta se un percorso risolve fuori di lì. All'inverso vale la
regola della sezione che segue.

Il dettaglio completo, cartella per cartella, è nel capitolo `_usr/_docs/_read/030.cartelle.md`
del manuale sviluppatore.

## ⚠ Regola fondamentale: il materiale di progetto sta in `var/`, mai dentro la document root

La document root di un progetto è `<progetto>/dev/` (o il ramo deployato), e **dentro ci sta il sito,
nient'altro**. Non ci va nessun materiale di progetto:

- copie di sicurezza prima di una modifica, file di appoggio, prove, scarti;
- allegati arrivati dal cliente: listini, anagrafiche, immagini, PDF, mail salvate;
- documenti di specifiche, preventivi, analisi, tracciati di import/export, appunti di riunione;
- dump del database, export, log tirati giù da qualche parte per guardarli, screenshot.

**Nemmeno dentro `dev/var/`**, che è comunque sotto la document root.

**E nemmeno sciolto nella cartella del progetto**, accanto ai file canonici: un
`backup.db.<…>.sql.gz` o un `colli.dev.prima.sql` lasciati in `/var/www/<progetto>/` sono rusco
quanto dentro `dev/` ( il 26/10/2026 ce n'erano 59 su 11 progetti ). Il dump "prima di toccare il
database" si scrive **direttamente** in `var/AAAAMMGG-scopo/`, non dove si trova la shell.

Tutto questo vive in **`<progetto>/var/<sottocartella parlante>/`**, un livello **sopra** la document root,
coi file che tengono il **nome originale** (e, se serve a distinguerli, il loro percorso relativo):

```
<progetto>/
├── var/
│   ├── 20260827-pulizia-composer/    <- copia di sicurezza prima di una modifica
│   │   └── composer.json             <- nome originale, non composer.json.bak
│   ├── todo/                         <- le cartelle delle voci del TODO, una per voce
│   │   └── 20261217-specifiche-listini/
│   │       ├── listini.xlsx          <- l'allegato come è arrivato dal cliente
│   │       ├── proposta.md           <- perché, cosa, cosa resta fuori
│   │       └── compiti.md            <- i passi, 1.1 [ ] … ( vedi cinque-file.md )
│   └── fatturazione-elettronica/     <- nome tematico, quando la cosa non ha una data
└── dev/                              <- document root: qui dentro solo il sito
```

**⚠ Il nome della sottocartella è quello che rende la regola utile.** `var/roba/`, `var/tmp2/`, `var/varie/`,
`var/file/` sono rusco quanto un file lasciato nella document root: la cartella deve dire a chi legge fra sei
mesi cosa c'è dentro senza doverla aprire. Data (`20260827-<motivo>`), argomento, o tutt'e due — e una
sottocartella per cosa, non un raccoglitore unico in cui si sedimenta di tutto.

⚠ **La data ha un formato solo, `AAAAMMGG-scopo`** ( dal 26/10/2026 ): niente `2026-09-01-x`, niente
ora attaccata ( `202609281012-x` ), scopo minuscolo coi trattini. I nomi tematici senza data restano
buoni ( `procedure/`, `deploy/` ). Le cartelle già nate non si rinominano: TODO e DONE ci rimandano.

E vale sempre la regola del nome: **l'identificativo va nel nome della cartella, non appiccicato dopo
l'estensione vera**. Non `config.json.bak.20260910`, ma `20260910-<motivo>/config.json`.

Sono da considerare rusco, ovunque nell'albero: `*.bak`, `*.old`, `*.orig`, `*.save`, `*~`,
`nome.php.bak.<data>`. Se ne trovi, **spostali** in `var/<sottocartella>/` — non lasciarli dove sono.

Da non confondere con **`<progetto>/backups/`**, che è l'archivio degli automatismi: ci scrivono
`_gw.upgrade.sh` (il `tar` prima di ogni aggiornamento) e `_backup.nightly.sh` (i dump del database), e lo pota
`/etc/cron.daily/pulizia-backup-siti` a 5 giorni. Non metterci copie fatte a mano: sparirebbero dopo cinque
giorni senza che nessuno lo dica. Le tue vanno in `<progetto>/var/<sottocartella>/`, che nessun cron tocca.

### Perché non è una questione di ordine ma di sicurezza

**Quello che sta nella document root, Apache lo serve.** Un `.xlsx` di listini, un PDF di specifiche, un export
di anagrafiche non fanno match col `FilesMatch` delle estensioni pericolose: vengono serviti a chiunque ne
indovini l'URL, e i motori li indicizzano. È materiale del cliente pubblicato per sbaglio, e non se ne accorge
nessuno perché non c'è niente che si rompa.

E per i file di codice la protezione c'è, ma il `FilesMatch` è **ancorato alla fine del nome**:

```apache
<FilesMatch "(?i)\.(bak|blt|cfg|conf|config|...|sql|sqlite|swp|templ|trace|twig)$">
    Deny from all
</FilesMatch>
```

Un file chiamato `pagina.php.bak.20260827` finisce per `.20260827`, non fa match, e Apache lo serve in chiaro:
è codice sorgente pubblico. Verificato il 2026-08-27 su un deploy reale — `zz.test.php.bak` risponde **403**,
`zz.test.php.bak.20260827` risponde **200 con il contenuto**. La convenzione di aggiungere la data in coda al
nome, che sembra più ordinata, è proprio quella che aggira la protezione.

Dentro `dev/var/` il download API del framework para il colpo (`400 richiesta bloccata`), ma è una rete di
sicurezza, non un permesso: il posto giusto resta sopra la document root.

C'è poi un terzo motivo, che non è di sicurezza ma costa lo stesso: `_gw.upgrade.sh` confronta ogni notte
l'albero `_*` con lo standard e mette da parte i disallineamenti. Un file di appoggio lasciato lì dentro ci
finisce in mezzo tutte le notti, e il suo `rm -rf ./_*` prima o poi se lo porta via senza dirlo a nessuno.

## 1. Come capire il contesto

Prima di qualsiasi azione, controlla cosa esiste nella cwd (oppure nel `--target` indicato dall'utente):

| Check | Significato |
|---|---|
| `_src/_config.php` presente | Il framework è già clonato qui. |
| `_etc/_claude/_claude.framework.md` presente | Versione aggiornata del framework con istruzioni per Claude. **Leggilo subito**: contiene le regole operative complete. |
| `CLAUDE.md` presente nella root | Il progetto cliente è già stato inizializzato. La prima riga dovrebbe contenere `@_etc/_claude/_claude.framework.md`. |
| `src/config.yaml` presente | Configurazione del progetto cliente già scritta. |

Da questi quattro segnali decidi la modalità:

- Mancano `CLAUDE.md` e/o `src/config.yaml`, ma `_src/_config.php` c'è → **modalità A — Bootstrap**.
- Tutto presente → **modalità B — Operatività**.
- Manca `_src/_config.php` → **non sei in un progetto glisweb**. Fermati, chiedi conferma all'utente prima di
  procedere.

## 2. Modalità A — Bootstrap nuovo progetto

Lo script `bootstrap.sh` nella stessa cartella di questa skill crea la struttura minima di un progetto cliente:
cartelle `src/`, `mod/`, `var/` e copia i template `CLAUDE.md`, `src/config.yaml`. È idempotente — esecuzioni
ripetute non rompono nulla.

```bash
# Bootstrap nella cwd
bash .claude/skills/glisweb/bootstrap.sh

# Su un target specifico
bash .claude/skills/glisweb/bootstrap.sh --target /var/www/nuovosito.example

# Forzare la sovrascrittura dei file template esistenti
bash .claude/skills/glisweb/bootstrap.sh --force

# Copiare anche shadow.yaml (NON committarlo dopo)
bash .claude/skills/glisweb/bootstrap.sh --with-shadow
```

Step eseguiti dallo script (in ordine):

1. Verifica che `_src/_config.php` esista nel target. Se manca, esce con messaggio "framework non clonato qui".
2. Avvisa se `_etc/_claude/_claude.framework.md` manca (framework obsoleto) ma non blocca.
3. Crea cartelle: `src/{config,lib,twig}`, `mod/`, `var/{log/latest,cache,tmp}`.
4. Copia `CLAUDE.md.template` → `CLAUDE.md` con `{{PROJECT_NAME}}` sostituito dal `basename` del target.
5. Copia `config.yaml.template` → `src/config.yaml` con la stessa sostituzione.
6. Se `--with-shadow`: copia `shadow.yaml.example` → `src/shadow.yaml`.
7. Se UID 0: esegue `_src/_sh/_lamp.permissions.open.sh` (permessi sviluppo).
8. Stampa i prossimi passi suggeriti (`composer update`, edita `src/shadow.yaml`, `_lamp.permissions.secure.sh`).

Dopo il bootstrap, **proponi all'utente** di:

- editare `src/config.yaml` per impostare domini reali e nome database
- creare `src/shadow.yaml` con le credenziali reali (mai committarlo)
- eseguire `composer update` dalla root del progetto
- in produzione, eseguire `sudo _src/_sh/_lamp.permissions.secure.sh`

## 3. Modalità B — Operatività su progetto esistente

**Prima azione obbligatoria**: leggi `_etc/_claude/_claude.framework.md` se non già caricato in sessione (il
`CLAUDE.md` del progetto dovrebbe già fare `@_etc/_claude/_claude.framework.md`, quindi spesso è già in
contesto). Quel file contiene tutto il manuale operativo. Questa skill **non duplica** quei contenuti, li
richiama.

Riferimenti tipici a `_claude.framework.md`:

- "Regola fondamentale: non rompere mai i file standard" → hard link, `stat` pre/post, `resync.sh`
- "Come trovare le credenziali del database" → ordine config.yaml/shadow.yaml/json
- "Architettura in sintesi" → runlevel 000–900, array `$cf`/`$ct`/`$cx`
- "Log e debug" → `var/log/latest/*.latest.log`
- "Verifica di feature/fix via interfaccia web" → `_src/_sh/_smoke.curl.sh`

Se quel file non è presente nel framework che stai usando, fallback su `READ.md` nella root del framework e
ispeziona direttamente `_src/_config.php` per il bootstrap.

### ⚠ Le prove sull'applicazione le fa Claude, loggato, e non le gira a Fabio

Regola stabilita da Fabio il 01/10/2026. Quando un lavoro va verificato **dentro l'applicazione** — una
scheda dopo una patch del database, una form dopo una modifica, una pagina dietro login — **la prova la fa
Claude**, e non chiude con "aprila tu dal browser".

- **Le credenziali si leggono dal `READ.md` della root del deploy**, sezione *Accessi e credenziali*
  ( di solito `### Applicazione` ). Fabio le ha messe lì perché si usino: leggerle per fare il login è
  autorizzato. Non si ripetono in conversazione e non si scrivono in file versionati: si estraggono
  dentro lo script che le usa. Gli account in `$cf['auth']['accounts']` del config possono essere
  vecchi: fa fede il `READ.md`.
- **Il browser è chromium headless** ( `/usr/bin/chromium`, sui server Debian non c'è playwright ). Il
  login di glisweb non vuole token CSRF e funziona su **qualunque** pagina, quindi si apre una pagina
  locale che fa la POST di `__login__[user]` e `__login__[pasw]` direttamente sull'URL da provare.
  Così ogni prova è un comando solo, e il cookie di sessione non deve sopravvivere fra un avvio e l'altro:

  ```bash
  timeout 60 chromium --headless --no-sandbox --disable-gpu --virtual-time-budget=15000 \
      --dump-dom "file://<scratchpad>/login.html" > pagina.dom
  ```

  La pagina locale va nella scratchpad ( contiene la password ) e si cancella subito dopo. Per una
  raccolta veloce di status e link basta `curl` con cookie jar, sempre col login sulla POST.
- **Gli URL non sono `<id-pagina>.it-IT.html`**, ma il percorso dell'albero ( `catalogo/prodotti/gestione.it-IT.html?prodotti[id]=1` ):
  si ricavano dai link delle pagine di elenco, non si costruiscono dall'id.
- **Cosa si guarda**: niente form di login nella risposta ( `__login__` assente ), niente *pagina non
  trovata*, niente `Fatal`/`Warning`/`Notice`/errore Twig, e il contenuto atteso nel testo. Si leggono il
  testo e i conteggi, non lo screenshot ( vedi *testo prima dello screenshot* ). **Pagine tutte della stessa
  dimensione vogliono dire che sono tutte la stessa pagina d'errore**.
- **Si prova in DEV.** In PROD si apre in sola lettura, e una prova che scrive dati si fa solo se Fabio
  la chiede.
- ⚠ **"Non ho un account per provare" non è mai una risposta** ( Fabio, 14/10/2026, dopo averlo ripetuto
  troppe volte ). L'ordine è fisso: **1)** si legge il `READ.md` della root del deploy, *Accessi e
  credenziali*; **2)** si prova il login **nell'ambiente che serve**: un account può entrare in DEV e non in
  PROD ( quelli di `account` stanno nel database di ciascun ambiente, solo quelli dello `shadow.json` sono
  uguali dappertutto se l'hash è lo stesso ); **3)** se non c'è o non entra, **lo si crea** — hash in
  `shadow.json` di dev e prod come sopra, oppure una riga in `account` col gruppo giusto — e lo si
  **scrive subito nel `READ.md`**, con l'ambiente in cui vale. Solo dopo si chiude, e si chiude
  **dopo aver provato**: una verifica rinviata a Fabio "perché mancava l'account" è un lavoro lasciato a metà.

### ⚠ TASSATIVO: comandi da lanciare con `!`

Vale per ogni livello ( generale, capitani, soldati ) — detto da Fabio il 26/10/2026: un comando da far lanciare a
Fabio con `!` sta **su una riga sola**. Il copia-incolla di più righe gli fa fare i salti mortali con gli a capo, e un
comando spezzato fallisce.

- prima si verifica che non lo si possa lanciare da soli: se si può, si lancia;
- **un comando lungo, o più di un comando, si raccoglie in uno script** ( in `.claude/bin/` se serve ancora, nella
  scratchpad se è usa e getta ) e a Fabio si dà **una riga sola**, corta ( sotto i ~100 caratteri, che non vada a capo
  nel terminale ): `! bash /percorso/script.sh`;
- mai heredoc, `python3 -c` lunghi, `&&` a catena che vanno a capo, né due blocchi da incollare uno dopo l'altro.

### ⚠ TASSATIVO: applicazione e test sempre allineati

Regola di Fabio del **06/10/2026**, e non ammette eccezioni: **il codice e i suoi test si muovono insieme**,
nello **standard** come nei **progetti**. Se non lo si fa sempre, i test restano indietro e la batteria smette
di dire qualcosa.

- **ogni funzionalità nuova nasce col suo test**: una pagina, una maschera, un form, una macro, una libreria,
  un'API, un job — il lavoro non è finito finché il test non c'è e non passa;
- **ogni modifica aggiorna i test che la toccano**: se cambia un comportamento, un campo, un messaggio, un
  percorso, il test si corregge **nello stesso lavoro**, non "dopo";
- **ogni correzione porta il test che avrebbe preso il bug**: prima lo si scrive e lo si vede fallire, poi si
  corregge e lo si vede passare;
- **i test si fanno girare prima di chiudere**: almeno quello toccato, poi la sua suite; un test rosso non si
  commenta e non si cancella per far tornare il verde, si capisce perché è rosso;
- **nel commit stanno insieme**: codice e test nello stesso commit, così chi legge la storia li ritrova uniti;
- se un test proprio non si può scrivere ( servizio esterno, hardware, produzione ), **lo si dice** e la voce
  va nel `TODO.md` del progetto, area `test automatici`: non si tace.

⚠⚠ **Dal 28/10/2026 la lista dei test da scrivere si deve ACCORCIARE, mai allungare.** Detto da Fabio quel
giorno, dopo il censimento su gimbe: **979 test mancanti nello standard**, e sugli ultimi 200 commit di
`develop` **50 toccavano il codice senza toccare un test**. Il debito non è nato in un giorno: è nato un
commit alla volta, ognuno con la sua buona ragione. Da qui in avanti:

- **nessuno sviluppo aggiunge debito**: il commit che porta codice nuovo o cambiato porta il suo test, e il
  lavoro si fa in quest'ordine — test, lo si vede rosso, codice, lo si vede verde, commit insieme;
- **"lo scrivo dopo" non esiste**: è esattamente il gesto che ha prodotto i 979. Un test rimandato è una voce
  in più nella lista, cioè la cosa che Fabio ha vietato;
- **la deroga è un'eccezione dichiarata, non una scorciatoia**: si scrive nel messaggio di commit una riga
  `Senza-test: <motivo>` **e** nello stesso turno si apre la voce nel `TODO.md`, area `test automatici`,
  col hash del commit. Motivi validi: servizio esterno senza sandbox né stub costruibile, hardware,
  solo commenti o formattazione. **Non** sono motivi: la fretta, "è una riga", "è ovvio", "il test è difficile"
  ( se è difficile si corregge il framework per renderlo testabile, vedi `180.test.md` );
- **ogni sessione che lavora sullo standard smaltisce anche il debito vecchio**: la lista sta in
  `/var/www/gimbe.istricesrl.it/var/20261028-censimento-test/ELENCO-STANDARD.md`, le voci nel `TODO.md` di
  glisweb, area `test automatici`, ordine P0 → P3.

**La regola non è affidata alla memoria, la applicano due controlli** ( `_src/_sh/_test.guardia.sh` ):

1. **l'hook `.githooks/commit-msg`** ( glisweb e glisdev, su ogni branch ) **rifiuta il commit** che tocca il
   codice — `.php .twig .html .js .sh .sql` sotto `_src/`, `src/`, `_mod/<m>/_src/`, `mod/<m>/src/` — senza
   toccare un file sotto `_usr/_test/`, `usr/test/`, `_usr/_examples/`, `usr/examples/` ( anche dentro i
   moduli ), e senza la riga `Senza-test:`;
2. **`bin/chiusura.py`** controlla i commit del giorno di **ogni** deploy, anche dove l'hook non c'è, e quelli
   fuori regola sono **bloccanti**: non si risponde "puoi chiudere" finché non hanno il test o la voce;
3. **il workflow GitHub `.github/workflows/guardia-test.yml`** ripassa ogni push e pull request di
   `istricesrl/glisweb` e fallisce nominando i commit fuori regola: è il controllo che `--no-verify` non
   scavalca. Un run rosso della *guardia dei test* si sistema subito, col test o con la voce.

⚠ **Non si aggira**: niente `--no-verify`, niente `core.hooksPath` tolto, niente test vuoto o finto messo lì
per far passare la guardia ( un Cest senza asserzioni vere è peggio di nessun test, perché dice verde ). Chi
lo facesse sta cancellando di nascosto una regola di Fabio.

### ⚠ TASSATIVO: applicazione e documentazione sempre allineati

Regola di Fabio del **06/10/2026**, gemella di quella dei test e come quella senza eccezioni: **il codice e la
sua documentazione si muovono insieme**, nello **standard** come nel **custom**. Una documentazione che resta
indietro è peggio di una che manca, perché chi la legge le crede.

- **ogni modifica aggiorna, nello stesso lavoro, tutta la documentazione che la descrive**: i commenti Doxygen
  del file ( testata e docblock ), il `READ.md` dello sviluppatore, lo `USER.md` se cambia qualcosa che
  l'utente vede o fa, le quickstart che la mostrano;
- **la documentazione segue la legge degli underscore**: lo standard si documenta in `_usr/_docs/` o nel
  `READ.md`/`USER.md` del modulo `_mod/<modulo>/`, il custom allo stesso percorso senza underscore
  ( `usr/docs/`, `mod/<modulo>/` ) — dettaglio in `riferimenti/documentazione.md`;
- **prima si cerca dove la cosa è già descritta**: `grep -rn` del nome del file, della funzione, della classe
  o del campo in `_usr/_docs/`, nei `READ.md`/`USER.md` dei moduli e dei template e nelle quickstart, e si
  aggiorna **ogni** punto che la cita, non solo il primo che si trova;
- **una cosa nuova si documenta quando nasce**: una macro, un attributo, una convenzione, un id di servizio
  che non compare da nessuna parte non esiste per chi viene dopo;
- **nel commit stanno insieme**: codice e documentazione nello stesso commit;
- **il giro finisce nei file di progetto**: codice → test → report dei test → documentazione → file di
  progetto. Quando la documentazione cambia ( un capitolo, un manuale, un PDF, un ambiente su cui si
  pubblica ) si aggiorna la sezione **Documentazione** del `READ.md` della root del deploy, coi link a
  portata di clic, e allo stesso modo la sezione **Test automatici** coi link all'esito dei test — regole
  del 13/10/2026, dettaglio in `riferimenti/cinque-file.md`, "La voce 8" e "La voce 9";
- se la documentazione proprio non si può scrivere subito, **lo si dice** e la voce va nel `TODO.md` del
  progetto, area `documentazione`: non si tace.

### I test automatici si scrivono insieme alla feature

Quando una funzionalità del progetto è finita e verificata a mano, **la verifica si fissa in un test**,
così il prossimo rilascio la ripete da solo. Il capitolo di riferimento è `_usr/_docs/_read/180.test.md`.
Per lo standard il posto è lo stesso schema con gli underscore: `_usr/_test/_tests/<suite>/` per il nucleo,
`_mod/<modulo>/_usr/_test/_tests/<suite>/` per un modulo.

1. **Cercare il modello**: `ls _usr/_test/_tests/*/ _mod/*/_usr/_test/_tests/*/` e copiare la forma del Cest
   più vicino ( maschera di back-end, form di front-end ).
2. **Scegliere il posto**: `usr/test/tests/<backend|frontend>/<nome>Cest.php` per il progetto,
   `mod/<modulo>/usr/test/tests/<suite>/` se riguarda un modulo; lo stesso nome di uno standard lo sostituisce.
3. **Dati**: nomi da `$I->grabTestName()`, pulizia con `$I->deleteTestRecords()` in `_before()` e `_after()`,
   pagine con `$I->amOnPageId()`, login con `$I->amLoggedInAs( '<gruppo>' )`; il gruppo, se non è `roots`,
   va nel `gruppi` del `.suite.yml` custom.
4. **Lanciarlo da solo**: `_src/_sh/_codeception.run.sh backend progetto/<nome>Cest.php`, poi la suite intera.
5. **Mai in produzione**: il bootstrap la rifiuta, e non si cerca un modo di aggirarlo.

### 3.1 Come aggiornare il framework in un progetto cliente

Il framework di un deploy cliente si aggiorna **solo** con lo script che il framework stesso spedisce:

```bash
# path assoluto dello script dentro la document root del deploy, e il branch come argomento
/var/www/<deploy>/dev/_src/_sh/_gw.upgrade.sh <branch>
```

Il branch giusto è quello dichiarato in `update.branch.conf` nella root del deploy — il livello che
contiene `dev/`, non la document root. È lo stesso che usa il cron notturno
`/etc/cron.daily/manutenzione-siti`: allinearsi a quello evita che l'aggiornamento manuale e quello
automatico si rincorrano.

**⚠ L'aggiornamento automatico va solo sui `dev/`; produzione e test si aggiornano a mano ( Fabio,
19/10/2026 ).** Il cron notturno e la ridistribuzione dopo un push ( il giro di riallineamento )
aggiornano **soltanto** la cartella `dev/` dei deploy che hanno `update.branch.conf`. `prod/` ( la
produzione ) e gli stage di test **non si aggiornano mai da un automatismo**: niente cron, niente
ciclo in uno script, niente "già che ci sono" durante un giro. Si aggiornano lanciando a mano lo script
della loro cartella ( `/var/www/<deploy>/prod/_src/_sh/_gw.upgrade.sh <branch>` ), quando lo fa Fabio
o quando lo autorizza lui **per quella volta**: un aggiornamento in produzione in orario di lavoro si
vede, e il momento lo sceglie lui. Di conseguenza uno `prod/` con una versione più vecchia del `dev/`
è lo stato normale, non un'anomalia: nei controlli "a pari" vuol dire **`dev/` a pari con il branch**, e
lo scarto di `prod/` si riferisce come informazione, non come cosa da chiudere.

Il repository da cui si scarica è `glisweb`, a meno che `update.repository.conf`, accanto a
`update.branch.conf`, non dica `glisdev` ( oppure il terzo argomento, che vince sul file: il secondo è
il profilo del database ). Ammessi solo questi due nomi; un nome diverso ferma lo script prima del
backup. Il file lo legge la copia dello script **già installata**, quindi un deploy appena passato alla
versione che lo conosce cambia repository solo dal giro di aggiornamento successivo.

**Non è un `git pull`, e non lo si sostituisce con git.** Un deploy cliente non è un checkout del
framework: `_src/`, `_mod/`, `_etc/` e `_usr/` arrivano dallo zip di GitHub, non da git. Se in macchina
esiste un checkout del framework (p.es. `/var/www/glisweb.istricesrl.it/dev/`) quello serve a **leggere** —
`git log`, `git blame`, confronti — e aggiornarlo **non aggiorna nessun deploy cliente**. Confondere le due
cose porta a credere di essersi allineati e continuare a lavorare sul framework vecchio, che è il modo
peggiore di sbagliare: silenzioso.

Cosa fa lo script, nell'ordine: backup `tar.gz` del deploy in `../backups/`, un livello sopra la
document root; copia in
`../disallineamenti/<ts>/` i file che questo deploy ha modificato o aggiunto rispetto al framework che ci
è stato installato (`_*/` **più** `.claude/`, `.github/`, `.htaccess` e `composer.json`, meno il vendor e
la documentazione generata); scarica ed estrae lo zip del branch facendo `rm -rf ./_*`; mette da parte e
ripristina il vendor `_src/_lib/_ext`; lancia `composer update`; riallinea i permessi con
`_lamp.permissions.secure.sh`; scrive `var/latest.upgrade.conf` e il manifest delle impronte
`var/latest.upgrade.1.sha256.conf`; genera un `.diff` accanto a ogni file disallineato.

**Il confronto è sul contenuto, non sulle date.** Il manifest scritto in fondo a ogni aggiornamento
fotografa l'albero appena installato, e al giro dopo la domanda diventa *cosa ha cambiato questo deploy
da quando è stato installato* — che è il significato di disallineamento. Fino al 9 settembre 2026 il
confronto era `find -newer var/latest.upgrade.conf`, cioè sulle **mtime**, e aveva due conseguenze che
conviene conoscere perché spiegano parecchie modifiche sparite: una modifica anteriore all'ultimo
aggiornamento e mai promossa non veniva più raccolta, e — siccome `mv`, `cp -a` e `tar` conservano
l'mtime — un file appena **ripristinato da un backup** risultava più vecchio del riferimento e spariva
dalla raccolta, cioè la trappola scattava addosso a chi stava riparando un guasto.

Il numero nel nome del manifest è la versione del formato: se cambia l'insieme dei file tracciati va
incrementato, altrimenti il manifest scritto dalla versione precedente verrebbe verificato da quella
nuova e ogni file entrato o uscito dall'insieme risulterebbe un falso disallineamento.

Tre conseguenze operative:

- **si aggiorna prima di mettere le mani su un file `_*`**, non dopo: partendo da una base vecchia il
  `.diff` che arriverà al manutentore conterrà anche differenze che non sono tue, e diventa invalutabile.
- **dopo l'upgrade si legge l'elenco dei disallineati**: sono le modifiche locali che l'aggiornamento ha
  appena ribaltato. Non sono perse (stanno in `../disallineamenti/<ts>/` col loro `.diff`) ma sul deploy
  non ci sono più, e se servivano vanno riapplicate. Un file semplicemente *toccato* non compare più:
  col confronto sul contenuto quel falso positivo non esiste. Resta invece corretto ignorare un `.diff`
  **vuoto**, che vuol dire che nel frattempo la stessa modifica è arrivata da monte.
- **la cartella `../disallineamenti/<ts>/` viene creata sempre**, anche vuota. Vuota vuol dire "ho
  guardato e non c'era niente da promuovere"; assente vuol dire che la raccolta non è arrivata a
  guardare, ed è un'informazione diversa che prima non si poteva avere.
- **anche `.claude/` viene sovrascritto**: la skill e i suoi file arrivano dallo zip come tutto il resto.
  Una modifica alla skill fatta su un deploy cliente è temporanea esattamente come una a `_src/`, e segue
  lo stesso percorso di promozione (disallineamento → valutazione upstream).

## 4. Configurazione multi-ambiente: `profiles` / `profile`

`_claude.framework.md` documenta l'**ordine di lettura** dei file di configurazione e la forma dei profili
MySQL. Qui c'è la convenzione per **scriverne di nuovi**, che è la parte che si sbaglia più spesso.

### 4.1 I file di configurazione sono artefatti di deploy

`src/config.yaml` / `src/config.json` vengono copiati **identici** su DEV, TEST e PROD. Ne segue una regola
senza eccezioni: **non possono contenere un valore che vale per un ambiente solo.** Un valore misurato su un
ambiente (un id, una soglia, un endpoint interno) messo lì nudo è un bug latente che esplode al primo deploy,
in silenzio e sull'ambiente sbagliato.

Quando un valore cambia da ambiente ad ambiente si mette sotto un ramo per ambiente — è quello che fanno già
`mysql`, `memcache`, `redis`, `google`, `microsoft`, `teamsystem`, `zucchetti`, `emailable`, `sites`:

```yaml
<ns>:
  profiles:
    DEV:  { ... }
    TEST: { ... }
    PROD: { ... }
```

Le chiavi sono i valori delle costanti `DEVELOPEMENT` / `TESTING` / `PRODUCTION` (`'DEV'` / `'TEST'` /
`'PROD'`, definite in `_src/_config/_000.debug.php`). Il ramo attivo si sceglie con `SITE_STATUS`.

**⚠ La produzione ha sempre un database suo** ( Fabio, 21/12/2026 ). Il profilo `PROD` di `mysql` non punta mai
al server di DEV/TEST: ha un server a parte ( di solito `produzione`, sul mysql di produzione ) con un database
`<tld>_<cliente>_stable` — p.es. `com_trbitaly_crm_stable`, `com_csicasalecchio_stable`, `it_istricesrl_monzali_stable`.
Quando si crea `prod/` ( il vecchio `stable/` ) o si aggiunge il profilo `PROD`, prima il capitano crea il database e
il grant, poi il dump DEV → produzione, poi il server in `config.json` ( senza credenziali ) e nello `shadow.json` di
`prod/`. Il 21/12/2026 utensilerialughese è arrivato allo switch con `PROD` sul database di staging.

### 4.2 La coppia di runlevel `N0` / `N5`

Un namespace a profili **non sta mai in un file solo**: sta in due runlevel accoppiati, con ruoli distinti.
Non è una convenzione estetica — è come il framework separa la dichiarazione dall'attivazione, e permette al
progetto di inserirsi in mezzo.

| File | Ruolo | Cosa contiene |
|---|---|---|
| `_NNN0.<nome>.php` | **dichiarazione** | solo i default, un ramo per profilo. Niente merge, niente link, niente logica |
| `_NNN5.<nome>.php` | **attivazione** | merge di `$cx`, collegamento a `$ct`, link al profilo corrente, e tutto ciò che *consuma* il profilo |

```php
// runlevel N0 — dichiarazione
$cf['<ns>']['profiles'][ DEVELOPEMENT ] =
$cf['<ns>']['profiles'][ TESTING ]      =
$cf['<ns>']['profiles'][ PRODUCTION ]   = array( /* default identici per tutti */ );

// runlevel N5 — attivazione
if( isset( $cx['<ns>'] ) ) {
    $cf['<ns>'] = array_replace_recursive( $cf['<ns>'], $cx['<ns>'] );
}
$ct['<ns>']            = &$cf['<ns>'];
$cf['<ns>']['profile'] = &$cf['<ns>']['profiles'][ SITE_STATUS ];
// ...e poi il consumo: in _125.mysql.php è la connessione ai server del profilo
```

Esempi da leggere prima di scriverne uno nuovo: `_120`/`_125` (mysql), `_040`/`_045` (cache), `_110`/`_115`
(google), `_160`/`_165` (microsoft), `_600`/`_605` (teamsystem, zucchetti, emailable).

**Da qui in poi il codice legge sempre da `$cf['<ns>']['profile']`**, mai da `$cf['<ns>']['<chiave>']`. Se
trovi codice che legge la seconda forma su un namespace a profili, è un bug: sta ignorando l'ambiente.

**Ordine di inclusione** (il loop dei runlevel in `_src/_config.php` fa `glob()` sui soli file standard, poi
`sort()`, e ricava la controparte custom con `path2custom()`):

```
_N0 standard  →  N0 custom  →  _N5 standard  →  N5 custom
```

Quando `_N5` fa il merge i default del progetto (dichiarati in `N0` custom) ci sono già, e un `N5` custom può
contare sul profilo già agganciato. **Servono i gemelli standard per entrambi**: un file in `src/config/`
senza `_src/_config/_<stesso nome>.php` non viene incluso mai, silenziosamente. Se il namespace è di progetto,
i due file standard esistono lo stesso e sono quasi vuoti — sono ganci.

Se i profili li dichiara il progetto e non lo standard (namespace project-specific), nel `_N5` standard
condiziona il link, o creerai un profilo vuoto per il solo effetto del riferimento:

```php
if( isset( $cf['<ns>']['profiles'][ SITE_STATUS ] ) ) {
    $cf['<ns>']['profile'] = &$cf['<ns>']['profiles'][ SITE_STATUS ];
}
```

### 4.3 I valori di lavoro non sono configurazione

Distinta dalla regola sui profili, e altrettanto importante: **quello che si ricalcola, si sposta o va
misurato sul database dell'ambiente non va nei file di configurazione.** Soglie, cutoff, cursori, ultimi id
lavorati, timestamp dell'ultima esecuzione: quella roba sta in **`var/spool/<qualcosa>/`**.

`var/` è escluso dal deploy, quindi il valore resta locale all'ambiente **per costruzione** — non serve
ricordarsi di non spedirlo, non c'è il modo di farlo. Nei file di configurazione restano solo gli
**interruttori** e i parametri stabili.

Forma tipica: un file per valore, con dentro il solo numero, letto nel runlevel `N5` (è consumo del profilo).
File assente o non parsabile = valore NULL = funzione ferma, che è la posizione sicura: su un ambiente nuovo
la cosa parte spenta senza che nessuno debba ricordarsene. Definisci la cartella come costante accanto alle
altre `DIR_VAR_SPOOL_*` in `_src/_config.php`, non con un `define()` inline nel runlevel.

**Euristica**: se per scrivere quel valore hai dovuto interrogare il database di quell'ambiente, non è
configurazione — è spool.

## Personalizzare un template

Un deploy non tocca un template standard: lo personalizza nella cartella custom con lo stesso percorso
al netto degli underscore, `src/tpl/<nome>/` per `_src/_tpl/_<nome>/` e `src/templates/<nome>/` per
`_src/_templates/_<nome>/`. **Prima** si guarda quale template usa la pagina ( colonna `template` di
`pagine`, o la definizione nel file della pagina ) e che Bootstrap carica ( il suo `css.external` ).
Dentro la cartella custom i file hanno lo stesso percorso relativo di quelli standard:

| cosa si cambia | file custom | effetto |
|---|---|---|
| colori, font, spaziature | CSS con lo stesso percorso di uno di `css.template` ( `css/main.css` ) | **si aggiunge** dopo l'originale ( `page.css.custom` ): solo la differenza |
| una direttiva in piu' ( font, JS esterni ) | `etc/template.add.yaml` / `.add.conf` | si fonde con la configurazione standard |
| la configurazione intera | `etc/template.yaml` / `.conf` | **sostituisce**: da evitare, si preferisce l'`.add` |
| schema, base, include del template | `home.twig`, `ext/main.twig`, `inc/header.twig` | **sostituisce** ( `prependPath`, `_src/_api/_pages.php` ) |
| snippet del core ( `_src/_twig/` ) | `src/twig/` senza underscore | solo dove lo standard lo include con la lista `[ 'inc/x.twig', '_inc/_x.twig' ]` |
| variante per sito o pagina | tema ( `metadati.theme`, `template.theme` ) | CSS in piu' da `css/` o `css/themes/` |

Si copia il meno possibile: un `.twig` o un `template.yaml` copiati non ricevono piu' gli aggiornamenti
dello standard. Si prova fuori produzione con `?t=` `?s=` `?c=` ( `_src/_config/_420.pages.php` ). In
`PROD` Twig compila in `var/cache/twig/` senza ricontrollare i file: dopo un `.twig` cambiato serve
`/task/twig.cache.clean`; `/task/memcache.clean` ( con `?deploy=1` se multisito ) solo se cambia quale
template o schema usa la pagina. Il capitolo completo: `_usr/_docs/_read/155.template.md`,
*personalizzare un template*.

## 5. Mappa rapida task → file

| Cosa vuoi fare | Dove agire |
|---|---|
| Cambiare credenziali DB | `src/shadow.yaml` (mai `config.yaml`) |
| Aggiungere/modificare un runlevel custom | `src/config/NNN.<nome>.php` (serve il gemello standard `_src/_config/_NNN.<nome>.php`) |
| Aggiungere un namespace di configurazione a profili | coppia `N0`/`N5`, vedi §4.2 — mai un file solo |
| Valore che cambia da ambiente ad ambiente | ramo `profiles.<DEV\|TEST\|PROD>` in `config.yaml`/`config.json`, letto da `$cf['<ns>']['profile']` |
| Valore di lavoro (soglia, cutoff, cursore, ultimo id) | `var/spool/<qualcosa>/`, **mai** nei file di configurazione |
| Override di una libreria standard | `src/lib/<nome>.php` (replace), `.add.php` (append) |
| Personalizzare un template ( colori, schemi, configurazione ) | `src/tpl/<nome>/` o `src/templates/<nome>/`, vedi "Personalizzare un template" |
| Snippet o macro Twig del progetto | `src/twig/` ( sostituisce uno snippet del core solo dove lo standard lo include con la lista dei due nomi ) |
| Attivare un modulo standard | creare la cartella `mod/<nome>/` corrispondente a `_mod/_<nome>/` |
| Smoke test di una pagina | `SMOKE_BASE_URL=https://<sito> _src/_sh/_smoke.curl.sh status <path>` |
| Giro di sorveglianza ( login e contenuto ) | `_src/_sh/_smoke.curl.sh sorveglianza https://<sito>`, chiavi `smoke.*` |
| Lanciare i test automatici | `_src/_sh/_codeception.run.sh <unit\|backend\|frontend\|tutte>` |
| Aggiungere un test del progetto | `usr/test/tests/<suite>/<nome>Cest.php` (vedi `_usr/_docs/_read/180.test.md`) |
| Aggiornare dipendenze Composer | `composer update` (dalla root del progetto) |
| Ricostruire la documentazione Doxygen | `_src/_sh/_doxygen.build.sh` |
| Vedere l'ultima richiesta HTTP | `var/log/latest/run.latest.log` |
| Vedere le query MySQL dell'ultima richiesta | `var/log/latest/mysql.latest.log` |

## 6. Anti-pattern da evitare assolutamente

- **Non scrivere niente di nuovo senza aver prima cercato il precedente nel framework.** Una libreria, un
  runlevel, un modulo, un template o uno script inventati da zero mentre ne esistevano venti dello stesso tipo
  sono un errore anche se funzionano — vedi la REGOLA D'ORO in cima a questo file. Il sintomo è un file che non
  somiglia a nessuno dei suoi vicini: nome fuori convenzione, stile diverso, struttura diversa.
- **Da un progetto cliente, NON modificare mai direttamente `/var/www/glisweb.istricesrl.it/` o
  `/var/www/glisdev.istricesrl.com/`.** Le fix al framework vanno passate per il flusso disallineamenti —
  vedi la "Regola fondamentale" in cima a questo file.
- **Non modificare mai un file `_*` senza prima un `stat` e dopo un `stat` di verifica.** Il framework potrebbe
  essere hard-linked con un'altra istanza (oldstable). Vedi sezione hard link in `_claude.framework.md`.
- **Non lasciare materiale di progetto dentro la document root.** Allegati del cliente, specifiche, dump,
  export, screenshot, copie di sicurezza e file di appoggio vanno in `<progetto>/var/<sottocartella parlante>/`,
  un livello sopra `dev/` — e `dev/var/` non è un'alternativa, è sempre sotto la document root. Apache serve
  quello che sta lì dentro. Vedi la "Regola fondamentale" sul materiale di progetto in cima a questo file.
- **Non scrivere in una tabella con una vista statica senza aggiornare la statica.** Una `*_view_static` non
  deve mai disallinearsi dai dati sottostanti ( regola di Fabio, 03/10/2026 ). Le scritture via PHP la
  aggiornano da sole ( `mysqlInsertRow` → `update<X>ViewStatic` / `refreshStaticView()` ); **importatori,
  travasi, script SQL e Python e ogni scrittura diretta** devono aggiornare, sulle righe che toccano, le
  statiche che quelle righe influenzano ( `refreshStaticView( $c, $tabella, $id_o_array_di_id )` e
  `cleanStaticView()` per le righe sparite, oppure lo stesso `REPLACE INTO … SELECT … WHERE id IN (…)` ).
  Il ricalcolo completo di una statica e' **solo per le emergenze**, mai una pianificazione: in produzione,
  con decine o centinaia di migliaia di righe, costa troppo. Caso che l'ha fatta nascere: bernispa connor, le
  statiche mai rigenerate dopo gli import SQL hanno svuotato la tendina fornitori di ricezione e ddt-fornitori.
- **Non committare `shadow.*` files.** Contengono credenziali. Sono già coperti dal `.gitignore` del framework
  e dovrebbero esserlo anche dal `.gitignore` del progetto cliente.
- **Non mettere credenziali in `config.yaml`.** Quel file è committato — usa `shadow.yaml` per ogni cosa
  sensibile.
- **Non mettere in `config.yaml`/`config.json` un valore valido per un ambiente solo.** Quei file si deployano
  identici ovunque: se il valore cambia fra DEV/TEST/PROD va sotto `profiles`, se è un valore di lavoro va in
  `var/spool/`. Vedi §4 — è l'errore più costoso perché non dà alcun segnale finché non deploy.
- **Non schiacciare dichiarazione e attivazione in un unico runlevel.** Un namespace a profili sta nella coppia
  `N0`/`N5`. Il sintomo tipico di averlo sbagliato è ritrovarsi un `define()` inline o un `if( !defined(...) )`
  dentro un file che dovrebbe solo dichiarare default.
- **Non leggere `$cf['<ns>']['<chiave>']` su un namespace a profili.** Si legge da `$cf['<ns>']['profile']`,
  altrimenti stai ignorando `SITE_STATUS` e leggendo l'ambiente sbagliato.
- **Non rinominare/spostare i file `_*` del framework.** Servono al kernel per l'auto-discovery dei custom.
- **Non duplicare le regole del framework** in `CLAUDE.md` del progetto: limitati a override e contesto
  progetto-specifico, lascia il manuale operativo a `_claude.framework.md` e a questa skill.
- **Non far crescere il `CLAUDE.md` di progetto a manuale.** Le trattazioni di dominio vanno in
  `var/personalizzazioni/<area>.md`, rimandate dal `READ.md`; nel `CLAUDE.md` restano regole e trappole
  ( vedi `riferimenti/contesto.md` ).

## 7. Coesistenza con `CLAUDE.md` del progetto

Il template `CLAUDE.md.template` (copiato dal bootstrap) ha come prima riga:

```markdown
@_etc/_claude/_claude.framework.md
```

Questo significa che `_claude.framework.md` viene caricato automaticamente da Claude Code quando apre il
progetto cliente. Se sei in una sessione con `CLAUDE.md` già attivo, il file framework è già in contesto:
**non richiamarlo né rileggerlo**, basta consultarlo per riferimento. Se stai facendo bootstrap di un nuovo
progetto, il `CLAUDE.md` non esiste ancora — in quel caso leggi `_claude.framework.md` manualmente con `Read`.

## Glossario

Le parole del gergo di glisweb che non si capiscono dal nome.

- **vista virtuale**: la vista di una tabella base ristretta a una **classe** di righe, di solito col flag della tipologia
  ( `abbonamenti_view`, `iscrizioni_view` e `tesseramenti_view` su `contratti`; `progetti_produzione` su `progetti`;
  `veicoli_view` sugli `asset` di classe veicolo ). Un modulo che gestisce una sola classe lavora sulla sua vista virtuale e
  scrive sulla tabella base: non si crea una tabella per ogni classe. Non sono viste virtuali le **viste di stato**
  ( `*_attivi_*`, `*_archiviati_*` ), che il canone esclude: lo stato il codice lo filtra sulla vista base.

## 8. Note sulla skill stessa

- Questa skill è distribuita **dentro al repository del framework** (cartella `.claude/skills/glisweb/`). È
  l'unica cartella senza prefisso underscore che è versionata di proposito — deroga consapevole alla regola
  "no underscore = custom = gitignored".
- **Copie fuori dal framework non se ne fanno.** Un progetto senza codice su questa macchina ( il
  deploy gira altrove, come crm.2si.it ) la skill la prende con un **link simbolico**
  `.claude/skills/glisweb -> /var/www/glisweb.istricesrl.it/dev/.claude/skills/glisweb`, non con una
  copia: il 26/10/2026 la copia fatta a mano il 23/09 in crm.2si.it era indietro di un mese, con la
  regola sui disallineamenti rovesciata dal 12/10. Le copie in `prod/` restano indietro finché
  prod non si aggiorna a mano, ed è voluto: seguono il framework che hanno accanto.
- La skill si può migliorare anche da un deploy cliente: `_gw.upgrade.sh` raccoglie `./.claude` fra i
  disallineamenti, e la modifica risale allo standard col giro di riallineamento. Prima e dopo l'Edit si
  controlla `stat` ( inode e `Links:` ), come per ogni file standard: in alcuni deploy il framework è
  hard-linked con altre istanze (vedi `_claude.framework.md` sezione hard link).
- **Il `SKILL.md` tiene le regole e i rimandi, le trattazioni stanno in `riferimenti/`** ( cinque file,
  contesto, documentazione, commenti, job, migrazioni, pulizia delle todo ), lette quando servono: il file del framework, che è nel
  preambolo di ogni sessione, ne tiene solo l'essenziale. Una sezione nuova e lunga va lì, non qui.
- Per testare la skill end-to-end: `mkdir /tmp/test-glisweb && cd /tmp/test-glisweb && git clone <repo> .` poi
  `bash .claude/skills/glisweb/bootstrap.sh` e verifica struttura creata + idempotenza.
