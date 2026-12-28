# modulo contenuti

> **nota** — la reference dei file di questo modulo è stata travasata il 2026-09-16 dal
> `READ.md` che stava nella radice del framework. I percorsi sono verificati contro l'albero.

> **attenzione** — di questo modulo è documentata per ora la sola struttura dei file. A cosa
> serve, come si configura e come lo si usa sono da scrivere.

## i file del modulo

### /_mod/_CO000.contenuti/_src/_inc/_controllers/_contenuti.after.php
Questa controller viene eseguita dopo ogni ciclo di lavoro della funzione controller() per l'entità contenuti.

### /_mod/_CO000.contenuti/_src/_inc/_controllers/_contenuti.before.php
Questa controller viene eseguita prima di ogni ciclo di lavoro della funzione controller() per l'entità contenuti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.categorie.prodotti.form.contenuti.php
Questa è la macro della scheda di gestione contenuti della pagina di gestione delle categorie prodotti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.categorie.prodotti.form.menu.php
Questa è la macro della scheda di gestione dei menu della pagina di gestione delle categorie prodotti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.categorie.prodotti.form.sem.php
Questa è la macro della scheda di gestione SEM/SMM della pagina di gestione delle categorie prodotti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.categorie.prodotti.form.web.php
Questa è la macro della scheda di gestione web della pagina di gestione delle categorie prodotti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.marchi.form.contenuti.php
Questa è la macro della scheda contenuti del form di gestione dei marchi.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.marchi.form.sem.php
Questa è la macro della scheda SEM/SMM del form di gestione dei marchi.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.marchi.form.web.php
Questa è la macro della scheda web del form di gestione dei marchi. Come le schede web di prodotti, categorie e notizie
ha il sotto-elenco delle pubblicazioni, sulla colonna pubblicazioni.id_marchio ( dal 01/10/2026,
_202610011820.pubblicazioni.marchio.sql; prima il sotto-elenco scriveva l'id del marchio in id_notizia ed era stato
tolto ).

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.prodotti.form.contenuti.php
Questa è la macro della scheda di gestione contenuti della pagina di gestione prodotti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.prodotti.form.sem.php
Questa è la macro della scheda di gestione SEM/SMM della pagina di gestione prodotti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_catalogo.prodotti.form.web.php
Questa è la macro della scheda di gestione web della pagina di gestione prodotti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.archivio.contenuti.form.php
Questa è la macro della dashboard dell'archivio dei contenuti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.archivio.contenuti.form.testo.php
Questa è la macro della pagina di gestione dell'archivio dei contenuti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.archivio.contenuti.form.tools.php
Questa è la macro della pagina degli strumenti della pagina di gestione dei contenuti: dichiara i gruppi di riquadri come
le altre schede tools ( esportazioni, importazioni, elaborazioni, viste statiche ) e chiama _default.tools.php prima di
_default.form.php.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.archivio.contenuti.form.wysiwyg.php
Questa è la macro della scheda WYSIWYG della pagina di gestione contenuti. L'editor è Trumbowyg; se è attivo
_IM000.immagini prepara in `etc.select.immagini` l'elenco delle immagini dell'archivio ( `path` → nome ), che il
template usa per arricchire il popup di inserimento immagine ( plugin `archivioImmagini`, che ridefinisce il
pulsante `insertImage` ): scelta un'immagine dalla tendina, l'URL si compila con `site.root` + `path`. Test:
`_usr/_test/_tests/backend/wysiwygArchivioImmaginiCest.php`.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.archivio.contenuti.view.php
Questa è la macro della view dei contenuti.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.categorie.notizie.form.contenuti.php
Questa è la macro della pagina di gestione dei contenuti delle categorie di notizie.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.categorie.notizie.form.menu.php
Questa è la pagina di gestione dei menu delle categorie di notizie.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.categorie.notizie.form.metadati.php
Questa è la macro della pagina di gestione dei metadati delle categorie di notizie.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.categorie.notizie.form.sem.php
Questa è la macro della pagina di gestione SEM/SMM delle categorie di notizie.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.categorie.notizie.form.web.php
Questa è la pagina di gestione dei contenuti web delle categorie di notizie.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.notizie.form.contenuti.php
Questa è la macro della pagina di gestione dei contenuti delle notizie.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.notizie.form.metadati.php
Questa è la macro della pagina di gestione dei metadati delle notizie.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.notizie.form.sem.php
Questa è la macro della pagina di gestione SEM/SMM delle notizie.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.notizie.form.web.php
Questa è la macro della pagina di contenuti web delle notizie.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.pagine.form.contenuti.php
Questa è la macro della pagina di gestione dei contenuti delle pagine.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.pagine.form.javascript.php
Questa è la macro della scheda di gestione del javascript della pagina di gestione delle pagine.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.pagine.form.macro.php
Questa è la macro della scheda di gestione delle macro della pagina di gestione delle pagine.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.pagine.form.metadati.php
Questa è la macro della scheda di gestione metadati della pagina di gestione delle pagine.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_contenuti.pagine.form.sem.php
Quesa è la macro della pagina di gestione SEM/SMM delle pagine.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_mail.template.form.contenuti.php
Questa è la macro della scheda contenuti della pagina di gestione dei template mail.

### /_mod/_CO000.contenuti/_src/_inc/_macro/_sms.template.form.contenuti.php
Questa è la macro della scheda contenuti della pagina di gestione dei template SMS, gemella di quella dei template mail:
i contenuti per lingua del template ( mittente_nome, mittente_numero, destinatari_numero, testo della tabella contenuti ),
senza oggetto né allegati.

### /_mod/_CO000.contenuti/_src/_inc/_pages/_catalogo.it-IT.php
Questo file contiene le dichiarazioni delle pagine di gestione contenuti del catalogo prodotti.

### /_mod/_CO000.contenuti/_src/_inc/_pages/_contenuti.it-IT.php
Qui vengono definite le pagine del modulo contenuti.

### /_mod/_CO000.contenuti/_src/_inc/_pages/_mail.it-IT.php
Questo file contiene la dichiarazione delle pagine di gestione contenuti dei template mail.

### /_mod/_CO000.contenuti/_src/_inc/_pages/_sms.it-IT.php
Questo file contiene la dichiarazione delle pagine di gestione contenuti dei template SMS ( sms.template.form.contenuti ),
che /_mod/_TE000.template/_src/_inc/_pages/_sms.it-IT.php inserisce fra le linguette se il modulo contenuti è attivo.
