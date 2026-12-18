<?php

    /**
     * file di esempio per la funzione mysqlPatchCheck()
     *
     * Usa il database del deploy in sola lettura: col suo livello vero le patch si possono applicare, con un livello
     * finto a zero ( database pieno senza patch ) o sotto il canone no. Se a un database al canone manca una patch datata
     * sotto il suo livello ( simulata con un file temporaneo ) si possono applicare lo stesso, ma il buco si segnala.
     * Nel database non scrive niente.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../../../_src/_config.php';

    // dati del database del deploy
    $c = $cf['mysql']['connection'];
    $k = mysqlPatchCurrentSchema( DIR_BASE );
    $f = mysqlPatchFiles( DIR_BASE );

    // livello vero: il database del deploy è al canone
    $e = NULL;
    echo 'livello vero: ';
    var_dump( mysqlPatchCheck( $c, mysqlPatchLevel( $c ), $k, $f, $e ) );

    // livello a zero su un database pieno: va ricostruito
    $e = NULL;
    echo 'livello a zero: ';
    var_dump( mysqlPatchCheck( $c, '000000000000', $k, $f, $e ) );
    echo $e . PHP_EOL;

    // livello sotto il canone: va aggiornato passando dal rilascio precedente
    $e = NULL;
    echo 'livello sotto il canone: ';
    var_dump( mysqlPatchCheck( $c, '100000000000', $k, $f, $e ) );
    echo $e . PHP_EOL;

    // buchi: una patch finta datata fra il canone e il livello, che __patch__ non ha; il file va in testa perché
    // mysqlPatchRead() scarta i blocchi con id non crescente rispetto a quelli già letti
    $d = sys_get_temp_dir() . '/mysqlPatchCheck.' . getmypid();
    @mkdir( $d );
    $b = $d . '/_202610040000.esempio.buchi.sql';
    file_put_contents( $b, '-- | 202610040000' . PHP_EOL . 'SELECT 1;' . PHP_EOL . '-- | FINE' . PHP_EOL );
    $e = NULL;
    $w = array();
    echo 'buchi: ';
    var_dump( mysqlPatchCheck( $c, mysqlPatchLevel( $c ), $k, array_merge( array( $b ), $f ), $e, $w ) );
    echo implode( PHP_EOL, $w ) . PHP_EOL;
    unlink( $b );
    rmdir( $d );
