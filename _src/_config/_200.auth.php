<?php

    /**
     * questo file definisce gli account, gli utenti e i gruppi del framework
     *
     * il sistema di autenticazione del framework
     * ==========================================
     * Il framework supporta un potente e flessibile sistema di autenticazione
     * e autorizzazione basato su account e gruppi di account. Account e gruppi
     * sono impostati nel file _200.auth.php e personalizzati nel file 200.auth.php.
     * Le password sono archiviate come hash calcolato con password_hash() di PHP
     * ( vedi passwordHash() in _src/_lib/_cryptography.tools.php ); gli hash MD5
     * salvati prima del 24/09/2026 continuano a funzionare, e quelli del database
     * vengono ricalcolati al primo login riuscito.
     *
     * Per generare l'hash di una password da scrivere nei file di configurazione:
     *
     * \code{.bash}
     * _src/_sh/_password.hash.sh "<password>"
     * \endcode
     *
     *
     *
     *
     *
     * account
     * -------
     * Gli account rappresentano i soggetti riconosciuti dal framework e autorizzati a operare
     * su di esso a vari livelli.
     *
     *
     *
     *
     *
     *
     *
     * gruppi
     * ------
     *
     *
     *
     *
     *
     * utenti
     * ------
     *
     *
     *
     *
     *
     * il sistema di autorizzazione del framework
     * ==========================================
     *
     *
     *
     * permessi
     * --------
     *
     * [...] sostanzialmente quali azioni un utente o un gruppo possono compiere su un'entità in generale [...]
     *
     *
     * diritti
     * -------
     *
     * [...] sostanzialmente quali azioni un utente o un gruppo possono compiere su una istanza (o riga) specifica di un'entità [...]
     *
     * privilegi
     * ---------
     *
     * [...] azioni speciali e particolari, come ad esempio [...]
     *
     *
     *
     * struttura della configurazione
     * ------------------------------
     * I default stanno in questo file; _205.auth.php ci fonde sopra la chiave auth della configurazione del progetto. Le
     * chiavi che un progetto configura sono:
     *
     * chiave                           | dettagli
     * ---------------------------------|---------------------------------------------------------------------------
     * accounts.<nome>.password         | l'hash della password di un account di configurazione ( _password.hash.sh );
     *                                  | va in src/shadow.yaml
     * accounts.<nome>.gruppi           | i gruppi dell'account; root li ha già ( roots )
     * accounts.<nome>.privilegi        | i privilegi dell'account, oltre a quelli dei suoi gruppi
     * groups.<nome>.privilegi          | i privilegi di un gruppo; quelli di guests valgono per chi non ha fatto il
     *                                  | login, e servono p.es. ad aprire un task agli anonimi
     * privileges.<CODICE>.nome         | un privilegio in più, oltre a quelli definiti qui sotto
     * profili.<nome>                   | un profilo di nuovo account ( gruppi, categorie, landing... ), proposto nel
     *                                  | form dell'anagrafica
     * jwt.secret                       | il segreto con cui si firmano i token JWT ( parametro j ); va in
     *                                  | src/shadow.yaml, e senza il login via JWT è spento
     * jwt.salt                         | si concatena al segreto; il default è la data del giorno, quindi un token
     *                                  | vale fino a mezzanotte, e un salt vuoto lo fa valere senza scadenza
     * import.secret                    | il segreto della firma __firma__ ( hash della tabella concatenata al
     *                                  | segreto ) con cui il controller accetta le scritture da importazione; va in
     *                                  | src/shadow.yaml
     * permissions.<tabella>.<metodo>   | i permessi sulle tabelle: vedi _250.auth.php e _255.auth.php
     *
     * Ad esempio in src/config.yaml:
     *
     * auth:
     *   groups:
     *     staff:
     *       privilegi:
     *         - "GESTIONE_CACHE"
     *         - "CONSULTAZIONE_CORSI"
     *   privileges:
     *     CONSULTAZIONE_CORSI:
     *       nome: "consultazione dei corsi"
     *
     * e in src/shadow.yaml:
     *
     * auth:
     *   accounts:
     *     root:
     *       password: "<hash da _password.hash.sh>"
     *   jwt:
     *     secret: "<stringa casuale lunga>"
     *   import:
     *     secret: "<stringa casuale lunga>"
     *
     * NOTA password e segreti stanno solo in src/shadow.yaml, mai in un config.*; expire ( _220.auth.php ), index
     * ( _205.auth.php ) e jwt.pass ( _210.auth.php ) li calcola il framework e non si configurano.
     *
     */

    // ini_set( 'display_errors', '1' );
    // ini_set( 'display_startup_errors', '1' );
    // error_reporting( E_ALL );

    /**
     * definizione dei gruppi
     * ======================
     * 
     * 
     */

    // gruppi
    $cf['auth']['groups'] = array(
        'roots' => array(
            'id' => NULL,
            'nome' => 'roots',
            'privilegi' => array(
                'EDIT_CONFIGURAZIONE',
                'GESTIONE_ACCOUNT',
                'INVIO_DIRETTO_MAIL',
                'INVIO_ANAGRAFICA_ARCHIVIUM',
                'CANCELLAZIONE_RICORSIVA',
                'GESTIONE_SISTEMA',
                'GESTIONE_MYSQL',
                'GESTIONE_CACHE',
                'GESTIONE_IMPORT',
                'GESTIONE_ANAGRAFICA',
                'GESTIONE_DOCUMENTI',
                'GESTIONE_ATTIVITA',
                'GESTIONE_CONTRATTI',
                'GESTIONE_CORSI',
                'GESTIONE_PIANIFICAZIONI',
                'GESTIONE_COMUNICAZIONI',
                'GESTIONE_CATALOGO',
                'GESTIONE_ECOMMERCE',
                'ACCESSO_MCP'
            )
        ),
        'staff' => array(
            'id' => NULL,
            'nome' => 'staff',
            'privilegi' => array(
                'GESTIONE_CACHE',
                'GESTIONE_ANAGRAFICA',
                'GESTIONE_DOCUMENTI',
                'GESTIONE_ATTIVITA',
                'GESTIONE_CONTRATTI',
                'GESTIONE_CORSI',
                'GESTIONE_PIANIFICAZIONI',
                'GESTIONE_COMUNICAZIONI',
                'GESTIONE_CATALOGO',
                'GESTIONE_ECOMMERCE'
            )
        ),
        'users' => array(
            'id' => NULL,
            'nome' => 'users'
        ),
        // chi vede le pagine con una pubblicazione di tipologia anteprima ( vedi aggiungiPubblicazione() )
        'anteprima' => array(
            'id' => NULL,
            'nome' => 'anteprima'
        ),
        // chiunque, anche senza login: i suoi privilegi li ha ogni richiesta ( vedi getPrivilege() ); nello standard
        // nessuno, il progetto li assegna in configurazione ( auth.groups.guests.privilegi ) per aprire un task agli anonimi
        'guests' => array(
            'id' => NULL,
            'nome' => 'guests',
            'privilegi' => array()
        )
    );

    // recupero dei gruppi dal database
    $gruppi = mysqlQuery(
        $cf['mysql']['connection'],
        'SELECT * FROM gruppi_view'
    );

    // integro i gruppi trovati nel database
    if( is_array( $gruppi ) ) {
        foreach( $gruppi as $gruppo ) {
            $cf['auth']['groups'][ $gruppo['nome'] ] = array_replace_recursive(
                $cf['auth']['groups'][ $gruppo['nome'] ] ?? array(),
                array(
                    'id' => $gruppo['id'],
                    'nome' => $gruppo['nome']
                )
            );
        }
    }

    /**
     * definizione dei privilegi
     * =========================
     * 
     * 
     */

    // privilegi
    $cf['auth']['privileges'] = array(
        'EDIT_CONFIGURAZIONE' => array(
            'id' => NULL,
            'nome' => 'editare la configurazione del framework'
        ),
        'INVIO_ANAGRAFICA_ARCHIVIUM' => array(
            'id' => NULL,
            'nome' => 'inviare una anagrafica ad Archivium'
        ),
        'CANCELLAZIONE_RICORSIVA' => array(
            'id' => NULL,
            'nome' => 'cancellare ricorsivamente oggetti dal database'
        ),
        'INVIO_DIRETTO_MAIL' => array(
            'id' => NULL,
            'nome' => 'inviare mail da API REST'
        ),
        'GESTIONE_SISTEMA' => array(
            'id' => NULL,
            'nome' => 'eseguire i task di sistema e di manutenzione del framework'
        ),
        'GESTIONE_MYSQL' => array(
            'id' => NULL,
            'nome' => 'eseguire i task che ricostruiscono viste statiche e strutture della banca dati'
        ),
        'GESTIONE_CACHE' => array(
            'id' => NULL,
            'nome' => 'eseguire i task che svuotano le cache'
        ),
        'GESTIONE_IMPORT' => array(
            'id' => NULL,
            'nome' => 'eseguire i task di importazione dati'
        ),
        'GESTIONE_ANAGRAFICA' => array(
            'id' => NULL,
            'nome' => 'eseguire i task di manutenzione delle anagrafiche e degli indirizzi'
        ),
        'GESTIONE_DOCUMENTI' => array(
            'id' => NULL,
            'nome' => 'eseguire i task sui documenti contabili'
        ),
        'GESTIONE_ATTIVITA' => array(
            'id' => NULL,
            'nome' => 'eseguire i task sulle attivita\''
        ),
        'GESTIONE_CONTRATTI' => array(
            'id' => NULL,
            'nome' => 'eseguire i task su contratti, rinnovi, tesseramenti, iscrizioni e abbonamenti'
        ),
        'GESTIONE_CORSI' => array(
            'id' => NULL,
            'nome' => 'eseguire i task su corsi, lezioni, pianificazioni e todo'
        ),
        'GESTIONE_PIANIFICAZIONI' => array(
            'id' => NULL,
            'nome' => 'gestire le pianificazioni ed eseguire i task che generano gli oggetti pianificati'
        ),
        'GESTIONE_COMUNICAZIONI' => array(
            'id' => NULL,
            'nome' => 'eseguire i task sulle code di mail e sms e sul mailing'
        ),
        'GESTIONE_CATALOGO' => array(
            'id' => NULL,
            'nome' => 'eseguire i task su catalogo, prodotti e articoli'
        ),
        'GESTIONE_ECOMMERCE' => array(
            'id' => NULL,
            'nome' => 'eseguire i task su carrelli e coupon'
        ),
        // solo roots nello standard: a staff o ad altri gruppi lo assegna il progetto in configurazione
        'ACCESSO_MCP' => array(
            'id' => NULL,
            'nome' => 'usare il server MCP ( api/mcp )'
        )
    );

    /**
     * definizione degli utenti
     * ========================
     * 
     * 
     */

    // account
    $cf['auth']['accounts'] = array(
        'root' => array(
            'id' => NULL,
            'username' => 'root',
            'password' => NULL,
            'gruppi' => array(
                'roots'
            ),
            'permissions' => array(),
            'privilegi' => array(
                'EDIT_CONFIGURAZIONE',
                'INVIO_ANAGRAFICA_ARCHIVIUM'
            )
        )
    );

    /**
     * definizione dei profili di creazione nuovi account
     * ==================================================
     * 
     * 
     */

    // profili di creazione nuovi account
    $cf['auth']['profili'] = array(
        'admin' => array(
            'nome' => 'utente',
            'cognome' => 'amministratore',
            'gruppi' => array( 'roots', 'staff', 'users' ),
            'categorie' => array( 'collaboratori' ),
            'username' => true,
            'sms' => false,
            'mail' => 'DEFAULT_NUOVO_ACCOUNT_ATTIVO',
            'landing' => 'dashboard',
            'attivo' => true
        )
    );

    /**
     * configurazioni per le password
     * ==============================
     * Il ramo password raccoglie le impostazioni sulle password degli account; per ora c'è solo l'interruttore
     * del recupero ( il link "password dimenticata?" della login e la macro _password.reset.php ), ma è il posto
     * dove aggiungere le prossime, p.es. la robustezza richiesta. Si sovrascrive per deploy con la chiave auth di
     * config.json/yaml e per sito con la chiave auth del sito in sites ( _205.auth.php ).
     *
     */

    // recupero della password dalla login
    $cf['auth']['password']['recupero']['attivo'] = true;

    /**
     * configurazioni per JWT
     * ======================
     * 
     * 
     */

    // salt e scadenza della chiave JWT
    // NOTA calcolato in questo modo il salt cambia ogni giorno quindi non è possibile riusarlo troppo a lungo
    // TODO non c'è un modo più fine per farlo?
    $cf['auth']['jwt']['salt'] = date( 'Y-m-d' );

    // inizializzazione della password per JWT
    $cf['auth']['jwt']['pass'] = NULL;

    // debug
    // die( print_r( $cf['auth'], true ) );
