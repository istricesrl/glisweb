# modulo notizie

> **nota** — la reference dei file di questo modulo è stata travasata il 2026-09-16 dal
> `READ.md` che stava nella radice del framework. I percorsi sono verificati contro l'albero.

> **attenzione** — di questo modulo è documentata per ora la sola struttura dei file. A cosa
> serve, come si configura e come lo si usa sono da scrivere.

## i file del modulo

### /_mod/_NO000.notizie/_src/_config/_030.common.php
In questo file vengono definite le variabili comuni e le costanti di base del modulo notizie.

### /_mod/_NO000.notizie/_src/_config/_035.common.php
In questo file le configurazioni comuni del modulo notizie vengono integrate con le configurazioni da file.

### /_mod/_NO000.notizie/_src/_config/_310.pages.php
Questo file si occupa di caricare i dati relativi all'albero delle categorie di notizie e delle notizie nell'albero generale
dei contenuti del sito.

### /_mod/_NO000.notizie/_src/_config/_420.pages.php
In questo file vengono caricati i dati specifici della categoria di notizie o della notizia correntemente visualizzata.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.categorie.notizie.form.archiviazione.php
Questa è la macro della scheda archiviazione del modulo di gestione delle categorie di notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.categorie.notizie.form.php
Questa è la macro della pagina di gestione delle categorie di notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.categorie.notizie.form.tools.php
Questa è la macro della scheda strumenti del modulo di gestione delle categorie di notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.categorie.notizie.tools.php
Questa è la macro della scheda strumenti della vista delle categorie di notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.categorie.notizie.view.archiviate.php
Questa è la macro della view delle categorie di notizie archiviate.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.categorie.notizie.view.php
Questa è la macro della view delle categorie di notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.notizie.form.archiviazione.php
Questa è la macro della scheda archiviazione del modulo di gestione delle notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.notizie.form.php
Questa è la macro del modulo di gestione delle notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.notizie.form.tools.php
Questa è la macro della scheda strumenti del modulo di gestione delle notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.notizie.tools.php
Questa è la macro della scheda strumenti della view delle notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.notizie.view.archiviate.php
Questa è la macro della view delle notizie archiviate.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.notizie.view.php
Questa è la macro della view delle notizie. Oltre a nome e categorie mostra l'inizio e la fine della prima pubblicazione
( per `ordine` ), con *da sempre* e *per sempre* quando la data manca, e abilita i filtri per sito e per stato di
pubblicazione; il filtro lavora sulla colonna `se_pubblicata` di `notizie_view`, vera se **almeno una** pubblicazione
della notizia è in corso, quindi una notizia con più pubblicazioni può risultare pubblicata anche se le date mostrate
sono quelle di una pubblicazione scaduta.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.tipologie.notizie.form.php
Questa è la macro della pagina di gestione delle tipologie delle notizie.

### /_mod/_NO000.notizie/_src/_inc/_macro/_contenuti.tipologie.notizie.view.php
Questa è la macro della view delle tipologie delle notizie.

### /_mod/_NO000.notizie/_src/_inc/_pages/_contenuti.it-IT.php
In questo file vengono definite le pagine relative ai contenuti del modulo notizie.

### /_mod/_NO000.notizie/_src/_lib/_mysql.utils.add.php
Questa è una libreria di funzioni aggiuntive per MySQL del modulo notizie.

### /_mod/_NO000.notizie/_src/_tpl/_athena/inc/contenuti.notizie.view.filters.twig
Questo è il blocco dei filtri della view delle notizie per il template athena: sito, stato di pubblicazione
( tutte, pubblicate, non pubblicate ) e ricerca per parola chiave, sul modello di quello delle pagine.

### /_mod/_NO000.notizie/_usr/_test/_tests/backend/notizieViewCest.php
Questo è il test della view delle notizie: scrive una notizia con una pubblicazione in corso e una con la
pubblicazione scaduta, e verifica che il filtro di pubblicazione le separi e che le colonne mostrino le date.
