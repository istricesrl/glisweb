#!/bin/bash

# TODO documentare
# questo script è un buon posto dove mettere la documentazione su come GlisWeb gestisce i permessi
#

## pulizia schermo
# solo a terminale: lanciato da cron ( manutenzione-siti, _gw.upgrade.sh ) TERM non c'e' e clear sporca il log
[ -t 1 ] && clear

## livelli per la root del sito
# NOTA questo script deve girare nella cartella SUPERIORE a quella di installazione!
RL="../../"
RP="../"

## directory corrente
cd $(dirname "$0")

## funzioni
. ./_lib/_functions.sh

## verifica utente root
check-root

## passo alla cartella del deploy
cd $RL

## ricaavo il nome del deploy
SUB=$( basename $( pwd ) )

## passo alla cartella principale
cd $RP

## informazioni
echo "lavoro su: $(pwd)"

## proprietario, gruppo e modi
# Di norma il codice e' di root e il server web lo legge dal gruppo www-data, senza poterlo
# scrivere ( cartelle 2550, file 640, script 550 ).
#
# Su CloudPanel no: il deploy sta in /home/<utente>/htdocs/ e php-fpm gira come l'utente del
# sito ( il pool ha user = <utente> ), che non e' nel gruppo www-data. Con root:www-data il
# pool non legge piu' niente e il sito risponde "File not found"; e con le cartelle 2550
# nemmeno il proprietario scrive, quindi composer, che li' gira come l'utente del sito, si
# ferma. Su CloudPanel proprietario e gruppo sono quelli dell'utente del sito, e il
# proprietario scrive ( cartelle 2750, script 750 ).
# Osservato il 27/11/2026 aggiornando un deploy CloudPanel alla 2.0.2.
OWNER="root"
GROUP="www-data"
WEBUSER="www-data"
GITOWNER="root:root"
DMODE="2550"
FMODE="640"
XMODE="550"
DEPLOY="$( pwd )/$SUB"
if [ -d /home/clp ] || command -v clpctl >/dev/null 2>&1; then
    if [[ "$DEPLOY" =~ ^/home/([^/]+)/htdocs/ ]] && id "${BASH_REMATCH[1]}" >/dev/null 2>&1; then
        OWNER="${BASH_REMATCH[1]}"
        GROUP=$( id -gn "$OWNER" )
        WEBUSER="$OWNER"
        GITOWNER="$OWNER:$GROUP"
        DMODE="2750"
        XMODE="750"
        echo "CloudPanel: proprietario $OWNER:$GROUP"
    fi
fi

## utente FTP
if [ -f "ftpuser.conf" ]; then
    FTPUSER=$( cat ftpuser.conf | tr -d '[:space:]' )
    echo "utente FTP rilevato: $FTPUSER"
else
    FTPUSER="$WEBUSER"
fi

## cambio proprietario
chown -R $OWNER:$GROUP ./$SUB/
#find ./$SUB/src/templates                                                           -exec chown -R $FTPUSER:www-data {} \;
#find ./$SUB/src/tpl                                                                 -exec chown -R $FTPUSER:www-data {} \;
#find ./$SUB/tmp                                                                     -exec chown -R www-data:www-data {} \;
#find ./$SUB/var                                                                     -exec chown -R $FTPUSER:www-data {} \;
#find ./$SUB/var/cache                                                               -exec chown -R www-data:www-data {} \;

# src/templates, src/tpl e tmp non ci sono su tutti i deploy: l'errore sulla cartella che manca e' rumore nel log di cron
chown -R $FTPUSER:$GROUP ./$SUB/src/templates 2>/dev/null
chown -R $FTPUSER:$GROUP ./$SUB/src/tpl 2>/dev/null
chown -R $WEBUSER:$GROUP ./$SUB/tmp 2>/dev/null
chown -R $FTPUSER:$GROUP ./$SUB/var
# Il chown sopra cambia owner anche ai file in var/log/ creati da www-data
# (umask 0022 → mode 644). Da quel momento www-data resta solo nel gruppo e
# non può più appendere ai log esistenti (mode 644 = no write per gruppo),
# causando warning ricorrenti "fopen ... Permesso negato" su loggerLatest().
# Forziamo 660 sui file di log per ripristinare la scrivibilità di gruppo.
find ./$SUB/var/log -type f -exec chmod 660 {} +
chown -R $WEBUSER:$GROUP ./$SUB/var/cache

## cartella .git
# NB: il test va fatto sul percorso completo. Qui siamo nella cartella SUPERIORE al deploy
# ( piu' sopra c'e' `cd $RP` ), quindi `[ -d ".git" ]` guardava <sito>/.git, che non esiste
# quasi mai: il ramo non entrava e .git restava root:www-data come tutto il resto, cioe'
# leggibile dal gruppo di Apache. Non e' un buco - il .htaccess nega .git - ma il codice non
# faceva quello che dice, e il prune dei find piu' sotto da' per scontato che questo chown
# sia avvenuto.
if [ -d "./$SUB/.git" ]; then
    chown -R $GITOWNER ./$SUB/.git
fi

## cartella .github
if [ -d "./$SUB/.github" ]; then
    chown -R $GITOWNER ./$SUB/.github
fi

## informazioni
echo "impostati proprietari e gruppi, modifico i permessi"

## cambio permessi (silenzioso)
#
# Note sulle ottimizzazioni rispetto alla versione storica:
#
# 1. `-exec ... +` invece di `-exec ... \;`
#    Con `\;` find lancia una fork+exec di chmod per ogni singolo file. Su un
#    deploy con decine di migliaia di file sono decine di migliaia di fork e lo
#    script impiega minuti. Con `+` find raggruppa gli argomenti come fa xargs e
#    invoca chmod una volta ogni ARG_MAX file: il numero di fork crolla di un
#    paio di ordini di grandezza e il tempo totale passa da minuti a secondi.
#
# 2. Prune di `.git` e `var/log`
#    - `.git` è già gestito sopra (chown -R root:root) e non deve essere toccato
#      dai find generici. La vecchia clausola `-not \( -path ".git" -prune \)`
#      NON pruneva nulla: `-path` confronta con il path completo prodotto da
#      find (es. `./dev/.git`), non con il singolo segmento `.git`.
#    - `var/log` contiene tipicamente ~90% dei file del deploy. È popolato a
#      runtime da Apache/PHP-FPM con permessi già corretti del processo
#      scrivente, quindi resettarlo ad ogni giro è lavoro inutile. In più i suoi
#      file venivano in precedenza chmoddati due volte (prima 640 dal find
#      generico, poi 660 dal find su `var/`).
#
# Pattern di prune usato:
#     find ROOT \( -path P1 -o -path P2 \) -prune -o <filtro> -exec ... +
# La sotto-espressione `\( ... \) -prune` matcha i path da escludere e ne
# impedisce la discesa; l'`-o` finale fa sì che `-exec` venga applicato solo
# agli elementi che NON hanno fatto match con la prune.

# IL 2 DAVANTI AL MODO DELLE DIRECTORY E' IL SETGID, E NON E' UN REFUSO
#
# Senza setgid, un file creato da root dentro queste cartelle nasce root:root, perche' eredita
# il gruppo primario di chi lo crea. Apache gira come www-data e NON lo legge: risponde 403, e
# se il file e' il .htaccess o una cartella alta risponde 403 a TUTTO il sito.
#
# Non e' teoria: e' successo su glisweb, dove il sito ha servito 403 dal 25 agosto all'8
# settembre 2026, con 54.000 errori al giorno e 16 MB di log, mentre gli altri deploy della
# flotta interrogavano invano current.version per sapere se erano aggiornati.
#
# A creare file da root qui dentro sono git ( merge, checkout, i riallineamenti ), gli script
# di resync e qualunque salvataggio che scriva un file nuovo invece di riscriverlo in place.
# Con il setgid il gruppo lo eredita la cartella, e il problema non si pone a prescindere da
# chi scrive.
#
# Il setgid sopravvive ai chmod successivi: Linux non lo azzera quando si da' un modo assoluto
# a una DIRECTORY ( a differenza dei file ). Quindi basta impostarlo qui una volta.

# permessi base sull'intero deploy (escludendo .git e var/log)
find ./$SUB/                    \( -path "./$SUB/.git" -o -path "./$SUB/var/log" \) -prune  -o -type d                                  -exec chmod $DMODE {} +
find ./$SUB/                    \( -path "./$SUB/.git" -o -path "./$SUB/var/log" \) -prune  -o -type f                                  -exec chmod $FMODE {} +
find ./$SUB/                    \( -path "./$SUB/.git" -o -path "./$SUB/var/log" \) -prune  -o -name '*.sh'                             -exec chmod $XMODE {} +

# permessi aggiuntivi per le cartelle scrivibili dal framework
# (su `var/` si esclude di nuovo `var/log` per non descendervi)
find ./$SUB/.git/hooks          -type f                                                                                                 -exec chmod ug+x {} +
find ./$SUB/.githooks           -type f                                                                                                 -exec chmod ug+x {} +
# gli script delle skill ( .claude/skills/<skill>/bin/ ) non finiscono in .sh e il chmod 640 qui sopra toglie loro
# il bit di esecuzione, che git registra nell'indice: senza questa riga il deploy li vede modificati
find ./$SUB/.claude/skills/*/bin -type f                                                                                                -exec chmod ug+x {} + 2>/dev/null
find ./$SUB/src/tpl             -type d                                                                                                 -exec chmod 2770 {} + 2>/dev/null
find ./$SUB/src/templates       -type d                                                                                                 -exec chmod 2770 {} + 2>/dev/null
find ./$SUB/mod/*/src/templates -type d                                                                                                 -exec chmod 2770 {} + 2>/dev/null
find ./$SUB/tmp                 -type d                                                                                                 -exec chmod 2770 {} + 2>/dev/null
find ./$SUB/var                 -path "./$SUB/var/log" -prune                               -o -type d                                  -exec chmod 2770 {} +

find ./$SUB/src/tpl             -type f                                                                                                 -exec chmod 660 {} + 2>/dev/null
find ./$SUB/src/templates       -type f                                                                                                 -exec chmod 660 {} + 2>/dev/null
find ./$SUB/mod/*/src/tpl       -type f                                                                                                 -exec chmod 660 {} + 2>/dev/null
find ./$SUB/mod/*/src/templates -type f                                                                                                 -exec chmod 660 {} + 2>/dev/null
find ./$SUB/tmp                 -type f                                                                                                 -exec chmod 660 {} + 2>/dev/null
find ./$SUB/var                 -path "./$SUB/var/log" -prune                               -o -type f                                  -exec chmod 660 {} +

# var/log è pruned dai find sopra per non resettare i ~90% dei file del deploy
# che vivono lì; ma le sue cartelle devono comunque essere scrivibili dal
# framework runtime (Apache/PHP-FPM) altrimenti non può creare nuovi log file.
#
# NON BASTA LA RADICE, e serve proprio a causa del chown -R su var/ piu' sopra.
# Le sottocartelle ( slow/, task/, cron/, mysql/, job/... ) le crea www-data a
# runtime con umask 0022, quindi nascono 755 di www-data. Il chown le passa a
# $FTPUSER e da quel momento www-data e' solo nel gruppo, che non scrive: ogni
# log che va in una sottocartella smette di essere scritto, in silenzio, e i task
# di potatura non riescono piu' a cancellare. Dove $FTPUSER e' www-data non
# succede niente, ed e' per questo che non si vede su DEV.
#
# Osservato il 2026-10-01 su un deploy in produzione con FTPUSER dedicato: dopo
# un giro di questo script var/log/slow, var/log/task e var/log/cron sono rimaste
# 755 e non vi si e' piu' scritto un file.
#
# Si cercano solo le directory, che sono poche: find non fa stat sui file per
# riconoscerle ( usa il tipo restituito da readdir ), quindi il costo resta basso
# anche con centinaia di migliaia di log.
[ -d "./$SUB/var/log" ] && find ./$SUB/var/log -type d -exec chmod 2770 {} +

# la radice del deploy non la scrive il server web: _src/_config.php si ferma se DIR_BASE e' scrivibile.
# Di norma lo garantisce gia' DMODE ( 2550 ), ma su CloudPanel il proprietario e' l'utente del pool e le
# cartelle sono 2750, quindi la radice resta scrivibile per php-fpm: il 21/12/2026 www.fabiomosti.it,
# messo in sicurezza dopo l'aggiornamento, ha risposto 55 minuti "la cartella di installazione e'
# scrivibile". Si toglie la scrittura alla sola radice, come era stato fatto a mano il 27/11/2026
chmod u-w "./$SUB/"

# informazioni
echo "permessi modificati"

## TODO
# fare una modalità "paranoia" in cui:
# - il server web può solo leggere a parte quelle due o tre cartelle dove deve scrivere
# - le cartelle .git .github e il file .gitignore sono di proprietà di root
# - valutare altre restrizioni
#
# NOTE
#
# file su cui il framework può scrivere
# 640 -> rw-r-----
#
# cartelle su cui il framework può scrivere
# 750 -> rwxr-x---
#
# file su cui il framework non può scrivere
# 440 -> r--r-----
#
# cartelle su cui il framework non può scrivere
# script che il framework può eseguire ma non scrivere
# 550 -> r-xr-x---
#
