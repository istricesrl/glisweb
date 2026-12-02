<?php

    /**
     * server e profili google
     *
     * In questo file sono impostati i profili di funzionamento dei servizi Google che il framework usa: Analytics e Tag
     * Manager, i cui snippet sono caricati dai template, e reCAPTCHA, che protegge il login e i form ( le funzioni di
     * verifica sono in _src/_lib/_recaptcha.tools.php ).
     *
     * struttura dei profili
     * =====================
     * Come per gli altri servizi di terze parti c'è un profilo per ambiente, e template e librerie leggono il profilo
     * corrente tramite la scorciatoia $cf['google']['profile'] creata al runlevel 115:
     *
     * chiave                   | dettagli
     * -------------------------|------------------------------------------------------------------------------------
     * analytics.ua             | l'ID di monitoraggio di Google Analytics
     * analytics.anonymous      | se true lo snippet si carica anche senza il consenso al cookie GoogleAnalytics,
     *                          | con l'indirizzo IP anonimizzato; se false aspetta il consenso
     * gtm.property             | l'ID del contenitore di Google Tag Manager ( GTM-XXXXXXX )
     * gtm.anonymous            | se true lo snippet si carica anche senza il consenso al cookie GoogleTagManager;
     *                          | l'anonimato va garantito dalla configurazione del contenitore
     * recaptcha.keys.public    | la chiave del sito di reCAPTCHA v3, con cui la pagina genera il token
     * recaptcha.keys.private   | la chiave segreta, con cui il server verifica il token; senza, il controllo non si fa
     *
     * I profili dello standard sono vuoti: i servizi si accendono valorizzando le chiavi nella configurazione del
     * progetto, ad esempio in src/config.yaml per le chiavi pubbliche:
     *
     * google:
     *   profiles:
     *     PROD:
     *       analytics:
     *         ua: "<ID-ANALYTICS>"
     *         anonymous: true
     *       gtm:
     *         property: "<ID-TAG-MANAGER>"
     *         anonymous: true
     *       recaptcha:
     *         keys:
     *           public: "<CHIAVE-SITO-RECAPTCHA>"
     *
     * e in src/shadow.yaml per la chiave segreta, che non va versionata:
     *
     * google:
     *   profiles:
     *     PROD:
     *       recaptcha:
     *         keys:
     *           private: "<CHIAVE-SEGRETA-RECAPTCHA>"
     *
     * NOTA un deploy che ospita più siti può dare a ciascuno i suoi valori nella chiave google del sito, che il
     * runlevel 115 applica sopra a questi; per ulteriori dettagli si vedano i commenti a _src/_config/_115.google.php.
     *
     */

    /**
     * definizione dei profili
     * =======================
     * 
     * 
     */

    // profili di funzionamento
    $cf['google']['profiles'][ DEVELOPEMENT ]   =
    $cf['google']['profiles'][ TESTING ]        =
    $cf['google']['profiles'][ PRODUCTION ]     = NULL;

    // debug
    // print_r( $cx['google'] );
