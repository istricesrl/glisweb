<?php

    /**
     * questo file gestisce il login
     *
     * meccanismo di login
     * ===================
     * L'autenticazione nella piattaforma può avvenire in diversi modi, e nuove
     * modalità possono essere aggiunte nei file custom; quelle principali sono:
     *
     * - autenticazione HTTP
     * - invio dati tramite $_REQUEST
     *
     * In caso di autenticazione HTTP i dati di login vengono intercettati e
     * trasferiti nell'array $_REQUEST in modo da sfruttare il meccanismo di login
     * standard. L'autenticazione tramite $_REQUEST prevede l'invio di un blocco
     * dati costituito da un array multidimensionale con la seguente struttura:
     *
     * chiave           | dettagli
     * -----------------|-----------------------------------------------------------------------
     * __login__        | la chiave di primo livello che identifica il blocco dati di login
     * __login__.user   | il nome utente per il login
     * __login__.pasw   | la password per il login
     *
     * Realizzare un blocco dati del genere è abbastanza semplice, un form di login minimale
     * potrebbe essere, ad esempio:
     *
     * \code{.html}
     * <form method="post">
     *   <input type="text" name="__login__[user]">
     *   <input type="password" name="__login__[pasw]">
     *   <input type="submit">
     * </form>
     * \endcode
     * 
     * L'uso del doppio underscore nel framework indica in generale oggetti che non devono
     * seguire un iter standard, quindi per esempio in questo caso viene usato per indicare
     * che il blocco dati è un blocco di controllo e non un blocco riguardante un'entità.
     * 
     * Se si utilizza reCAPTCHA, il form di login si complica leggermente in quanto è necessario
     * includere il codice che genera il token da restituire al backend per la verifica.
     * 
     * \code{.html}
     * <form method="post">
     *   <input type="hidden" name="__login__[__recaptcha_token__]">
     *   <input type="text" name="__login__[user]">
     *   <input type="password" name="__login__[pasw]">
     *   <input type="submit">
     * </form>
     * \endcode
     * 
     * TODO finire il codice di questo esempio e testarlo
     * 
     * Se si utilizza il framework per esporre dei webservice REST, e in generale accedendo alle
     * API del framework, è possibile effettuare l'autenticazione anche tramite HTTP o JSON.
     *
     * Volendo, anche se è sconsigliabile per ovvi motivi di sicurezza, si può effettuare in
     * teoria il login anche tramite parametri GET aggiunti all'URL:
     *
     * https://glisweb.example.bho?__login__[user]=bogus&__login__[pasw]=bogus
     * 
     * Si noti che questo metodo implica la trasmissione della password nell'URL, e quindi è 
     * ALTISSIMAMENTE sconsigliato in produzione per OVVIE ragioni.
     *
     * effetti del login
     * -----------------
     *
     *
     *
     *
     *
     * password di default
     * -------------------
     *
     *
     *
     *
     * $cf['auth']['status']
     * ---------------------
     *
     *
     *
     *
     * meccanismi standard di login
     * ============================
     * 
     * 
     * header HTTP
     * -----------
     * 
     * 
     * 
     * bearer token
     * ------------
     * 
     * 
     * 
     * 
     * API key
     * -------
     * 
     * 
     * 
     * 
     * token JWT
     * ---------
     * 
     * NOTA per login via JWT, mandare { "id": "<idAccount>", "user": "<username>" }
     * vedi _usr/_examples/_lib/_jwt.tools/_jwt.write.01.php
     * 
     * 
     * 
     *
     *
     * definizione di meccanismi custom per il login
     * =============================================
     *
     *
     *
     *
     *
     *
     *
     * TODO documentare
     *
     *
     */

    // debug
    // print_r( $_SESSION );
    // error_reporting( E_ALL );
    // ini_set( 'display_errors', TRUE );

    /**
     * configurazioni iniziali
     * =======================
     * 
     * 
     * 
     */

    // stato del login
    $cf['auth']['status'] = NULL;

    /**
     * login tramite header HTTP auth
     * ==============================
     * 
     * 
     * 
     */

    // intercetto eventuali richieste di autenticazione HTTP
    if( ! empty( $_SERVER['PHP_AUTH_USER'] ) && ! empty( $_SERVER['PHP_AUTH_PW'] ) ) {
        logger( 'login via header HTTP per user ' . $_SERVER['PHP_AUTH_USER'], 'auth' );
        $_REQUEST['__login__']['user'] = $_SERVER['PHP_AUTH_USER'];
        $_REQUEST['__login__']['pasw'] = $_SERVER['PHP_AUTH_PW'];
        define( 'LOGIN_VIA_HTTP_HEADER', true );
    }

    // header della richiesta HTTP
    $httpHeaders = apache_request_headers();

    /**
     * login via header Authorization Bearer
     * =====================================
     * 
     * 
     */

    // debug
    // die( substr( $httpHeaders['Authorization'], 0, 7 ) );

    // intercetto l'header bearer autentication
    if( array_key_exists( 'Authorization', $httpHeaders ) ) {
        if( substr( $httpHeaders['Authorization'], 0, 6 ) == 'Bearer' ) {
            $_REQUEST['j'] = substr( $httpHeaders['Authorization'], 7 );
        }
    }

    /**
     * login via badge
     * ===============
     *
     * il QR del badge contiene un token JWT nudo, che il lettore scrive nel campo __login__[badge] del form di
     * login; il token si verifica nel blocco del login via token JWT, qui sotto
     *
     */

    // intercetto il token letto dal badge
    // NOTA username e password vuoti del form vanno tolti, altrimenti il blocco di esecuzione del login
    // confronterebbe la password vuota invece dell'hash letto dal token
    if( ! empty( $_REQUEST['__login__']['badge'] ) ) {
        $_REQUEST['j'] = (string) $_REQUEST['__login__']['badge'];
        unset( $_REQUEST['__login__']['badge'], $_REQUEST['__login__']['user'], $_REQUEST['__login__']['pasw'] );
    }

    /**
     * login via API key
     * =================
     * 
     * la chiave si ottiene da api/login ( /_src/_api/_user.php ) e vale un'ora; si manda nell'header gliswebAuthKey
     * e porta al blocco di esecuzione del login l'utente e l'hash della sua password, come il token JWT
     * 
     */

    // intercetto l'header gliswebAuthKey
    // NOTA la chiave la rilascia /_src/_api/_user.php al login via API e la scrive su Redis per un'ora, col prefisso apikey.
    // perché una chiave qualsiasi della cache non valga come API key; il formato è controllato prima di leggere, così
    // un header costruito a mano non può scegliere la chiave da leggere
    if( array_key_exists( 'gliswebAuthKey', $httpHeaders ) ) {

        // utente associato alla chiave
        $apiKeyUser = NULL;

        // leggo la chiave da Redis
        if( preg_match( '/^[0-9a-f]{32}$/', $httpHeaders['gliswebAuthKey'] ) && ! empty( $cf['redis']['connection'] ) ) {
            $apiKeyUser = redisRead( $cf['redis']['connection'], 'apikey.' . $httpHeaders['gliswebAuthKey'] );
        }

        // se la chiave è valida
        if( ! empty( $apiKeyUser ) && is_string( $apiKeyUser ) ) {

            // log
            logger( 'login via API key per user ' . $apiKeyUser, 'auth' );

            // account dei file di configurazione o del database
            if( isset( $cf['auth']['accounts'][ $apiKeyUser ]['password'] ) ) {
                $apiKeyPass = $cf['auth']['accounts'][ $apiKeyUser ]['password'];
            } else {
                $apiKeyPass = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT password FROM account WHERE username = ?',
                    array(
                        array( 's' => $apiKeyUser )
                    )
                );
            }

            // il login vero lo fa il blocco di esecuzione qui sotto, con l'hash già verificato come per il token JWT
            if( ! empty( $apiKeyPass ) ) {
                $_REQUEST['__login__']['user'] = $apiKeyUser;
                $cf['auth']['jwt']['pass'] = $apiKeyPass;
                if( ! defined( 'LOGIN_VIA_HTTP_HEADER' ) ) {
                    define( 'LOGIN_VIA_HTTP_HEADER', true );
                }
            }

        } else {

            // log
            logger( 'API key non valida o scaduta', 'auth', LOG_WARNING );

        }

    }

    /**
     * login via token JWT
     * ===================
     * Il token arriva in $_REQUEST['j'] ( parametro, header Authorization: Bearer oppure campo badge del form di
     * login ) e porta l'utente e l'hash della sua password al blocco di esecuzione del login.
     *
     * Le chiavi sono due:
     * - $cf['auth']['jwt']['secret'], la chiave con il salt giornaliero, firma i token brevi, che valgono fino al
     *   cambio del salt;
     * - $cf['auth']['jwt']['key'], la stessa chiave senza salt, firma i token dei badge, che non scadono e
     *   devono portare data.badge.
     *
     * Un token di badge vale solo per un account con se_badge_login, e si rifiuta se il suo iat è precedente
     * a account.timestamp_cambio_password: cambiare la password revoca i badge già stampati.
     *
     */

    // aggiungo il salt alla chiave segreta JWT
    // NOTA la chiave senza salt resta in $cf['auth']['jwt']['key'] e firma i token dei badge, che non devono
    // scadere col cambio del salt ma valere fino alla revoca
    if( isset( $cf['auth']['jwt']['secret'] ) ) {
        $cf['auth']['jwt']['key'] = $cf['auth']['jwt']['secret'];
        if( isset( $cf['auth']['jwt']['salt'] ) && ! empty( $cf['auth']['jwt']['salt'] ) ) {
            $cf['auth']['jwt']['secret'] .= $cf['auth']['jwt']['salt'];
        }
    }

    // intercetto eventuali richieste di autenticazione tramite token JWT
    if( ! empty( $_REQUEST['j'] ) ) {
        if( isset( $cf['auth']['jwt']['secret'] ) ) {
            $jwt = jwt2array( $_REQUEST['j'], $cf['auth']['jwt']['secret'] );

            // un token che non si verifica con la chiave salata può essere quello di un badge
            if( ! isset( $jwt['data']['user'] ) && isset( $cf['auth']['jwt']['key'] ) ) {
                $jwt = jwt2array( $_REQUEST['j'], $cf['auth']['jwt']['key'] );
                if( empty( $jwt['data']['badge'] ) ) {
                    $jwt = array();
                }
            }

            // rifiuto i token scaduti o emessi nel futuro
            if( isset( $jwt['data']['exp'] ) && $jwt['data']['exp'] < time() ) {
                logger( 'token JWT scaduto per user ' . $jwt['data']['user'], 'auth', LOG_WARNING );
                $jwt = array();
            } elseif( isset( $jwt['data']['iat'] ) && $jwt['data']['iat'] > time() + 60 ) {
                logger( 'token JWT emesso nel futuro per user ' . $jwt['data']['user'], 'auth', LOG_WARNING );
                $jwt = array();
            }

            if( isset( $jwt['data']['user'] ) && ! empty( $jwt['data']['badge'] ) ) {

                // NOTA il badge vale solo per gli account abilitati, e il cambio password annulla quelli emessi prima;
                // il controllo vale anche quando il salt è vuoto e il badge si verifica con la chiave salata
                $_REQUEST['__login__']['user'] = $jwt['data']['user'];
                if( isset( $jwt['data']['iat'] ) ) {
                    $cf['auth']['jwt']['pass'] = mysqlSelectValue(
                        $cf['mysql']['connection'],
                        'SELECT password FROM account WHERE username = ? AND id = ? AND se_badge_login = 1 AND ( timestamp_cambio_password IS NULL OR timestamp_cambio_password <= ? )',
                        array(
                            array( 's' => $jwt['data']['user'] ),
                            array( 's' => $jwt['data']['id'] ),
                            array( 's' => $jwt['data']['iat'] )
                        )
                    );
                }
                if( empty( $cf['auth']['jwt']['pass'] ) ) {
                    logger( 'badge non valido per user ' . $jwt['data']['user'], 'auth', LOG_WARNING );
                } else {
                    logger( 'login via badge per user ' . $jwt['data']['user'], 'auth' );
                    $cf['session']['spam']['check'] = true;
                }

            } elseif( isset( $jwt['data']['user'] ) ) {
                $_REQUEST['__login__']['user'] = $jwt['data']['user'];
                $cf['auth']['jwt']['pass'] = mysqlSelectValue(
                    $cf['mysql']['connection'],
                    'SELECT password FROM account WHERE username = ? AND id = ?',
                    array(
                        array( 's' => $jwt['data']['user'] ),
                        array( 's' => $jwt['data']['id'] )
                    )
                );
                if( empty( $cf['auth']['jwt']['pass'] ) ) {
                    if( isset( $cf['auth']['accounts'][ $jwt['data']['user'] ]['password'] ) ) {
                        $cf['auth']['jwt']['pass'] = $cf['auth']['accounts'][ $jwt['data']['user'] ]['password'];
                    }
                }
                if( ! empty( $cf['auth']['jwt']['pass'] ) ) {
                    $cf['session']['spam']['check'] = true;
                }
            }
        }
    }

    /**
     * esecuzione del login
     * ====================
     * 
     * 
     * 
     */

    // intercetto eventuali tentativi di login in corso
    if( isset( $_REQUEST['__login__']['user'] ) ) {

        /**
         * gestione reCAPTCHA
         * ------------------
         * 
         * 
         */

        // verifico la challenge reCAPTCHA
        if( defined( 'LOGIN_VIA_API' ) ) {

            // log
            logger( 'check anti spam al login saltato per login via API', 'auth' );

            // punteggio di spam
            $cf['session']['spam']['check'] = true;

        } elseif( defined( 'LOGIN_VIA_HTTP_HEADER' ) ) {

            // log
            logger( 'check anti spam al login saltato per login via HTTP header', 'auth' );

            // punteggio di spam
            $cf['session']['spam']['check'] = true;

        } elseif( ! empty( $cf['auth']['jwt']['pass'] ) ) {

            // Qui si arriva con l'hash dell'account già letto dal framework, e non da un form: da un token JWT
            // con la firma verificata, oppure dall'autologin dopo la conferma della registrazione. Senza
            // questo ramo, con reCAPTCHA configurato, il login finiva nel "token non ricevuto" qui sotto.

            // log
            logger( 'check anti spam al login saltato per login con hash già verificato', 'auth' );

            // punteggio di spam
            $cf['session']['spam']['check'] = true;

        } elseif( isset( $_REQUEST['__login__']['__recaptcha_token__'] ) && isset( $cf['google']['profile']['recaptcha']['keys']['private'] ) ) {

            // log
            logger( 'check anti spam al login iniziato con reCAPTCHA', 'auth' );

            // registro il valore di bot
            $cf['session']['spam']['score'] = reCaptchaVerifyV3( $_REQUEST['__login__']['__recaptcha_token__'], $cf['google']['profile']['recaptcha']['keys']['private'] );

            // pulisco il modulo
            unset( $_REQUEST['__login__']['__recaptcha_token__'] );

            // punteggio di spam
            $cf['session']['spam']['check'] = ( $cf['session']['spam']['score'] > $cf['session']['spam']['limit'] ) ? true : false;

        } elseif( ! isset( $_REQUEST['__login__']['__recaptcha_token__'] ) && isset( $cf['google']['profile']['recaptcha']['keys']['private'] ) ) {

            // log
            logger( 'check anti spam al login fallito per token non ricevuto', 'auth', LOG_WARNING );

            // punteggio di spam
            $cf['session']['spam']['check'] = false;

        } else {

            // log
            logger( 'login senza check anti spam', 'auth' );

            // punteggio di spam
            $cf['session']['spam']['check'] = true;

        }

        // debug
        // var_dump( $cf['session']['spam'] );

        // log
        logger( 'tentativo di login in corso per ' . $_REQUEST['__login__']['user'], 'auth' );

        // intercetto eventuali tentativi di login in corso
        if( $cf['session']['spam']['check'] === true ) {

            // password del tentativo di login
            //
            // Le strade sono due. Da form, header HTTP o API arriva la password in chiaro, che va
            // verificata contro l'hash salvato con passwordVerify(); da token JWT o API key arriva
            // invece l'hash già letto dall'account del token, che si confronta così com'è con
            // hash_equals(). Fino al 24/09/2026 la password in chiaro veniva trasformata subito in
            // md5() e confrontata con l'hash anche dentro la query: adesso l'hash contiene un salt,
            // non si può più calcolare prima di aver letto l'account, e il confronto si fa in PHP.
            //
            // La password in chiaro esce da $_REQUEST appena letta, perché non finisca nei log o in
            // qualche dump della richiesta.
            $loginPasswordChiaro = NULL;
            $loginPasswordHash   = NULL;
            if( isset( $_REQUEST['__login__']['pasw'] ) ) {
                $loginPasswordChiaro = (string) $_REQUEST['__login__']['pasw'];
                unset( $_REQUEST['__login__']['pasw'] );
            } elseif( isset( $cf['auth']['jwt']['pass'] ) ) {
                $loginPasswordHash = (string) $cf['auth']['jwt']['pass'];
            }

            /**
             * login via file di configurazione
             * --------------------------------
             * 
             * 
             */

            // login con gli utenti del framework
            if( in_array( $_REQUEST['__login__']['user'], array_keys( $cf['auth']['accounts'] ) ) ) {

                // hash salvato nella configurazione
                $loginHashSalvato = $cf['auth']['accounts'][ $_REQUEST['__login__']['user'] ]['password'];

                // se la password combacia
                if( is_string( $loginHashSalvato ) && (
                    ( $loginPasswordChiaro !== NULL && passwordVerify( $loginPasswordChiaro, $loginHashSalvato ) ) ||
                    ( $loginPasswordHash !== NULL && $loginPasswordHash !== '' && hash_equals( $loginHashSalvato, $loginPasswordHash ) )
                ) ) {

                    // un hash MD5 nella configurazione non si può riscrivere da qui: lo si segnala
                    if( passwordIsMd5( $loginHashSalvato ) ) {
                        logger( 'la password di ' . $_REQUEST['__login__']['user'] . ' nei file di configurazione è ancora in MD5, rigenerare l\'hash con _src/_sh/_password.hash.sh', 'auth', LOG_WARNING );
                    }

                    // attribuzione dell'account
                    $_SESSION['account'] = &$cf['auth']['accounts'][ $_REQUEST['__login__']['user'] ];

                    // attribuzione dei gruppi e dei privilegi di gruppo
                    foreach( $_SESSION['account']['gruppi'] as $gr ) {
                        $_SESSION['groups'][ $gr ] = &$cf['auth']['groups'][ $gr ];
                        if( isset( $cf['auth']['groups'][ $gr ]['privilegi'] ) ) {
                            foreach( $cf['auth']['groups'][ $gr ]['privilegi'] as $pr ) {
                                if( ! in_array( $pr, $_SESSION['account']['privilegi'] ) ) {
                                    $_SESSION['account']['privilegi'][] = $pr;
                                }
                            }
                        }
                    }

                    // debug
                    // print_r( $_SESSION['account']['privilegi'] );

                    // status
                    $cf['auth']['status'] = LOGIN_SUCCESS;

                    // log
                    logger( 'login effettuato correttamente per ' . $_REQUEST['__login__']['user'], 'auth' );

                } else {

                    // status
                    $cf['auth']['status'] = LOGIN_ERR_WRONG_PW;

                    // log
                    logger( 'password errata per ' . $_REQUEST['__login__']['user'], 'auth', LOG_WARNING );

                }

            } else {

                // status
                $cf['auth']['status'] = LOGIN_ERR_NO_USER;

                // log
                logger( $_REQUEST['__login__']['user'] . ' non presente nei file di configurazione', 'auth', LOG_INFO );

            }

            // speed
            timerCheck( $cf['speed'], '-> fine login via framework' );

            // debug
            // var_dump( $cf['auth']['status'] );
            // var_dump( LOGIN_SUCCESS );

            /**
             * login via database MySQL
             * ------------------------
             * 
             * 
             * 
             */

            // login su database MySQL
            if( $cf['auth']['status'] != LOGIN_SUCCESS ) {

                // se è presente una connessione MySQL
                if( ! empty( $cf['mysql']['connection'] ) ) {

                    // log
                    logger( 'fallback al login su database', 'auth' );

                    // query di login: l'account si legge per username, la password si verifica dopo
                    $_SESSION['account'] = mysqlSelectRow(
                        $cf['mysql']['connection'],
                        'SELECT * FROM account_view WHERE username = ?',
                        array(
                            array( 's' => $_REQUEST['__login__']['user'] )
                        )
                    );

                    // verifica della password
                    //
                    // ATTENZIONE: se la password non combacia l'account letto va SVUOTATO, e subito.
                    // Tutto quello che segue decide se il login è riuscito guardando solo se_attivo,
                    // perché prima la query con la password nel WHERE non restituiva nulla: lasciare qui
                    // la riga letta per username vorrebbe dire far entrare chiunque conosca uno username.
                    $loginHashSalvato = ( isset( $_SESSION['account']['password'] ) ) ? $_SESSION['account']['password'] : NULL;
                    if( ! (
                        ( $loginPasswordChiaro !== NULL && passwordVerify( $loginPasswordChiaro, $loginHashSalvato ) ) ||
                        ( $loginPasswordHash !== NULL && $loginPasswordHash !== '' && is_string( $loginHashSalvato ) && hash_equals( $loginHashSalvato, $loginPasswordHash ) )
                    ) ) {
                        $_SESSION['account'] = array();
                    }

                    // aggiornamento dell'hash
                    //
                    // Al primo login riuscito con la password in chiaro, un hash MD5 ( o calcolato con un
                    // algoritmo superato ) viene ricalcolato e salvato: il vecchio formato sparisce da solo
                    // man mano che gli utenti entrano. Si fa solo per gli account attivi, cioè per un
                    // login che sta per riuscire.
                    if( $loginPasswordChiaro !== NULL && ! empty( $_SESSION['account']['se_attivo'] ) && passwordNeedsRehash( $loginHashSalvato ) ) {
                        $loginNuovoHash = passwordHash( $loginPasswordChiaro );
                        mysqlQuery(
                            $cf['mysql']['connection'],
                            'UPDATE account SET password = ? WHERE id = ?',
                            array(
                                array( 's' => $loginNuovoHash ),
                                array( 's' => $_SESSION['account']['id'] )
                            )
                        );
                        $_SESSION['account']['password'] = $loginNuovoHash;
                        logger( 'hash della password aggiornato per ' . $_REQUEST['__login__']['user'], 'auth' );
                    }

                    // controllo il risultato
                    if( isset( $_SESSION['account']['se_attivo'] ) && $_SESSION['account']['se_attivo'] == true ) {

                        // verifica se si tratta del primo accesso e in tal caso valorizza il campo che andrà in $_SESSION['account']['first_access']
                        if( is_null( $_SESSION['account']['timestamp_login'] ) ) {
                            $_SESSION['account']['first_access'] = true;
                        } else {
                            $_SESSION['account']['last_access'] = $_SESSION['account']['timestamp_login'];
                        }

                        // aggiorno la timestamp_login dell'account connesso
                        $_SESSION['account']['login_update'] = mysqlQuery(
                            $cf['mysql']['connection'],
                            'UPDATE account SET timestamp_login = ? WHERE id = ? ',
                            array(
                                array( 's' => time() ),
                                array( 's' => $_SESSION['account']['id'] )
                            )
                        );

                        // nella view questi dati sono in forma di stringa e invece servono come array
                        string2array( $_SESSION['account']['gruppi'] );
                        string2array( $_SESSION['account']['id_gruppi'] );
                        string2array( $_SESSION['account']['categorie'] );
                        string2array( $_SESSION['account']['id_categorie'] );

                        // inizializzo i permessi
                        $_SESSION['account']['permissions'] = array();

                        // valorizzo i dati dei gruppi
                        // TODO fare una funzione aggiungiGruppiAccount() in _auth.utils.php
                        if( isset( $_SESSION['account']['id_gruppi'] ) && is_array( $_SESSION['account']['id_gruppi'] ) ) {
                            foreach( $_SESSION['account']['id_gruppi'] as $g ) {
                                if( ! empty( $g ) ) {
                                    $r = mysqlSelectCachedRow(
                                        $cf['memcache']['connection'],
                                        $cf['mysql']['connection'],
                                        'SELECT * FROM gruppi_view WHERE id = ?',
                                        array( array( 's' => $g ) )
                                    );
                                    if( count( $r ) > 0 ) {
                                        if( isset( $cf['auth']['groups'][ $r['nome'] ] ) ) {
                                            $cf['auth']['groups'][ $r['nome'] ] = array_replace_recursive( $r, $cf['auth']['groups'][ $r['nome'] ] );
                                        } else {
                                            $cf['auth']['groups'][ $r['nome'] ] = $r;
                                        }
                                        $_SESSION['groups'][ $r['nome'] ] = &$cf['auth']['groups'][ $r['nome'] ];
                                    }
                                    do {
                                        $r = mysqlSelectCachedRow(
                                            $cf['memcache']['connection'],
                                            $cf['mysql']['connection'],
                                            'SELECT * FROM gruppi_view WHERE id = ?',
                                            array( array( 's' => $r['id_genitore'] ) )
                                        );
                                        if( count( $r ) > 0 ) {
                                            if( isset( $cf['auth']['groups'][ $r['nome'] ] ) ) {
                                                $cf['auth']['groups'][ $r['nome'] ] = array_replace_recursive( $r, $cf['auth']['groups'][ $r['nome'] ] );
                                            } else {
                                                $cf['auth']['groups'][ $r['nome'] ] = $r;
                                            }
                                            $_SESSION['groups'][ $r['nome'] ] = &$cf['auth']['groups'][ $r['nome'] ];
                                            $_SESSION['account']['id_gruppi'][] = $r['id'];
                                            $_SESSION['account']['gruppi'][] = $r['nome'];
                                        }
                                    } while( ! empty( $r['id_genitore'] ) );
                                }
                            }
                        } else {
                            logger( 'attenzione, utente senza gruppi associati: ' . $_REQUEST['__login__']['user'], 'auth', LOG_WARNING );
                        }

                        // dati anagrafici
                        // TODO fare una funzione aggiungiAnagraficaAccount() in _auth.utils.php
                        $_SESSION['account'] = array_replace_recursive(
                            $_SESSION['account'],
                            mysqlSelectRow(
                                $cf['mysql']['connection'],
                                'SELECT nome, cognome, denominazione, codice_fiscale, partita_iva, '.
                                'giorno_nascita, mese_nascita, anno_nascita, id_comune_nascita, '.
                                'se_collaboratore, se_cliente, se_fornitore, se_commerciale, se_amministrazione '.
                                'FROM anagrafica_view_static WHERE id = ?',
                                array( array( 's' => $_SESSION['account']['id_anagrafica'] ) )
                            )
                        );

                        // e-mail
                        // TODO fare una funzione aggiungiMailAccount() in _auth.utils.php
                        $_SESSION['account'] = array_replace_recursive(
                            $_SESSION['account'],
                            mysqlSelectRow(
                                $cf['mysql']['connection'],
                                'SELECT id AS id_mail, indirizzo AS mail '.
                                'FROM mail WHERE id_anagrafica = ?',
                                array( array( 's' => $_SESSION['account']['id_anagrafica'] ) )
                            )
                        );

                        // telefono fisso
                        // TODO fare una funzione aggiungiTelefoniAccount() in _auth.utils.php
                        $_SESSION['account'] = array_replace_recursive(
                            $_SESSION['account'],
                            mysqlSelectRow(
                                $cf['mysql']['connection'],
                                'SELECT id AS id_telefono, numero AS telefono '.
                                'FROM telefoni WHERE id_anagrafica = ? AND id_tipologia = 1',
                                array( array( 's' => $_SESSION['account']['id_anagrafica'] ) )
                            )
                        );

                        // cellulare
                        // TODO fare anche questo nella funzione aggiungiTelefoniAccount() in _auth.utils.php
                        $_SESSION['account'] = array_replace_recursive(
                            $_SESSION['account'],
                            mysqlSelectRow(
                                $cf['mysql']['connection'],
                                'SELECT id AS id_cellulare, numero AS cellulare '.
                                'FROM telefoni WHERE id_anagrafica = ? AND id_tipologia = 2',
                                array( array( 's' => $_SESSION['account']['id_anagrafica'] ) )
                            )
                        );

                        // indirizzo
                        // TODO fare una funzione aggiungiIndirizziAccount() in _auth.utils.php
                        $_SESSION['account'] = array_replace_recursive(
                            $_SESSION['account'],
                            mysqlSelectRow(
                                $cf['mysql']['connection'],
                                'SELECT anagrafica_indirizzi.id AS id_associazione_indirizzo, anagrafica_indirizzi.id_indirizzo, '.
                                'indirizzi.indirizzo, indirizzi.civico, indirizzi.cap, indirizzi.id_comune '.
                                'FROM anagrafica_indirizzi '.
                                'LEFT JOIN indirizzi ON indirizzi.id = anagrafica_indirizzi.id_indirizzo '.
                                'WHERE id_anagrafica = ? AND id_ruolo = 1',
                                array( array( 's' => $_SESSION['account']['id_anagrafica'] ) )
                            )
                        );

                        // relazioni con altre anagrafiche ( familiari e collegamenti )
                        //
                        // Si INIZIALIZZA SEMPRE, anche per un account senza anagrafica: chi legge
                        // queste relazioni per autorizzare deve poter fare foreach senza guardia, e
                        // un notice dentro una stampa PDF non e' un avviso in un log — manda "Undefined
                        // index" nel corpo della risposta e da li' TCPDF non puo' piu' mandare il file.
                        // Ci sono account senza anagrafica ( su un deploy erano 19 soci ): per loro
                        // l'array resta vuoto, che e' la risposta giusta, non un caso da gestire altrove.
                        //
                        // La query sta QUI, dentro il ramo del login, e non in un runlevel che gira a
                        // ogni richiesta: le relazioni non cambiano fra una pagina e l'altra e $_SESSION
                        // le conserva.
                        //
                        // ATTENZIONE: le tre UNION hanno tutte il loro WHERE, e vanno tenuti. Su un
                        // deploy la stessa query era finita senza WHERE, con il commento "dati di test
                        // per il login da root": caricava tutte le 55.372 anagrafiche a ogni richiesta
                        // anonima, bot e passate di cron comprese. Serializzate sono circa 5 MB, oltre
                        // il tetto di 1 MB di memcached, quindi la cache la rifiutava e la query veniva
                        // rieseguita ogni volta — 1.199 fallimenti in undici ore sulla stessa chiave — e
                        // agli account senza anagrafica l'app costruiva la tendina "cambia persona" con
                        // 55.372 opzioni, mostrando i nomi di tutti i soci a chi non doveva vederli.
                        //
                        // I tre rami sono: se stessi, le anagrafiche collegate a noi, le anagrafiche a
                        // cui siamo collegati. La relazione si legge nei due versi perche' in
                        // relazioni_anagrafica e' registrata una volta sola.
                        //
                        // TODO fare una funzione aggiungiRelazioniAccount() in _auth.utils.php
                        $_SESSION['account']['relazioni'] = array();

                        if( ! empty( $_SESSION['account']['id_anagrafica'] ) ) {

                            $_SESSION['account']['relazioni'] = mysqlCachedIndexedQuery(
                                $cf['memcache']['index'],
                                $cf['memcache']['connection'],
                                $cf['mysql']['connection'],
                                'SELECT anagrafica_view_static.id, anagrafica_view_static.__label__ '.
                                'FROM anagrafica_view_static '.
                                'WHERE anagrafica_view_static.id = ? '.
                                'UNION '.
                                'SELECT anagrafica_view_static.id, anagrafica_view_static.__label__ '.
                                'FROM anagrafica_view_static '.
                                'INNER JOIN relazioni_anagrafica ON relazioni_anagrafica.id_anagrafica_collegata = anagrafica_view_static.id '.
                                'WHERE relazioni_anagrafica.id_anagrafica = ? '.
                                'UNION '.
                                'SELECT anagrafica_view_static.id, anagrafica_view_static.__label__ '.
                                'FROM anagrafica_view_static '.
                                'INNER JOIN relazioni_anagrafica ON relazioni_anagrafica.id_anagrafica = anagrafica_view_static.id '.
                                'WHERE relazioni_anagrafica.id_anagrafica_collegata = ?',
                                array(
                                    array( 's' => $_SESSION['account']['id_anagrafica'] ),
                                    array( 's' => $_SESSION['account']['id_anagrafica'] ),
                                    array( 's' => $_SESSION['account']['id_anagrafica'] )
                                )
                            );

                        }

                        // attribuzione dei gruppi e dei privilegi di gruppo
                        // TODO fare una funzione aggiungiPrivilegiAccount() in _auth.utils.php
                        if( isset( $_SESSION['groups'] ) && is_array( $_SESSION['groups'] ) ) {
                            foreach( $_SESSION['groups'] as $gr ) {
                                if( isset( $gr['nome'] ) ) {
                                    if( isset( $cf['auth']['groups'][ $gr['nome'] ]['privilegi'] ) ) {
                                        foreach( $cf['auth']['groups'][ $gr['nome'] ]['privilegi'] as $pr ) {
                                            if( ! isset( $_SESSION['account']['privilegi'] ) || ! in_array( $pr, $_SESSION['account']['privilegi'] ) ) {
                                                $_SESSION['account']['privilegi'][] = $pr;
                                            }
                                        }
                                    }
                                }
                            }
                        } else {
                            logger( 'attenzione, utente senza gruppi associati: ' . $_REQUEST['__login__']['user'], 'auth', LOG_WARNING );
                        }

                        // gruppi di attribuzione automatica dell'utente
                        // TODO fare una funzione aggiungiAttribuzioneAutomaticaAccount() in _auth.utils.php
                        if( ! empty( $_SESSION['account']['id_gruppi_attribuzione'] ) ) {
                            $aGroups = explode( '|', $_SESSION['account']['id_gruppi_attribuzione'] );
                            $_SESSION['account']['id_gruppi_attribuzione'] = array();
                            foreach( $aGroups as $aGroup ) {
                                $aGrData = explode( '#', $aGroup );
                                $_SESSION['account']['id_gruppi_attribuzione'][ $aGrData[0] ][] = $aGrData[1];
                            }
                        }

                        // debug
                        // print_r( $_SESSION );

                        // status
                        $cf['auth']['status'] = LOGIN_SUCCESS;

                        // sorgente del login
                        $_SESSION['account']['source'] = 'mysql';

                        // log
                        logger( 'login effettuato correttamente via database per ' . $_REQUEST['__login__']['user'], 'auth', LOG_DEBUG );

                    } elseif( ! empty( $_SESSION['account']['id'] ) ) {

                        // l'account c'e' e la password combacia ( altrimenti qui sopra e' stato svuotato ), ma
                        // se_attivo e' 0 o NULL: fino al 28/12/2026 il NULL, che e' quello che scrive mysqlInsertRow()
                        // per uno 0, finiva fra le password errate, e lo diceva il log

                        // status
                        $cf['auth']['status'] = LOGIN_ERR_INACTIVE;

                        // l'account letto si svuota, come per la password errata: la riga di account_view ha i gruppi
                        // in stringa ( li trasforma in array solo il login riuscito, qui sopra ), e lasciata in sessione
                        // faceva morire _420.pages.php in array_intersect() su PHP 8, con la pagina bianca per tutta la
                        // sessione; non succedeva quando l'indice multisito aveva gia' sessioni per lo username, perche'
                        // allora _220.auth.php fa logout e la svuota per un'altra strada
                        $_SESSION['account'] = array();

                        // log
                        logger( 'UTENTE INATTIVO, impossibile effettuare il login via database per ' . $_REQUEST['__login__']['user'], 'auth', LOG_WARNING );

                    } else {

                        // status
                        $cf['auth']['status'] = LOGIN_ERR_WRONG_PW;

                        // nessuna riga da tenere: un utente che non esiste lascia qui il risultato vuoto della query
                        $_SESSION['account'] = array();

                        // log
                        logger( 'PASSWORD ERRATA, impossibile effettuare il login via database per ' . $_REQUEST['__login__']['user'], 'auth', LOG_WARNING );

                    }

                } else {

                    // status
                    $cf['auth']['status'] = LOGIN_ERR_NO_CONNECTION;

                    // log
                    logger( 'login sul database per ' . $_REQUEST['__login__']['user'] . ' impossibile per mancanza di connessione', 'auth', LOG_DEBUG );

                }

                // speed
                timerCheck( $cf['speed'], '-> fine login via database' );

            }

            /**
             * configurazioni post login
             * -------------------------
             * 
             * 
             * 
             * 
             */

            // se il login è andato a buon fine
            if( $cf['auth']['status'] == LOGIN_SUCCESS ) {

                // anti session fixation: ai login interattivi rigenero l'id di sessione mantenendo i dati di $_SESSION;
                // i login stateless (JWT, API, HTTP Basic) si ripetono ad ogni richiesta quindi NON vanno rigenerati
                if( ! defined( 'LOGIN_VIA_API' ) && ! defined( 'LOGIN_VIA_HTTP_HEADER' ) && empty( $_REQUEST['j'] ) ) {

                    // id precedente, esposto agli hook custom per il re-point/merge dei dati legati al vecchio id
                    $cf['session']['regenerate']['old_id'] = session_id();

                    // rigenerazione dell'id (true = elimina il vecchio record di sessione sul backend)
                    session_regenerate_id( true );

                    // riallineo l'id usato dall'indice multisito e dal resto del framework
                    $_SESSION['id'] = session_id();
                    $cf['session']['regenerate']['new_id'] = $_SESSION['id'];

                    // log
                    logger( 'rigenerato id di sessione al login: ' . $cf['session']['regenerate']['old_id'] . ' -> ' . $cf['session']['regenerate']['new_id'], 'auth', LOG_NOTICE );

                    // hook custom: i progetti possono ridirezionare o fondere i dati legati al vecchio id di sessione
                    // (es. carrelli) creando src/inc/macro/session.regenerate.php (o nei moduli); dispongono di
                    // $cf['session']['regenerate']['old_id'] e ['new_id']
                    $arrayMacroBase   = glob( glob2custom( DIR_SRC_INC_MACRO . '_session.regenerate.php' ), GLOB_BRACE );
                    $arrayMacroModuli = glob( glob2custom( DIR_MOD_ATTIVI_SRC_INC_MACRO . '_session.regenerate.php' ), GLOB_BRACE );
                    foreach( array_unique( array_merge( $arrayMacroBase, $arrayMacroModuli ) ) as $fileMacro ) {
                        require $fileMacro;
                    }

                }

                // generazione stringa JWT per il login corrente (da usare per il login via JWT)
                if( ! empty( $cf['auth']['jwt']['secret'] ) ) {

                    // genero la stringa JWT
                    $cf['session']['jwt']['string'] = getJwt(
                        array(
                            'id' => $_SESSION['account']['id'],
                            'user' => $_SESSION['account']['username']
                        ),
                        $cf['auth']['jwt']['secret']
                    );

                    // log
                    logger( 'stringa JWT generata per ' . $_REQUEST['__login__']['user'] . ': ' . $cf['session']['jwt']['string'], 'auth' );

                }

                // TODO attribuzione dei permessi
                // prelevare il codice da _255.auth.php

                // indice delle sessioni attive
                $cf['auth']['index']['users'][ $_REQUEST['__login__']['user'] ][ $_SESSION['id'] ] = array(
                    'id' => $_SESSION['id'],
                    'timestamp' => time(),
                    'ip' => $_SERVER['REMOTE_ADDR'],
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                    'site' => $cf['site']['fqdn']
                );

                // salvataggio dell'indice delle sessioni attive
                if( isset( $cf['redis']['connection'] ) && ! empty( REDIS_MULTISITE_SEED ) ) {
                    $cf['redis']['connection']->set(
                        REDIS_MULTISITE_SEED,
                        json_encode( $cf['auth']['index'] )
                    );
                }

                // print_r( $cf['auth']['index'] );

                // ritorno al task ( p.es. una stampa ) che aveva rimandato al login, solo per i login interattivi ( vedi checkTaskPrivilege() )
                if( ! defined( 'LOGIN_VIA_API' ) && ! defined( 'LOGIN_VIA_HTTP_HEADER' ) && empty( $_REQUEST['j'] ) ) {

                    // URL di ritorno
                    $ritorno = getLoginRitorno();

                    // redirect
                    if( $ritorno !== NULL ) {
                        logger( 'ritorno dopo il login a ' . $ritorno, 'auth', LOG_NOTICE );
                        header( 'Location: ' . $ritorno, true, 302 );
                        exit;
                    }

                }

            }

        } else {

            // log
            logger( 'check anti spam al login fallito per ' . $_REQUEST['__login__']['user'], 'auth', LOG_WARNING );

        }

    }

    /**
     * debug del runlevel
     * ==================
     * 
     * 
     */

    // debug
    // print_r( $cf['localization']['language'] );
    // print_r( $_SESSION );
    // print_r( $cf['auth']['jwt'] );
    // print_r( $cf['session'] );
