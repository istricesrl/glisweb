<?php

    /**
     * server e profili Archivium
     *
     * In questo file vengono dichiarati i profili di accesso ad Archivium, l'intermediario per l'invio delle fatture
     * elettroniche allo SDI e lo scarico delle fatture passive e delle notifiche; ogni stato del deploy ( DEV, TEST,
     * PROD ) ha il suo profilo, così lo sviluppo può puntare a un account di prova e la produzione a quello vero.
     *
     * struttura della configurazione
     * ------------------------------
     * chiave                                | dettagli
     * --------------------------------------|----------------------------------------------------------------------
     * archivium.profiles.<stato>.url        | URL base delle API Archivium, a cui viene accodato l'endpoint
     * archivium.profiles.<stato>.id         | identificativo dell'account Archivium
     * archivium.profiles.<stato>.apikey     | chiave API dell'account, nello shadow
     *
     * Lo standard non dichiara profili; un progetto li configura ad esempio in src/config.yaml, con la chiave API in
     * src/shadow.yaml:
     *
     * archivium:
     *   profiles:
     *     DEV:
     *       url: "https://api.esempio.it/"
     *       id: "12345"
     *     PROD:
     *       url: "https://api.esempio.it/"
     *       id: "12345"
     *
     * NOTA la configurazione la legge la libreria _src/_lib/_archivium.utils.php, che su questa versione del framework
     * oggi non c'è: c'è solo su oldstable, e qui nessun codice attivo legge queste chiavi. La chiave servers è
     * dichiarata ma non usata. La configurazione si può ridefinire per sito nel ramo sites.<id>.archivium ( runlevel
     * 565 ), dove la chiave profile viene collegata al profilo dello stato corrente e non si configura.
     *
     */

    /**
     * definizione dei server
     * ======================
     * 
     * 
     */

    // server disponibili
    $cf['archivium']['servers']            = array();

    /**
     * definizione dei profili
     * =======================
     * 
     * 
     */

    // profili di funzionamento
    $cf['archivium']['profiles'][ DEVELOPEMENT ]        =
    $cf['archivium']['profiles'][ TESTING ]        =
    $cf['archivium']['profiles'][ PRODUCTION ]    = NULL;
