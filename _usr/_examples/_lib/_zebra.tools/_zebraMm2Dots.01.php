<?php

    /**
     * file di esempio per la funzione zebraMm2Dots()
     *
     * un'etichetta 65x56 mm a 203 dpi è larga 519 punti e alta 448, a 300 dpi 768 per 661
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // 203 dpi
    var_dump( zebraMm2Dots( 65, 203 ) );
    var_dump( zebraMm2Dots( 56, 203 ) );

    // 300 dpi
    var_dump( zebraMm2Dots( 65, 300 ) );
    var_dump( zebraMm2Dots( 56, 300 ) );
