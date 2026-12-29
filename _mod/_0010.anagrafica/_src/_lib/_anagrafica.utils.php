<?php

    /**
     *
     *
     *
     * @todo finire di documentare
     *
     * @file
     *
     */

    /**
     * Logo, PEC e sede legale sono andati NEL CORE il 15/09/2026, in
     * `_src/_lib/_mysql.utils.php`.
     *
     * Non erano roba di questo modulo: leggono tabelle del core e le chiamavano
     * `generaContenutiDocumento()`, undici stampe di `_0400.documenti` e il checkout
     * dell'ecommerce, cioe' codice che gira anche dove questo modulo non e' installato - e li'
     * moriva con "Call to undefined function". Qui restano le `*AnagraficaViewStatic*`, che
     * mantengono la vista materializzata e sono davvero di questo modulo.
     */

    /**
     * 
     * 
     * TODO spostare nel modulo anagrafica
     * 
     */
    function updateAnagraficaViewStatic($id)
    {

        global $cf;

        // var_dump( $id );

        $riga = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT
                    anagrafica.id,
                    tipologie_anagrafica.nome AS tipologia,
                    anagrafica.codice,
                    anagrafica.riferimento,
                    anagrafica.nome,
                    anagrafica.cognome,
                    anagrafica.denominazione,
                    anagrafica.soprannome,
                    anagrafica.sesso,
                    anagrafica.codice_fiscale,
                    anagrafica.partita_iva,
                    ranking.nome AS ranking,
                    anagrafica.recapiti,
                    anagrafica.anno_nascita,
                    anagrafica.mese_nascita,
                    anagrafica.giorno_nascita,
                    concat_ws( \'-\', anagrafica.anno_nascita, lpad( anagrafica.mese_nascita, 2, \'0\' ), lpad( anagrafica.giorno_nascita, 2, \'0\' ) ) AS data_nascita,
                    anagrafica.id_comune_nascita,
                    anagrafica.data_archiviazione,
                    anagrafica.id_account_inserimento,
                    anagrafica.timestamp_inserimento,
                    anagrafica.id_account_aggiornamento,
                    anagrafica.timestamp_aggiornamento
                FROM anagrafica
                    LEFT JOIN tipologie_anagrafica ON tipologie_anagrafica.id = anagrafica.id_tipologia
                    LEFT JOIN ranking ON ranking.id = anagrafica.id_ranking
                WHERE anagrafica.id = ? ',
            array(
                array('s' => $id)
            )
        );

        // print_r( $riga );

        if (! empty($riga['id'])) {

            updateAnagraficaViewStaticCategorie($id, $riga);

            updateAnagraficaViewStaticTelefoni($id, $riga);

            updateAnagraficaViewStaticMail($id, $riga);

            updateAnagraficaViewStaticIndirizzi($id, $riga);

            $tRef = time();

            foreach (array('timestamp_inserimento', 'timestamp_aggiornamento') as $fRef) {
                if (empty($riga[$fRef])) {
                    $riga[$fRef] = $tRef;
                    mysqlQuery(
                        $cf['mysql']['connection'],
                        'UPDATE anagrafica SET ' . $fRef . ' = ? WHERE id = ?',
                        array(
                            array('s' => $riga[$fRef]),
                            array('s' => $riga['id'])
                        )
                    );
                }
            }

            // $riga['__label__'] = ( ! empty( $riga['soprannome'] ) ) ? $riga['soprannome'] : ( ( ! empty( $riga['denominazione'] ) ) ? $riga['denominazione'] : ( trim( implode( ' ', array( $riga['nome'], $riga['cognome'] ) ) ) ) );
            $riga['__label__'] = (
                (
                    (! empty($riga['codice']))
                    ? $riga['codice'] . ' '
                    : NULL
                )
                .
                (
                    (! empty($riga['soprannome']))
                    ? $riga['soprannome']
                    : (
                        (! empty($riga['denominazione']))
                        ? $riga['denominazione']
                        : (trim(implode(' ', array($riga['nome'], $riga['cognome']))))
                    )
                )
                // Fix 2026-07-22: data di nascita nelle tendine anagrafica (solo persone fisiche con data completa)
                .
                (
                    (
                        empty($riga['denominazione'])
                        && (! empty($riga['giorno_nascita']))
                        && (! empty($riga['mese_nascita']))
                        && (! empty($riga['anno_nascita']))
                    )
                    ? ' (' . $riga['data_nascita'] . ')'
                    : NULL
                )
            );

            mysqlInsertRow(
                $cf['mysql']['connection'],
                $riga,
                'anagrafica_view_static'
            );
        } else {

            mysqlQuery($cf['mysql']['connection'], 'DELETE FROM anagrafica_view_static WHERE id = ?', array(array('s' => $id)));
        }
    }

    /**
     * aggiorna alcune colonne della riga di anagrafica_view_static
     *
     * Serve alle funzioni updateAnagraficaViewStatic{Categorie,Indirizzi,Telefoni,Mail}() quando sono
     * chiamate da sole, senza la $riga che costruisce updateAnagraficaViewStatic(): prima inserivano
     * una riga col solo id, perdendo i dati appena calcolati. Se la riga statica esiste si aggiornano
     * solo le colonne passate, altrimenti la si ricostruisce per intero.
     *
     * @param       integer     $id     id dell'anagrafica
     * @param       array       $dati   colonne da aggiornare
     *
     */
    function updateAnagraficaViewStaticColonne($id, $dati)
    {

        global $cf;

        if (empty($id)) {
            return;
        }

        if (mysqlSelectValue($cf['mysql']['connection'], 'SELECT id FROM anagrafica_view_static WHERE id = ?', array(array('s' => $id)))) {
            mysqlInsertRow(
                $cf['mysql']['connection'],
                array_merge((is_array($dati) ? $dati : array()), array('id' => $id)),
                'anagrafica_view_static'
            );
        } else {
            updateAnagraficaViewStatic($id);
        }
    }

    /**
     * 
     * 
     * 
     * TODO spostare nel modulo anagrafica
     * 
     */
    function updateAnagraficaViewStaticCategorie($id, &$riga = NULL)
    {

        global $cf;

        $categorie = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT
                    max( categorie_anagrafica.se_prospect ) AS se_prospect,
                    max( categorie_anagrafica.se_lead ) AS se_lead,
                    max( categorie_anagrafica.se_cliente ) AS se_cliente,
                    max( categorie_anagrafica.se_fornitore ) AS se_fornitore,
                    max( categorie_anagrafica.se_produttore ) AS se_produttore,
                    max( categorie_anagrafica.se_collaboratore ) AS se_collaboratore,
                    max( categorie_anagrafica.se_interno ) AS se_interno,
                    max( categorie_anagrafica.se_esterno ) AS se_esterno,
                    max( categorie_anagrafica.se_commerciale ) AS se_commerciale,
                    max( categorie_anagrafica.se_concorrente ) AS se_concorrente,
                    max( categorie_anagrafica.se_gestita ) AS se_gestita,
                    max( categorie_anagrafica.se_amministrazione ) AS se_amministrazione,
                    max( categorie_anagrafica.se_notizie ) AS se_notizie,
                    group_concat( DISTINCT categorie_anagrafica_path( categorie_anagrafica.id ) SEPARATOR \' | \' ) AS categorie
                FROM anagrafica_categorie
                    LEFT JOIN categorie_anagrafica ON categorie_anagrafica.id = anagrafica_categorie.id_categoria
                WHERE anagrafica_categorie.id_anagrafica = ? ',
            array(
                array('s' => $id)
            )
        );

        if (! empty($riga)) {

            $riga = array_merge(
                $riga,
                $categorie
            );
        } else {

            updateAnagraficaViewStaticColonne($id, $categorie);

            return;
        }

        $tCat = mysqlSelectValue(
            $cf['mysql']['connection'],
            'SELECT max( timestamp_aggiornamento ) FROM anagrafica_categorie WHERE id_anagrafica = ?',
            array(array('s' => $riga['id']))
        );

        if ($tCat > $riga['timestamp_aggiornamento']) {
            $riga['timestamp_aggiornamento'] = $tCat;
        }
    }

    /**
     * 
     * 
     * 
     * TODO spostare nel modulo anagrafica
     * 
     */
    function updateAnagraficaViewStaticIndirizzi($id, &$riga = NULL)
    {

        global $cf;

        $indirizzi = mysqlSelectRow(
            $cf['mysql']['connection'],
            /**
             * Fix 2026-08-05: `id_stato` e `id_provincia` restavano NULL per chiunque.
             *
             * La condizione `anagrafica_indirizzi.indirizzo IS NULL` è rimasta dalla migrazione del
             * 2026-07-10, quella che ha portato la copia inline dell'indirizzo su
             * `anagrafica_indirizzi`: da allora le righe con l'indirizzo valorizzato sono 51.608 su
             * 51.812, quindi il filtro escludeva praticamente tutto e la query non tornava mai una
             * riga. Le due colonne alimentano i filtri stato/provincia delle viste anagrafica, e ci
             * sono viste che impostano `id_stato = 1` come filtro di default: con la colonna a NULL
             * restituivano una griglia vuota.
             *
             * Il comune si prende ora dalla copia inline quando c'è, e da `indirizzi` come ripiego;
             * l'ordinamento preferisce una riga che risolva davvero un comune.
             *
             * File di framework, non c'è modo di sovrascrivere la funzione da `mod/` perché non è
             * sotto guardia `function_exists()`: la modifica va rimessa dopo ogni `_gw.upgrade.sh`.
             */
            'SELECT regioni.id_stato, comuni.id_provincia
                FROM anagrafica_indirizzi
                    LEFT JOIN indirizzi ON indirizzi.id = anagrafica_indirizzi.id_indirizzo
                    LEFT JOIN comuni ON comuni.id = coalesce( anagrafica_indirizzi.id_comune, indirizzi.id_comune )
                    LEFT JOIN provincie ON provincie.id = comuni.id_provincia
                    LEFT JOIN regioni ON regioni.id = provincie.id_regione
                    LEFT JOIN ruoli_indirizzi ON ruoli_indirizzi.id = anagrafica_indirizzi.id_ruolo
                WHERE anagrafica_indirizzi.id_anagrafica = ?
                ORDER BY ( comuni.id IS NULL ) ASC, ruoli_indirizzi.se_sede_legale DESC
                LIMIT 1 ',
            array(
                array('s' => $id)
            )
        );

        // senza indirizzi le due colonne si svuotano: una riga vuota non scriverebbe niente e resterebbero quelle
        // dell'indirizzo appena tolto o spostato su un'altra anagrafica ( 02/12/2026, come in _AN000.anagrafica )
        if (empty($indirizzi)) {
            $indirizzi = array('id_stato' => NULL, 'id_provincia' => NULL);
        }

        if (! empty($riga)) {

            $riga = array_merge(
                $riga,
                $indirizzi
            );
        } else {

            updateAnagraficaViewStaticColonne($id, $indirizzi);

            return;
        }
    }

    /**
     * 
     * 
     * 
     * TODO spostare nel modulo anagrafica
     * 
     */
    function updateAnagraficaViewStaticTelefoni($id, &$riga = NULL)
    {

        global $cf;

        $telefoni = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT
                    group_concat( DISTINCT telefoni.numero SEPARATOR \' | \' ) AS telefoni
                FROM telefoni
                WHERE id_anagrafica = ? ',
            array(
                array('s' => $id)
            )
        );

        if (! empty($riga)) {

            $riga = array_merge(
                $riga,
                $telefoni
            );
        } else {

            updateAnagraficaViewStaticColonne($id, $telefoni);

            return;
        }
    }

    /**
     * 
     * 
     * 
     * TODO spostare nel modulo anagrafica
     * 
     */
    function updateAnagraficaViewStaticMail($id, &$riga = NULL)
    {

        global $cf;

        $mail = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT
                    group_concat( DISTINCT mail.indirizzo SEPARATOR \' | \' ) AS mail
                FROM mail
                WHERE id_anagrafica = ? ',
            array(
                array('s' => $id)
            )
        );

        if (! empty($riga)) {

            $riga = array_merge(
                $riga,
                $mail
            );
        } else {

            updateAnagraficaViewStaticColonne($id, $mail);

            return;
        }
    }

    /**
     * 
     * TODO documentare
     * 
     * TODO implementare la cancellazione di specifiche righe
     * TODO spostare nel modulo anagrafica
     * 
     */
    function cleanAnagraficaViewStatic()
    {

        global $cf;

        return mysqlQuery(
            $cf['mysql']['connection'],
            'DELETE anagrafica_view_static FROM anagrafica_view_static
                LEFT JOIN anagrafica ON anagrafica.id = anagrafica_view_static.id
                WHERE anagrafica.id IS NULL;'
        );
    }

    /**
     * 
     * TODO documentare
     * TODO spostare nel modulo anagrafica
     * 
     */
    function emptyAnagraficaViewStatic()
    {

        global $cf;

        return mysqlQuery(
            $cf['mysql']['connection'],
            'DELETE FROM anagrafica_view_static'
        );
    }

