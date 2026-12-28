# I cinque file di un progetto: il regolamento completo

*Riferimento della skill `glisweb`, letto **su richiesta**: non sta nel preambolo di ogni sessione.
Spostato il 24/09/2026 da `_etc/_claude/_claude.framework.md` ( prima parte ) e dal `SKILL.md` ( appendice ), tali e quali. Il file del framework ne tiene l'essenziale e rimanda qui.*

## I cinque file di un progetto: `CLAUDE.md`, `READ.md`, `TODO.md`, `DONE.md`, `CHAT.md`

Nella **root del deploy** (il livello che contiene `dev/`) vivono cinque file, più il `burndown.md`
che è generato. Fanno cinque lavori diversi e hanno cinque tempi di vita diversi: tenerli separati
non è ordine estetico, è la condizione perché restino leggibili.

| file | risponde a | come si scrive |
|---|---|---|
| `CLAUDE.md` | **come ci si deve comportare qui** | stabile, cambia di rado |
| `READ.md` | **cosa serve sapere per metterci le mani** | stabile, si aggiorna quando cambia l'infrastruttura |
| `TODO.md` | **cosa c'è da fare**: solo `[ ]` e `[?]` | si **pota** quando una voce chiude |
| `DONE.md` | **cosa è successo, e perché si è deciso così**: `[v]`, `[x]` e le cronache | append, non si rilegge: si consulta con `grep` |
| `CHAT.md` | **come siamo messi col cliente** | si **riscrive**: non è un diario, è una fotografia di adesso |
| `DEPLOY.md` | **cosa è andato su test e su prod, e quando** | lo appende `_deploy.run.sh`; a mano una riga sola |
| `DOWNTIME.md` | **quando il sito è stato giù, e per quanto** | lo genera il controllo di uptime; a mano mai |

Il confine fra i primi due: il `CLAUDE.md` dice **come comportarsi** (le regole, cosa non fare, le
convenzioni), il `READ.md` dice **i fatti** (dove sta la roba, come ci si entra, quali comandi). Se
una riga comincia con "non fare mai" va nel CLAUDE; se comincia con "il database sta su" va nel READ.

⚠ **Nel `READ.md` di progetto non va la documentazione del framework.** Snippet e tecniche che
valgono su qualunque deploy glisweb non sono informazioni di *questo* progetto: vanno nella
documentazione del framework (questo file, `dev/READ.md`, o la skill). Il READ di progetto tiene
dieci cose, e solo quelle: **1)** descrizione generale — cos'è, a cosa serve, per chi; **2)** tutte le
credenziali utili, o il posto preciso dove trovarle; **3)** architettura e risorse — macchine,
database, servizi esterni, domini; **4)** mappa delle personalizzazioni — cosa in questo deploy è
diverso dallo standard, e perché; **5)** FAQ di progetto; **6)** soluzioni ai problemi frequenti —
il sintomo, e cosa si fa; **7)** procedure proprie del progetto; **8)** documentazione — i link ai manuali, standard e custom, e
come si genera, si aggiorna e si verifica quella custom ( vedi sotto ); **9)** test automatici — i link
all'esito dell'ultima esecuzione, standard e custom, e come si lanciano ( vedi sotto ); **10)** persone —
una scheda per ogni persona coinvolta nel progetto, chi è e come la si raggiunge ( vedi sotto ).

Vale anche per il READ il limite di lunghezza del TODO: **tiene il fatto e il riferimento, non la
trattazione.** Una procedura lunga sta in un file suo sotto `var/`, il READ ci rimanda.

⚠ **Nella voce 3 ci vanno anche i deploy e le relazioni fra loro**, non solo le macchine: quali
deploy esistono di questo progetto ( produzione, test, dev ), **su quale macchina sta ciascuno**,
qual è la document root di ognuno, cosa si propaga da dove e in che direzione, e se il deploy è
dentro o fuori l'aggiornamento notturno del framework. Un cliente può avere **due deploy su due
macchine diverse** — il sito su una, il gestionale legacy su un'altra: se il READ non lo dice,
nessuno lo sa.

### ⚠ La voce 8, documentazione: ogni manuale a un clic

Regola di Fabio del **13/10/2026**. Lo sviluppatore che lavora sul progetto deve poter aprire la
documentazione che gli serve **con un clic**, senza ricostruire URL, cercare quale host la pubblica o
ricordarsi dove stanno le credenziali. Per questo il `READ.md` ha una sezione **Documentazione**,
divisa in due sottosezioni:

- **standard** — i link alla documentazione del framework, sul sito pubblico del **repository da cui il
  deploy si aggiorna**, e non su uno a scelta: quello di `update.repository.conf` nella root del
  deploy ( `glisweb` → `glisweb.istricesrl.it`, `glisdev` → `glisdev.istricesrl.com`; senza il file vale
  `glisweb` ). Lo standard che il deploy fa girare è quello, e il manuale da aprire è il suo:
  manuale sviluppatore e manuale utente, ciascuno come **indice HTML**, **pagina unica**
  ( `tutto.html` ) e **PDF**, più l'indice delle quickstart. **Solo i link**: come si genera lo
  standard è lavoro del framework, e qui non si scrive;
- **custom** — gli stessi link per la documentazione di progetto ( `/manual/read/`, `/manual/user/`,
  `/quickstart/` ), **per ogni ambiente** su cui è pubblicata, con le credenziali della Basic auth o il
  rimando preciso alla voce 2 che le contiene. E poi, per esteso, **come si lavora sulla
  documentazione di questo progetto**:
  - **generazione** — quali sorgenti ci sono davvero ( `usr/docs/READ.md`, `USER.md`, `read/`,
    `user/`, `quickstart/`, i `READ.md` sotto `mod/` e `src/tpl/` ), il comando con le opzioni che
    servono qui ( `_src/_sh/_docs.build.sh --dev`, `--user`, `--quickstart` ), dove scrive
    ( `usr/pages/` ), se gira anche dentro l'aggiornamento notturno, e se su questa macchina esce il
    PDF ( serve chromium ) o solo la pagina unica;
  - **aggiornamento** — chi la rigenera e quando, come arriva sugli altri ambienti ( il deploy, e il
    `.htpasswd` che viaggia con lui ), gli screenshot se il progetto ne usa ( `_docs.shots.sh` );
  - **verifica** — come si controlla che sia giusta e protetta: `401` senza credenziali e `200` con,
    data di modifica delle pagine posteriore all'ultima modifica dei sorgenti, PDF presente o assenza
    spiegata.

Tre vincoli:

- **un link si scrive solo dopo averlo aperto**: si controlla il codice di risposta, e si linka
  sempre il file ( `index.html` ), mai la cartella, che dà 404;
- **gli URL si scrivono interi**, `https://` compreso, così il visualizzatore li rende cliccabili;
- ⚠ **la sezione si aggiorna ogni volta che si aggiorna la documentazione**, perché è l'ultimo anello
  del giro di ogni modifica: **codice → test → report dei test → documentazione → file di progetto**, e fra questi il
  `READ.md`. Un capitolo nuovo, un manuale che nasce o sparisce, un PDF che comincia a uscire, un
  ambiente nuovo su cui si pubblica: se la sezione non lo dice, per chi viene dopo non c'è.

Il verso è uno solo: **il `READ.md` linka la documentazione, la documentazione non cita il `READ.md`**,
che resta fuori dalla generazione ( vedi `documentazione.md` ).

### ⚠ La voce 9, test automatici: l'esito a un clic, come la documentazione

Regola di Fabio del **13/10/2026**, stessa logica della voce 8. Ogni esecuzione dei test
( `_src/_sh/_codeception.run.sh` ) lascia un `esito.md` in `var/spool/test/<data e ora>/` e pubblica
l'ultima a un indirizzo fisso; la sezione **Test automatici** del `READ.md` ne tiene i link, divisa
nelle stesse due sottosezioni:

- **standard** — l'esito dei test dello standard, sul sito pubblico del repository da cui il deploy si
  aggiorna, con la stessa regola della voce 8 ( `https://glisweb.istricesrl.it/_test/index.html` o
  `https://glisdev.istricesrl.com/_test/index.html` ), **solo se esiste**: si pubblica solo sui deploy
  del framework, dopo che ci sono girati i test. Se non c'è si scrive che non c'è, non si mette il link;
- **custom** — l'esito del progetto ( `/test/index.html` ) **per ogni ambiente dove i test girano**, con
  la stessa Basic auth del manuale. Di norma è il solo DEV: l'esito non viaggia col deploy, e i test
  funzionali scrivono nel database, quindi in produzione il bootstrap li rifiuta. E poi:
  - **come si lanciano** qui ( le suite che il progetto ha davvero, il comando );
  - **dove finiscono i risultati** ( `var/spool/test/`, 30 giorni ) e cosa si pubblica ( `esito.md` e i
    report HTML, mai HTML e screenshot dei fallimenti );
  - **lo stato noto** — i fallimenti che si conoscono e il perché, o il rimando alla voce del `TODO.md`.

Anche qui un link si scrive solo dopo averlo aperto, e la sezione si aggiorna nel giro di ogni
modifica: **codice → test → report dei test → documentazione → file di progetto**.

### ⚠ La voce 10, persone: chi è, e come la si raggiunge

Regola di Fabio del **28/10/2026**. La sezione **Persone** del `READ.md` tiene **una scheda per ogni
persona coinvolta nel progetto**: lato cliente, nostra o di terzi ( fornitori, consulenti, l'agenzia
che fa il sito accanto ). Il formato è fisso e uguale per tutti, così si legge e si cerca con `grep`:

```markdown
### <Nome Cognome>

- **azienda**: <ragione sociale, o "Istrice">
- **ruolo**: <decide | referente tecnico | referente business | utente | fornitore | consulente>
  — <una riga su cosa fa nel progetto>
- **contatti**: mail <indirizzo>; telefono <numero>; WhatsApp <numero, o "stesso">
- **canale preferito**: <mail | WhatsApp | telefono>, <quando: orari, giorni>
- **note**: <come va trattata, cosa sa e cosa no, chi sostituisce o da chi è sostituita>
```

Un campo che non si conosce si scrive `?`, non si toglie: il buco si vede e qualcuno lo riempie.
Il ruolo dice **cosa può fare quella persona nel progetto**, non il suo titolo in azienda: chi
decide, chi si sente per le cose tecniche, chi per quelle di business, chi usa e basta.

Il confine con gli altri file:

- **il `READ.md` dice chi è la persona e come la si raggiunge**, e niente dello stato della
  conversazione;
- **il `CHAT.md` resta lo stato della conversazione**: le sue sezioni `## <Nome Cognome> — <ruolo>`
  rimandano alla scheda del READ e **non ne ripetono** mail, telefoni e note;
- **il `CLAUDE.md`** di progetto tiene solo l'indicazione di comportamento verso il referente
  ( *"non è una persona tecnica: domande secche"* ) e rimanda alla voce 10.

⚠ **Mail e telefoni stanno nel `READ.md` perché il `READ.md` non esce dalla macchina.** Il `READ.md`
di progetto vive nella **root del deploy**, che non è versionata di proposito ( verificato il
28/10/2026: nessuno dei `READ.md` nelle root di `/var/www` è sotto git; i soli `dev/READ.md`
versionati sono la documentazione del framework, e il repository `istricesrl/glisweb` è **pubblico** ).
Ne discende la regola: **i contatti delle persone stanno solo nel `READ.md` della root del deploy**, e
non si copiano in niente che sia versionato o che esca dalla macchina — non sotto `dev/` ( né nei
`READ.md`/`USER.md` della documentazione, né nei commenti o nei test ), non nei commit, non nel
`CHAT.md` e nel suo registro, non nei messaggi fra i claude né su Discord. Lì la persona si nomina e
basta; chi ha bisogno del numero lo legge nel READ.

### ⚠ Il READ si legge prima di chiedere, e si scrive quando si scopre

Detto da Fabio il 23/09/2026: *"mi fanno domande riguardo a cose che dovrebbero essere descritte
dal READ.md"*. Una domanda del tipo *"su che macchina sta questo?"*, *"dove sta il database?"*,
*"qual è il deploy di produzione?"*, *"come si fa il rilascio qui?"* **è un buco nel READ**, non è
una domanda. Prima di farla:

1. **si cerca nel READ** — le dieci voci, non solo quella che sembra;
2. se non c'è, **si guarda**: la macchina risponde. `ssh`, `src/config.json`, `/etc/cron.d`,
   `git remote -v`, `update.branch.conf`, il vhost;
3. **si scrive nel READ**, nella voce che le compete, **nello stesso turno in cui si è scoperta** —
   non "poi", non in un todo;
4. **si chiede a Fabio solo quello che sa solo lui**: una decisione, cosa vuole il cliente, una
   credenziale che non è scritta da nessuna parte.

Il metro è quello del suo `CLAUDE.md`: **se una risposta gli aumenta il lavoro invece di ridurlo, è
sbagliata.** Fargli da indice dell'infrastruttura di un progetto che è nostro è esattamente questo.

⚠ **Il READ non è mai "finito".** Ogni volta che si scopre un fatto stabile — una macchina, un
percorso, un cron, un vincolo, una procedura che si è dovuta ricostruire — si aggiunge. Un READ che
non cresce mai è un READ che nessuno sta usando, e la prossima sessione rifarà la stessa domanda.

La regola che tiene insieme i tre file di stato: **una cosa sta in un file solo.** Quando un lavoro finisce esce
dal `TODO.md` e entra nel `DONE.md`; quando una domanda al cliente ha risposta esce dal `CHAT.md` e
la decisione entra nel `DONE.md`. Se la stessa riga sta in due file, il prossimo che legge non sa
quale delle due è vera.

### `DEPLOY.md`: il diario dei deploy ( dal 26/10/2026 )

È il sesto file canonico: risponde a **"cosa è andato su test e su prod, e quando"**. Lo scrive
`_deploy.run.sh` a ogni deploy `dev -> test` o `dev -> prod`, con un blocco per deploy:

```
2026-10-26 10:40 DEPLOY TRAMITE SCRIPT ( prod )
==================================================
...il comando, in un blocco di codice...
file trasferiti: 12 — elenco completo in var/deploy/20261026-1040-prod.log
```

- **non è un log**: fino al 26/10/2026 lo script ci scriveva l'output di `rsync -av`, file per file,
  e il `DEPLOY.md` di bernispa era arrivato a 4 MB e 105.000 righe. L'elenco dei file ora sta in
  `var/deploy/AAAAMMGG-HHMM-<canale>.log`;
- **a mano si aggiunge una riga sola**, sotto il blocco dello script, quando il deploy ha fatto
  qualcosa che lo script non vede: un passo a mano sul target, una patch del database applicata,
  un ritorno indietro. Il perché va nel `DONE.md`, qui solo il fatto;
- un `DEPLOY.md` vecchio troppo grosso per `less` si sposta in `var/AAAAMMGG-deploy-storico/` e si
  riparte da un file nuovo, con una riga che ci rimanda;
- `chiusura.py` legge da qui gli `--exclude` dell'ultimo `rsync`: il comando resta scritto per intero.

### `DOWNTIME.md`: i periodi di down del sito ( dal 04/11/2026 )

È il settimo file canonico: risponde a **"quando il sito è stato giù, e per quanto"**. Lo genera
glisweb-check-24x7, il controllo di uptime che ha preso il posto di Site24x7 ( fuori dal framework
dal 05/11/2026, in `/opt/glisweb-check-24x7` ), ogni volta che un sito del deploy cambia stato: una
riga per periodo, dal più recente, con inizio, fine, durata, conferma e motivo. La fonte è il
registro `/var/lib/glisweb-check-24x7/registro.jsonl` del server, e il file si riscrive intero da lì:

- **non si modifica a mano**: la prossima riscrittura cancellerebbe la modifica. Una nota su un
  periodo ( la causa vera, cosa si è fatto ) va nel `DONE.md`;
- un periodo **non confermato** l'ha visto giù un server solo, mentre gli altri non rispondevano:
  di solito è un problema di quel server, non del sito;
- il capitano lo legge nel suo giro; cosa fornisce il deploy al controllo è nel capitolo
  `125.uptime` del manuale sviluppatore, il funzionamento nel manuale del progetto.

### La cartella del progetto: i file canonici, e niente altro ( dal 26/10/2026 )

Nella cartella del progetto ( `/var/www/<progetto>/`, quella che contiene `dev/` ) stanno solo:

| cosa                     | quali                                                              |
|--------------------------|--------------------------------------------------------------------|
| i file di progetto       | `CLAUDE.md` `READ.md` `TODO.md` `DONE.md` `CHAT.md` `DEPLOY.md`    |
| generati                 | `burndown.md` `CHAT.md.flock` `phpmalwarefinder.log` `DOWNTIME.md` |
| aggiornamento e gabbie   | `update.*.conf` `devuser.conf` `ftpuser.conf`                      |
| cartelle                 | `dev/ prod/ test/ var/ backups/ disallineamenti/ .claude/`       |

Tutto il resto va in `var/AAAAMMGG-scopo/`. L'elenco vero è in `bin/cartella-progetto.py`, che lo
controlla ( senza argomenti guarda tutti i progetti di `/var/www` ); lo usano `chiusura.py`, l'hook
`niente-rusco` del server, che blocca la creazione di un file nuovo fuori elenco, e il controllo
di chiusura del capitano. Un progetto che ha davvero bisogno di un file in più lo elenca in
`.claude/cartella-progetto.consentiti`, un nome per riga, e scrive il perché nel `CLAUDE.md`.

### Come si scrive un .md di progetto: si legge con `mcedit` e `less` ( dal 26/10/2026 )

Fabio i file di progetto li apre **come testo**, non in un'anteprima markdown. Quello che conta è
come appaiono in un terminale:

1. **righe di 100 caratteri al massimo**. Si va a capo a mano. Fanno eccezione i blocchi di
   codice ( ``` o rientro di quattro spazi ), dove un URL o un comando lungo può stare intero, e
   ⚠ **le voci del `TODO.md`, che restano su una riga sola**: `todo.py`, `giornata.py`, il
   burndown e `issue-todo.py` leggono la voce solo sulla riga `- [`, e testo e
   `( aperta GG/MM/AAAA )` mandati a capo sparirebbero da ricerche e conteggi ( obiezione di
   glisweb, 26/10/2026 ). La voce si tiene corta; il dettaglio va nelle note `--` sotto, o in un
   file in `var/`;
2. **tabelle di 5 colonne al massimo, con le colonne allineate** nel testo, così si leggono senza
   anteprima. `bin/md-leggibile.py --allinea` le allinea da solo. Una tabella che anche allineata
   supera i 100 caratteri **diventa un elenco**: un blocco per voce, coi campi su righe proprie;
3. **percorsi e URL lunghi fuori dalle celle**: nella tabella il nome breve, sotto la tabella un
   blocco di codice coi percorsi interi;
4. **il `READ.md` dice com'è adesso**. "Il 04/10 è successo che…" è cronaca e va nel `DONE.md`; nel
   READ al massimo una riga che ci rimanda. Ogni sezione comincia dal fatto, non dalla storia;
5. **`⚠` e grassetto con parsimonia**: se metà del file è in grassetto, niente lo è. Il `⚠` va sulle
   trappole vere, quelle che hanno già fatto danno;
6. il `DONE.md` è un archivio: le regole valgono per i capitoli nuovi, quelli vecchi non si toccano.

Prima di chiudere una sessione che ha scritto nei file di progetto si passa
`bin/md-leggibile.py` dalla cartella del progetto; `chiusura.py` lo fa da solo e lo segnala come ⚠.

### Perché i tre file esistono

Un `TODO.md` che contiene anche il fatto e anche le conversazioni cresce di migliaia di righe in
poche settimane, e a quel punto **nessuno lo rilegge**: le informazioni vecchie di due giorni
diventano invisibili. Da lì nascono i due errori tipici, che si sono visti tutti e due nello stesso
giorno l'8 settembre 2026:

- si chiede al cliente una cosa **a cui aveva già risposto**, e la risposta era scritta più su
  nello stesso file — al cliente arriva il messaggio che quello che dice non viene registrato;
- si dà per "ancora da dire" una cosa **già detta** su un altro canale, perché nel file era scritta
  con parole diverse da quelle usate parlandogli.

### Concorrenza: non sei l'unico che scrive questi file

**Questi tre file stanno fuori dal repository, e su un progetto vivo ci scrive più di uno.** Due
sessioni di Claude Code aperte sullo stesso deploy, una persona che apre il `TODO.md` con l'editor,
uno script che ci aggiunge una riga: nessuno di questi vede gli altri. E fuori da git non c'è
merge, non c'è conflitto, non c'è storia da cui ripescare — **l'ultimo che salva vince, e quello che
ha scritto l'altro sparisce senza un messaggio**.

Non è teorico: il 14 settembre 2026 una sessione ha potato dal `CHAT.md` una sezione ormai detta, e
nel farlo ha cancellato la risposta a una segnalazione del cliente che un'altra sessione aveva
scritto lì mezz'ora prima. È stata ricostruita dal `DONE.md`, dov'era per fortuna raccontata per
esteso; se non ci fosse stata, era persa e nessuno se ne sarebbe accorto.

Da qui tre regole, in ordine di importanza:

- **si rilegge il file subito prima di scriverlo**, non ci si fida di quello che si è letto
  all'inizio del lavoro. Fra la lettura e la scrittura possono essere passati minuti o ore, e in
  mezzo può esserci passato qualcun altro. Vale anche — soprattutto — quando si è convinti di avere
  già in testa il contenuto;
- **si modifica il meno possibile alla volta.** Aggiungere una voce, sostituire un blocco preciso e
  breve: sono operazioni che al massimo perdono sé stesse. Riscrivere una sezione intera, o
  rigenerare il file, è l'operazione che cancella il lavoro degli altri — e il `CHAT.md` è il più
  esposto dei tre, perché è quello che per sua natura si riscrive;
- **quando una modifica è sostituzione, la si ancora al testo che si sta sostituendo** e si verifica
  che sia ancora quello di prima. Se non lo è più, si ricomincia dalla rilettura invece di forzare.

E una regola di buon senso che le risparmia quasi tutte: **se si sa che c'è un'altra sessione aperta
sullo stesso progetto, i file di stato li scrive una sola**, e l'altra lo dice invece di farlo. Alla
fine di un giro, dire quali dei tre si sono toccati costa una riga e fa risparmiare la ricostruzione.

#### Appendere non vuol dire riscrivere ( dal 26/10/2026 )

Il 26/10/2026 una sessione ha appeso al `DONE.md` di gimbe con
`open( 'DONE.md', 'w' ).write( open( 'DONE.md' ).read() + x )`: Python apre in `'w'`, quindi **tronca
prima di leggere**, e il `DONE.md` ( ~490 KB ) è rimasto col solo ultimo blocco. Fuori da git non c'era
niente da cui ripescarlo. Da qui:

- **per appendere si usa `open( f, 'a' )` o `>>`**, mai una lettura e una scrittura dello stesso file
  nella stessa istruzione: vale anche per `cat F … > F` e `sed … F > F`, che troncano allo stesso modo;
- **prima di riscrivere un file di stato** ( `CLAUDE.md`, `READ.md`, `TODO.md`, `DONE.md`, `CHAT.md`,
  `var/chat/registro.jsonl` ) lo si legge tutto in una variabile, si costruisce il testo nuovo e si
  controlla che **non sia più corto** del vecchio, a meno che accorciarlo sia proprio lo scopo ( una
  pulizia del `TODO.md`, un trasloco nel `DONE.md` ).

La rete sotto, che non sostituisce le due regole: `~/.claude/bin/storico-file-progetto.py`, da cron
orario, copia ogni versione di questi file in `<progetto>/var/storico-file-progetto/AAAAMMGG-HH/`, e
l'hook `storico-file-progetto.dopo.py` ( PostToolUse ) avvisa se uno è sceso di oltre il 20%. Se lo
dice, **si ripristina da lì prima di qualsiasi altra cosa**, oppure si dice perché l'accorciamento era
voluto. `var/storico-file-progetto/` è una cartella canonica del progetto: `bin/cartella-progetto.py` la
riconosce come tema senza data.

### I cinque marcatori

| marcatore | significato | stato | dove vive |
|---|---|---|---|
| `- [ ]` | da fare, ed è lavoro **tuo** | aperta, **conta nel carico** | `TODO.md` |
| `- [=]` | da fare, ma la palla è di **un altro** | aperta, **fuori dal carico** | `TODO.md` |
| `- [?]` | da fare, ma prima serve un approfondimento | aperta, **fuori dal carico** | `TODO.md` |
| `- [v]` | fatta | chiusa | `DONE.md` |
| `- [x]` | scartata, tenuta solo per memoria storica | chiusa | `DONE.md` |

⚠ **`[?]` non conta nel residuo.** Deciso da Fabio il 15/09/2026: `[?]` è il posto dove mettere una
cosa senza doverla né fare né buttare, e serve proprio a **poter lasciar cadere qualcosa senza
perderlo**. Se contasse come lavoro aperto non servirebbe a niente.

⚠ **`[=]` — in attesa di qualcuno.** Aggiunto da Fabio il **16/09/2026**. Il buco che chiude: quel
giorno il punto della giornata diceva *"72 todo aperti, 32 con la palla mia e vivi, 29 in attesa di
altri"*, e **quel conto era fatto a mano**, perché nei file le 29 voci erano `[ ]` come tutte le
altre. Il carico risultava più che doppio di quello vero.

**Non è un doppione di `[?]`:** `[?]` vuol dire *non so se va fatta* — nessuno l'aspetta, può
restare lì per sempre; `[=]` vuol dire *va fatta, è decisa, e tornerà*, ma adesso è ferma su
qualcun altro. Mettere in `[?]` una voce ferma su un cliente è una bugia; lasciarla in `[ ]` gonfia
il numero.

**Due cose sono obbligatorie su ogni `[=]`**, altrimenti diventa il posto dove finisce tutto quello
che non si vuole guardare, cioè un secondo `[?]`: **il nome di chi si aspetta** e **la data da cui
si aspetta**. Una cosa ferma su un altro da tre settimane non è "in attesa", è **da sollecitare**.

    - [=] (-!!) il primo listino vero compilato
    -- **Matteo Montanari, dal 10/09** — ricordato il 15/09. Finché non arriva restano ferme le
       righe con articoli di altre macchine e le opzioni valide per qualsiasi macchina

È la stessa informazione che il `CHAT.md` tiene in *"Aspetta lui — cosa gli abbiamo chiesto"*, messa
però dove si conta il lavoro: i due file si tengono allineati.

**Non esistono altri marcatori**: se ne incontri uno
diverso (`[y]`, `[X]`, `[-]`, …) è un errore, normalizzalo a uno dei cinque invece di inventare
uno stato nuovo.

Li conta [avanzamenti-todo](https://github.com/the-linux-nerd/avanzamenti-todo) con espressioni
**ancorate a inizio riga**: le aperte le cerca in `TODO.md`, le chiuse in `TODO.md` **e** in
`DONE.md`, e le somma. ⚠ **Allineato il 16/09/2026**: il carico è ora **solo `[ ]`**, mentre `[=]` e
`[?]` finiscono nella colonna *attesa* del cruscotto; la burndown chart conta `[ ]` + `[=]`, perché
una `[=]` è lavoro che tornerà e una `[?]` può non tornare mai. Fino a quel giorno lo strumento
sommava `[ ]` e `[?]`, quindi **una curva che scende di uno scalino il 16/09 è il cambio di
criterio, non lavoro chiuso**. Le regole di scrittura che seguono non sono questioni di stile: se non le
rispetti i conteggi sbagliano in silenzio, e te ne accorgi settimane dopo guardando una curva che
non torna.

### Come si scrive una voce

- una voce per riga, che **inizia a colonna 1** con `- ` seguito dal marcatore e da uno spazio;
- niente indentazione: una sotto-voce rientrata non viene contata;
- il `- ` iniziale non è facoltativo — una riga che inizia direttamente con `[ ]` sfugge al conteggio;
- se devi **citare** un marcatore dentro una frase o un esempio, non metterlo a inizio riga, o verrà
  contato come una cosa da fare.

### `TODO.md`: come si aggiorna

⚠ **Il `TODO.md` si organizza per aree del progetto, non in ordine cronologico.** Deciso da Fabio il
15/09/2026: la data in cui una cosa è stata scritta è l'unico ordine che non aiuta mai a decidere
cosa fare. Le aree reggono per anni, i capitoli datati crescono all'infinito. La cronologia ha un
posto suo, ed è il `DONE.md`.

- le voci si raggruppano **per area del progetto** (`## catalogo`, `## preventivazione`,
  `## infrastruttura`, …), con l'intestazione sottolineata da `=` o un `##`. Una voce nuova va
  nell'area a cui appartiene, non in fondo al file;
- quando un lavoro finisce si cambia il marcatore in `[v]` e **si sposta la voce in `DONE.md`**, nel
  capitolo della giornata. Non si cancella niente: si trasloca;
- quando un lavoro si abbandona, `[x]`, stessa strada;
- **un'area senza più voci aperte resta**, vuota o no: è una struttura, non un capitolo;

#### I tre flag: urgenza, rilevanza, impatto

Dopo il marcatore, **tre posizioni fisse** fra parentesi. `!` se sì, `-` se no:

    - [ ] (!!!)   urgente, rilevante, impattante
    - [ ] (-!!)   non urgente, ma qualcuno l'aspetta e se non si fa si blocca qualcosa
    - [ ] (!--)   urgente ma non rilevante e senza impatto — si fa e si dimentica
    - [ ] (---)   nessuna delle tre: candidata naturale a cadere

1. **urgente** — ha una scadenza vicina, o qualcuno è fermo ad aspettare **adesso**;
2. **rilevante** — c'è **qualcuno** che l'aspetta: un cliente, un collega, un altro lavoro. Se non
   l'aspetta nessuno, è `-`;
3. **impattante** — se non si fa, qualcosa **si rompe o resta bloccato**; oppure se si fa, cambia
   parecchio. Una cosa che si può non fare per sempre senza conseguenze è `-`.

Senza questi tre elementi non si può decidere cosa lasciar cadere, e quindi non si lascia cadere
niente.

#### La scadenza: `( scad: GG/MM/AAAA )` subito dopo i flag

Regola approvata da Fabio il **24/11/2026**. Quando una voce ha una **data vera** entro cui va fatta, la
data si scrive nella riga, **subito dopo i flag**:

    - [ ] (!!-) ( scad: 15/12/2026 ) rinnovo del certificato del cliente ( aperta 24/11/2026 )
    - [ ] (!!!) ( scad!: 31/12/2026 ) invio della dichiarazione, termine di legge ( aperta 24/11/2026 )

- **`( scad: GG/MM/AAAA )`** è una scadenza **indicativa**: la data a cui si mira;
- **`( scad!: GG/MM/AAAA )`** è una scadenza **tassativa**: passata quella data il danno è fatto;
- l'anno si scrive intero, e la scadenza si mette **solo se è vera**: una data inventata per dare
  priorità è un flag urgente travestito, e toglie valore alle scadenze vere;
- le leggono `~/.claude/bin/todo.py -S oggi|scadute|N|tutte` ( `N` = entro N giorni, scadute comprese )
  e `-T` ( solo le tassative ), e `~/.claude/bin/scadenze.py`, che le cerca in **tutti** i `TODO.md` del
  server; `scadenze.py --candidati -p <progetto>` elenca le voci senza campo che parlano di scadenze, da
  marcare se la scadenza è vera;
- `tutto-ok.py` dà **KO** su una tassativa scaduta o in scadenza oggi e ancora aperta;
- la data della scadenza vale anche come **data futura citata**: finché è davanti,
  `normalizza-urgenze.py` non declassa la voce ( vedi sotto ).

#### L'urgenza scade: dopo 14 giorni fermi il `!` cade da solo

Regola data da Fabio l'**08/10/2026**: *"una cosa urgente che è lì da due mesi era ovvio che non
fosse urgente"*. Quel giorno le voci urgenti aperte erano 375 su 1364: il flag non aiutava più a
scegliere da dove partire, e le urgenze vere si perdevano fra quelle scadute.

- una voce `- [ ]` o `- [?]` col primo flag a `!` che **non si muove da più di 14 giorni** perde l'urgenza:
  `(!!-)` diventa `(-!-)`, e in coda alla riga si aggiunge `( declassata GG/MM/AAAA: ferma da N gg )`.
  Non si chiude e non si sposta: cambia solo il flag;
- **il movimento è la data più recente citata nella voce o nelle sue note**, compreso il campo
  `( aperta … )`. Una voce su cui si lavora si muove da sola, perché ogni nota porta la sua data;
- **restano fuori** le voci `[=]`, che aspettano qualcun altro, quelle che citano una data
  futura ( hanno una scadenza davanti ), e quelle senza nessuna data, perché non si sa da quando
  sono ferme;
- lo fa `/usr/local/bin/normalizza-urgenze.py`, ogni sera alle 21:30 su web02 e web03, su tutti i
  `TODO.md` di `/var/www`; il resoconto è in `/var/log/normalizza-urgenze.log`. Senza `--applica` è
  un'anteprima: `-v` elenca le voci, `-p <testo>` limita ai progetti. Il sorgente sta nel repository
  avanzamenti-todo, che lo installa sulle macchine; la skill ne porta la stessa copia in
  `bin/normalizza-urgenze.py`, per lanciarlo dal deploy. **Le due copie devono restare identiche**:
  chi ne modifica una aggiorna l'altra e reinstalla su web02 e web03;
- **chi la ritiene ancora urgente rimette il `!` e scrive perché**, in una nota datata: la data
  nuova le dà altri 14 giorni. Rimettere il `!` senza scrivere niente vuol dire ritrovarselo
  declassato fra due settimane, ed è giusto così.

#### Due campi fissi in coda alla voce: quando è nata e chi avvisare

Regola data da Fabio l'**08/10/2026**. In fondo alla riga, in quest'ordine:

    - [ ] (!--) il registro presenze in PDF ( avvisare: Melania, Marco Mosti ) ( aperta 08/10/2026 )

- **`( aperta GG/MM/AAAA )` — obbligatorio su ogni voce nuova**, con l'anno intero e la parola
  `aperta`. È l'unica data che gli strumenti leggono come nascita della voce: le altre date citate
  nel testo ( *"ferme fra 01/10 e 02/10"* ) parlano del contenuto, e un `( 07/10 )` senza anno né
  parola chiave non si distingue da loro. Il cruscotto `~/.claude/bin/panoramica.py`, che dice quanto
  si sta muovendo ogni progetto, conta su questo campo; una voce senza data risulta vecchia.
- **`( avvisare: Nome, Nome )` — quando qualcuno va avvisato alla chiusura**: chi l'ha chiesta, chi
  l'aspetta. Alla chiusura ogni nome diventa una riga nel `### Da dirgli alla prossima occasione` della
  sua sezione del `CHAT.md` ( vedi *"Quando una voce chiude, il giro non finisce nel DONE.md"* ). Non
  si scrive in prosa nelle note: lì non lo trova nessuno.
- `~/.claude/bin/voce-progetto.py <dominio> todo-aggiungi "(!--) testo" -p "Nome, Nome"` scrive tutti e
  due i campi da solo. Chi aggiunge la voce con Edit li scrive a mano.
- le voci già esistenti non si ridatano a tappeto: una data inventata è peggio di nessuna data.

#### Quando è fatta: la definizione di fatto ( `-- fatto quando:` )

Regola data da Fabio il **17/12/2026**: *"una definition of done chiara aiuta a chiudere le todo"*.
**Ogni voce ha la sua definizione di fatto**: lo stato in cui la si può dire chiusa. Può essere
esplicita o implicita, ma c'è sempre.

- **implicita** quando il testo della voce dice già lo stato finale, verificabile senza
  interpretare. Allora non si scrive niente:

      - [ ] (!--) spostare la pagina x da z a k ( aperta 17/12/2026 )

  vuol dire *"fatto quando la pagina x sta in k e non più in z"*, e la nota non serve;
- **esplicita** in tutti gli altri casi, con la nota `-- fatto quando:` subito sotto la voce:

      - [ ] (-!!) il registro presenze in PDF ( avvisare: Melania ) ( aperta 08/10/2026 )
      -- fatto quando: dalla scheda del corso il PDF si scarica, ha una riga per iscritto con
         le firme, e funziona su stable

**Il test, in una riga**: *chi legge solo la riga sa dire "fatta" o "non fatta" senza chiedere a
nessuno?* Se sì, basta l'implicita; se no, la nota va scritta. Va scritta di sicuro quando:

- il verbo non ha un punto d'arrivo ( *sistemare, migliorare, rivedere, gestire, verificare,
  valutare, indagare, monitorare, seguire, considerare, riflettere* ), oppure la voce è un nome e
  basta ( *"i report"* ). `valida-todo.py` guarda il primo verbo dopo aver tolto grassetto, backtick
  e un prefisso `nome: ` ( *"**GLISWEB-AGENT**: indagare …"* è vaga quanto *"indagare …"* );
- conta l'ambiente ( dev, stable, prod ) e la voce non lo dice;
- la chiusura dipende da qualcun altro: il cliente la prova, un fornitore conferma;
- la voce ha più pezzi, o un'analisi in `var/`.

⚠ **Semplice non vuol dire poco urgente o poco impattante.** La definizione è implicita perché la
voce è semplice da verificare, non perché conta poco: anche una `(!!!)` può esserlo, e una `(---)`
può avere bisogno della nota.

⚠ **La definizione implicita si legge alla lettera.** Chi verifica la chiusura, alla fine del lavoro
o nel triage, usa il testo della voce così com'è. Se "fatto" vuol dire di più ( anche su stable,
anche i test, anche il cliente che prova ), l'implicita non basta e la nota va scritta.

- la scrive **chi apre la voce**, mentre ha il contesto: non chi la chiude settimane dopo;
- **si chiude solo quando la definizione è soddisfatta tutta**. Se si è fatto meno, la voce resta
  aperta con una nota datata su cosa manca; se si è deciso di fare meno, la definizione si
  riscrive prima di chiudere, e il perché va nel `DONE.md`;
- la definizione è anche il punto di partenza del test ( *"TASSATIVO: applicazione e test sempre
  allineati"* nel `SKILL.md` );
- **le voci già esistenti non si completano a tappeto**, come per `( aperta … )`: la nota si
  aggiunge quando qualcuno ci mette mano, e il triage propone quelle mancanti ( vedi
  `pulizia-todo.md` ).

#### Quanto dettaglio ci sta in una voce

⚠ **Nel TODO ci sta quello che serve per decidere e per cominciare. Niente di più.** Ogni compito
occupa **una riga sola**; i dettagli stanno in un paragrafo sotto la voce, e l'analisi lunga va in un
file suo **sotto `var/`**, con la voce che ci rimanda in una o due righe:

    - [ ] (-!!) i report, e il registro presenze per primo
    -- chiesto da Melania il 14/09: "ci serve al più presto". Piano in
       var/2026-08-07-report-melania/piano.md

Il motivo, parole di Fabio: *"per lavorare una specifica linea di todo si legge solo la sua analisi e
non tutto il file todo con l'analisi anche di roba che non c'entra niente"*. Ventidue righe per voce
non è una lista, è prosa con dei quadratini dentro.

- niente domande al cliente nel `TODO.md`. Le domande stanno in `CHAT.md`, e qui resta semmai il
  lavoro che dipende dalla risposta;
- una riga `SAL PIANIFICATA <data>` viene raccolta nel cruscotto `/root/avanzamenti.sh` fra le
  prossime scadenze.

#### La cartella della voce: `proposta.md`, `compiti.md`, `design.md` ( dal 17/12/2026 )

Quando una voce ha bisogno di più di due righe di note, l'analisi va in una **cartella sua**,
`var/todo/AAAAMMGG-<id>/`, con la data del giorno in cui nasce e un `<id>` minuscolo coi trattini
che dice di cosa si tratta. Le cartelle delle voci stanno **tutte in `var/todo/`** ( Fabio,
17/12/2026 ): si distinguono a colpo d'occhio da copie, dump e allegati sparsi in `var/`, e gli
strumenti le cercano in un posto solo. Dentro, tre file a nome fisso, ricavati dalle *change* di OpenSpec
( `VALUTAZIONE-OPENSPEC.md` nel repository ); i modelli sono in `templates/voce/` della skill:

```
var/todo/20261217-registro-presenze/
├── proposta.md     <- perché, cosa si fa, cosa resta fuori: sempre
├── compiti.md      <- i passi, 1.1 [ ] … 1.2 [v] …: quando la voce ha più passi
├── design.md       <- le decisioni tecniche: solo se ce ne sono
└── …               <- allegati, dump, screenshot della voce, coi nomi originali
```

- **la voce ci rimanda** con una nota, come prima: `-- piano in var/todo/20261217-registro-presenze/`.
  Nel `TODO.md` restano la riga, `-- fatto quando:` e il rimando: la definizione di fatto sta
  nella voce e non nella cartella, perché è lì che la legge chi chiude e chi fa il triage;
- ⚠ **i passi di `compiti.md` sono opachi per il burndown** ( Fabio, 17/12/2026: *"per evitare
  letture poco chiare"* ): non contano come frazioni di voce, e la voce resta una sola finché non
  chiude. Per questo si scrivono **`1.1 [ ] testo`**, col numero davanti, e **mai** `- [ ] 1.1`:
  una riga che comincia con `- [` la conterebbe chiunque faccia `grep '^- \['`. L'avanzamento si
  legge con `bin/valida-todo.py --passi`, voce per voce, e in nessun conteggio. Un `- [ ]` dentro un
  `compiti.md` lo segnala `valida-todo.py`, nel giro normale e con `--passi` ( exit 2 );
- **il nome della cartella è l'identificativo della voce**: `applica-triage.py` accetta `@<id>` al
  posto del numero di riga, e lo risolve sul file del momento. Per questo **una cartella, una voce**:
  due voci aperte che rimandano alla stessa cartella sono un errore per `valida-todo.py`;
- alla chiusura la cartella **resta dov'è**: il `DONE.md` è l'archivio, e la voce traslocata porta
  con sé il rimando. Le cartelle non si rinominano;
- le cartelle nate **prima del 17/12/2026** restano dove sono, in `var/AAAAMMGG-scopo/` con
  `analisi.md` o `piano.md`: non si spostano, perché TODO e DONE ci rimandano. Si scrive nella
  forma nuova solo quello che nasce da oggi;
- `var/todo/` contiene **solo** cartelle di voci: una copia di sicurezza o un dump che non è di una
  voce va in `var/AAAAMMGG-scopo/` come sempre.

### `DONE.md`: l'archivio

**Un capitolo per giornata di lavoro**, in ordine di tempo, con gli stessi marcatori — ma **non si
legge dall'inizio**: è
il posto dove si va a cercare *come era andata* una certa cosa. Ci finiscono anche i blocchi
narrativi che spiegano una diagnosi, una decisione o una migrazione: sono la memoria del progetto,
e sono esattamente ciò che rende illeggibile il `TODO.md` se restano lì.

Non si riscrive e non si riordina: si aggiunge in fondo. Se cresce troppo lo si spezza per anno
(`DONE.2026.md`), mai per argomento.

### `CHAT.md`: lo stato della conversazione col cliente, e il canale fra i claude

**È il file da leggere prima di scrivere al cliente**, sempre, anche per un messaggio di una riga.

⚠ **Dal 16/09/2026 non è più solo nostro.** È il canale con cui l'assistente generale di Fabio ci
passa quello che arriva da **mail e WhatsApp** — l'unica cosa che ha lui e noi no — e con cui noi
gli diciamo come siamo messi. Da qui discendono le due novità: le sezioni per destinatario e il
lock.

Non è un diario e non è un log: contiene **soltanto ciò che è vero adesso**.

⚠ **Quando una voce chiude, il cliente non lo sa.** Regola data da Fabio il **22/09/2026**:
nel momento in cui una voce passa dal `TODO.md` al `DONE.md`, se è una cosa che il cliente vede o
che stava aspettando, **la stessa riga va anche nel `CHAT.md`**, nella sezione
`### Da dirgli alla prossima occasione` della persona giusta, **il giorno stesso**. Uno sviluppo
finito e non comunicato, per il cliente, non è finito — e nessuno se ne accorge, perché da noi
risulta fatto.

⚠ **Quando nasce una domanda per il cliente, va scritta qui subito.** Regola data da Fabio il
**28/09/2026**: nel momento in cui il lavoro fa sorgere una domanda che solo il cliente può
sciogliere, la domanda va nel `CHAT.md`, nella sezione `### Da chiedergli alla prossima occasione`
della persona giusta, **nello stesso turno**. Il dettaglio sta in *"Quando nasce una domanda per il
cliente"*, più sotto.

⚠ **"Aspettiamo noi" vuol dire che domani qualcuno deve scrivere o fare qualcosa per quella
persona**, e nient'altro. Regola data dall'assistente generale il **20/10/2026**: le voci `- [ ]`
di quella sezione le legge `chat-progetti.py --aperte` e diventano, davanti a Fabio, **comunicazioni
da mandare**. Quel giorno la metà erano stantie — già evase, o ferme in attesa dell'altro e mai
spostate — e Fabio se le è ritrovate come palla nostra. Quattro regole:

1. **la voce si riscrive a ogni messaggio mandato o ricevuto**, non a fine lavoro: mandata la
   risposta, la voce esce da `### Aspettiamo noi` — chiusa, o spostata in `### Aspetta lui` se
   ora tocca a lui;
2. **una voce che non è più "da fare per lui domani" non resta lì**, nemmeno "per memoria": la
   memoria sta negli *Ultimi scambi* e nel `DONE.md`;
3. **quando l'assistente generale o Fabio dicono che una cosa è fatta**, la voce si chiude nello
   stesso turno;
4. **a ogni apertura di sessione** si ripassano le voci di `### Aspettiamo noi` più vecchie di
   **7 giorni**, e per ognuna si controlla nella posta o nel `DONE.md` se è ancora vera.

#### Una sezione per conversazione e destinatario

Non un blocco unico, e non più "un progetto, un interlocutore": **una sezione `##` per persona**.
Due che scrivono su due persone diverse non si toccano nemmeno, e chi legge trova l'interlocutore
senza scorrere tutto il file.

```markdown
# CHAT.md — <progetto>

## <Nome Cognome> — <ruolo>

Scheda: `READ.md`, voce 10 *Persone*.
Ultimo contatto: mail 05/09, WhatsApp 08/09 11:22, telefono 07/09 (12 minuti).

### Aspetta lui — cosa gli abbiamo chiesto
  - [ ] <domanda>, chiesta il <data> per <canale>

### Aspettiamo noi — cosa ha chiesto lui
  - [ ] <richiesta>, arrivata il <data>

### Da chiedergli alla prossima occasione
  - [ ] <domanda>, nata il <data> da <voce del TODO o lavoro che l'ha fatta sorgere>

### Da dirgli alla prossima occasione
  - [ ] <cosa fatta che lui non sa ancora>

### Ultimi scambi, in breve
- <data> — <cosa si è detto, due righe>

## <Altra persona> — <ruolo>
...

## lock
```

#### Il lock, ultima sezione del file

Vale per tutto il file:

```markdown
## lock

- libero
```

Chi scrive: legge il lock; se dice `libero` lo sostituisce con la propria riga; **rilegge per
verificare di avercela ancora** ( se compaiono due righe ha vinto chi sta per primo: l'altro toglie
la sua e riprova ); scrive **solo nella sezione di quella persona**; rimette `libero`.

```markdown
- preso da: claude-<progetto>@web03 — 2026-09-16 13:42
```

- un lock **più vecchio di dieci minuti è stantio**: si prende e si annota che è stato forzato,
  perché una sessione può essere morta tenendolo;
- da shell si usa anche `flock` sul file: rende atomica la singola scrittura. La sezione serve ai
  claude, che `flock` non lo vedono;
- ⚠ **non riscrivere mai il file intero quando basta la sezione di una persona**: rigenerare il
  file è l'operazione che cancella il lavoro degli altri.

#### Le regole che evitano le figuracce

- **quando una domanda ha risposta, si toglie da qui**: la risposta diventa una voce di lavoro nel
  `TODO.md` o una decisione nel `DONE.md`. Una domanda che resta scritta dopo la risposta è una
  trappola, perché il prossimo che legge la rifà;
- **le telefonate si scrivono qui il giorno stesso**, con durata e decisioni: una chiamata non
  trascritta è un buco nero e produce esattamente l'errore di richiedere il già detto;
- **si annota il canale e la data di ogni contatto**: serve a sapere se una cosa è stata detta a
  voce o per iscritto, e con quali parole;
- prima di scrivere "da chiedere a <cliente>" da qualunque parte, **si cerca qui e nel `DONE.md`**
  se la risposta esiste già;
- ⚠ **una domanda per il cliente non resta in conversazione**: va in `### Da chiedergli alla
  prossima occasione` nello stesso turno in cui nasce ( vedi *"Quando nasce una domanda per il
  cliente"* );
- il tono delle voci è quello che si userebbe col cliente: niente nomi di tabelle, niente dettagli
  interni. Quelli stanno nel `TODO.md`;
- **il materiale lungo non ci va**: allegati, screenshot, trascrizioni dei vocali e diagnosi stanno
  in `var/<cartella-parlante>/`, e qui ci va il **rimando**;
- ⚠ **se da un messaggio nasce una cosa da fare, quella va nel `TODO.md`** — anche o soltanto lì, a
  seconda dell'urgenza. Lo stato della conversazione non è il lavoro da fare, e il carico si conta
  nel TODO.

#### I file ancora nel formato vecchio

Il `CHAT.md` di questo deploy può essere ancora un blocco unico col solo `## lock` aggiunto in
fondo: **la prima volta che ci si mette mano si riorganizza per destinatario**. È il momento
giusto, perché il contesto per capire chi è chi ce l'ha chi ci sta lavorando.

---

# Appendice: la sintesi che stava nel `SKILL.md`

## I cinque file di un progetto ( sintesi )

⚠ **La root del deploy non è versionata, ed è voluto.** Il repository è la document root, `dev/`: il
livello che la contiene ne sta **fuori di proposito**, perché ci vivono le password in chiaro e le
informazioni del progetto — il `READ.md` degli accessi ( CMS, SSH, database ), i file di stato, gli
script operativi del deploy. Metterli sotto git significherebbe pubblicare le credenziali a chiunque
abbia accesso al repository, e in un progetto cliente anche ai suoi fork.

Quindi: **non proporre di versionarli, non crearci dentro un repository, non "metterli al sicuro" su
git.** Sono già al sicuro — la macchina ha uno snapshot notturno, e quei file ci sono dentro come tutto
il resto. Un `git status` pulito su `dev/` non dice niente su di loro, e non deve: sono due piani con
due meccanismi di protezione diversi, entrambi funzionanti.

Nella root del deploy vivono **cinque file** con cinque tempi di vita diversi, più il `burndown.md` che è
generato e non si tocca a mano:

- **`CLAUDE.md`** — **come ci si deve comportare qui**: le regole, cosa non fare, le convenzioni. Stabile,
  cambia di rado. Se una riga comincia con "non fare mai", il suo posto è questo;
- **`READ.md`** — **cosa serve sapere per metterci le mani**: i fatti. Sette voci e solo quelle —
  descrizione generale, credenziali ( o dove trovarle ), architettura e risorse, **mappa delle
  personalizzazioni**, FAQ, problemi frequenti, procedure del progetto. Se una riga comincia con "il
  database sta su", il suo posto è questo. ⚠ **Non ci va la documentazione del framework**: uno snippet
  che vale su qualunque deploy non è informazione di questo progetto. E vale il limite di lunghezza del
  TODO — il fatto e il riferimento, non la trattazione: una procedura lunga sta in un file suo sotto
  `var/`;
- **`TODO.md`** — solo lavoro **aperto** ( `- [ ]` da fare, `- [=]` in attesa di qualcun altro,
  `- [?]` sospesa; le ultime due **non contano nel carico** ). Quando una voce
  chiude non resta qui: si sposta;
- **`DONE.md`** — l'archivio del **fatto** ( `- [v]` fatta, `- [x]` scartata ) e delle cronache di come è
  andata. Si consulta con `grep`, non si rilegge;
- **`CHAT.md`** — lo **stato attuale** della conversazione col cliente: cosa aspetta lui, cosa aspettiamo
  noi, cosa c'è da dirgli, con data e canale di ogni contatto. **Si riscrive**, non si accumula.

Due regole che valgono più di tutte le altre:

1. **una cosa sta in un file solo.** Se la stessa riga è in due file, il prossimo che legge non sa quale
   delle due è vera;
2. **prima di scrivere al cliente si legge `CHAT.md`**, e prima di scrivere "da chiedere a X" si cerca in
   `CHAT.md` e `DONE.md` se la risposta esiste già. Chiedere a un cliente una cosa a cui ha già risposto
   gli dice che quello che ha detto non è stato registrato;
3. **non sei l'unico che scrive questi file.** Stanno fuori dal repository, quindi niente merge e niente
   storia: due sessioni aperte sullo stesso deploy si sovrascrivono a vicenda in silenzio. Si **rilegge
   il file subito prima di scriverlo** ( non ci si fida della lettura di mezz'ora fa ), si modifica il
   meno possibile alla volta, e riscrivere una sezione intera è proprio l'operazione che cancella il
   lavoro degli altri — il `CHAT.md` è il più esposto, perché è quello che per sua natura si riscrive.
   Se due sessioni sono aperte, i file di stato li tiene una sola.

#### ⚠ Quando una voce chiude, il giro non finisce nel `DONE.md`

Regola data da Fabio il **22/09/2026**, ribadita il **23/09/2026**: *"quando fanno le cose e chiudono i
task devono sempre aggiornare di conseguenza il `CHAT.md`"*.

Chiudere una voce sono **tre gesti nello stesso turno** ( quattro se è nata da una issue GitHub ), non uno:

1. il marcatore diventa `[v]` ( o `[x]` se si è deciso di non farla );
2. la voce **trasloca** nel `DONE.md`, nel capitolo di oggi, con **com'è andata e perché si è deciso
   così** — è l'unica cosa che risponderà a *"perché l'avevamo fatto così?"* fra sei mesi. ⚠ Fra le
   note di chiusura c'è **sempre** la riga che dice cosa è cambiato nel `READ.md` ( dal 17/12/2026 ):

       -- READ: §4 aggiornato ( listini per macchina )
       -- READ: niente da cambiare

   Se il lavoro ha cambiato un fatto stabile del progetto ( una personalizzazione, una procedura,
   un servizio, un deploy ), il `READ.md` si aggiorna **prima** di chiudere, e la riga dice quale
   voce si è toccata. Se non l'ha cambiato, lo si dice: saltare il `READ.md` si può, ma va
   dichiarato, così la mappa delle personalizzazioni non invecchia in silenzio. Vale per le `[v]`:
   una `[x]` non ha fatto niente, e le basta il perché. `chiusura.py` segnala le `[v]` di
   **tutti** i capitoli di oggi che non hanno la riga ( dal 18/12/2026: prima guardava solo l'ultimo );
3. ⚠ se è una cosa che **il cliente vede o che stava aspettando**, la stessa riga va **anche nel
   `CHAT.md`**, nella sezione `### Da dirgli alla prossima occasione` della persona giusta, **il giorno
   stesso**. Se la voce ha il campo `( avvisare: … )`, la persona giusta è ognuna di quelle.

4. ⚠ se la voce porta il tag **`[gh#N]`** ( è nata da una issue GitHub ), **si chiude anche la issue**,
   nello stesso turno: `~/.claude/bin/issue-todo.py -C <deploy> --chiudi`, **dopo** il trasloco nel
   `DONE.md`, perché chiude su GitHub le issue la cui voce `[gh#N]` trova lì come `[v]` o `[x]`. Regola
   di Fabio del **12/10/2026**: *"quando chiudi una todo collegata a una issue github […] chiudere anche
   la issue"*. C'è il cron notturno `/etc/cron.daily/issue-github` che fa la stessa cosa, ma è una rete
   di sicurezza, non il gesto: chi ha aperto la issue la vede chiusa quando il lavoro è fatto, non il
   giorno dopo. Lo script commenta senza citare il testo della voce, perché il repo è pubblico: **non si
   chiude a mano con `gh issue close` aggiungendo dettagli del TODO**. Una voce `[gh#N]` chiusa solo in
   parte resta aperta, e la issue con lei.

**Il test, in una riga**: *se ne accorgerebbe, o l'aveva chiesta lui?* Se sì, il terzo gesto non è
facoltativo. **Uno sviluppo finito e non comunicato, per il cliente, non è finito** — e nessuno se ne
accorge, perché da noi risulta fatto.

**Non è una deroga a "una cosa sta in un file solo"**: nel `DONE.md` sta il **lavoro fatto**, nel
`CHAT.md` sta la **comunicazione da fare**. Sono due informazioni diverse e hanno due vite diverse —
la riga del `CHAT.md` sparisce appena gliel'hai detto, quella del `DONE.md` resta per sempre.

**Vale in tutt'e due i versi.** Una voce `[=]` è ferma su qualcuno, e quando la risposta arriva — e
arriva quasi sempre dal `CHAT.md`, che è il canale con l'assistente generale di Fabio — la voce torna
`[ ]` e la riga del `CHAT.md` si aggiorna. Una `[=]` la cui risposta è già arrivata è peggio di una
voce mancante: tiene fermo un lavoro senza motivo, e non lo dice a nessuno.

⚠ **Il `CHAT.md` si scrive col lock**, sempre: si legge la sezione `## lock` in fondo, se dice `libero`
ci si mette la propria riga, **si rilegge per verificare di avercela ancora**, si scrive **solo** nella
sezione di quella persona, si rimette `libero`. Un lock più vecchio di dieci minuti è stantio: si prende
e si annota che è stato forzato. Il protocollo per esteso sta nella sezione `CHAT.md`
qui sopra.

#### ⚠ Quando nasce una domanda per il cliente, va nel `CHAT.md` subito

Regola data da Fabio il **28/09/2026**: *"è fondamentale che il dialogo con il cliente sia tenuto con
la massima continuità possibile"*.

È il verso opposto della regola sulla chiusura: lì si registra quello che **dobbiamo dirgli**, qui
quello che **dobbiamo chiedergli**. Una domanda che vive solo in conversazione muore col `/clear` o
con la fine della sessione, e il cliente o non se la sente mai fare, o se la sente fare due volte
da due sessioni diverse. Tutt'e due rompono la continuità del dialogo.

Quando il lavoro fa sorgere una domanda che **solo il cliente può sciogliere** ( un requisito
ambiguo, un dato che non abbiamo, una scelta che spetta a lui ):

1. prima si cerca nel `CHAT.md` e nel `DONE.md` se la risposta c'è già, e nel `READ.md` se è una
   domanda di fatti nostri e non sua;
2. se non c'è, la domanda va **nello stesso turno** nel `CHAT.md`, in `### Da chiedergli alla
   prossima occasione` della persona giusta, col lock come ogni scrittura: **la data** e **da dove
   è nata** ( la voce del `TODO.md` o il lavoro ), nel tono che si userebbe col cliente;
3. quando la domanda viene fatta — da Fabio o dall'assistente generale — si sposta in `### Aspetta
   lui — cosa gli abbiamo chiesto` con data e canale, e la voce del `TODO.md` che ne dipende diventa
   `[=]` con nome e data;
4. quando arriva la risposta esce dal `CHAT.md` e diventa lavoro nel `TODO.md` o decisione nel
   `DONE.md`, come già detto sopra.

**Il test, in una riga**: *se la sessione finisse adesso, la domanda sopravviverebbe?* Se sta solo
in conversazione, no. Per questo **prima di proporre un `/clear` o di chiudere una sessione** si
controlla che nessuna domanda per il cliente sia rimasta solo detta a Fabio in chat: dirgliela non
basta, va scritta.

## Come si scrive il `TODO.md` ( deciso il 15/09/2026 )

⚠ **Per aree del progetto, non in ordine cronologico.** La data in cui una cosa è stata scritta è l'unico
ordine che non aiuta mai a decidere cosa fare: le aree reggono per anni, i capitoli datati crescono
all'infinito. La cronologia ha un posto suo, ed è il `DONE.md`, dove si tiene **un capitolo per giornata**.

⚠ **Una riga per compito**, con **tre flag** fra parentesi subito dopo il marcatore — urgenza, rilevanza,
impatto, `!` se sì e `-` se no:

    - [ ] (!!!)   urgente, rilevante, impattante
    - [ ] (-!!)   non urgente, ma qualcuno l'aspetta e se non si fa si blocca qualcosa
    - [ ] (!--)   urgente ma non rilevante e senza impatto — si fa e si dimentica
    - [ ] (---)   nessuna delle tre: candidata naturale a cadere

**urgente** = scadenza vicina o qualcuno fermo ad aspettare adesso; **rilevante** = c'è qualcuno che
l'aspetta, altrimenti `-`; **impattante** = se non si fa qualcosa si rompe o resta bloccato. Senza questi
tre elementi non si può decidere cosa lasciar cadere, e quindi non si lascia cadere niente.

⚠ **Ogni voce ha la sua definizione di fatto** ( dal 17/12/2026 ): implicita se il testo dice già lo
stato finale, altrimenti esplicita in una nota `-- fatto quando: …` sotto la voce ( vedi *"Quando è
fatta"* sopra ).

⚠ **La scadenza vera si scrive dopo i flag**: `( scad: GG/MM/AAAA )` indicativa, `( scad!: GG/MM/AAAA )`
tassativa, p.es. `- [ ] (!!-) ( scad: 15/12/2026 ) testo ( aperta 24/11/2026 )` ( vedi *"La scadenza"* sopra ).

⚠ **L'urgenza scade**: un `!` fermo da più di 14 giorni lo toglie `/usr/local/bin/normalizza-urgenze.py`, ogni sera
( vedi *"L'urgenza scade"* sopra ).

⚠ **`[?]` non conta nel residuo**: è il posto dove mettere una cosa senza doverla né fare né buttare.

⚠ **Nel TODO ci sta quello che serve per decidere e per cominciare, niente di più.** L'analisi lunga va in
un file sotto `var/`, e la voce ci rimanda con un sunto di una o due righe: *"per lavorare una specifica
linea di todo si legge solo la sua analisi e non tutto il file todo con l'analisi anche di roba che non
c'entra niente"*.

I conteggi sono ancorati a inizio riga, quindi il `- ` iniziale e l'assenza di indentazione non sono
dettagli stilistici: le aperte si contano in `TODO.md`, le chiuse in `TODO.md` **e** `DONE.md`. La regola
completa sta nella sezione **"I cinque file di un progetto"** nella prima parte di questo file, che è
la fonte autorevole: leggila prima di modificare uno di questi file.
