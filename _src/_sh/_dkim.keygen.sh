#!/bin/bash

## CHIAVI DKIM DI UN DOMINIO IN etc/secret/<dominio>/
#
# Scrive nella cartella etc/secret/<dominio>/ del deploy la coppia di chiavi con cui sendMail() di
# _src/_lib/_mail.tools.php firma la posta di quel dominio, e stampa il record DNS da pubblicare:
#
#   dkim.private.pem    la chiave privata RSA a 2048 bit, in PEM
#   dkim.public.pem     la chiave pubblica in DER codificato base64 su una riga, cioe' gia' nella
#                       forma che va nel campo p= del record ( il nome .pem e' storico )
#
# Il record e' un TXT sul nome glisweb._domainkey.<dominio>: glisweb e' il selettore fisso che
# sendMail() dichiara nella firma. Lo script lo stampa intero e spezzato in stringhe da 255
# caratteri, perche' una stringa TXT non ne puo' tenere di piu' e una chiave a 2048 bit li supera:
# alcuni pannelli DNS spezzano da soli, altri vogliono le stringhe gia' separate fra virgolette.
#
# Lo script non distrugge niente: se la chiave privata c'e' gia' non la rigenera ( il record
# pubblicato smetterebbe di corrispondere ) e si limita a ristampare il record; se manca solo la
# pubblica la ricava dalla privata.
#
# I permessi sono quelli delle chiavi dei deploy: root:www-data, 640 i file e 550 le cartelle,
# cosi' Apache legge e nessuno scrive. Il proprietario root lo puo' mettere solo root: lanciato da
# un altro utente lo script imposta i modi e avvisa che il proprietario resta da sistemare.
#
# NOTA sulla passphrase: la chiave nasce senza. sendMail() la sa usare, ma la deve leggere da
# etc/secret/<dominio>/dkim.password.key, cioe' dalla stessa cartella e con gli stessi permessi
# della chiave: chi legge l'una legge l'altra, e la passphrase non protegge niente. La protezione
# vera sono i permessi della cartella.
#
# STORIA fino al 02/12/2026, su glisweb, lo script non controllava il dominio ( un ../ scriveva
# fuori da etc/secret/ ), lasciava i permessi dell'umask, puliva lo schermo e annunciava come
# secondo argomento una password che poi non usava.
#
# uso: _dkim.keygen.sh <dominio>
#

## livelli per la root del sito
RL="../../"

## directory corrente
cd $(dirname "$0")

## passo alla cartella del deploy
cd $RL

## informazioni
echo "lavoro su: $(pwd)"

## dominio, in minuscolo
DOMINIO="${1,,}"

## controllo del dominio: solo etichette di lettere, cifre e trattini separate da punti, quindi
## niente barre, niente ../ e niente nomi che non siano un dominio
if [ -z "$DOMINIO" ]; then
    echo "uso: $0 <dominio>"
    exit 1
elif [[ ! "$DOMINIO" =~ ^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$ ]]; then
    echo "dominio non valido: $1"
    exit 1
fi

## cartelle e file
SECRET="etc/secret"
CARTELLA="$SECRET/$DOMINIO"
PRIVATA="$CARTELLA/dkim.private.pem"
PUBBLICA="$CARTELLA/dkim.public.pem"

## i file nascono gia' chiusi: la privata non e' mai leggibile da altri, nemmeno per un attimo
umask 027

## cartelle
mkdir -p "$CARTELLA" || exit 1

## chiave privata
if [ -s "$PRIVATA" ]; then
    echo "la chiave privata per $DOMINIO c'e' gia', non la rigenero"
else
    if [ -s "$PUBBLICA" ]; then
        echo "ATTENZIONE: c'era la chiave pubblica senza la privata, la sostituisco"
    fi
    openssl genrsa -out "$PRIVATA" 2048 2>/dev/null || { echo "chiave privata non generata"; exit 1; }
    rm -f "$PUBBLICA"
fi

## chiave pubblica, ricavata dalla privata se manca
if [ ! -s "$PUBBLICA" ]; then
    openssl rsa -in "$PRIVATA" -pubout -outform der 2>/dev/null | openssl base64 -A > "$PUBBLICA"
    if [ ! -s "$PUBBLICA" ]; then
        rm -f "$PUBBLICA"
        echo "chiave pubblica non ricavata da $PRIVATA"
        exit 1
    fi
fi

## permessi: 640 i file, 550 la cartella del dominio
chmod 640 "$PRIVATA" "$PUBBLICA"
chmod 550 "$CARTELLA"

## proprietario: root:www-data se si puo', altrimenti si avvisa
if [ "$(id -u)" = "0" ]; then
    chown root:www-data "$PRIVATA" "$PUBBLICA" "$CARTELLA"
else
    echo "ATTENZIONE: non sono root, il proprietario di $CARTELLA va portato a root:www-data"
fi

## record DNS
RECORD="v=DKIM1; k=rsa; p=$(cat "$PUBBLICA")"
echo
echo "record TXT glisweb._domainkey.$DOMINIO."
echo
echo "intero:"
echo "$RECORD"
echo
echo "in stringhe da 255 caratteri:"
echo "$RECORD" | fold -w 255 | sed 's/.*/"&"/' | paste -sd ' '
