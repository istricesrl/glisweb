<?php

    /**
     * server e profili MySQL
     *
     * In questo file sono impostati i profili di funzionamento di MySQL
     * e i parametri di configurazione dei server disponibili.
     *
     * introduzione
     * ============
     * Anche per MySQL come visto per Google viene applicata la logica dei profili. Per ulteriori
     * dettagli su questo si vedano i commenti al file _src/_config/_110.google.php.
     * 
     * Alla logica dei profili si aggiunge qui la logica dei server, per cui sotto la chiave $cf['mysql']['servers']
     * vengono dichiarati i server disponibili, che poi verranno referenziati e utilizzati nei vari profili.
     * 
     * array di configurazione dei server
     * ----------------------------------
     * L'array $cf['mysql']['servers'] contiene tutte le informazioni necessarie
     * al framework per utilizzare uno o più server MySQL. Ogni chiave rappresenta un
     * diverso server e deve puntare a un array associativo che riporti i seguenti dati:
     *
     * chiave           | dettagli
     * -----------------|-----------------------------------------------------------------------
     * address          | l'indirizzo (nome host o IP) del server
     * port             | la porta del server; facoltativa, se manca il client usa la sua ( di solito 3306 )
     * username         | il nome utente per la connessione
     * password         | la password per la connessione
     * db               | il database da utilizzare sul server
     *
     * La chiave version non si configura: la scrive _src/_config/_125.mysql.php dopo la connessione, con la
     * versione dichiarata dal server.
     *
     * array di configurazione dei profili
     * -----------------------------------
     * Ogni profilo di funzionamento del sito può avere associati server diversi; questo
     * consente lo switch veloce da un profilo all'altro senza doversi preoccupare di
     * modificare la configurazione del database. Ogni profilo è descritto da un sottoarray
     * dell'array $cf['mysql']['profiles'] nel quale ogni chiave corrisponde a un diverso
     * livello di funzionamento del framework. L'array di configurazione del profilo deve
     * contenere i seguenti campi:
     *
     * chiave           | dettagli
     * -----------------|-----------------------------------------------------------------------
     * servers          | i server attivi per il profilo
     *
     * array di configurazione delle connessioni
     * -----------------------------------------
     * L'array $cf['mysql']['connections'] non si configura: lo popola _src/_config/_125.mysql.php con una
     * connessione per ogni server del profilo corrente che risponde, e la prima diventa la connessione di
     * default $cf['mysql']['connection'], con $cf['mysql']['server'] che punta al suo server.
     *
     * struttura dei profili
     * =====================
     * Ad esempio in src/config.yaml:
     *
     * mysql:
     *   servers:
     *     default:
     *       address: "localhost"
     *       port: "3306"
     *       db: "nome_database"
     *   profiles:
     *     TEST:
     *       servers:
     *         - "default"
     *     PROD:
     *       servers:
     *         - "default"
     *
     * e le credenziali in src/shadow.yaml:
     *
     * mysql:
     *   servers:
     *     default:
     *       username: "utente"
     *       password: "password"
     *
     * NOTA username e password stanno solo nello shadow, che non si versiona; le due parti si fondono
     * col resto della configurazione in _src/_config/_125.mysql.php.
     *
     * TODO implementare bilanciamento del carico
     * 
     * TODO documentare
     *
     *
     *
     */

    /**
     * definizione dei server
     * ======================
     * 
     * 
     */

    // server disponibili
    $cf['mysql']['servers']                     = array();

    /**
     * definizione delle connessioni
     * =============================
     * 
     * 
     */

    // connessioni disponibili
    $cf['mysql']['connections']                 = array();

    /**
     * definizione dei profili
     * =======================
     * 
     * 
     */

    // profili di funzionamento
    $cf['mysql']['profiles'][ DEVELOPEMENT ]    =
    $cf['mysql']['profiles'][ TESTING ]         =
    $cf['mysql']['profiles'][ PRODUCTION ]      = array();

    /**
     * debug del runlevel
     * ==================
     * 
     * 
     */

    // debug
    // echo $cf['site']['status'];
    // die( print_r( $cf['mysql']['profile'], true ) );
    // print_r( $cf['mysql'] );
    // print_r( $cx['mysql'] );
    // error_reporting( E_ALL );
    // ini_set( 'display_errors', TRUE );
    // die( __FILE__ );
