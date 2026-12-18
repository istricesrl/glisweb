#!/bin/bash

## questo script controlla che le patch del database passino anche su MySQL 8.4
#
# decisione di Fabio del 16/12/2026 ( var/20261215-patch-mysql84/proposta.md nel deploy glisweb ): le patch
# di _usr/_database/_patch/ si scrivono in una sintassi sola, quella MariaDB, e su MySQL le traduce il runner
# ( mysqlPatchTranslate() ); una forma che il traduttore non conosce, finora, la si scopriva solo sul deploy
# MySQL ( Azure di gimbe ), al notturno: il 15/12/2026 la 202612151013 ha fermato la catena cosi', chiusa in
# 397b582a2. Questo controllo la ferma al commit. La applica l'hook .githooks/commit-msg ( glisweb e glisdev ),
# come le guardie dei test ( _test.guardia.sh ) e delle patch ( _patch.guardia.sh ); un workflow su GitHub
# non c'e', perche' il controllo vuole il banco MySQL 8.4.
#
# il controllo scatta quando il commit aggiunge o modifica una patch _usr/_database/_patch/_AAAAMMGGHHMM.*.sql,
# e applica la catena INTERA, dal livello del database di riferimento all'ultima patch, mai i blocchi isolati:
# il traduttore legge lo schema, e alcuni blocchi presuppongono quelli prima ( 202612151015 e 202612151017
# vogliono 202612151001 e 202612151004 ). Il database di riferimento e' lo schema senza dati di uno stable
# di gimbe, caricato a ogni giro in un database temporaneo del banco e cancellato alla fine; il giro dura un
# paio di minuti, quasi tutti di caricamento. Le patch si leggono dalla copia di lavoro, non dallo stage
#
# il banco e' l'istanza azure di /opt/mysql84/ su web03 ( my-azure.cnf: MySQL 8.4, lower_case_table_names=1,
# utf8mb3, come Azure ), riferimento fisso dei test per decisione di Fabio del 16/12/2026:
#
# - se la macchina non ha il banco, la guardia avvisa e lascia passare: il controllo lo rifa' chi ce l'ha;
# - se il banco e' spento lo accende, e se non riesce ad accenderlo rifiuta il commit;
# - il riferimento sta in <banco>/riferimento/ ( schema.sql e patch.sql ), e lo si rifa' da un database del
#   banco col modo --riferimento, p.es. dopo aver caricato una copia nuova di uno stable;
# - schema.sql e patch.sql si caricano senza la riga /*M!999999\- enable the sandbox mode */ che mariadb-dump
#   mette in testa dalle versioni 10.5.25/10.6.18/10.11.8/11.x: il client MySQL 8.4 la rifiuta con "Unknown
#   command '\-'", e un riferimento fatto con un dump MariaDB recente non si caricherebbe ( gimbe, 17/12/2026 )
#
# chi deve committare una patch che su MySQL non passa, e lo sa ( p.es. perche' il ramo del traduttore arriva
# nel commit dopo ), lo dichiara nel messaggio con una riga
#
#   Senza-mysql: <motivo, almeno qualche parola>
#
# uso:
#
#   _patch.mysql.guardia.sh --staged <file del messaggio>    i file in stage ( dall'hook commit-msg )
#   _patch.mysql.guardia.sh --commit <hash>                  un commit gia' fatto
#   _patch.mysql.guardia.sh --tutte                          la catena a mano, senza guardare il commit
#   _patch.mysql.guardia.sh --riferimento <database>         rifa' il riferimento da un database del banco
#
# variabili: GUARDIA_MYSQL_BANCO ( default /opt/mysql84 ) e GUARDIA_MYSQL_RIFERIMENTO ( default
# <banco>/riferimento ), per i test
#
# esce con 0 se il commit e' in regola, con 1 se una patch non passa su MySQL e non e' dichiarato, e in quel
# caso stampa la patch fallita e l'errore; avvisi e avanzamento vanno sullo standard error
#

## patch e deroga
PATCH='^_usr/_database/_patch/_20[0-9]{10}\.[^/]+\.sql$'
DEROGA='^Senza-mysql:[[:space:]]*[^[:space:]].{8,}'

## banco
BANCO="${GUARDIA_MYSQL_BANCO:-/opt/mysql84}"
RIFERIMENTO="${GUARDIA_MYSQL_RIFERIMENTO:-$BANCO/riferimento}"
CNF="$BANCO/my-azure.cnf"

## file e messaggio
case "$1" in
    --staged)
        FILE="$( git diff --cached --name-only --no-renames --diff-filter=ACM )"
        MSG="$( sed '/^#/d' "$2" )"
        ;;
    --commit)
        FILE="$( git diff-tree --no-commit-id --name-only -r --no-renames --diff-filter=ACM "$2" )"
        MSG="$( git log -1 --format=%B "$2" )"
        ;;
    --tutte|--riferimento)
        ;;
    *)
        echo "uso: $0 --staged <file del messaggio> | --commit <hash> | --tutte | --riferimento <database>" >&2
        exit 2
        ;;
esac

## verifica dei file: nessuna patch nuova o modificata, o deroga dichiarata
if [ "$1" = "--staged" ] || [ "$1" = "--commit" ]; then

    if [ -z "$( echo "$FILE" | grep -E "$PATCH" )" ]; then
        exit 0
    fi

    if [ -n "$( echo "$MSG" | grep -iE "$DEROGA" )" ]; then
        exit 0
    fi

fi

## macchina senza banco
if [ ! -f "$CNF" ]; then
    echo "avviso: banco MySQL 8.4 assente ( $CNF ), patch non provate su MySQL" >&2
    exit 0
fi

## connessione al banco
BASEDIR="$( sed -n 's/^basedir[[:space:]]*=[[:space:]]*//p' "$CNF" )"
PORTA="$( sed -n 's/^port[[:space:]]*=[[:space:]]*//p' "$CNF" )"
M="mysql -h127.0.0.1 -P$PORTA -uroot"

## banco spento: lo si accende
if ! $M -e 'SELECT 1' > /dev/null 2>&1; then
    echo "banco MySQL 8.4 spento, lo accendo" >&2
    nohup "$BASEDIR/bin/mysqld" --defaults-file="$CNF" > /dev/null 2>&1 &
    for i in $( seq 1 60 ); do
        $M -e 'SELECT 1' > /dev/null 2>&1 && break
        sleep 1
    done
    if ! $M -e 'SELECT 1' > /dev/null 2>&1; then
        echo "il banco MySQL 8.4 non si accende ( $BANCO/mysqld-azure.err )"
        exit 1
    fi
fi

## rifacimento del riferimento: lo schema senza dati, con routine e trigger, e le righe di __patch__
if [ "$1" = "--riferimento" ]; then
    if [ -z "$2" ]; then
        echo "uso: $0 --riferimento <database del banco>" >&2
        exit 2
    fi
    mkdir -p "$RIFERIMENTO"
    D="$BASEDIR/bin/mysqldump -h127.0.0.1 -P$PORTA -uroot --set-gtid-purged=OFF"
    $D --no-data --routines --triggers --skip-add-drop-table "$2" > "$RIFERIMENTO/schema.sql.nuovo" \
        && $D --no-create-info --skip-triggers "$2" __patch__ > "$RIFERIMENTO/patch.sql.nuovo" \
        && mv "$RIFERIMENTO/schema.sql.nuovo" "$RIFERIMENTO/schema.sql" \
        && mv "$RIFERIMENTO/patch.sql.nuovo" "$RIFERIMENTO/patch.sql" \
        || { echo "riferimento non rifatto da $2" >&2; rm -f "$RIFERIMENTO"/*.nuovo; exit 1; }
    echo "riferimento rifatto da $2 in $RIFERIMENTO" >&2
    exit 0
fi

## riferimento
if [ ! -s "$RIFERIMENTO/schema.sql" ] || [ ! -s "$RIFERIMENTO/patch.sql" ]; then
    echo "riferimento assente in $RIFERIMENTO: rifallo con $0 --riferimento <database del banco>"
    exit 1
fi

## database temporaneo, cancellato comunque vada
DB="guardia_mysql_$$"
trap '$M -e "DROP DATABASE IF EXISTS \`$DB\`" > /dev/null 2>&1' EXIT

## caricamento del riferimento
echo "prova delle patch su MySQL 8.4: carico il riferimento ( circa un minuto )" >&2
if ! { $M -e "CREATE DATABASE \`$DB\` DEFAULT CHARSET utf8mb3" && $M "$DB" < <( sed '/^\/\*M!999999\\- enable the sandbox mode \*\/[[:space:]]*$/d' "$RIFERIMENTO/schema.sql" ) && $M "$DB" < <( sed '/^\/\*M!999999\\- enable the sandbox mode \*\/[[:space:]]*$/d' "$RIFERIMENTO/patch.sql" ); }; then
    echo "riferimento non caricato nel banco ( $RIFERIMENTO )"
    exit 1
fi

## catena delle patch: libreria del framework di questo script, patch della copia di lavoro
FRAMEWORK="$( cd "$( dirname "$0" )/../.." && pwd )"
DOCROOT="$( git rev-parse --show-toplevel 2> /dev/null || echo "$FRAMEWORK" )"

# NOTA da root PHP_ROOT_OK scavalca la guardia della CLI ( vedi _usr/_docs/_read/218.file.script.md ), come in
# _mysql.upgrade.sh: la guardia gira dall'hook di commit, e qui si committa da root
PHP_ROOT_OK=1 php -d error_reporting=E_ALL -- "$FRAMEWORK" "$DOCROOT" "$PORTA" "$DB" <<'PHP'
<?php

    list( , $framework, $docroot, $porta, $db ) = $argv;

    // con lo script da standard input la CLI non definisce STDERR
    if( ! defined( 'STDERR' ) ) { define( 'STDERR', fopen( 'php://stderr', 'w' ) ); }

    // le regole delle patch: lettura, livello, traduzione, esecuzione
    require_once $framework . '/_src/_lib/_mysql.tools.php';

    // le funzioni di log e di cronometro del bootstrap, minime, come in _mysql.upgrade.sh
    if( ! defined( 'FILE_LATEST_MYSQL' ) ) { define( 'FILE_LATEST_MYSQL', NULL ); }
    if( ! function_exists( 'logger' ) ) {
        function logger( $m, $f = 'core', $l = LOG_DEBUG ) {
            if( $l <= LOG_ERR ) { fwrite( STDERR, '  ' . $f . ': ' . str_replace( '§', PHP_EOL . '    ', $m ) . PHP_EOL ); }
        }
    }
    if( ! function_exists( 'loggerLatest' ) ) { function loggerLatest( $m, $l = NULL, $w = 'a+' ) { } }
    if( ! function_exists( 'timerNow' ) ) { function timerNow() { return microtime( true ); } }
    if( ! function_exists( 'timerDiff' ) ) {
        function timerDiff( $s, $n = NULL ) { return ( ( $n === NULL ) ? timerNow() : $n ) - $s; }
    }
    if( ! function_exists( 'print_l' ) ) { function print_l( $a ) { return print_r( $a, true ); } }

    // connessione al database temporaneo del banco
    mysqli_report( MYSQLI_REPORT_OFF );
    $c = mysqli_init();
    if( ! @mysqli_real_connect( $c, '127.0.0.1', 'root', '', $db, (int) $porta ) ) {
        echo 'connessione al banco: ' . mysqli_connect_error() . PHP_EOL;
        exit( 1 );
    }
    mysqli_set_charset( $c, 'utf8' );

    // patch oltre il livello del riferimento
    $l = mysqlPatchLevel( $c );
    $w = array();
    $p = mysqlPatchRead( mysqlPatchFiles( rtrim( $docroot, '/' ) . '/' ), $l, $w );
    foreach( $w as $x ) { fwrite( STDERR, 'avviso di lettura: ' . ( is_array( $x ) ? json_encode( $x ) : $x ) . PHP_EOL ); }
    fwrite( STDERR, 'server ' . mysqli_get_server_info( $c ) . ', livello del riferimento ' . $l . ', patch da applicare ' . count( $p ) . PHP_EOL );

    // catena intera, fino al primo errore
    $t = time();
    $e = array();
    $r = mysqlPatchApply( $c, $p, $e );
    fwrite( STDERR, 'applicate ' . count( $r ) . ' in ' . ( time() - $t ) . 's, livello ' . mysqlPatchLevel( $c ) . PHP_EOL );

    // la patch fallita: errno -1 e' una forma che il traduttore non conosce
    if( $e ) {
        echo $e['id'] . ' ( ' . basename( (string) $e['file'] ) . ' ): ' . ( ( $e['errno'] == -1 ) ? 'non traducibile, ' : $e['errno'] . ' ' ) . $e['error'] . PHP_EOL;
        echo substr( trim( $e['query'] ), 0, 600 ) . PHP_EOL;
        exit( 1 );
    }

PHP
