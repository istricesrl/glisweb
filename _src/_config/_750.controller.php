<?php

    /**
     * gestione dei flussi dati
     *
     * in questo file vengono gestiti i dati in ingresso e in uscita dal framework
     *
     * introduzione
     * ============
     * Il framework gestisce i dati in ingresso e in uscita tramite la funzione controller() che viene invocata qui
     * in base ai blocchi dati ricevuti tramite uno dei seguenti canali:
     * 
     * - input tramite file di testo
     * - input tramite chiamate REST
     * - input tramite form HTTP (GET/POST)
     * 
     * L'input tramite file di testo è gestito in /_src/_config/_740.controller.php, mentre le chiamate REST vengono
     * gestite da /_src/_api/_rest.php; entrambe queste modalità vengono ricondotte poi alla terza, che è quella
     * standard di gestione dei dati tramite il framework.
     * 
     * In sostanza, se vogliamo che il framework processi un insieme di dati, è sufficiente che gli passiamo, tramite
     * uno dei metodi visti sopra, un array contenente in chiave il nome dell'entità cui i dati si riferiscono, e i dati
     * stessi andranno rappresentati come un array associativo. Si supponga ad esempio di voler inserire una riga
     * nella tabella "test" con i campi "id" e "nome", l'array che dovrò passare alla controller sarà:
     * 
     * ```
     * $_REQUEST['test'] = array(
     *    'id' => 1,
     *   'nome' => 'root'
     * );
     * ```
     * il quale può banalmente provenire tramite POST da un semplice form HTML che contenga i campi "id" e "nome",
     * ad esempio:
     * 
     * ```
     * <form method="post" action="...">
     *  <input type="text" name="test[id]" value="1" />
     *  <input type="text" name="test[nome]" value="root" />
     *  <input type="submit" value="Invia" />
     * </form>
     * ```
     * 
     * oppure in alternativa tramite una chiamata REST, con metodo POST, contenente del JSON nel body, effettuata
     * tramite cURL (è importante specificare il tipo di contenuto come application/json):
     * 
     * ```
     * curl -X POST -H "Content-Type: application/json" -d '{"test":{"id":1,"nome":"root"}}' https://.../api/rest
     * ```
     * 
     * Infine è possibile caricare i dati da un file CSV, che deve essere posizionato nella cartella /var/spool/import
     * e il cui nome deve rispettare la nomenclatura <metodo>.<tabella>.csv, ad esempio:
     * 
     * ```
     * post.test.csv
     * ```
     * 
     * con il seguente contenuto di esempio:
     * 
     * ```
     * id;nome
     * 1;root
     * 2;admin
     * 3;guest
     * ```
     * 
     * Per ulteriori dettagli su questi metodi si consiglia di leggere attentamente la documentazione relativa ai
     * file _src/_config/_740.controller.php e _src/_api/_rest.php.
     *
     * il concetto di entità
     * =====================
     * All'interno del framework è definita come un'entità l'insieme di logiche che riguardano la gestione di un
     * determinato oggetto o concetto del mondo reale; solitamente fra queste logiche è presente anche una tabella
     * MySQL che serve a memorizzare i dati relativi all'entità stessa. Un esempio di entità è l'anagrafica, che
     * si basa sulla tabella anagrafica.
     * 
     * entità virtuali
     * ---------------
     * Non tutte le entità sono necessariamente collegate a una tabella MySQL; alcune infatti sono talmente simili
     * a un'entità già dotata di una tabella che è possibile utilizzare quest'ultima come base per la memorizzazione,
     * oltre che dell'entità reale, anche di quelle virtuali che si appoggiano ad essa.
     *
     * entità collegate e vincoli di chiave esterna
     * --------------------------------------------
     * La controller() segue ricorsivamente i vincoli di chiave esterna presenti sul database (a meno che il loro
     * nome non termini con _nofollow) il che permette di gestire le entità collegate in modo automatico. Tramite la
     * ricorsione le azioni vengono infatti propagate a tutte le entità collegate, senza bisogno di specificarlo
     * manualmente ogni volta. Questo comportamento, benché molto comodo, può causare problemi di performance nel caso
     * in cui le entità collegate siano molte o molto grandi; in questi casi è possibile disabilitare la ricorsione
     * utilizzando il suffisso _nofollow nel nome della chiave esterna,
     *
     * modalità di ingresso dei dati
     * =============================
     *
     * 
     * 
     * 
     * 
     * la chiave speciale __method__
     * -----------------------------
     * 
     * 
     * 
     * 
     * 
     * la chiave speciale __table__
     * ----------------------------
     * 
     *
     * 
     * 
     * 
     * la chiave speciale __reset__
     * ----------------------------
     * 
     * 
     *
     *
     *
     * modalità di uscita dei dati
     * ===========================
     *
     *
     *
     * 
     * 
     *
     *
     *
     *
     * insiemi di dati, il concetto di vista
     * -------------------------------------
     *
     *
     *
     *
     *
     *
     * la modalità __view_mode__ e la __forced_view__
     * ----------------------------------------------
     * 
     * 
     *
     *
     *
     *
     *
     * la modalità __report_mode__
     * ---------------------------
     * 
     * 
     *
     *
     * 
     * 
     * la modalità __filesystem_mode__
     * -------------------------------
     * 
     * 
     * 
     *
     *
     *
     * richiesta di campi specifici
     * ----------------------------
     *
     *
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__fields__][]=id&__info__[comuni][__fields__][]=nome
     *
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__fields__][]=id,nome
     *
     *
     *
     * filtri sugli insiemi di dati
     * ----------------------------
     *
     *
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__filters__][id_provincia][EQ]=1
     * 
     *
     * 
     * 
     * ricerca negli insiemi di dati
     * -----------------------------
     * 
     * 
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__search__]=Bolo
     *
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__search__]=Bolo&__info__[comuni][__fields__][]=id&__info__[comuni][__fields__][]=nome
     *
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__search__]=Bolo&__info__[comuni][__fields__]=id,id_provincia,nome
     *
     *
     *
     * raggruppamento degli insiemi di dati
     * ------------------------------------
     * 
     * 
     * 
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__group__][]=id_provincia
     *
     *
     *
     *
     *
     *
     *
     *
     *
     * ordinamento degli insiemi di dati
     * ---------------------------------
     * 
     * 
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__sort__][id_provincia]=DESC
     *
     *
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__sort__][id_provincia]=ASC
     * 
     *
     *
     *
     *
     * paginazione degli insiemi dei dati
     * ----------------------------------
     *
     *
     *
     * https://glisweb.istricesrl.it/api/comuni?__info__[comuni][__pager__][page]=0&__info__[comuni][__pager__][rows]=5
     *
     *
     *
     *
     *
     *
     * persistenza di filtri e ordinamenti in $_SESSION
     * ------------------------------------------------
     *
     *
     *
     *
     *
     *
     *
     *
     *
     *
     * TODO documentare
     *
     */

    // debug
    // print_r( $_REQUEST );
    // print_r( $_POST );
    // print_r( $_GET );
    // var_dump( $cf['ws']['table'] ?? null );
    // ini_set( 'display_errors', 1 );
    // ini_set( 'display_startup_errors', 1 );
    // error_reporting( E_ALL );

    /**
     * righe vuote dei sottomoduli standard
     * ====================================
     * La guardia anti-riga-vuota di controller() salta l'INSERT di una riga nuova quando tutti i suoi campi
     * contenuto sono vuoti ( $cf['controller']['campi_contenuto'] ); qui si dichiarano quelli delle tabelle
     * standard, senza sovrascrivere quelli che un progetto ha gia' dichiarato. Una relazione fra anagrafiche
     * senza l'anagrafica collegata non e' una relazione: e' il "+" del sottomodulo salvato a vuoto.
     *
     */

    // relazioni fra anagrafiche
    if( ! isset( $cf['controller']['campi_contenuto']['relazioni_anagrafica'] ) ) {
        $cf['controller']['campi_contenuto']['relazioni_anagrafica'] = array( 'id_anagrafica_collegata' );
    }

    // barcode di articoli e prodotti: senza il barcode la riga non c'e'
    if( ! isset( $cf['controller']['campi_contenuto']['barcode'] ) ) {
        $cf['controller']['campi_contenuto']['barcode'] = array( 'barcode' );
    }

    /**
     * controller dati
     * ===============
     * 
     * 
     */

    // timer
    timerCheck( $cf['speed'], '-> inizio lavoro controller' );

    // esamino la coda
    foreach( $_REQUEST as $k => &$v ) {

        // verifico se l'elemento è un blocco dati o un dato singolo
        if( is_array( $v ) ) {

            // verifico se il blocco è speciale o contiene dati
            if( checkNomeBloccoDati( $k ) ) {

                // log
                logWrite( 'blocco dati ricevuto: ' . $k . '/' . $_SERVER['REQUEST_METHOD'], 'controller' );

                // parametri aggiuntivi
                $pi = $ci = array();

                // attivazione controller
                $cf['controller']['status'][ $k ] = controller(
                    $cf['mysql']['connection'],                             // connessione al database
                    $cf['memcache']['connection'],                          // connessione a memcache
                    $v,                                                     // blocco dati di lavoro
                    $k,                                                     // nome dell'entità su cui lavorare
                    $_SERVER['REQUEST_METHOD'],                             // metodo da applicare
                    NULL,                                                   // campo per la ricorsione
                    $_REQUEST['__err__'][ $k ],                             // array per gli errori
                    $_REQUEST['__info__'][ $k ],                            // array per le informazioni
                    $pi,                                                    // ...
                    $ci,                                                    // ...
                    $cf['speed']                                            // array per il cronometro
                );

                /**
                 * l'errore di scrittura si mostra a chi ha compilato il form ( fix 2026-12-29 )
                 * ===========================================================================
                 * La controller() scrive il motivo di un rifiuto in $_REQUEST['__info__'][ $k ]['__err__'] ( 409 per
                 * un 1062, dati duplicati; 400 per un 1054 o per un codice esterno che non si trova ), ma nessun
                 * template lo legge: il form si ricaricava con i dati di prima e senza una parola, e l'utente
                 * credeva di aver salvato. Caso megimbe 1291, segnalato il 02/12/2026: una pagina
                 * rinominata con un nome già usato sotto lo stesso genitore ( chiave unica `unica` ) non si salvava.
                 *
                 * Il motivo si accoda in $ct['etc']['errors'], che inc/errors.html stampa già in ogni pagina del
                 * template athena; per il duplicato si scrive una frase che l'utente capisce, al posto del messaggio
                 * di MySQL.
                 */
                if( $cf['controller']['status'][ $k ] >= 400 && ! empty( $_REQUEST['__info__'][ $k ]['__err__'] ) && is_string( $_REQUEST['__info__'][ $k ]['__err__'] ) ) {
                    $ct['etc']['errors'][] = ( $cf['controller']['status'][ $k ] == 409 )
                        ? 'salvataggio non riuscito: esiste già un elemento con gli stessi dati ( per esempio lo stesso nome nello stesso punto ), modificali e riprova'
                        : 'salvataggio non riuscito: ' . $_REQUEST['__info__'][ $k ]['__err__'];
                }

                // timer
                timerCheck( $cf['speed'], '-> fine elaborazione blocco ' . $k );

            } else {

                // log
                // logWrite( 'blocco dati ricevuto ma non autorizzato: ' . $k . '/' . $_SERVER['REQUEST_METHOD'], 'controller' );

            }

        }

    }

    // scollego $v
    unset( $v );

    /**
     * archiviazione dei file importati
     * ================================
     * I file CSV che _740.controller.php ha accodato in $_REQUEST passano in done/ solo qui, dopo che la controller()
     * ha scritto le loro righe: se la richiesta muore prima, il file resta nello spool e il cron lo riprende al giro
     * dopo. Ripreso, il file si rielabora da capo: le righe con l'id si riscrivono uguali, quelle in POST senza id si
     * possono duplicare; per questo _740.controller.php spezza i file lunghi, così che una parte stia in una richiesta.
     * 
     */

    // archivio i file
    if( ! empty( $cf['import']['archiviare'] ) ) {
        foreach( $cf['import']['archiviare'] as $archiviare ) {

            // sposto il file
            moveFile( $archiviare, DIR_VAR_SPOOL_IMPORT_DONE . date( 'YmdHis' ) . '/' );

            // status
            $cf['import']['info'][] = 'archiviato file ' . basename( $archiviare ) . ' in ' . DIR_VAR_SPOOL_IMPORT_DONE . date( 'YmdHis' ) . '/';

        }
    }

    // rilascio il lock dell'importazione, preso da _740.controller.php: righe scritte e file archiviati
    if( ! empty( $cf['import']['lock'] ) ) {
        flock( $cf['import']['lock'], LOCK_UN );
        fclose( $cf['import']['lock'] );
        $cf['import']['lock'] = false;
    }

    /**
     * collegamenti e scorciatoie
     * ==========================
     * 
     * 
     */

    // connetto i dati della request all'array $cf
    $cf['request']                          = &$_REQUEST;

    // collegamento all'array $ct
    $ct['request']                          = &$cf['request'];

    // collegamenti speciali
    $ct['get']                              = &$_GET;
    $ct['post']                             = &$_POST;

    /**
     * debug del runlevel
     * ==================
     * 
     * 
     * 
     */

    // debug
    // print_r( $_SESSION );
    // print_r( $_REQUEST );
    // print_r( $_REQUEST['__err__'] );
    // print_r( $_REQUEST['__info__'] );
    // if( isset( $cf['ws']['table'] ) ) {
    //    var_dump( $cf['ws']['table'] );
    //     die( print_r( $_REQUEST[ $cf['ws']['table'] ], true ) );
    // }
    // die();
