<?php

    /**
     * file di base del framework
     *
     * questo file costituisce la struttura portante del framework GlisWeb
     * 
     * introduzione
     * ============
     * La struttura di questo file è lineare, ma complessa; per orientarsi al suo interno conviene tenere presente a grandi
     * linee la sequenza delle operazioni che vengono svolte qui, e che sono:
     *
     * -# dichiarazione delle funzioni di base
     * -# dichiarazione delle costanti di base
     * -# inizializzazione dei log latest
     * -# inizializzazione dell'array di configurazione principale
     * -# inizializzazione dell'array dei tempi di esecuzione
     * -# verifica dei requisiti dell'ambiente
     * -# inizializzazione dell'array di configurazione per il template manager
     * -# inclusione del firewall applicativo
     * -# inizializzazione del generatore di numeri casuali
     * -# avvio dell'output buffering
     * -# lettura dei file di configurazione Json/Yaml
     * -# individuazione dei moduli attivi
     * -# inclusione dei file di libreria
     * -# inclusione dei file di libreria esterni
     * -# inclusione dei file dei runlevel
     * 
     * Nei prossimi paragrafi vedremo a grandi linee la struttura del framework e il modo in cui è organizzata la sua
     * esecuzione. Più avanti, all'inizio di ogni sezione del file, troverete una trattazione più approfondita di ciò che
     * viene fatto in quella specifica sezione.
     *
     * personalizzazione del framework
     * ===============================
     * La prima cosa importante da comprendere quando ci si approccia al framework GlisWeb è la sua logica di customizzazione;
     * essa infatti è parte integrante dell'architettura del framework, che nasce per poter essere completamente customizzato
     * nella maniere più facile possibile. Osservando le cartelle del framework, noterete che alcune iniziano con underscore;
     * questo indica che si tratta di cartelle standard, il cui contenuto e la cui struttura non devono essere modificate.
     * 
     * Per customizzare un qualsiasi file del framework sarà sufficiente crearne un'altra versione priva degli underscore nel
     * percorso; ad esempio se volete customizzare il comportamento di un file che si chiama, poniamo, _src/_esempio.php non
     * dovrete fare altro che creare nella document root del sito un file chiamato src/esempio.php e questo verrà eseguito di
     * seguito alla sua controparte standard.
     * 
     * Se volete che il file custom venga eseguito in alternativa a quello standard, dovete apporre l'estensione aggiuntiva
     * .alt.php al nome del file (quindi ad esempio src/esempio.alt.php verrà eseguito IN SOSTITUZIONE DI e non DI SEGUITO A
     * _src/_esempio.php). Questo comportamento è quello di default per alcuni tipi di file, come le librerie, che contenendo
     * dichiarazioni di funzioni potrebbero causare conflitti se venissero eseguiti insieme alla controparte custom. Se volete
     * cambiare questo comportamento è sufficiente utilizzare l'estensione .add.php (ad esempio src/lib/esempio.add.php verrà
     * eseguito DI SEGUITO A e non IN SOSTITUZIONE DI _src/_lib/_esempio.php).
     * 
     * sequenza di esecuzione del framework
     * ====================================
     * Il framework GlisWeb è strutturato in una griglia formata dall'intersezione di due suddivisioni, una verticale (i moduli)
     * e una orizzontale (i runlevel); i primi rappresentano gruppi indipendenti di funzionalità e caratteristiche che possono
     * essere attivati alla bisogna, i secondi rappresentano i passi di esecuzione del framework; l'ordine in cui il codice viene
     * eseguito è progressivo in questa griglia partendo dal livello più basso del modulo base, per finire al livello più alto
     * dell'ultimo modulo. Ogni livello viene eseguito per ogni modulo attivo prima di passare al successivo, e la controparte
     * custom di ogni blocco di codice viene eseguita subito dopo alla versione standard in modo da poterne aggiustare il
     * comportamento.
     * 
     * Prima di questa esecuzione a griglia vengono inclusi i file di libreria con una logica di customizzazione
     * leggermente diversa (vedi sotto). Infine l'esecuzione passa al file che ha incluso il framework, e questo segna la
     * transizione dal framework space allo user space. Nel caso lo user space usi un motore di rendering come Twig per produrre
     * l'output finale, l'invocazione di questo motore segna un ulteriore passaggio dallo user space all'output space.
     * 
     * Il seguente schema riassume il funzionamento interno del file _src/_config.php evidenziando i loop di inclusione delle
     * librerie e dei runlevel:
     * 
     *                           ============================ per ogni singola libreria ======================================
     *  +------------------+     +-------------------+     +-----------------+     +------------------+     +----------------+
     *  | _src/_config.php | --> | lib standard base | --> | lib custom base | --> | lib standard mod | --> | lib custom mod |
     *  +------------------+     +-------------------+     +-----------------+     +------------------+     +----------------+
     *                                                                                                               |
     *  +------------------------------------------------------------------------------------------------------------+
     *  |
     *  |    =========================================== per ogni singolo runlevel =================================
     *  |    +-------------------+     +----------------------+     +------------------+     +---------------------+
     *  +--> | runlevel std base | --> | runlevel custom base | --> | runlevel std mod | --> | runlevel custom mod |
     *       +-------------------+     +----------------------+     +------------------+     +---------------------+
     *                                                                                                  |
     *                                                                                                  v
     *                                                                                         +------------------+
     *                                                                                         | _src/_config.php |
     *                                                                                         +------------------+
     * 
     * Per comprendere meglio il funzionamento di questo file si consiglia di leggerne il codice con questo schema a portata
     * di mano.
     * 
     * il file .htaccess e la gestione delle chiamate HTTP
     * ---------------------------------------------------
     * Le chiamate alla cartella dove è installato il framework vengono smistate tramite il file .htaccess in diversi modi; il
     * più semplice è l'accesso diretto a un file nel caso che questo esista. Ad esempio se è presente il file prova.html nella
     * document root sarà possibile utilizzare un URL del tipo:
     * 
     * /prova.html
     * 
     * per raggiungerlo; in questo caso dato che il file esiste il famework vi darà accesso diretto ad esso.
     * 
     * In secondo luogo la chiamata può essere indirizzata a una delle API del framework. Infine, la chiamata può essere rifiutata
     * per diverse ragioni. Un esame del file .htaccess chiarirà immediatamente questi aspetti, molto più di qualsiasi spiegazione.
     * Ad esempio chiamare il seguente URL:
     * 
     * /esempio/prova.html
     * 
     * se il file /esempio/prova.html non esiste vi rimanderà a _src/_api/_pages.php?__rw__=esempio/prova&__lg__=html. La lettura
     * del file .htaccess chiarirà ulteriormente questo punto. Il meccanismo è riassunto da questo schema:
     *
     *  +-----------+      +-----------+      +-----+                  +------------------+
     *  | richiesta | ---> | .htaccess | ---> |     | -- (include) --> | _src/_config.php | <--> (librerie, runlevels, ecc.)
     *  +-----------+      +-----------+      |  A  |                  +------------------+
     *                                        |  P  |                            |
     *         +--------+      +-------+      |  I  | <--------------------------+
     *         | output | <--- | macro | <--- |     |
     *         +--------+      +-------+      +-----+
     *                            ^ |           ^ |
     *                            | v           | v
     *                   +---------------------------------+
     *                   | template o factory di rendering |
     *                   +---------------------------------+
     * 
     * TODO documentare relativamente al file .htaccess anche il file _etc/_robots/_robots.txt e in generale il ruolo del file robots.txt
     * 
     * TODO documentare la parte dopo il _config.php (API, macro di pagina, inclusione template, rendering, output)
     * 
     * organizzazione del filesystem del framework
     * ===========================================
     * Come si è detto, Il framework presenta due tipi di file e cartelle, facilmente distinguibili per la presenza (oppure l'assenza)
     * del carattere underscore iniziale nel nome. Le cartelle che iniziano per underscore sono anche chiamate cartelle «standard»
     * del framework e non dovrebbero essere modificate per nessun motivo.
     *
     * L'organizzazione delle cartelle del framework ubbidisce a una logica piuttosto ferrea, che consente di trovare a colpo sicuro
     * ciò che si sta cercando una volta che la si è compresa a pieno. L'argomento più in dettaglio è affrontato nella documentazione
     * e nei commenti ai vari file; qui si dà una veloce panoramica finalizzata a rendere più agevole la lettura dei paragrafi sevuenti.
     *
     * le cartelle standard
     * --------------------
     * Le cartelle standard rappresentano la struttura del framework e vengono sovrascritte dagli aggiornamenti. Per ulteriori dettagli
     * sul contenuto e sul ruolo di ogni cartella si veda il file _usr/_docs/_cartelle.dox.
     *
     * le cartelle custom
     * ------------------
     * Le cartelle custom rappresentano lo spazio in cui gli sviluppatori che utilizzano il framework per creare le proprie applicazioni
     * possono scrivere codice che non viene sovrascritto dagli aggiornamenti.
     *
     * moduli del framework
     * ====================
     * I moduli sono parti di codice opzionali che possono essere aggiunti al framework per incrementarne
     * le funzionalità. Il framework standard comprende tutti i moduli, ma vengono considerati attivi
     * solo quelli che hanno una corrispondente sottocartella nella cartella mods/.
     *
     */

    // debug
    // die( 'CONFIG INIT' );
    // die( print_r( $_REQUEST, true ) );
    // die( $_SERVER['REDIRECT_URL'] );
    // die( $_SERVER['$_SERVER['REQUEST_URI']'] );

    /**
     * dichiarazione delle funzioni di base
     * ====================================
     * Alcune funzioni sono necessarie al caricamento e all'avvio del framework; devono pertanto essere dichiarate subito
     * per poter proseguire con l'esecuzione.
     * 
     */

    /**
     * restiuisce la versione custum di un path standard
     * 
     * Questa funzione prende in input una stringa e la restituisce in versione custom (senza underscore); per
     * evitare di rimuovere involontariamente eventuali underscore presenti nel path per la document root (ad
     * esempio se la document root si trova in una cartella tipo /var/www/public_html/ che verrebbe erroneamente
     * riscritta in /var/www/publichtml/ rendendo di fatto irraggiungibile il framework) la funzione sostituisce
     * temporaneamente $_SERVER['DOCUMENT_ROOT'] con il carattere § per poi ripristinarla dopo aver sostituito
     * underscore con stringa vuota.
     * 
     * @param   string    $p        contiene il percorso da riscrivere
     * @param   string    $s        contiene il carattere da usare per indicare i percorsi custom (default stringa vuota)
     * 
     * @return  string              il percorso riscritto, ad es. da _prova/_test/ a prova/test/
     * 
     */
    function path2custom( $p, $s = '' ) {
        $p = str_replace( $_SERVER['DOCUMENT_ROOT'], '§', $p );
        $p = str_replace(  '_', $s, $p );
        $p = str_replace( '§', $_SERVER['DOCUMENT_ROOT'], $p );
        return $p;
    }

    /**
     * restituisce un path standard con gli underscore sostituiti da {,_}
     * 
     * Questa funzione crea una versione di un path standard che può essere data in pasto alla funzione glob()
     * per trovare sia la versione custom che la versione standard dei file. Questo viene fatto sostituendo
     * l'underscore con la formulazione {,_} che nel linguaggio di glob() significa "presente o no l'underscore".
     * 
     * @param   string  $p          il path da elaborare
     * 
     * @return  string              il path elaborato
     * 
     */
    function glob2custom( $p ) {
        return path2custom( $p, '{,_}' );
    }

    /**
     * restituisce il contenuto di una cartella al netto delle directory punto
     * 
     * Questa funzione utilizza scandir() per leggere il contenuto di una cartella e array_diff() per
     * rimuovere le cartelle punto (ossia '..' e '.') dall'elenco.
     * 
     * @param   string  $p          il percorso della cartella di cui si vuole il contenuto
     * 
     * @return  array               un array contenente gli elementi contenuti nella cartella specificata
     * 
     */
    function scandir2array( $p ) {
        return array_values( array_diff( scandir( $p ), array( '..', '.' ) ) );
    }

    /**
     * questa funzione restituisce un array censurando con asterischi i valori potenzialmente sensibili
     * 
     * Questa funzione attraversa ricorsivamente un array associativo e rimpiazza con '***' i valori delle
     * chiavi che corrispondono a un elenco di parole potenzialmente sensibili; in questo modo non si rischia
     * anche involontariamente di esporre dati sensibili sul web.
     * 
     * @param   array   &$a         l'array da censurare
     * 
     * @return  array               l'array censurato
     * 
     */
    function array2censored( &$a ) {
        array_walk_recursive(
            $a,
            function( &$v, $k ) {
                if( in_array( $k, array( 'password', 'private', 'key', 'secret', 'sa', 'sb', 'sc', 'token' ), true ) ) {
                    $v = '***';
                }
            }
        );
        return $a;
    }

    /**
     * maschera password, secret e token prima di scriverli nel log
     * 
     * Questa funzione restituisce una copia dei dati in cui i valori delle chiavi che contengono credenziali sono
     * sostituiti da ***, e tutto il resto è lasciato com'è: serve ai log che devono riportare richieste e risposte
     * intere ( access, rest ) senza lasciarci password e token in chiaro. Sta qui e non in _rest.tools.php perché il
     * log access viene scritto prima che le librerie siano caricate; restMaskSecrets() la richiama.
     * 
     * Una chiave contiene credenziali se nel nome ( senza distinzione fra maiuscole e minuscole, e dopo urldecode() )
     * compare pass, pasw, pwd, secret, apikey o api_key, oppure se finisce per token, o se è pw o tk o finisce per _pw
     * o _tk: quindi password, client_secret, access_token, refreshToken, login[password], certificato_pw e tk sì,
     * token_type, expires_in e __tk_ok__ no.
     * 
     * La stessa regola la applica restMaskSecrets() in _src/_lib/_rest.tools.php al log rest: le due funzioni vanno
     * tenute allineate ( la libreria non chiama questa perché è di tipo tools e deve stare in piedi da sola ).
     * 
     * I dati possono essere:
     * 
     * tipo                         | trattamento
     * -----------------------------|--------------------------------------------------------------
     * array                        | le chiavi vengono controllate ricorsivamente
     * stringa                      | vengono riconosciute le coppie chiave/valore in JSON ( "chiave": valore ), in
     *                              | query string o corpo urlencoded ( chiave=valore ) e in XML ( <chiave>valore</chiave> )
     * qualsiasi altro valore       | restituito com'è
     * 
     * Un valore vuoto resta vuoto, perché nel debug sapere che una credenziale non è stata inviata è utile quanto
     * saperne il valore.
     * 
     * @param       mixed       $data           i dati da mascherare
     * 
     * @return      mixed                       i dati con i valori delle credenziali sostituiti da ***
     * 
     */
    function logMaskSecrets( $data ) {

        // riconoscimento delle chiavi che contengono credenziali
        $secret = function( $k ) {
            $k = strtolower( urldecode( $k ) );
            return preg_match( '/pass|pasw|pwd|secret|api_?key|token\]?$|(^|[_\[])(pw|tk)\]?$/', $k ) === 1;
        };

        // array
        if( is_array( $data ) ) {
            foreach( $data as $k => $v ) {
                if( $secret( $k ) && ! is_array( $v ) && $v !== '' && $v !== NULL ) {
                    $data[ $k ] = '***';
                } else {
                    $data[ $k ] = logMaskSecrets( $v );
                }
            }
            return $data;
        }

        // altri valori che non sono stringhe
        if( ! is_string( $data ) ) {
            return $data;
        }

        // JSON: "chiave": "valore" oppure "chiave": valore non stringa
        $data = preg_replace_callback( '/("([^"\\\\]*)"\s*:\s*)("(?:[^"\\\\]|\\\\.)*"|[^\s,}\]"]+)/', function( $m ) use ( $secret ) {
            return ( $secret( $m[2] ) && $m[3] !== '""' && $m[3] !== 'null' ) ? $m[1] . '"***"' : $m[0];
        }, $data );

        // query string e corpo urlencoded: chiave=valore
        $data = preg_replace_callback( '/(^|[?&])([^=&?\s]+)=([^&\s]*)/', function( $m ) use ( $secret ) {
            return ( $secret( $m[2] ) && $m[3] !== '' ) ? $m[1] . $m[2] . '=***' : $m[0];
        }, $data );

        // XML: <chiave>valore</chiave>
        $data = preg_replace_callback( '/<([A-Za-z_][\w.:-]*)(\s[^>]*)?>([^<]+)<\/\1>/', function( $m ) use ( $secret ) {
            return ( $secret( $m[1] ) ) ? '<' . $m[1] . $m[2] . '>***</' . $m[1] . '>' : $m[0];
        }, $data );

        return $data;

    }

    /**
     * questa funzione verifica che un hash non sia presente nell'elenco delle password banali
     * 
     * Questa funzione viene utilizzata per verificare se una password è presente nell'elenco delle password banali.
     * 
     * @param   string  $p          l'hash della password da verificare, in formato password_hash() o MD5
     * 
     * @return  bool                true se la password è banale, false altrimenti
     * 
     */
    function bruteForceHash( $p ) {
        $pwds = file( FILE_COMMON_PASSWORDS, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
        foreach( $pwds as $h ) {
            if( passwordVerify( $h, $p ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * questa funzione restituisce true se tutti i caratteri presenti in un array sono presenti in una stringa data
     * 
     * Questa funzione cerca in una stringa un elenco di caratteri dati e restituisce true se li trova tutti, false
     * altrimenti; è stata scritta per il WAF (_src/_inc/_macro/_security.php).
     * 
     * @param   string  $s          la stringa in cui cercare i caratteri
     * @param   array   $a          l'array dei caratteri da cercare
     * 
     * @return  bool                true se tutti i caratteri sono stati trovati, false altrimenti
     * 
     */
    function findChars( $s, $a ) {
        $matches = 0;
        foreach( $a as $c ) {
            if( stripos( $s, $c ) !== false ) {
                $matches++;
            }
        }
        return ( $matches == count( $a ) ) ? true : false;
    }

    /**
     * questa funzione limita il numero di richieste che uno stesso IP puo' fare su un canale in una finestra di tempo
     *
     * E' il limitatore di frequenza del firewall applicativo (_src/_inc/_macro/_security.php), da chiamare dagli
     * endpoint che costano qualcosa a ogni richiesta — un servizio esterno a consumo, un'elaborazione pesante — e che
     * sono raggiungibili senza autenticazione. A differenza delle parole proibite NON mette l'IP fra gli host banditi:
     * rifiuta le richieste in eccesso finche' la finestra non si libera, perche' dietro lo stesso IP puo' esserci un
     * intero ufficio e un utente vero non deve restare fuori per sempre.
     *
     * Ogni canale ha un registro per IP sotto DIR_VAR_SPOOL_SECURITY, nella cartella limiti/<canale>, con il timestamp
     * di una richiesta accettata per riga; il file e' tenuto sotto lock, quindi regge le richieste concorrenti. Il
     * superamento del limite viene annotato nel registro degli attacchi dell'IP, lo stesso in cui scrive il firewall.
     * Se il registro non e' scrivibile la richiesta passa: il limitatore e' una protezione dei costi, e non deve mai
     * diventare il motivo per cui un servizio smette di funzionare.
     *
     * @param   string  $c          il nome del canale (lettere, cifre, punto, trattino e underscore)
     * @param   int     $n          il numero massimo di richieste accettate nella finestra
     * @param   int     $t          la durata della finestra in secondi
     * @param   int     $p          quante richieste vale questa (default 1); il firewall lo usa per sommare i punti
     *
     * @return  bool                true se la richiesta rientra nel limite, false altrimenti
     *
     */
    function rateLimitCheck( $c, $n, $t, $p = 1 ) {

        // sorgente della richiesta
        $ip = ( isset( $_SERVER['REMOTE_ADDR'] ) ) ? $_SERVER['REMOTE_ADDR'] : 'cli';
        $f  = preg_replace( '/[^a-zA-Z0-9\.\-_]/', '_', $ip ) . '.log';

        // registro del canale per l'IP
        $d = DIR_VAR_SPOOL_SECURITY . 'limiti/' . preg_replace( '/[^a-zA-Z0-9\.\-_]/', '', $c ) . '/';
        if( ! checkPath( $d ) ) {
            return true;
        }

        // apertura e lock del registro
        $h = @fopen( $d . $f, 'c+' );
        if( $h === false || ! flock( $h, LOCK_EX ) ) {
            return true;
        }

        // richieste ancora dentro la finestra
        $adesso = time();
        $richieste = array();
        while( ( $r = fgets( $h ) ) !== false ) {
            $r = (int) trim( $r );
            if( $r > $adesso - $t ) {
                $richieste[] = $r;
            }
        }

        // verifica del limite
        $ok = ( count( $richieste ) + $p <= $n );
        if( $ok ) {
            $richieste = array_merge( $richieste, array_fill( 0, $p, $adesso ) );
        }

        // riscrittura del registro, senza le richieste uscite dalla finestra
        ftruncate( $h, 0 );
        rewind( $h );
        fwrite( $h, implode( PHP_EOL, $richieste ) . PHP_EOL );
        flock( $h, LOCK_UN );
        fclose( $h );

        // annotazione del superamento nel registro degli attacchi
        if( ! $ok ) {
            @file_put_contents(
                DIR_VAR_SPOOL_SECURITY . $f,
                date( 'Y-m-d H:i:s' ) . ' superato il limite di ' . $n . ' richieste in ' . $t . ' secondi sul canale ' . $c . PHP_EOL .
                'sorgente: ' . $ip . PHP_EOL .
                'url: ' . ( ( isset( $_SERVER['HTTP_HOST'] ) ) ? $_SERVER['HTTP_HOST'] : '' ) . ( ( isset( $_SERVER['REQUEST_URI'] ) ) ? $_SERVER['REQUEST_URI'] : '' ) . PHP_EOL . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
        }

        return $ok;

    }

    /**
     * questa funzione legge le regole del firewall applicativo
     *
     * Legge prima il vecchio elenco FILE_BANNED_WORDS, poi FILE_FIREWALL_RULES e FILE_FIREWALL_RULES_CUSTOM; una regola
     * con la stessa zona, lo stesso tipo e lo stesso valore di una letta prima la sostituisce. Il formato delle regole
     * è descritto in _src/_inc/_macro/_security.php.
     *
     * @return  array               le regole, ognuna con stato, zona, tipo, peso e valore
     *
     */
    function securityRules() {

        // regole lette
        $r = array();

        // righe dei tre file, saltando vuote e commenti
        foreach( array( FILE_BANNED_WORDS, FILE_FIREWALL_RULES, FILE_FIREWALL_RULES_CUSTOM ) as $f ) {
            foreach( ( file_exists( $f ) ) ? file( $f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) : array() as $row ) {
                $row = trim( $row );
                if( ! strlen( $row ) || substr( $row, 0, 1 ) == '#' ) {
                    continue;
                } elseif( $f != FILE_BANNED_WORDS ) {
                    $rows = array( preg_split( '/\s+/', $row, 5 ) );
                } elseif( preg_match( '/^[A-Za-z0-9_]+$/', $row ) ) {
                    // una parola semplice pesa da sola nel percorso, poco come parola intera nella querystring
                    $rows = array( array( 'on', 'path', 'str', 10, $row ), array( 'on', 'query', 'word', 2, $row ) );
                } else {
                    $rows = array( array( 'on', 'uri', 'str', 10, urldecode( $row ) ), array( 'on', 'valore', 'eq', 10, $row ) );
                }
                foreach( $rows as $x ) {
                    if( count( $x ) == 5 && in_array( $x[0], array( 'on', 'obs', 'off' ) ) ) {
                        $r[ $x[1] . ' ' . $x[2] . ' ' . strtolower( $x[4] ) ] = array( 'stato' => $x[0], 'zona' => $x[1], 'tipo' => $x[2], 'peso' => (int) $x[3], 'valore' => $x[4] );
                    }
                }
            }
        }

        return $r;

    }

    /**
     * questa funzione applica le regole del firewall applicativo a una richiesta
     *
     * La richiesta viene scomposta nelle zone su cui lavorano le regole; nella querystring le parole intere non si
     * cercano dentro i token opachi ( gclid, fbclid, JWT: almeno 16 caratteri base64 con maiuscole, minuscole e cifre ),
     * dove una parola corta prima o poi compare per caso.
     *
     * @param   array   $r          le regole lette da securityRules()
     * @param   string  $u          l'URI richiesto, con la querystring
     * @param   array   $p          la $_POST
     * @param   string  $a          lo User-Agent
     * @param   array   $q          la $_REQUEST
     * @param   string  $b          il corpo della richiesta, se non è un form
     *
     * @return  array               le regole che corrispondono, spente escluse
     *
     */
    function securityCheck( $r, $u, $p = array(), $a = '', $q = array(), $b = '' ) {

        // percorso e querystring
        $parts = explode( '?', $u, 2 );
        $qs = ( isset( $parts[1] ) ) ? $parts[1] : '';

        // querystring senza i token opachi
        $qword = '';
        foreach( explode( '&', $qs ) as $pair ) {
            $pair = explode( '=', $pair, 2 );
            $qword .= ' ' . urldecode( $pair[0] );
            if( isset( $pair[1] ) ) {
                $v = urldecode( $pair[1] );
                if( ! ( strlen( $v ) >= 16 && preg_match( '/^[A-Za-z0-9+\/=_\-\*\.~ ]+$/', $v ) && preg_match( '/[A-Z]/', $v ) && preg_match( '/[a-z]/', $v ) && preg_match( '/[0-9]/', $v ) ) ) {
                    $qword .= ' ' . $v;
                }
            }
        }

        // valori della POST a qualsiasi profondità e corpo grezzo, fino a 64 kB
        $body = array();
        array_walk_recursive( $p, function( $v ) use ( &$body ) { $body[] = (string) $v; } );

        // zone
        $z = array(
            'path'      => urldecode( $parts[0] ),
            'query'     => urldecode( $qs ),
            'uri'       => urldecode( $u ),
            'body'      => substr( implode( ' ', $body ) . ' ' . $b, 0, 65536 ),
            'ua'        => $a,
            'valore'    => array_values( array_filter( $q, 'is_scalar' ) )
        );

        // regole che corrispondono
        $m = array();
        foreach( $r as $x ) {
            if( $x['stato'] == 'off' || ! isset( $z[ $x['zona'] ] ) ) {
                continue;
            }
            $s = ( $x['tipo'] == 'word' && $x['zona'] == 'query' ) ? $qword : $z[ $x['zona'] ];
            if( $x['tipo'] == 'eq' ) {
                // il confronto è STRETTO: con quello largo '150.php' == 150 è vero
                $hit = ( is_array( $s ) && in_array( $x['valore'], $s, true ) );
            } elseif( ! is_string( $s ) ) {
                $hit = false;
            } elseif( $x['tipo'] == 'word' ) {
                // una parola intera non ha un'altra lettera o cifra attaccata ai suoi bordi alfanumerici
                $hit = preg_match( '/' . ( preg_match( '/^[A-Za-z0-9]/', $x['valore'] ) ? '(?<![A-Za-z0-9])' : '' ) . preg_quote( $x['valore'], '/' ) . ( preg_match( '/[A-Za-z0-9]$/', $x['valore'] ) ? '(?![A-Za-z0-9])' : '' ) . '/i', $s );
            } elseif( $x['tipo'] == 're' ) {
                $hit = @preg_match( $x['valore'], $s );
            } else {
                $hit = ( stripos( $s, $x['valore'] ) !== false );
            }
            if( $hit ) {
                $m[] = $x;
            }
        }

        return $m;

    }

    /**
     * questa funzione scrive un evento del firewall nel registro degli attacchi dell'IP corrente
     *
     * È lo stesso registro in cui annota rateLimitCheck(); gli indizi dicono se la richiesta aveva l'aria di venire da
     * un utente vero ( un cookie, un referer dello stesso sito ), e sono quello che il resoconto notturno guarda.
     *
     * @param   string  $m          il testo dell'evento
     *
     * @return  void
     *
     */
    function securityLog( $m ) {

        // indizi di un utente vero
        $h = array();
        if( ! empty( $_COOKIE ) ) {
            $h[] = 'cookie';
        }
        if( ! empty( $_SERVER['HTTP_REFERER'] ) && ! empty( $_SERVER['HTTP_HOST'] ) && strcasecmp( (string) parse_url( $_SERVER['HTTP_REFERER'], PHP_URL_HOST ), $_SERVER['HTTP_HOST'] ) == 0 ) {
            $h[] = 'referer interno';
        }

        @file_put_contents(
            DIR_VAR_SPOOL_SECURITY . preg_replace( '/[^a-zA-Z0-9\.\-_]/', '_', $_SERVER['REMOTE_ADDR'] ) . '.log',
            date( 'Y-m-d H:i:s' ) . ' ' . $m . PHP_EOL .
            'sorgente: ' . $_SERVER['REMOTE_ADDR'] . PHP_EOL .
            'url: ' . ( ( isset( $_SERVER['HTTP_HOST'] ) ) ? $_SERVER['HTTP_HOST'] : '' ) . ( ( isset( $_SERVER['REQUEST_URI'] ) ) ? $_SERVER['REQUEST_URI'] : '' ) . PHP_EOL .
            'indizi: ' . implode( ',', $h ) . PHP_EOL . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

    }

    /**
     * questa funzione dice perché l'IP corrente non va bandito
     *
     * Non si bandiscono la macchina stessa, gli indirizzi e le reti di FILE_ALLOWED_HOSTS ( v4 o v6, anche CIDR ) e i
     * crawler dei motori di ricerca verificati col DNS inverso e poi diretto. googleusercontent.com NON va fra i
     * crawler: è il DNS inverso di qualsiasi macchina su Google Cloud.
     *
     * @return  string              il motivo, vuota se l'IP va bandito
     *
     */
    function securitySpared() {

        // sorgente
        $ip = $_SERVER['REMOTE_ADDR'];
        $a = @inet_pton( $ip );

        // la macchina stessa e gli indirizzi ammessi dal deploy
        $allowed = array( '127.0.0.1', '::1', ( ( isset( $_SERVER['SERVER_ADDR'] ) ) ? $_SERVER['SERVER_ADDR'] : '::1' ) );
        if( file_exists( FILE_ALLOWED_HOSTS ) ) {
            $allowed = array_merge( $allowed, file( FILE_ALLOWED_HOSTS, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) );
        }
        foreach( $allowed as $net ) {
            $net = explode( '/', trim( $net ) );
            $b = @inet_pton( $net[0] );
            if( $a !== false && $b !== false && strlen( $a ) == strlen( $b ) ) {
                $bits = ( isset( $net[1] ) ) ? (int) $net[1] : strlen( $a ) * 8;
                $mask = str_pad( str_repeat( chr( 255 ), intdiv( $bits, 8 ) ) . ( ( $bits % 8 ) ? chr( 256 - ( 1 << ( 8 - $bits % 8 ) ) ) : '' ), strlen( $a ), chr( 0 ) );
                if( ( $a & $mask ) === ( $b & $mask ) ) {
                    return 'indirizzo ammesso ' . implode( '/', $net );
                }
            }
        }

        // crawler dei motori di ricerca
        $host = @gethostbyaddr( $ip );
        if( $host && $host != $ip && preg_match( '/\.(googlebot\.com|google\.com|search\.msn\.com|applebot\.apple\.com|yandex\.(ru|net|com))$/i', $host ) ) {
            $resolved = @gethostbynamel( $host );
            if( is_array( $resolved ) && in_array( $ip, $resolved ) ) {
                return 'crawler ' . $host;
            }
        }

        return '';

    }

    /**
     * questa funzione dà punti all'IP corrente e lo bandisce quando arriva alla soglia
     *
     * I punti sono le richieste del canale firewall di rateLimitCheck(), pesate: l'IP viene bandito quando nella
     * finestra di SECURITY_SCORE_WINDOW secondi arriva a SECURITY_SCORE_LIMIT punti. La durata del bando sale coi
     * gradini di SECURITY_BAN_STEPS se l'IP è già stato bandito negli ultimi SECURITY_RECIDIVE_TTL secondi: ogni
     * gradino è un canale di rateLimitCheck() che accetta un solo bando nella finestra.
     *
     * Il bando è il file DIR_VAR_SPOOL_SECURITY_BAN/\<ip\>, con la scadenza come data di ultima modifica, perché lo possa
     * controllare anche Apache ( .htaccess ); Apache non guarda la data, quindi i bandi scaduti si tolgono qui a ogni
     * nuovo bando, oltre che nel task notturno _src/_api/_task/_security.clean.php.
     *
     * @param   int     $p          i punti da dare
     * @param   string  $m          il motivo, scritto nel file del bando
     *
     * @return  string              l'esito, vuota se l'IP è ancora sotto la soglia
     *
     */
    function securityBan( $p, $m ) {

        // sotto la soglia
        if( rateLimitCheck( 'firewall', SECURITY_SCORE_LIMIT - 1, SECURITY_SCORE_WINDOW, $p ) ) {
            return '';
        }

        // indirizzi da non bandire
        $spared = securitySpared();
        if( ! empty( $spared ) ) {
            return 'non bandito: ' . $spared;
        }

        // gradino del bando
        foreach( SECURITY_BAN_STEPS as $i => $d ) {
            if( rateLimitCheck( 'firewall.bandi.' . $i, 1, SECURITY_RECIDIVE_TTL ) ) {
                break;
            }
        }

        // file del bando, e pulizia dei bandi scaduti
        if( checkPath( DIR_VAR_SPOOL_SECURITY_BAN ) ) {
            file_put_contents( DIR_VAR_SPOOL_SECURITY_BAN . $_SERVER['REMOTE_ADDR'], $m . PHP_EOL, LOCK_EX );
            touch( DIR_VAR_SPOOL_SECURITY_BAN . $_SERVER['REMOTE_ADDR'], time() + $d );
            foreach( scandir2array( DIR_VAR_SPOOL_SECURITY_BAN ) as $f ) {
                if( @filemtime( DIR_VAR_SPOOL_SECURITY_BAN . $f ) < time() ) {
                    @unlink( DIR_VAR_SPOOL_SECURITY_BAN . $f );
                }
            }
        }

        // segnalazione alla lista globale dei bandi, a risposta già scritta; l'IP si prende adesso, perché alla
        // chiusura REMOTE_ADDR può non essere più quello del bando ( i test lo cambiano a ogni caso )
        register_shutdown_function( 'securityReport', $m, $d, $_SERVER['REMOTE_ADDR'] );

        return 'bandito per ' . $d . ' secondi';

    }

    /**
     * questa funzione segnala il bando dell'IP corrente alla lista globale dei bandi del dataserver
     *
     * Il dataserver ( SECURITY_DATASERVER ) raccoglie i bandi di tutti i deploy e ne fa la lista globale che legge
     * securityGlobalBan(): così un IP bandito da un deploy non deve farsi bandire da capo in ognuno degli altri. Segnala
     * solo il deploy che ha il token in FILE_SECURITY_DATASERVER_TOKEN; senza token, o senza cURL, non fa niente. La
     * chiamata ha un timeout di SECURITY_DATASERVER_TIMEOUT secondi e il suo esito non cambia niente per la richiesta in
     * corso: securityBan() la registra come funzione di shutdown, e un fallimento finisce solo nel registro dell'IP.
     *
     * Non segnala gli IP che non sono pubblici ( securityPublicIp() ): il dataserver li rifiuta con 400, e vengono
     * dai test o da un client dietro un proxy, non da un attacco da condividere. Su un 5xx, o senza risposta, ritenta
     * una volta dopo mezzo secondo: il 27/10/2026 il dataserver ha risposto 500 a un gruppo di segnalazioni
     * contemporanee ( SQLite bloccato ), e senza un secondo tentativo quelle segnalazioni erano perse.
     *
     * @param   string  $m          il motivo del bando
     * @param   int     $d          la durata del bando in secondi
     * @param   string  $ip         l'IP bandito
     *
     * @return  void
     *
     */
    function securityReport( $m, $d, $ip = NULL ) {

        // IP bandito
        $ip = ( $ip === NULL ) ? $_SERVER['REMOTE_ADDR'] : $ip;
        if( ! securityPublicIp( $ip ) ) {
            return;
        }

        // token del deploy
        $t = ( file_exists( FILE_SECURITY_DATASERVER_TOKEN ) ) ? trim( (string) @file_get_contents( FILE_SECURITY_DATASERVER_TOKEN ) ) : '';
        if( empty( $t ) || ! function_exists( 'curl_init' ) ) {
            return;
        }

        // segnalazione, con un secondo tentativo sugli errori del dataserver
        for( $tentativo = 1; $tentativo <= 2; $tentativo++ ) {

            if( $tentativo > 1 ) {
                usleep( 500000 );
            }

            $c = curl_init( SECURITY_DATASERVER . 'segnala.php' );
            curl_setopt_array( $c, array(
                CURLOPT_POST            => true,
                CURLOPT_POSTFIELDS      => json_encode( array(
                    'ip'        => $ip,
                    'regola'    => $m,
                    'url'       => ( ( isset( $_SERVER['HTTP_HOST'] ) ) ? $_SERVER['HTTP_HOST'] : '' ) . ( ( isset( $_SERVER['REQUEST_URI'] ) ) ? $_SERVER['REQUEST_URI'] : '' ),
                    'durata'    => (int) $d
                ), JSON_PARTIAL_OUTPUT_ON_ERROR ),
                CURLOPT_HTTPHEADER      => array( 'Content-Type: application/json', 'X-Glisweb-Token: ' . $t ),
                CURLOPT_RETURNTRANSFER  => true,
                CURLOPT_CONNECTTIMEOUT  => SECURITY_DATASERVER_TIMEOUT,
                CURLOPT_TIMEOUT         => SECURITY_DATASERVER_TIMEOUT
            ) );
            $r = curl_exec( $c );
            $s = curl_getinfo( $c, CURLINFO_HTTP_CODE );
            curl_close( $c );

            // un 4xx non cambia ritentando
            if( $s == 200 || ( $s >= 400 && $s < 500 ) ) {
                break;
            }

        }

        // il fallimento si annota e basta
        if( $s != 200 ) {
            securityLog( 'segnalazione del bando al dataserver non riuscita, HTTP ' . $s . ' ' . substr( trim( (string) $r ), 0, 200 ) );
        }

    }

    /**
     * questa funzione dice se un IP è pubblico, cioè se ha senso segnalarlo alla lista globale dei bandi
     *
     * Esclude le reti private e riservate, che filter_var() conosce, e le tre reti di documentazione ( RFC 5737 ) che
     * PHP 7.3 non esclude: sono quelle che usano i test del firewall.
     *
     * @param   string  $ip         l'IP da verificare
     *
     * @return  bool                true se l'IP è pubblico
     *
     */
    function securityPublicIp( $ip ) {

        if( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) === false ) {
            return false;
        }

        return ! preg_match( '/^(192\.0\.2|198\.51\.100|203\.0\.113)\./', $ip );

    }

    /**
     * questa funzione dice se l'IP corrente è nella lista globale dei bandi, e per quanto
     *
     * La lista la decide il dataserver ( SECURITY_DATASERVER, bandi.php ): un IP per riga, "ip scadenza_epoch n_deploy
     * regola", le righe che cominciano con # sono commenti. Non c'è un cron, perché sugli hosting condivisi spesso
     * manca: la copia locale FILE_SECURITY_GLOBAL_BANS si riscarica quando l'ultimo tentativo è più vecchio di
     * SECURITY_GLOBAL_REFRESH secondi, da una richiesta sola, quella che prende il lock FILE_SECURITY_GLOBAL_BANS_LOCK;
     * le altre non aspettano e usano la copia che c'è. La data di ultima modifica della copia è quella che ha dato il
     * dataserver, e va nell'If-Modified-Since; quella del lock è l'ultimo tentativo, che ci scrive dentro il suo esito.
     *
     * Se il download fallisce resta la copia vecchia, e le righe scadute non contano; senza cURL la lista non si legge.
     * Un IP che si è sbloccato con la verifica umana ( _src/_inc/_macro/_security.sblocco.php ) ha un file in
     * DIR_VAR_SPOOL_SECURITY_GLOBAL_UNBAN fino alla scadenza del bando globale, e per questo deploy non è più bandito.
     *
     * @return  int                 i secondi che mancano alla fine del bando globale, 0 se l'IP non è bandito
     *
     */
    function securityGlobalBan() {

        // copia locale da rinnovare
        $t = @filemtime( FILE_SECURITY_GLOBAL_BANS_LOCK );
        if( ( $t === false || $t < time() - SECURITY_GLOBAL_REFRESH ) && function_exists( 'curl_init' ) && checkPath( DIR_VAR_SPOOL_SECURITY_GLOBAL ) ) {
            $h = @fopen( FILE_SECURITY_GLOBAL_BANS_LOCK, 'c' );
            if( $h !== false && flock( $h, LOCK_EX | LOCK_NB ) ) {
                clearstatcache();
                if( filesize( FILE_SECURITY_GLOBAL_BANS_LOCK ) == 0 || filemtime( FILE_SECURITY_GLOBAL_BANS_LOCK ) < time() - SECURITY_GLOBAL_REFRESH ) {
                    $c = curl_init( SECURITY_DATASERVER . 'bandi.php' );
                    curl_setopt_array( $c, array(
                        CURLOPT_HTTPHEADER      => ( file_exists( FILE_SECURITY_GLOBAL_BANS ) ) ? array( 'If-Modified-Since: ' . gmdate( 'D, d M Y H:i:s', filemtime( FILE_SECURITY_GLOBAL_BANS ) ) . ' GMT' ) : array(),
                        CURLOPT_FILETIME        => true,
                        CURLOPT_RETURNTRANSFER  => true,
                        CURLOPT_CONNECTTIMEOUT  => SECURITY_DATASERVER_TIMEOUT,
                        CURLOPT_TIMEOUT         => SECURITY_DATASERVER_TIMEOUT
                    ) );
                    $r = curl_exec( $c );
                    $s = curl_getinfo( $c, CURLINFO_HTTP_CODE );
                    $lm = curl_getinfo( $c, CURLINFO_FILETIME );
                    curl_close( $c );
                    // la copia nuova si scrive a parte e si rinomina, perché le altre richieste la leggono senza lock
                    if( $s == 200 && is_string( $r ) && file_put_contents( DIR_VAR_SPOOL_SECURITY_GLOBAL . 'bandi.tmp', $r ) !== false && rename( DIR_VAR_SPOOL_SECURITY_GLOBAL . 'bandi.tmp', FILE_SECURITY_GLOBAL_BANS ) ) {
                        touch( FILE_SECURITY_GLOBAL_BANS, ( $lm > 0 ) ? $lm : time() );
                    }
                    ftruncate( $h, 0 );
                    fwrite( $h, date( 'Y-m-d H:i:s' ) . ' HTTP ' . $s . PHP_EOL );
                }
                flock( $h, LOCK_UN );
            }
            if( $h !== false ) {
                fclose( $h );
            }
        }

        // l'IP nella copia locale, con la sua scadenza
        $ip = $_SERVER['REMOTE_ADDR'];
        if( ! file_exists( FILE_SECURITY_GLOBAL_BANS ) || ! preg_match( '/^' . preg_quote( $ip, '/' ) . '\s+(\d+)/mi', (string) @file_get_contents( FILE_SECURITY_GLOBAL_BANS ), $m ) || $m[1] <= time() ) {
            return 0;
        }

        // sbloccato con la verifica umana
        $u = DIR_VAR_SPOOL_SECURITY_GLOBAL_UNBAN . preg_replace( '/[^a-zA-Z0-9\.\-_]/', '_', $ip );
        if( file_exists( $u ) && filemtime( $u ) > time() ) {
            return 0;
        }

        return $m[1] - time();

    }

    /**
     * questa funzione, registrata dal firewall applicativo come funzione di shutdown, dà punti all'IP per i 404
     *
     * Conta solo il 404 su un percorso che cerca uno scanner ( SECURITY_PROBE_PATHS ) e senza referer interno, che
     * sarebbe un collegamento rotto del sito: un 404 qualsiasi no, perché favicon, immagini e librerie vecchie chieste
     * senza referer bandivano migliaia di utenti veri ( simulazione sui log di PROD, 30/09/2026 ).
     *
     * Conta anche il 403 che Apache dà prima di PHP ( ModSecurity, i blocchi del .htaccess ), che arriva qui
     * dall'ErrorDocument 403 con REDIRECT_STATUS: un punto, tre se il percorso è da scanner, niente col referer interno,
     * perché ModSecurity ha falsi positivi noti sui salvataggi dei CMS e un redattore non deve finire bandito. Niente
     * nemmeno per le source map delle librerie in cache ( SECURITY_SOURCEMAP_PATHS ), che il browser chiede da solo.
     *
     * @return  void
     *
     */
    function securityOutcome() {

        // un referer dello stesso sito è un collegamento rotto o un utente al lavoro, non uno scanner
        $interno = ( ! empty( $_SERVER['HTTP_REFERER'] ) && ! empty( $_SERVER['HTTP_HOST'] ) && strcasecmp( (string) parse_url( $_SERVER['HTTP_REFERER'], PHP_URL_HOST ), $_SERVER['HTTP_HOST'] ) == 0 );
        $probe = ( isset( $_SERVER['REQUEST_URI'] ) && preg_match( SECURITY_PROBE_PATHS, urldecode( strtok( $_SERVER['REQUEST_URI'], '?' ) ) ) );
        $mappa = ( isset( $_SERVER['REQUEST_URI'] ) && preg_match( SECURITY_SOURCEMAP_PATHS, urldecode( strtok( $_SERVER['REQUEST_URI'], '?' ) ) ) );

        if( http_response_code() == 404 && ! $interno && $probe ) {
            $e = securityBan( 3, '404 su percorsi da scanner' );
            if( ! empty( $e ) ) {
                securityLog( '404 su percorsi da scanner, ' . $e );
            }
        } elseif( http_response_code() == 403 && isset( $_SERVER['REDIRECT_STATUS'] ) && $_SERVER['REDIRECT_STATUS'] == '403' && ! $interno && ! $mappa ) {
            $m = ( $probe ) ? '403 su percorsi da scanner' : '403 di Apache';
            $e = securityBan( ( $probe ) ? 3 : 1, $m );
            if( ! empty( $e ) ) {
                securityLog( $m . ', ' . $e );
            }
        }

    }

    /**
     * questa funzione crea un path se non esiste
     * 
     * Utilizzando la funzione mkdir() con il flag ricorsivo, questa funzione si assicura che un dato path
     * esista.
     * 
     * @param       string      $p      il path da verificare
     * 
     * @return      boolean             true in caso di successo, false altrimenti
     * 
     */
    function checkPath( $p, $r = 0775 ) {
        return ( is_dir( $p ) ) ? true : mkdir( $p, $r, true );
    }

    /**
     * questa funzione scrive un messaggio di log
     * 
     * La funzione logger() effettua una semplice scrittura su file di log. Si noti che la funzione logga soltanto i messaggi di gravità
     * uguale o superiore a quella corrente, che è definita dalla costante LOG_CURRENT_LEVEL; se questa non è definita, tutti i messaggi
     * vengono loggati.
     * 
     * Per impostare il livello di log si faccia riferimento al codice del file _src/_config/_000.debug.php; per impostare il livello di
     * gravità è possibile intervenire sulla versione custom di questo file oppure sul file di configurazione JSON/YAML.
     * 
     * @param       string      $m      il messaggio da scrivere
     * @param       string      $f      il percorso e il nome (senza estensione) del file di log da scrivere rispetto alla cartella dei log
     * Le richieste dei test automatici ( LOG_TEST, vedi _src/_config/_020.debug.php ) scrivono in DIR_VAR_LOG . 'test/'
     * invece che in DIR_VAR_LOG, così gli errori voluti dai test non finiscono nei controlli dei log del deploy.
     * 
     * @param       int         $l      il livello di gravità del messaggio
     * 
     * @return      void
     * 
     */
    function logger( $m, $f = 'core', $l = LOG_DEBUG ) {
        if( ! defined( 'LOG_CURRENT_LEVEL' ) || $l <= LOG_CURRENT_LEVEL ) {
            $d = ( defined( 'LOG_TEST' ) && LOG_TEST ) ? DIR_VAR_LOG . 'test/' : DIR_VAR_LOG;
            checkPath( dirname( $d . $f ) );
            $lvl = array( 0 => 'emerg', 1 => 'alert', 2 => 'crit', 3 => 'err', 4 => 'warning', 5 => 'notice', 6 => 'info', 7 => 'debug' );
            $h = fopen( $d . $f . '.' . $lvl[ $l ] . '.' . date( 'Ym' ) . '.log', 'a+' );
            fwrite( $h, date( 'Y-m-d H:i:s' ) . ' (' . $l . ') ' . str_replace( '§', PHP_EOL . "\t\t\t\t\t--> ", $m ) . PHP_EOL );
            fclose( $h );
        }
    }

    /**
     * questa funzione scrive un messaggio sul latest log
     * 
     * Il latest log è il log dettagliato dell'ultima esecuzione del framework, può essere anche molto verboso perché viene
     * sovrascritto ogni volta e quindi non rischia di diventare troppo grande e quindi illeggibile oltre agli ovvi rischi
     * di saturare il disco.
     * 
     * @param       string      $m      il messaggio da scrivere
     * 
     * @return      void
     * 
     */
    function loggerLatest( $m, $l = FILE_LATEST_RUN, $w = 'a+' ) {
        checkPath( dirname( $l ) );
        $h = fopen( $l, $w );
        fwrite( $h, ( ( $w == 'a+' ) ? sprintf( '%01.4f', microtime( true ) ) . ' ' : '' ) . $m . PHP_EOL );
        fclose( $h );
    }

    /**
     * questa funzione restituisce la timestamp corrente in microsecondi
     * 
     * La misurazione dei tempi del framework richiede una maggiore precisione rispetto alla semplice timestamp in secondi,
     * per questo viene utilizzata la funzione microtime() con il flag true per ottenere la timestamp in microsecondi.
     * 
     * @return      float       la timestamp corrente in microsecondi
     *
     */
    function timerNow() {
        return microtime( true );
    }
    
    /**
     * questa funzione restituisce la differenza in microsecondi fra due timestamp
     * 
     * Molto semplicemente, questa funzione restituisce la differenza in microsecondi fra due timestamp; se il secondo
     * parametro è null viene considerato il momento corrente. È molto utile per ottenere rapidamente un delta tempi
     * rispetto a un tempo dato.
     * 
     * @param       float       $s      la timestamp del momento iniziale rispetto al quale calcolare l'intervallo
     * @param       float       $n      la timestamp corrente
     * 
     * @return      float               la differenza in microsecondi fra $s e $n
     *
     */
    function timerDiff( $s = START_TIME, $n = NULL ) {
        $n = ( $n === NULL ) ? timerNow() : $n;
        return $n - $s;
    }

    /**
     * questa funzione aggiunge un evento a un array di eventi
     * 
     * Questa funzione è pensata per cronometrare le cose, si aspetta in input un array di stringhe che rispettano un formato prestabilito
     * in modo da poter ricavare l'ultimo tempo agevolmente; il formato delle righe è il seguente:
     * 
     *    [T00.000000000000000000000] =>   0.000    (+0.000 XX)    -------N mb → descrizione dell'evento
     * 
     * Da questo formato la funzione è in grado di ricavare il tempo dell'ultimo evento e calcolare il delta con il tempo corrente. Alla
     * fine dopo aver aggiunto i vari tempi si otterrà una cronologia con precisione al millesimo di secondo degli eventi cronometrati. La
     * funzione avvia da sé l'array se non è già stato inizializzato assumendo come zero il momento iniziale.
     * 
     * @param       array       &$a     l'array al quale va aggiunto l'evento
     * @param       string      $c      la descrizione dell'evento
     * 
     * @return      void
     *
     */
    function timerCheck( &$a, $c ) {
        $units = array('b','kb','mb','gb','tb','pb');
        $curTime = timerDiff();
        $lastTime = (( ! empty( $a ) ) ? round( floatval( str_replace( ',', '.', substr( key( array_slice( $a, -1, 1, true ) ), 1 ) ) ), 5 ) : 0.0 );
        $curDelta = ( round( $curTime, 5 ) - $lastTime );
        $curCheck = ( $curDelta < 0.1 ) ? 'OK' : 'NO';
        $curDelta = str_replace(',','.',sprintf( '%0.3f', $curDelta ));
        $curMemory = str_pad( ( @round(memory_get_usage(true)/pow(1024,($i=floor(log(memory_get_usage(true),1024)))),2).' '.$units[$i] ), 11, '-', STR_PAD_LEFT );
        $a[ 'T'.str_replace(',','.',sprintf('%024.21f',$curTime )) ] = 
        str_pad( str_replace(',','.',sprintf( '%0.3f', $curTime )), 7, ' ', STR_PAD_LEFT ) .
        str_pad( '(+' . $curDelta . ' ' . $curCheck . ')', 15, ' ', STR_PAD_LEFT ) .
        str_pad( $curMemory, 15, ' ', STR_PAD_LEFT ) . ' → ' . str_replace( '->', '→', $c );
    }

    /**
     * questa funzione controlla se un modulo è attivo
     * 
     * Questa funzione verifica se un modulo è attivo nel framework; per farlo controlla se il nome completo del modulo (numero.nome) è presente
     * nell'array dei moduli attivi ($cf['mods']['active']['array']).
     * 
     * @param       string      $m      il nome del modulo da verificare, ad esempio '01.core'
     * 
     * @return      bool                true se il modulo è attivo, false altrimenti
     * 
     */
    function checkMod( $m ) {
        return ( isset( $GLOBALS['cf']['mods']['active']['array'] ) && in_array( $m, $GLOBALS['cf']['mods']['active']['array'], true ) );
    }

    /**
     * dichiarazione delle costanti di base
     * ====================================
     * Queste costanti sono condivise e utilizzate in tutto il framewor, per questo vengono dichiarate
     * qui; tutte le librerie e il codice del framework presuppone che esse siano presenti per il proprio
     * funzionamento.
     * 
     * nota su DIR_BASE
     * ----------------
     * La costante DIR_BASE viene ricavata sottraendo '_src' dal percorso del file corrente (__DIR__); siccome
     * il file _config.php si trova in _src/ con questa sottrazione otterremo il percorso della document root.
     * 
     * nota su START_TIME
     * ------------------
     * La costante START_TIME contiene il momento di inizio dell'elaborazione; viene utilizzata per calcolare
     * i tempi di esecuzione e per verificare le performances del framework.
     * 
     */

    // questa costante contiene l'istante di inizio dell'elaborazione per controllo performances
    define( 'START_TIME'                                , timerNow() );

    // percorso assoluto della document root del sito
    define( 'DIR_BASE'                                    , str_replace( '_src', '', __DIR__ ) );

    // debug
    // var_dump( __DIR__ );
    // var_dump( DIR_BASE );

    // la directory _etc/ contiene file informativi, liste e dizionari
    define( 'DIR_ETC'                                   , DIR_BASE . '_etc/' );
    define( 'DIR_ETC_COMMON'                            , DIR_BASE . '_etc/_common/' );
    define( 'DIR_ETC_DICTIONARIES'                      , DIR_BASE . '_etc/_dictionaries/' );
    define( 'DIR_ETC_SECURITY'                          , DIR_BASE . '_etc/_security/' );

    // la directory _mod/ contiene i moduli del framework
    define( 'DIR_MOD'                                   , DIR_BASE . '_mod/' );

    // la directory _src/ contiene i sorgenti del framework
    define( 'DIR_SRC'                                   , DIR_BASE . '_src/' );
    define( 'DIR_SRC_API'                               , DIR_BASE . '_src/_api/' );
    define( 'DIR_SRC_API_JOB'                           , DIR_BASE . '_src/_api/_job/' );
    define( 'DIR_SRC_API_PRINT'                         , DIR_BASE . '_src/_api/_print/' );
    define( 'DIR_SRC_API_STATUS'                        , DIR_BASE . '_src/_api/_status/' );
    define( 'DIR_SRC_API_TASK'                          , DIR_BASE . '_src/_api/_task/' );
    define( 'DIR_SRC_API_TASK_REPORT'                   , DIR_BASE . '_src/_api/_task/_report/' );
    define( 'DIR_SRC_API_TASK_STATIC'                   , DIR_BASE . '_src/_api/_task/_static/' );
    define( 'DIR_SRC_CONFIG'                            , DIR_BASE . '_src/_config/' );
    define( 'DIR_SRC_CONFIG_EXT'                        , DIR_BASE . '_src/_config/_ext/' );
    define( 'DIR_SRC_CSS'                               , DIR_BASE . '_src/_css/' );
    define( 'DIR_SRC_HTML'                              , DIR_BASE . '_src/_html/' );
    define( 'DIR_SRC_HTML_BIN'                          , DIR_BASE . '_src/_html/_bin/' );
    define( 'DIR_SRC_HTML_INC'                          , DIR_BASE . '_src/_html/_inc/' );
    define( 'DIR_SRC_IMG'                               , DIR_BASE . '_src/_img/' );
    define( 'DIR_SRC_IMG_BKG'                           , DIR_BASE . '_src/_img/_bkg/' );
    define( 'DIR_SRC_IMG_IT'                            , DIR_BASE . '_src/_img/_it/' );
    define( 'DIR_SRC_IMG_LOGO'                          , DIR_BASE . '_src/_img/_logo/' );
    define( 'DIR_SRC_INC'                               , DIR_BASE . '_src/_inc/' );
    define( 'DIR_SRC_INC_CONTENTS'                      , DIR_BASE . '_src/_inc/_contents/' );
    define( 'DIR_SRC_INC_CONTROLLERS'                   , DIR_BASE . '_src/_inc/_controllers/' );
    define( 'DIR_SRC_INC_MACRO'                         , DIR_BASE . '_src/_inc/_macro/' );
    define( 'DIR_SRC_INC_MCP'                           , DIR_BASE . '_src/_inc/_mcp/' );
    define( 'DIR_SRC_INC_PAGES'                         , DIR_BASE . '_src/_inc/_pages/' );
    define( 'DIR_SRC_JS'                                , DIR_BASE . '_src/_js/' );
    define( 'DIR_SRC_JS_LIB'                            , DIR_BASE . '_src/_js/_lib/' );
    define( 'DIR_SRC_JS_LIB_EXT'                        , DIR_BASE . '_src/_js/_lib/_ext/' );
    define( 'DIR_SRC_LIB'                               , DIR_BASE . '_src/_lib/' );
    define( 'DIR_SRC_LIB_EXT'                           , DIR_BASE . '_src/_lib/_ext/' );
    define( 'DIR_SRC_SH'                                , DIR_BASE . '_src/_sh/' );
    define( 'DIR_SRC_TEMPLATES'                         , DIR_BASE . '_src/_templates/' );
    define( 'DIR_SRC_TPL'                               , DIR_BASE . '_src/_tpl/' );
    define( 'DIR_SRC_TWIG'                              , DIR_BASE . '_src/_twig/' );
    define( 'DIR_SRC_TWIG_BIN'                          , DIR_BASE . '_src/_twig/_bin/' );
    define( 'DIR_SRC_TWIG_INC'                          , DIR_BASE . '_src/_twig/_inc/' );
    define( 'DIR_SRC_XML'                               , DIR_BASE . '_src/_xml/' );
    define( 'DIR_SRC_XML_XSD'                           , DIR_BASE . '_src/_xml/_xsd/' );
    define( 'DIR_SRC_XML_XSL'                           , DIR_BASE . '_src/_xml/_xsl/' );

    // la directory _usr/ contiene codice aggiuntivo del framework che non fa parte dell'esecuzione principale
    define( 'DIR_USR'                                   , DIR_BASE . '_usr/' );
    define( 'DIR_USR_CONFIG'                            , DIR_BASE . '_usr/_config/' );
    define( 'DIR_USR_CONFIG_APACHE2'                    , DIR_BASE . '_usr/_config/_apache2/' );
    define( 'DIR_USR_CONFIG_GIT'                        , DIR_BASE . '_usr/_config/_git/' );
    define( 'DIR_USR_CONFIG_JSON'                       , DIR_BASE . '_usr/_config/_json/' );
    // DIR_USR_CONFIG_JSON_EXAMPLES spenta il 02/12/2026: nessuno la usava, e la linea latest non ha gli example.*.json,
    // perché l'esempio di configurazione di un ramo sta nel docblock del runlevel che lo legge
    // define( 'DIR_USR_CONFIG_JSON_EXAMPLES'              , DIR_BASE . '_usr/_config/_json/_examples/' );
    define( 'DIR_USR_CONFIG_JSON_TEMPLATES'             , DIR_BASE . '_usr/_config/_json/_templates/' );
    define( 'DIR_USR_DATABASE'                          , DIR_BASE . '_usr/_database/');
    define( 'DIR_USR_DATABASE_PATCH'                    , DIR_BASE . '_usr/_database/_patch/');
    define( 'DIR_USR_DEPLOY'                            , DIR_BASE . '_usr/_deploy/');
    define( 'DIR_USR_DEPLOY_GIT'                        , DIR_BASE . '_usr/_deploy/_git/');
    define( 'DIR_USR_DEPLOY_PHING'                      , DIR_BASE . '_usr/_deploy/_phing/');
    define( 'DIR_USR_DOCS'                              , DIR_BASE . '_usr/_docs/' );
    // le tre costanti di build puntavano a _usr/_docs/build/, che non e' mai esistita: Doxygen
    // scrive in _html e _pdf, ed e' li' che il .htaccess instrada /docs/ e /docs/pdf
    define( 'DIR_USR_DOCS_BUILD'                        , DIR_BASE . '_usr/_docs/' );
    define( 'DIR_USR_DOCS_BUILD_HTML'                   , DIR_BASE . '_usr/_docs/_html/' );
    define( 'DIR_USR_DOCS_BUILD_LATEX'                  , DIR_BASE . '_usr/_docs/_pdf/' );
    define( 'DIR_USR_DOCS_CVE'                          , DIR_BASE . '_usr/_docs/_cve/' );
    define( 'DIR_USR_DOCS_ETC'                          , DIR_BASE . '_usr/_docs/_etc/' );
    define( 'DIR_USR_DOCS_IMG'                          , DIR_BASE . '_usr/_docs/_img/' );
    // DIR_USR_DOCS_MD puntava a _usr/_docs/_md/, che non e' mai esistita e che non usava
    // nessuno: i sorgenti del manuale stanno in _usr/_docs/_read/ e _usr/_docs/_user/
    define( 'DIR_USR_DOCS_QUICKSTART'                   , DIR_BASE . '_usr/_docs/_quickstart/' );
    define( 'DIR_USR_DOCS_SHOT'                         , DIR_BASE . '_usr/_docs/_shot/' );
    define( 'DIR_USR_PAGES'                             , DIR_BASE . '_usr/_pages/' );
    define( 'DIR_USR_EXAMPLES'                          , DIR_BASE . '_usr/_examples/' );
    // le costanti DIR_USR_EXAMPLES_CONFIG* puntavano a _usr/_examples/_config/, che non e' mai
    // esistita e che non usava nessuno: i modelli di configurazione stanno in _usr/_config/, e
    // quelli di Phing in _usr/_deploy/_phing/ ( DIR_USR_DEPLOY_PHING )

    // la directory tmp/ contiene i file temporanei ed è solo custom
    define( 'DIR_TMP'                                   , DIR_BASE . 'tmp/' );

    // il cestino dei file: ci li sposta trashFile(), li toglie emptyTrash()
    define( 'DIR_TMP_GARBAGE'                           , DIR_BASE . 'tmp/.garbage/' );

    // la directory var/ e le sue sottocartelle contengono tutti i dati che cambiano nel tempo (log, upload utente, ecc.); è solo custom
    define( 'DIR_VAR'                                   , DIR_BASE . 'var/' );
    define( 'DIR_VAR_CACHE'                             , DIR_BASE . 'var/cache/' );
    define( 'DIR_VAR_CACHE_PAGES'                       , DIR_BASE . 'var/cache/pages/' );
    define( 'DIR_VAR_CACHE_TWIG'                        , DIR_BASE . 'var/cache/twig/' );
    define( 'DIR_VAR_CACHE_MYSQL'                       , DIR_BASE . 'var/cache/mysql/' );
    define( 'DIR_VAR_CONTENUTI'                         , DIR_BASE . 'var/contenuti/' );
    define( 'DIR_VAR_IMMAGINI'                          , DIR_BASE . 'var/immagini/' );
    define( 'DIR_VAR_LOG'                               , DIR_BASE . 'var/log/' );
    define( 'DIR_VAR_LOG_CRON'                          , DIR_BASE . 'var/log/cron/' );
    define( 'DIR_VAR_LOG_CSV'                           , DIR_BASE . 'var/log/csv/' );
    define( 'DIR_VAR_LOG_JOB'                           , DIR_BASE . 'var/log/job/' );
    define( 'DIR_VAR_LOG_MYSQL'                         , DIR_BASE . 'var/log/mysql/' );
    define( 'DIR_VAR_LOG_PIANIFICAZIONI'                , DIR_BASE . 'var/log/pianificazioni/' );
    define( 'DIR_VAR_LOG_LATEST'                        , DIR_BASE . 'var/log/latest/' );
    define( 'DIR_VAR_LOG_SLOW'                          , DIR_BASE . 'var/log/slow/' );
    define( 'DIR_VAR_LOG_TASK'                          , DIR_BASE . 'var/log/task/' );
    define( 'DIR_VAR_SITEMAP'                           , DIR_BASE . 'var/sitemap/' );
    define( 'DIR_VAR_SPOOL'                             , DIR_BASE . 'var/spool/' );
    define( 'DIR_VAR_SPOOL_AUTOMAZIONI'                 , DIR_BASE . 'var/spool/automazioni/' );
    define( 'DIR_VAR_SPOOL_CACHE'                       , DIR_BASE . 'var/spool/cache/' );
    define( 'DIR_VAR_SPOOL_CART'                        , DIR_BASE . 'var/spool/cart/' );
    define( 'DIR_VAR_SPOOL_DOCS'                        , DIR_BASE . 'var/spool/docs/' );
    define( 'DIR_VAR_SPOOL_EXPORT'                      , DIR_BASE . 'var/spool/export/' );
    define( 'DIR_VAR_SPOOL_IMPORT'                      , DIR_BASE . 'var/spool/import/' );
    define( 'DIR_VAR_SPOOL_IMPORT_TODO'                 , DIR_BASE . 'var/spool/import/todo/' );
    define( 'DIR_VAR_SPOOL_IMPORT_DONE'                 , DIR_BASE . 'var/spool/import/done/' );
    define( 'DIR_VAR_SPOOL_MAIL'                        , DIR_BASE . 'var/spool/mail/' );
    define( 'DIR_VAR_SPOOL_PAYMENT'                     , DIR_BASE . 'var/spool/payment/' );
    define( 'DIR_VAR_SPOOL_PRINT'                       , DIR_BASE . 'var/spool/print/' );
    define( 'DIR_VAR_SPOOL_REBUILD'                     , DIR_BASE . 'var/spool/rebuild/' );
    define( 'DIR_VAR_SPOOL_SECURITY'                    , DIR_BASE . 'var/spool/security/' );
    define( 'DIR_VAR_SPOOL_SECURITY_BAN'                , DIR_BASE . 'var/spool/security/ban/' );
    define( 'DIR_VAR_SPOOL_SECURITY_GLOBAL'             , DIR_BASE . 'var/spool/security/globale/' );
    define( 'DIR_VAR_SPOOL_SECURITY_GLOBAL_UNBAN'       , DIR_BASE . 'var/spool/security/globale/sbloccati/' );
    define( 'DIR_VAR_SPOOL_SIGNUP'                      , DIR_BASE . 'var/spool/signup/' );

    // file autoload per caricare le librerie con composer
    define( 'FILE_AUTOLOAD'                             , DIR_SRC_LIB_EXT . 'autoload.php' );

    // file per le parole e gli hosts bloccati
    define( 'FILE_BANNED_WORDS'                         , DIR_ETC_SECURITY . '_banned.words.conf' );
    define( 'FILE_COMMON_PASSWORDS'                     , DIR_ETC_SECURITY . '_common.passwords.conf' );
    define( 'FILE_BANNED_HOSTS'                         , DIR_VAR_SPOOL_SECURITY . 'banned.hosts.conf' );

    // file delle regole del firewall applicativo, standard e del deploy, e degli indirizzi mai banditi
    define( 'FILE_FIREWALL_RULES'                       , DIR_ETC_SECURITY . '_firewall.rules.conf' );
    define( 'FILE_FIREWALL_RULES_CUSTOM'                , DIR_BASE . 'etc/security/firewall.rules.conf' );
    define( 'FILE_ALLOWED_HOSTS'                        , DIR_BASE . 'etc/security/allowed.hosts.conf' );

    // file della lista globale dei bandi: il token per segnalare al dataserver, la copia locale e il suo lock
    define( 'FILE_SECURITY_DATASERVER_TOKEN'            , DIR_BASE . 'etc/secret/dataserver.token' );
    define( 'FILE_SECURITY_GLOBAL_BANS'                 , DIR_VAR_SPOOL_SECURITY_GLOBAL . 'bandi.txt' );
    define( 'FILE_SECURITY_GLOBAL_BANS_LOCK'            , DIR_VAR_SPOOL_SECURITY_GLOBAL . 'bandi.lock' );

    // lock dell'importazione dallo spool, che un giro del cron tiene da _740.controller.php a _750.controller.php
    define( 'FILE_IMPORT_LOCK'                          , DIR_VAR_SPOOL_IMPORT . 'import.lock' );

    // file che contengono la release e la versione corrente del framework
    define( 'FILE_CURRENT_RELEASE'                      , DIR_ETC . '_current.release' );
    define( 'FILE_CURRENT_VERSION'                      , DIR_ETC . '_current.version' );

    // file di log per l'ultima esecuzione
    define( 'FILE_LATEST_CRON'                          , DIR_VAR_LOG_LATEST . 'cron.latest.log');
    define( 'FILE_LATEST_MYSQL'                         , DIR_VAR_LOG_LATEST . 'mysql.latest.log');
    define( 'FILE_LATEST_RUN'                           , DIR_VAR_LOG_LATEST . 'run.latest.log');
    define( 'FILE_LATEST_SITEMAP'                       , DIR_VAR_LOG_LATEST . 'sitemap.latest.log');

    // file per il controllo dell'aggiornamento
    define( 'FILE_LATEST_RELEASE'                       , path2custom( DIR_VAR ) . 'latest.release.conf' );
    define( 'FILE_LATEST_UPGRADE'                       , path2custom( DIR_VAR ) . 'latest.upgrade.conf' );
    define( 'FILE_LATEST_VERSION'                       , path2custom( DIR_VAR ) . 'latest.version.conf' );

    // file licenza
    define( 'FILE_LICENSE'                              , DIR_BASE . 'LICENSE.md' );

    // file per testo di prova
    define( 'FILE_LOREM'                                , DIR_ETC_COMMON . '_lorem.conf' );

    // file della documentazione
    //
    // I primi due sono la reference API generata da Doxygen; gli altri tre sono i documenti
    // generati da _src/_sh/_docs.build.sh per QUESTO progetto, e vivono nella meta' custom
    // perche' descrivono le sue personalizzazioni. Servono a _030.common.php per decidere se
    // il link va mostrato: quello che non e' stato generato non si linka.
    define( 'FILE_MANUAL_HTML'                          , DIR_USR_DOCS_BUILD_HTML . 'index.html' );
    define( 'FILE_MANUAL_PDF'                           , DIR_USR_DOCS_BUILD_LATEX . 'refman.pdf' );
    define( 'FILE_MANUAL_USER'                          , path2custom( DIR_USR_PAGES ) . 'manual/user/index.html' );
    define( 'FILE_MANUAL_DEV'                           , path2custom( DIR_USR_PAGES ) . 'manual/read/index.html' );
    define( 'FILE_MANUAL_QUICKSTART'                    , path2custom( DIR_USR_PAGES ) . 'quickstart/index.html' );

    // i tre documenti dello standard, generati da _src/_sh/_docs.build.sh --standard
    //
    // Vivono nella meta' STANDARD e sono pubblici di proposito: descrivono il framework e non
    // le personalizzazioni di un cliente, quindi _usr/_pages/ non e' protetta e il link del
    // template li puo' mostrare a chiunque — compreso l'utente dell'applicazione, che la
    // password dell'utente `docs` non ce l'ha. I tre qui sopra restano dietro Basic auth.
    define( 'FILE_MANUAL_USER_STANDARD'                 , DIR_USR_PAGES . '_manual/user/index.html' );
    define( 'FILE_MANUAL_DEV_STANDARD'                  , DIR_USR_PAGES . '_manual/read/index.html' );
    define( 'FILE_MANUAL_QUICKSTART_STANDARD'           , DIR_USR_PAGES . '_quickstart/index.html' );

    // marcatore di pubblicazione della reference: _usr/_docs/.htaccess apre le rotte /docs/ e
    // /docs/pdf solo dove questo file esiste, quindi l'esistenza del manuale non basta a
    // decidere se il link va mostrato ( vedi _030.common.php )
    define( 'FILE_MANUAL_PUBLIC'                        , DIR_VAR . 'docs.public.conf' );

    // configurazioni aggiuntive
    define( 'FILE_REDIRECT'                             , path2custom( DIR_ETC ) . 'redirect.csv' );

    // stato del login
    define( 'LOGIN_ERR_NO_DATA'                         , 'NODATA' );
    define( 'LOGIN_ERR_NO_CONNECTION'                   , 'NOCONNECTION' );
    define( 'LOGIN_ERR_NO_USER'                         , 'NOUSER' );
    define( 'LOGIN_ERR_WRONG_PW'                        , 'WRONGPW' );
    define( 'LOGIN_ERR_INACTIVE'                        , 'USERDOWN' );
    define( 'LOGIN_SUCCESS'                             , 'SUCCESS' );
    define( 'LOGIN_LOGGED'                              , 'LOGGED' );
    define( 'LOGIN_LOGOUT'                              , 'LOGOUT' );

    // livelli di controllo
    define( 'CONTROL_FILTERED'                          , 'FILTERED' );
    define( 'CONTROL_FULL'                              , 'FULL' );

    // azioni
    define( 'METHOD_DELETE'                             , 'DELETE' );       // cancellazione
    define( 'METHOD_GET'                                , 'GET' );          // lettura
    define( 'METHOD_PATCH'                              , 'PATCH' );        // aggiornamento
    define( 'METHOD_POST'                               , 'POST' );         // inserimento
    define( 'METHOD_PUT'                                , 'PUT' );          // modifica
    define( 'METHOD_REPLACE'                            , 'REPLACE' );      // rimpiazzo
    define( 'METHOD_UPDATE'                             , 'UPDATE' );       // aggiornamento

    // costanti per l'identificazione dei database
    define( 'DB_MYSQL'                                  , 'MYSQL' );
    define( 'DB_POSTGRESQL'                             , 'PGSQL' );
    define( 'DB_MSSQL'                                  , 'MSSQL' );

    // costanti che descrivono lo stato dell'output buffering
    define( 'OB_NON_ATTIVO'                             , 'NOOB'  );
    define( 'OB_ATTIVO'                                 , 'OB' );
    define( 'OB_ATTIVO_CON_GZIP'                        , 'OBGZ' );

    // costanti che descrivono il backend per le sessioni
    define( 'SESSION_APACHE'                            , 'SESS_APACHE'  );
    define( 'SESSION_FILESYSTEM'                        , 'SESS_FS'  );
    define( 'SESSION_REDIS'                             , 'SESS_REDIS' );
    define( 'SESSION_MEMCACHE'                          , 'SESS_MEMCACHE' );

    // costanti per il contenuto
    define( 'MIME_APPLICATION_JSON'                     , 'application/json' );
    define( 'MIME_APPLICATION_XML'                      , 'application/xml' );
    define( 'MIME_MULTIPART_FORM_DATA'                  , 'multipart/form-data' );
    define( 'MIME_TEXT_PLAIN'                           , 'text/plain' );
    define( 'MIME_TEXT_HTML'                            , 'text/html' );
    define( 'MIME_X_WWW_FORM_URLENCODED'                , 'application/x-www-form-urlencoded' );

    // costanti per la visualizzazione
    define( 'SHOW_ALWAYS'                               , 'SHOW_ALWAYS' );

    // costanti per l'encoding
    define( 'ENCODING_UTF8'                             , 'utf-8' );

    // costanti per l'I/O
    define( 'PHP_INPUT'                                 , 'php://input' );

    // costanti per gli ambienti di lavoro
    define( 'RUNNING_ON_LINUX'                          , 'LINUX' );
    define( 'RUNNING_ON_WINDOWS'                        , 'WINDOWS' );

    /**
     * inizializzazione dei log latest
     * ===============================
     * I file di log latest sono file di testo che contengono tutti i messaggi importanti relativi all'ultima esecuzione;
     * sono più dettagliati dei file di log normali e vengono utilizzati per il debug di fino dell'esecuzione del framework.
     * I file latest principali sono:
     * 
     * - var/log/latest/cron.latest.log
     * - var/log/latest/run.latest.log
     * - var/log/latest/mysql.latest.log
     * - var/log/latest/sitemap.latest.log
     * 
     * Per ulteriori dettagli sui latest log si veda la descrizione della funzione loggerLatest().
     * 
     */

    // stringa di inizializzazione
    $latestLogHeader = date( 'Y-m-d H:i:s' ) . ' ' . $_SERVER['REMOTE_ADDR'] . ' ' . ( $_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ) . ' -> ' . $_SERVER['REQUEST_URI'] . PHP_EOL;

    // inizializzazione del file cron.latest.log
    loggerLatest( $latestLogHeader, FILE_LATEST_CRON, 'w+' );

    // inizializzazione del file mysql.latest.log
    loggerLatest( $latestLogHeader, FILE_LATEST_MYSQL, 'w+' );

    // inizializzazione del file run.latest.log
    loggerLatest( $latestLogHeader, FILE_LATEST_RUN, 'w+' );

    // inizializzazione del file sitemap.latest.log
    loggerLatest( $latestLogHeader, FILE_LATEST_SITEMAP, 'w+' );

    /**
     * registrazione dell'accesso
     * ==========================
     * 
     * 
     */

    // registrazione dell'accesso al framework con PID di Apache
    logger( 'PID: ' . getmypid() . ' da ' . $_SERVER['REMOTE_ADDR'] . ' ' . logMaskSecrets( $_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ) . ' -> ' . logMaskSecrets( $_SERVER['REQUEST_URI'] ), 'access' );

    /**
     * inizializzazione dell'array di configurazione principale
     * ========================================================
     * Tutte le informazioni di configurazione e di lavoro del framework sono contenute nell'array associativo multidimensionale $cf.
     * Questo array viene popolato in due modi:
     * 
     * - file PHP standard (_scr/_config/_\<stage\>.\<factory\>.php) e controparte moduli (_mod/_\<modulo\>/_src/_config/_\<stage\>.\<factory\>.php)
     * - file PHP custom (src/config/\<stage\>.\<factory\>.php) e controparte moduli (mod/\<modulo\>/src/config/\<stage\>.\<factory\>.php)
     * 
     */

    // inizializzazione dell'array $cf
    if( ! isset( $cf ) ) {
        $cf = array();
    }

    /**
     * inizializzazione dell'array dei tempi di esecuzione
     * ===================================================
     * Questo array contiene tutti i tempi di esecuzione del framework, per scopo di debug e controllo performance. Per ulteriori
     * informazioni sul formato delle stringhe contenute nell'array si veda la documentazione della funzione timerCheck().
     * 
     */

    // inizializzazione dell'array $cf['speed']
    $cf['speed'] = array();

    /**
     * verifica dei requisiti dell'ambiente
     * ====================================
     * In questa sezione viene controllato che l'ambiente sia configurato correttamente e che tutti i requisiti minimi per il
     * funzionamento del framework siano soddisfatti.
     * 
     * inizializzazione dell'array dei requisiti dell'ambiente
     * -------------------------------------------------------
     * Questo array contiene i moduli di PHP necessari all'esecuzione del framework. Si tenga presente che GlisWeb dipende fortemente
     * da Composer, quindi oltre a sincerarsi di avere l'ambiente correttamente configurato è anche importante assicurarsi che
     * le librerie esterne siano installate e aggiornate. Sostanzialmente è sufficiente eseguire nella document root del deploy
     * i seguenti comandi:
     * 
     * ```
     * composer update
     * composer suggests | xargs -i composer require {}
     * ```
     * 
     * versioni di Debian
     * ------------------
     * Raccomandiamo di installare GlisWeb su Debian stable, per garantiere la massima compatibilità e sicurezza; tutti gli script di
     * amministrazione sono pensati per Debian e Ubuntu, quindi è possibile che su altre distribuzioni Linux o sistemi operativi non
     * funzionino correttamente - anche se si tratta di una funzionalità aggiuntiva, può semplificare parecchio la manutenzione quindi
     * consigliamo di non sottovalutarla.
     * 
     * versione | nome          | architetture              | supporto                  | tipo di supporto
     * ---------|---------------|---------------------------|---------------------------|-----------------------
     * 6        | Squeeze       | i386, amd64               | 02/06/2014 - 29/02/2016   | EOL
     * 7        | Wheezy        | i386, amd64, armel, armhf | 26/04/2016 - 31/05/2018   | EOL
     * 8        | Jessie        | i386, amd64, armel, armhf | 17/06/2018 - 30/06/2020   | EOL
     * 9        | Stretch       | i386, amd64, armel, armhf | 06/07/2020 - 30/06/2022   | EOL
     * 10       | Buster        | i386, amd64, armhf, arm64 | 01/08/2022 - 30/06/2024   | LTS
     * 11       | Bullseye      | i386, amd64, armhf, arm64 | 15/08/2024 - 30/06/2026   | future LTS
     * 12       | Bookworm      | i386, amd64, armhf, arm64 | 11/06/2026 - 30/06/2028   | future LTS
     * 
     * Vedi https://wiki.debian.org/LTS.
     * 
     * versioni di PHP
     * ---------------
     * Il framework cerca di mantenere la massima retrocompatibilità possibile, entro i limiti concessi dalla necessità di garantire
     * la sicurezza delle applicazioni.
     * 
     * versione | rilascio          | fine supporto         | supporto da GlisWeb
     * ---------|-------------------|-----------------------|-----------------------------------
     * 7.0      | 3 dicembre 2015   | 3 dicembre 2018       | deprecata
     * 7.1      | 1 dicembre 2016   | 1 dicembre 2019       | deprecata
     * 7.2      | 30 novembre 2017  | 30 novembre 2020      | deprecata
     * 7.3      | 6 dicembre 2018   | 6 dicembre 2021       | deprecata
     * 7.4      | 28 novembre 2019  | 28 novembre 2022      | deprecata
     * 8.0      | 26 novembre 2020  | 26 novembre 2023      | supportata
     * 8.1      | 25 novembre 2021  | 25 novembre 2024      | supportata
     * 8.2      | 8 dicembre 2022   | 8 dicembre 2025       | supportata
     * 8.3      | 23 novembre 2023  | 23 novembre 2026      | non testata
     * 
     * Vedi https://www.php.net/supported-versions.php.
     * 
     */

    // versione di PHP richiesta
    $cf['php']['required']['version'] = '7.0.0';        // rilasciata il 26 settembre 2019, fine supporto il 28 novembre 2022

    // versione di PHP suggerita
    $cf['php']['preferred']['version'] = '8.2.0';       // rilasciata l'8 dicembre 2022

    // moduli di PHP richiesti
    $cf['php']['required']['extensions'] = array(
        'curl',                                         // necessario per le chiamate REST
        'fileinfo',                                     // necessario per il recupero delle informazioni sui file
        'gd',                                           // necessario per la manipolazione delle immagini
        'json',                                         // necessario per la gestione dei dati in formato JSON
        'mysqli',                                       // necessario per la connessione ai database MySQL
        'redis',                                        // necessario per la connessione ai cache server Redis
        'tidy',                                         // necessario per la pulizia del codice HTML
        'yaml',                                         // necessario per la gestione dei dati in formato YAML
        'zip',                                          // necessario per la gestione dei file compressi in formato ZIP
        'memcached'                                     // necessario per la connessione ai cache server Memcached
    );

    // moduli di Apache2 richiesti
    $cf['apache']['required']['modules'] = array(
        'core',                                         // modulo core
        'mod_deflate',                                  // necessario per la compressione gzip
        'mod_expires',                                  // necessario per la gestione della cache lato client
        'mod_filter',                                   // necessario per la gestione dei filtri di output
        'mod_headers',                                  // necessario per la gestione degli header HTTP
        'mod_rewrite',                                  // necessario per il rewrite degli URL
        'mod_ssl'                                       // necessario per la gestione delle connessioni sicure
    );

    /**
     * esecuzione delle verifiche
     * --------------------------
     * Verifico che tutti i requisiti minimi per il funzionamento del framework siano soddisfatti.
     * 
     */

    // valorizzazione dell'ambiente corrente
    if (PHP_OS_FAMILY === 'Windows') {
        define( 'RUNNING_ON', RUNNING_ON_WINDOWS );
    } elseif (PHP_OS_FAMILY === 'Linux') {
        define( 'RUNNING_ON', RUNNING_ON_LINUX );
    } else {
        die( 'sistema operativo non supportato: ' . PHP_OS_FAMILY );
    }

    // controllo che la versione di PHP installata sia uguale o superiore a quella richiesta
    if( version_compare( PHP_VERSION, $cf['php']['required']['version'], '<' ) ) {
        die( 'la versione di PHP installata ('.PHP_VERSION.') è inferiore a quella richiesta ('.$cf['php']['required']['version'].')' );
    }

    // controllo che tutti i moduli di PHP necessari siano installati
    $cf['php']['required']['differences'] = array_diff( $cf['php']['required']['extensions'], get_loaded_extensions() );
    if( count( $cf['php']['required']['differences'] ) > 0 ) {
        die( 'alcuni moduli di PHP necessari non sono installati ('.implode( ', ', $cf['php']['required']['differences'] ).'), lanciare _lamp.setup.sh' );
    }

    // controllo che tutti i moduli di Apache necessari siano installati e attivi
    if( function_exists( 'apache_get_modules' ) != false ) {
        $cf['apache']['required']['differences'] = array_diff( $cf['apache']['required']['modules'], apache_get_modules() );
        if( count( $cf['apache']['required']['differences'] ) > 0 ) {
            die( 'alcuni moduli di Apache necessari non sono installati ('.implode( ', ', $cf['apache']['required']['differences'] ).'), lanciare _lamp.setup.sh o _nginx.setup.sh' );
        }
    }

    // controllo che le cartelle necessarie al funzionamento del framework esistano
    foreach( array( DIR_VAR, DIR_VAR_LOG, DIR_VAR_SITEMAP, DIR_TMP ) as $folder ) {
        if( checkPath( $folder ) == false ) {
            die( 'impossibile creare la cartella ' . $folder . ', lanciare _lamp.permissions.open.sh o _nginx.permissions.open.sh' );
        }
    }

    // controllo che il framework possa scrivere sulle cartelle necessarie al suo funzionamento
    foreach( array( DIR_VAR, DIR_VAR_LOG, DIR_VAR_SITEMAP, DIR_TMP ) as $folder ) {
        if( ! is_writeable( $folder ) ) {
            die( 'la cartella ' . $folder . ' non è scrivibile, lanciare _lamp.permissions.secure.sh o _nginx.permissions.secure.sh' );
        }
    }

    // controllo che la document root NON sia scrivibile
    if( is_writeable( DIR_BASE ) && RUNNING_ON === RUNNING_ON_LINUX ) {
        die( 'la cartella di installazione è scrivibile, lanciare _lamp.permissions.secure.sh o _nginx.permissions.secure.sh' );
    }

    // timer
    timerCheck( $cf['speed'], 'fine verifica requisiti ambiente' );

    // debug
    // die( print_r( apache_get_modules(), true ) );

    /**
     * inizializzazione dell'array di configurazione per il template manager
     * =====================================================================
     * Per evitare che dati importanti contenuti in $cf vengano esposti tramite il template manager, passiamo a quest'ultimo un sotto
     * insieme delle chiavi presenti in $cf; questo sotto insieme è l'array $ct-
     * 
     */

    // inizializzazione dell'array $ct
    if( ! isset( $ct ) ) {
        $ct = array();
    }

    /**
     * inclusione del firewall applicativo
     * ===================================
     * GlisWeb dispone di un basilare firewall applicativo (WAF) che filtra la $_REQUEST bloccando determinati indirizzi IP
     * e determinate parole; per ulteriori dettagli si veda la documentazione del file _src/_inc/_macro/_security.php
     * 
     */

    // filtro di sicurezza
    require DIR_SRC_INC_MACRO . '_security.php';

    // timer
    timerCheck( $cf['speed'], 'fine esecuzione firewall applicativo' );

    /**
     * inizializzazione del generatore di numeri casuali
     * =================================================
     * il motore di numeri casuali va inizializzato con un numero in modo da produrre risultati il più possibile casuali
     * vedi https://www.php.net/manual/en/function.mt-srand.php
     * 
     */

    // inizializzazione motore numeri casuali
    mt_srand( (int) ( microtime( true ) * 1000000 ) );

    // timer
    timerCheck( $cf['speed'], 'fine inizializzazione motore numeri casuali' );

    /**
     * avvio dell'output buffering
     * ===========================
     * L'output buffering è una tecnica per cui l'output viene stoccato in un buffer per poi essere
     * inviato tutto in una volta, eventualmente compresso, al client. Per ulteriori informazioni
     * si veda https://www.php.net/outcontrol
     *
     */

    // avvio dell'output buffer con compressione gzip se possibile, senza altrimenti
    if( ob_start( 'ob_gzhandler' ) ) {
        $cf['ob']['status']            = OB_ATTIVO_CON_GZIP;
    } elseif( ob_start() ) {
        $cf['ob']['status']            = OB_ATTIVO;
    } else {
        $cf['ob']['status']            = OB_NON_ATTIVO;
    }

    // timer
    timerCheck( $cf['speed'], 'fine avvio output buffering' );

    /** 
     * lettura dei file di configurazione Json/Yaml
     * ============================================
     * Esistono due livelli di configurazione tramite JSON/YAML, il secondo pensato per la configurazione dinamica
     * in ambiente containerizzato:
     *
     * - file di configurazione JSON/YAML (src/config.json o src/config.yaml)
     * - file di configurazione esterno JSON/YAML (src/config/ext/config.json o src/config/ext/config.yaml)
     * 
     * NOTA l'attuale strategia per unire il contenuto di più file di configurazione è array_replace_recursive() ma
     * in precedenza era array_merge_recursive(); è stata cambiata perché array_merge_recursive() non gestisce la
     * sovrapposizione delle chiavi numeriche, e il problema è che questo comportamento a volte è quello voluto e a
     * volte no; per ora teniamo array_replace_recursive() ma in caso di comportamenti anomali delle chiavi
     * numeriche bisogna tenere conto che il problema potrebbe essere qui.
     * 
     * protezione di username, password e altri dati sensibili
     * -------------------------------------------------------
     * Per evitare che password e altri dati sensibili vengano pubblicati sui repository, il framework prevede la
     * possibilità di creare oltre ai file config.json e config.yaml anche i file shadow.json e shadow.yaml; questi
     * file sono esclusi tramite .gitignore e vengono letti in aggiunta ai file di configurazione standard
     * sovrascrivendo i valori corrispondenti.
     * 
     */

    /** 
     * inizializzazione dell'array di configurazione esteso
     * ----------------------------------------------------
     * L'array $cx ha una struttura analoga e sovrapponibile all'array $cf (vedi sotto), e viene ricavato dai file
     * JSON o YAML di configurazione, per poi essere sovrapposto alle analoghe strutture dell'array $cf; in pratica
     * rende possibile la configurazione del framework tramite file di configurazione JSON/YAML.
     * 
     */

    // inizializzazione dell'array $cx
    if( ! isset( $cx ) ) {
        $cx = array();
    }

    /**
     * lettura dei file di configurazione
     * ----------------------------------
     * A questo punto il contenuto dei file di configurazione aggiuntivi viene letto e aggiunto all'array $cx.
     * 
     */

    // file di configurazione YAML da considerare nell'ordine
    $cf['config']['files']['yaml'][]    = path2custom( DIR_SRC_CONFIG_EXT . 'config.yaml' );
    $cf['config']['files']['yaml'][]    = path2custom( DIR_SRC_CONFIG_EXT . 'shadow.yaml' );
    $cf['config']['files']['yaml'][]    = path2custom( DIR_SRC . 'config.yaml' );
    $cf['config']['files']['yaml'][]    = path2custom( DIR_SRC . 'shadow.yaml' );

    // file aggiuntivi YAML
    $yamlConfigFiles = array_merge(
        glob( path2custom( DIR_SRC_CONFIG_EXT . 'config.*.yaml' ) ),
        glob( path2custom( DIR_SRC . 'config.*.yaml' ) )
    );

    // se sono presenti file YAML aggiuntivi
    if( is_array( $yamlConfigFiles ) ) {
        foreach( $yamlConfigFiles as $yamlConfigFile ) {
            $cf['config']['files']['yaml'][] = $yamlConfigFile;
        }
    }

    // file di configurazione JSON da considerare nell'ordine
    $cf['config']['files']['json'][]    = path2custom( DIR_SRC_CONFIG_EXT . 'config.json' );
    $cf['config']['files']['json'][]    = path2custom( DIR_SRC_CONFIG_EXT . 'shadow.json' );
    $cf['config']['files']['json'][]    = path2custom( DIR_SRC . 'config.json' );
    $cf['config']['files']['json'][]    = path2custom( DIR_SRC . 'shadow.json' );

    // file aggiuntivi JSON
    $jsonConfigFiles = array_merge(
        glob( path2custom( DIR_SRC_CONFIG_EXT . 'config.*.json' ) ),
        glob( path2custom( DIR_SRC . 'config.*.json' ) )
    );

    // se sono presenti file JSON aggiuntivi
    if( is_array( $jsonConfigFiles ) ) {
        foreach( $jsonConfigFiles as $jsonConfigFile ) {
            $cf['config']['files']['json'][] = $jsonConfigFile;
        }
    }

    // lettura del file di configurazione aggiuntivi YAML o JSON
    foreach( $cf['config']['files'] as $type => $configFiles ) {
        foreach( $configFiles as $configFile ) {
            if( file_exists( $configFile ) ) {
                $_raw = file_get_contents( $configFile );
                if( $_raw === false ) {
                    die( 'file di configurazione ' . $configFile . ' non leggibile (verificare i permessi)' );
                }
                switch( $type ) {
                    case 'yaml':
                        $cj = yaml_parse( $_raw );
                    break;
                    case 'json':
                        $cj = json_decode( $_raw, true );
                    break;
                }
                if( empty( $cj ) ) {
                    die( 'file di configurazione ' . $configFile . ' danneggiato' . ( $type === 'json' ? ': ' . json_last_error_msg() : '' ) );
                } else {
                    $cf['config']['read'][] = $configFile;
                    $cx = array_replace_recursive( $cx, $cj );
                }
            }
        }
    }

    // timer
    timerCheck( $cf['speed'], 'fine parsing dei file di configurazione' );

    /**
     * individuazione dei moduli attivi
     * ================================
     * I moduli attivi vengono individuati tramite due strategie mutuamente esclusive:
     * 
     * - dichiarazione esplicita di mods->active->array nei file di configurazione JSON/YAML
     * - presenza di una sotto cartella con il nome del modulo nella cartella mod/
     * 
     * L'elenco dei moduli attivi si viene alla fine a trovare in $cf['mods']['active']['array'] e
     * a partire da questo array viene poi creato l'elenco statico $cf['mods']['active']['string']
     * 
     * struttura della configurazione
     * ------------------------------
     * chiave                                | dettagli
     * --------------------------------------|----------------------------------------------------------------------
     * mods.active.array                     | array dei nomi dei moduli attivi, senza underscore ( AN000.anagrafica );
     *                                       | se c'è, sostituisce per intero la scansione della cartella mod/
     *
     * ad esempio in src/config.json:
     *
     * "mods": {
     *     "active": {
     *         "array": [ "AN000.anagrafica", "CT000.contatti" ]
     *     }
     * }
     *
     * NOTA la chiave si legge solo da $cx, cioè dai file di configurazione del deploy, prima che vengano letti quelli
     * dei moduli: un mod/<modulo>/src/config.yaml non può attivare o spegnere moduli. Senza la chiave i moduli attivi
     * sono le sottocartelle di mod/. La chiave string, la costante MODULI_ATTIVI e
     * le costanti DIR_MOD_ATTIVI_* sono derivate dall'array e non si configurano; per sapere se un modulo è attivo si
     * usa checkMod(). Un modulo attivo vuole comunque il suo schema nel database.
     * 
     */

    // array dei moduli attivi
    if( isset( $cx['mods']['active']['array'] ) ) {
        $cf['mods']['active']['array']                  = $cx['mods']['active']['array'];
    } elseif( file_exists( path2custom( DIR_MOD ) ) ) {
        $cf['mods']['active']['array']                  = scandir2array( path2custom( DIR_MOD ) );
    } else {
        $cf['mods']['active']['array']                  = array();
    }

    // stringa dei moduli attivi
    $cf['mods']['active']['string']                     = implode( ',', $cf['mods']['active']['array'] );

    // moduli attivi
    define( 'MODULI_ATTIVI'                             , $cf['mods']['active']['string'] );
    define( 'DIR_MOD_ATTIVI'                            , DIR_MOD . '_{' . MODULI_ATTIVI . '}/' );
    define( 'DIR_MOD_ATTIVI_SRC_API_JOB'                , DIR_MOD_ATTIVI . '_src/_api/_job/' );
    define( 'DIR_MOD_ATTIVI_SRC_API_TASK'               , DIR_MOD_ATTIVI . '_src/_api/_task/' );
    define( 'DIR_MOD_ATTIVI_SRC_INC_CONTROLLERS'        , DIR_MOD_ATTIVI . '_src/_inc/_controllers/' );
    define( 'DIR_MOD_ATTIVI_SRC_INC_MACRO'              , DIR_MOD_ATTIVI . '_src/_inc/_macro/' );
    define( 'DIR_MOD_ATTIVI_SRC_LIB'                    , DIR_MOD_ATTIVI . '_src/_lib/' );
    define( 'DIR_MOD_ATTIVI_SRC_TWIG'                   , DIR_MOD_ATTIVI . '_src/_twig/' );
    define( 'DIR_MOD_ATTIVI_ETC_DICTIONARIES'           , DIR_MOD_ATTIVI . '_etc/_dictionaries/' );

    // collego $ct
    $ct['mods']                                         = &$cf['mods'];

    // un file di un modulo non attivo non si esegue: le regole del .htaccess per api/, task/, report/, status/
    // e print/ guardano solo se il file esiste, e un deploy che attiva i moduli con mods.active.array ha in _mod/
    // anche quelli spenti; CRON_RUNNING e INCLUDE_SUBDIR non c'entrano, perche' lo script eseguito e' _cron.php
    if( isset( $_SERVER['SCRIPT_FILENAME'] ) ) {
        $_script = realpath( $_SERVER['SCRIPT_FILENAME'] );
        $_mod = realpath( DIR_MOD );
        if( $_script !== false && $_mod !== false && strpos( $_script, $_mod . '/_' ) === 0 ) {
            $_modulo = strtok( substr( $_script, strlen( $_mod ) + 2 ), '/' );
            if( ! in_array( $_modulo, $cf['mods']['active']['array'], true ) ) {
                http_response_code( 404 );
                die();
            }
        }
    }

    // timer
    timerCheck( $cf['speed'], 'fine scansione dei moduli attivi' );

    /**
     * configurazione dei moduli attivi
     * ================================
     * 
     */

    // inclusione configurazione moduli
    foreach( $cf['mods']['active']['array'] as $modulo ) {

        if( file_exists( path2custom( DIR_MOD . $modulo . '/src/config.yaml' ) ) ) {
            $_raw = file_get_contents( path2custom( DIR_MOD . $modulo . '/src/config.yaml' ) );
            if( $_raw === false ) {
                die( 'file di configurazione ' . path2custom( DIR_MOD . $modulo . '/src/config.yaml' ) . ' non leggibile (verificare i permessi)' );
            }
            $cm = yaml_parse( $_raw );
            if( is_array( $cm ) ) {
                $cx = array_replace_recursive( $cx, $cm );
                $cf['config']['read'][] = path2custom( DIR_MOD . $modulo . '/src/config.yaml' );
            } else {
                die( 'file di configurazione ' . path2custom( DIR_MOD . $modulo . '/src/config.yaml' ) . ' danneggiato' );
            }
            if( file_exists( path2custom( DIR_MOD . $modulo . '/src/shadow.yaml' ) ) ) {
                $_raw = file_get_contents( path2custom( DIR_MOD . $modulo . '/src/shadow.yaml' ) );
                if( $_raw === false ) {
                    die( 'file di configurazione ' . path2custom( DIR_MOD . $modulo . '/src/shadow.yaml' ) . ' non leggibile (verificare i permessi)' );
                }
                $cm = yaml_parse( $_raw );
                if( is_array( $cm ) ) {
                    $cx = array_replace_recursive( $cx, $cm );
                    $cf['config']['read'][] = path2custom( DIR_MOD . $modulo . '/src/shadow.yaml' );
                } else {
                    die( 'file di configurazione ' . path2custom( DIR_MOD . $modulo . '/src/shadow.yaml' ) . ' danneggiato' );
                }
            }
        } elseif( file_exists( path2custom( DIR_MOD . $modulo . '/src/config.json' ) ) ) {
            $_raw = file_get_contents( path2custom( DIR_MOD . $modulo . '/src/config.json' ) );
            if( $_raw === false ) {
                die( 'file di configurazione ' . path2custom( DIR_MOD . $modulo . '/src/config.json' ) . ' non leggibile (verificare i permessi)' );
            }
            $cm = json_decode( $_raw, true );
            if( is_array( $cm ) ) {
                $cx = array_replace_recursive( $cx, $cm );
                $cf['config']['read'][] = path2custom( DIR_MOD . $modulo . '/src/config.json' );
            } else {
                die( 'file di configurazione ' . path2custom( DIR_MOD . $modulo . '/src/config.json' ) . ' danneggiato: ' . json_last_error_msg() );
            }
            if( file_exists( path2custom( DIR_MOD . $modulo . '/src/shadow.json' ) ) ) {
                $_raw = file_get_contents( path2custom( DIR_MOD . $modulo . '/src/shadow.json' ) );
                if( $_raw === false ) {
                    die( 'file di configurazione ' . path2custom( DIR_MOD . $modulo . '/src/shadow.json' ) . ' non leggibile (verificare i permessi)' );
                }
                $cm = json_decode( $_raw, true );
                if( is_array( $cm ) ) {
                    $cx = array_replace_recursive( $cx, $cm );
                    $cf['config']['read'][] = path2custom( DIR_MOD . $modulo . '/src/shadow.json' );
                } else {
                    die( 'file di configurazione ' . path2custom( DIR_MOD . $modulo . '/src/shadow.json' ) . ' danneggiato: ' . json_last_error_msg() );
                }
            }
        }

    }

    /**
     * inclusione dei file di libreria
     * ===============================
     * La strategia di inclusione dei files di libreria (contenenti costanti e funzioni) è molto
     * semplice. Per prima cosa viene generato un elenco dei files di libreria presenti nella parte
     * standard del framework, dopodiché per ognuno di essi viene verificata l'eventuale esistenza
     * di un corrispondente file locale. Se il file locale esiste, è incluso; diversamente, viene
     * incluso il file standard.
     *
     * Questo significa che, se si desidera riscrivere una specifica funzione del framework standard,
     * è necessario copiare comunque l'intera libreria in locale altrimenti le altre funzioni non
     * verrebbero trovate.
     *
     * Le librerie del framework sono divise in tools e utils. Le librerie di tipo tools sono
     * utilizzabili indipendentemente dal framework stesso, mentre le librerie di tipo utils sono
     * legate alle logiche interne del framework (tipicamente all'array $cf) e pertanto non possono
     * essere utilizzate indipendentemente da esso.
     * 
     */

    // ricerca dei file di libreria
    $arrayLibrerieBase          = glob( DIR_SRC_LIB . '_*.*.php' );
    $arrayLibrerieModuli        = glob( DIR_MOD_ATTIVI_SRC_LIB . '_*.*.php', GLOB_BRACE );
    $cf['library']['files']     = array_unique( array_merge( $arrayLibrerieBase , $arrayLibrerieModuli ) );

    // inclusione dei files di libreria
    foreach( $cf['library']['files'] as $libreria ) {
        $locale = path2custom( $libreria );
        $aggiuntiva = str_replace( '.php', '.add.php', $locale );
        if( file_exists( $locale ) ) {
            loggerLatest( 'inclusione libreria: ' . $locale );
            require $locale;
            timerCheck( $cf['speed'], $locale );
        } else {
            loggerLatest( 'inclusione libreria: ' . $libreria );
            require $libreria;
            timerCheck( $cf['speed'], $libreria );
        }
        if( file_exists( $aggiuntiva ) ) {
            loggerLatest( 'inclusione libreria: ' . $aggiuntiva );
            require $aggiuntiva;
            timerCheck( $cf['speed'], $aggiuntiva );
        }
    }

    // timer
    timerCheck( $cf['speed'], 'fine inclusione files di libreria' );

    /**
     * inclusione dei file di libreria esterni
     * =======================================
     * Il framework gestisce le librerie esterne tramite composer; le librerie vengono installate
     * nella sottocartella _src/_lib/_external/ che sostituisce la classica cartella vendor/ di
     * composer in modo da semplificarne la distribuzione tramite FTP.
     * 
     * librerie esterne utilizzate dal framework
     * -----------------------------------------
     * 
     * TODO documentare con una tabella le librerie esterne (vedi composer.json)
     * 
     */

    // inclusione delle librerie esterne
    if( file_exists( FILE_AUTOLOAD ) ) {
        require FILE_AUTOLOAD;
        timerCheck( $cf['speed'], FILE_AUTOLOAD );
    } else {
        die( 'autoload mancante, eseguire composer update' );
    }

    /**
     * inclusione dei files dei runlevel
     * =================================
     * Per l'inclusione dei files dei runlevels viene utilizzata una strategia differente rispetto
     * a quella utilizzata per le librerie; se il file locale è presente, questo viene incluso dopo
     * il file standard.
     *
     * Questo significa che se si desidera modificare il valore di una o più variabili presenti in
     * un file dei runlevels standard non è necessario copiare in locale tutte le variabili presenti
     * in standard, ma soltanto quelle modificate. Non è ovviamente possibile ridefinire in questo
     * modo le costanti.
     *
     * La struttura dei file dei runlevels costituisce l'impalcatura del framework; vengono cercati
     * tutti i file presenti nella sottocartella _src/_config/ e nella sua controparte custom src/config/
     * in ordine per nome di file; per questa ragione i file dei runlevels iniziano con un numero,
     * per garantirne l'esecuzione in ordine controllato.
     *
     * Il framework utilizza due array principali per archiviare la configurazione. L'array $cf contiene
     * i dati visibili soltanto al framework, mentre l'array $ct condiene una copia di parte dell'array $cf
     * e viene passato a eventuali template manager per la costruzione delle pagine. Questo argomento
     * viene approfondito più avanti.
     *
     * organizzazione dei file dei runlevel
     * ------------------------------------
     * I files dei runlevels del framework sono suddivisi in sezioni (runlevels) identificate dalla cifra delle
     * centinaia, come si vede nella seguente tabella:
     *
     * sezione     | descrizione
     * ------------|---------------------------------------------------------------------------------------------
     * 000         | configurazioni iniziali del framework e del deploy corrente
     * 100         | configurazioni delle sorgenti dati (database, ecc.)
     * 200         | configurazioni relative al login agli utenti, all'utente corrente e ai permessi
     * 300         | configurazioni relative alle pagine del sito
     * 400         | configurazioni relative all'URL rewriting
     * 500         | configurazioni relative alla comunicazione con i servizi esterni (posta, ecc.)
     * 600         | configurazioni relative a piattaforme di terze parti
     * 700         | configurazioni relative all'importazione, all'elaborazione e all'esportazione dei dati
     * 800         | -
     * 900         | configurazioni varie (sitemap, privacy, debug...)
     *
     * factory dei file dei runlevel
     * -----------------------------
     * I file dei runlevels sono raggruppati, oltre che in runlevel, in factory che ne determinano il ruolo:
     * 
     * factory      | descrizione
     * -------------|---------------------------------------------------------------------------------------
     * debug        | configurazioni relative al debug e allo sviluppo
     * site         | configurazioni relative ai siti e al sito corrente
     * 
     * ordine di inclusione dei files dei runlevel
     * -------------------------------------------
     * I file dei runlevels vengono inclusi nell'ordine indicato dal nome, con precedenza ai file
     * standard in modo da dare la possibilità ai file custom di ridefinire i valori standard, e con
     * priorità al modulo base rispetto ai moduli aggiuntivi per dare la possibilità ai moduli aggiuntivi
     * di ridefinire i valori base. Ricapitolando l'ordine è:
     * 
     * - file standard base
     * - file custom base
     * - file standard moduli
     * - file custom moduli
     * 
     * Se accanto al file custom esiste la sua versione .alt.php (ad esempio src/config/750.controller.alt.php
     * per il base, oppure mod/<modulo>/src/config/750.controller.alt.php per un modulo), questa viene inclusa
     * IN SOSTITUZIONE DI file standard e file custom dello stesso livello, coerentemente con quanto descritto
     * per la logica di customizzazione; la sostituzione vale separatamente per il base e per ogni modulo.
     * 
     * Comprendere l'ordine in cui vengono inclusi i file è essenziale per poter customizzare il framework,
     * quindi si consiglia di prestare particolare attenzione a questa sezione e studiarne bene il contenuto.
     *
     */

    // richiesta esplicita di esecuzione runlevel
    if( isset( $cf['runlevels']['run'] ) ) {
        $lvls2run = '{' . implode( ',', $cf['runlevels']['run'] ) . '}*';
    } else {
        $lvls2run = '*';
    }

    // filtri per runlevels
    if( ! isset( $cf['lvls']['skip'] ) ) {
        $cf['lvls']['skip'] = array();
    }

    // ricerca dei files dei runlevels standard
    $cf['runlevel']['files'] = glob( DIR_SRC_CONFIG . '_' . $lvls2run . '.*.php', GLOB_BRACE );

    // ordinamento dei file trovati
    sort( $cf['runlevel']['files'] );

    // inclusione dei files dei runlevels
    foreach( $cf['runlevel']['files'] as $runLvlFile ) {

        // controparte locale
        $locale = path2custom( $runLvlFile );

        // controparte alternativa
        $alternativa = str_replace( '.php', '.alt.php', $locale );

        // calcolo runlevel
        $lvls = explode( '.', basename( $locale ) );
        $lvl = array_shift( $lvls );

        // salto i runlevel specificati
        if( ! in_array( $lvl, $cf['lvls']['skip'] ) ) {

            // se esiste il file alternativo, sostituisce standard e locale
            if( file_exists( $alternativa ) ) {

                // inclusione file alternativo
                if( is_readable( $alternativa ) ) {
                    loggerLatest( 'inizio: ' . $alternativa );
                    require $alternativa;
                    timerCheck( $cf['speed'], $alternativa );
                    loggerLatest( 'completato: ' . $alternativa );
                } else {
                    loggerLatest( 'impossibile leggere il file ' . $alternativa );
                }

            } else {

                // inclusione file standard
                if( is_readable( $runLvlFile ) ) {
                    loggerLatest( 'inizio: ' . $runLvlFile );
                    require $runLvlFile;
                    timerCheck( $cf['speed'], $runLvlFile );
                    loggerLatest( 'completato: ' . $runLvlFile );
                } else {
                    loggerLatest( 'impossibile leggere il file ' . $runLvlFile );
                }

                // inclusione file locale
                if( file_exists( $locale ) ) {
                    if( is_readable( $locale ) ) {
                        loggerLatest( 'inizio: ' . $locale );
                        require $locale;
                        timerCheck( $cf['speed'], $locale );
                        loggerLatest( 'completato: ' . $locale );
                    } else {
                        loggerLatest( 'impossibile leggere il file ' . $locale );
                    }
                }

            }

            // controparte moduli
            $moduli = glob( str_replace( DIR_BASE, DIR_MOD_ATTIVI, $runLvlFile ), GLOB_BRACE );

            // inclusione controparte moduli
            foreach( $moduli as $modulo ) {

                // controparte modulo locale
                $locale = path2custom( $modulo );

                // controparte modulo alternativa
                $alternativa = str_replace( '.php', '.alt.php', $locale );

                // se esiste il file alternativo, sostituisce standard e locale del modulo
                if( file_exists( $alternativa ) ) {

                    // inclusione file alternativo di modulo
                    if( is_readable( $alternativa ) ) {
                        loggerLatest( 'inizio: ' . $alternativa );
                        require $alternativa;
                        timerCheck( $cf['speed'], $alternativa );
                        loggerLatest( 'completato: ' . $alternativa );
                    } else {
                        loggerLatest( 'impossibile leggere il file ' . $alternativa );
                    }

                } else {

                    // inclusione file di modulo
                    if( is_readable( $modulo ) ) {
                        loggerLatest( 'inizio: ' . $modulo );
                        require $modulo;
                        timerCheck( $cf['speed'], $modulo );
                        loggerLatest( 'completato: ' . $modulo );
                    } else {
                        loggerLatest( 'impossibile leggere il file ' . $modulo );
                    }

                    // inclusione controparte modulo locale
                    if( file_exists( $locale ) ) {
                        if( is_readable( $locale ) ) {
                            loggerLatest( 'inizio: ' . $locale );
                            require $locale;
                            timerCheck( $cf['speed'], $locale );
                            loggerLatest( 'completato: ' . $locale );
                        } else {
                            loggerLatest( 'impossibile leggere il file ' . $locale );
                        }
                    }

                }

            }

        }

    }

    // timer
    timerCheck( $cf['speed'], 'fine inclusione dei file dei runlevel' );
