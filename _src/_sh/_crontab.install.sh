#!/bin/bash

## pulizia schermo
clear

## azione
if [ -n "$3" ]; then
    case "$1" in

        "install")
            # flock -n: se la chiamata del minuto prima e' ancora appesa questa salta, invece di accumularsi;
            # -m 290: nessuna chiamata dura piu' di cinque minuti ( 22/12/2026, web03 caduto per OOM con 56 curl appesi )
            echo "* *     * * *   root    flock -n /run/lock/cron-$( echo $3 | tr '.' '-' )-api-cron.lock curl -s -m 290 '$2://$3/api/cron' > /dev/null" > /etc/cron.d/$( echo $3 | tr -d '.' | tr -d '-' )
            echo "crontab per $3 installato"
        ;;

        "remove")
            rm -f /etc/cron.d/$( echo $3 | tr -d '.' | tr -d '-' )
        ;;

    esac
else
    echo "$0 install|remove http|https url"
fi
