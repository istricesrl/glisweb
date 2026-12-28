<?php

    /**
     * esempio di archiviumGetListaAziende() col finto REST dei test
     *
     * Imposta un profilo Archivium di prova verso https://esempio.test/ e legge le prime dieci aziende in ordine di
     * data decrescente, cioè Admin/<id>/<apikey>/Enterprises/list/10/Data=DESC, che durante i test
     * _src/_config/_595.rest.php fa deviare verso il finto REST ( _usr/_test/_rest.mock.php ); stampa il risultato in
     * JSON. Lo usa _usr/_test/_tests/unit/archiviumUtilsCest.php, che prima prepara la risposta e dopo controlla la
     * richiesta registrata. Fuori dai test la chiamata va a esempio.test, che non esiste.
     *
     */

    require '../../../../_src/_config.php';

    // profilo di prova
    $cf['archivium']['profile'] = array( 'url' => 'https://esempio.test/', 'id' => 'idprova', 'apikey' => 'chiaveprova' );

    // chiamata
    $r = archiviumGetListaAziende( 10, 'Data=DESC' );

    echo 'risultato: ' . json_encode( $r, JSON_UNESCAPED_SLASHES ) . PHP_EOL;
