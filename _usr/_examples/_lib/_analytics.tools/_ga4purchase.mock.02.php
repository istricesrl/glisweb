<?php

    /**
     * esempio di ga4purchase() con un carrello senza articoli
     *
     * Come _ga4purchase.mock.01.php, ma il carrello non ha articoli: l'evento parte con items vuoto e senza notice.
     *
     */

    require '../../../../_src/_config.php';

    ga4purchase( 'G-TEST', 'segreto', array( 'id' => 124, 'prezzo_lordo_finale' => 0, 'articoli' => array() ) );

    echo 'acquisto inviato' . PHP_EOL;
