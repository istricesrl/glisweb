<?php

    /**
     * API per l'erogazione delle pagine del sito
     *
     * questo script ha il compito di erogare le pagine del sito dopo aver svolto le necessarie operazioni di rendering
     * 
     * introduzione
     * ============
     * Questa API si occupa di ricevere le richieste di contenuti e di trasformarle in pagine HTML. Questo implica unire i dati dell'array
     * dei contenuti ($ct) con un template (tipicamente Twig) e inviare al browser il risultato.
     *
     * logiche di render ed erogazione dei contenuti
     * =============================================
     * Ogni volta che si chiama il framework richiedendo una pagina (ad es. /cartella/pagina.html) il file .htaccess, dopo aver verificato
     * che il file richiesto non esista, dopo aver passato tutti i check per percorsi speciali come task, cartelle protette, eccetera,
     * passa a questo file il compito di erogare la pagina richiesta.
     * 
     * Le regole che nel file .htaccess si occupano di gestire questa parte sono:
     * 
     * \code{.htaccess}
     * # gestione delle pagine
     * RewriteCond %{REQUEST_FILENAME} !-f
     * RewriteRule ^([a-zA-Z0-9_\-\/]+)*[\.]*([a-zA-Z0-9_\-\/]+)* _src/_api/_pages.php?__rw__=$1&__lg__=$2 [L,QSA]
     * \endcode
     *
     * Come si vede, il file .htaccess passa a questo script due parametri GET, __rw__ e __lg__. Il primo contiene il percorso della pagina,
     * mentre il secondo contiene l'eventuale specifica della lingua ricavata dall'elaborazione dell'estensione del file richiesto (ad es.
     * /cartella/pagina.it-IT.html). Queste due informazioni vengono elaborate sia qui che nell'esecuzione del framework come spiegato nei
     * paragrafi successivi. Si supponga ad esempio di chiamare il framework indicando il seguente percorso:
     * 
     * /cartella/pagina.html
     * 
     * Secondo la regola di rewriting vista prima, si otterrà che il mod_rewrite assegni le variabili nel modo seguente:
     * 
     * - __rw__ = cartella/pagina
     * - __lg__ = html
     * 
     * Più comunemente le pagine del framework vengono chiamate con un percorso del tipo:
     * 
     * /cartella/pagina.it-IT.html
     * 
     * Il che si traduce nella seguente assegnazione:
     * 
     * - __rw__ = cartella/pagina
     * - __lg__ = it-IT
     * 
     * Per capire come queste due variabili sono elaborate dal framework, si veda la documentazione relativa rispettivamente ai file
     * _src/_config/_400.rewrite.php e _src/_config/_085.localization.php oltre alla documentazione di questo stesso file. In breve, il file
     * _src/_config/_400.rewrite.php si occupa di identificare, in base al percorso richiesto, la pagina da mostrare all'utente.
     * 
     * Per pagina si intende, nel gerdo del framework, un paragrafo di configurazione dell'array $cf['contents']['pages'] che contiene
     * le informazioni base per la costruzione di una pagina di contenuto e quindi title, h1, testo, headers, e così via. Per maggiori dettagli
     * sui campi che definiscono una pagina si veda la documentazione del file _src/_config/_310.pages.php.
     * 
     * Si tenga presente infine che, sebbene la creazione di pagine tramite la popolazione diretta dell'array $cf['contents']['pages'] sia
     * l'opzione più ovvia, il framework offre alcune alternative interessanti che vale la pena di analizzare in dettaglio, cosa che faremo
     * nel prossimo paragrafo.
     *
     * altri modi di erogare contenuti
     * ===============================
     * Si parta dal presupposto che, per come è costruito il file .htaccess del framework, la richiesta di una risorsa esistente (tipicamente,
     * un file) è di solito trasparente e viene gestita in maniera diretta, senza che il codice del framework sia chiamato in causa in nessun
     * modo. Questo consente di creare siti statici, eventualmente perfino siti completamente realizzati in HTML, all'interno della stessa
     * cartella dove si trova GlisWeb e, al netto di alcuni percorsi particolari, questo non interferirà in alcun modo con la navigazione.
     * 
     * Sebbene si tratti di un caso limite, possono darsi alcuni scenari in cui questa caratteristica del framework è necessaria, quindi sebbene
     * sia nata nelle sue versioni più antiche, è stata sempre mantenuta in quelle successive. Se possibile, è consigliabile raggruppare i
     * contenuti statici nell'apposita sotto cartella usr/pages/ come si vedrà fra poco.
     * 
     * directory ad accesso diretto
     * ----------------------------
     * Le cartelle _usr/_pages/ e usr/pages/ sono dette ad accesso diretto perché, per tutto ciò che vi è contenuto, l'esecuzione del framework
     * non viene punto invocata. In questo modo è possibile includervi qualsiasi tipo di contenuto che non venendo processato dal framework
     * verrà servito agli utenti da Apache senza alcuna elaborazione. Questa caratteristica di GlisWeb è intesa per usi particolari, in cui il
     * framework deve convivere con altri contenuti o addirittura con altri CMS.
     * 
     * contenuti statici delle pagine
     * ------------------------------
     * 
     * [...] la cartella _src/_inc/_contents e la cartella src/inc/contents contengono [...]
     * 
     * TODO documentare
     *
     */

    // debug
    // var_dump( $_REQUEST );
    // die( print_r( $_REQUEST, true ) );
    // echo 'DEBUG';
    // echo('SCRIPT_FILENAME='.($_SERVER['SCRIPT_FILENAME'] ?? ''));
    // echo('REQUEST_URI='.($_SERVER['REQUEST_URI'] ?? ''));
    // echo('INCLUDED='.print_r(get_included_files(), true));

    /**
     * tokenizzazione di __rw__
     * ========================
     * Il file _src/_config/_400.rewrite.php richiede che il contenuto della variabile __rw__ sia tokenizzato in un array. Questo viene fatto
     * tramite la funzione explode() che divide la stringa in base al carattere / dopodiché eventuali spazi in eccesso vengono rimossi
     * con l'aiuto della funzione trim(). Il risultato è un array di stringhe contenente i vari livelli del percorso richiesto.
     * 
     */

    // recupero $_SERVER['REDIRECT_URL'] se non esiste
    if( ! isset( $_SERVER['REDIRECT_URL'] ) ) {
        $_REQUEST['__rw__'] = $_SERVER['REDIRECT_URL'] = $_SERVER['REQUEST_URI'];
    }

    // tokenizzazione di __rw__
    if( isset( $_REQUEST['__rw__'] ) ) {
        $_REQUEST['__rp__'] = explode( '/', trim( $_REQUEST['__rw__'], '/' ) );
        unset( $_REQUEST['__rw__'] );
    }

    // debug
    // var_dump( $_REQUEST );
    // var_dump( $_REQUEST['__rp__'] );
    // die( print_r( $_REQUEST, true ) );

    /**
     * inclusione del framework
     * ========================
     * Come tutti i file del framework, anche questo script inizia con l'inclusione del file /_src/_config.php.
     * 
     */

    // inclusione del framework
    if( ! defined( 'INCLUDE_SUBDIR' ) ) {
        require '../_config.php';
    } else {
        require INCLUDE_SUBDIR . '_config.php';
    }

    /**
     * pagine che puntano fuori dal sito
     * =================================
     * Una pagina con 'forced' valorizzato non e' una pagina: e' un rimando a un documento che
     * sta altrove — un manuale, un allegato, un servizio esterno. Il framework le calcola gia'
     * il percorso a NULL e l'URL uguale al valore dichiarato ( _src/_config/_320.pages.php ),
     * e la navigazione la linka correttamente ( _src/_lib/_menu.utils.php ).
     *
     * Restava pero' RAGGIUNGIBILE al proprio URL interno, dove non ha ne' template ne' macro:
     * rispondeva 200 con due Notice di PHP e il percorso della document root nel corpo, anche
     * a un anonimo. Verificato l'8 settembre 2026 sul primo uso vivo di 'forced' in tutto il
     * framework: /manuale.it-IT.html dava 200 invece di 404.
     *
     * Qui la si manda dov'e' davvero. Il rimando e' 302 e non 301 perche' l'URL di destinazione
     * si compone dalla configurazione ( es. da $cf['site']['url'] ) e puo' cambiare fra un
     * ambiente e l'altro: un 301 resterebbe nella cache del browser anche dopo.
     */
    if( ! empty( $ct['page']['forced'][ $cf['localization']['language']['ietf'] ] ) ) {

        header( 'Location: ' . $ct['page']['forced'][ $cf['localization']['language']['ietf'] ], true, 302 );

        exit;

    }

    // debug
    // print_r( $ct['page'] );
    // die(print_r($ct['page']));
    // die('inizio api pages');
    // ini_set( 'display_errors', 1 );
    // ini_set( 'display_startup_errors', 1 );
    // error_reporting( E_ALL );
    // die( print_r( $ct['page']['js'], true ) );
    // echo 'DEBUG';

    // timer
    timerCheck( $cf['speed'], 'inizio eleborazione API pages' );

    // log
    logger( 'avvio API pages per ' . $_SERVER['REDIRECT_URL'] . ' -> ' . $_SERVER['REQUEST_URI'], 'pages' );

    // log
    loggerLatest( 'inizio caricamento file INI del template' );

    /**
     * parsing del file di configurazione del template
     * ===============================================
     * Ogni template deve contenere necessariamente una sottocartella etc/ contenente a sua volta un file di configurazione chiamato
     * template.conf. Questo file contiene le direttive di configurazione del template stesso e deve rispettare il formato INI, in
     * quando viene letto tramite la funzione parse_ini_file().
     * 
     * Le direttive principali che occorre specificare nel file di configurazione del template sono:
     * 
     * campo                    | descrizione
     * -------------------------|---------------------------------------------------
     * template.type            | l'unico valore ammesso per ora è twig, ma in futuro potrebbero essere implementati altri template manager
     * template.menu.\<m\>        | un array contenente le chiavi \<m\> dei menu da generare
     * template.login           | il nome del file di schema da utilizzare in caso di permessi insufficienti
     * template.default         | il nome del file di schema da utilizzare in caso di schema non specificato
     * css.external             | un array contenente i percorsi dei file CSS esterni (ossia quelli che vengono caricati da un URL esterno)
     * css.internal             | un array contenente i percorsi dei file CSS interni (ossia quelli che vengono prelevati dal framework)
     * css.template             | un array contenente i percorsi dei file CSS interni (ossia quelli che vengono prelevati dalla cartella del template)
     * css.preload              | un array contenente i percorsi dei file CSS esterni da caricare in modo asincrono (rel="preload")
     * css.cached               | un array contenente i percorsi dei file CSS esterni e in preload in cache locale (popolato automaticamente dal framework)
     * js.external              | un array contenente i percorsi dei file Js esterni (ossia quelli che vengono caricati da un URL esterno)
     * js.internal              | un array contenente i percorsi dei file Js interni (ossia quelli che vengono prelevati dal framework)
     * js.template              | un array contenente i percorsi dei file Js interni (ossia quelli che vengono prelevati dalla cartella del template)
     * js.cached                | un array contenente i percorsi dei file Js esterni in cache locale (popolato automaticamente dal framework)
     *
     * TODO controllare che questa tabella sia aggiornata
     *
     * TODO per i JavaScript esterni sarebbe utile specificare altri parametri come la firma (SRI) e il caricamento differito (async/defer
     * configurabili). Si può quindi pensare di affiancare al file di configurazione in formato INI un file di configurazione in formato JSON
     * o YAML che consenta di specificare le informazioni in modo più strutturato e che si possa sovrapporre in maniera lineare con l'array
     * $cf. In prospettiva si potrebbe poi rendere deprecato l'utilizzo del file INI in favore del JSON o dello YAML.
     * 
     */

    // debug
    // die( print_r( $ct['page']['js'], true ) );

    // file di configurazione del template
    $ct['page']['template']['ini'] = DIR_BASE . $ct['page']['template']['path'] . 'etc/template.conf';
    $ct['page']['template']['yaml'] = DIR_BASE . $ct['page']['template']['path'] . 'etc/template.yaml';

    // includo il file di configurazione del template
    if( file_exists( $ct['page']['template']['ini'] ) ) {

        // sostituisco il file di configurazione del template con la controparte custom se presente
        if( file_exists( path2custom( $ct['page']['template']['ini'] ) ) ) {
            $ct['page']['template']['ini'] = path2custom( $ct['page']['template']['ini'] );
        }

        // debug
        // die(print_r($ct['page']));

        // unisco le direttive di configurazione del file a quelle già esistenti
        // NOTA perché prima qui era $ct['page'] = array_replace_recursive(
        $ct['page'] = array_merge_recursive(
            parse_ini_file( $ct['page']['template']['ini'], true, INI_SCANNER_RAW ),
            $ct['page']
        );

        // debug
        // die(print_r($ct['page']));

        // includo i file di configurazione aggiuntivi del template
        foreach( glob( DIR_BASE . glob2custom( $ct['page']['template']['path'] ) . 'etc/template.add.conf', GLOB_BRACE ) as $addCnf ) {
            $ct['page'] = array_merge_recursive(
                parse_ini_file( $addCnf, true, INI_SCANNER_RAW ),
                $ct['page']
            );
        }

        // debug
        // print_r( $ct['page'] );
        // print_r( $ct['page']['template'] );
        // die('lettura file INI del template completata');
        // die(print_r($ct['page']));

    } elseif( file_exists( $ct['page']['template']['yaml'] ) ) {

        // debug
        // var_dump( $ct['page']['template']['yaml'] );
        // print_r( yaml_parse( file_get_contents( $ct['page']['template']['yaml'] ) ) );

        // sostituisco il file di configurazione del template con la controparte custom se presente
        if( file_exists( path2custom( $ct['page']['template']['yaml'] ) ) ) {
            $ct['page']['template']['yaml'] = path2custom( $ct['page']['template']['yaml'] );
        }

        // unisco le direttive di configurazione del file a quelle già esistenti
        // NOTA perché prima qui era $ct['page'] = array_replace_recursive(
        $ct['page'] = array_merge_recursive(
            yaml_parse( file_get_contents( $ct['page']['template']['yaml'] ) ),
            $ct['page']
        );

        // includo i file di configurazione aggiuntivi del template
        // NOTA perché prima qui era $ct['page'] = array_replace_recursive(
        foreach( glob( DIR_BASE . glob2custom( $ct['page']['template']['path'] ) . 'etc/template.add.yaml', GLOB_BRACE ) as $addCnf ) {
            $ct['page'] = array_merge_recursive(
                yaml_parse( file_get_contents( $addCnf ) ),
                $ct['page']
            );
        }

        // debug
        // die( print_r( $ct['page'], true ) );
        // print_r( $ct['page']['template'] );
        // var_dump( $ct['page']['template']['yaml'] );
        // die('lettura file YAML del template completata');
        // die( print_r( $ct['page']['js'], true ) );

    } else {

        // log
        logger( 'il file ' . $ct['page']['template']['ini'] . ' non esiste', 'template', LOG_CRIT );

        // debug
        die( 'file di configurazione del template (' . $ct['page']['template']['ini'] . ') danneggiato o mancante per la pagina #' . $ct['page']['id'] );

    }

    // timer
    timerCheck( $cf['speed'], 'fine caricamento file INI del template' );

    // log
    loggerLatest( 'fine caricamento file INI del template' );

    // debug
    // print_r( $ct['page'] );
    // print_r( $ct['page']['template'] );
    // die( print_r( $ct['page']['js'], true ) );
    // die();

    /**
     * template e tema
     * ===============
     * Fra le varie opzioni di customizzazione che offrono i template di GlisWeb c'è la possibilità di specificare un tema, ovvero
     * un CSS aggiuntivo da caricare per personalizzare ulteriormente l'aspetto del sito. Il file CSS indicato viene cercato
     * in ordine nelle cartelle css/ e css/themes/ del template. Come di consueto viene data la priorità alla versione custom
     * del tema (se presente). Se per qualche motivo si specifica un tema inesistente, il parametro theme viene ignorato.
     * 
     * Si noti che il tema viene cercato solo nel modulo base, in quanto riguarda l'intero template e non avrebbe senso pensare
     * a temi inseriti nei moduli.
     * 
     */

    // debug
    // print_r( $ct['page']['css'] );

    // aggiungo le controparti custom dei CSS
    foreach( $ct['page']['css']['template'] as $kCss => $tCss ) {
        if( is_array( $tCss ) ) {
            foreach( $tCss as $ktCss => $vtCss ) {
                $vcCss = path2custom( $ct['page']['template']['path'] . $vtCss );
                // echo $kCss . ' -> ' . $ktCss . ' -> ' . $vcCss . PHP_EOL;
                if( file_exists( DIR_BASE . $vcCss ) ) {
                    // echo 'trovato: ' . $vcCss . PHP_EOL;
                    $ct['page']['css']['custom'][ $kCss ][] = $vcCss;
                }
            }
        } else {
            $cCss = path2custom( $ct['page']['template']['path'] . $tCss );
            if( file_exists( DIR_BASE . $cCss ) ) {
                $ct['page']['css']['custom'][] = $cCss;
            }
        }
    }

    // aggiunta del tema ai CSS da caricare
    if( isset( $ct['page']['template']['theme'] ) ) {

        // se i CSS del template sono divisi per media il tema va sotto all, altrimenti in coda all'elenco piatto
        $tMedia = ( is_array( $ct['page']['css']['template'] ) && is_array( reset( $ct['page']['css']['template'] ) ) );

        foreach( array( 'css/', 'css/themes/' ) as $tDir ) {
            $tFile = $ct['page']['template']['path'] . $tDir . $ct['page']['template']['theme'];
            $tcFile = path2custom( $tFile );
            if( file_exists( DIR_BASE . $tcFile ) ) {
                if( $tMedia ) {
                    $ct['page']['css']['custom']['all'][] = $tcFile;
                } else {
                    $ct['page']['css']['custom'][] = $tcFile;
                }
            } elseif( file_exists( DIR_BASE . $tFile ) ) {
                if( $tMedia ) {
                    $ct['page']['css']['template']['all'][] = $tDir . $ct['page']['template']['theme'];
                } else {
                    $ct['page']['css']['template'][] = $tDir . $ct['page']['template']['theme'];
                }
            }
        }

    }

    // debug
    // print_r( $ct['page']['css'] );
    // die();

    // timer
    timerCheck( $cf['speed'], 'fine caricamento tema del template' );

    // log
    loggerLatest( 'fine caricamento tema del template' );

    /**
     * Content Security Policy
     * =======================
     * 
     * TODO vedi https://developer.mozilla.org/en-US/docs/Web/HTTP/CSP
     * 
     * TODO finire di implementare e documentare tutta la parte su CSP che è molto interessante.
     * 
     */

    /*

    // ...
    foreach( array( 'external', 'preload' ) as $type ) {
        if( isset( $ct['page']['css'][ $type ] ) && is_array( $ct['page']['css'][ $type ] ) ) {
            foreach( $ct['page']['css'][ $type ] as $k => $v ) {
                $ct['page']['csp']['style-src'][] = domainFromURL( $v );
            }
            $ct['page']['csp']['style-src'] = array_unique( $ct['page']['csp']['style-src'] );
        } else {
            $ct['page']['csp']['style-src'] = array();
        }
    }

    // ...
    foreach( array( 'external' ) as $type ) {
        if( isset( $ct['page']['js'][ $type ] ) && is_array( $ct['page']['js'][ $type ] ) ) {
            foreach( $ct['page']['js'][ $type ] as $k => $v ) {
                $ct['page']['csp']['script-src'][] = domainFromURL( $v );
            }
            $ct['page']['csp']['script-src'] = array_unique( $ct['page']['csp']['script-src'] );
        } else {
            $ct['page']['csp']['script-src'] = array();
        }
    }

    // ...
    if( isset( $ct['page']['csp']['default-src'] ) ) {

        // ...
        $ct['page']['csp']['default-src'] = array_merge(
            array( "'self'" ),
            array_intersect(
                $ct['page']['csp']['script-src'],
                $ct['page']['csp']['style-src']
            )
        );
    
        // ...
        $ct['page']['csp']['style-src'] = array_diff(
            $ct['page']['csp']['style-src'],
            $ct['page']['csp']['default-src']
        );

        // ...
        $ct['page']['csp']['script-src'] = array_diff(
            $ct['page']['csp']['script-src'],
            $ct['page']['csp']['default-src']
        );
    
    }

    // timer
    timerCheck( $cf['speed'], 'fine elaborazione dati per CSP' );

    // log
    loggerLatest( 'fine elaborazione dati per CSP' );

    */

    // debug
    // print_r( array_intersect( $ct['page']['csp']['script-src'], $ct['page']['csp']['style-src'] ) );
    // print_r( $ct['page'] );
    // print_r( $ct['page']['css'] );
    // print_r( $ct['page']['csp'] );
    // die();

    /**
     * controllo permessi
     * ==================
     * 
     * 
     * 
     * 
     */

    // log
    loggerLatest( 'inizio controllo permessi' );

    // debug
    // var_dump( $cf );
    // var_dump('before_call_count', is_array($cf) ? count($cf) : 'no');
    // var_dump(spl_object_id($GLOBALS['cf']));

    // switch dello schema in caso di permessi insufficienti
    if( getPagePermission( $ct['page'] ) !== true ) {
        $loginSchema = ( file_exists( DIR_BASE . $ct['page']['template']['path'] . 'login.twig' ) ) ? 'login.twig' : 'login.html';
        $ct['page']['template']['schema'] = ( isset( $ct['page']['template']['login'] ) ) ? $ct['page']['template']['login'] : $loginSchema;

        /**
         * Fix 2026-09-01: a permessi insufficienti non si eseguono nemmeno le macro.
         *
         * Fin qui il controllo cambiava soltanto lo SCHEMA — la pagina veniva renderizzata con
         * `login.html` invece che col suo template — ma poi il flusso tirava dritto e poco piu'
         * sotto includeva comunque tutte le macro della pagina. Una pagina riservata eseguiva
         * quindi per intero il proprio codice anche per un anonimo.
         *
         * Il sintomo visibile sono i notice delle macro che danno per scontata la sessione
         * autenticata (tipicamente `$_SESSION['account']['id_anagrafica']` letto senza guardia),
         * stampati sopra il form di login. Il problema vero e' che fra quelle macro ce ne sono
         * che SCRIVONO: cambiano password, toccano il carrello, creano righe. Non eseguirle e'
         * la cosa giusta a prescindere dal messaggio a video, ed e' anche quello che si aspetta
         * chi legge `auth.groups` sulla pagina.
         *
         * Le pagine pubbliche non sono toccate: `getPagePermission()` ritorna `true` quando la
         * pagina non dichiara `auth.groups`. Lo schema di login non legge da `$ct` niente che
         * venga dalle macro, quindi la pagina resa e' identica a prima, meno i notice.
         */
        $ct['page']['macro'] = array();

    } elseif( getPageContext( $ct['page'] ) !== true ) {

        // switch dello schema per le schede che richiedono un contesto che manca ( 2026-09-29 ): come per i
        // permessi niente macro, perche' fra quelle delle schede ce ne sono che scrivono; vedi getPageContext()
        $contextSchema = ( file_exists( DIR_BASE . $ct['page']['template']['path'] . 'context.twig' ) ) ? 'context.twig' : 'context.html';
        $ct['page']['template']['schema'] = ( isset( $ct['page']['template']['context'] ) ) ? $ct['page']['template']['context'] : $contextSchema;
        $ct['page']['macro'] = array();

    }

    // switch dello schema in caso di schema non specificato
    if( ! isset( $ct['page']['template']['schema'] ) ) {
        $defaultSchema = ( file_exists( DIR_BASE . $ct['page']['template']['path'] . 'default.twig' ) ) ? 'default.twig' : 'default.html';
        $ct['page']['template']['schema'] = ( isset( $ct['page']['template']['default'] ) ) ? $ct['page']['template']['default'] : $defaultSchema;
    }

    // debug
    // die( $ct['page']['template']['schema'] );
    // print_r( $ct['page']['template'] );
    // echo 'DEBUG';

    // timer
    timerCheck( $cf['speed'], 'fine controllo permessi' );

    // log
    loggerLatest( 'fine controllo permessi' );

    /**
     * macro di pagina
     * ===============
     * 
     * 
     */

    // debug
    $includes = array();

    // se ci sono macro richieste per la pagina corrente
    if( isset( $ct['page']['macro'] ) && is_array( $ct['page']['macro'] ) ) {

        // per ogni macro richiesta
        foreach( $ct['page']['macro'] as $macro ) {

            // TODO a cosa servono le macro alternative?
            // delle due servirebbero più le macro aggiuntive (pre e post)

            // cerco le macro alternative
            $macroAlternative = path2custom( str_replace( '.php', '.alt.php', $macro ) );

            // se ci sono macro alternative...
            if( file_exists( fullPath( $macroAlternative ) ) ) {

                // includo la macro alternativa
                loggerLatest( 'avvio inclusione macro -> ' . $macroAlternative );
                require fullPath( $macroAlternative );
                timerCheck( $cf['speed'], $macroAlternative );
                loggerLatest( 'fine inclusione macro -> ' . $macroAlternative );
                $includes[] = $macroAlternative;

            } else {

                // cerco la macro custom
                $macroLocal = path2custom( $macro );

                // se esiste la macro custom
                if( file_exists( fullPath( $macroLocal ) ) && $macro !== $macroLocal ) {

                    // includo la macro custom
                    loggerLatest( 'avvio inclusione macro -> ' . $macroLocal );
                    require fullPath( $macroLocal );
                    timerCheck( $cf['speed'], $macroLocal );
                    loggerLatest( 'fine inclusione macro -> ' . $macroLocal );
                    $includes[] = $macroLocal;

                } elseif( file_exists( fullPath( $macro ) ) ) {

                    // includo la macro standard
                    loggerLatest( 'avvio inclusione macro -> ' . $macro . PHP_EOL );
                    require fullPath( $macro );
                    timerCheck( $cf['speed'], fullPath( $macro ) );
                    loggerLatest( 'fine inclusione macro -> ' . $macro . PHP_EOL );
                    $includes[] = $macro;

                } else {

                    // debug
                    die( 'impossibile trovare la macro di pagina ' . $macro );

                }

            }

            // debug
            // echo $macro;

        }

    }

    // debug
    // print_r( $ct['page']['macro'] );
    // print_r( get_included_files() );
    // echo 'DEBUG';

    // timer
    timerCheck( $cf['speed'], 'fine inclusione macro' );

    // log
    loggerLatest( 'fine inclusione macro' );

    /**
     * contenuti statici
     * =================
     * 
     * 
     */

    // inclusione dei contenuti statici
    // TODO usare glob() per prendere anche i contenuti statici dai moduli
    // TODO gli ID delle pagine dovrebbero già contenere . anziché _
    // NOTA solo un contenuto statico alla volta può essere incluso, quindi individuare il criterio con cui sceglierlo
    $ctName = '_src/_inc/_contents/_'.  str_replace( '_', '.', $ct['page']['id'] ) . '.' . $cf['localization']['language']['ietf'] . '.{html,twig}';

    $ctArray = (
        array_merge(
            glob( glob2custom( DIR_BASE . $ctName ), GLOB_BRACE ),
            glob( glob2custom( DIR_MOD_ATTIVI . $ctName ), GLOB_BRACE )
        )
    );

    // ...
    rsort( $ctArray );

    // 
    // die( print_r( $ctArray, true ) );
    // die( glob2custom( DIR_BASE . $ctName ) );
    // die( glob2custom( DIR_MOD_ATTIVI . $ctName ) );

    /*
    $ctFile = DIR_SRC_INC_CONTENTS . '_' . $ctName . '.' . $cf['localization']['language']['ietf'] . '.html';
    $ctFileLocal = str_replace( '_', '', $ctFile );

    if( file_exists( $ctFileLocal ) ) {
        $ct['page']['content'][ $cf['localization']['language']['ietf'] ] = '<!-- contenuto incluso: ' . $ctFileLocal . ' -->' . PHP_EOL . readStringFromFile( $ctFileLocal );
    } elseif( file_exists( $ctFile ) ) {
        $ct['page']['content'][ $cf['localization']['language']['ietf'] ] = '<!-- contenuto incluso: ' . $ctFile . ' -->' . PHP_EOL . readStringFromFile( $ctFile );
    }
    */

    if( ! empty( $ctArray ) ) {
        $ct['page']['content'][ $cf['localization']['language']['ietf'] ] = '<!-- contenuto incluso: ' . $ctArray[0] . ' -->' . PHP_EOL . readStringFromFile( $ctArray[0] );
    }

    // debug
    // var_dump( $ctFile );
    // var_dump( $ct['page']['content'] );
    // echo 'DEBUG';

    // timer
    timerCheck( $cf['speed'], 'fine inclusione contenuti statici' );

    // log
    loggerLatest( 'fine inclusione contenuti statici' );

    /**
     * scrittura dell'indice della cache
     * =================================
     * 
     * NOTA questa cosa viene fatta qui perché l'index potrebbe essere modificato dalle macro
     * 
     * La scrittura era stata commentata il 2026-03-26, quando l'indice piatto di memcacheWrite() è stato rinominato da
     * __INDEX__ a CACHE_INDEX e le due strutture si sarebbero sovrascritte a vicenda; l'indice per tabella ha ora una
     * chiave sua, CACHE_QUERY_INDEX ( 2026-09-24 ). Si scrive solo se è cambiato, come si faceva prima, e solo se c'è una
     * connessione: senza l'estensione Memcached memcacheRead() non può nemmeno valorizzare il suo codice di errore.
     * 
     */

    // scrittura dell'indice della cache
    if( ! empty( $cf['memcache']['connection'] ) && $cf['memcache']['index'] !== memcacheRead( $cf['memcache']['connection'], 'CACHE_QUERY_INDEX' ) ) {
        memcacheWrite( $cf['memcache']['connection'], 'CACHE_QUERY_INDEX', $cf['memcache']['index'] );
    }

    // timer
    timerCheck( $cf['speed'], 'fine salvataggio indice cache' );

    /**
     * ricerca delle favicons
     * ======================
     * 
     * TODO documentare il file _src/_img/_favicon.ico e spiegare come inserire le favicons nei template
     *
     * 
     */

    // ricerca favicons
    $favicons = glob( DIR_BASE . glob2custom( $ct['page']['template']['path'] ) . 'img/favicons/*.png', GLOB_BRACE );
    if( empty( $favicons ) ) {
        $favicons = glob( DIR_BASE . glob2custom( $ct['page']['template']['path'] ) . 'img/favicons/'.$cf['site']['id'].'/*.png', GLOB_BRACE );
    }

    // preparazione favicons
    $ct['page']['template']['favicons'] = array();
    foreach( $favicons as $favicon ) {
        $path = getShortPath( dirname( $favicon ) );
        $favicon = basename( $favicon );
        preg_match_all( '/([a-z\-]*)\-([0-9x]*)\.([a-z]*)/', $favicon, $details );
        if( ! empty( $details[0][0] ) ) {
            switch( $details[1][0] ) {
                case 'apple-icon':
                    $ct['page']['template']['favicons'][] = array(
                        'rel' => 'apple-touch-icon',
                        'sizes' => $details[2][0],
                        'file' => $details[0][0],
                        'path' => $path
                    );
                break;
                case 'android-icon':
                case 'favicon':
                    $ct['page']['template']['favicons'][] = array(
                        'rel' => 'icon',
                        'sizes' => $details[2][0],
                        'file' => $details[0][0],
                        'type' => 'image/png',
                        'path' => $path
                    );
                break;
            }
        }
    }

    // debug
    // print_r( $ct['page']['template']['favicons'] );
    // print_r( $ct['contatti'] );

    // timer
    timerCheck( $cf['speed'], 'fine ricerca favicons' );

    // log
    loggerLatest( 'fine ricerca favicons' );

    /**
     * costruzione degli elementi di navigazione
     * =========================================
     * 
     * 
     * costruzione dei menu
     * --------------------
     * 
     * 
     * costruzione delle briciole di pane
     * ----------------------------------
     * 
     * 
     * costruzione del selettore multilingua
     * -------------------------------------
     * 
     * 
     * 
     */

    // debug
    // print_r( $ct['page'] );
    // print_r( $ct['page']['template']['menu'] );
    // print_r( $ct['page']['content'] );
    // if( headers_sent( $file, $line ) ) { echo $file . '->' . $line; } else { echo 'output non iniziato'; }
    // print_r( $ct['page']['css'] );

    // costruzione dei menu
    if( isset( $ct['page']['template']['menu'] ) ) {
        foreach( $ct['page']['template']['menu'] as $menu => &$nav) {
            $nav = buildMenu( $menu, $cf['contents']['tree'][ NULL ], $cf['contents']['pages'], $ct['page']['id'] );
            timerCheck( $cf['speed'], 'fine generazione menu ' . $menu );
        }
    }

    // costruzione delle briciole di pane
    $ct['page']['template']['breadcrumbs'] = buildBreadcrumbs( $ct['page'], $ct['page']['id'] );

    // costruzione del selettore lingua
    $ct['page']['template']['flags'] = buildFlags( $ct['page'], $cf['localization']['language']['ietf'] );

    // timer
    timerCheck( $cf['speed'], 'fine generazione elementi secondari di navigazione' );

    // log
    loggerLatest( 'fine generazione elementi secondari di navigazione' );

    /**
     * ricerca delle risorse minificate
     * ================================
     * 
     * 
     * 
     */

    // debug
    // print_r( $ct['page']['template'] );
    // $tms = array_keys( $cf['speed'] );
    // $run = end( $tms );
    // echo 'corsa: ' . $run;
    // die( 'float: ' . floatval( str_replace( ',', '.', $run ) ) );
    // die( print_r( $ct['page']['css'], true ) );

    // minificazione delle risorse CSS e JS ( _src/_lib/_minify.tools.php, profili ai runlevel 390 e 395 )
    // NOTA si minificano solo i livelli internal e template; il percorso restituito è relativo a DIR_BASE e comincia
    // con var/cache/min/, quindi i template non gli antepongono il percorso del template ( _inc/_page.head.twig e
    // _inc/_page.close.twig ); se la generazione fallisce si serve l'originale
    if( ! empty( $cf['minify']['profile']['attiva'] ) ) {

        // fogli di stile, per livello e per media
        if( isset( $ct['page']['css'] ) && is_array( $ct['page']['css'] ) ) {
            foreach( array( 'internal', 'template' ) as $tier ) {
                if( isset( $ct['page']['css'][ $tier ] ) && is_array( $ct['page']['css'][ $tier ] ) ) {
                    $pre = ( $tier == 'template' ) ? $ct['page']['template']['path'] : '';
                    foreach( $ct['page']['css'][ $tier ] as &$sheets ) {
                        if( is_array( $sheets ) ) {
                            foreach( $sheets as &$css ) {
                                $min = minifyCached( DIR_BASE, $pre . $css );
                                if( $min === false ) {
                                    logger( 'minificazione fallita per ' . $pre . $css, 'speed', LOG_ERR );
                                } elseif( $min != $pre . $css ) {
                                    $css = $min;
                                }
                            }
                            unset( $css );
                        }
                    }
                    unset( $sheets );
                }
            }
        }

        // timer
        timerCheck( $cf['speed'], 'fine minificazione CSS' );

        // script, per livello
        if( isset( $ct['page']['js'] ) && is_array( $ct['page']['js'] ) ) {
            foreach( array( 'internal', 'template' ) as $tier ) {
                if( isset( $ct['page']['js'][ $tier ] ) && is_array( $ct['page']['js'][ $tier ] ) ) {
                    $pre = ( $tier == 'template' ) ? $ct['page']['template']['path'] : '';
                    foreach( $ct['page']['js'][ $tier ] as &$js ) {
                        $min = minifyCached( DIR_BASE, $pre . $js );
                        if( $min === false ) {
                            logger( 'minificazione fallita per ' . $pre . $js, 'speed', LOG_ERR );
                        } elseif( $min != $pre . $js ) {
                            $js = $min;
                        }
                    }
                    unset( $js );
                }
            }
        }

        // timer
        timerCheck( $cf['speed'], 'fine minificazione JS' );

    }

    // log
    loggerLatest( 'fine minificazione CSS e JS' );

    // debug
    // die( print_r( $ct['page']['js'], true ) );

    /**
     * caching locale delle risorse esterne
     * ====================================
     *
     * Per ogni risorsa CSS/JS dichiarata in page.css.external, page.css.preload o page.js.external il framework
     * scarica il contenuto in DIR_VAR_CACHE/\<tipo\>/\<host\>/\<path\>, lo serve dal filesystem locale e sposta
     * l'URL nell'array cached ( un CSS in preload diventa quindi un foglio normale, non piu' asincrono ). I CSS estraggono anche le risorse riferite via url(); i JS
     * cachano solo il file principale. Le URL contenenti marker Twig ({{, {%, {#) non vengono cachate.
     *
     * Dalla copia locale si toglie il commento sourceMappingURL: la source map non viene cachata, e un browser con gli
     * strumenti per sviluppatori aperti la chiederebbe accanto al file, in var/cache/, dove il FilesMatch del .htaccess
     * nega i .map con un 403 che dà punti al firewall applicativo. Il 27/10/2026 una decina di richieste così, in un
     * minuto, hanno bandito la segreteria di polmasi.
     */

    // il commento che punta alla source map: //# nei JS, /*# */ nei CSS, e la vecchia forma con @
    $sourceMapUrl = '~^[ \t]*(//[#@][ \t]*sourceMappingURL=[^\r\n]*|/\*[#@][ \t]*sourceMappingURL=.*?\*/)[ \t]*$~m';

    // caching locale dei CSS esterni e di quelli in preload
    // I CSS di un tier possono avere DUE strutture:
    //  - nested  [media => [url, ...]]   tipica dei template.yaml (es. _src/_tpl/_athena)
    //  - piatta  [idx => url]            tipica dei template.conf INI (es. _src/_templates/_arianna)
    // La piatta vale come media screen, che e' quello con cui l'HTML legacy la stampa. Anche il preload si
    // copia in locale: in cache il foglio passa in cached e diventa un <link rel="stylesheet"> servito da noi.
    // Fino al 27/10/2026 la piatta e il preload restavano sulla CDN, e quando stackpath.bootstrapcdn.com non
    // rispondeva i siti coi template legacy perdevano Bootstrap e Font Awesome, cioe' tutta la grafica.
    foreach( array( 'external', 'preload' ) as $tier ) {
        if( ! isset( $ct['page']['css'][ $tier ] ) || ! is_array( $ct['page']['css'][ $tier ] ) ) { continue; }
        foreach( $ct['page']['css'][ $tier ] as $media => $sheets ) {
            $piatta = ! is_array( $sheets );
            foreach( ( $piatta ? array( $media => $sheets ) : $sheets ) as $sheet => $css ) {
                if( ! is_string( $css ) || strpos( $css, '//' ) === false ) { continue; }
                // le URL contenenti espressioni Twig sono dinamiche e vengono renderizzate da _page.head.twig: non cachabili
                if( strpos( $css, '{{' ) !== false || strpos( $css, '{%' ) !== false || strpos( $css, '{#' ) !== false ) {
                    continue;
                }
                // la query non puo' restare nel nome del file: il link emesso la porterebbe con se', e il browser
                // chiederebbe il percorso senza query, che non esiste ( fonts.googleapis.com/css2?family=..., 404 su
                // tutti i siti arianna di gimbe fino al 29/10/2026 ); al suo posto va un hash, e il file prende .css
                $cachefile = DIR_VAR_CACHE . 'css/' . str_replace( array( 'http://', 'https://' ), '', preg_replace( '/[?#].*$/', '', $css ) );
                if( ! empty( $query = parse_url( $css, PHP_URL_QUERY ) ) ) {
                    $cachefile = preg_replace( '/(\.css)?$/', '.' . md5( $query ) . '.css', $cachefile, 1 );
                }
                if( ! file_exists( $cachefile ) ) {
                    $baseUrl = parse_url( $css, PHP_URL_SCHEME ) . '://' . parse_url( $css, PHP_URL_HOST );
                    $basePath = dirname( parse_url( $css, PHP_URL_PATH ) );
                    $content = @file_get_contents( $css );
                    // come per i JS ( fix del 2026-05-18 ) si scrive solo un fetch con contenuto reale: un file vuoto
                    // non verrebbe mai servito e nemmeno riscaricato, e la risorsa resterebbe sulla CDN per sempre
                    if( $content !== false && strlen( trim( $content ) ) > 0 ) {
                        writeToFile( preg_replace( $sourceMapUrl, '', $content ), $cachefile );
                        // la query e il frammento ( font-awesome.css: fontawesome-webfont.eot?v=4.7.0, ?#iefix ) non
                        // fanno parte del percorso: senza toglierli i font non venivano copiati e le icone sparivano
                        preg_match_all( '/url\(\s*[\"\']{0,1}([a-zA-Z0-9_\.\-\/]+)(?:[?#][^\"\'\)]*){0,1}[\"\']{0,1}\s*\)/', $content, $matches );
                        foreach( array_unique( $matches[1] ) as $match ) {
                            $res = $baseUrl . ( substr( $match, 0, 1 ) == '/' ? $match : simplifyPath( $basePath . '/' . $match ) );
                            $resCache = DIR_VAR_CACHE . 'css/' . str_replace( array( 'http://', 'https://' ), '', $res );
                            if( ! file_exists( $resCache ) ) {
                                $resContent = @file_get_contents( $res );
                                // terminatore vuoto: il default di writeToFile() aggiunge un a capo, che in coda a un
                                // font WOFF lo rende piu' lungo di quanto dice la sua intestazione, e il browser lo scarta
                                if( $resContent !== false && strlen( $resContent ) > 0 ) {
                                    writeToFile( $resContent, $resCache, FILE_WRITE_OVERWRITE, '' );
                                }
                            }
                        }
                    }
                } else {
                    $content = readStringFromFile( $cachefile );
                    // le copie scaricate prima del 27/10/2026 hanno ancora il riferimento alla source map
                    if( strpos( $content, 'sourceMappingURL' ) !== false ) {
                        writeToFile( $content = preg_replace( $sourceMapUrl, '', $content ), $cachefile );
                    }
                    if( ! empty( trim( $content ) ) ) {
                        $ct['page']['css']['cached'][ ( $piatta ? 'screen' : $media ) ][] = shortPath( $cachefile );
                        if( $piatta ) {
                            unset( $ct['page']['css'][ $tier ][ $media ] );
                        } else {
                            unset( $ct['page']['css'][ $tier ][ $media ][ $sheet ] );
                        }
                    }
                }
            }
        }
    }

    // caching locale dei JS esterni
    // Alcune librerie (es. CKEditor 4) all'avvio autocalcolano la propria basePath
    // dall'URL del proprio <script src> e da lì scaricano asset accessori (config.js,
    // lang/<lingua>.js, skins/<skin>/editor.css, plugins/...). Cachare il solo file
    // principale rompe l'autoload: i 404 sugli asset accessori impediscono
    // l'inizializzazione. Skip-list per i pacchetti multi-file noti: restano in
    // page.js.external e vengono caricati direttamente dalla CDN.
    //
    // Stessa skip-list per i loader che si autoaggiornano. api.js di reCAPTCHA non e' una
    // libreria: e' un bootstrap di 977 byte che inserisce a runtime lo script vero da
    // gstatic, con la release CABLATA nell'URL e un hash SRI. Google ruota quelle release,
    // e la copia in cache resta ferma alla release del giorno in cui e' stata scaricata:
    // dopo la rotazione il browser chiede uno script che risponde 404, e con l'integrity
    // non ha nemmeno la possibilita' di cavarsela. Misurato il 04/09/2026 su questo deploy:
    // la copia del 10/06 puntava alla release ne1iDVwClkE7nKD3uA9Vqsvl, sparita, mentre
    // Google serviva 8x-4t2pegToiW8KmThtO4AQt. Effetto in pagina: i bottoni protetti da
    // reCAPTCHA rispondono al secondo o al terzo clic invece che al primo.
    //
    // Non ha senso nemmeno cacharlo: sono 977 byte e non e' il file che pesa.
    $jsCacheSkipPrefixes = array(
        'cdn.ckeditor.com/',
        'www.google.com/recaptcha/',
    );
    if( isset( $ct['page']['js']['external'] ) && is_array( $ct['page']['js']['external'] ) ) {
        foreach( $ct['page']['js']['external'] as $idx => $js ) {
            // le URL contenenti espressioni Twig sono dinamiche e vengono renderizzate da _page.close.twig: non cachabili
            if( strpos( $js, '{{' ) !== false || strpos( $js, '{%' ) !== false || strpos( $js, '{#' ) !== false ) {
                continue;
            }
            // skip pacchetti multi-file che si rompono se serviti da basePath diversa dalla CDN
            $jsHost = str_replace( array( 'http://', 'https://' ), '', $js );
            foreach( $jsCacheSkipPrefixes as $prefix ) {
                if( strpos( $jsHost, $prefix ) === 0 ) {
                    continue 2;
                }
            }
            // come per i CSS, la query diventa un hash nel nome del file
            $cachefile = DIR_VAR_CACHE . 'js/' . str_replace( array( 'http://', 'https://' ), '', preg_replace( '/[?#].*$/', '', $js ) );
            if( ! empty( $query = parse_url( $js, PHP_URL_QUERY ) ) ) {
                $cachefile = preg_replace( '/(\.js)?$/', '.' . md5( $query ) . '.js', $cachefile, 1 );
            }
            if( ! file_exists( $cachefile ) ) {
                $content = @file_get_contents( $js );
                // Fix 2026-05-18: scrivi in cache solo se il fetch ha portato contenuto reale.
                // Pre-fix un 404/DNS-fail produceva file da 0-1 byte che al request successivo
                // passavano il check `! empty($content)` (es. "\n") e venivano serviti come
                // <script> vuoti, mascherando rotture in pagina.
                if( $content !== false && strlen( trim( $content ) ) > 0 ) {
                    writeToFile( preg_replace( $sourceMapUrl, '', $content ), $cachefile );
                }
            } else {
                $content = readStringFromFile( $cachefile );
                // le copie scaricate prima del 27/10/2026 hanno ancora il riferimento alla source map
                if( strpos( $content, 'sourceMappingURL' ) !== false ) {
                    writeToFile( $content = preg_replace( $sourceMapUrl, '', $content ), $cachefile );
                }
                if( ! empty( trim( $content ) ) ) {
                    $ct['page']['js']['cached'][] = shortPath( $cachefile );
                    unset( $ct['page']['js']['external'][ $idx ] );
                }
            }
        }
    }

    /**
     * censura dell'array $ct
     * ======================
     * 
     * 
     */

    // debug
    // print_r( $ct['page'] );
    // print_r( $ct['contatti'] );
    // print_r( $ct['view']['open'] );
    // print_r( $cf['contents'] );
    // die( print_r( $ct['page']['css'], true ) );

    // l'albero delle pagine è già censurato e ordinato, una volta sola, quando si scrive la cache ( _330.pages.php ):
    // lo stacco per la durata dell'operazione, perché sui deploy con un catalogo grande pesa da solo quasi tutto $ct;
    // fino al 2026-12-23 si censurava e ordinava a ogni richiesta, e a utensilerialughese ( 9.035 pagine ) costava
    // 0,79 secondi su 1,59; la pagina corrente, $ct['page'], è un riferimento e resta censurata e ordinata come prima
    if( isset( $ct['pages'] ) ) {
        $pagine = &$ct['pages'];
        unset( $ct['pages'] );
    }

    // censuro l'array $ct per evitare fughe accidentali di informazioni sensibili
    array2censored( $ct );

    // riordino l'array $ct ricorsivamente
    rksort( $ct );

    // riattacco l'albero delle pagine e rimetto in ordine il primo livello
    if( isset( $pagine ) ) {
        $ct['pages'] = &$pagine;
        unset( $pagine );
        ksort( $ct );
    }

    // timer
    timerCheck( $cf['speed'], 'fine censura e ordinamento array $ct' );

    /**
     * rendering del template
     * ======================
     * 
     * 
     * 
     */

    // inizio le operazioni di rendering del template se è specificato il tipo di template
    if( isset( $ct['page']['template']['type'] ) ) {

        // aggiungo all'output le informazioni su GlisWeb
        echo PHP_EOL . '<!-- sito realizzato tramite GlisWeb framework (https://glisweb.istricesrl.it) -->' . PHP_EOL;

        // aggiungo all'output l'ID della pagina
        echo PHP_EOL . '<!-- ID pagina: ' . $ct['page']['id'] . ' -->' . PHP_EOL;

        // aggiungo all'output la lingua corrente
        echo PHP_EOL . '<!-- lingua: ' . $ct['localization']['language']['ietf'] . ' -->' . PHP_EOL;

        // aggiungo all'output il percorso del template
        if( ! empty( $ct['page']['template']['path'] ) ) {
            echo PHP_EOL . '<!-- template: ' . $ct['page']['template']['path'] . ' -->' . PHP_EOL;
        }

        // aggiungo all'output lo schema del template
        if( ! empty( $ct['page']['template']['schema'] ) ) {
            echo PHP_EOL . '<!-- schema: ' . $ct['page']['template']['schema'] . ' -->' . PHP_EOL;
        }

        // aggiungo all'output il tema del template
        if( ! empty( $ct['page']['template']['theme'] ) ) {
            echo PHP_EOL . '<!-- tema: ' . $ct['page']['template']['theme'] . ' -->' . PHP_EOL;
        }

        // aggiungo all'output l'uso della cache
        if( ! empty( $cf['contents']['cached'] ) ) {
            echo '<!-- struttura delle pagine trovata in cache -->';
        } else {
            echo '<!-- struttura delle pagine NON trovata in cache -->';
        }

        // aggiungo all'output una riga vuota
        echo PHP_EOL;

        // aggiungo all'output le macro incluse
        // solo in sviluppo: sono percorsi assoluti del disco, e il 04/10/2026 uno scanner li ha letti
        // nell'HTML pubblico per sapere quali file chiedere a _download.php
        if( substr( SITE_STATUS, 0, strlen( DEVELOPEMENT ) ) === DEVELOPEMENT ) {
            foreach( $includes as $include ) {
                echo '<!-- macro: ' . $include . ' -->' . PHP_EOL;
            }
        }

        // rendering del template in base al tipo
        switch( $ct['page']['template']['type'] ) {

            case 'twig':

                // timer
                timerCheck( $cf['speed'], '-> inizio operazioni di rendering' );

                // log
                logger( 'template per la pagina ' . $ct['page']['template']['path'], 'template' );

                // avvio di Twig
                $loader = new \Twig\Loader\FilesystemLoader( DIR_BASE . $ct['page']['template']['path'] );

                // timer
                timerCheck( $cf['speed'], '-> -> caricamento template' );

                // log
                loggerLatest( 'fine caricamento template Twig ' . $ct['page']['template']['path'] );

                // debug
                // print_r( $cf['twig']['profile'] );
                // print_r( $ct['page']['template']['path'] );
                // print_r( $ct['page']['template']['paths'] );
                // die( $ct['page']['template']['path'] );
                // die( DIR_MOD_ATTIVI . $ct['page']['template']['path'] );
                // die( print_r( array_unique( glob( glob2custom( DIR_MOD_ATTIVI . $ct['page']['template']['path'] ), GLOB_BRACE ) ), true ) );

                // altri file da includere
                $ct['page']['template']['paths'] = array_replace_recursive(
                    ( isset( $ct['page']['template']['paths'] ) ) ? $ct['page']['template']['paths'] : array(),
                    array_unique( glob( glob2custom( DIR_MOD_ATTIVI . $ct['page']['template']['path'] ), GLOB_BRACE ) )
                );

                // aggiungo la versione locale del template
                if( file_exists( DIR_BASE . path2custom( $ct['page']['template']['path'] ) ) ) {
                    $ct['page']['template']['paths'][] = DIR_BASE . path2custom( $ct['page']['template']['path'] );
                }

                // ordinamento degli elementi aggiunti
                // TODO questo ordinamento serve a qualcosa?
                sort( $ct['page']['template']['paths'] );

                // aggiungo i percorsi al template manager
                foreach( $ct['page']['template']['paths'] as $add ) {
                    $loader->prependPath( $add );
                }

                // log
                logger( 'path dei template aggiuntivi: ' . implode( ', ', $ct['page']['template']['paths'] ), 'twig' );

                // log
                loggerLatest( 'fine inserimento dei path aggiuntivi in Twig: ' . implode( ', ', $ct['page']['template']['paths'] ) );

                // debug
                // print_r( $cf['twig']['profile'] );
                // print_r( $ct['page']['template']['path'] );
                // print_r( $ct['page']['template']['paths'] );

                // aggiungo il percorso con le macro standard e custom
                // TODO considerare anche 'src/html/' e '_mod/.../_src/_html/' e 'mod/.../src/html/'
                if( file_exists( DIR_SRC_HTML ) ) {
                    $loader->addPath( DIR_SRC_HTML );
                    if( file_exists( path2custom( DIR_SRC_HTML ) ) ) {
                        $loader->addPath( path2custom( DIR_SRC_HTML ) );
                    }
                }

                // aggiungo il percorso con le macro standard e custom
                // TODO considerare anche 'src/twig/' e 'mod/.../src/twig/'
                if( file_exists( DIR_SRC_TWIG ) ) {
                    $loader->addPath( DIR_SRC_TWIG );
                    if( file_exists( path2custom( DIR_SRC_TWIG ) ) ) {
                        $loader->addPath( path2custom( DIR_SRC_TWIG ) );
                    }
                }

                // aggiungo i percorsi twig dei moduli attivi
                //
                // Un modulo puo' portarsi i propri snippet in _mod/<modulo>/_src/_twig/, cosi' come
                // porta le proprie librerie e i propri task: e' il modo per tenere fuori dal core il
                // codice che vale solo dove quel modulo c'e'. La glob gira su DIR_MOD_ATTIVI, quindi
                // il percorso esiste solo per i moduli ATTIVI, ed e' la ragione per cui uno snippet
                // di modulo non puo' finire in una pagina di un deploy che quel modulo non ha.
                //
                // I percorsi si aggiungono DOPO quello del core, perche' addPath() accoda: a parita'
                // di nome vince lo snippet standard, e un modulo non puo' scavalcarlo per sbaglio.
                foreach( array_unique( glob( glob2custom( DIR_MOD_ATTIVI_SRC_TWIG ), GLOB_BRACE ) ) as $add ) {
                    $loader->addPath( $add );
                }

                // log
                loggerLatest( 'fine inserimento dei path custom aggiuntivi in Twig' );

                // ambiente
                $twig = new \Twig\Environment( $loader, $cf['twig']['profile'] );

                // timer
                timerCheck( $cf['speed'], '-> -> creazione ambiente Twig' );

                // log
                loggerLatest( 'fine creazione ambiente Twig' );

                // estensioni
                $twig->addExtension( new \Twig\Extension\StringLoaderExtension() );
                $twig->addExtension( new \Twig\Extension\DebugExtension() );

                // timer
                timerCheck( $cf['speed'], '-> -> estensioni Twig' );

                // log
                loggerLatest( 'fine inclusione estensioni Twig' );

                // debug
                // print_r( $ct['page'] );
                // print_r( $ct['contatti'] );

                // renderizzo lo schema corrente
                try {
                    $html = $twig->render( $ct['page']['template']['schema'], $ct );
                } catch( \Exception $e ) {
                    die( $e->getMessage() );
                }

                // timer
                timerCheck( $cf['speed'], '-> fine render template' );

                // log
                loggerLatest( 'fine render template Twig' );

                // headers
                if( isset( $ct['page']['headers'] ) ) {
                    foreach( $ct['page']['headers'] as $header ) {
                        header( $header );
                    }
                }

                // output
                build( $html, MIME_TEXT_HTML, ENCODING_UTF8, ( ( isset( $ct['page']['headers'] ) ) ? $ct['page']['headers'] : array() ) );

                // timer
                timerCheck( $cf['speed'], '-> fine build output' );

            break;

            default:

                // log
                logger( 'tipo di template sconosciuto: ' . $ct['page']['template']['type'], 'template', LOG_CRIT );

                // debug
                die( 'tipo di template sconosciuto: ' . $ct['page']['template']['type'] );

            break;

        }

    } elseif( empty( $ct['page']['template']['type'] ) ) {

        // log
        logger( 'tipo di template non specificato', 'template' );

        // debug
        var_dump( $ct['page'] );
        die( 'tipo di template non specificato' );

    }

    // timer
    timerCheck( $cf['speed'], 'fine output' );

    // debug
    // rksort( $cf );
    // echo '<pre>' . print_r( $ct['debug'], true ) . '</pre>';
    // echo '<pre>' . print_r( $ct['pages'], true ) . '</pre>';
    // echo '<pre>' . print_r( $ct['page'], true ) . '</pre>';
    // echo '<pre>' . print_r( $ct['site'], true ) . '</pre>';
    // echo '<pre>' . print_r( $ct, true ) . '</pre>';
    // echo '<pre>' . print_r( $cf['speed'], true ) . '</pre>';
    // echo '<pre>' . print_r( $_REQUEST, true ) . '</pre>';
    // print_r( $ct['page']['headers'] );
    // print_r( $ct['contatti'] );
    // die( print_r( $ct['page']['css'], true ) );

    /**
     * invio del codice di stato HTTP
     * ==============================
     * 
     * 
     */

    // codice di stato HTTP
    // TODO verificare che questa funzione possa essere effettivamente chiamata qui
    if( isset( $ct['page']['http']['status'] ) ) {
        http_response_code( $ct['page']['http']['status'] );
    } else {
        http_response_code( 200 );
    }

    // debug
    // print_r( get_included_files() );

    // timer
    timerCheck( $cf['speed'], 'fine headers' );

    // log
    loggerLatest( 'fine invio headers HTTP' );

    /**
     * gestione dei parametri di una lettera
     * =====================================
     * 
     * 
     * TODO documentare i parametri a una sola lettera (sono nei Google Docs?)
     * 
     * 
     */

    // i parametri di una lettera sono riservati agli stati che non sono di produzione ( che non cominciano per PROD )
    if( substr( SITE_STATUS, 0, strlen( PRODUCTION ) ) != PRODUCTION ) {

        // rivelazione dei dati
        if( isset( $_REQUEST['u'] ) && is_array( $_REQUEST['u'] ) ) {
            $blocks = $_REQUEST['u'];
        } elseif( isset( $_REQUEST['u'] ) ) {
            $blocks = explode( '/', $_REQUEST['u'] );
        }

        // ...
        if( isset( $blocks ) && is_array( $blocks ) ) {
            $tpu = $ct;
            foreach( $blocks as $tu ) {
                if( isset( $tpu[ $tu ] ) ) {
                    $tpu = $tpu[ $tu ];
                }
            }
            echo '<!-- DUMP CT: ' . implode( ' / ', $blocks ) . PHP_EOL . print_r( $tpu, true ) . ' -->';
        }

        // debug
        // print_r( $cf );

    }

    // timer
    timerCheck( $cf['speed'], 'fine gestione parametri di una lettera' );

    // log
    loggerLatest( 'fine gestione parametri di una lettera' );

    /**
     * controllo della cache
     * =====================
     * 
     * 
     * sub vcl_backend_response {
     * 
     *     if (beresp.http.X-GlisWeb-No-Cache == "true") {
     *         set beresp.ttl = 0s;
     *         set beresp.uncacheable = true;
     *         unset beresp.http.Cache-Control;
     *         unset beresp.http.Expires;
     *         unset beresp.http.Pragma;
     *         unset beresp.http.X-Cache-Lifetime;
     *         unset beresp.http.X-Cache-Tags;
     *         return (deliver);
     *     }
     * 
     *     set beresp.grace = 3d;
     * 
     *     [...]
     * 
     * }
     * 
     * 
     * 
     */

    // rimuovo tutti gli header legati alla cache
    header_remove('Pragma');
    header_remove('Expires');
    header_remove('Cache-Control');
    header_remove('X-Cache-Lifetime');
    header_remove('X-GlisWeb-No-Cache');
    header_remove('X-GlisWeb-Cacheable');
    header_remove('X-Proxy-Cache');

    $ttl = ( isset( $cf['cache']['profile']['ttl'] ) ) ? intval( $cf['cache']['profile']['ttl'] ) : 3600;

    // cache del buffer
    if( ! isset( $cf['session']['account']['username'] ) && isset( $ct['page']['cacheable'] ) && $ct['page']['cacheable'] === true ) {
        echo '<!-- pagina cacheable -->' . PHP_EOL;
        header('Cache-Control: public, max-age=' . $ttl . ', s-maxage=' . $ttl);
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $ttl) . ' GMT');
        header('Pragma: cache');
        header('X-Cache-Lifetime: ' . $ttl);
        header('X-GlisWeb-Cacheable: true');
    } else {
        echo '<!-- pagina NON cacheable -->' . PHP_EOL;
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, s-maxage=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('X-Proxy-Cache: BYPASS');
        header('X-GlisWeb-No-Cache: true');
    }

    /**
     * pulizia dell'output
     * ===================
     * 
     * 
     * 
     * 
     */

    // fine del buffer
    $html = ob_get_clean();

    // debug
    // die( $html );

    // specifiche di formattazione
    $config = array(
        'indent'                 => true,
        'drop-empty-elements'    => false,
        'output-html'            => true,
        'wrap'                   => 0
    );
    
    // Tidy
    // https://api.html-tidy.org/tidy/quickref_5.6.0.html
    $tidy = new tidy;
    $tidy->parseString( $html, $config, 'utf8' );
    $tidy->cleanRepair();

    $tidy = str_replace( [ '><!--', '> <!--' ], ">\n\t<!--", $tidy );

    // output
    echo $tidy;

    // output
    echo PHP_EOL;

    /**
     * gestione cache statica delle pagine
     * ===================================
     * 
     * NOTA per Nginx si veda https://www.ryadel.com/nginx-reverse-proxy-cache-wordpress-apache-iis-windows/
     * 
     */

    // se è attiva la cache delle pagine
    if( isset( $cf['cache']['profile']['pages'] ) && ! empty( $cf['cache']['profile']['pages'] ) ) {

        // cache del buffer
        if( isset( $ct['page']['cacheable'] ) && $ct['page']['cacheable'] === true ) {
            writeToFile( $tidy, DIR_VAR_CACHE_PAGES . basename( FILE_CACHE_PAGE ) );
            echo '<!-- pagina con autorizzazione al caching -->'                . PHP_EOL;
            if( FILE_CACHE_PAGE_TIME === NULL ) {
                echo '<!-- page cached for the first time -->'                    . PHP_EOL;
            } else {
                echo '<!-- expired: ' . date( 'Y/m/d H:i:s', FILE_CACHE_PAGE_TIME ) . ' -->'    . PHP_EOL;
            }
            echo '<!-- expire: ' . date( 'Y/m/d H:i:s', FILE_CACHE_PAGE_LIMIT ) . ' -->'    . PHP_EOL;
            echo '<!-- file: ' . basename( FILE_CACHE_PAGE ) . ' -->'                . PHP_EOL;
        } else {
            echo PHP_EOL . '<!-- pagina senza autorizzazione al caching -->' . PHP_EOL;
        }
        // NOTA l'id di sessione non si stampa: nell'HTML lo legge chiunque veda la pagina, e una cache
        // condivisa lo consegnerebbe ad altri ( S-019 del censimento dei test, 28/10/2026 )

        // timer
        timerCheck( $cf['speed'], 'fine gestione cache statica delle pagine' );

        // log
        loggerLatest( 'fine gestione cache statica delle pagine' );

    } else {

        // debug
        echo PHP_EOL . '<!-- cache delle pagine disabilitata -->' . PHP_EOL;

    }

    // output
    echo PHP_EOL;

    /**
     * flush dell'output buffer
     * ========================
     * 
     * 
     */

    // debug
    if( ! empty( $_REQUEST['q'] ) ) {

        echo '<!-- REPORT VELOCITÀ' . PHP_EOL;
        print_r( $cf['speed'] );
        echo '-->' . PHP_EOL;
        echo PHP_EOL;

    }

    // debug ( senza i Set-Cookie, che portano l'id di sessione: S-019 del censimento dei test )
    foreach( headers_list() as $header ) {
        if( stripos( $header, 'Set-Cookie' ) !== 0 ) {
            echo '<!-- header: ' . $header . ' -->' . PHP_EOL;
        }
    }

    // debug
    echo '<!-- timestamp: ' . date( 'Y-m-d H:i:s' ) . ' -->' . PHP_EOL;

    // fine del buffer
    ob_end_flush();

    // timer
    timerCheck( $cf['speed'], 'fine esecuzione framework' );

    // log
    loggerLatest( 'fine esecuzione framework' );

    // debug
    // print_r( $ct['page']['css'] );
    // var_dump(headers_list());
    // var_dump( $cf['session']['accout'] );

    /**
     * chiusura del monitoraggio tempi
     * ===============================
     * 
     * 
     */

    // calcolo tempi
    $tms = array_keys( $cf['speed'] );
    $run = end( $tms );
    $flt = floatval( str_replace( ',', '.', substr( $run, 1 ) ) );

    // log
    if( $flt > 0.75 || memory_get_usage( true ) > ( 1024 * 1024 * 15 ) ) {
        writeToFile(
            $_SERVER['REQUEST_URI'] . PHP_EOL . PHP_EOL .
            'tempo di completamento per gli step di esecuzione del framework:' . PHP_EOL . PHP_EOL .
            print_r( $cf['speed'], true ) . PHP_EOL . 'tempo totale di esecuzione: ' . $flt . PHP_EOL .
            'memoria utilizzata ' . writeByte( memory_get_usage( true ) ) .
            ' (picco ' . writeByte( memory_get_peak_usage( true ) ) . ')' . PHP_EOL,
            DIR_VAR_LOG_SLOW . microtime( true ) . '.' . $_SERVER['REMOTE_ADDR'] . '.log'
        );
    }
