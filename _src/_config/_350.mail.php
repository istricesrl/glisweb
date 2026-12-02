<?php

    /**
     * dichiarazione dei template per la posta
     *
     * In questo file vengono impostati i parametri della coda di invio e dichiarati i template mail standard, ai quali
     * si aggiungono quelli della tabella template con se_mail = 1; un template si usa passandolo a queueMailFromTemplate()
     * ( _src/_lib/_mail.tools.php ), che ne rende con Twig mittente, oggetto e testo nella lingua richiesta.
     *
     * struttura della configurazione
     * ------------------------------
     * chiave                                | dettagli
     * --------------------------------------|----------------------------------------------------------------------
     * mail.minuti_sblocco                   | minuti dopo i quali una mail marcata e mai rilasciata torna in coda
     *                                       | ( default 60 )
     * mail.tentativi_massimi                | tentativi falliti dopo i quali una mail non si riprova più ( default
     *                                       | 10, 0 per nessun limite )
     * mail.tpl.<codice>.type                | motore del template; l'unico supportato è twig
     * mail.tpl.<codice>.<ietf>.from         | mittente, come array nome => indirizzo ( obbligatorio )
     * mail.tpl.<codice>.<ietf>.oggetto      | oggetto della mail, sorgente Twig
     * mail.tpl.<codice>.<ietf>.testo        | corpo della mail, sorgente Twig
     * mail.tpl.<codice>.<ietf>.to           | destinatari fissi, come array nome => indirizzo, fusi con quelli
     *                                       | passati all'invio
     * mail.tpl.<codice>.<ietf>.to_cc        | destinatari in copia, con la stessa forma di to
     * mail.tpl.<codice>.<ietf>.to_bcc       | destinatari in copia nascosta, con la stessa forma di to
     * mail.tpl.<codice>.<ietf>.attach       | allegati, come array nome => percorso del file
     *
     * Un progetto può cambiare i parametri della coda o aggiungere e ridefinire template, ad esempio in src/config.yaml:
     *
     * mail:
     *   tentativi_massimi: 5
     *   tpl:
     *     CONFERMA_ORDINE:
     *       type: "twig"
     *       it-IT:
     *         from:
     *           "Esempio": "noreply@esempio.it"
     *         oggetto: "conferma dell'ordine {{ dt.numero }}"
     *         testo: "<p>Gentile {{ dt.nome }}, abbiamo ricevuto il suo ordine.</p>"
     *
     * NOTA per convenzione passare sempre al template mail le seguenti chiavi 'ct' => $ct e 'dt' => \<datiDellaMail\>;
     * mittente, oggetto e testo vedono le stesse variabili. La configurazione dei file JSON/YAML viene fusa al runlevel
     * 355, dopo il prelievo dal database, quindi a parità di codice vince il template dichiarato nei file; i template del
     * database sono letti a ogni richiesta, e quelli nuovi si vedono dopo lo svuotamento della cache.
     *
     */

    /**
     * CODA DELLE MAIL
     * ===============
     * Il task di invio ( `_src/_api/_task/_mail.queue.send.php` ) marca con il proprio token la mail che sta inviando;
     * se il processo muore prima di togliere il token la riga resterebbe bloccata per sempre, quindi all'inizio di ogni
     * giro il task sblocca le mail marcate da più di `minuti_sblocco` minuti. Il valore si cambia da `src/config.json`
     * o `src/config.yaml` ( chiave `mail.minuti_sblocco` ), e va tenuto più lungo del giro più lento che il task possa
     * fare, altrimenti una mail ancora in lavorazione torna in coda e può partire due volte.
     *
     */

    // minuti dopo i quali una mail marcata e mai rilasciata torna in coda
    $cf['mail']['minuti_sblocco'] = 60;

    /**
     * LIMITE DI TENTATIVI
     * ===================
     * Una mail che non parte resta in coda e viene riprovata dopo tante ore quanti sono i tentativi fatti; arrivata a
     * `tentativi_massimi` tentativi falliti il task di invio non la riprova più: la riga resta in `mail_out` marcata con
     * il token dedicato `TROPPI_TENTATIVI`, che la esclude dal giro normale, da `hard=1` e da `full=1`, e l'errore va nel
     * log `mail`. La fa ripartire, con i tentativi azzerati, l'invio forzato dalla scheda della mail in uscita
     * ( `id=<id>` ). Il valore si cambia da `src/config.json` o `src/config.yaml` ( chiave `mail.tentativi_massimi` );
     * con 0 il limite non c'è, e la mail si riprova per sempre come prima del 2026-09-30.
     *
     */

    // tentativi falliti dopo i quali una mail non si riprova più
    $cf['mail']['tentativi_massimi'] = 10;

    /**
     * DICHIARAZIONE DEI TEMPLATE MAIL
     * ===============================
     * I template standard sono quelli che il framework e i moduli usano per le notifiche di sistema ( creazione e
     * attivazione degli account, reimpostazione della password ); la struttura è descritta in testa al file.
     *
     */

    // array del template mail di default
    $cf['mail']['tpl']['DEFAULT'] = array(
        'type' => 'twig',
        'it-IT' => array(
            'from' => array( '{{ ct.site.name[ ct.localization.language.ietf ] }}' => 'noreply@{{ ct.site.fqdn }}' ),
            'oggetto' => 'template di default',
            'testo' => 'template di default'
        )
    );

    // array dei template mail di test
    $cf['mail']['tpl']['MAIL_TEST_TEMPLATE'] = array(
        'type' => 'twig',
        'it-IT' => array(
            'from' => array( 'GlisWeb' => 'noreply@{{ ct.site.fqdn }}' ),
            'oggetto' => 'prova sistema di template per le mail',
            'testo' => '<p>caro {{ destinatario.nome }} {{ destinatario.cognome }},</p><ul>{% for k,v in dt %}<li><b>{{ k }}:</b> {{ v }}</li>{% endfor %}</ul>',
            'attach' => array( 'sitemap' => DIR_ETC . '_current.conf' )
        )
    );

    // array dei template mail
    $cf['mail']['tpl']['DEFAULT_NUOVO_ACCOUNT_ATTIVO'] = array(
        'type' => 'twig',
        'it-IT' => array(
            'from' => array( '{{ ct.site.name[ ct.localization.language.ietf ] }}' => 'noreply@{{ ct.site.fqdn }}' ),
            'oggetto' => 'creazione nuovo account per {{ dt.nome }}',
            'testo' => '<p>Gentile {{ dt.nome }}, il suo account è stato creato e attivato, utilizzi i seguenti dati per effettuare l\'accesso:</p><ul><li><strong>username:</strong> {{ dt.username }}</li><li><strong>password:</strong> {{ dt.password }}</li></ul><p>Buona giornata!</p>'
        )
    );

    // array del template mail per notifica attivazione account
    $cf['mail']['tpl']['DEFAULT_ATTIVAZIONE_ACCOUNT'] = array(
        'type' => 'twig',
        'it-IT' => array(
            'from' => array( '{{ ct.site.name[ ct.localization.language.ietf ] }}' => 'noreply@{{ ct.site.fqdn }}' ),
            'oggetto' => 'Attivazione account',
            'testo' => '<p>Gentile utente, il suo account è stato attivato dagli amministratori. Utilizzi questo link per effettuare il login:<br/>{{ ct.pages.dashboard.url[ ct.localization.language.ietf ] }}?tk={{ dt.tk }}</p>'
        )
    );

    // array del template mail per notifica disattivazione account
    $cf['mail']['tpl']['DEFAULT_DISATTIVAZIONE_ACCOUNT'] = array(
        'type' => 'twig',
        'it-IT' => array(
            'from' => array( '{{ ct.site.name[ ct.localization.language.ietf ] }}' => 'noreply@{{ ct.site.fqdn }}' ),
            'oggetto' => 'Disattivazione account',
            'testo' => '<p>Gentile utente, il suo account è stato disattivato dagli amministratori. Non le sarà più possibile effettuare l\'accesso a <br/>{{ ct.pages.dashboard.url[ ct.localization.language.ietf ] }}</p>'
        )
    );

    // array dei template mail
    $cf['mail']['tpl']['DEFAULT_REIMPOSTAZIONE_PASSWORD'] = array(
        'type' => 'twig',
        'it-IT' => array(
            'from' => array( '{{ ct.site.name[ ct.localization.language.ietf ] }}' => 'noreply@{{ ct.site.fqdn }}' ),
            'oggetto' => 'reimpostazione password',
            'testo' => '<p>Gentile utente, utilizzi questo link per reimpostare la sua password:<br>{{ ct.pages[ dt.pg ].url[ ct.localization.language.ietf ] }}?tk={{ dt.tk }}</p>'
        ),
        'en-GB' => array(
            'from' => array( '{{ ct.site.name[ ct.localization.language.ietf ] }}' => 'noreply@{{ ct.site.fqdn }}' ),
            'oggetto' => 'password reset',
            'testo' => '<p>Dear user, use this link to reset your password:<br>{{ ct.pages[ dt.pg ].url[ ct.localization.language.ietf ] }}?tk={{ dt.tk }}</p>'
        )
    );

    // array dei template mail di test
    $cf['mail']['tpl']['NOTIFICA_NUOVO_ACCOUNT'] = array(
        'type' => 'twig',
        'it-IT' => array(
            'from' => array( 'GlisWeb' => 'noreply@{{ ct.site.fqdn }}' ),
            'oggetto' => 'nuovo account per il sito {{ ct.site.fqdn }}',
            'testo' => '<p>caro {{ dt.nome }} {{ dt.cognome }},</p><p>siamo lieti di informarla che il suo account per accedere al sito è attivo; può effettuare il login utilizzando i seguenti parametri:</p>'.
                '<ul>{% if dt.url %}<li>indirizzo: {{ dt.url }}</li>{% endif %}<li>username: {{ dt.username }}</li><li>password: {{ dt.password }}</li></ul><p>Cordiali saluti.</p>',
//            'attach' => array( 'sitemap' => DIR_ETC . '_current.conf' )
        )
    );

    // array dei template mail di test
    $cf['mail']['tpl']['NOTIFICA_RESET_PASSWORD'] = array(
        'type' => 'twig',
        'it-IT' => array(
            'from' => array( 'GlisWeb' => 'noreply@{{ ct.site.fqdn }}' ),
            'oggetto' => 'password reimpostata per il sito {{ ct.site.fqdn }}',
            'testo' => '<p>caro {{ dt.nome }} {{ dt.cognome }},</p><p>siamo lieti di informarla che è stata reimpostata la password del suo account per accedere al sito; può effettuare il login utilizzando i seguenti parametri:</p>'.
                '<ul>{% if dt.url %}<li>indirizzo: {{ dt.url }}</li>{% endif %}<li>username: {{ dt.username }}</li><li>password: {{ dt.password }}</li></ul><p>Cordiali saluti.</p>',
//            'attach' => array( 'sitemap' => DIR_ETC . '_current.conf' )
        )
    );

    /**
     * PRELIEVO DEI TEMPLATE MAIL DAL DATABASE
     * =======================================
     * I template della tabella template con se_mail = 1 si aggiungono a quelli dichiarati sopra, col codice come chiave;
     * mittente e destinatari vengono dai campi serializzati dei contenuti, oggetto e testo da cappello e testo, gli
     * allegati dai file collegati al template, una lingua per riga.
     *
     */

    // recupero dei template dal database
    $tpls = mysqlCachedIndexedQuery(
        $cf['memcache']['index'],
        $cf['memcache']['connection'],
        $cf['mysql']['connection'],
        'SELECT * FROM template WHERE se_mail = 1'
    );

    // se ci sono template
    if( is_array( $tpls ) ) {

        // ciclo sui template trovati e li inserisco in $cf['mail']['tpl']
        foreach( $tpls as $tpl ) {

            // NOTA fino al 2026-11-05 il codice del template si chiamava ruolo ( _202611051200.template.codice.sql ): la lettura
            // del nome vecchio tiene in piedi i database dove la patch non è ancora passata, e si toglie al punto 12 dello
            // schema canonico, quando la patch è su tutti
            $tpl['codice'] = $tpl['codice'] ?? $tpl['ruolo'];

            // inizializzo l'oggetto
            $cf['mail']['tpl'][ $tpl['codice'] ] = array(
                'type' => $tpl['tipo'],
                'nome' => $tpl['nome']
            );

            // prelevo i contenuti
            $cnts = mysqlCachedQuery(
                $cf['memcache']['connection'],
                $cf['mysql']['connection'],
                'SELECT contenuti.*,lingue.ietf FROM contenuti '.
                'INNER JOIN lingue ON lingue.id = contenuti.id_lingua '.
                'WHERE contenuti.id_template = ?',
                array( array( 's' => $tpl['id'] ) )
            );

            // die( print_r( $cnts, true ) );

            // ciclo sui contenuti
            foreach( $cnts as $cnt ) {
                $cf['mail']['tpl'][ $tpl['codice'] ][ $cnt['ietf'] ] = array(
                    'from' => safe_unserialize( $cnt['mittente_mail'] ?? '' ),
                    'to' => safe_unserialize( $cnt['destinatari_mail'] ?? '' ),
                    'to_cc' => safe_unserialize( $cnt['destinatari_cc_mail'] ?? '' ),
                    'to_bcc' => safe_unserialize( $cnt['destinatari_bcc_mail'] ?? '' ),
                    'oggetto' => $cnt['cappello'],
                    'testo' => $cnt['testo']
                );
            }

            // prelevo gli allegati
            $files = mysqlCachedQuery(
                $cf['memcache']['connection'],
                $cf['mysql']['connection'],
                'SELECT file.*,lingue.ietf FROM file '.
                'INNER JOIN lingue ON lingue.id = file.id_lingua '.
                'WHERE file.id_template = ?',
                array( array( 's' => $tpl['id'] ) )
            );

            // ciclo sugli allegati
            foreach( $files as $file ) {
                $cf['mail']['tpl'][ $tpl['codice'] ][ $file['ietf'] ]['attach'][ basename( $file['path'] ) ] = DIR_BASE . $file['path'];
            }

        }

    }

    // debug
    // print_r( $cf['mail']['tpl'] );
    // print_r( $ct['contatti'] );

    /**
     * TODO questa cosa dei template mail è fatta così per ora perché si suppone che i template non siano mai tanti,
     * e quindi per ora è gestibile anche così; se i template mail gestiti dovessero essere molti bisogna cambiare
     * approccio e considerare di implementare qui lo stesso approccio visto per le pagine, oltre a considerare il fatto
     * che caricandoli qui in pratica lo facciamo per tutte le pagine e non solo per quelle dove effettivamente
     * i template mail sono proprio necessari
     */
