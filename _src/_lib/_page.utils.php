<?php

    /**
     * libreria per la duplicazione e il cambio codice delle entità di contenuto
     *
     * Questa libreria contiene le funzioni che duplicano una pagina, una categoria del catalogo, un prodotto o un
     * articolo insieme agli oggetti collegati, e quelle che cambiano il codice di un prodotto o di un articolo.
     *
     * introduzione
     * ============
     * Le funzioni di duplicazione costruiscono l'albero delle tabelle figlie da copiare e lo passano a
     * mysqlDuplicateRowRecursive(), che duplica la riga principale e, seguendo le chiavi esterne, le righe collegate;
     * la copia prende il nome dell'originale seguito da " - duplicata" e il proprio id dall'AUTO_INCREMENT. Le tabelle
     * figlie elencate sono sempre le stesse, con due aggiunte:
     *
     * entità               | tabelle figlie duplicate
     * ---------------------|---------------------------------------------------------------------------------------
     * tutte                | contenuti, immagini, metadati, file, audio, video ( immagini, audio e video con i
     *                      | rispettivi contenuti ), menu, macro, pubblicazione
     * pagine               | in più __acl_pagine__
     * prodotti e articoli  | in più prezzi
     *
     * mysqlDuplicateRowRecursive() segue solo le tabelle che hanno davvero una chiave esterna verso quella copiata, e
     * un nome che nel database non c'è viene ignorato senza errori: pubblicazione e __acl_pagine__ non corrispondono a
     * nessuna tabella del canone ( le pubblicazioni stanno in pubblicazioni ), quindi pubblicazioni e permessi non
     * vengono copiati.
     *
     * Le funzioni di cambio codice partono dal fatto che dal 02/03/2026 l'id di prodotti e articoli è numerico e il
     * codice sta nella colonna codice ( UNIQUE ): cambiarlo è l'UPDATE di una colonna, e le righe che citano l'id non
     * vanno toccate; il dettaglio è nel docblock di rinominaEntita().
     *
     * Le funzioni sono pensate per essere chiamate dai task: su oldstable le usano i task *.duplicate.php e
     * *.recode.php dei moduli legacy di contenuti, agenda, catalogo e prodotti; i moduli della linea latest per ora
     * non le chiamano.
     *
     * costanti
     * ========
     * Questa libreria non definisce costanti.
     *
     * funzioni
     * ========
     * Le funzioni di questa libreria sono divise in gruppi in base al lavoro che svolgono; nei paragrafi successivi le
     * analizzeremo nel dettaglio.
     *
     * funzioni per la duplicazione
     * ----------------------------
     * Le funzioni in questo gruppo servono per duplicare un'entità insieme agli oggetti collegati.
     *
     * funzione                             | descrizione
     * -------------------------------------|---------------------------------------------------------------
     * duplicaPagina()                      | duplica una pagina con i suoi oggetti collegati
     * duplicaCatalogo()                    | duplica una categoria dei prodotti con i suoi oggetti collegati
     * duplicaProdotto()                    | duplica un prodotto con i suoi oggetti collegati e i prezzi
     * duplicaArticolo()                    | duplica un articolo con i suoi oggetti collegati e i prezzi
     *
     * funzioni per il cambio codice
     * -----------------------------
     * Le funzioni in questo gruppo servono per cambiare il codice di un prodotto o di un articolo.
     *
     * funzione                             | descrizione
     * -------------------------------------|---------------------------------------------------------------
     * rinominaEntita()                     | cambia il codice di un prodotto o di un articolo
     * rinominaProdotto()                   | cambia il codice di un prodotto
     * rinominaArticolo()                   | cambia il codice di un articolo
     *
     * dipendenze
     * ==========
     * Questa libreria ha alcune dipendenze che devono essere soddisfatte per funzionare correttamente. In particolare
     * sono richieste le seguenti funzioni:
     *
     * funzione                             | libreria di appartenenza
     * -------------------------------------|---------------------------------------------------------------
     * mysqlQuery()                         | _src/_lib/_mysql.tools.php
     * mysqlSelectRow()                     | _src/_lib/_mysql.tools.php
     * mysqlSelectValue()                   | _src/_lib/_mysql.tools.php
     * mysqlDuplicateRowRecursive()         | _src/_lib/_mysql.tools.php
     * logWrite()                           | _src/_lib/_log.utils.php
     *
     * changelog
     * =========
     * Questa sezione riporta la storia delle modifiche più significative apportate alla libreria.
     *
     * data             | autore               | descrizione
     * -----------------|----------------------|---------------------------------------------------------------
     * 2026-12-02       | Fabio Mosti          | documentazione, portata su latest
     *
     * licenza
     * =======
     * Questa libreria fa parte del progetto GlisWeb (https://github.com/istricesrl/glisweb) ed è distribuita
     * sotto licenza Open Source. Fare riferimento alla pagina GitHub del progetto per i dettagli.
     *
     * @file
     *
     */

    /**
     * FUNZIONI PER LA DUPLICAZIONE
     */

    /**
     * duplica una pagina con i suoi oggetti collegati
     *
     * Questa funzione legge la pagina, costruisce l'albero delle tabelle figlie descritto nell'introduzione, con in
     * più __acl_pagine__ ( che non c'è, vedi l'introduzione ), e lo passa a mysqlDuplicateRowRecursive(); la copia si chiama come l'originale seguito da
     * " - duplicata". Le pagine figlie non vengono duplicate.
     *
     * NOTA la funzione non controlla che la pagina esista e non restituisce l'id della copia.
     *
     * @param       int         $o      l'id della pagina da duplicare
     *
     * @return      void
     *
     */
    // TODO valutare se duplicare anche le eventuali pagine figlie
	function duplicaPagina( $o ) {

        global $cf;

        // estraggo i dati della pagina
        $p = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT * FROM pagine WHERE id = ?',
            array( array( 's' =>  $o ) )
        );

        // array delle tabelle da coinvolgere nella duplicazione
        $tbls = array(
            't' => array(
                'pagine' => array(
                    't' => array(
                        'contenuti' => array(),
                        'immagini' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'metadati' => array(),
                        'file' => array(),
                        'audio' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'video' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'menu' => array(),
                        'macro' => array(),
                        'pubblicazione' => array(),
                        '__acl_pagine__' => array()

                    ),
                    'f' => array(
                        'nome' => $p['nome'] . ' - duplicata'
                    )
                )
            )
        );

        mysqlDuplicateRowRecursive(
            $cf['mysql']['connection'],
            'pagine',
            $o,
            NULL,
            $tbls
        );

	}

    /**
     * duplica una categoria dei prodotti con i suoi oggetti collegati
     *
     * Questa funzione legge la riga di categorie_prodotti, costruisce l'albero delle tabelle figlie descritto
     * nell'introduzione e lo passa a mysqlDuplicateRowRecursive(); la copia si chiama come l'originale seguito da
     * " - duplicata". Le categorie figlie e i prodotti della categoria non vengono duplicati.
     *
     * NOTA la funzione non controlla che la categoria esista e non restituisce l'id della copia.
     *
     * @param       int         $o      l'id della categoria da duplicare
     *
     * @return      void
     *
     */
	function duplicaCatalogo( $o ) {

        global $cf;

        // estraggo i dati della categoria
        $p = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT * FROM categorie_prodotti WHERE id = ?',
            array( array( 's' =>  $o ) )
        );

        // array delle tabelle da coinvolgere nella duplicazione
        $tbls = array(
            't' => array(
                'categorie_prodotti' => array(
                    't' => array(
                        'contenuti' => array(),
                        'immagini' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'metadati' => array(),
                        'file' => array(),
                        'audio' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'video' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'menu' => array(),
                        'macro' => array(),
                        'pubblicazione' => array()

                    ),
                    'f' => array(
                        'nome' => $p['nome'] . ' - duplicata'
                    )
                )
            )
        );

        mysqlDuplicateRowRecursive(
            $cf['mysql']['connection'],
            'categorie_prodotti',
            $o,
            NULL,
            $tbls
        );

    }

    /**
     * duplica un prodotto con i suoi oggetti collegati e i prezzi
     *
     * Questa funzione legge il prodotto, controlla che il codice della copia sia libero, costruisce l'albero delle
     * tabelle figlie descritto nell'introduzione, con in più prezzi, e lo passa a mysqlDuplicateRowRecursive(); la
     * copia si chiama come l'originale seguito da " - duplicata" e prende il codice $n. Un codice vuoto o fatto di
     * soli spazi diventa NULL, cioè la copia nasce senza codice. Gli articoli del prodotto non vengono duplicati.
     *
     * NOTA la funzione non restituisce l'id della copia.
     *
     * @param       int         $o      l'id del prodotto da duplicare
     * @param       string      $n      il codice della copia, vuoto per lasciarla senza codice
     *
     * @return      mixed               false se il prodotto non esiste o il codice è già in uso, altrimenti niente
     *
     */
	function duplicaProdotto( $o, $n ) {

        global $cf;

        // estraggo i dati del prodotto
        $p = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT * FROM prodotti WHERE id = ?',
            array( array( 's' =>  $o ) )
        );

        // il codice della copia, se c'e', dev'essere libero: prodotti.codice e' UNIQUE e la INSERT IGNORE di
        // mysqlDuplicateRow() non scriverebbe niente, collegando le righe figlie a un id vuoto
        $n = ( trim( (string) $n ) === '' ) ? NULL : trim( (string) $n );
        if( empty( $p ) || ( $n !== NULL && mysqlSelectValue(
            $cf['mysql']['connection'],
            'SELECT id FROM prodotti WHERE codice = ?',
            array( array( 's' => $n ) )
        ) ) ) {
            return false;
        }

        // array delle tabelle da coinvolgere nella duplicazione
        $tbls = array(
            't' => array(
                'prodotti' => array(
                    't' => array(
                        'contenuti' => array(),
                        'prezzi' => array(),
                        'immagini' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'metadati' => array(),
                        'file' => array(),
                        'audio' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'video' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'menu' => array(),
                        'macro' => array(),
                        'pubblicazione' => array()

                    ),
                    'f' => array(
                        'codice' => $n,
                        'nome' => $p['nome'] . ' - duplicata'
                    )
                )
            )
        );

        // NOTA $o e' l'id del prodotto da duplicare, $n il codice della copia: l'id della copia lo da'
        // l'AUTO_INCREMENT, perche' dal 02/03/2026 prodotti.id e' numerico e il codice sta in prodotti.codice
        mysqlDuplicateRowRecursive(
            $cf['mysql']['connection'],
            'prodotti',
            $o,
            NULL,
            $tbls
        );

    }

    /**
     * duplica un articolo con i suoi oggetti collegati e i prezzi
     *
     * Questa funzione fa per gli articoli quello che duplicaProdotto() fa per i prodotti, e in più assegna la copia
     * al prodotto $d, che può essere quello dell'originale o un altro.
     *
     * NOTA la funzione non restituisce l'id della copia.
     *
     * @param       int         $o      l'id dell'articolo da duplicare
     * @param       string      $n      il codice della copia, vuoto per lasciarla senza codice
     * @param       int         $d      l'id del prodotto a cui assegnare la copia
     *
     * @return      mixed               false se l'articolo non esiste o il codice è già in uso, altrimenti niente
     *
     */
	function duplicaArticolo( $o, $n, $d ) {

        global $cf;

        // estraggo i dati dell'articolo
        $p = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT * FROM articoli WHERE id = ?',
            array( array( 's' =>  $o ) )
        );

        // il codice della copia, se c'e', dev'essere libero: articoli.codice e' UNIQUE e la INSERT IGNORE di
        // mysqlDuplicateRow() non scriverebbe niente, collegando le righe figlie a un id vuoto
        $n = ( trim( (string) $n ) === '' ) ? NULL : trim( (string) $n );
        if( empty( $p ) || ( $n !== NULL && mysqlSelectValue(
            $cf['mysql']['connection'],
            'SELECT id FROM articoli WHERE codice = ?',
            array( array( 's' => $n ) )
        ) ) ) {
            return false;
        }

        // array delle tabelle da coinvolgere nella duplicazione
        $tbls = array(
            't' => array(
                'articoli' => array(
                    't' => array(
                        'contenuti' => array(),
                        'prezzi' => array(),
                        'immagini' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'metadati' => array(),
                        'file' => array(),
                        'audio' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'video' => array(
                            't' => array(
                                'contenuti' => array()
                            )
                        ),
                        'menu' => array(),
                        'macro' => array(),
                        'pubblicazione' => array()

                    ),
                    'f' => array(
                        'codice' => $n,
                        'id_prodotto' => $d,
                        'nome' => $p['nome'] . ' - duplicata'
                    )
                )
            )
        );

        // NOTA $o e' l'id dell'articolo da duplicare, $n il codice della copia, $d l'id del prodotto: come per
        // duplicaProdotto() l'id della copia lo da' l'AUTO_INCREMENT
        mysqlDuplicateRowRecursive(
            $cf['mysql']['connection'],
            'articoli',
            $o,
            NULL,
            $tbls
        );

    }

    /**
     * FUNZIONI PER IL CAMBIO CODICE
     */

    /**
     * cambia il codice di un prodotto o di un articolo
     *
     * Questa funzione cerca la riga per id, se $o è fatto di sole cifre, e altrimenti per codice; controlla che il
     * codice nuovo non superi i 32 caratteri, sia diverso dal vecchio e non sia già usato da un'altra riga, poi
     * aggiorna la colonna codice e scrive il cambio nel log task. Si ferma al primo controllo che fallisce.
     *
     * L'esito è un array con le chiavi tabella, vecchio ( il codice attuale, una volta trovata la riga ), nuovo ed err
     * ( l'elenco degli errori, vuoto se tutto è andato bene ); se la riga è stata trovata c'è anche la chiave id, e se
     * il codice è stato cambiato la chiave fatto, che vale true.
     *
     * DAL 02/03/2026 IL CODICE NON E' PIU' L'ID
     * =========================================
     *
     * Fino al riallineamento del 02/03/2026 prodotti.id e articoli.id erano il codice, char( 32 ), e
     * cambiarlo voleva dire creare la riga nuova, ripuntare dal vecchio al nuovo tutte le righe figlie
     * lette dalle chiavi esterne, e solo alla fine cancellare la vecchia, dentro una transazione: un
     * UPDATE dell'id staccava in silenzio foto e allegati ( ON UPDATE SET NULL ) o era rifiutato dalle
     * righe di documento. Adesso l'id e' numerico e non cambia mai, le righe figlie citano l'id, e il
     * codice sta in prodotti.codice e articoli.codice ( UNIQUE ): cambiarlo e' un UPDATE di una colonna.
     * Sui deploy installati prima di marzo ci arriva _usr/_database/_patch/_202609301900.id.numerici.sql.
     *
     * @param   string  $t      la tabella, 'prodotti' o 'articoli'
     * @param   string  $o      l'id della riga, o il suo codice attuale
     * @param   string  $n      il codice nuovo
     *
     * @return  array           l'esito descritto sopra
     *
     */
    function rinominaEntita( $t, $o, $n ) {

        global $cf;

        $c = $cf['mysql']['connection'];

        $r = array( 'tabella' => $t, 'vecchio' => $o, 'nuovo' => $n, 'err' => array() );

        // solo le due tabelle del catalogo
        if( ! in_array( $t, array( 'prodotti', 'articoli' ) ) ) {
            $r['err'][] = 'tabella non gestita: ' . $t;
            return $r;
        }

        $o = trim( (string) $o );
        $n = trim( (string) $n );

        if( $o === '' || $n === '' ) {
            $r['err'][] = 'riga di partenza o codice di arrivo mancante';
            return $r;
        }

        // articoli.codice e' char(32) e prodotti.codice char(64): vale per tutte e due il limite piu' stretto
        if( mb_strlen( $n ) > 32 ) {
            $r['err'][] = 'il codice nuovo supera i 32 caratteri';
            return $r;
        }

        // la riga: per id se $o e' un numero ( le schede passano request[table].id ), altrimenti per codice
        $riga = ( ctype_digit( $o ) ) ? mysqlSelectRow( $c, 'SELECT id, codice FROM ' . $t . ' WHERE id = ?', array( array( 's' => $o ) ) ) : NULL;
        if( empty( $riga ) ) {
            $riga = mysqlSelectRow( $c, 'SELECT id, codice FROM ' . $t . ' WHERE codice = ?', array( array( 's' => $o ) ) );
        }

        if( empty( $riga ) ) {
            $r['err'][] = $o . ' non esiste in ' . $t;
            return $r;
        }

        $r['id'] = $riga['id'];
        $r['vecchio'] = $riga['codice'];

        if( $riga['codice'] === $n ) {
            $r['err'][] = 'il codice nuovo e quello vecchio sono lo stesso';
            return $r;
        }

        $esiste = mysqlSelectValue( $c, 'SELECT id FROM ' . $t . ' WHERE codice = ? AND id <> ?', array( array( 's' => $n ), array( 's' => $riga['id'] ) ) );

        if( ! empty( $esiste ) ) {
            $r['err'][] = 'il codice ' . $n . ' e\' gia\' in uso: un cambio codice non fonde due schede';
            return $r;
        }

        // il codice nuovo; l'id, e con lui ogni riga che lo cita, resta quello
        mysqlQuery( $c, 'UPDATE ' . $t . ' SET codice = ? WHERE id = ?', array( array( 's' => $n ), array( 's' => $riga['id'] ) ) );

        $r['fatto'] = true;

        // debug
        logWrite( 'cambio codice ' . $t . ' #' . $riga['id'] . ': ' . $riga['codice'] . ' -> ' . $n, 'task', LOG_INFO );

        return $r;

    }

    /**
     * cambia il codice di un prodotto
     *
     * @param   string  $o      l'id del prodotto, o il suo codice attuale
     * @param   string  $n      il codice nuovo
     *
     * @return  array           l'esito di rinominaEntita()
     *
     */
    function rinominaProdotto( $o, $n ) {
        return rinominaEntita( 'prodotti', $o, $n );
    }

    /**
     * cambia il codice di un articolo
     *
     * @param   string  $o      l'id dell'articolo, o il suo codice attuale
     * @param   string  $n      il codice nuovo
     *
     * @return  array           l'esito di rinominaEntita()
     *
     */
    function rinominaArticolo( $o, $n ) {
        return rinominaEntita( 'articoli', $o, $n );
    }
