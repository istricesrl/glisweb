#!/bin/bash

## IMPORTAZIONE A MANO DEI DATI DI UN'ESPORTAZIONE IN usr/database/<cartella>/
#
# Ricarica nel database del profilo il file mysql.data.sql che _mysql.export.sh ha scritto in
# usr/database/<cartella>/: sono i soli dati, come REPLACE a colonne esplicite, quindi le righe che
# ci sono gia' si sovrascrivono e le altre restano. Lo schema non si tocca, a meno di --schema, che
# prima porta il database all'ultimo livello con _mysql.upgrade.sh, con gli stessi STATO e --server
# ( e quindi anche col suo dump preventivo ). Il mysql.schema.sql dell'esportazione non si carica
# mai: lo schema di un database glisweb lo fanno le patch, non un dump.
#
# I dati vanno d'accordo con lo schema solo se sorgente e destinazione hanno le stesse patch: per
# questo _mysql.export.sh scrive in testa al file `-- livello di patch: N`, e qui lo si confronta con
# __patch__ della destinazione. Se i livelli sono diversi, o il file non ha l'intestazione perche' e'
# di un'esportazione precedente al 02/12/2026, lo script avvisa e va avanti solo se gli si scrive si.
#
# Prima di caricare mostra deploy, stato, server, database e livelli, e vuole che si scriva il nome
# del database di destinazione: e' la stessa conferma per tutti gli stati, perche' un REPLACE
# sull'ambiente sbagliato non si ritira.
#
# Lo STATO va detto, come in _mysql.upgrade.sh: in shell non c'e' l'HTTP_HOST da cui il bootstrap
# ricava SITE_STATUS. Non servono i privilegi di root: si legge solo dentro la document root ( lo
# shadow e' root:www-data 640 ), e non si scrive niente su disco; --schema li chiede perche' li chiede
# _mysql.upgrade.sh.
#
# NOTA sulle credenziali: si leggono da src/config e src/shadow ( .json e .yaml ), con shadow che
# vince su config, come in _mysql.upgrade.sh e _backup.nightly.sh. La password arriva a mysql con
# MYSQL_PWD e non con -p: sulla riga di comando la vedrebbe chiunque guardi la lista dei processi.
#
# STORIA fino al 02/12/2026 c'era solo su glisweb e chiedeva i parametri a mano: passava la password
# con -p in chiaro, lasciava le variabili senza virgolette, creava con mkdir la cartella che doveva
# leggere ( quindi a un nome sbagliato lasciava una cartella vuota e diceva «cartella non trovata»
# anche quando mancava il file ) e caricava senza chiedere conferma ne' guardare le patch.
#
# uso: _mysql.import.sh <STATO> <cartella> [ --server <nome> ] [ --schema ]
#
#   STATO           DEV | TEST | PROD
#   cartella        il nome della cartella dell'esportazione in usr/database/, p.es. 202612021530
#   --server        il server del profilo su cui lavorare, se non e' il primo
#   --schema        prima dei dati applica le patch con _mysql.upgrade.sh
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
CARTELLA=""
SERVER=""
SCHEMA=0

while [ $# -gt 0 ]; do
    case "$1" in
        --server)   SERVER="$2"; shift 2 ;;
        --schema)   SCHEMA=1; shift ;;
        *)          if [ -z "$STATO" ]; then STATO="$1"; elif [ -z "$CARTELLA" ]; then CARTELLA="$1"; fi; shift ;;
    esac
done

if [ -z "$STATO" ] || [ -z "$CARTELLA" ]; then
    echo "uso: $( basename $0 ) <DEV|TEST|PROD> <cartella> [ --server <nome> ] [ --schema ]"
    exit 1
fi

## la cartella e il file: si leggono, non si creano
DIR="usr/database/$CARTELLA"
FILE="$DIR/mysql.data.sql"

if [ ! -d "$DIR" ]; then
    echo "cartella $DIR non trovata"
    exit 1
elif [ ! -f "$FILE" ]; then
    echo "nella cartella $DIR non c'e' mysql.data.sql"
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

## la password passa dall'ambiente, non dalla riga di comando ( vedi la nota in testa )
export MYSQL_PWD="$PASW"
unset PASW

## livello di patch della destinazione, come mysqlPatchLevel(): senza __patch__ ( errore 1146 ) e' zero
livello() {
    local OUT
    if OUT=$( mysql -h "$ADDR" -P "$PORT" -u "$UTENTE" -N -B -e 'SELECT id FROM __patch__ ORDER BY id DESC LIMIT 1' "$DB" 2>&1 ); then
        echo "${OUT:-000000000000}"
    elif [[ "$OUT" == *1146* ]]; then
        echo "000000000000"
    else
        echo "$OUT" >&2
        return 1
    fi
}

## livello di patch del file, dall'intestazione di _mysql.export.sh
LIVFILE=$( head -n 1 "$FILE" | sed -n 's/^-- livello di patch: \([0-9]\{12\}\)$/\1/p' )

## livello di patch della destinazione
LIVDB=$( livello ) || { echo "ERRORE: database $DB su $ADDR non raggiungibile"; exit 1; }

## riepilogo
echo "importazione dei dati in $DOCROOT ( stato $STATO )"
echo "  file:         $FILE ( livello di patch ${LIVFILE:-non dichiarato} )"
echo "  destinazione: database $DB su $ADDR:$PORT ( server $SERVER, livello di patch $LIVDB )"
[ "$SCHEMA" = "1" ] && echo "  prima dei dati si applicano le patch con _mysql.upgrade.sh"
echo

## conferma col nome del database
read -p "per confermare scrivi il nome del database di destinazione: " RISPOSTA
if [ "$RISPOSTA" != "$DB" ]; then
    echo "nome diverso da $DB, non importo niente"
    exit 1
fi

## schema: le patch prima dei dati
if [ "$SCHEMA" = "1" ]; then
    bash _src/_sh/_mysql.upgrade.sh "$STATO" --server "$SERVER" --si || { echo "patch non applicate, non importo niente"; exit 1; }
    LIVDB=$( livello ) || { echo "ERRORE: database $DB su $ADDR non raggiungibile"; exit 1; }
fi

## livelli diversi: si va avanti solo se lo si dice
if [ "$LIVFILE" != "$LIVDB" ]; then
    echo
    if [ -z "$LIVFILE" ]; then
        echo "ATTENZIONE: il file non dichiara il livello di patch ( esportazione precedente al 02/12/2026 ),"
        echo "la destinazione e' a $LIVDB: i dati potrebbero non corrispondere allo schema"
    else
        echo "ATTENZIONE: il file e' al livello di patch $LIVFILE, la destinazione a $LIVDB:"
        echo "i dati potrebbero non corrispondere allo schema"
    fi
    read -p "importo lo stesso? ( si/no ) " RISPOSTA
    if [ "$RISPOSTA" != "si" ]; then
        echo "non importo niente"
        exit 1
    fi
fi

## caricamento
echo
echo "carico $FILE in $DB"
mysql -h "$ADDR" -P "$PORT" -u "$UTENTE" "$DB" < "$FILE"
ESITO=$?

unset MYSQL_PWD

echo
[ "$ESITO" = "0" ] && echo "fine" || echo "importazione non riuscita"
exit $ESITO
