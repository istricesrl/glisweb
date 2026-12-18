<?php

    /**
     * esempio di ga4purchase() col finto REST dei test
     *
     * Manda allo stream G-TEST l'evento purchase di un carrello con due articoli, uno col codice e uno col solo ID,
     * deviato durante i test verso il finto REST come in _ga4event.mock.01.php. Lo usa
     * _usr/_test/_tests/unit/analyticsToolsCest.php, che controlla il payload registrato.
     *
     */

    require '../../../../_src/_config.php';

    ga4purchase(
        'G-TEST',
        'segreto',
        array(
            'id' => 123,
            'prezzo_lordo_finale' => 45.5,
            'articoli' => array(
                array( 'codice_articolo' => 'ART-1', 'id_articolo' => 1, 'descrizione' => 'primo articolo', 'prezzo_lordo_unitario' => 10.5, 'quantita' => 3 ),
                array( 'id_articolo' => 2, 'descrizione' => 'secondo articolo', 'prezzo_lordo_unitario' => 14, 'quantita' => 1 )
            )
        )
    );

    echo 'acquisto inviato' . PHP_EOL;
