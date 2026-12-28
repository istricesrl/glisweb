#!/bin/bash

## INSTALLAZIONE DEL DATABASE DI UN DEPLOY NUOVO
#
# E' il primo passo dell'installazione: crea il database e l'utente applicativo del server del
# profilo, gli da' i privilegi su quel database soltanto, e poi chiama _mysql.upgrade.sh, che porta
# lo schema all'ultimo livello di patch. E' la stessa catena di --schema in _mysql.import.sh: le
# tabelle non le crea questo script, le creano le patch.
#
# Nome del database, utente e password applicativi li sa gia' la configurazione, e si leggono da li':
# src/config e src/shadow ( .json e .yaml ), con shadow che vince su config, come in
# _mysql.upgrade.sh e _mysql.import.sh, senza bootstrap del framework.
#
# Per creare servono le credenziali di un amministratore del server MySQL: si prendono dal file di
# opzioni /etc/mysql.remote.conf se c'e' ( o da quello dato con --admin-conf ), altrimenti si
# chiedono, la password senza eco. Una password chiesta finisce in un file di opzioni temporaneo con
# i permessi 600, cancellato all'uscita, e passa a mysql con --defaults-extra-file.
#
# L'utente nasce @'localhost': un host diverso solo con --host, che va detto esplicitamente perche'
# apre l'accesso da altre macchine. I privilegi sono ALL sul solo database del deploy.
#
# E' idempotente: un database o un utente che esistono gia' ( p.es. creati dal pannello di
# CloudPanel ) si saltano senza errore, e la password di un utente esistente non si tocca. Il GRANT
# si ripete, perche' non cambia niente se c'e' gia'.
#
# Il database nasce con CHARACTER SET utf8 e COLLATE utf8_general_ci, che sono quelli dichiarati
# dalle patch di _usr/_database/_patch/: un database con un'altra collation avrebbe le colonne nuove
# diverse da quelle delle tabelle. Se il database c'e' gia' con un'altra collation lo si dice e non
# lo si cambia.
#
# Lo STATO va detto, come in _mysql.upgrade.sh: in shell non c'e' l'HTTP_HOST da cui il bootstrap
# ricava SITE_STATUS. Prima di creare mostra un riepilogo e vuole un si, a meno di --si.
#
# NOTA sulle credenziali: nessuna password sulla riga di comando, dove la vedrebbe chiunque guardi la
# lista dei processi. Quella dell'amministratore passa dal file di opzioni, quella dell'utente
# applicativo sta nel CREATE USER, che arriva a mysql dallo standard input.
#
# STORIA fino al 02/12/2026 c'era solo su glisweb e chiedeva indirizzo, porta, database, utente e
# password a mano: creava il database con utf8_unicode_ci, diversa dalle patch, e l'utente @'%' con la
# password nel testo del comando ( quindi nella lista dei processi ). Senza /etc/mysql.remote.conf
# l'amministratore non veniva mai chiesto, perche' alla riga 46 un elif guardava SRVPASS, che a quel
# punto era sempre vuota, e il client partiva senza utente. Qui e' stato riscritto da zero.
#
# uso: _mysql.install.sh <STATO> [ --server <nome> ] [ --host <host> ] [ --admin-conf <file> ] [ --si ]
#
#   STATO           DEV | TEST | PROD
#   --server        il server del profilo su cui lavorare, se non e' il primo
#   --host          l'host da cui l'utente applicativo si collega, se non e' localhost
#   --admin-conf    il file di opzioni dell'amministratore, se non e' /etc/mysql.remote.conf
#   --si            non chiede conferma prima di creare
#

## livelli per la root del sito
RL="../../"

## directory corrente
cd $(dirname "$0") || exit 1

## dalla cartella degli script alla document root
cd $RL || exit 1
DOCROOT=$( pwd )

## argomenti
STATO=""
SERVER=""
HOSTU="localhost"
ADMCONF="/etc/mysql.remote.conf"
SI=0

while [ $# -gt 0 ]; do
    case "$1" in
        --server)       SERVER="$2"; shift 2 ;;
        --host)         HOSTU="$2"; shift 2 ;;
        --admin-conf)   ADMCONF="$2"; shift 2 ;;
        --si)           SI=1; shift ;;
        *)              [ -z "$STATO" ] && STATO="$1"; shift ;;
    esac
done

if [ -z "$STATO" ]; then
    echo "uso: $( basename $0 ) <DEV|TEST|PROD> [ --server <nome> ] [ --host <host> ] [ --admin-conf <file> ] [ --si ]"
    exit 1
fi

## credenziali del server del profilo, una per riga: indirizzo, porta, utente, database, nome del server, password
CONF=$( PHP_ROOT_OK=1 php -d error_reporting=E_ALL -- "$DOCROOT" "$STATO" "$SERVER" <<'PHP'
<?php

    list( , $docroot, $stato, $server ) = $argv;

    // lettura della configurazione: come il framework, sia il .json sia il .yaml ( il secondo vince )
    function carica( $base ) {
        $r = array();
        $j = ( is_readable( $base . '.json' ) ) ? json_decode( file_get_contents( $base . '.json' ), true ) : NULL;
        if( is_array( $j ) ) { $r = array_replace_recursive( $r, $j ); }
        $y = NULL;
        if( is_readable( $base . '.yaml' ) ) {
            // senza l'estensione yaml il file si saltava in silenzio, e un deploy configurato in YAML
            // risultava senza server ( "nessun server dichiarato" ), che non dice la causa
            if( ! function_exists( 'yaml_parse_file' ) ) {
                echo 'ERRORE: c\'e\' src/' . basename( $base ) . '.yaml ma PHP non ha l\'estensione yaml per leggerlo, lanciare _lamp.setup.sh' . PHP_EOL;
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
        echo 'ERRORE: nessun server dichiarato in mysql.profiles.' . $stato . PHP_EOL;
        exit( 1 );
    }

    // il server su cui lavorare
    if( empty( $server ) ) {
        $server = reset( $nomi );
    } elseif( ! in_array( $server, $nomi ) ) {
        echo 'ERRORE: il server ' . $server . ' non fa parte di mysql.profiles.' . $stato . PHP_EOL;
        exit( 1 );
    }

    $s = $servers[ $server ] ?? array();
    if( empty( $s['db'] ) ) {
        echo 'ERRORE: il server ' . $server . ' non dichiara un database' . PHP_EOL;
        exit( 1 );
    }

    echo ( ( ! empty( $s['address'] ) ) ? $s['address'] : '127.0.0.1' ) . PHP_EOL;
    echo ( ( ! empty( $s['port'] ) ) ? (int) $s['port'] : 3306 ) . PHP_EOL;
    echo ( ( ! empty( $s['username'] ) ) ? $s['username'] : 'root' ) . PHP_EOL;
    echo $s['db'] . PHP_EOL;
    echo $server . PHP_EOL;
    echo ( $s['password'] ?? '' ) . PHP_EOL;
PHP
) || { echo "$CONF"; exit 1; }

{ IFS= read -r ADDR; IFS= read -r PORT; IFS= read -r UTENTE; IFS= read -r DB; IFS= read -r SERVER; IFS= read -r PASW; } <<< "$CONF"
unset CONF

## nomi di database, utente e host finiscono nell'SQL: si accettano solo caratteri che non vanno quotati
for N in "$DB" "$UTENTE" "$HOSTU"; do
    if [[ ! "$N" =~ ^[A-Za-z0-9_.%-]+$ ]]; then
        echo "ERRORE: nome non valido per database, utente o host: $N"
        exit 1
    fi
done

if [ "$UTENTE" = "root" ]; then
    echo "ERRORE: l'utente applicativo del server $SERVER e' root ( o non e' dichiarato ): non lo creo"
    exit 1
fi

## file di opzioni dell'amministratore: quello dato, o uno temporaneo 600 con le credenziali chieste
TMPCONF=""
trap '[ -n "$TMPCONF" ] && rm -f "$TMPCONF"' EXIT

if [ -f "$ADMCONF" ]; then
    ADMUSER=$( sed -n 's/^[[:space:]]*user[[:space:]]*=[[:space:]]*//p' "$ADMCONF" | head -n 1 )
    ADMIN=( --defaults-extra-file="$ADMCONF" )
    [ -z "$ADMUSER" ] && ADMIN+=( -u root )
    ORIGINE="dal file $ADMCONF"
else
    read -p "utente amministratore di $ADDR [root]: " ADMUSER
    read -s -p "password di ${ADMUSER:-root}: " ADMPASW
    echo
    TMPCONF=$( mktemp ) || exit 1
    chmod 600 "$TMPCONF"
    printf '[client]\nuser=%s\npassword=%s\n' "${ADMUSER:-root}" "$ADMPASW" > "$TMPCONF"
    unset ADMPASW
    ADMIN=( --defaults-extra-file="$TMPCONF" )
    ORIGINE="chiesto a mano"
fi

## cosa c'e' gia': database, sua collation, utente
STATO_DB=$( mysql "${ADMIN[@]}" -h "$ADDR" -P "$PORT" -N -B -e "SELECT ( SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '$DB' ), ( SELECT IFNULL( MAX( DEFAULT_COLLATION_NAME ), '-' ) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '$DB' ), ( SELECT COUNT(*) FROM mysql.user WHERE User = '$UTENTE' AND Host = '$HOSTU' )" 2>&1 ) \
    || { echo "$STATO_DB"; echo "ERRORE: non riesco a collegarmi a $ADDR:$PORT come amministratore"; exit 1; }
read -r C_DB COLL C_UTENTE <<< "$STATO_DB"

## riepilogo
echo "installazione del database di $DOCROOT ( stato $STATO )"
echo "  server:         $SERVER, $ADDR:$PORT, amministratore $ORIGINE"
if [ "$C_DB" = "1" ]; then
    echo "  database:       $DB c'e' gia' ( $COLL ), lo salto"
    [ "$COLL" != "utf8_general_ci" ] && echo "  ATTENZIONE: le patch dichiarano utf8_general_ci, il database e' $COLL: non lo cambio"
else
    echo "  database:       $DB da creare, utf8 utf8_general_ci"
fi
if [ "$C_UTENTE" = "1" ]; then
    echo "  utente:         '$UTENTE'@'$HOSTU' c'e' gia', lo salto e non tocco la password"
else
    echo "  utente:         '$UTENTE'@'$HOSTU' da creare"
    [ -z "$PASW" ] && { echo "ERRORE: nello shadow non c'e' la password di $UTENTE, non creo un utente senza"; exit 1; }
fi
echo "  privilegi:      ALL su $DB.*"
echo "  poi:            _mysql.upgrade.sh $STATO --server $SERVER --si"
if [ "$HOSTU" = "localhost" ] && [ "$ADDR" != "localhost" ] && [ "$ADDR" != "127.0.0.1" ]; then
    echo "  ATTENZIONE: il server e' $ADDR ma l'utente e' @'localhost': dal deploy non si collega, se serve usa --host"
fi
echo

## conferma
if [ "$SI" != "1" ]; then
    read -p "procedo? ( si/no ) " RISPOSTA
    [ "$RISPOSTA" != "si" ] && { echo "non creo niente"; exit 1; }
fi

## l'SQL arriva dallo standard input, cosi' la password dell'utente non sta nella riga di comando
PASW=${PASW//\\/\\\\}
PASW=${PASW//\'/\\\'}
SQL=""
[ "$C_DB" != "1" ] && SQL+="CREATE DATABASE IF NOT EXISTS \`$DB\` CHARACTER SET utf8 COLLATE utf8_general_ci;"$'\n'
[ "$C_UTENTE" != "1" ] && SQL+="CREATE USER IF NOT EXISTS '$UTENTE'@'$HOSTU' IDENTIFIED BY '$PASW';"$'\n'
SQL+="GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$UTENTE'@'$HOSTU';"$'\n'
unset PASW

mysql "${ADMIN[@]}" -h "$ADDR" -P "$PORT" <<< "$SQL" || { echo "creazione non riuscita"; exit 1; }
unset SQL
echo "database, utente e privilegi a posto"

## lo schema: le patch
echo
bash _src/_sh/_mysql.upgrade.sh "$STATO" --server "$SERVER" --si || { echo "patch non applicate"; exit 1; }

echo
echo "fine"
