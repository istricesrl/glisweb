<?php

    /**
     * esempio di buildMenu()
     *
     * L'output è controllato da _usr/_test/_tests/unit/menuUtilsCest.php. Si costruisce un menu con due voci senza
     * etichetta che stanno nel percorso della pagina attiva, quindi entrano nel menu lo stesso: una ha priority AUTO,
     * e per lei il warning 'voce vuota' non deve scattare, perché l'etichetta vuota è voluta; l'altra no, e il warning
     * deve scattare. Il warning si legge da quello che buildMenu() aggiunge al log menu.warning del mese.
     *
     */

    require '../../../../_src/_config.php';

    // output
    header( 'Content-type: text/plain' );

    // pagine
    $pagine = array(
        'esempio.auto'      => array( 'menu' => array( 'esempio' => array( array( 'label' => NULL, 'priority' => 'AUTO' ) ) ) ),
        'esempio.vuota'     => array( 'menu' => array( 'esempio' => array( array( 'label' => NULL, 'priority' => 100 ) ) ) ),
        'esempio.figlio'    => array( 'parents' => array( 'id' => array( 'esempio.auto', 'esempio.vuota' ) ) )
    );

    // albero
    $albero = array(
        'esempio.auto'      => array( 'esempio.figlio' => array() ),
        'esempio.vuota'     => array( 'esempio.figlio' => array() )
    );

    // log dei warning del menu, letto da dove arriva adesso ( le richieste dei test scrivono in var/log/test/, vedi logger() )
    $log = ( ( defined( 'LOG_TEST' ) && LOG_TEST ) ? DIR_VAR_LOG . 'test/' : DIR_VAR_LOG ) . 'menu.warning.' . date( 'Ym' ) . '.log';
    $inizio = ( file_exists( $log ) ) ? filesize( $log ) : 0;

    // costruzione
    $menu = buildMenu( 'esempio', $albero, $pagine, 'esempio.figlio' );
    echo 'voci: ' . count( $menu ) . PHP_EOL;

    // warning scritti dalla costruzione
    clearstatcache();
    $scritto = ( file_exists( $log ) ) ? file_get_contents( $log, false, NULL, $inizio ) : '';
    foreach( array( 'esempio.auto', 'esempio.vuota' ) as $pagina ) {
        echo $pagina . ': ' . ( ( strpos( $scritto, 'voce vuota: ' . $pagina . ' ' ) !== false ) ? 'warning' : 'nessun warning' ) . PHP_EOL;
    }
