<?php

    /**
     * esempio del tempo massimo di risposta delle chiamate Archivium col finto REST dei test
     *
     * Come _get.lista.aziende.mock.01.php, ma il finto REST ( _usr/_test/_rest.mock.php ) risponde dopo sette secondi,
     * oltre i 5 del default globale di restCall(): la chiamata riesce perché le funzioni Archivium passano
     * $cf['archivium']['timeout'] ( _src/_config/_560.archivium.php ). Stampa il risultato in JSON e se l'attesa ha
     * superato il default globale. Lo usa _usr/_test/_tests/unit/archiviumUtilsCest.php, che prima prepara la risposta
     * ritardata. Fuori dai test la chiamata va a esempio.test, che non esiste.
     *
     */

    require '../../../../_src/_config.php';

    // profilo di prova
    $cf['archivium']['profile'] = array( 'url' => 'https://esempio.test/', 'id' => 'idprova', 'apikey' => 'chiaveprova' );

    // chiamata
    $t = microtime( true );
    $r = archiviumGetListaAziende( 10, 'Data=DESC' );
    $d = microtime( true ) - $t;

    echo 'risultato: ' . json_encode( $r, JSON_UNESCAPED_SLASHES ) . PHP_EOL;
    echo 'oltre il default globale: ' . ( ( $d > 5 ) ? 'si' : 'no ( ' . round( $d, 1 ) . ' secondi )' ) . PHP_EOL;
