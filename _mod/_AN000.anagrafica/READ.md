# modulo anagrafica

> **nota** — la reference dei file di questo modulo è stata travasata il 2026-09-16 dal
> `READ.md` che stava nella radice del framework. I percorsi sono verificati contro l'albero.

> **attenzione** — di questo modulo è documentata per ora la sola struttura dei file. A cosa
> serve, come si configura e come lo si usa sono da scrivere.

## i file del modulo

### /_mod/_AN000.anagrafica/_src/_api/_print/_badge.pdf.php
Stampa i badge per il login da QR ( 85 × 54 mm, dieci per foglio A4 ): nome, codice o ID dell'anagrafica e il
QR del token JWT firmato con `$cf['auth']['jwt']['key']`, la chiave senza salt, perché il badge non scade.
Prende `id` ( una anagrafica ) o `__badge__[elenco]` ( una riga per anagrafica ), stampa solo gli account attivi
con `se_badge_login` ed elenca gli scarti col motivo nell'ultima pagina. Vuole `GESTIONE_ANAGRAFICA`. Il
meccanismo di login è descritto nel capitolo dell'autenticazione ( `_usr/_docs/_read/130.autenticazione.md` ).

### /_mod/_AN000.anagrafica/_src/_api/_task/_anagrafica.indirizzi.normalizzazione.php
Normalizza una riga di `anagrafica_indirizzi` per giro, fra quelle con l'indirizzo scritto in linea e senza `id_indirizzo`:
ne ricava il comune, cerca o crea la riga in `indirizzi` e la collega. Il campo `indirizzo` importato si legge nel formato
`indirizzo | civico | località | cap | comune [ | [ provincia | ] stato ]`, altrimenti valgono i campi in linea. Una riga
che non si riesce a normalizzare viene marcata in `note_elaborazione` col motivo e non si riprende più finché l'indirizzo
non cambia; con `?id=<id>` il task lavora su quella riga sola, anche se marcata. Pensato per il cron. Viene dal task
omonimo della radice di oldstable. Lo verifica `_usr/_test/_tests/backend/anagraficaIndirizziNormalizzazioneCest.php`.

### /_mod/_AN000.anagrafica/_src/_api/_task/_anagrafica.view.static.popolazione.php
Questo task si occupa di ripopolare la view static dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_controllers/_anagrafica.finally.php
Questa controller viene eseguita al finally di ogni elaborazione dell'entità anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_controllers/_anagrafica.indirizzi.before.php
Controller before di `anagrafica_indirizzi`: quando l'indirizzo cambia, o la riga è nuova, azzera `note_elaborazione`,
così il task di normalizzazione riprende la riga che aveva marcato. Non interviene se chi scrive valorizza già
`note_elaborazione`, che è il caso del task stesso.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.anagrafica.indirizzi.form.php
Questa è la macro della pagina di gestione degli indirizzi.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.anagrafica.indirizzi.form.tools.php
Questa è la macro della pagina strumenti della gestione degli indirizzi.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.anagrafica.indirizzi.normalizzazione.view.php
Questa è la macro della view degli indirizzi da normalizzare: le righe di `anagrafica_indirizzi` con l'indirizzo in linea
e senza `id_indirizzo`, comprese quelle che il task ha marcato. Viene da `_indirizzi.normalizzazione.view.php` del
modulo legacy `_0010.anagrafica`.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.anagrafica.indirizzi.view.php
Questa è la macro della view degli indirizzi.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.iban.form.php
Questa è la macro della pagina di gestione degli IBAN.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.iban.form.tools.php
Questa è la macro della scheda strumenti della pagina di gestione degli IBAN.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.iban.view.php
Questa è la macro della view degli IBAN.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.mail.form.php
Questa è la macro della pagina di gestione delle mail.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.mail.form.tools.php
Questa è la macro della pagina strumenti della gestione delle mail.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.mail.view.php
Questa è la macro della view delle mail.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.php
Questa è la macro della dashboard dell'archivio dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.telefoni.form.php
Questa è la macro della pagina di gestione dei telefoni.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.telefoni.form.tools.php
Questa è la macro della pagina strumenti della gestione telefoni.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.telefoni.view.php
Questa è la macro della view dei telefoni.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.tipologie.anagrafica.form.php
Questa è la macro della pagina di gestione delle tipologie dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.tipologie.anagrafica.form.tools.php
Questa è la macro della pagina strumenti della gestione delle tipologie dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.tipologie.anagrafica.view.php
Questa è la macro della view delle tipologie dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.tools.php
Questa è la macro della pagina strumenti della dashboard dell'archivio dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.url.form.php
Questa è la macro della pagina di gestione degli URL.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.url.form.tools.php
Questa è la macro della pagina strumenti della gestione degli URL.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.archivio.url.view.php
Questa è la macro della view degli URL.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.archiviazione.php
Questa è la macro della scheda archiviazione della gestione anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.cliente.php
Questa è la macro della scheda cliente della gestione anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.collaboratore.php
Questa è la macro della scheda collaboratore della gestione anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.default.php
Questa è la macro di default inclusa in tutte le schede della gestione anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.fornitore.php
Questa è la macro della scheda fornitore della gestione anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.php
Questa è la macro della pagina di gestione anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.privacy.php
Questa è la macro della scheda privacy del modulo di gestione anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.produttore.php
Questa è la macro della scheda produttore della pagina di gestione anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.relazioni.php
Questa è la macro della scheda relazioni della pagina di gestione anagrafica. La tendina dei ruoli propone solo quelli con
`ruoli_anagrafica.se_relazioni`; il sottomodulo dice il verso della relazione ( *anagrafica* è il/la *ruolo* di *anagrafica
collegata* ) e chiede ruolo e anagrafica collegata.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.stampe.php
Questa è la macro della scheda stampe della pagina di gestione anagrafica. Tra le stampe c'è il **badge di
accesso** dell'account collegato, fatto da `_src/_api/_print/_badge.pdf.php`.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.form.tools.php
Queata è la macro della pagina strumenti della gestione anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.stampe.php
Questa è la macro della scheda stampe dell'anagrafica. Il **badge di accesso** apre il popup
`_src/_tpl/_athena/inc/anagrafica.stampe.modal.badge.twig`, con una textarea precompilata dalle anagrafiche
nei segnalibri: una riga per anagrafica, ID, codice o intervallo di ID come `1-3`.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.tools.php
Questa è la macro della pagina strumenti della view dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.view.archiviate.php
Questa è la macro della view delle anagrafiche archiviate.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_anagrafica.view.php
Questa è la macro della view delle anagrafiche.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_categorie.anagrafica.form.php
Questa è la macro della pagina di gestione delle categorie dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_categorie.anagrafica.form.anagrafiche.php
Questa è la macro della scheda anagrafiche della pagina di gestione delle categorie dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_categorie.anagrafica.form.stampe.php
Questa è la macro della scheda stampe della pagina di gestione delle categorie dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_categorie.anagrafica.form.tools.php
Questa è la macro della pagina strumenti della gestione delle categorie dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_categorie.anagrafica.tools.php
Questa è la macro della pagina strumenti della view delle categorie del'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_categorie.anagrafica.view.php
Questa è la macro della view delle categorie dell'anagrafica.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_ranking.form.php
Questa è la macro della pagina di gestione del ranking

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_ranking.form.anagrafiche.php
Questa è la macro della scheda anagrafiche della pagina di gestione ranking.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_ranking.form.stampe.php
Questa è la macro della scheda stampe della pagina di gestione ranking.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_ranking.form.tools.php
Questa è la macro della pagina strumenti della gestione ranking.

### /_mod/_AN000.anagrafica/_src/_inc/_macro/_ranking.view.php
Questa è la macro della view del ranking.

### /_mod/_AN000.anagrafica/_src/_inc/_pages/_anagrafica.it-IT.php
Qui vengono definite le pagine del modulo anagrafica.

### /_mod/_AN000.anagrafica/_src/_lib/_mysql.utils.add.php
Questa libreria contiene funzioni specifiche dell'anagrafica da aggiungere a /_src/_lib/_mysql.utils.php.
