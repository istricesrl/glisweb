#!/bin/bash

## livelli per la root del sito
RL="../../"

## directory corrente
cd $(dirname "$0")

## funzioni
. ./_lib/_functions.sh

## passo alla cartella del deploy
cd $RL

## informazioni
echo "lavoro su: $(pwd)"

## pulizia schermo
clear

## prendo il nome del repository e capisco se e' un repository del framework
#
# Fix 2026-09-09: fino a qui la guardia guardava SOLO il nome del remote e cercava la stringa
# 'glisweb'. Bastava quindi che un repository del framework si chiamasse diversamente perche' la
# guardia non lo intercettasse: glisdev e glistest hanno tutt'e due il remote 'glisdev.git', e su
# quei due lo script sarebbe partito, avrebbe fatto `rm -rf ./_*` sul sorgente del framework e
# avrebbe spezzato la condivisione di inode con glisweb. L'unica cosa che li proteggeva era che
# non hanno update.branch.conf e quindi il cron notturno li salta: una protezione per omissione,
# che sarebbe caduta al primo lancio a mano.
#
# Il controllo che regge davvero e' il secondo, e guarda il CONTENUTO invece del nome: su un
# repository del framework i file standard sono versionati, perche' sono il sorgente; su un
# deploy cliente arrivano dallo zip e il .gitignore ( che viene da _usr/_deploy/_git/ ) li
# esclude con `_*/`. Verificato su tutti i deploy della macchina: 1 sui tre repository del
# framework, 0 sui cinque deploy cliente. Non si aggira rinominando un remote.
FRAMEWORK=""

if [[ -d "./.git" ]]; then

    for r in $( git remote ); do
        GITNAME="$GITNAME "$( basename $(git remote get-url $r) )
    done

    if [ -n "$( git ls-files -- _src/_config.php 2>/dev/null )" ]; then
        FRAMEWORK="1"
    fi

fi

## se sto lavorando sul framework
if [ -n "$FRAMEWORK" ] || [ -n "$( echo $GITNAME | grep 'glisweb' )" ]; then

    echo "stai lavorando sul framework ($GITNAME), utilizza git per rimanere aggiornato"
    echo

    if [ -n "$FRAMEWORK" ]; then
        echo "i file standard _* sono versionati in questo repository, quindi ne è il sorgente:"
        echo "aggiornarlo da uno zip cancellerebbe il lavoro non ancora pubblicato e, dove i file"
        echo "sono hard-linked con un altro deploy del framework, spezzerebbe la condivisione"
    else
        echo "NOTA: potresti ricevere questo messaggio anche se sei su un repository custom che"
        echo "però contiene 'glisweb' nel nome; rinomina il tuo repository affinché non contenga"
        echo "la parola riservata 'glisweb' nel nome"
    fi

else

    # output
    if [[ -n "$GITNAME" ]]; then
        echo "stai lavorando su $GITNAME, aggiorno il framework"
    fi

    # se è specificata una branch di aggiornamento
    if [[ -n "$1" ]]; then

        # il framework si aggiorna solo in dev/: test/ e prod/ ( o stable/, il nome di prima ) lo ricevono da dev/ con _deploy.run.sh,
        # insieme al codice del progetto che ci e' stato provato sopra. Lo si riconosce dal nome della
        # cartella e da una dev/ accanto: un'installazione singola ( un hosting senza le cartelle dei
        # deploy ) si aggiorna da se' come sempre. GW_UPGRADE_FORZA=1 lo fa fare lo stesso
        STADIO=$( basename "$( pwd )" )
        if [ "$STADIO" = "test" -o "$STADIO" = "prod" -o "$STADIO" = "stable" ] && [ -d ../dev ] && [ -z "$GW_UPGRADE_FORZA" ]; then
            echo "ERRORE: questa e' la cartella $STADIO di un deploy che ha anche dev/: il framework si aggiorna"
            echo "        in dev/ e arriva qui con _deploy.run.sh $STADIO. Il framework NON viene toccato"
            echo "        ( GW_UPGRADE_FORZA=1 per farlo lo stesso )"
            exit 1
        fi

        # repository da cui scaricare il branch
        #
        # alcuni deploy si aggiornano da glisdev invece che da glisweb: lo dice il file
        # update.repository.conf nella root del deploy, accanto a update.branch.conf, oppure il
        # terzo argomento, che ha la precedenza ( il secondo e' gia' il profilo del database ).
        # Senza l'uno e l'altro vale glisweb, com'e' sempre stato. Il nome si controlla QUI, prima
        # del backup, perche' un nome sbagliato non deve toccare niente
        REPO="glisweb"
        if [ -n "$3" ]; then
            REPO="$3"
        elif [ -s ../update.repository.conf ]; then
            REPO=$( tr -d '[:space:]' < ../update.repository.conf )
        fi

        case "$REPO" in
            glisweb|glisdev)
                echo "aggiorno dal repository istricesrl/$REPO"
                ;;
            *)
                echo "ERRORE: repository '$REPO' non ammesso ( glisweb o glisdev ), il framework NON viene toccato"
                exit 1
                ;;
        esac

        # composer si cerca QUI, prima del backup e del `rm -rf ./_*`
        #
        # lanciato da cron il PATH e' spesso solo /usr/bin:/bin, e dove composer sta in
        # /usr/local/bin ( CloudPanel, installazione dal sito di composer ) non lo si trovava:
        # l'aggiornamento proseguiva col vendor vecchio, che non va bene col composer.json nuovo.
        # Senza composer non si aggiorna niente, come per il repository sbagliato.
        # Osservato il 27/11/2026 aggiornando un deploy CloudPanel alla 2.0.2.
        COMPOSER=$( PATH="$PATH:/usr/local/bin:/usr/bin:/bin" command -v composer )
        if [ -z "$COMPOSER" ]; then
            echo "ERRORE: composer non trovato ( PATH, /usr/local/bin, /usr/bin, /bin ), il framework NON viene toccato"
            exit 1
        fi
        echo "uso composer: $COMPOSER"

        cartellaDisallineamenti="../$DISALLINEAMENTI_SUBDIR/$( date '+%Y%m%d%H%M%S' )/"

        echo "inizio il backup"

        EXCLUDE=".git .github _src/_lib/_ext _usr/_docs/_html _usr/_docs/_pdf tmp var"
        for i in $EXCLUDE; do
            EXC="$EXC --exclude=./$i"
        done

        # faccio il backup della cartella corrente
        #
        # I backup non stanno piu' sparsi nella root del progetto ma in ../$BACKUP_SUBDIR/:
        # il mkdir -p serve al primo giro dopo il cambio di layout, quando la sottocartella
        # ancora non esiste e senza di lui il tar fallirebbe.
        BACKUPFILE="../$BACKUP_SUBDIR/backup.$( date '+%Y%m%d%H%M%S' ).tar.gz"

        mkdir -p "../$BACKUP_SUBDIR"

        tar $EXC -czf "$BACKUPFILE" .

        # Il backup e' l'UNICA copia di cio' che il `rm -rf ./_*` piu' sotto distrugge: se non
        # c'e', ci si ferma prima di distruggere, come per il download fallito.
        #
        # NOTA non si guarda l'uscita di tar: su un sito vivo vale 1 anche solo perche' un file
        # e' cambiato mentre lo leggeva, e un aggiornamento che si rifiuta di partire ogni notte
        # per un warning e' peggio del problema. Si guarda il risultato, come per lo zip.
        if [ ! -s "$BACKUPFILE" ]; then
            echo "ERRORE: backup $BACKUPFILE assente o vuoto, il framework NON viene toccato"
            exit 1
        fi

        # salvo i disallineamenti rispetto alla versione correntemente installata
        #
        # NOTA: l'elenco dei percorsi tracciati sta in disallineamenti-elenco(), in
        # _src/_sh/_lib/_functions.sh, insieme al confronto. Copre le cartelle con underscore
        # piu' i dotfile e i file di root che il cp del framework qui sotto sovrascrive.
        # Restano fuori .gitignore e .githooks: il .gitignore lo riscrive comunque la riga
        # dedicata piu' sotto, prendendolo da _usr/_deploy/_git/.
        #
        disallineamenti-manifest-controlla

        case $? in

            0)
                disallineamenti-raccogli "$( disallineamenti-elenca )" "$cartellaDisallineamenti"
                ;;

            2)
                echo "ATTENZIONE: $DISALLINEAMENTI_MANIFEST c'è ma non riesco a leggerlo."
                echo "            Raccolta dei disallineamenti SALTATA: le modifiche locali di questo"
                echo "            deploy stanno per essere sovrascritte senza essere raccolte."
                mkdir -p $cartellaDisallineamenti
                ;;

            *)
                echo "ATTENZIONE: manifest dei checksum assente, è il primo aggiornamento da quando"
                echo "            la raccolta confronta il contenuto. Per questo giro ripiego sul"
                echo "            confronto per data, che NON vede le modifiche più vecchie"
                echo "            dell'ultimo aggiornamento. Il manifest viene scritto in fondo a"
                echo "            questo script, e dal prossimo giro il confronto sarà sul contenuto."

                # stesse esclusioni del confronto per contenuto: senza, il ripiego raccoglierebbe
                # anche il vendor riscritto da composer e la documentazione generata, che sono
                # 24.000 file su 28.000 e non sono disallineamenti di nessuno
                disallineamenti-raccogli "$( find ./_* ./.claude ./.github ./.htaccess ./composer.json \
                    \( -path './_src/_lib/_ext/*' -o -path './_usr/_docs/_html/*' -o -path './_usr/_docs/_pdf/*' \) -prune \
                    -o -newer ./var/latest.upgrade.conf -print 2>/dev/null )" "$cartellaDisallineamenti"
                ;;

        esac

        echo "backup completato"

        # branch da scaricare
        BRANCH=$1

        # profilo del database a cui applicare le patch: in cron non c'e' HTTP_HOST da cui
        # ricavarlo, quindi si dice; DEV se non lo si dice, come fa il cron del backup notturno
        STATO=${2:-DEV}

        # pulisco il nome del file zip dai prefissi
        BRANCHZIP=$( echo $BRANCH | sed -e "s/^feature\///" )
        BRANCHZIP=$( echo $BRANCHZIP | sed -e "s/^hotfix\///" )

        # pulisco il nome della cartella dai prefissi
        BRANCHDIR=${BRANCH////-}

        # residui di un tentativo precedente andato male: se restassero, i controlli qui sotto
        # li scambierebbero per il risultato di questo giro e darebbero via libera al rm -rf
        rm -rf ./$REPO-$BRANCHDIR
        rm -f ./$BRANCHZIP.zip

        # scarico il framework dal repository scelto
        #
        # ATTENZIONE: da qui alla riga del rm -rf ./_* non si distrugge ancora niente, ed e'
        # l'unico momento in cui ci si puo' ancora fermare. Fino al 2026-09-09 non ci si fermava:
        # ne' il wget ne' l'unzip erano controllati, e il rm -rf ./_* partiva comunque. Bastava
        # che GitHub non rispondesse, o che il branch fosse scritto male, per radere al suolo il
        # framework di un deploy e lasciarlo senza niente da rimetterci sopra: il cp subito dopo
        # non aveva nessuna sorgente da cui copiare. Sotto cron, di notte, in silenzio.
        #
        # Ogni controllo qui sotto esce PRIMA del rm -rf, quindi il deploy resta esattamente
        # com'era e riprova al giro successivo.
        if ! wget https://github.com/istricesrl/$REPO/archive/$BRANCH.zip; then
            echo "ERRORE: scaricamento di $BRANCH.zip fallito, il framework NON viene toccato"
            exit 1
        fi

        if [ ! -s ./$BRANCHZIP.zip ]; then
            echo "ERRORE: ./$BRANCHZIP.zip assente o vuoto dopo il download, il framework NON viene toccato"
            exit 1
        fi

        # scompatto il framework
        if ! unzip -qq ./$BRANCHZIP.zip; then
            echo "ERRORE: scompattamento di ./$BRANCHZIP.zip fallito, il framework NON viene toccato"
            exit 1
        fi

        # controllo che sia davvero un framework e non una pagina di errore rinominata .zip:
        # _src/_config.php e' il bootstrap, senza quello non c'e' niente da installare
        if [ ! -f ./$REPO-$BRANCHDIR/_src/_config.php ]; then
            echo "ERRORE: ./$REPO-$BRANCHDIR/ non contiene _src/_config.php, non sembra una"
            echo "        distribuzione del framework. Il framework NON viene toccato"
            exit 1
        fi

        # elimino il vecchio framework
        # NOTA: ./_* comprende anche il vendor _src/_lib/_ext (escluso dal backup):
        # lo metto da parte per non lasciare il sito senza dipendenze se composer fallisce
        if [ -d ./_src/_lib/_ext ]; then
            rm -rf ../_ext.prev
            cp -a ./_src/_lib/_ext ../_ext.prev
        fi
        rm -rf ./_*

        # installo la nuova versione
        cp -rf ./$REPO-$BRANCHDIR/{.[!.],}* ./

        # ripristino il vendor salvato (il rm -rf ./_* lo aveva eliminato): cosi'
        # l'autoload esiste gia' anche prima di lanciare composer
        if [ -d ../_ext.prev ]; then
            rm -rf ./_src/_lib/_ext
            mv ../_ext.prev ./_src/_lib/_ext
        fi

        # elimino la vecchia cartella
        rm -rf ./$REPO-$BRANCHDIR
        rm -rf ./$BRANCHZIP.zip

        # installo il .gitignore se è presente un repository .git
        if [ -f ./_usr/_deploy/_git/.gitignore -a -d ./.git ]; then
            cp -f ./_usr/_deploy/_git/.gitignore ./.gitignore
        fi

        # aggiorno composer (Composer 2); se fallisce mantengo il vendor precedente
        # gia' ripristinato sopra, cosi' il sito non resta mai senza dipendenze
        export COMPOSER_ALLOW_SUPERUSER=1
        if "$COMPOSER" update -n; then
            echo "composer update ok"
        else
            echo "ATTENZIONE: composer update fallito, mantengo il vendor precedente"
        fi

        # verifica che l'autoload sia presente: se manca il framework non parte
        if [ ! -f ./_src/_lib/_ext/autoload.php ]; then
            echo "ERRORE: ./_src/_lib/_ext/autoload.php mancante dopo l'aggiornamento"
        fi

        ## patch del database
        #
        # il codice nuovo si aspetta il database delle sue patch: fino al 01/10/2026 questo script
        # aggiornava il codice ogni notte e le patch restavano da lanciare a mano, quindi per un
        # tempo indefinito il codice girava su un database che non aveva le sue colonne
        #
        # _mysql.upgrade.sh applica solo le patch sopra il livello di __patch__, fa il dump prima
        # di applicare ( e non applica niente se il dump non riesce ), si ferma al primo errore; se
        # non c'e' niente da applicare esce subito, senza dump. Un fallimento non ferma
        # l'aggiornamento: lo si dice qui, e la pagina di stato del framework lo segnala finche'
        # qualcuno non applica la patch
        #
        # va PRIMA dei permessi, perche' quello che scrive ( log, dump ) nasca gia' coi permessi giusti
        #
        # NODB al posto del profilo aggiorna solo codice e vendor: niente gradino e niente patch, per un
        # database che non si deve toccare ( p.es. sotto il canone, in attesa di una decisione; 27/11/2026 )
        if [ "$STATO" = "NODB" ]; then

            echo "NODB: database non toccato, niente gradino e niente patch"

        elif [ -x ./_src/_sh/_mysql.upgrade.sh ]; then

            # un database rimasto alla linea di release precedente passa prima dal suo ultimo rilascio:
            # se il gradino non riesce, _mysql.upgrade.sh qui sotto lo rifiuta e lo dice
            # ( la funzione si carica all'avvio, dal framework di prima: al primo giro puo' non esserci )
            if type gw-gradino > /dev/null 2>&1; then
                gw-gradino $STATO $REPO
            fi

            if ./_src/_sh/_mysql.upgrade.sh $STATO --si; then
                echo "patch del database applicate"
            else
                echo "ATTENZIONE: patch del database non applicate, lanciare a mano _src/_sh/_mysql.upgrade.sh $STATO"
            fi

        fi

        ## permessi
        ./_src/_sh/_lamp.permissions.secure.sh

        ## controllo del sito aggiornato
        #
        # fino al 21/10/2026 l'aggiornamento finiva qui comunque andasse, e un framework che mandava il
        # sito in errore restava installato fino a che qualcuno se ne accorgeva. Se ../update.check.conf
        # elenca degli URL ( uno per riga ) li si chiede adesso: un errore del server o nessuna risposta
        # riportano i file _* di prima dal backup fatto all'inizio. Il database non torna indietro: le
        # patch sono compatibili all'indietro, e il codice di prima gira anche sul database aggiornato
        if [ -s ../update.check.conf ]; then

            rm -rf ./var/cache/*
            controlloKO=""
            # la cache delle pagine e' vuota e la prima richiesta la ricostruisce: fino al 21/12/2026 si aspettava
            # 60 secondi, e su utensilerialughese, dove la ricostruzione dura di piu', il controllo prendeva HTTP 000
            # e annullava proprio l'aggiornamento che la correggeva. Ora si aspetta quanto il lock della ricostruzione
            # ( CONTENTS_PAGES_LOCK_TTL, 600 s, come il task della cache in _functions.sh ), e un 503 ( la
            # ricostruzione la sta facendo un visitatore, vedi _300.pages.php ) o un 000 si riprovano tre volte
            for URL in $( grep -v '^\s*#' ../update.check.conf ); do
                for TENTATIVO in 1 2 3; do
                    CODE=$( curl -s -o /dev/null -w '%{http_code}' --max-time 600 "$URL" )
                    echo "controllo di $URL ( tentativo $TENTATIVO ): HTTP $CODE"
                    case "$CODE" in
                        503|000) [ "$TENTATIVO" -lt 3 ] && sleep 30 ;;
                        *) break ;;
                    esac
                done
                case "$CODE" in
                    5??|000) controlloKO="1" ;;
                esac
            done

            if [ -n "$controlloKO" ]; then

                echo "ERRORE: il sito non risponde dopo l'aggiornamento, rimetto il framework di prima da $BACKUPFILE"

                # stessa sequenza dell'installazione: il vendor non e' nel backup e si conserva
                rm -rf ../_ext.prev
                cp -a ./_src/_lib/_ext ../_ext.prev
                rm -rf ./_*
                tar -xzf "$BACKUPFILE" --wildcards './_*'
                rm -rf ./_src/_lib/_ext
                mv ../_ext.prev ./_src/_lib/_ext
                ./_src/_sh/_lamp.permissions.secure.sh
                rm -rf ./var/cache/*

                echo "framework di prima ripristinato: l'aggiornamento e' annullato"
                exit 1

            fi

        else
            echo "NOTA: ../update.check.conf assente, nessun controllo del sito dopo l'aggiornamento"
        fi

        ## salvo la data di aggiornamento
        echo $(date '+%Y-%m-%d %H:%M:%S' ) > ./var/latest.upgrade.conf

        ## lo scrive root dopo _lamp.permissions.secure.sh: proprietario e permessi come la cartella var/
        chown --reference=./var ./var/latest.upgrade.conf 2>/dev/null
        chmod 640 ./var/latest.upgrade.conf

        ## documentazione
        #
        # le pagine della documentazione nascono dai sorgenti appena installati, quindi vanno
        # rifatte a ogni aggiornamento: fino al 21/09/2026 non le rigenerava nessuno - questo
        # script lo dichiarava in testa a _docs.build.sh e non lo faceva - e una pagina vecchia
        # non lo dice a chi la legge
        #
        # va DOPO i permessi, perche' _docs.build.sh richiude da se' i file che scrive, e PRIMA
        # del manifest qui sotto, per la stessa ragione per cui ci va composer: tutto cio' che
        # si scrive dopo la fotografia dell'albero torna domani notte fra i disallineamenti
        #
        # su un deploy cliente --all genera i soli documenti di progetto sotto usr/: quelli
        # dello standard vogliono var/docs.build.conf, che sul cliente non c'e'. Un fallimento
        # non ferma l'aggiornamento: il sito sta in piedi lo stesso, la documentazione no
        if [ -x ./_src/_sh/_docs.build.sh ]; then

            if ./_src/_sh/_docs.build.sh --all; then
                echo "documentazione rigenerata"
            else
                echo "ATTENZIONE: generazione della documentazione fallita"
            fi

        fi

        ## fotografo l'albero appena installato, per la raccolta del prossimo giro
        # va fatto DOPO composer e DOPO i permessi, cosi' il manifest descrive il deploy come
        # sara' letto domani: un manifest scritto prima segnalerebbe come disallineato tutto
        # cio' che composer e lo script dei permessi toccano subito dopo
        disallineamenti-manifest

        ## pulizia
        clear

        ## conferma
        # la verifica di autoload qui sopra segnala eventuali fallimenti di composer
        echo "aggiornamento del framework effettuato con successo"

        # se esistono disallineamenti da controllare
        if [ -d "$cartellaDisallineamenti" ]; then

            # elimino i disallineamenti già risolti
            #
            # NOTA il -print0 letto con while, e non "for ... in $( find )": nei percorsi
            # tracciati c'è già un file con lo spazio nel nome ( in _mod/_1200.todo/ ), e col
            # word splitting il diff finirebbe su due percorsi inesistenti. È lo stesso difetto
            # che aveva la raccolta qui sopra: correggerne uno solo lascia il lavoro a metà.
            #
            # NOTA il "! -name '*.diff'": con la pipe find STREAMMA, quindi senza il filtro
            # ripescherebbe i .diff che questo stesso ciclo sta creando, e produrrebbe dei
            # .diff.diff. Col vecchio $( find ) non succedeva perché find completava prima che
            # il ciclo cominciasse.
            while IFS= read -r -d '' disallineamento; do

                # file corrispondente nella versione appena installata
                originale="${disallineamento#$cartellaDisallineamenti}"

                # debug
                echo "faccio il diff di $disallineamento"
                echo "file originale: $originale"

                if [ -f "$originale" ]; then

                    # faccio il diff del file disallineato rispetto al file standard
                    diff -u "$originale" "$disallineamento" > "$disallineamento.diff"

                else

                    # il file non esiste a monte: è un'aggiunta locale, non una modifica.
                    # NOTA senza questo ramo diff scriverebbe l'errore su stderr ( che sotto cron
                    # si perde ) e lascerebbe un .diff VUOTO, indistinguibile da "nessuna
                    # differenza": un file nuovo verrebbe scambiato per un disallineamento già
                    # risolto e non verrebbe mai promosso. Con /dev/null il file compare per
                    # intero come aggiunta.
                    echo "  NOTA: $originale non esiste a monte, è un file nuovo"
                    diff -u /dev/null "$disallineamento" > "$disallineamento.diff"

                fi

                # esito del diff
                # NOTA diff esce con 0 se i file sono uguali e con 1 se sono diversi, cioè sempre
                # per un disallineamento ( e sempre nel ramo /dev/null ): non è un errore. Solo il
                # 2 lo è, e va detto qui, perché altrimenti si perde
                esitoDiff=$?
                if [ "$esitoDiff" -gt 1 ]; then
                    echo "  ATTENZIONE: diff fallito ( codice $esitoDiff ) per $disallineamento"
                fi

            done < <( find "$cartellaDisallineamenti" -type f ! -name '*.diff' -print0 )

        fi

        # uscita
        # NOTA esplicita: senza, il codice d'uscita dello script sarebbe quello dell'ultimo diff
        # del ciclo qui sopra, cioè 1, e manutenzione-siti leggerebbe come fallito un
        # aggiornamento riuscito ( successo il 25/11/2026 per gimbe, bernispa e utensilerialughese )
        exit 0

    else

        # sinossi
        echo "utilizzo: $0 <branch> [ DEV | TEST | PROD ] [ glisweb | glisdev ]"

    fi

fi
