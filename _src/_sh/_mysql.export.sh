#!/bin/bash

## ESPORTAZIONE A MANO DI UN DATABASE IN usr/database/<data>/
#
# Scrive due file nella cartella usr/database/AAAAMMGGhhmm/ del deploy:
#
#   mysql.schema.sql    la sola struttura, con routine ed eventi; i DEFINER diventano
#                       CURRENT_USER() e i contatori AUTO_INCREMENT spariscono, cosi' lo schema
#                       si carica su un altro server senza l'utente di origine e senza
#                       portarsi dietro la numerazione
#   mysql.data.sql      i soli dati, come REPLACE a colonne esplicite, senza la tabella
#                       __patch__ ( che dice quali patch ha il database di destinazione, non
#                       quello di origine ); lo ricarica _mysql.import.sh
#
# Si lancia a mano, senza argomenti, e chiede i parametri di connessione: per questo da cron non
# si puo' usare, e il backup notturno del database lo fa _backup.nightly.sh.
#
# NOTA sulle credenziali: la password arriva a mysqldump con MYSQL_PWD e non con -p, come in
# _backup.nightly.sh e _mysql.upgrade.sh: sulla riga di comando la vedrebbe chiunque guardi la
# lista dei processi. Fino al 02/12/2026 passava con -p in chiaro.
#
# uso: _mysql.export.sh
#

## livelli per la root del sito
RL="../../"

## directory corrente
cd $(dirname "$0")

## passo alla cartella del deploy
cd $RL

## pulizia schermo
clear

## informazioni
echo "lavoro su: $(pwd)"

## cartella di destinazione
DSTDIR="usr/database/$(date '+%Y%m%d%H%M')/"

## file di destinazione
FILE1=$DSTDIR"mysql.schema.sql"
FILE2=$DSTDIR"mysql.data.sql"

## file temporaneo
FILEC=$FILE1".clean"

## se la cartella di destinazione c'e' o si riesce a creare
if mkdir -p "$DSTDIR"; then

    read -p "indirizzo del server: " SRVADDR

    read -p "porta del server: " SRVPORT

    read -p "nome utente: " SRVUSER

    read -s -p "password: " SRVPASS && echo

    read -p "database: " SRVDBNAME

    # la password passa dall'ambiente, non dalla riga di comando ( vedi la nota in testa )
    export MYSQL_PWD="$SRVPASS"

    mysqldump -h "$SRVADDR" -P "${SRVPORT:-3306}" -u "$SRVUSER" --no-data --opt --routines --single-transaction --events "$SRVDBNAME" > "$FILE1"
    mysqldump -h "$SRVADDR" -P "${SRVPORT:-3306}" -u "$SRVUSER" --no-create-info --complete-insert --opt --single-transaction --ignore-table="$SRVDBNAME".__patch__ --replace "$SRVDBNAME" > "$FILE2"

    unset MYSQL_PWD

    # il DEFINER si riconosce fra backtick e non dalla forma del nome: fino al 02/12/2026 la regola
    # voleva un utente di sole minuscole, e un DEFINER=`glis_web`@`localhost` restava nello schema
    sed -E 's/DEFINER=`[^`]+`@`[^`]+`/DEFINER=CURRENT_USER()/g; s/ AUTO_INCREMENT=[0-9]*\b//g' "$FILE1" > "$FILEC"
    cat "$FILEC" > "$FILE1" && rm -f "$FILEC"

else

    echo "cartella $DSTDIR non creata"

fi
