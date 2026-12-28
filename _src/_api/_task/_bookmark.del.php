<?php

    /**
     * segnalibri di sessione: rimozione
     *
     * Toglie dai segnalibri della sessione l'elemento __item__ del gruppo __key__, cioè
     * $_SESSION['__work__'][<__key__>]['items'][<__item__>], e restituisce in JSON i segnalibri rimasti. Se manca
     * uno dei due parametri, o l'elemento non è fra i segnalibri, non tocca niente. A differenza di
     * _bookmark.add.php non fa da interruttore: un elemento che non c'è non lo aggiunge. Basta una sessione
     * autenticata.
     *
     * Fino al 02/12/2026 c'era solo su glisweb, dove faceva l'unset senza guardare i parametri: senza __key__ o
     * __item__ dava un notice e lavorava sull'indice vuoto.
     *
     * @file
     *
     */

    // inclusione del framework
    if( ! defined( 'CRON_RUNNING' ) ) {
        if( ! defined( 'INCLUDE_SUBDIR' ) ) {
            require '../../_config.php';
        } else {
            require INCLUDE_SUBDIR . '_config.php';
        }
    }

    // verifica dei privilegi: basta essere autenticati
    checkTaskPrivilege();

    // rimozione dell'elemento, solo se c'è
    if( isset( $_REQUEST['__key__'], $_REQUEST['__item__'] ) && is_scalar( $_REQUEST['__key__'] ) && is_scalar( $_REQUEST['__item__'] ) ) {
        if( isset( $_SESSION['__work__'][ $_REQUEST['__key__'] ]['items'][ $_REQUEST['__item__'] ] ) ) {
            unset( $_SESSION['__work__'][ $_REQUEST['__key__'] ]['items'][ $_REQUEST['__item__'] ] );
        }
    }

    // output
    if( ! defined( 'CRON_RUNNING' ) ) {
        buildJson( ( isset( $_SESSION['__work__'] ) ) ? $_SESSION['__work__'] : array( 'status' => 'nessun bookmark trovato' ) );
    }
