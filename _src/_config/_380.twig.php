<?php

    /**
     * configurazione di Twig
     *
     * In questo file vengono definiti i profili di funzionamento di Twig, il motore dei template; il profilo dello
     * stato corrente viene passato così com'è come array delle opzioni a \Twig\Environment in _src/_api/_pages.php,
     * quindi ogni chiave del profilo è un'opzione di Twig.
     *
     * nota sulla struttura dei profili
     * ================================
     * Questo è un ottimo esempio di come la struttura standard dei profili operi correttamente anche in mancanza
     * di alcuni elementi; Twig ad esempio funziona a profili ma non ha server né connessioni, quindi alcuni passaggi
     * dello schema standard dei profili sono assenti, ma gli altri sono ancora al loro posto e nell'ordine consueto:
     *
     * -# dichiarazione dei server disponibili (NO)
     * -# dichiarazione dei profili per ogni status
     * -# inizializzazione dell'array delle connessioni (NO)
     * -# applicazione della configurazione extra
     * -# collegamento di $ct (NO)
     *
     * Nel secondo file, quello esecutivo, la sequenza è:
     *
     * -# collegamento del profilo corrente
     * -# collegamento della connessione corrente (NO)
     * -# collegamento del server corrente (NO)
     *
     * struttura della configurazione
     * ------------------------------
     * chiave                                | dettagli
     * --------------------------------------|----------------------------------------------------------------------
     * twig.profiles.<stato>.debug           | vero per attivare la modalità di debug di Twig ( la funzione dump() )
     * twig.profiles.<stato>.cache           | cartella della cache dei template compilati, falso per non usarla;
     *                                       | se dichiarata viene creata al runlevel 385
     * twig.profiles.<stato>.<opzione>       | ogni altra opzione di \Twig\Environment ( auto_reload,
     *                                       | strict_variables, autoescape, charset... )
     *
     * Lo standard attiva il debug in DEV e TEST e la cache in PROD; un progetto può cambiarlo ad esempio in
     * src/config.yaml:
     *
     * twig:
     *   profiles:
     *     PROD:
     *       auto_reload: true
     *
     * NOTA la configurazione si fonde con array_replace_recursive(), quindi le opzioni dello standard restano se non
     * vengono ridefinite. La chiave profile viene collegata al runlevel 385 al profilo dello stato corrente e non si
     * configura; uno stato senza profilo ( ad esempio PRODSITO ) va dichiarato nella configurazione del progetto. I
     * template delle mail ( _src/_lib/_mail.tools.php ) e twig.tools usano un ambiente proprio e non leggono questi
     * profili.
     *
     */

    /**
     * definizione dei profili
     * =======================
     * 
     * 
     */

    // profili di funzionamento di Twig per DEV/TEST
    $cf['twig']['profiles'][ DEVELOPEMENT ] =
    $cf['twig']['profiles'][ TESTING ]      = array(
        'debug' => true
    );

    // profilo di funzionamento di Twig per PROD
    $cf['twig']['profiles'][ PRODUCTION ]   = array(
        'cache' => DIR_VAR_CACHE_TWIG
    );
