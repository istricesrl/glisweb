<?php

    /**
     * esempio di ga4event() col finto REST dei test
     *
     * Manda un evento di prova allo stream G-TEST, cioè a https://www.google-analytics.com/mp/collect, che durante i
     * test _src/_config/_595.rest.php fa deviare verso il finto REST ( _usr/_test/_rest.mock.php ). La funzione non
     * restituisce niente: l'esito lo controlla _usr/_test/_tests/unit/analyticsToolsCest.php sulla richiesta registrata.
     * Fuori dai test l'evento va al vero Analytics, che lo scarta perché lo stream non esiste.
     *
     */

    require '../../../../_src/_config.php';

    ga4event(
        'G-TEST',
        'segreto',
        array(
            'client_id' => 'prova',
            'events' => array(
                array( 'name' => 'prova_dal_test', 'params' => array( 'valore' => 1 ) )
            )
        )
    );

    echo 'evento inviato' . PHP_EOL;
