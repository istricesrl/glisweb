<?php

    /**
     * segnalibri di sessione: aggiunta
     *
     * Restituisce in JSON i segnalibri della sessione, $_SESSION['__work__']. Il file non aggiunge niente da sé:
     * lo fa il bootstrap, perché _src/_config/_715.session.php ribalta in sessione il __work__ di ogni richiesta,
     * e per ogni elemento di $_REQUEST['__work__'][<chiave>]['items'] lo aggiunge se manca e lo toglie se c'è
     * già. Quindi /task/bookmark.add?__work__[<chiave>][items][<id>][...] fa da interruttore, come i pulsanti
     * "metti fra i segnalibri" dei form e delle viste che lo chiamano ( _src/_twig/_lib/_form.twig, il template
     * _athena, le viste di _AN000.anagrafica ). Le chiavi in uso sono quelle di $cf['bookmarks']
     * ( _src/_config/_770.bookmarks.php ). Basta una sessione autenticata.
     *
     * Fino al 02/12/2026 c'era solo su glisweb, e latest lo chiamava senza averlo.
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

    // output
    if( ! defined( 'CRON_RUNNING' ) ) {
        buildJson( ( isset( $_SESSION['__work__'] ) ) ? $_SESSION['__work__'] : array( 'status' => 'nessun bookmark trovato' ) );
    }
