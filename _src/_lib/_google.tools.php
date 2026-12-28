<?php

    /**
     * libreria per le API di Google
     *
     * Questa libreria raccoglie le funzioni che parlano con le API di Google senza passare dalla libreria ufficiale
     * ( https://github.com/googleapis/google-api-php-client ), che il framework non installa.
     *
     * introduzione
     * ============
     * Per ora la libreria contiene solo la lettura di un URL delle API di YouTube Data ( v3 ), che i progetti usano per
     * leggere titolo, descrizione e durata di un video; la chiave API va nell'URL ( parametro key ) e sta nello shadow
     * del progetto, mai nei config.* versionati.
     *
     * NOTA un refresh token OAuth di Google ( necessario p.es. per le API di Google Business ) non si ottiene da questa
     * libreria ma a mano, una volta sola: si apre nel browser
     *
     * @code
     * https://accounts.google.com/o/oauth2/v2/auth?client_id=<CLIENT_ID>&response_type=code&scope=<SCOPE>&access_type=offline&redirect_uri=https://developers.google.com/oauthplayground
     * @endcode
     *
     * si autorizza l'applicazione, e il codice ottenuto si scambia col token:
     *
     * @code
     * curl --data client_id=<CLIENT_ID> --data client_secret=<CLIENT_SECRET> --data code=<AUTH_CODE> \
     *      --data redirect_uri=https://developers.google.com/oauthplayground --data grant_type=authorization_code \
     *      https://www.googleapis.com/oauth2/v4/token
     * @endcode
     *
     * costanti
     * ========
     * Questa libreria non definisce costanti.
     *
     * funzioni
     * ========
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
 * yt_api_get()                     | legge un URL delle API di YouTube con una GET
     *
     * dipendenze
     * ==========
     * Questa libreria usa l'estensione cURL di PHP; durante i test automatici la chiamata verso un host deviato passa
     * dal finto REST, con restMockUrl() di _src/_lib/_rest.tools.php ( vedi _src/_config/_595.rest.php ).
     *
     */

    /**
     * legge un URL delle API di YouTube con una GET
     *
     * Questa funzione fa una GET con cURL verso l'URL dato, già completo di parametri e chiave API, con lo stesso limite
     * di tempo per la connessione e per la risposta, e restituisce codice HTTP, corpo ed errore senza interpretarli:
     * decodificare il JSON e decidere cosa fare di un errore spetta a chi la chiama. Si usa con la destrutturazione:
     *
     * @code
     * list( $code, $body, $err ) = yt_api_get( 'https://www.googleapis.com/youtube/v3/videos?id=' . $id . '&part=snippet&key=' . $key );
     * @endcode
     *
     * Durante i test automatici l'URL verso un host deviato viene riscritto verso il finto REST, come fa restCall().
     *
     * @param       string      $url            l'URL da leggere, con parametri e chiave API
     * @param       integer     $timeoutSec     il limite di tempo in secondi, per la connessione e per la risposta
     *
     * @return      array                       codice HTTP ( 0 se la chiamata non è partita ), corpo ed errore di cURL
     *
     */
    function yt_api_get( $url, $timeoutSec = 5 ) {

        // finto REST dei test
        if( defined( 'REST_MOCK_URL' ) && defined( 'REST_MOCK_HOSTS' ) ) {
            $url = restMockUrl( $url, REST_MOCK_URL, REST_MOCK_HOSTS );
        }

        // chiamata
        $ch = curl_init( $url );
        curl_setopt_array( $ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeoutSec,
            CURLOPT_TIMEOUT => $timeoutSec
        ) );
        $body = curl_exec( $ch );
        $code = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
        $err = curl_error( $ch );
        curl_close( $ch );

        // risultato
        return array( $code, $body, $err );

    }
