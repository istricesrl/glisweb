<?php

    /**
     * server e profili SMTP
     *
     * In questo file sono impostati i profili di funzionamento di SMTP e i parametri di
     * configurazione dei server disponibili.
     *
     * introduzione
     * ============
     * Il framework utilizza SMTP per inviare mail di diverso tipo, dalle notifiche per
     * determinati eventi fino all'invio di comunicazioni, anche massicce. Pur non essendo
     * progettato per gestire vere e proprie campagne DEM, il framework integra diverse
     * funzioni di CRM e pertanto è stata posta una particolare attenzione nello sviluppo
     * di un sottosistema di gestione delle code e dell'invio delle mail robusto ed
     * efficiente.
     *
     * Analogamente a quanto già visto per la cache e per i database, il sottoarray
     * $cf['smtp'] comprende sia la configurazione dei server che quella dei profili
     * disponibili oltre al link simbolico al profilo corrente.
     *
     * array di configurazione dei server
     * ----------------------------------
     * L'array $cf['smtp']['servers'] contiene la descrizione dei server SMTP abilitati
     * nell'installazione corrente; ogni server è identificato in chiave dal proprio nome
     * ed è descritto dalle seguenti chiavi:
     *
     * chiave           | dettagli
     * -----------------|-----------------------------------------------------------------------
     * address          | l'indirizzo (nome host o IP) del server
     * port             | la porta del server (default 25)
     * username         | il nome utente per la connessione (se richiesto)
     * password         | la password per la connessione (se richiesta)
     *
     * array di configurazione dei profili
     * -----------------------------------
     * Ogni profilo di funzionamento del sito può avere associati diversi server, come già visto
     * per i database e per la cache; anche in questo caso i server disponibili sono
     * elencati nella chiave 'servers':
     *
     * chiave           | dettagli
     * -----------------|-----------------------------------------------------------------------
     * servers          | un array contenente i nomi dei server attivi; il primo è il server di default
     *
     * struttura della configurazione
     * ------------------------------
     * chiave                                | dettagli
     * --------------------------------------|----------------------------------------------------------------------
     * smtp.servers.<nome>.address           | host o IP del server
     * smtp.servers.<nome>.port              | porta del server ( default 25 ); con 587 si usa TLS, con 465 SSL
     * smtp.servers.<nome>.username          | utente per l'autenticazione, vuoto per inviare senza autenticarsi
     * smtp.servers.<nome>.password          | password per l'autenticazione, nello shadow
     * smtp.profiles.<stato>.servers         | array dei nomi dei server dello stato; il primo è quello di default
     * smtp.dkim.<dominio>.glisweb.password  | passphrase della chiave DKIM del dominio, se non c'è il file
     *                                       | etc/secret/<dominio>/dkim.password.key
     *
     * Lo standard non dichiara server, e senza server le mail non partono; un progetto li configura ad esempio in
     * src/config.yaml, con la password in src/shadow.yaml:
     *
     * smtp:
     *   servers:
     *     principale:
     *       address: "smtp.esempio.it"
     *       port: "587"
     *       username: "invii@esempio.it"
     *   profiles:
     *     DEV:
     *       servers:
     *         - "principale"
     *     PROD:
     *       servers:
     *         - "principale"
     *
     * NOTA la cifratura non si configura: la decide la porta ( TLS sulla 587, SSL sulla 465, nessuna altrimenti ). Una
     * mail in coda che nomina un server assente da smtp.servers non ricade sul default e non parte. La configurazione
     * si può ridefinire per sito nel ramo sites.<id>.smtp ( runlevel 515 ); la chiave privata DKIM sta in
     * etc/secret/<dominio>/dkim.private.pem, con il selettore fisso glisweb. Le chiavi profile e server vengono
     * collegate al runlevel 515 al profilo dello stato corrente e al suo primo server, e non si configurano.
     *
     */

    /**
     * definizione dei server
     * ======================
     * 
     * 
     */

    // server disponibili
    $cf['smtp']['servers']                      = array();

    /**
     * definizione dei profili
     * =======================
     * 
     * 
     */

    // profili di funzionamento
    $cf['smtp']['profiles'][ DEVELOPEMENT ]     =
    $cf['smtp']['profiles'][ TESTING ]          =
    $cf['smtp']['profiles'][ PRODUCTION ]       = array();

    /**
     * debug del runlevel
     * ==================
     * 
     * 
     */

    // debug
    // print_r( $cf['contents']['pages']['licenza']['content'] );
    // print_r( $cf['contents']['page'] );
    // print_r( $ct['page'] );
