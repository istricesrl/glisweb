<?php

    /**
     * libreria per l'utilizzo di Memcache
     *
     * Questa libreria è un wrapper per le funzioni di Memcache, che permette di utilizzare questa cache in modo coerente alle altre cache
     * supportate dal framework. In questo modo utilizzare una cache piuttosto che un'altra è abbastanza semplice una volta capita
     * la logica generale con cui sono strutturate le librerie di caching del framework.
     *
     * introduzione
     * ============
     * La cache Memcache è un tipo di cache chiave-valore abbastanza veloce (https://www.php.net/manual/it/book.memcache.php) molto utilizzata
     * nello sviluppo PHP. Il framework GlisWeb la sfrutta soprattutto per l'archiviazione di dati utilizzati frequentemente in modo da
     * velocizzare l'esperienza dell'utente.
     * 
     * Nonostante il nome, la libreria usa l'estensione Memcached di PHP ( la classe Memcached ) e non la vecchia estensione
     * Memcache; la connessione viene aperta al runlevel _src/_config/_045.cache.php e si trova in $cf['memcache']['connection'].
     * Tutte le funzioni ricevono le chiavi nude e vi aggiungono da sole il seme del sito corrente, e le scritture tengono
     * aggiornato un indice delle chiavi ( la chiave CACHE_INDEX ) che permette di svuotare la cache di un sito senza toccare
     * quella degli altri siti che condividono lo stesso server.
     * 
     * costanti
     * ========
     * Questa libreria non definisce costanti proprie, ma richiede alcune costanti che devono essere definite in fase di configurazione
     * (vedi più avanti).
     *
     * funzioni
     * ========
     * Le funzioni di questa libreria sono divise in tre gruppi, le funzioni di utilità generale, quelle per la scrittura e quelle per
     * la lettura.
     * 
     * funzioni di utilità generale
     * ----------------------------
     * Queste funzioni consentono di semplificare alcune operazioni generali necessarie per il modo in cui il framework utilizza la
     * cache Memcache.
     * 
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * memcacheUniqueKey()              | aggiunge un seme univoco alla chiave, per evitare collisioni fra siti diversi
     * memcacheAddKeyAgeSuffix()        | aggiunge il suffisso _AGE alla chiave, per memorizzare l'età della chiave
     * memcacheGetKeyAge()              | legge l'età di una chiave in cache
     * memcacheSiteSeed()               | calcola il seme delle chiavi di un sito qualsiasi del deploy
     *
     * funzioni per la scrittura dei dati
     * ----------------------------------
     * Queste funzioni riguardano specificamente le operazioni di scrittura e cancellazione dei dati in cache.
     * 
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * memcacheWrite()                  | scrive un dato in cache
     * memcacheWriteIndex()             | accumula le voci dell'indice CACHE_INDEX e le scrive una volta sola
     * memcacheAdd()                    | scrive un dato in cache solo se la chiave non c'è ( per i lock )
     * memcacheDelete()                 | cancella un dato dalla cache
     * memcacheFlush()                  | cancella tutti i dati dalla cache
     * memcacheDeleteByPrefix()         | cancella le chiavi che cominciano con un prefisso, anche fuori dall'indice
     *
     * funzioni per la lettura dei dati
     * --------------------------------
     * Queste funzioni riguardano la lettura dei dati in cache.
     * 
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * memcacheRead()                   | legge un dato dalla cache
     * 
     * funzioni per i file in cache
     * ----------------------------
     * Queste funzioni usano la cache per evitare di ripetere verifiche e letture di file.
     * 
     * funzione                         | descrizione
     * ---------------------------------|---------------------------------------------------------------
     * fileCachedExists()               | verifica se un file esiste, usando la cache
     * fileGetCachedContents()          | legge il contenuto di un file, usando la cache
     * 
     * dipendenze
     * ==========
     * Questa libreria richiede alcune costanti, definite ai runlevel _src/_config/_040.cache.php e _src/_config/_045.cache.php:
     * 
     * costante                 | spiegazione
     * -------------------------|--------------------------------------------------------------
     * MEMCACHE_UNIQUE_SEED     | un seme univoco per la chiave, che permette di evitare collisioni fra siti diversi
     * MEMCACHE_DEFAULT_TTL     | il tempo di vita di default di una chiave in cache, in secondi ( 0 per nessuna scadenza )
     * 
     * Sono richieste inoltre le seguenti funzioni:
     * 
     * funzione                         | libreria di appartenenza
     * ---------------------------------|---------------------------------------------------------------
     * logger()                         | core
     * logWrite()                       | _src/_lib/_log.utils.php
     * fileExists()                     | _src/_lib/_filesystem.tools.php
     * 
     * changelog
     * =========
     * Questa sezione riporta la storia delle modifiche più significative apportate alla libreria.
     *
     * data             | autore               | descrizione
     * -----------------|----------------------|---------------------------------------------------------------
     * 2026-09-24       | Fabio Mosti          | documentazione
     * 
     * licenza
     * =======
     * Questa libreria fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed è distribuita
     * sotto licenza Open Source. Fare riferimento alla pagina GitHub del progetto per i dettagli.
     *
     * TODO rinominare fileCachedExists() in memcacheFileExists() e fare funzione di retrocompatibilità
     * TODO rinominare fileGetCachedContents() in memcacheGetFileContents() e fare funzione di retrocompatibilità
     *
     */

    /**
     * FUNZIONI DI UTILITÀ GENERALE
     */

    /**
     * aggiunge un seme univoco alla chiave, per evitare collisioni fra siti diversi
     *
     * Questa funzione antepone alla chiave il seme MEMCACHE_UNIQUE_SEED, che identifica il sito corrente, in modo che siti
     * diversi che condividono lo stesso server Memcached non leggano e scrivano le chiavi l'uno dell'altro; se il seme compare
     * già nella chiave ( in qualsiasi posizione, non solo in testa ) la chiave non viene modificata, per cui chiamare la
     * funzione più volte sulla stessa chiave è innocuo. Tutte le funzioni di lettura e scrittura della libreria la chiamano da
     * sole: il chiamante passa sempre la chiave nuda.
     *
     * @param       string      $k      la chiave da modificare, modificata sul posto
     *
     * @return      string              la chiave con il seme
     *
     */
    function memcacheUniqueKey(&$k)
    {

        if (strpos($k, MEMCACHE_UNIQUE_SEED) === false) {
            $k = MEMCACHE_UNIQUE_SEED . $k;
        }

        return $k;
    }

    /**
     * aggiunge il suffisso _AGE alla chiave, per memorizzare l'età della chiave
     *
     * Questa funzione aggiunge il suffisso _AGE alla chiave, se non lo ha già, in modo da ottenere il nome della chiave che
     * memorizza l'età di un'altra chiave, facilmente associabile alla chiave originale.
     *
     * @param       string      $k      la chiave da modificare
     *
     * @return      string              la chiave con il suffisso _AGE
     *
     */
    function memcacheAddKeyAgeSuffix($k)
    {

        if (substr($k, -4) != '_AGE') {
            $k .= '_AGE';
        }

        return $k;
    }

    /**
     * legge l'età di una chiave in cache
     *
     * Questa funzione legge l'età di una chiave in cache, cioè il valore della chiave con lo stesso nome e il suffisso _AGE
     * ( vedi memcacheAddKeyAgeSuffix() ), che memcacheWrite() scrive insieme al dato con il timestamp della scrittura; se
     * questa non esiste restituisce false. I chiamanti ( i runlevel _310.pages.php dei moduli dei contenuti ) confrontano
     * il timestamp di aggiornamento di una pagina con questo valore, e la rigenerano se è più recente.
     *
     * Se è definita la costante MEMCACHE_REFRESH ( la definisce _src/_api/_task/_cache.rebuild.php ) la funzione
     * restituisce false, così che il refresh forzato rigeneri tutte le pagine anche quando una chiave è sfuggita al flush
     * perché mancava dall'indice CACHE_INDEX; senza questo accorgimento la pagina resterebbe quella in cache ( 2026-09-24 ).
     *
     * @param       object      $conn   la connessione a Memcached
     * @param       string      $key    la chiave di cui leggere l'età, senza il seme
     *
     * @return      mixed               il valore della chiave _AGE, oppure false se non esiste o se è in corso un refresh
     *
     */
    function memcacheGetKeyAge($conn, $key)
    {

        if (defined('MEMCACHE_REFRESH')) {
            return false;
        }

        return memcacheRead($conn, memcacheAddKeyAgeSuffix($key));
    }

    /**
     * calcola il seme delle chiavi di un sito qualsiasi del deploy
     *
     * Questa funzione ricostruisce il seme che _src/_config/_040.cache.php mette in MEMCACHE_UNIQUE_SEED, ma per un sito
     * qualunque e non solo per quello corrente: FQDN del sito ( host più dominio per lo stato indicato ) seguito dal dominio
     * del sito 1, con i punti sostituiti da trattini bassi e tutto in maiuscolo. Serve a chi deve lavorare sulle chiavi di
     * tutti i siti di un deploy, come la pulizia di deploy di _src/_api/_task/_memcache.clean.php, o a chi non ha fatto il
     * bootstrap e quindi non ha la costante. Gli alias non contano, perché il seme lo danno hosts[] e domains[].
     *
     * @param       array       $site       la configurazione del sito, cioè un elemento di $cf['sites']
     * @param       string      $status     lo stato per cui calcolare il seme ( DEV, TEST o PROD )
     * @param       string      $tail       il dominio del sito 1 per lo stesso stato
     *
     * @return      mixed                   array( 'fqdn' => ..., 'seed' => ... ), oppure false se il sito non ha un
     *                                      dominio per quello stato
     *
     */
    function memcacheSiteSeed($site, $status, $tail)
    {

        if (empty($site['domains'][$status])) {
            return false;
        }

        $fqdn = trim(
            ((! empty($site['hosts'][$status])) ? $site['hosts'][$status] . '.' : NULL) . $site['domains'][$status],
            ". \t\n\r\0\x0B"
        );

        return array(
            'fqdn' => $fqdn,
            'seed' => strtoupper(str_replace('.', '_', $fqdn . '_' . $tail . '_'))
        );
    }

    /**
     * FUNZIONI PER LA SCRITTURA DEI DATI
     */

    /**
     * scrive un dato in cache
     *
     * Questa funzione serializza il dato e lo scrive in cache con la chiave indicata ( a cui aggiunge il seme del sito ) e con
     * la compressione attiva; se la scrittura riesce scrive anche la chiave _AGE con il timestamp corrente e lo stesso TTL
     * ( vedi memcacheGetKeyAge(); la chiave _AGE non entra nell'indice ) e registra la chiave nell'indice delle chiavi del sito,
     * la chiave CACHE_INDEX, che memcacheFlush() usa per sapere cosa cancellare. La voce dell'indice non si scrive subito: la
     * accumula memcacheWriteIndex(), che scrive l'indice una volta sola a fine richiesta ( vedi lì ). Se la connessione è
     * assente o non è un oggetto la funzione logga l'errore e restituisce false senza scrivere niente.
     *
     * @param       object      $conn   la connessione a Memcached
     * @param       string      $key    la chiave con cui scrivere il dato, senza il seme
     * @param       mixed       $data   il dato da scrivere
     * @param       int         $ttl    il tempo di vita della chiave in secondi ( default MEMCACHE_DEFAULT_TTL, 0 per nessuna scadenza )
     *
     * @return      bool                true se il dato è stato scritto, false altrimenti
     *
     */
    function memcacheWrite($conn, $key, $data, $ttl = MEMCACHE_DEFAULT_TTL)
    {

        memcacheUniqueKey($key);

        if (empty($conn)) {

            logger('connessione al server assente per scrivere la chiave: ' . $key, 'memcache');

            return false;
        } elseif (! is_object($conn)) {

            logger('connessione al server assente per scrivere la chiave: ' . $key, 'memcache');

            return false;
        } else {

            $conn->setOption(Memcached::OPT_COMPRESSION, true);

            $r = $conn->set($key, serialize($data), $ttl);

            if ($r === false) {
                logger('impossibile (' . $conn->getResultCode() . ') scrivere la chiave: ' . $key, 'memcache', LOG_ERR);
            } else {
                // la chiave _AGE con il momento della scrittura, come in apcuWrite() e redisWrite(); era stata tolta il
                // 2026-03-26 insieme all'arrivo dell'indice, e memcacheGetKeyAge() restituiva sempre false ( 2026-09-24 )
                if ($conn->set(memcacheAddKeyAgeSuffix($key), serialize(time()), $ttl) === false) {
                    logger('impossibile (' . $conn->getResultCode() . ') scrivere la chiave: ' . memcacheAddKeyAgeSuffix($key), 'memcache', LOG_ERR);
                }
                // la voce dell'indice si accumula e si scrive a fine richiesta; fino al 2026-12-21 ogni scrittura rileggeva e
                // riscriveva l'indice intero, e su utensilerialughese ( 5.000 chiavi, 715 KB di indice ) la ricostruzione
                // dell'albero delle pagine passava così 42 dei suoi 46 secondi
                memcacheWriteIndex($conn, $key, $ttl);
            }

            return $r;
        }
    }

    /**
     * accumula le voci dell'indice CACHE_INDEX e le scrive una volta sola
     *
     * Chiamata con una chiave ( già completa del seme ), la funzione la mette fra le voci in attesa per quella connessione,
     * con il momento della scrittura e il TTL, e alla prima voce registra se stessa come funzione di shutdown, così l'indice
     * si scrive una volta sola alla fine della richiesta, anche se la richiesta finisce con die() o exit(). Chiamata senza
     * chiave scrive subito le voci in attesa: rilegge l'indice, ne toglie le voci delle chiavi il cui TTL è già trascorso,
     * aggiunge quelle in attesa e lo riscrive senza scadenza ( con il TTL di una chiave breve l'indice scadeva prima delle
     * chiavi che elenca, 2026-09-24 ). memcacheFlush() la chiama così prima di leggere l'indice, perché le chiavi scritte
     * nella richiesta corrente ci siano.
     *
     * Fino al 2026-12-21 l'indice si rileggeva e riscriveva intero a ogni memcacheWrite(): un costo quadratico nel numero di
     * chiavi, che su un sito con qualche migliaio di pagine rendeva la ricostruzione dell'albero più lunga di
     * CONTENTS_PAGES_LOCK_WAIT.
     *
     * TODO la lettura e la riscrittura dell'indice non sono atomiche, quindi due richieste che lo scrivono insieme possono
     * perdere una voce ( issue #605 ); scrivendolo una volta per richiesta la finestra è più stretta, ma c'è ancora.
     *
     * @param       object      $conn   la connessione a Memcached
     * @param       string      $key    la chiave da registrare nell'indice, già completa del seme ( NULL per scrivere le voci in attesa )
     * @param       int         $ttl    il tempo di vita della chiave in secondi ( 0 per nessuna scadenza )
     *
     * @return      bool                true se la voce è stata accumulata o l'indice è stato scritto ( o non c'era niente da scrivere ), false altrimenti
     *
     */
    function memcacheWriteIndex($conn, $key = NULL, $ttl = 0)
    {

        static $attesa = array();

        if (! is_object($conn)) {

            logger('connessione al server assente per scrivere l\'indice delle chiavi', 'memcache');

            return false;
        }

        $id = spl_object_hash($conn);

        if ($key !== NULL) {

            // la prima voce per questa connessione registra la scrittura a fine richiesta
            if (! isset($attesa[$id])) {
                $attesa[$id] = array('conn' => $conn, 'keys' => array());
                register_shutdown_function('memcacheWriteIndex', $conn);
            }

            $attesa[$id]['keys'][$key] = array('time' => time(), 'ttl' => $ttl);

            return true;
        }

        if (empty($attesa[$id]['keys'])) {
            return true;
        }

        $idxKey = 'CACHE_INDEX';
        $m = memcacheRead($conn, memcacheUniqueKey($idxKey));
        if (! is_array($m)) {
            $m = array();
        }

        // per non far crescere l'indice senza limiti si tolgono le voci già scadute ( 2026-09-24 )
        foreach ($m as $k => $v) {
            if (! empty($v['ttl']) && $v['time'] + $v['ttl'] < time()) {
                unset($m[$k]);
            }
        }

        $m = array_replace($m, $attesa[$id]['keys']);

        $r = $conn->set(memcacheUniqueKey($idxKey), serialize($m), 0);
        if ($r === false) {
            logger('impossibile (' . $conn->getResultCode() . ') aggiornare l\'indice con ' . count($attesa[$id]['keys']) . ' chiavi', 'memcache', LOG_ERR);
        }

        // le voci scritte non sono più in attesa; la funzione di shutdown resta registrata, e se non c'è altro non fa niente
        $attesa[$id]['keys'] = array();

        return $r;
    }

    /**
     * scrive un dato in cache solo se la chiave non c'è
     *
     * Questa funzione scrive il dato come memcacheWrite(), ma con Memcached::add(), che è atomica: se la chiave c'è già non
     * scrive niente e restituisce false. Serve per i lock ( vedi CONTENTS_PAGES_LOCK in _src/_config/_300.pages.php ): per
     * questo, come la chiave _AGE, la chiave non entra nell'indice CACHE_INDEX, e memcacheFlush() non la cancella.
     *
     * @param       object      $conn   la connessione a Memcached
     * @param       string      $key    la chiave con cui scrivere il dato, senza il seme
     * @param       mixed       $data   il dato da scrivere
     * @param       int         $ttl    il tempo di vita della chiave in secondi ( default MEMCACHE_DEFAULT_TTL )
     *
     * @return      bool                true se il dato è stato scritto, false se la chiave c'era già o se la scrittura non è riuscita
     *
     */
    function memcacheAdd($conn, $key, $data, $ttl = MEMCACHE_DEFAULT_TTL)
    {

        memcacheUniqueKey($key);

        if (empty($conn) || ! is_object($conn)) {

            logger('connessione al server assente per scrivere la chiave: ' . $key, 'memcache');

            return false;
        }

        $r = $conn->add($key, serialize($data), $ttl);

        if ($r === false && $conn->getResultCode() !== Memcached::RES_NOTSTORED) {
            logger('impossibile (' . $conn->getResultCode() . ') scrivere la chiave: ' . $key, 'memcache', LOG_ERR);
        }

        return $r;
    }

    /**
     * cancella un dato dalla cache
     *
     * Questa funzione cancella dalla cache la chiave indicata, a cui aggiunge il seme del sito; se la connessione è assente o
     * non è un oggetto logga l'errore e restituisce false. La chiave non viene tolta dall'indice CACHE_INDEX, per cui un
     * successivo memcacheFlush() proverà a cancellarla di nuovo e la conterà fra quelle già assenti.
     *
     * @param       object      $conn   la connessione a Memcached
     * @param       string      $key    la chiave da cancellare, senza il seme
     * @param       array       $err    non utilizzato
     *
     * @return      bool                true se la chiave è stata cancellata, false altrimenti ( anche se la chiave non esisteva )
     *
     */
    function memcacheDelete($conn, $key, &$err = array())
    {

        memcacheUniqueKey($key);

        if (empty($conn)) {

            logWrite('connessione al server assente per eliminare la chiave: ' . $key, 'memcache');

            return false;
        } elseif (! is_object($conn)) {

            logWrite('connessione al server assente per eliminare la chiave: ' . $key, 'memcache');

            return false;
        } else {

            return $conn->delete($key);
        }
    }

    /**
     * cancella tutti i dati dalla cache
     *
     * Questa funzione cancella dalla cache le chiavi elencate nell'indice CACHE_INDEX del sito corrente ( vedi memcacheWrite() ),
     * una per una, invece di svuotare l'intero server, e poi riscrive l'indice senza le chiavi cancellate; le chiavi già
     * assenti ( scadute o cancellate in altro modo ) non contano come errori. Con $allSites a false vengono cancellate solo le
     * chiavi che cominciano con il seme del sito corrente; il parametro però non allarga la portata, perché l'indice che si
     * legge è comunque quello del sito corrente ( per i dettagli e per la pulizia di tutti i siti del deploy si vedano i
     * commenti al file _src/_api/_task/_memcache.clean.php ).
     *
     * Le chiavi elencate in $tieni, senza il seme, non si cancellano e restano nell'indice, come per apcuFlush() e
     * diskFlush(): /task/cache.rebuild le usa per svuotare la cache tenendo l'albero delle pagine appena riscritto sopra
     * quello vecchio ( vedi $cf['cache']['rebuild']['keys'] in _src/_config/_040.cache.php ).
     *
     * La funzione restituisce false se la connessione non è valida, se MEMCACHE_UNIQUE_SEED non è definita o è vuota, se la
     * lettura dell'indice solleva un'eccezione, o se almeno una cancellazione o la riscrittura dell'indice falliscono; un
     * indice vuoto, o senza chiavi che passano il filtro, restituisce true.
     *
     * NOTA vanno bloccate le scritture per almeno un secondo dopo il flush,
     * vedi http://php.net/manual/en/memcache.flush.php
     *
     * @param       object      $conn       la connessione a Memcached
     * @param       bool        $allSites   true per non filtrare le chiavi sul seme del sito corrente ( default false )
     * @param       array       $tieni      le chiavi da non cancellare, senza il seme ( p.es. il lock CONTENTS_PAGES_LOCK )
     *
     * @return      bool                    true se tutte le chiavi sono state cancellate o erano già assenti, false altrimenti
     *
     */
    function memcacheFlush($conn, $allSites = false, $tieni = array())
    {

        // validazione connessione
        if (!is_object($conn)) {
            logWrite('connessione al server assente o non valida per il flush', 'memcache', LOG_ERR);
            return false;
        }

        // seed obbligatorio
        if (!defined('MEMCACHE_UNIQUE_SEED') || trim((string) MEMCACHE_UNIQUE_SEED) === '') {
            logWrite('MEMCACHE_UNIQUE_SEED non definito o vuoto', 'memcache');
            return false;
        }

        // le chiavi scritte in questa richiesta entrano nell'indice prima di leggerlo ( vedi memcacheWriteIndex() )
        memcacheWriteIndex($conn);

        // recupero indice chiavi
        try {
            $idxKey = 'CACHE_INDEX';
            $indexKey = memcacheUniqueKey($idxKey);
            $m = memcacheRead($conn, $indexKey);

            if (!is_array($m)) {
                $m = [];
            }

            $keys = array_keys($m);
        } catch (\Throwable $e) {
            logWrite('eccezione in memcacheRead(): ' . $e->getMessage(), 'memcache', LOG_ERR);
            return false;
        }

        if (empty($keys)) {
            logWrite('flush: nessuna chiave presente nell\'indice', 'memcache');
            return true;
        }

        // le chiavi da tenere, col seme come stanno nell'indice
        $salve = array();
        foreach ($tieni as $s) {
            $salve[] = memcacheUniqueKey($s);
        }

        $toDelete = [];
        foreach ($keys as $key) {
            if (in_array($key, $salve)) {
                continue;
            }
            if ($allSites || strpos($key, MEMCACHE_UNIQUE_SEED) === 0) {
                $toDelete[] = $key;
            }
        }

        if (empty($toDelete)) {
            logWrite('flush: nessuna chiave compatibile con il filtro selezionato', 'memcache');
            return true;
        }

        $total = count($toDelete);
        $deleted = 0;
        $notFound = 0;
        $failed = 0;

        foreach ($toDelete as $key) {
            $del = $conn->delete($key);

            if ($del === false) {
                $errCode = $conn->getResultCode();

                // Memcached::RES_NOTFOUND = 16
                if (
                    (defined('Memcached::RES_NOTFOUND') && $errCode === Memcached::RES_NOTFOUND)
                    || $errCode === 16
                ) {
                    logWrite('chiave già assente (' . $errCode . '): ' . $key, 'memcache');
                    $notFound++;
                } else {
                    logWrite('impossibile (' . $errCode . ') eliminare la chiave: ' . $key, 'memcache', LOG_ERR);
                    $failed++;
                }
            } else {
                logWrite('chiave eliminata: ' . $key, 'memcache');
                $deleted++;
            }

            // pulizia indice locale
            unset($m[$key]);
        }

        // aggiorno l'indice
        try {
            // qui assumo che memcacheWrite() gestisca correttamente la serializzazione
            memcacheWrite($conn, $indexKey, $m);
        } catch (\Throwable $e) {
            logWrite('eccezione nell\'aggiornamento dell\'indice: ' . $e->getMessage(), 'memcache', LOG_ERR);
            $failed++;
        }

        logWrite(
            'flush completato: processate ' . $total .
                ', eliminate ' . $deleted .
                ', già assenti ' . $notFound .
                ', errori reali ' . $failed,
            'memcache',
            $failed > 0 ? LOG_ERR : LOG_INFO
        );

        return ($failed === 0);
    }

    /**
     * cancella dalla cache le chiavi che cominciano con un prefisso, anche se non sono nell'indice
     *
     * Questa funzione chiede al server l'elenco di tutte le chiavi con il comando lru_crawler metadump ( Memcached 1.4.31 e
     * successivi ), tiene quelle che cominciano con uno dei prefissi indicati e le cancella una per una, sulla stessa
     * connessione. Serve per le chiavi che memcacheFlush() non vede perché non sono nell'indice CACHE_INDEX: quelle scritte
     * prima del 2026-09-24, quando l'indice scadeva con il TTL dell'ultima chiave scritta, e quelle perse per la scrittura non
     * atomica dell'indice ( issue #605 ). Il 01/10/2026 su polmasi PROD le chiavi MYSQL_ in cache erano 6.826, quelle
     * nell'indice circa 419.
     *
     * Si parla direttamente con il server, con un socket, e non con la classe Memcached, che non ha un modo affidabile di
     * elencare le chiavi ( getAllKeys() si basa su stats cachedump, che dalla 1.4.23 restituisce un elenco parziale ); per lo
     * stesso motivo la funzione non dipende da $cf né dalle costanti del framework, e si può usare anche da uno script di shell
     * che non fa il bootstrap. Le chiavi vanno quindi passate complete, con il seme ( vedi memcacheSiteSeed() ).
     *
     * Un prefisso vuoto viene scartato, perché selezionerebbe tutte le chiavi del server, anche quelle degli altri deploy.
     *
     * @param       string      $address    l'indirizzo del server
     * @param       int         $port       la porta del server
     * @param       mixed       $prefixes   il prefisso, o un array di prefissi, delle chiavi da cancellare
     * @param       array       $err        gli errori incontrati, modificato sul posto
     *
     * @return      mixed                   il numero di chiavi cancellate, oppure false se l'elenco non si è potuto leggere
     *
     */
    function memcacheDeleteByPrefix($address, $port, $prefixes, &$err = array())
    {

        $prefixes = array_filter((array) $prefixes, 'strlen');

        if (empty($prefixes)) {
            $err[] = 'nessun prefisso valido';
            return false;
        }

        $sock = @fsockopen($address, (int) $port, $errno, $errstr, 5);

        if ($sock === false) {
            $err[] = 'connessione a ' . $address . ':' . $port . ' non riuscita: ' . $errno . ' ' . $errstr;
            return false;
        }

        stream_set_timeout($sock, 60);

        // elenco delle chiavi: una riga key=<chiave codificata come URL> exp=... la=... per chiave, chiuso da END
        fwrite($sock, "lru_crawler metadump all\r\n");

        $keys = array();
        while (($line = fgets($sock)) !== false) {
            $line = rtrim($line, "\r\n");
            if ($line === 'END') {
                break;
            } elseif (strpos($line, 'key=') !== 0) {
                // BUSY se un altro crawler è in corso, ERROR o CLIENT_ERROR se il server non conosce il comando
                $err[] = 'elenco delle chiavi rifiutato: ' . $line;
                fclose($sock);
                return false;
            }
            $key = urldecode(strtok(substr($line, 4), ' '));
            foreach ($prefixes as $prefix) {
                if (strpos($key, $prefix) === 0) {
                    $keys[] = $key;
                    break;
                }
            }
        }

        if ($line !== 'END') {
            $err[] = 'elenco delle chiavi interrotto prima della fine';
            fclose($sock);
            return false;
        }

        $deleted = 0;
        foreach ($keys as $key) {
            fwrite($sock, 'delete ' . $key . "\r\n");
            $r = rtrim((string) fgets($sock), "\r\n");
            if ($r === 'DELETED') {
                $deleted++;
            } elseif ($r !== 'NOT_FOUND') {
                // una chiave già scaduta non è un errore
                $err[] = 'impossibile eliminare la chiave ' . $key . ': ' . $r;
            }
        }

        fwrite($sock, "quit\r\n");
        fclose($sock);

        return $deleted;
    }

    /**
     * FUNZIONI PER LA LETTURA DEI DATI
     */

    /**
     * legge un dato dalla cache
     *
     * Questa funzione legge dalla cache la chiave indicata, a cui aggiunge il seme del sito, e se il valore è una stringa
     * serializzata ( come quelle scritte da memcacheWrite() ) lo deserializza; gli altri valori vengono restituiti così come
     * sono. Il codice di risultato di Memcached viene scritto in $err: vale Memcached::RES_SUCCESS se la lettura è riuscita,
     * Memcached::RES_NOTFOUND se la chiave non esiste, Memcached::RES_FAILURE se la connessione non è valida.
     *
     * In caso di errore o di chiave assente la funzione restituisce false; siccome anche un false scritto in cache viene letto
     * come false, per distinguere i due casi si guarda $err ( fileCachedExists() per questo motivo scrive -1 al posto di false ).
     *
     * https://www.php.net/manual/en/memcached.getresultcode.php
     *
     * @param       object      $conn   la connessione a Memcached
     * @param       string      $key    la chiave da leggere, senza il seme
     * @param       int         $err    il codice di risultato di Memcached, modificato sul posto
     *
     * @return      mixed               il dato letto, oppure false se la chiave non esiste o in caso di errore
     *
     */
    function memcacheRead($conn, $key, &$err = array())
    {

        memcacheUniqueKey($key);

        // Connessione valida?
        if (!($conn instanceof Memcached)) {
            logger('connessione al server assente per leggere la chiave: ' . $key, 'memcache');
            $err = Memcached::RES_FAILURE;
            return false;
        }

        // Lettura
        $value = $conn->get($key);
        $code  = $conn->getResultCode();
        $err   = $code;

        if ($code !== Memcached::RES_SUCCESS) {
            // RES_NOTFOUND, RES_TIMEOUT, ecc.
            logger('impossibile (' . $code . ') leggere la chiave: ' . $key, 'memcache');
            return false;
        }

        // Se è stringa "probabilmente serializzata", prova a deserializzare una sola volta
        if (is_string($value) && $value !== '' && preg_match('/^(?:a|O|s|i|d|b|N|C):/', $value)) {
            $un = @unserialize($value);
            if ($un !== false || $value === 'b:0;' || $value === 'N;') {
                return $un;
            }
        }

        // Valore grezzo (stringa non serializzata, numeri, array già nativo se usi igbinary, bool, ecc.)
        logger('lettura effettuata, chiave: ' . $key, 'memcache');
        return $value;
    }

    /**
     * FUNZIONI PER I FILE IN CACHE
     */

    /**
     * verifica se un file esiste, usando la cache
     *
     * Questa funzione verifica se un file esiste con fileExists() e memorizza il risultato in cache, con la chiave
     * FILE_CACHED_EXISTS_ seguita dall'hash md5 del percorso, in modo da non ripetere la verifica a ogni richiesta; serve
     * soprattutto per i file remoti, per cui fileExists() fa una chiamata HTTP, e per le versioni minificate di CSS e JS che
     * _src/_api/_pages.php cerca a ogni pagina. Se la connessione è vuota la verifica viene fatta direttamente, senza cache.
     * Il risultato negativo viene memorizzato come -1 e restituito come false.
     *
     * TODO questa funzione andrebbe resa generalista e salvata in una libreria tipo cache utils in modo da usare
     * fra le varie cache possiili quella attiva
     *
     * @param       object      $m      la connessione a Memcached, o un valore vuoto per non usare la cache
     * @param       string      $f      il percorso o l'URL del file
     * @param       int         $t      il tempo di vita del risultato in cache in secondi ( default MEMCACHE_DEFAULT_TTL )
     * @param       int         $err    il codice di risultato della lettura dalla cache, modificato sul posto
     *
     * @return      bool                true se il file esiste, false altrimenti
     *
     */
    function fileCachedExists($m, $f, $t = MEMCACHE_DEFAULT_TTL, &$err = array())
    {

        if (! empty($m)) {

            if (empty($err)) {
                $err = Memcached::RES_FAILURE;
            }

            $k = 'FILE_CACHED_EXISTS_' . md5($f);

            $r = memcacheRead($m, $k, $err);

            if ($r === false) {
                $r = fileExists($f);
                if ($r === false) {
                    // il sentinella -1 distingue "il file non esiste" da un miss di
                    // memcache, che memcacheRead segnala anch'esso con false. Va scritto
                    // in cache ma NON restituito: -1 e' truthy, e restituirlo faceva
                    // credere al chiamante che il file esistesse. Effetto pratico: la
                    // prima richiesta dopo ogni flush emetteva URL .min.js e .min.css di
                    // file inesistenti, con script 404 in pagina (fix 2026-08-30)
                    memcacheWrite($m, $k, -1, $t);
                } else {
                    memcacheWrite($m, $k, $r, $t);
                }
            } elseif ($r === -1) {
                $r = false;
            }
        } else {

            $r = fileExists($f);
        }

        return $r;
    }

    /**
     * legge il contenuto di un file, usando la cache
     *
     * Questa funzione legge il contenuto di un file con file_get_contents() e lo memorizza in cache, con la chiave data
     * dall'hash md5 del percorso, in modo che le letture successive vengano servite dalla cache; se la connessione è vuota il
     * file viene letto direttamente. Un contenuto vuoto non viene considerato un dato valido, quindi un file vuoto viene riletto
     * ogni volta; se il file non esiste file_get_contents() restituisce false con un warning, e il false viene scritto in cache.
     *
     * TODO questa funzione andrebbe resa generalista e salvata in una libreria tipo cache utils in modo da usare
     * fra le varie cache possiili quella attiva
     *
     * @param       object      $m      la connessione a Memcached, o un valore vuoto per non usare la cache
     * @param       string      $f      il percorso o l'URL del file
     * @param       int         $t      il tempo di vita del contenuto in cache in secondi ( default MEMCACHE_DEFAULT_TTL )
     * @param       int         $err    il codice di risultato della lettura dalla cache, modificato sul posto
     *
     * @return      mixed               il contenuto del file, oppure false se non è leggibile
     *
     */
    function fileGetCachedContents($m, $f, $t = MEMCACHE_DEFAULT_TTL, &$err = array())
    {

        if (! empty($m)) {

            if (empty($err)) {
                $err = Memcached::RES_FAILURE;
            }

            $k = md5($f);

            $r = memcacheRead($m, $k, $err);

            if (empty($r) || $r === false) {
                $r = file_get_contents($f);
                memcacheWrite($m, $k, $r, $t);
            }
        } else {

            $r = file_get_contents($f);
        }

        return $r;
    }
