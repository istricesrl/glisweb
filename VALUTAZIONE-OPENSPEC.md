# Valutazione: cosa può insegnare OpenSpec alla gestione delle todo della skill glisweb

*Analisi del 17/12/2026, branch `feature/valutazione-openspec`. Non tocca ancora la skill: dice cosa
conviene prendere, cosa no, e in che ordine. Le regole attuali citate stanno in
`.claude/skills/glisweb/riferimenti/cinque-file.md` e `riferimenti/pulizia-todo.md`.*

## 1. OpenSpec in breve

OpenSpec ( Fission-AI, MIT, CLI Node `openspec` ) è un metodo di *spec-driven development* per
lavorare con gli agenti. Ogni modifica diventa una cartella, che si lavora e alla fine si archivia:

```
openspec/
├── specs/<dominio>/spec.md          <- com'è il sistema adesso ( fonte di verità )
└── changes/
    ├── <id-della-modifica>/         <- una cartella per modifica in corso, id kebab-case
    │   ├── proposal.md              <- perché, cosa, cosa resta fuori
    │   ├── design.md                <- decisioni tecniche ( facoltativo )
    │   ├── tasks.md                 <- "- [ ] 1.1 …" checklist numerata a gruppi
    │   └── specs/<dominio>/spec.md  <- delta: ADDED / MODIFIED / REMOVED Requirements
    └── archive/AAAA-MM-GG-<id>/     <- le modifiche chiuse
```

Il ciclo è **explore → propose → apply → verify → archive**:

- **propose** crea la cartella. Ogni requisito si scrive `### Requirement:` con SHALL/MUST, e sotto
  ha uno o più `#### Scenario:` in forma WHEN/THEN;
- **apply** lavora `tasks.md` e spunta le caselle;
- **verify** controlla completezza e coerenza, e riporta CRITICAL, WARNING o SUGGESTION;
- **archive** fonde i delta nelle `specs/` e sposta la cartella in `archive/`;
- `openspec validate --strict` controlla la forma. Una modifica senza delta è un errore, a meno che
  dichiari `skip_specs: true`.

Più modifiche possono vivere insieme, una cartella ciascuna. `bulk-archive` cerca le sovrapposizioni
prima di archiviare. Fonti: README, `docs/concepts.md`, `commands.md`, `cli.md`, `workflows.md`,
`customization.md` del repository `Fission-AI/OpenSpec` ( ramo `main`, versione 2.0 ).

## 2. Il confronto: dove siamo già allineati

Molte idee di OpenSpec, la skill le ha già, arrivate per altra strada:

| OpenSpec                         | glisweb oggi                                                |
|----------------------------------|-------------------------------------------------------------|
| `changes/` attive / `archive/`   | `TODO.md` aperto / `DONE.md` archivio, capitolo del giorno  |
| `proposal.md` + `design.md`      | `var/AAAAMMGG-scopo/analisi.md` rimandato dalla voce        |
| `specs/` = com'è adesso          | `READ.md` ( "dice com'è adesso" ) e manuali di progetto     |
| explore ( requisiti non chiari ) | marcatore `[?]`                                             |
| verify CRITICAL/WARNING/SUGG.    | `chiusura.py`: ✗ bloccante, ⚠ da guardare, ✓ a posto        |
| `bulk-archive` e sovrapposizioni | triage: doppioni `STESSO` / `PARZIALE` / `DIVERSI`          |
| archive datato, mai riscritto    | `DONE.md` append-only, `var/` con data e mai rinominato     |

Quindi **non serve adottare OpenSpec**. Serve prenderne quattro o cinque pezzi dove la skill ha dei
buchi noti.

## 3. I buchi che OpenSpec aiuta a vedere

1. **Una voce non dice quando è finita.** Il passo 3 del triage ( "la prova che copre tutta la
   voce" ) esiste perché il primo giro è generoso: su polmasi un quarto delle chiusure proposte era
   sbagliato. Il criterio di chiusura va ricostruito ogni volta dal testo, e due agenti lo
   ricostruiscono in due modi. In OpenSpec ogni requisito ha i suoi scenari WHEN/THEN, e quelli sono
   il criterio di chiusura.
2. **Una voce grande non ha avanzamento.** Le sotto-voci rientrate sono vietate, giustamente, perché
   falsano i conteggi. Così un lavoro di tre settimane è una riga sola, `[ ]` fino all'ultimo
   giorno, e nel burndown non si muove. In OpenSpec il `tasks.md` numerato sta nella cartella della
   modifica, non nella lista globale.
3. **L'analisi in `var/` non ha forma.** La regola dice dove va ( `var/AAAAMMGG-scopo/` ), non cosa
   contiene. Ogni analisi ha una struttura diversa, e chi riprende la voce deve rileggerla tutta per
   capire perché, cosa e cosa no.
4. **La voce non ha un identificativo stabile.** `applica-triage.py` la riconosce dal numero di riga
   più 30-40 caratteri di testo, e il controllo "tutto o niente" esiste per questo. OpenSpec dà
   a ogni modifica un id kebab-case che non cambia.
5. **Chiudere una voce non obbliga a dire cosa cambia nel `READ.md`.** I gesti della chiusura sono
   tre o quattro: marcatore, `DONE.md`, `CHAT.md`, issue. Che il fatto stabile entri nel `READ.md`
   ( "mappa delle personalizzazioni" ) è affidato a "si scrive quando si scopre". OpenSpec tratta il
   delta sulle spec come parte della modifica, e chiede di dichiarare `skip_specs` per saltarlo.
6. **La forma del `TODO.md` si controlla a pezzi.** `normalizza-urgenze.py`, `md-leggibile.py`, la
   diagnosi in tre chiamate, i quattro difetti di forma del triage: non c'è un validatore unico con
   codice d'uscita, come `openspec validate --strict`.
7. **La concorrenza sul `TODO.md`.** Con l'analisi e l'avanzamento nella cartella della voce, il
   `TODO.md` si tocca solo per aprire e chiudere. Due sessioni su due voci diverse scrivono in due
   file diversi, ed è la protezione migliore che si può avere senza git.

## 4. Le proposte, in ordine di rapporto valore/costo

### P1. Ogni voce ha la sua definizione di fatto ( `-- fatto quando:` )

**Deciso da Fabio il 17/12/2026: è obbligatoria su ogni voce.** Una definizione di fatto chiara è
quello che permette di chiudere una todo. Può essere **esplicita** o **implicita**.

**Implicita** quando il testo della voce dice già lo stato finale, verificabile senza
interpretare. Allora non si scrive niente:

    - [ ] (!--) spostare la pagina x da z a k ( aperta 17/12/2026 )

Qui la definizione è *"fatto quando la pagina x sta in k e non più in z"*: non serve la nota.

**Esplicita** in tutti gli altri casi, con la nota subito sotto la voce:

    - [ ] (-!!) il registro presenze in PDF ( avvisare: Melania ) ( aperta 08/10/2026 )
    -- fatto quando: dalla scheda del corso il PDF si scarica, ha una riga per iscritto con le
       firme, e funziona su stable

⚠ **Semplice non vuol dire poco urgente o poco impattante.** La definizione è implicita perché la
voce è semplice da verificare, non perché conta poco. Anche una `(!!!)` può essere implicita, e
una `(---)` può avere bisogno della nota.

**Il test, in una riga:** *chi legge solo la riga sa dire "fatta" o "non fatta" senza chiedere a
nessuno?* Se sì, la definizione è implicita. Se no, va scritta. Va scritta di sicuro quando:

- il verbo non ha un punto d'arrivo: *sistemare, migliorare, rivedere, gestire, verificare,
  valutare*, oppure la voce è un nome e basta ( *"i report"* );
- conta l'ambiente e la voce non lo dice ( dev, stable, prod );
- la chiusura dipende da qualcun altro: il cliente la prova, un fornitore conferma;
- la voce ha più pezzi, o ha la cartella di P2.

⚠ **La definizione implicita si legge alla lettera.** Chi verifica la chiusura, nel triage o alla
fine del lavoro, usa il testo della voce così com'è. Se "fatto" vuol dire di più ( anche su
stable, anche i test ), la definizione non è implicita, e va scritta.

Dove serve:

- il passo 3 del triage verifica la definizione scritta o il testo, invece di ricostruire il
  criterio a ogni giro;
- è anche il test da scrivere: la regola "applicazione e test sempre allineati" ha un punto di
  partenza;
- chi apre la voce la scrive mentre ha il contesto, non chi la chiude settimane dopo.

**Le voci che ci sono già** non si completano a tappeto, come per `( aperta … )`. La definizione si
aggiunge quando qualcuno ci mette mano. Nel triage, una voce che non passa il test è un difetto
di forma: il report propone la definizione, e la si scrive solo dopo il via, come i flag.

**Costo:** una sezione in `cinque-file.md` e una riga nella sintesi del `SKILL.md`. Il triage
cerca le voci che non passano il test.

### P2. La cartella della voce, con una forma fissa

Quando una voce ha bisogno di più di due righe di note, l'analisi non va in un file sciolto. Va in
una cartella `var/todo/AAAAMMGG-<id>/` con tre file a nome fisso, il modello di OpenSpec tradotto:

```
var/todo/20261217-registro-presenze/
├── proposta.md     <- perché, cosa si fa, cosa resta fuori, "fatto quando"
├── compiti.md      <- 1.1 [ ] … 1.2 [v] …: l'avanzamento della voce
└── design.md       <- solo se ci sono decisioni tecniche da ricordare
```

- ⚠ **`compiti.md` è opaco per il burndown** ( deciso da Fabio il 17/12/2026 ): i passi non
  contano come frazioni di voce, per non avere curve che si muovono senza che si chiuda niente. Per
  questo i passi si scrivono `1.1 [ ] testo`, col numero davanti, e **non** `- [ ] 1.1 testo` come
  in OpenSpec. Così nessuno strumento li conta per errore, nemmeno con un `grep '^- \['` lanciato
  sulla cartella intera. Il burndown, `avanzamenti-todo` e `panoramica.py` leggono solo la voce;
- l'avanzamento si vede solo nel dettaglio della voce: `todo.py -v N` può mostrare `passi 3/7`.
  Nell'elenco e nei conteggi non compare;
- la voce ci rimanda come oggi: `-- piano in var/todo/20261217-registro-presenze/`;
- alla chiusura la cartella resta dov'è, con la data di nascita. Non serve un `archive/`: il
  `DONE.md` è già l'archivio, e la regola "le cartelle non si rinominano" tiene.

**Costo:** una sezione nella skill, il modello dei tre file in `templates/`, il dettaglio in
`todo.py -v`. Le cartelle `var/` che ci sono già restano come sono.

### P3. L'identificativo della voce è il nome della sua cartella

Una voce che ha la cartella prende il suo id ( `registro-presenze` ), scritto nel rimando. Non si
aggiunge un campo nuovo alla riga, che deve restare corta. `applica-triage.py` e
`voce-progetto.py` possono accettare l'id oltre al numero di riga. Le voci piccole, senza cartella,
restano come oggi.

**Costo:** basso, dopo P2. Il beneficio cresce con il numero di voci grandi.

### P4. Il quinto gesto della chiusura: cosa cambia nel `READ.md`

Nella nota di chiusura del `DONE.md` si scrive una riga in più, sempre:

    -- READ: §4 aggiornato ( listini per macchina )      oppure      -- READ: niente da cambiare

È il delta sulle spec di OpenSpec, con lo stesso trucco di `skip_specs`: saltarlo si può, ma va
detto. La mappa delle personalizzazioni smette di invecchiare in silenzio. `chiusura.py` può
segnalare ⚠ le chiusure di oggi senza la riga `READ:`.

**Costo:** una riga nella regola dei gesti, un controllo in `chiusura.py`.

### P5. `valida-todo.py`: un validatore con codice d'uscita

Riunisce in uno script i controlli che oggi sono sparsi, come fa `openspec validate --strict`:

- ✗ marcatori non canonici, voce rientrata o senza `- `, marcatore citato a inizio riga;
- ✗ `[=]` senza nome o senza data, `( scad!: … )` passata e aperta;
- ⚠ voce nuova senza `( aperta GG/MM/AAAA )`, intestazione che è un contenitore e non un'area
  ( data, canale, "da classificare" ), segreto in chiaro, rimando a una cartella `var/` che non
  esiste;
- ⚠ voce senza `fatto quando:` con un verbo senza punto d'arrivo ( *sistemare, migliorare,
  rivedere…* ) o fatta di un nome solo. Lo script non può decidere se una definizione implicita
  basta, quindi avvisa e basta: la decisione resta a chi legge ( dopo P1 );
- ✗ in `compiti.md`, una riga che comincia con `- [` ( dopo P2 ).

Uscita 0 / 1 / 2 come `chiusura.py`, che lo chiama. La diagnosi del triage parte da qui invece che
da quattro `grep`.

**Costo:** medio. È lo script che dà più valore nel tempo, perché i conteggi sbagliano in silenzio.

## 5. Cosa non prendere

- **La CLI `openspec` e la cartella `openspec/` nel repository.** I file di stato di glisweb stanno
  apposta fuori da git, nella root del deploy, perché contengono credenziali e informazioni del
  cliente, e il repository `glisweb` è pubblico. OpenSpec dà per scontato che le spec siano
  versionate col codice.
- **Una proposta per ogni voce.** Un progetto ha centinaia di voci aperte ( polmasi: 221 ), quasi
  tutte da una riga. La cartella serve solo alle voci grandi, come già oggi l'analisi in `var/`.
- **Requisiti formali con SHALL/MUST e i delta ADDED/MODIFIED/REMOVED.** Per un gestionale di
  progetto sono troppi. Il `READ.md` resta prosa per sezioni, e il delta si riduce alla riga `READ:`
  di P4.
- **Il passo "explore" come fase obbligata.** C'è già `[?]`, che è anche più onesto: dice che la
  voce può non tornare mai.
- **Nomi inglesi e convenzioni di OpenSpec.** I nomi restano italiani ( `proposta.md`,
  `compiti.md` ), coerenti con `READ.md`, `TODO.md` e il resto della skill.

## 6. Decisioni prese e stato

Decise da Fabio il 17/12/2026:

- **`fatto quando:` è obbligatorio su ogni voce**, esplicito o implicito ( P1 );
- **i passi di `compiti.md` sono opachi per il burndown** ( P2 );
- **le cartelle delle voci stanno tutte in `var/todo/`** ( P2 ): si distinguono da copie, dump e
  allegati, e gli strumenti le cercano in un posto solo. `cartella-progetto.py` accetta già
  `var/todo/` come cartella tematica senza data;
- **niente prova su un progetto prima del rilascio**: i dev si aggiornano da soli ogni notte, quindi
  si implementa tutto, si rilascia su tutti i dev, e il rodaggio si fa lì.

Implementato su questo branch il 17/12/2026:

| proposta | dove                                                                              |
|----------|-----------------------------------------------------------------------------------|
| P1       | `cinque-file.md` *"Quando è fatta"*, triage passi 2 e 3, `SKILL.md`, framework    |
| P2       | `cinque-file.md` *"La cartella della voce"*, `templates/voce/`, `SKILL.md`        |
| P3       | `applica-triage.py`: `@<id>` al posto del numero di riga                          |
| P4       | `cinque-file.md`, secondo gesto della chiusura; `chiusura.py` segnala le `[v]`    |
| P5       | `bin/valida-todo.py` ( `--passi` per l'avanzamento ); `chiusura.py` lo lancia     |

Due scostamenti da quanto scritto sopra:

- l'avanzamento dei passi si legge con `valida-todo.py --passi`, non con `todo.py -v`: `todo.py`
  sta in `~/.claude/bin/` dei server e non in questo repository. Se si vuole anche lì, va fatto sui
  server;
- in `chiusura.py` i problemi di forma del `TODO.md` sono un ⚠ e non un ✗, anche quando
  `valida-todo.py` esce con 2: i `TODO.md` vecchi hanno difetti, e il primo giorno del rilascio ogni
  chiusura risulterebbe bloccata. Lanciato da solo, `valida-todo.py` resta severo.

Da guardare nel rodaggio:

- quanti avvisi dà `valida-todo.py` sui `TODO.md` veri, e se l'elenco dei verbi senza punto d'arrivo
  e quello dei contenitori sono da allargare o da stringere;
- se il formato del capitolo del giorno nel `DONE.md` è quello che `chiusura.py` si aspetta
  ( un'intestazione con la data di oggi, `GG/MM/AAAA` o `AAAA-MM-GG` ): se non lo trova, il
  controllo della riga `READ:` tace;
- la skill è la stessa in `glisweb` e in `glisdev`, sui due branch `feature/valutazione-openspec`:
  chi ne modifica una aggiorna l'altra.
