<?php

    /**
     * esempio di archiviumGetListaFePassive() col finto REST dei test
     *
     * Imposta un profilo Archivium di prova verso https://esempio.test/ e legge le fatture passive dell'azienda AZ1,
     * cioè ISC/<id>/<apikey>/FEPassive/AZ1/list, che durante i test _src/_config/_595.rest.php fa deviare verso il
     * finto REST ( _usr/_test/_rest.mock.php ); stampa il risultato in JSON. Lo usa
     * _usr/_test/_tests/unit/archiviumUtilsCest.php, che prima prepara la risposta e dopo controlla la richiesta
     * registrata. Fuori dai test la chiamata va a esempio.test, che non esiste.
     *
     */

    require '../../../../_src/_config.php';

    // profilo di prova
    $cf['archivium']['profile'] = array( 'url' => 'https://esempio.test/', 'id' => 'idprova', 'apikey' => 'chiaveprova' );

    // chiamata
    $r = archiviumGetListaFePassive( 'AZ1' );

    echo 'risultato: ' . json_encode( $r, JSON_UNESCAPED_SLASHES ) . PHP_EOL;
