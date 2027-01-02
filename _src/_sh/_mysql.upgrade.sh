#!/bin/bash

## AGGIORNAMENTO DEL DATABASE CON LE PATCH, DA RIGA DI COMANDO
#
# Applica al database del profilo le patch di _usr/_database/_patch/ ( e di usr/database/patch/,
# se il progetto ne ha ) che non ha ancora ricevuto, con le stesse regole del task
# /task/mysql.patch ( _src/_api/_task/_mysql.patch.php ): e' il modo di farlo senza browser e
# senza una sessione con il privilegio GESTIONE_MYSQL, cioe' da una shell o da uno script di
# deploy. Su un database vuoto le patch lo creano da zero, esattamente come fa il task.
#
# STORIA. Lo script nasce nel 2021 per un meccanismo che non c'e' piu': esportava dati e
# struttura, faceva DROP DATABASE senza chiedere, lo ricreava e ricaricava
# _usr/_database/mysql.schema.sql e mysql.data.sql. Quei due file sono stati sostituiti dalle
# patch numerate, e lo script e' rimasto a dire «cartella non trovata». Il 29/09/2026 e' stato
# riscritto sul meccanismo attuale. Le patch sono incrementali, quindi per aggiornare non serve
# piu' cancellare niente: questo script NON fa DROP DATABASE in nessun caso.
#
# COME LEGGE LE PATCH. Non lo sa: lo chiede alle funzioni mysqlPatch...() di
# _src/_lib/_mysql.tools.php, le stesse che usano il task e _database.rebuild.check.sh, e che si
# possono includere senza il bootstrap del framework. Un marcatore `-- | <livello>` apre una patch,
# le righe che seguono ( commenti esclusi ) si accumulano e ogni patch e' UNA sola query; si applica
# solo cio' che sta sopra il livello registrato in __patch__, si registra ogni patch eseguita e ci
# si ferma al primo errore. Fino al 29/09/2026 queste regole erano copiate qui, nel task e in
# _database.rebuild.check.sh, e le tre copie si comportavano in modo diverso.
#
# uso: _mysql.upgrade.sh <STATO> [ --server <nome> ] [ --si ] [ --senza-backup ] [ --fino <livello> ]
#                        [ --rinomine-ok | --rinomine-stop ]
#
#   STATO           DEV | TEST | PROD
#   --server        il server del profilo su cui lavorare, se non e' il primo
#   --si            applica davvero; senza, elenca le patch che applicherebbe e non tocca niente
#   --senza-backup  salta il dump preventivo ( sconsigliato: serve dove il dump lo ha appena fatto
#                   qualcun altro, ad esempio _backup.nightly.sh )
#   --fino          applica le patch fino a questo livello compreso, e non oltre: per smaltire un
#                   arretrato fermandosi prima di una patch che chiede di guardare il deploy, come la
#                   conversione degli id ( _202609301900.id.numerici.sql: --fino 202609301859 )
#   --rinomine-ok   applica anche se il codice del deploy cita ancora un nome che le patch rinominano o tolgono
#   --rinomine-stop in quel caso non applica niente ed esce con errore
#
# LA GUARDIA SULLE RINOMINE. Prima di applicare si guarda quali tabelle e colonne le patch rinominano o tolgono
# ( mysqlPatchVanishing() ) e si cercano i loro nomi vecchi nel codice del deploy ( mysqlPatchVanishingCited() ):
# una patch che rinomina passa senza errori, e la query che usa ancora il nome vecchio fallisce dopo, in
# produzione. I file trovati si elencano come ATTENZIONE. Con --si, lanciato da un terminale, lo script chiede se
# proseguire; senza terminale ( l'aggiornamento notturno di _gw.upgrade.sh ) avvisa e prosegue, a meno di
# --rinomine-stop. E' un indizio, non una prova: il nome puo' essere una lettura di compatibilita' voluta.
#
# DOPO LE PATCH riesegue i file base di procedure, viste, statiche e report se sono cambiati dall'ultima volta
# ( impronte md5 nella tabella __canone__ ): e' una deroga voluta da Fabio il 04/11/2026 al principio "ai deploy
# arrivano solo le patch", perche' dal 26/10 le patch non creano viste e i file base non arrivavano mai. Si saltano
# gli oggetti che il progetto ridefinisce in usr/database/owned/ ( o ancora in patch/ ), si riprova al giro dopo
# se qualcosa fallisce, e con --fino non si ricarica niente ( lo schema resterebbe a meta' ). Dettaglio in mysqlPatchReload() di
# _src/_lib/_mysql.tools.php e in 300.database.md, *il ricaricamento dei file base*.
# Le statiche che il ricaricamento crea nascono vuote: subito dopo si popolano a lotti quelle vuote accanto a una
# tabella con righe ( fillStaticViews(), dal 16/11/2026 ), le altre si elencano come saltate.
#
# PRIMA DI APPLICARE fa un dump del database nella cartella dei backup del progetto, un livello
# sopra la document root, con lo stesso nome e la stessa rotazione dei dump di _backup.nightly.sh.
# Se il dump non riesce non applica niente.
#
# Lo STATO va detto, come in _backup.nightly.sh: in shell non c'e' alcuna richiesta HTTP, quindi la
# regola del bootstrap ( ricavare SITE_STATUS dall'HTTP_HOST ) non si puo' applicare. Meglio dirlo
# che indovinarlo: una patch applicata all'ambiente sbagliato non si ritira.
#
# NOTA sulle credenziali: si leggono da src/shadow.json e src/config.json, cioe' dalla stessa fonte
# del framework, con shadow che vince su config. Stesso schema di _backup.nightly.sh. La password
# non passa mai dalla riga di comando: a mysqldump arriva con MYSQL_PWD, alla connessione per le
# patch direttamente da PHP.

## livelli per la root del sito
RL="../../"

## directory corrente
cd $(dirname "$0") || exit 1

## libreria di funzioni
. ./_lib/_functions.sh

## servono i privilegi di root: si legge shadow.json e si scrive fuori dalla document root
check-root

## dalla cartella degli script alla document root
cd $RL || exit 1
DOCROOT=$( pwd )

## la cartella dei backup, la stessa di _backup.nightly.sh
DEST=$( dirname "$DOCROOT" )/$BACKUP_SUBDIR

## argomenti
STATO=""
SERVER=""
ESEGUI=0
BACKUP=1
FINO=""
RINOMINE=""

while [ $# -gt 0 ]; do
    case "$1" in
        --server)       SERVER="$2"; shift 2 ;;
        --si)           ESEGUI=1; shift ;;
        --senza-backup) BACKUP=0; shift ;;
        --fino)         FINO="$2"; shift 2 ;;
        --rinomine-ok)  RINOMINE="ok"; shift ;;
        --rinomine-stop) RINOMINE="stop"; shift ;;
        *)              [ -z "$STATO" ] && STATO="$1"; shift ;;
    esac
done

if [ -z "$STATO" ]; then
    echo "uso: $( basename $0 ) <DEV|TEST|PROD> [ --server <nome> ] [ --si ] [ --senza-backup ] [ --fino <livello> ] [ --rinomine-ok | --rinomine-stop ]"
    exit 1
fi

## la guardia sulle rinomine chiede conferma solo a chi e' davanti a un terminale: il PHP legge lo script da stdin
[ -t 0 ] && TTY=1 || TTY=0

## i dump non devono essere leggibili da chiunque abbia una shell
umask 027

echo "patch del database in $DOCROOT ( stato $STATO )"
[ "$ESEGUI" = "1" ] && echo "  MODO: esecuzione" || echo "  MODO: solo elenco ( aggiungi --si per applicare )"
echo

# NOTA da root PHP_ROOT_OK scavalca la guardia della CLI ( vedi _usr/_docs/_read/218.file.script.md ), che
# altrimenti fermerebbe il PHP qui sotto e _deploy.run.sh, con deploy-mysql-patch, farebbe rollback; e' messo
# qui e non nei chiamanti perche' copra tutti ( _gw.upgrade.sh, _deploy.run.sh, il lancio a mano; stesso
# precedente in _docs.build.sh e _codeception.run.sh )
PHP_ROOT_OK=1 php -d error_reporting=E_ALL -- "$DOCROOT" "$STATO" "$SERVER" "$ESEGUI" "$BACKUP" "$DEST" "$FINO" "$RINOMINE" "$TTY" <<'PHP'
<?php

    list( , $docroot, $stato, $server, $esegui, $backup, $dest, $fino, $rinomine, $tty ) = $argv;

    // le regole delle patch: lettura, livello, esecuzione
    require_once $docroot . '/_src/_lib/_mysql.tools.php';

    // la popolazione delle statiche vuote ( fillStaticViews() ) passa da mysqlQuery() e syncStaticView(), che
    // vogliono le funzioni di log e di cronometro del bootstrap: qui non c'e', quindi le si definisce minime, coi
    // soli errori a video ( _src/_config.php per le originali )
    if( ! defined( 'FILE_LATEST_MYSQL' ) ) { define( 'FILE_LATEST_MYSQL', NULL ); }
    if( ! function_exists( 'logger' ) ) {
        function logger( $m, $f = 'core', $l = LOG_DEBUG ) {
            if( $l <= LOG_ERR ) { echo '  ' . $f . ': ' . str_replace( '§', PHP_EOL . '    ', $m ) . PHP_EOL; }
        }
    }
    if( ! function_exists( 'loggerLatest' ) ) { function loggerLatest( $m, $l = NULL, $w = 'a+' ) { } }
    if( ! function_exists( 'timerNow' ) ) { function timerNow() { return microtime( true ); } }
    if( ! function_exists( 'timerDiff' ) ) {
        function timerDiff( $s, $n = NULL ) { return ( ( $n === NULL ) ? timerNow() : $n ) - $s; }
    }
    if( ! function_exists( 'print_l' ) ) { function print_l( $a ) { return print_r( $a, true ); } }

    // lettura della configurazione: come il framework, sia il .json sia il .yaml ( il secondo vince );
    // un deploy configurato solo in YAML, come glistest, prima risultava senza server
    function carica( $base ) {
        $r = array();
        $j = ( is_readable( $base . '.json' ) ) ? json_decode( file_get_contents( $base . '.json' ), true ) : NULL;
        if( is_array( $j ) ) { $r = array_replace_recursive( $r, $j ); }
        $y = NULL;
        if( is_readable( $base . '.yaml' ) ) {
            // senza l'estensione yaml il file si saltava in silenzio, e un deploy configurato in YAML
            // risultava senza server ( "nessun server dichiarato" ), che non dice la causa
            if( ! function_exists( 'yaml_parse_file' ) ) {
                echo '  ERRORE: c\'e\' src/' . basename( $base ) . '.yaml ma PHP non ha l\'estensione yaml per leggerlo, lanciare _lamp.setup.sh' . PHP_EOL;
                exit( 1 );
            }
            $y = yaml_parse_file( $base . '.yaml' );
        }
        if( is_array( $y ) ) { $r = array_replace_recursive( $r, $y ); }
        return $r;
    }

    $cf = carica( $docroot . '/src/config' );
    $sh = carica( $docroot . '/src/shadow' );

    // fusione minima, come fa il framework: shadow vince su config
    $servers = $cf['mysql']['servers'] ?? array();
    foreach( $sh['mysql']['servers'] ?? array() as $k => $v ) {
        $servers[ $k ] = array_replace( $servers[ $k ] ?? array(), $v );
    }

    // il profilo dichiara quali server usare per questo stato
    $nomi = (array) ( $cf['mysql']['profiles'][ $stato ]['servers'] ?? array() );
    if( empty( $nomi ) ) {
        echo '  ERRORE: nessun server dichiarato in mysql.profiles.' . $stato . PHP_EOL;
        exit( 1 );
    }

    // il server su cui lavorare
    if( empty( $server ) ) {
        $server = reset( $nomi );
    } elseif( ! in_array( $server, $nomi ) ) {
        echo '  ERRORE: il server ' . $server . ' non fa parte di mysql.profiles.' . $stato . PHP_EOL;
        exit( 1 );
    }

    $s = $servers[ $server ] ?? array();
    if( empty( $s['db'] ) ) {
        echo '  ERRORE: il server ' . $server . ' non dichiara un database' . PHP_EOL;
        exit( 1 );
    }

    $addr = ( ! empty( $s['address'] ) ) ? $s['address'] : '127.0.0.1';
    $port = ( ! empty( $s['port'] ) ) ? (int) $s['port'] : 3306;
    $user = ( ! empty( $s['username'] ) ) ? $s['username'] : 'root';
    $pasw = $s['password'] ?? '';

    echo '  database ' . $s['db'] . ' su ' . $addr . ' ( server ' . $server . ' )' . PHP_EOL;

    // gli errori si leggono da mysqli_errno(), come nel task
    mysqli_report( MYSQLI_REPORT_OFF );

    // la connessione si apre qui e si riapre dopo il dump preventivo, quindi sta in una funzione
    $connetti = function() use ( $addr, $user, $pasw, $s, $port ) {

        $cn = mysqli_init();
        mysqli_options( $cn, MYSQLI_OPT_CONNECT_TIMEOUT, 6 );
        if( ! @mysqli_real_connect( $cn, $addr, $user, $pasw, $s['db'], $port ) ) {
            echo '  ERRORE: connessione non riuscita: ' . mysqli_connect_errno() . ' ' . mysqli_connect_error() . PHP_EOL;
            exit( 1 );
        }

        // stessa collation della connessione del framework ( _src/_config/_125.mysql.php )
        mysqli_set_charset( $cn, 'utf8' );
        mysqli_query( $cn, 'SET NAMES utf8mb4 COLLATE utf8mb4_general_ci' );

        return $cn;

    };

    $cn = $connetti();

    // livello di patch del database; senza tabella __patch__ il database e' da creare
    $patchLevel = mysqlPatchLevel( $cn );
    if( $patchLevel === false ) {
        echo '  ERRORE: livello di patch illeggibile: ' . mysqli_errno( $cn ) . ' ' . mysqli_error( $cn ) . PHP_EOL;
        exit( 1 );
    }
    $livelloIniziale = $patchLevel;

    echo '  livello di patch attuale: ' . $patchLevel . PHP_EOL;

    // un database pieno senza patch, o anteriore al canone, non si aggiorna con le patch: lo si lascerebbe a meta'
    // le segnalazioni partono qui: il controllo vi aggiunge i buchi sotto il livello, la lettura il resto
    $motivo = NULL;
    $segnalazioni = array();
    if( ! mysqlPatchCheck( $cn, $patchLevel, mysqlPatchCurrentSchema( $docroot . '/' ), mysqlPatchFiles( $docroot . '/' ), $motivo, $segnalazioni ) ) {
        echo '  ERRORE: ' . $motivo . PHP_EOL;
        exit( 1 );
    }

    // le patch da applicare, nell'ordine; l'elenco a vuoto ( senza --si ) e' lo stesso che l'esecuzione applichera'
    $daApplicare = mysqlPatchRead( mysqlPatchFiles( $docroot . '/' ), $patchLevel, $segnalazioni );

    // con --fino ci si ferma a quel livello: le patch dopo restano da applicare
    if( ! empty( $fino ) ) {
        $oltre = count( $daApplicare );
        $daApplicare = array_values( array_filter( $daApplicare, function( $p ) use ( $fino ) { return $p['id'] <= $fino; } ) );
        $oltre -= count( $daApplicare );
        if( $oltre ) {
            echo '  --fino ' . $fino . ': ' . $oltre . ' patch oltre questo livello restano da applicare' . PHP_EOL;
        }
    }

    // buchi sotto il livello, SQL fuori dalle patch e id non crescenti: non si applicano, ma si dice
    foreach( $segnalazioni as $w ) {
        echo '  ATTENZIONE: ' . $w . PHP_EOL;
    }

    // i file base di procedure, viste, statiche e report cambiati dall'ultimo ricaricamento ( vedi sopra ); con --fino
    // no, perche' lo schema resterebbe a meta' e le viste fallirebbero
    $ricaricare = ( empty( $fino ) ) ? mysqlPatchReloadChanged( $cn, $docroot . '/' ) : array();
    if( $ricaricare === false ) {
        echo '  ATTENZIONE: __canone__ illeggibile ( ' . mysqli_errno( $cn ) . ' ' . mysqli_error( $cn ) . ' ), i file base non si ricaricano' . PHP_EOL;
        $ricaricare = array();
    }

    if( empty( $daApplicare ) && empty( $ricaricare ) ) {
        echo '  nessuna patch da applicare e nessun file base da ricaricare: il database e\' allineato' . PHP_EOL;
        exit( 0 );
    }

    // riepilogo per file: su un database vuoto le patch sono centinaia
    $perFile = array();
    foreach( $daApplicare as $p ) {
        $perFile[ $p['file'] ][] = $p['id'];
    }
    echo '  patch da applicare: ' . count( $daApplicare ) . PHP_EOL;
    foreach( $perFile as $f => $ids ) {
        printf( '    %-58s %4d  %s' . PHP_EOL, str_replace( $docroot . '/', '', $f ), count( $ids ),
            ( count( $ids ) > 1 ) ? reset( $ids ) . ' .. ' . end( $ids ) : reset( $ids ) );
    }

    if( ! empty( $ricaricare ) ) {
        echo '  file base da ricaricare dopo le patch: ' . implode( ', ', array_map( 'basename', $ricaricare ) ) . PHP_EOL;
    }

    // la guardia sulle rinomine: i nomi che le patch fanno sparire e che il codice del deploy cita ancora
    $citati = 0;
    foreach( mysqlPatchVanishing( $daApplicare ) as $v ) {
        $file = mysqlPatchVanishingCited( $v, $docroot . '/' );
        if( ! empty( $file ) ) {
            $citati++;
            echo '  ATTENZIONE: la patch ' . $v['id'] . ' ' . ( ( $v['verso'] === NULL ) ? 'toglie ' : 'rinomina ' )
                . $v['tabella'] . ( ( $v['colonna'] === NULL ) ? '' : '.' . $v['colonna'] )
                . ( ( $v['verso'] === NULL ) ? '' : ' in ' . $v['verso'] ) . ', che e\' ancora citato in:' . PHP_EOL;
            foreach( array_slice( $file, 0, 10 ) as $x ) {
                echo '    ' . $x . PHP_EOL;
            }
            if( count( $file ) > 10 ) {
                echo '    ... e altri ' . ( count( $file ) - 10 ) . ' file' . PHP_EOL;
            }
        }
    }

    // con --si si decide: --rinomine-ok prosegue, --rinomine-stop no, al terminale si chiede, senza si avvisa e si prosegue
    if( $citati && $esegui == '1' && $rinomine != 'ok' ) {
        if( $rinomine == 'stop' ) {
            echo '  ERRORE: nomi ancora citati e --rinomine-stop, non applico niente' . PHP_EOL;
            exit( 1 );
        } elseif( $tty == '1' ) {
            echo '  applico lo stesso? [s/N] ';
            $t = fopen( '/dev/tty', 'r' );
            $risposta = ( $t ) ? strtolower( trim( (string) fgets( $t ) ) ) : '';
            if( $risposta != 's' ) {
                echo '  niente e\' stato toccato' . PHP_EOL;
                exit( 1 );
            }
        } else {
            echo '  ( senza terminale: proseguo, rivedere i file qui sopra )' . PHP_EOL;
        }
    }

    if( $esegui != '1' ) {
        echo '  ( solo elenco: niente e\' stato toccato )' . PHP_EOL;
        exit( 0 );
    }

    // dump preventivo: stesso nome e stessa cartella di _backup.nightly.sh, cosi' ne segue la rotazione
    if( $backup == '1' ) {

        if( ! is_dir( $dest ) ) {
            mkdir( $dest, 0750, true );
        }

        $out = $dest . '/backup.db.' . $s['db'] . '.' . date( 'YmdHis' ) . '.sql.gz';
        echo PHP_EOL . '  dump preventivo -> ' . $out . PHP_EOL;

        // prima con le routine, poi senza: l'utente applicativo non sempre puo' leggerle
        $esito = 1;
        foreach( array( array( '--routines', '--events' ), array() ) as $routine ) {
            $cmd = array_merge(
                array( 'mysqldump', '-h', $addr, '-P', (string) $port, '-u', $user,
                       '--opt', '--single-transaction', '--default-character-set=utf8mb4' ),
                $routine,
                array( $s['db'] )
            );
            $env = array_merge( getenv(), array( 'MYSQL_PWD' => $pasw ) );
            // NOTA il comando come stringa e non come array: l'array lo accetta solo PHP 7.4, e su una macchina
            // con PHP 7.3 proc_open() falliva, il dump risultava fallito e nessuna patch veniva applicata
            $cmd = implode( ' ', array_map( 'escapeshellarg', $cmd ) );
            $p = proc_open( $cmd, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, NULL, $env );
            if( ! is_resource( $p ) ) { break; }
            $gz = gzopen( $out, 'wb' );
            while( ! feof( $pipes[1] ) ) {
                gzwrite( $gz, fread( $pipes[1], 1 << 20 ) );
            }
            gzclose( $gz );
            $err = stream_get_contents( $pipes[2] );
            fclose( $pipes[1] );
            fclose( $pipes[2] );
            $esito = proc_close( $p );
            if( $esito == 0 ) {
                if( empty( $routine ) ) {
                    echo '  NOTA: routine e eventi NON inclusi ( privilegi insufficienti ); le definizioni stanno nelle patch' . PHP_EOL;
                }
                break;
            }
        }

        if( $esito != 0 ) {
            @unlink( $out );
            echo '  ERRORE nel dump: ' . substr( trim( $err ?? '' ), 0, 300 ) . PHP_EOL;
            echo '  nessuna patch applicata ( --senza-backup per procedere comunque )' . PHP_EOL;
            exit( 1 );
        }

        chmod( $out, 0640 );
        echo '  fatto: ' . sprintf( '%.1f', filesize( $out ) / 1048576 ) . ' MB' . PHP_EOL;

        // NOTA la connessione e' rimasta inattiva per tutta la durata del dump: se questa supera il wait_timeout
        // il server la chiude, e la prima query delle patch muore con 2006 MySQL server has gone away ( polmasi
        // DEV, 04/10/2026: dump di 65 secondi contro un wait_timeout di 60 ); la si riapre invece di contarci
        @mysqli_close( $cn );
        $cn = $connetti();

    }

    echo PHP_EOL;

    // applicazione, una patch per volta; la tabella __patch__ la crea mysqlPatchApply() se non c'e'
    $errore = array();
    foreach( mysqlPatchApply( $cn, $daApplicare, $errore ) as $p ) {
        echo '  patch ' . $p['id'] . ' applicata correttamente' . PHP_EOL;
        $patchLevel = $p['id'];
    }

    // ricaricamento dei file base, solo se le patch sono andate tutte a buon fine
    $ricarica = NULL;
    if( empty( $errore ) && ! empty( $ricaricare ) ) {
        $ricarica = mysqlPatchReload( $cn, $docroot . '/' );
        echo PHP_EOL . '  file base ricaricati: ' . $ricarica['eseguiti'] . ' blocchi, ' . count( $ricarica['colonne'] ) . ' colonne aggiunte alle statiche' . PHP_EOL;
        foreach( $ricarica['saltati'] as $o => $f ) {
            echo '    saltato ' . $o . ': lo ridefinisce il progetto ( ' . $f . ' )' . PHP_EOL;
        }
        foreach( $ricarica['errori'] as $e ) {
            echo '  ATTENZIONE ' . $e['file'] . ' ' . $e['oggetto'] . ': ' . $e['errno'] . ' ' . $e['error'] . PHP_EOL;
        }
        if( ! empty( $ricarica['errori'] ) ) {
            echo '  ricaricamento con errori: le impronte non si registrano, si riprova al prossimo giro' . PHP_EOL;
        }

        // le statiche che il ricaricamento ha appena creato sono vuote, e finche' qualcuno non lancia il loro task
        // si legge la vista: le si popola subito, a lotti ( vedi fillStaticViews() )
        $popola = fillStaticViews( $cn, 1000 );
        foreach( $popola['popolate'] as $t => $n ) {
            echo '    statica ' . $t . ' popolata: ' . $n . ' righe' . PHP_EOL;
        }
        foreach( $popola['saltate'] as $t => $m ) {
            echo '    saltata ' . $t . ': ' . $m . PHP_EOL;
        }
        foreach( $popola['errori'] as $t => $n ) {
            echo '  ATTENZIONE popolazione ' . $t . ' interrotta a ' . $n . ' righe' . PHP_EOL;
        }
    }

    // le query in cache possono avere i dati di prima delle patch: si cancellano le chiavi MYSQL_ di tutti i siti del
    // deploy, come fa il task ( vedi memcacheCleanQueries() ), ma qui senza bootstrap: server e siti dal config.json
    if( $patchLevel !== $livelloIniziale || $ricarica !== NULL ) {
        require_once $docroot . '/_src/_lib/_memcache.tools.php';
        $mc = $cf['memcache'] ?? array();
        $prefissi = array();
        foreach( $cf['sites'] ?? array() as $sito ) {
            $seme = memcacheSiteSeed( $sito, $stato, $cf['sites']['1']['domains'][ $stato ] ?? '' );
            if( $seme !== false ) {
                $prefissi[] = $seme['seed'] . 'MYSQL_';
            }
        }
        foreach( $mc['profiles'][ $stato ]['servers'] ?? array() as $nome ) {
            $s = array_replace( $mc['servers'][ $nome ] ?? array(), $sh['memcache']['servers'][ $nome ] ?? array() );
            if( empty( $s['address'] ) ) {
                continue;
            }
            $errMc = array();
            $n = memcacheDeleteByPrefix( $s['address'], $s['port'] ?? 11211, $prefissi, $errMc );
            echo PHP_EOL . '  cache delle query su ' . $s['address'] . ': ' . ( ( $n === false ) ? 'NON svuotata' : $n . ' chiavi cancellate' ) . PHP_EOL;
            foreach( $errMc as $e ) {
                echo '  ATTENZIONE ' . $e . PHP_EOL;
            }
        }
    }

    // ci si ferma al primo errore, come nel task
    if( ! empty( $errore ) ) {
        echo '  ERRORE nella patch ' . $errore['id'] . ( ( empty( $errore['file'] ) ) ? '' : ' di ' . basename( $errore['file'] ) ) . ': ' . $errore['errno'] . ' ' . $errore['error'] . PHP_EOL;
        echo trim( $errore['query'] ) . PHP_EOL;
        echo '  livello di patch fermo a ' . $patchLevel . ': le patch successive non sono state applicate' . PHP_EOL;
        exit( 1 );
    }

    echo PHP_EOL . '  livello di patch: ' . $livelloIniziale . ' -> ' . $patchLevel . PHP_EOL;

    // un ricaricamento con errori non ferma niente, ma va detto a chi ha lanciato lo script
    if( $ricarica !== NULL && ! empty( $ricarica['errori'] ) ) {
        exit( 1 );
    }
PHP

ESITO=$?

echo
echo "fine"

exit $ESITO
