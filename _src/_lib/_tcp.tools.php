<?php

    /**
     * libreria per le verifiche di rete su TCP
     *
     * Questa libreria raccoglie le funzioni che verificano la raggiungibilità di un host aprendo una connessione TCP, senza
     * scambiare dati. È il modo più semplice per sapere se un servizio o una periferica di rete ( p.es. una stampante sulla
     * porta 9100, vedi $cf['periferiche'] ) è accesa e in ascolto prima di provare a usarla.
     *
     * introduzione
     * ============
     * Il controllo non usa ICMP ( il ping di sistema richiede privilegi e un processo esterno ) ma apre e chiude subito un socket
     * verso la porta indicata con fsockopen(): se la connessione riesce, l'host è raggiungibile e il servizio è in ascolto.
     * Una porta chiusa risponde subito con un rifiuto, mentre un host spento o filtrato non risponde affatto: in quel caso la
     * funzione aspetta fino al timeout, che quindi va scelto corto quando la chiamata sta dentro una richiesta HTTP.
     *
     * costanti
     * ========
     * Questa libreria non definisce e non richiede costanti.
     *
     * funzioni
     * ========
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * pingIp()                         | verifica se un host risponde su una porta TCP
     *
     * dipendenze
     * ==========
     * Questa libreria non ha dipendenze.
     *
     */

    /**
     * verifica se un host risponde su una porta TCP
     *
     * Questa funzione apre una connessione TCP verso l'host e la porta indicati e la chiude subito, restituendo true se la
     * connessione è riuscita e false altrimenti. Il timeout vale solo per l'apertura della connessione: una porta chiusa
     * risponde subito, un host spento o filtrato fa aspettare l'intero timeout.
     *
     * @param       string      $domain     l'host da verificare ( nome o indirizzo IP )
     * @param       string      $port       la porta TCP ( default 80 )
     * @param       float       $timeout    il timeout di connessione in secondi ( default 10 )
     *
     * @return      boolean                 true se l'host risponde sulla porta, false altrimenti
     *
     */
    function pingIp( $domain, $port = '80', $timeout = 10 ) {

        $file = @fsockopen( $domain, $port, $errno, $errstr, $timeout );

        if( ! $file ) {
            return false;
        }

        fclose( $file );

        return true;

    }
