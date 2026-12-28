<?php

    /**
     * libreria di supporto per la gestione di utenti e permessi
     * 
     * Questa libreria contiene le funzioni per la gestione di utenti e permessi. Per una trattazione dettagliata
     * sul sistema di autorizzazione del framework si faccia riferimento ai commenti del file dev/_src/_config/_200.auth.php.
     *
     * introduzione
     * ============
     * Questa libreria è pensata per semplificare le verifiche su permessi e diritti, fornendo funzioni semplici che
     * consentano di scrivere codice più chiaro e leggibile.
     *
     * costanti
     * ========
     * Questa libreria non definisce costanti proprie.
     * 
     * funzioni
     * ========
     * Le funzioni di questa libreria sono divise in tre gruppi, le funzioni per i permessi, quelle per i diritti e quelle
     * di utilità generale.
     * 
     * funzioni per i permessi
     * -----------------------
     * Queste funzioni riguardano specificamente le operazioni di verifica dei permessi degli utenti.
     * 
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * getPagePermission()              | verifica se l'utente ha i permessi per accedere a una pagina
     * getAclPermission()               | verifica se l'utente ha i permessi per effettuare un'azione su una tabella
     * getPrivilege()                   | verifica se l'utente ha un privilegio
     * checkTaskPrivilege()             | protegge un task o una stampa, interrompendo l'esecuzione se i privilegi non bastano
     * getTaskLoginRedirect()           | restituisce la pagina dove mandare a fare il login un anonimo che apre un task dal browser
     * getLoginRitorno()                | restituisce, togliendolo dalla sessione, l'URL dove tornare dopo il login
     *
     * funzioni per i diritti
     * ----------------------
     * Queste funzioni riguardano specificamente le operazioni di verifica dei diritti degli utenti.
     * 
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * getAclRights()                   | verifica se l'utente ha i diritti per effettuare una certa azione su una data riga di una tabella
     * getAclRightsAccountId()          | restituisce l'ID dell'account corrente
     * getAclRightsTable()              | restituisce il nome della tabella di ACL per una data tabella
     * 
     * funzioni di utilità generale
     * ----------------------------
     * Queste funzioni riguardano specificamente le operazioni di utilità generale.
     * 
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * checkFirmaImportazione()         | verifica la firma di importazione
     * 
     * dipendenze
     * ==========
     * Questa libreria ha alcune dipendenze che devono essere soddisfatte per funzionare correttamente. In particolare
     * sono richieste le seguenti funzioni:
     * 
     * funzione                         | libreria di appartenenza
     * ---------------------------------|---------------------------------------------------------------
     * logger()                         | core
     * 
     * changelog
     * =========
     * Questa sezione riporta la storia delle modifiche più significative apportate alla libreria.
     *
     * data             | autore               | descrizione
     * -----------------|----------------------|---------------------------------------------------------------
     * 2025-05-18       | Fabio Mosti          | refactoring completo della libreria
     * 
     * licenza
     * =======
     * Questa libreria fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed è distribuita
     * sotto licenza Open Source. Fare riferimento alla pagina GitHub del progetto per i dettagli.
     * 
     * 
     * 
     */

    /**
     * FUNZIONI PER I PERMESSI
     */

    /**
     * questa funzione verifica se l'utente ha i permessi per accedere a una pagina
     *
     * Questa funzione verifica se l'utente ha i permessi per accedere a una pagina incrociando i gruppi associati
     * all'account corrente (salvati in $_SESSION['account']['gruppi']) con i gruppi autorizzati a visualizzare la pagina
     * (presenti in $cf['contents']['pages'][$p]['auth']['groups']).
     * 
     * Se l'utente non ha i permessi per accedere alla pagina, viene restituito false, altrimenti true. Se la pagina
     * non ha restrizioni di accesso, viene restituito true; se l'utente non ha gruppi con cui richiedere l'accesso, viene
     * restituito false.
     * 
     * @param       string      $p      ID della pagina
     * 
     * @return      boolean             true se l'utente ha i permessi per accedere alla pagina, false altrimenti
     * 
     */
    function getPagePermission( $p ) {

        // namespace globale
        global $cf;

        // se viene passato $cf['page'] anziché l'ID della pagina
        if(is_array($p)) {
            $p = $p['id'];
        }

        // debug
        // var_dump($p);
        // var_dump($cf);
        // var_dump('GLOBALS_has_cf', array_key_exists('cf', $GLOBALS));
        // var_dump('cf_is_array_and_count', is_array($GLOBALS['cf'] ?? null) ? count($GLOBALS['cf']) : 'no');
        // var_dump(spl_object_id($GLOBALS['cf']));

        // pagina su cui lavorare
        if(isset($cf['contents']['pages'][$p])) {

            // scorciatoia
            $pag = $cf['contents']['pages'][$p];

            // debug
            // var_dump($pag['auth']['groups'], $_SESSION['account']['gruppi']);

            // controllo
            if(! isset($pag['auth']['groups'])) {

                // la pagina non ha restrizioni di accesso
                return true;

            } elseif(! isset($_SESSION['account']['gruppi'])) {

                // l'utente non ha gruppi con cui richiedere l'accesso
                return false;

            } elseif(count(array_intersect($pag['auth']['groups'], $_SESSION['account']['gruppi'])) > 0) {

                // c'è un intersezione fra i gruppi dell'utente e quelli autorizzati a visualizzare la pagina
                return true;

            }
        }

        // di default, ritorno false
        return false;

    }

    /**
     * questa funzione verifica se una pagina ha il contesto di cui ha bisogno
     *
     * Le schede alla destra della prima di un gruppo ( etc.tabs della definizione pagina ) lavorano
     * sull'oggetto aperto nella prima scheda, e senza il suo id non hanno niente su cui lavorare: si
     * aprirebbero lo stesso, eseguirebbero la loro macro e salverebbero oggetti secondari scollegati.
     *
     * Hanno un contesto i soli gruppi la cui prima scheda e' un modulo, cioe' finisce in `.form`: i
     * gruppi che cominciano con una vista hanno a destra altre viste, stampe e strumenti globali, che
     * un id non lo chiedono. Un gruppo fuori da questa convenzione non viene controllato.
     *
     * L'id si cerca su qualunque tabella della richiesta, perche' la tabella del modulo la dichiara la
     * macro, che quando si chiama questa funzione non e' ancora stata eseguita.
     *
     * @param       string      $p      ID della pagina
     *
     * @return      boolean             false se la pagina richiede un contesto che manca, true altrimenti
     *
     */
    function getPageContext( $p ) {

        // namespace globale
        global $cf;

        // se viene passato $cf['page'] anziché l'ID della pagina
        if( is_array( $p ) ) {
            $p = $p['id'];
        }

        // schede del gruppo
        $tabs = ( isset( $cf['contents']['pages'][ $p ]['etc']['tabs'] ) ) ? $cf['contents']['pages'][ $p ]['etc']['tabs'] : array();

        // la prima scheda, o una pagina fuori da un gruppo con contesto, non chiede niente
        if( count( $tabs ) < 2 || $p == reset( $tabs ) || substr( reset( $tabs ), -5 ) != '.form' ) {
            return true;
        }

        // cerco l'id dell'oggetto su qualunque tabella della richiesta
        foreach( $_REQUEST as $k => $v ) {
            if( is_array( $v ) && ! empty( $v['id'] ) ) {
                return true;
            }
        }

        // contesto mancante
        return false;

    }

    /**
     * questa funzione verifica se l'utente ha i permessi per effettuare un'azione su una tabella
     * 
     * Questa funzione verifica tramite il confronto fra i permessi dell'utente e quelli della tabella
     * se l'utente ha i permessi per effettuare una certa azione su quella tabella. I permessi dell'utente
     * sono memorizzati in $_SESSION['account']['permissions'], organizzati in un array associativo con le
     * chiavi costituite dal nome della tabella e i valori costituiti da un array di permessi ossia di
     * azioni che possono essere effettuate. Se l'azione richiesta è presente fra i permessi dell'utente,
     * viene restituito true, altrimenti false.
     * 
     * @param       string      $t      nome della tabella
     * @param       string      $a      azione da effettuare
     * @param       array       $i      array dei permessi dell'utente per la tabella
     * 
     * @return      boolean             true se l'utente ha i permessi per effettuare l'azione, false altrimenti
     *
     */
    function getAclPermission($t, $a, &$i = NULL) {

        // namespace globale
        global $cf;

        // le entità con suffisso _attivi e _archiviati di default hanno gli stessi permessi dell'entità base
        // TODO fare questa cosa solo se non esiste il permesso esplicito per attivi e archiviati
        // NOTA _attivi e _archiviati sono suffissi obsoleti
        // $t = str_replace(array('_attivi', '_archiviati'), '', $t);

        // log
        logger('richiesta di permessi per ' . $t . '/' . $a, 'auth');

        // controllo permessi
        if (isset($_SESSION['account']['permissions'][$t])) {

            // log
            logger('permessi settati in SESSION per ' . $t, 'auth', LOG_INFO);

            // passaggio ricorsivo dei permessi
            $i['__auth__'] = $_SESSION['account']['permissions'][$t];

            // stringa dei permessi ricorsivi
            $auth = implode(',', $i['__auth__']);

            // autorizzazione
            if (in_array($a, $i['__auth__'])) {

                // log
                logger('accesso consentito per permessi espliciti ' . $t . '/' . $a . ' -> ' . $auth, 'auth');

                // concessione del permesso
                return true;

            } elseif (in_array(CONTROL_FULL, $i['__auth__'])) {

                // log
                logger('accesso consentito per FULL CONTROL ' . $t . '/' . $a . ' -> ' . $auth, 'auth');

                // concessione del permesso
                return true;

            } elseif (in_array(CONTROL_FILTERED, $i['__auth__'])) {

                // log
                logger('accesso consentito per FILTERED CONTROL ' . $t . '/' . $a . ' -> ' . $auth, 'auth');

                // concessione del permesso
                return true;

            } else {

                // log
                logger('accesso non consentito per ' . $t . '/' . $a . ' in ' . $auth, 'auth', LOG_INFO);

                // negazione del permesso
                return false;

            }

        }

        // lettura concessa agli anonimi sulle tabelle pubbliche ( vedi _250.auth.php )
        if (empty($_SESSION['account']['id'])
            && $a == METHOD_GET
            && isset($cf['auth']['guests']) && in_array($t, $cf['auth']['guests'], true)
            && isset($cf['auth']['permissions'][$t][METHOD_GET]) && in_array('guests', $cf['auth']['permissions'][$t][METHOD_GET], true)) {

            // log
            logger('accesso consentito in lettura agli anonimi per ' . $t, 'auth');

            // passaggio ricorsivo dei permessi
            $i['__auth__'] = array(METHOD_GET);

            // concessione del permesso
            return true;

        }

        // log
        logger('permessi non settati in SESSION per ' . $t, 'auth', LOG_INFO);

        // default
        return false;

    }

    /**
     * FUNZIONI PER I DIRITTI
     */

    /**
     * questa funzione verifica se l'utente ha i diritti per effettuare una certa azione su una data riga di una tabella
     *
     * Questa funzione verifica se l'utente ha i diritti per effettuare una certa azione su una data riga di una tabella controllando se
     * esiste una tabella di ACL per la tabella data, e nel caso se l'utente ha i diritti per effettuare l'azione richiesta in base
     * a quanto contenuto nella tabella di ACL. Se l'utente ha i diritti per effettuare l'azione, viene restituito true, altrimenti false.
     * Se la tabella di ACL non esiste, viene restituito true. Se l'utente ha i diritti di FULL CONTROL, viene restituito true.
     * 
     * @param       string      $t      nome della tabella
     * @param       string      $a      azione da effettuare
     * @param       int         $id     ID della riga della tabella
     * @param       array       $i      array dei permessi dell'utente per la tabella
     * 
     * @return      boolean             true se l'utente ha i diritti per effettuare l'azione, false altrimenti
     *
     */
    function getAclRights($t, $a, $id, &$i = NULL) {

        // namespace globale
        global $cf;

        // ...
        // TODO fare questa cosa solo se non esiste il permesso esplicito per attivi e archiviati
        // NOTA _attivi e _archiviati sono suffissi obsoleti
        // $t = str_replace(array('_attivi', '_archiviati'), '', $t);

        // log
        logger('richiesta di diritti per ' . $t . '/' . $id . '/' . $a, 'auth');

        // passaggio ricorsivo dei permessi
        // NOTA senza sessione ( un import con firma ) i permessi non ci sono: prima del 2026-10-30 qui partivano un notice
        // e un warning di in_array(), che dove display_errors è acceso finivano nella risposta
        $i['__auth__'] = $_SESSION['account']['permissions'][$t] ?? array();

        // verifico se l'utente ha il pieno controllo sulla tabella
        if (in_array(CONTROL_FULL, $i['__auth__'])) {

            // log
            logger('accesso FULL per ' . $t . '/' . $id . '/' . $a, 'auth');

            // default
            return true;

        } else {

            // log
            logger('accesso FULL non consentito per ' . $t . '/' . $id . '/' . $a . ', procedo...', 'auth');

            // prelevo la tabella delle ACL
            $aclTb = getAclRightsTable($t);

            // prelevo l'utente per il controllo ACL
            $aclId = getAclRightsAccountId();

            // log
            logger('verifico i diritti tramite tabella ACL: ' . $aclTb . ' per ID account: ' . $aclId, 'auth');

            // se esistono ACL per questa entità
            if (empty($aclTb)) {

                // log
                logger('nessuna tabella di ACL presente per ' . $t . ' (' . $id . '/' . $a . '), autorizzazione concessa', 'auth');

                // default
                return true;

            } else {

                // log
                logger('tabella di ACL presente per ' . $t . ' (' . $id . '/' . $a . '), procedo...', 'auth');

                // valuto la riga
                $r = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    "SELECT concat_ws( ',', group_concat( $aclTb.permesso SEPARATOR ',' ), if( ( $t.id_account_inserimento = ? ), 'FULL', NULL ) ) AS t 
                    FROM $t
                    LEFT JOIN $aclTb ON $aclTb.id_entita = $t.id
                    LEFT JOIN account_gruppi ON ( account_gruppi.id_gruppo = $aclTb.id_gruppo OR gruppi_path_check( $aclTb.id_gruppo, account_gruppi.id_gruppo ) OR $aclTb.id_account = ? ) 
                    WHERE ( account_gruppi.id_account = ? OR $t.id_account_inserimento = ? ) 
                    AND $t.id = ? ",
                    array(
                        array('s' => $aclId), 
                        array('s' => $aclId), 
                        array('s' => $aclId), 
                        array('s' => $aclId), 
                        array('s' => $id)
                    )
                );

                // creo l'array delle autorizzazioni
                $i['__auth__'] = explode(',', $r);

                // log
                logger('diritti letti per ' . $t . '/' . $id . '/' . $a . ': ' . $r, 'auth');

                // controllo dei diritti
                if (in_array($a, $i['__auth__'])) {

                    // log
                    logger('diritti concessi per tabella di ACL su ' . $t . '/' . $id . '/' . $a, 'auth');

                    // concedo i diritti
                    return true;

                } elseif (in_array(CONTROL_FULL, $i['__auth__'])) {

                    // log
                    logger('diritti concessi per FULL CONTROL su ' . $t . '/' . $id . '/' . $a, 'auth');

                    // concedo i diritti
                    return true;

                } elseif (in_array(CONTROL_FILTERED, $i['__auth__'])) {

                    // log
                    logger('diritti concessi per FILTERED CONTROL su ' . $t . '/' . $id . '/' . $a, 'auth');

                    // concedo i diritti
                    return true;

                } else {

                    // log
                    logger('diritti negati su ' . $t . '/' . $id . '/' . $a . ' in (' . $r . ')', 'auth');

                    // nego i diritti
                    return false;
                }

            }

        }

        // log
        logger('accesso non consentito per ' . $t . '/' . $id . '/' . $a, 'auth');

        // default
        return false;

    }

    /**
     * questa funzione restituisce l'ID dell'account corrente
     *
     * Questa funzione restituisce l'ID dell'account corrente, se presente in $_SESSION['account']['id'], altrimenti
     * restituisce false.
     *
     * @return      int|bool             l'ID dell'account corrente, oppure false se non presente
     *
     */
    function getAclRightsAccountId() {
        return (isset($_SESSION['account']['id'])) ? $_SESSION['account']['id'] : false;
    }

    /**
     * questa funzione restituisce il nome della tabella di ACL per una data tabella
     * 
     * Questa funzione restituisce il nome della tabella di ACL per una data tabella, se presente. Se la tabella di ACL
     * non esiste, viene restituito NULL. Se l'utente ha i diritti di FULL CONTROL, viene restituito NULL. Se l'utente
     * è root, viene restituito NULL. Se la tabella di ACL esiste, viene restituito il nome della tabella di ACL.
     * 
     * @param       string      $t      nome della tabella
     * 
     * @return      string|null           il nome della tabella di ACL, oppure NULL se non esiste
     *
     *
     */
    function getAclRightsTable($t) {

        // namespace globale
        global $cf;

        // ...
        // TODO fare questa cosa solo se non esiste il permesso esplicito per attivi e archiviati
        // NOTA _attivi e _archiviati sono suffissi obsoleti
        // $t = str_replace(array('_attivi', '_archiviati'), '', $t);

        // account corrente: la funzione puo' essere chiamata senza un account in sessione, e su
        // PHP 8 in_array() e implode() su un null sono un TypeError, non piu' un warning
        $username = ( isset( $_SESSION['account']['username'] ) ) ? $_SESSION['account']['username'] : NULL;
        $gruppi   = ( isset( $_SESSION['account']['gruppi'] ) ) ? (array) $_SESSION['account']['gruppi'] : array();
        $permessi = ( isset( $_SESSION['account']['permissions'][ $t ] ) ) ? (array) $_SESSION['account']['permissions'][ $t ] : array();

        // verifico se l'utente non è root
        if ($username == 'root' || in_array('roots', $gruppi)) {

            // log
            logger('accesso root concesso a ' . $username . ' (' . implode(',', $gruppi) . ') per ' . $t, 'auth');

            // default
            return NULL;

        } elseif (in_array(CONTROL_FULL, $permessi)) {

            // log
            logger('accesso FULL concesso a ' . $username . ' (' . implode(',', $gruppi) . ') per ' . $t, 'auth');

            // default
            return NULL;

        } else {

            // verifico se esiste la tabella $t_gruppi
            #            $r = mysqlSelectCachedValue(
            $r = mysqlSelectValue(
                $cf['mysql']['connection'],
                "SELECT table_name FROM information_schema.tables WHERE table_name = '__acl_".$t."__' AND table_schema = database()"
            );

            // log
            logger($username . ' (' . implode(',', $gruppi) . ') tabella di ACL ' . $r . ' trovata per ' . $t, 'auth');

            // risultato
            return $r;
        }

        // log
        logger('accesso non filtrato concesso a ' . $username . ' (' . implode(',', $gruppi) . ') per ' . $t, 'auth');

        // default
        return NULL;
    }

    /**
     * FUNZIONI DI UTILITÀ GENERALE
     */

    /**
     * questa funzione verifica la firma di importazione
     * 
     * Questa funzione verifica la firma di importazione di una riga di una tabella, confrontando la firma presente nella riga
     * con la firma calcolata a partire dalla tabella e dalla chiave segreta di importazione. Se la firma è corretta,
     * viene restituito true, altrimenti false. Se la chiave segreta di importazione non è presente, viene restituito false.
     * Per ulteriori informazioni sul funzionamento della verifica tramite chiave di importazione, si vedano i commenti
     * al file /_src/_config/_740.controller.php.
     * 
     * @param       array       $row    riga della tabella da verificare
     * @param       string      $table  nome della tabella
     * 
     * @return      boolean             true se la firma è corretta, false altrimenti
     * 
     */
    function checkFirmaImportazione($row, $table) {

        global $cf;

        if (isset($cf['auth']['import']['secret'])) {

            $challenge = hash(
                getAvailableHashMethod(),
                $table . $cf['auth']['import']['secret']
            );

            if (isset($row['__firma__']) && $row['__firma__'] == $challenge) {

                return true;

            } elseif (isset($row['__firma__']) && $row['__firma__'] != $challenge) {

                logger('firma non corrispondente: ' . $row['__firma__'] . ' per: ' . print_r($row, true), 'firme', LOG_ERR);

            } else {

                logger('firma non trovata per: ' . print_r($row, true), 'firme', LOG_DEBUG);

            }

        }

        return false;
    }

    /**
     * questa funzione verifica se l'utente corrente ha un privilegio
     *
     * I privilegi sono le "azioni speciali e particolari" definite in $cf['auth']['privileges'] e
     * attribuite ai gruppi e agli account in $cf['auth']['groups'] e $cf['auth']['accounts']; il
     * runlevel _210.auth.php li fonde in $_SESSION['account']['privilegi'], che e' una LISTA di
     * codici e non una mappa.
     *
     * NOTA il confronto e' volutamente stretto ( terzo parametro di in_array a true ). La forma
     * in_array( 'X', array_keys( $_SESSION['account']['privilegi'] ) ), usata in giro prima del
     * 2026-09-05, confronta una stringa con gli indici numerici della lista: su PHP 7 e' sempre
     * vera ( 'X' == 0 ), quindi lascia passare chiunque, e su PHP 8 e' sempre falsa, quindi blocca
     * chiunque. Non va reintrodotta.
     *
     * I privilegi del gruppo guests ( $cf['auth']['groups']['guests']['privilegi'], vuoto nello
     * standard ) li ha chiunque, anche senza login: e' il modo canonico di aprire un task agli
     * anonimi, assegnando il suo privilegio a guests nella configurazione del progetto invece di
     * togliere checkTaskPrivilege() dal file. Valgono anche per gli utenti collegati, altrimenti un
     * task aperto agli anonimi risponderebbe 403 proprio a chi ha fatto il login.
     *
     * @param       string      $p      codice del privilegio
     *
     * @return      boolean             true se l'utente ha il privilegio, false altrimenti
     *
     */
    function getPrivilege( $p ) {

        global $cf;

        // i privilegi dei guests valgono per chiunque; senza privilegio richiesto non bastano
        if( ! empty( $p ) && in_array( $p, (array)( $cf['auth']['groups']['guests']['privilegi'] ?? array() ), true ) ) {
            return true;
        }

        // senza gruppi non c'e' un utente autenticato: stessa semantica di getPagePermission()
        if( empty( $_SESSION['account']['gruppi'] ) ) {
            return false;
        }

        // senza privilegio richiesto e' sufficiente essere autenticati
        if( empty( $p ) ) {
            return true;
        }

        // confronto stretto sulla lista dei privilegi
        return in_array( $p, (array)( $_SESSION['account']['privilegi'] ?? array() ), true );

    }

    /**
     * questa funzione protegge un task, interrompendo l'esecuzione se i privilegi non bastano
     *
     * Va chiamata in cima al task, subito dopo l'inclusione del framework. Se il task sta girando
     * da cron non verifica nulla: il dispatcher _cron.php include il file direttamente, senza
     * passare dal web server, e in quel contesto non esiste una sessione.
     *
     * Chiamata senza argomento richiede soltanto una sessione autenticata: e' il caso dei task di
     * interazione con l'interfaccia ( popup.dismiss, bookmark.* ), che deve poter lanciare
     * qualunque utente collegato.
     *
     * Dal 2026-12-02 un anonimo che apre il task navigando dal browser ( tipicamente una stampa
     * aperta con la sessione scaduta ) non riceve il 403 ma viene rimandato alla pagina da cui e'
     * partito, che essendo riservata gli mostra il login; dopo il login _210.auth.php lo riporta
     * qui ( vedi getTaskLoginRedirect() e getLoginRitorno() ). Prima l'utente vedeva il JSON
     * 'privilegi insufficienti' e pensava a un problema di permessi, mentre bastava ricollegarsi.
     *
     * @param       string      $p      codice del privilegio richiesto, oppure NULL
     *
     * @return      boolean             true se l'esecuzione puo' proseguire
     *
     */
    function checkTaskPrivilege( $p = NULL ) {

        // da cron non si verifica niente
        if( defined( 'CRON_RUNNING' ) ) {
            return true;
        }

        // verifica del privilegio
        if( getPrivilege( $p ) === true ) {
            return true;
        }

        // anonimo che naviga dal browser: lo si manda a fare il login e si ricorda dove tornare
        $login = getTaskLoginRedirect();
        if( $login !== NULL ) {

            // ritorno dopo il login
            $_SESSION['ritorno'] = array( 'url' => $_SERVER['REQUEST_URI'], 'timestamp' => time() );

            // log
            logger( 'sessione assente per il task ' . $_SERVER['REQUEST_URI'] . ', rimando al login su ' . $login, 'auth', LOG_NOTICE );

            // redirect
            header( 'Location: ' . $login, true, 302 );

            // interruzione
            exit;

        }

        // log
        logger( 'privilegi insufficienti per il task ' . ( $_SERVER['REQUEST_URI'] ?? '' ) . ' ( richiesto: ' . ( $p ?? 'sessione autenticata' ) . ' )', 'security', LOG_WARNING );

        // risposta
        http_response_code( 403 );

        // output
        buildJson( array( 'err' => array( 'privilegi insufficienti' ) ) );

        // interruzione
        exit;

    }

    /**
     * questa funzione restituisce la pagina dove mandare a fare il login un anonimo che ha aperto un task dal browser
     *
     * Il framework non ha una pagina di login: le pagine riservate mostrano il form alla loro stessa URL,
     * con il template della loro area ( /admin, /app... ). La pagina giusta e' quindi quella da cui e'
     * partita la richiesta, cioe' il Referer, che e' riservata e mostra il login.
     *
     * Restituisce NULL, e il task risponde 403 come prima, se:
     * - l'utente e' collegato: gli manca il privilegio, non la sessione;
     * - la richiesta non e' una navigazione del browser ( XHR, Accept senza text/html, Sec-Fetch-Mode
     *   diverso da navigate ): a uno script serve il 403 JSON, non un redirect;
     * - il Referer manca, non e' http/https, e' di un altro host ( niente redirect verso fuori ) o e'
     *   la richiesta stessa ( niente loop ).
     *
     * @return      string|NULL         l'URL del Referer, oppure NULL se non si deve rimandare al login
     *
     */
    function getTaskLoginRedirect() {

        // utente collegato: manca il privilegio, non la sessione
        if( ! empty( $_SESSION['account']['gruppi'] ) ) {
            return NULL;
        }

        // chiamata da script
        if( strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '' ) === 'xmlhttprequest' ) {
            return NULL;
        }

        // il client non vuole HTML
        if( strpos( $_SERVER['HTTP_ACCEPT'] ?? '', 'text/html' ) === false ) {
            return NULL;
        }

        // i browser moderni dichiarano se e' una navigazione
        if( isset( $_SERVER['HTTP_SEC_FETCH_MODE'] ) && $_SERVER['HTTP_SEC_FETCH_MODE'] !== 'navigate' ) {
            return NULL;
        }

        // Referer
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $parti = parse_url( $referer );

        // Referer assente o non web
        if( empty( $parti['host'] ) || ! in_array( strtolower( $parti['scheme'] ?? '' ), array( 'http', 'https' ), true ) ) {
            return NULL;
        }

        // Referer di un altro host
        if( strtolower( $parti['host'] ) !== strtolower( preg_replace( '/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '' ) ) ) {
            return NULL;
        }

        // Referer uguale alla richiesta
        if( ( $parti['path'] ?? '/' ) . ( isset( $parti['query'] ) ? '?' . $parti['query'] : '' ) === ( $_SERVER['REQUEST_URI'] ?? '' ) ) {
            return NULL;
        }

        // pagina del login
        return $referer;

    }

    /**
     * questa funzione restituisce l'URL dove tornare dopo il login, togliendolo dalla sessione
     *
     * L'URL lo scrive checkTaskPrivilege() da REQUEST_URI, mai da un parametro della richiesta, quindi
     * e' sempre un percorso di questo sito. Vale mezz'ora: chi non si collega subito e lo fa piu' tardi
     * per altri motivi non deve trovarsi davanti una stampa che non ricorda di aver chiesto.
     *
     * @return      string|NULL         l'URL di ritorno, oppure NULL se non c'e' o e' scaduto
     *
     */
    function getLoginRitorno() {

        // ritorno salvato
        $ritorno = $_SESSION['ritorno'] ?? NULL;

        // si usa una volta sola
        unset( $_SESSION['ritorno'] );

        // ritorno assente, malformato o scaduto
        if( empty( $ritorno['url'] ) || ! is_string( $ritorno['url'] ) || substr( $ritorno['url'], 0, 1 ) !== '/' || substr( $ritorno['url'], 0, 2 ) === '//' || time() - (int) ( $ritorno['timestamp'] ?? 0 ) > 1800 ) {
            return NULL;
        }

        // URL di ritorno
        return $ritorno['url'];

    }
