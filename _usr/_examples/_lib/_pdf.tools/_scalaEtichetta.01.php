<?php

    /**
     * file di esempio per scalaEtichetta()
     *
     * Prende un'etichetta calibrata su un riferimento di 100 x 50 mm e la riporta su un supporto di 50 x 100 mm: le
     * misure verticali scalano con l'altezza ( per 2 ), quelle orizzontali e i caratteri con la larghezza ( per 0,5 ).
     * Poi forza il corpo del carattere, che deve restare quello dichiarato, e controlla che le chiavi che misure non
     * sono ( l'allineamento ) passino invariate e che il riferimento non compaia in uscita. Infine scala un'etichetta
     * senza formato, che resta uguale al riferimento.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // output
    header( 'Content-type: text/plain' );

    // etichetta di riferimento
    $riferimento = array(
        'formato' => array( 100, 50 ),
        'verticali' => array( 'riga' => 10 ),
        'orizzontali' => array( 'margine' => 5 ),
        'caratteri' => array( 'corpo' => 8 )
    );

    // etichetta su un supporto diverso
    $m = scalaEtichetta( array(
        'formato' => array( 50, 100 ),
        'allineamento' => 'centrato',
        'riferimento' => $riferimento
    ) );
    echo 'formato: ' . implode( ' x ', $m['formato'] ) . PHP_EOL;
    echo 'riga: ' . $m['verticali']['riga'] . PHP_EOL;
    echo 'margine: ' . $m['orizzontali']['margine'] . PHP_EOL;
    echo 'corpo: ' . $m['caratteri']['corpo'] . PHP_EOL;
    echo 'allineamento: ' . $m['allineamento'] . PHP_EOL;
    echo 'riferimento in uscita: ' . ( isset( $m['riferimento'] ) ? 'si' : 'no' ) . PHP_EOL;

    // misura forzata
    $m = scalaEtichetta( array(
        'formato' => array( 50, 100 ),
        'caratteri' => array( 'corpo' => 9 ),
        'riferimento' => $riferimento
    ) );
    echo 'corpo forzato: ' . $m['caratteri']['corpo'] . PHP_EOL;
    echo 'margine con corpo forzato: ' . $m['orizzontali']['margine'] . PHP_EOL;

    // etichetta senza formato
    $m = scalaEtichetta( array( 'riferimento' => $riferimento ) );
    echo 'senza formato: ' . implode( ' x ', $m['formato'] ) . ' / riga ' . $m['verticali']['riga'] . ' / corpo ' . $m['caratteri']['corpo'] . PHP_EOL;
