<?php

    /**
     * libreria per l'invio di messaggi a Slack
     *
     * Questa libreria raccoglie le funzioni che mandano messaggi a un canale Slack attraverso un webhook in entrata
     * ( incoming webhook ), il meccanismo più semplice che Slack mette a disposizione: un URL segreto legato a un canale,
     * a cui basta fare una POST con un JSON per far comparire il messaggio, senza token né autenticazione OAuth.
     *
     * introduzione
     * ============
     * Slack consegna l'URL del webhook nella forma https://hooks.slack.com/services/<A>/<B>/<C>, dove i tre segmenti sono
     * l'identificativo del workspace, quello del webhook e il segreto. Il framework non salva l'URL intero ma i tre
     * segmenti, nelle chiavi sa, sb e sc di un webhook dei profili Slack ( vedi _src/_config/_550.slack.php ), e la
     * libreria ricompone l'URL a ogni invio; il webhook di norma è $cf['slack']['profile']['webhooks']['default'].
     *
     * Poiché l'URL contiene il segreto, i tre segmenti vanno nello shadow del progetto e non nei config.* versionati.
     *
     * costanti
     * ========
     * Questa libreria non definisce costanti; usa METHOD_POST e MIME_APPLICATION_JSON definite dal framework.
     *
     * funzioni
     * ========
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * slackTxtMsg()                    | manda un messaggio di testo a un webhook in entrata di Slack
     *
     * dipendenze
     * ==========
     * Questa libreria usa restCall() di _src/_lib/_rest.tools.php per la chiamata HTTP; durante i test automatici
     * l'host hooks.slack.com è deviato verso il finto REST ( vedi _src/_config/_595.rest.php ).
     *
     */

    /**
     * manda un messaggio di testo a un webhook in entrata di Slack
     *
     * Questa funzione compone l'URL del webhook dai tre segmenti sa, sb e sc e ci manda in POST il JSON {"text": ...}.
     * Non restituisce la risposta di Slack, che per un webhook è solo la stringa "ok", ma lo status HTTP della chiamata:
     * 200 se il messaggio è stato accettato, un codice di errore se Slack lo ha rifiutato ( p.es. 404 per un webhook
     * revocato ), 0 se la chiamata non è nemmeno partita. Chi la usa per una notifica di servizio, come l'avvio di un
     * job, di norma ignora il risultato: un Slack che non risponde non deve fermare il lavoro.
     *
     * @param       array       $c          il webhook, con le chiavi sa, sb e sc ( i tre segmenti dell'URL dopo /services/ )
     * @param       string      $t          il testo del messaggio
     *
     * @return      integer                 lo status HTTP della chiamata, 0 se la chiamata non è riuscita
     *
     */
    function slackTxtMsg( $c, $t ) {

        $r = restCall(
            'https://hooks.slack.com/services/'.$c['sa'].'/'.$c['sb'].'/'.$c['sc'],
            METHOD_POST,
            array( 'text' => $t ),
            MIME_APPLICATION_JSON,
            MIME_APPLICATION_JSON,
            $e
        );

        return $e;

    }
