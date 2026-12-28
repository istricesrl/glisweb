#!/bin/bash

## SCRIPT PER LA GENERAZIONE IN ANTICIPO DELLE COPIE MINIFICATE DI CSS E JAVASCRIPT
#
# genera sotto var/cache/min/ le copie minificate dei file .css e .js del deploy, le stesse che
# _src/_api/_pages.php genera al volo alla prima richiesta ( vedi _src/_lib/_minify.tools.php ):
# lanciato dopo un aggiornamento, evita che la prima pagina paghi la minificazione
#
#   _files.minimize.sh             genera le copie mancanti o piu' vecchie dell'originale
#   _files.minimize.sh --dry-run   elenca cosa genererebbe, non scrive niente
#
# le copie servono solo dove la minificazione e' accesa ( minify.profiles.<stato>.attiva, di default
# spenta in DEV e accesa in TEST e PROD ), ma generarle altrove non fa danni
#
# richiede matthiasmullie/minify ( Composer ): senza esce con 2; se una minificazione fallisce esce
# con 3, e il sito continua a servire l'originale
#
# NOTA fino al 02/12/2026 questo script installava yui-compressor e scriveva i .min. accanto agli
# originali, dentro i file standard: la versione nuova non scrive mai fuori da var/cache/min/
#
# NOTA lo script NON esegue "clear", come _docs.build.sh: puo' essere chiamato da altri script
#

## livelli per la root del sito
RL="../../"

## directory corrente
cd $(dirname "$0") || exit 1

## funzioni
. ./_lib/_functions.sh

## directory di lavoro
cd $RL || exit 1

## informazioni
echo "lavoro su: $(pwd)"

## esecuzione
#
# da root il PHP gira come www-data, come in _geografia.build.sh: le copie le riscrive poi il sito,
# che gira come www-data, e lanciato da root lascerebbe file root:root che non riesce a rigenerare
if [ "$(id -u)" = "0" ]; then
    ESEGUI="sudo -u www-data"
else
    ESEGUI=""
fi

## cartella delle copie
#
# va creata scrivibile da www-data prima del giro, perche' var/cache/ a riposo e' di root
mkdir -p ./var/cache/min
if [ -n "$ESEGUI" ]; then
    chown -R www-data:www-data ./var/cache/min
fi

## generazione
$ESEGUI php ./_src/_cli/_files.minimize.php "$@"

## fine elaborazione
exit $?
