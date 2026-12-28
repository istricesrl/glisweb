<?php

    /**
     * file di esempio per la funzione zebraSetup()
     *
     * senza spostamento un'etichetta 65x56 a 203 dpi è ^PW519 ^LL448 ^LH0,0; spostata di 20 mm a destra e 2 mm in basso
     * l'origine va a 160,16 punti e larghezza e lunghezza di stampa crescono dello stesso spostamento
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // formato senza spostamento
    echo zebraSetup( array( 'l' => 65, 'h' => 56, 'dpi' => 203 ) );

    // formato con l'etichetta a 20 mm dall'inizio della testina e 2 mm dal punto in cui parte la stampa
    echo zebraSetup( array( 'l' => 65, 'h' => 56, 'dpi' => 203, 'x' => 20, 'y' => 2 ) );
