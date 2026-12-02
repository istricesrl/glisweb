<?php

    /**
     * server e profili Slack
     *
     * In questo file sono impostati i profili di funzionamento di Slack, che il framework usa in due modi: per mandare
     * notifiche a un canale attraverso un webhook in entrata, con slackTxtMsg() di _src/_lib/_slack.tools.php, e per
     * indicare il canale di supporto del deploy, che _src/_api/_status/_framework.php mostra nella pagina di stato. I
     * webhook si creano dalla configurazione dell'app Slack, su https://api.slack.com/apps/.
     *
     * struttura dei profili
     * =====================
     * Come per gli altri servizi di terze parti c'è un profilo per ambiente, e il codice legge il profilo corrente,
     * $cf['slack']['profile'], impostato da _555.slack.php:
     *
     * chiave                   | dettagli
     * -------------------------|------------------------------------------------------------------------------------
     * webhooks.<w>.sa          | primo segmento dell'URL del webhook <w>, dopo https://hooks.slack.com/services/
     * webhooks.<w>.sb          | secondo segmento dell'URL del webhook <w>
     * webhooks.<w>.sc          | terzo segmento dell'URL del webhook <w>, il segreto
     * channel.url              | l'URL del canale Slack di supporto, mostrato dalla pagina di stato del framework
     *
     * Il webhook che lo standard e i moduli si aspettano si chiama default. I profili dello standard sono vuoti: Slack
     * si accende nella configurazione del progetto, e poiché l'URL del webhook è un segreto i tre segmenti vanno nello
     * shadow, ad esempio in src/shadow.yaml:
     *
     * slack:
     *   profiles:
     *     PROD:
     *       webhooks:
     *         default:
     *           sa: "T0000000"
     *           sb: "B0000000"
     *           sc: "XXXXXXXXXXXXXXXXXXXXXXXX"
     *       channel:
     *         url: "https://example.slack.com/archives/C0000000"
     *
     * La stessa struttura si può dare per un sito solo, sotto sites.<id>.slack, e _555.slack.php la sovrappone a
     * quella generale quando quel sito è il corrente.
     *
     * NOTA l'array dei server è definito per uniformità con gli altri servizi ma nessuna parte del framework lo legge.
     *
     */

    /**
     * definizione dei server
     * ======================
     * 
     * 
     */

    // server disponibili
    $cf['slack']['servers']                     = array();

    /**
     * definizione dei profili
     * =======================
     * 
     * 
     */

    // profili di funzionamento
    $cf['slack']['profiles'][ DEVELOPEMENT ]    =
    $cf['slack']['profiles'][ TESTING ]         =
    $cf['slack']['profiles'][ PRODUCTION ]      = NULL;
