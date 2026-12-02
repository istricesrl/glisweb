<?php

    /**
     * esempio di slackTxtMsg() col finto REST dei test
     *
     * Manda un messaggio al webhook A/B/C, cioè a https://hooks.slack.com/services/A/B/C, che durante i test
     * _src/_config/_595.rest.php fa deviare verso il finto REST ( _usr/_test/_rest.mock.php ), e stampa lo status HTTP
     * restituito. Lo usa _usr/_test/_tests/unit/slackToolsCest.php, che prima prepara la risposta e dopo controlla la
     * richiesta registrata. Fuori dai test la chiamata va al vero Slack, che rifiuta il webhook inesistente.
     *
     */

    require '../../../../_src/_config.php';

    $status = slackTxtMsg( array( 'sa' => 'A', 'sb' => 'B', 'sc' => 'C' ), 'prova dal test' );

    echo 'status: ' . $status . PHP_EOL;
