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
     * archivium.timeout                     | tempo massimo di risposta delle chiamate in secondi ( default 30 )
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
     * NOTA la configurazione la legge la libreria _src/_lib/_archivium.utils.php, attraverso la chiave profile. La
     * chiave servers è dichiarata ma non usata. La configurazione si può ridefinire per sito nel ramo sites.<id>.archivium ( runlevel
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

    /**
     * tempo massimo di risposta
     * =========================
     * Le funzioni di _src/_lib/_archivium.utils.php lo passano a restCall() al posto del default globale di 5 secondi
     * ( REST_TIMEOUT ), che per le liste annuali di fatture e per l'invio multipart delle fatture attive e' troppo
     * stretto: una scrittura troncata dal timeout puo' essere gia' avvenuta lato remoto. Il default globale non si
     * alza per questo, perche' terrebbe occupati i worker su tutte le altre integrazioni; un progetto lo ridefinisce
     * con archivium.timeout in src/config.yaml, o per sito.
     *
     */

    // tempo massimo di risposta in secondi
    $cf['archivium']['timeout']            = 30;
