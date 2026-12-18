<?php

    /**
     * libreria per la minificazione di CSS e JavaScript
     *
     * Questa libreria contiene le funzioni che producono e ritrovano le copie minificate dei fogli di stile e degli
     * script del sito, usando matthiasmullie/minify ( Composer ).
     *
     * introduzione
     * ============
     * Le copie minificate non si scrivono mai accanto all'originale ma sotto var/cache/min/, allo stesso percorso
     * relativo: la document root resta pulita, i file standard _* non si toccano ( sono hard link condivisi fra le
     * linee del framework ) e svuotare la cache vuol dire cancellare una cartella sola. Un file si rigenera quando
     * l'originale è più recente della copia ( filemtime ), quindi non c'è un TTL da gestire.
     *
     * Le regole di cosa si minifica e cosa no stanno qui, nella funzione minifyCached(), e valgono sia per la
     * generazione al volo in _src/_api/_pages.php sia per quella in anticipo di _src/_sh/_files.minimize.sh:
     *
     * - si minificano solo i file .css e .js che esistono su disco;
     * - i file che hanno già .min. nel nome si lasciano come sono;
     * - una query in coda al percorso ( ?v=… ) si toglie per trovare il file e si rimette sul percorso restituito.
     *
     * Nei CSS la libreria riscrive i percorsi relativi degli url( … ) rispetto alla nuova posizione, così font e
     * immagini continuano a funzionare dalla copia in var/cache/min/; le immagini piccole vengono incorporate come
     * data URI, come fa di default matthiasmullie/minify.
     *
     * costanti
     * ========
     * Questa libreria non definisce costanti.
     *
     * funzioni
     * ========
     * Le funzioni di questa libreria sono divise in gruppi in base al lavoro che svolgono.
     *
     * funzioni di minificazione
     * -------------------------
     * Le funzioni in questo gruppo producono e ritrovano le copie minificate.
     *
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * minifyFile()                     | scrive la copia minificata di un file CSS o JS
     * minifyCached()                   | restituisce il percorso della copia minificata, generandola se serve
     *
     * dipendenze
     * ==========
     * Questa libreria non dipende da altre funzioni del framework; richiede matthiasmullie/minify ( Composer ).
     *
     * changelog
     * =========
     * Questa sezione riporta la storia delle modifiche più significative apportate alla libreria.
     *
     * data             | autore               | descrizione
     * -----------------|----------------------|---------------------------------------------------------------
     * 2026-12-02       | Fabio Mosti          | prima versione, al posto della ricerca dei .min. accanto agli originali
     *
     * licenza
     * =======
     * Questa libreria fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed è distribuita
     * sotto licenza Open Source. Fare riferimento alla pagina GitHub del progetto per i dettagli.
     *
     */

    /**
     * scrive la copia minificata di un file CSS o JS
     *
     * Il tipo si riconosce dall'estensione dell'origine. La copia si scrive prima in un file temporaneo nella stessa
     * cartella della destinazione e poi si rinomina, così una richiesta concorrente non legge mai un file a metà.
     * Le cartelle mancanti della destinazione vengono create.
     *
     * @param   string      $origine        il percorso assoluto del file da minificare
     * @param   string      $destinazione   il percorso assoluto della copia minificata
     *
     * @return  boolean                     true se la copia è stata scritta, false altrimenti
     *
     */
    function minifyFile( $origine, $destinazione ) {

        // la libreria deve essere installata
        if( ! class_exists( '\MatthiasMullie\Minify\CSS' ) ) {
            return false;
        }

        // l'origine deve esistere
        if( ! is_file( $origine ) || ! is_readable( $origine ) ) {
            return false;
        }

        // scelta del minificatore in base all'estensione
        switch( strtolower( pathinfo( $origine, PATHINFO_EXTENSION ) ) ) {
            case 'css':
                $minificatore = new \MatthiasMullie\Minify\CSS( $origine );
            break;
            case 'js':
                $minificatore = new \MatthiasMullie\Minify\JS( $origine );
            break;
            default:
                return false;
            break;
        }

        // creazione della cartella di destinazione
        $cartella = dirname( $destinazione );
        if( ! is_dir( $cartella ) && ! @mkdir( $cartella, 0775, true ) && ! is_dir( $cartella ) ) {
            return false;
        }

        // temporaneo nella stessa cartella della destinazione
        $temporaneo = $destinazione . '.' . getmypid() . '.tmp';

        // minificazione, con i percorsi degli url( … ) riscritti rispetto alla cartella della destinazione
        // NOTA minify() con un percorso scrive il file da sé: gli si passa il temporaneo, mai la destinazione,
        // altrimenti la copia comparirebbe a metà e resterebbe anche quando sotto la si rifiuta
        try {
            $minificato = $minificatore->minify( $temporaneo );
        } catch( \Exception $e ) {
            @unlink( $temporaneo );
            return false;
        }

        // NOTA un risultato vuoto non è un errore: un file di soli spazi o commenti si minifica nel niente, e gli
        // errori veri la libreria li segnala con un'eccezione

        // il temporaneo deve essere stato scritto
        if( ! is_file( $temporaneo ) ) {
            return false;
        }

        // rename sopra la copia precedente
        if( ! @rename( $temporaneo, $destinazione ) ) {
            @unlink( $temporaneo );
            return false;
        }

        // copia scritta
        return true;

    }

    /**
     * restituisce il percorso della copia minificata, generandola se serve
     *
     * Riceve il percorso di una risorsa relativo a $base, come lo scrivono le configurazioni dei template, e
     * restituisce quello da servire:
     *
     * - il percorso invariato, se la risorsa non è da minificare ( non è .css o .js, ha già .min. nel nome, o non
     *   esiste su disco );
     * - il percorso della copia in $cache, se la copia c'è ed è più recente dell'originale o se è stata appena
     *   generata;
     * - false, se la generazione è fallita: chi chiama serve l'originale e scrive nel log.
     *
     * Il percorso restituito per la copia comincia con $cache, ed è relativo a $base come l'originale.
     *
     * @param   string      $base       la cartella a cui sono relativi i percorsi, con la barra finale ( DIR_BASE )
     * @param   string      $file       il percorso della risorsa relativo a $base, eventualmente con una query
     * @param   string      $cache      la cartella delle copie relativa a $base, con la barra finale
     *
     * @return  string|boolean          il percorso da servire, oppure false se la generazione è fallita
     *
     */
    function minifyCached( $base, $file, $cache = 'var/cache/min/' ) {

        // separazione della query
        $parti = explode( '?', $file, 2 );
        $percorso = $parti[0];
        $query = ( isset( $parti[1] ) ) ? '?' . $parti[1] : '';

        // solo CSS e JS
        if( ! preg_match( '/\.(css|js)$/i', $percorso ) ) {
            return $file;
        }

        // i file già minificati si lasciano come sono
        if( strpos( basename( $percorso ), '.min.' ) !== false ) {
            return $file;
        }

        // l'origine deve esistere
        $origine = $base . $percorso;
        if( ! is_file( $origine ) ) {
            return $file;
        }

        // percorso della copia
        $copia = $cache . ltrim( $percorso, '/' );

        // copia presente e più recente dell'originale
        if( is_file( $base . $copia ) && filemtime( $base . $copia ) >= filemtime( $origine ) ) {
            return $copia . $query;
        }

        // generazione della copia
        if( minifyFile( $origine, $base . $copia ) ) {
            return $copia . $query;
        }

        // generazione fallita
        return false;

    }
