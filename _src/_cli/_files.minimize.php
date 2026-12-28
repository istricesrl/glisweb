<?php

    /**
     * generazione in anticipo delle copie minificate di CSS e JavaScript
     *
     * Questo file e' l'entry point PHP di _src/_sh/_files.minimize.sh e non va lanciato direttamente.
     *
     * introduzione
     * ============
     * Le copie minificate le genera _src/_api/_pages.php al volo, alla prima richiesta che le chiede, e le serve
     * finche' sono piu' recenti dell'originale ( vedi _src/_lib/_minify.tools.php ). Questo file fa lo stesso lavoro
     * in anticipo, su tutti i fogli di stile e gli script del deploy, cosi' dopo un aggiornamento la prima pagina non
     * paga la minificazione: le regole di cosa si minifica sono quelle di minifyCached(), e una copia gia' fresca non
     * si riscrive.
     *
     * Si cercano i file .css e .js sotto _src/, src/, _mod/ e mod/, cioe' dove stanno le risorse interne e quelle dei
     * template; si saltano le librerie esterne ( _ext/, ext/, node_modules/ ) e la documentazione ( _docs/, docs/ ),
     * che _src/_api/_pages.php non minifica.
     *
     * dipendenze
     * ==========
     * NON esegue il bootstrap del framework, per lo stesso motivo di _docs.build.php: da riga di comando
     * _src/_config.php trascinerebbe sessione, header, memcache e MySQL. Qui servono solo l'autoload di Composer
     * ( per matthiasmullie/minify ) e la libreria _src/_lib/_minify.tools.php, che non dipende dal framework.
     *
     * licenza
     * =======
     * Questo file fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed e' distribuito sotto
     * licenza Open Source.
     *
     */

    // la document root e' la cartella da cui lo script wrapper ha gia' fatto cd
    define( 'MIN_BASE', rtrim( getcwd(), '/' ) . '/' );

    // cartelle in cui si cercano le risorse
    $cartelle = array( '_src', 'src', '_mod', 'mod' );

    // cartelle che si saltano ovunque si trovino
    $escluse = array( '_ext', 'ext', 'node_modules', '_docs', 'docs' );

    // opzioni
    $prova = in_array( '--dry-run', $argv );

    // autoload di Composer
    if( is_file( MIN_BASE . '_src/_lib/_ext/autoload.php' ) ) {
        require MIN_BASE . '_src/_lib/_ext/autoload.php';
    }

    // libreria di minificazione
    require MIN_BASE . '_src/_lib/_minify.tools.php';

    // senza la libreria Composer non c'e' niente da fare
    if( ! class_exists( '\MatthiasMullie\Minify\CSS' ) ) {
        fwrite( STDERR, "matthiasmullie/minify non e' installata: lanciare _src/_sh/_composer.update.sh\n" );
        exit( 2 );
    }

    // contatori
    $conta = array( 'generate' => 0, 'fresche' => 0, 'fallite' => 0 );

    // scansione delle cartelle
    foreach( $cartelle as $cartella ) {

        // la cartella puo' non esserci ( p.es. mod/ su un deploy senza moduli )
        if( ! is_dir( MIN_BASE . $cartella ) ) {
            continue;
        }

        // iteratore ricorsivo che salta le cartelle escluse
        $iteratore = new RecursiveIteratorIterator(
            new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator( MIN_BASE . $cartella, FilesystemIterator::SKIP_DOTS ),
                function( $file ) use( $escluse ) {
                    return ! ( $file->isDir() && in_array( $file->getFilename(), $escluse ) );
                }
            )
        );

        // file trovati
        foreach( $iteratore as $file ) {

            // solo CSS e JS non gia' minificati
            $nome = $file->getFilename();
            if( ! preg_match( '/\.(css|js)$/i', $nome ) || strpos( $nome, '.min.' ) !== false ) {
                continue;
            }

            // percorso relativo alla document root, come lo scrivono le configurazioni
            $relativo = substr( $file->getPathname(), strlen( MIN_BASE ) );

            // copia gia' fresca
            $copia = MIN_BASE . 'var/cache/min/' . $relativo;
            if( is_file( $copia ) && filemtime( $copia ) >= $file->getMTime() ) {
                $conta['fresche']++;
                continue;
            }

            // prova: si elenca e basta
            if( $prova ) {
                echo "  da generare: $relativo" . PHP_EOL;
                $conta['generate']++;
                continue;
            }

            // generazione
            if( minifyCached( MIN_BASE, $relativo ) === false ) {
                fwrite( STDERR, "  NON minificato: $relativo\n" );
                $conta['fallite']++;
            } else {
                $conta['generate']++;
            }

        }

    }

    // riepilogo
    echo ( $prova ? 'da generare' : 'generate' ) . ': ' . $conta['generate']
        . ', gia\' fresche: ' . $conta['fresche']
        . ', fallite: ' . $conta['fallite'] . PHP_EOL;

    // NOTA una minificazione fallita non e' un guasto del sito ( _pages.php serve l'originale ), ma lo script lo
    // deve dire a chi lo ha chiamato
    exit( $conta['fallite'] > 0 ? 3 : 0 );
