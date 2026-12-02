<?php

    /**
     * configurazioni per la privacy
     *
     * in questo file vengono settate le configurazioni di default per la privacy, che vanno poi
     * specificate in custom per essere compliant con la normativa vigente
     * 
     * introduzione
     * ============
     * Le configurazioni per la privacy sono divise in tre macro aree:
     * 
     * - dati dei soggetti coinvolti
     * - dati dei cookie
     * - dati dei consensi relativi ai moduli
     *
     * struttura della configurazione
     * ==============================
     * Il default di questo file si integra da configurazione sotto la chiave privacy, e per sito sotto
     * sites.<id>.privacy ( _065.privacy.php ). Ad esempio in src/config.yaml:
     *
     * privacy:
     *   persone:
     *     titolare:
     *       denominazione: "Esempio srl"
     *       indirizzo: "via Roma 1"
     *       cap: "40100"
     *       citta: "Bologna"
     *       provincia: "BO"
     *       piva: "01234567890"
     *       cf: "01234567890"
     *       mail: "privacy@example.com"
     *       telefono: "051 0000000"
     *   cookie:
     *     terzi:
     *       analitici:
     *         GoogleAnalytics:
     *           id: [ "_ga", "_ga_[A-Z0-9]{10}" ]
     *           nome: { it-IT: "Google Analytics" }
     *           titolare: { it-IT: "Google LLC" }
     *           motivazione: { it-IT: "analisi uso sito" }
     *           descrizione: { it-IT: "analisi statistica di utilizzo del sito" }
     *           conservazione: { it-IT: "fino a due anni" }
     *           policy: { it-IT: "https://policies.google.com/privacy" }
     *           luogo: { it-IT: "negli Stati Uniti" }
     *           anonimo: false
     *
     * I dati del titolare li stampa la privacy policy ( _src/_inc/_contents/_privacy.*.html ): i campi letti
     * sono quelli dell'esempio, e vanno sotto persone.titolare, non direttamente sotto privacy. I cookie si
     * dichiarano per provenienza ( propri, terzi ) e categoria ( tecnici, analitici, profilazione ), e
     * l'overlay dei cookie ( _src/_twig/_inc/_cookie.overlay.twig ) ne mostra nome, motivazione, conservazione,
     * luogo e anonimo; l'id del cookie di terzi è quello che i template controllano per il consenso
     * ( privacy.cookie.terzi.analitici.GoogleAnalytics.consenso ). I moduli si aggiungono sotto moduli.<nome>
     * con la stessa forma di moduli.default qui sotto.
     *
     * NOTA il campo consenso dei cookie non si configura: lo scrive _065.privacy.php dal cookie privacy del
     * visitatore.
     *
     * TODO documentare bene tutta questa cosa della privacy e in particolare:
     * - la gestione dei cookie (come il framework gestisce i cookie e i relativi consensi)
     * - la gestione dei dati inseriti nei form dagli utenti e i relativi consensi
     * - la generazione della privacy & cookie policy, come va configurato il framework per farla uscire giusta, eccetera
     *
     *
     * TODO applicare la strategia della configurazione extra per sito anche ai vari slack, google, criteo, ecc.
     * TODO rimuovere quel brutto codice che fa il controllo della configurazione per sito nei vari slack, google, criteo, ecc.
     *
     * TODO i cookie di Google reCAPTCHA sono cookie tecnici o di profilazione?
     * 
     *
     */

    // debug
    // error_reporting( E_ALL );
    // ini_set( 'display_errors', TRUE );
    // echo 'OUTPUT';

    // inizializzazione
    $cf['privacy'] = array();

    /**
     * dati delle persone coinvolte
     * ============================
     * Le persone coinvolte sono il titolare del trattamento, i responsabili del trattamento, gli incaricati del trattamento,
     * il data protection officer (DPO) ed eventuali soggetti terzi coinvolti.
     * 
     * 
     */

    // dati del titolare del trattamento
    $cf['privacy']['persone']['titolare'] = array();

    /**
     * dati dei cookie
     * ===============
     * 
     * 
     */

    // dichiarazione dell'uso di cookie propri tecnici (cookie di sessione)
    $cf['privacy']['cookie']['propri']['tecnici'] = array(
        'sessione' => array(
            'id' => 'PHPSESSID',
            'nome' => array( 'it-IT' => 'cookie di sessione', 'en-GB' => 'session cookie' ),
            'motivazione' => array( 'it-IT' => 'gestione della sessione utente', 'en-GB' => 'management of the user session' ),
            'descrizione' => array( 'it-IT' => 'cookie di sessione per la gestione della sessione utente, viene eliminato alla chiusura del browser', 'en-GB' => 'session cookie for the management of the user session, deleted when the browser is closed' ),
            'conservazione' => array( 'it-IT' => 'fino alla chiusura del browser', 'en-GB' => 'until the browser is closed' ),
        ),
        'privacy' => array(
            'id' => 'privacy',
            'nome' => array( 'it-IT' => 'cookie per la gestione della privacy', 'en-GB' => 'privacy management cookie' ),
            'motivazione' => array( 'it-IT' => 'gestione dei consensi della privacy', 'en-GB' => 'management of privacy consents' ),
            'descrizione' => array( 'it-IT' => 'cookie per la gestione dei consensi della privacy, viene eliminato alla chiusura del browser', 'en-GB' => 'cookie for the management of privacy consents, deleted when the browser is closed' ),
            'conservazione' => array( 'it-IT' => 'fino alla chiusura del browser', 'en-GB' => 'until the browser is closed' ),
        ),
    );

    /**
     * dati dei moduli e dei consensi
     * ==============================
     * 
     * 
     * 
     */

    // modulo di default
    $cf['privacy']['moduli']['default'] = array(
        'titolo' => array(
            'it-IT' => 'modulo di adesione alla newsletter',
            'en-GB' => 'form for joining the newsletter'
        ),
        'descrizione' => array(
            'it-IT' => 'Questo modulo può essere utilizzato dagli utenti per aderire alla newsletter.',
            'en-GB' => 'This form can be used by users to join the newsletter.'
        ),
        'consensi' => array(
            'PRIVACY_POLICY' => array(
                'informativa' => array(
                    'it-IT' => 'richiesta adesione alla newsletter',
                    'en-GB' => 'request to join the newsletter'
                ),
                'label' => array(
                    'it-IT' => 'la privacy e cookie policy del sito',
                    'en-GB' => 'privacy and cookie policy of the site'
                ),
                'action' => 'letto_e_accetto',
                'page' => 'privacy',
                'required' => true
            )
        )
    );

    /**
     * debug del runlevel
     * ==================
     * 
     * 
     */

    // debug
    // echo 'OUTPUT';

