<?php

    /**
     * periferiche e profili delle periferiche
     *
     * In questo file sono impostati i profili delle periferiche e i parametri di configurazione delle periferiche
     * disponibili.
     *
     * introduzione
     * ============
     * Le periferiche sono i dispositivi che il framework raggiunge in rete per farci lavorare qualcosa: stampanti
     * di etichette e di documenti, bilance, lettori, magazzini automatici. Come per i database, la cache e SMTP, il
     * sottoarray $cf['periferiche'] comprende sia la descrizione delle periferiche sia i profili, cioè quali
     * periferiche sono attive in ogni stato del sito, oltre al link simbolico al profilo corrente.
     *
     * Il profilo serve perché una periferica sta su una rete precisa: una stampante della rete locale del cliente
     * la raggiunge la produzione installata da lui, e non lo sviluppo, che dalla sua rete non la vede.
     *
     * array di configurazione delle periferiche
     * -----------------------------------------
     * L'array $cf['periferiche']['servers'] contiene la descrizione delle periferiche disponibili; ogni periferica
     * è identificata in chiave dal proprio nome ed è descritta dalle seguenti chiavi:
     *
     * chiave           | dettagli
     * -----------------|-----------------------------------------------------------------------
     * type             | il tipo di periferica ( p.es. stampante )
     * address          | l'indirizzo ( nome host o IP ) della periferica
     * port             | la porta della periferica
     * model            | il modello della periferica
     * language         | il linguaggio che la periferica accetta ( p.es. ZPL per le stampanti Zebra )
     *
     * array di configurazione dei profili
     * -----------------------------------
     * Ogni profilo di funzionamento del sito elenca le periferiche attive nella chiave 'servers':
     *
     * chiave           | dettagli
     * -----------------|-----------------------------------------------------------------------
     * servers          | un array contenente i nomi delle periferiche attive
     *
     * Una periferica che non compare nel profilo corrente non va usata, anche se è descritta in 'servers'.
     *
     */

    /**
     * definizione delle periferiche
     * =============================
     * 
     * 
     */

    // periferiche disponibili
    $cf['periferiche']['servers']                       = array();

    /**
     * definizione dei profili
     * =======================
     * 
     * 
     */

    // profili di funzionamento
    $cf['periferiche']['profiles'][ DEVELOPEMENT ]      =
    $cf['periferiche']['profiles'][ TESTING ]           =
    $cf['periferiche']['profiles'][ PRODUCTION ]        = array();

    // debug
    // print_r( $cf['periferiche'] );
