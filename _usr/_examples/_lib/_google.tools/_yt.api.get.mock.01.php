<?php

    /**
     * esempio di yt_api_get() col finto REST dei test
     *
     * Legge i dati del video abc dalle API di YouTube, cioè https://www.googleapis.com/youtube/v3/videos, che durante i
     * test _src/_config/_595.rest.php fa deviare verso il finto REST ( _usr/_test/_rest.mock.php ), e stampa codice HTTP,
     * errore e titolo del video. Lo usa _usr/_test/_tests/unit/googleToolsCest.php, che prima prepara la risposta e dopo
     * controlla la richiesta registrata. Fuori dai test la chiamata va al vero Google, che rifiuta la chiave inesistente.
     *
     */

    require '../../../../_src/_config.php';

    list( $code, $body, $err ) = yt_api_get( 'https://www.googleapis.com/youtube/v3/videos?id=abc&part=snippet&key=prova' );

    $dati = json_decode( $body, true );

    echo 'code: ' . $code . PHP_EOL;
    echo 'errore: ' . $err . PHP_EOL;
    echo 'titolo: ' . ( ( isset( $dati['items'][0]['snippet']['title'] ) ) ? $dati['items'][0]['snippet']['title'] : '-' ) . PHP_EOL;
