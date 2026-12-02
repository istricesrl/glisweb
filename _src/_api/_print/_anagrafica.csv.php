<?php

    /**
     * esportazione CSV delle mail delle anagrafiche
     *
     * Esporta nel formato di importazione di Mailchimp ( Email Address, First Name, Last Name ) le anagrafiche di una
     * categoria, indicata con __categoria__, oppure tutte se la categoria manca o è vuota, ordinate per denominazione,
     * cognome e nome. Per ogni anagrafica si prende una sola mail: quella con se_notifiche, altrimenti la più
     * recentemente aggiornata, altrimenti l'ultima inserita; le anagrafiche senza mail si saltano. Nome e cognome vanno
     * nelle loro colonne se ci sono tutti e due, altrimenti la denominazione va in Last Name.
     *
     * parametro        | dettagli
     * -----------------|--------------------------------------------------------------------------------------------
     * __categoria__    | ID della categoria di anagrafica da esportare, facoltativo
     *
     * NOTA il file ha una query sua e non passa da controller(), quindi l'ACL per tabella non lo protegge: serve il
     * privilegio GESTIONE_ANAGRAFICA, non la sola autenticazione. Fino al 15/09/2026 il controllo era un if( true )
     * mai completato, e con una categoria qualsiasi in querystring l'anagrafica usciva anche da anonimo.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../_config.php';

    // verifica dei privilegi
    checkTaskPrivilege( 'GESTIONE_ANAGRAFICA' );

    // filtro per categoria
    if( ! empty( $_REQUEST['__categoria__'] ) ) {
        $anagrafiche = mysqlQuery(
            $cf['mysql']['connection'],
            'SELECT anagrafica.* FROM anagrafica '.
            'LEFT JOIN anagrafica_categorie ON anagrafica_categorie.id_anagrafica = anagrafica.id '.
            'WHERE anagrafica_categorie.id_categoria = ? ORDER BY denominazione, cognome, nome',
            array( array( 's' => $_REQUEST['__categoria__'] ) )
        );
    } else {
        $anagrafiche = mysqlQuery(
            $cf['mysql']['connection'],
            'SELECT anagrafica.* FROM anagrafica ORDER BY denominazione, cognome, nome'
        );
    }

    // se non ci sono anagrafiche non c'è niente da esportare
    if( empty( $anagrafiche ) ) {
        buildText( 'nessun risultato per la ricerca effettuata' );
    }

    // intestazione del CSV
    $csv = array( array( 'Email Address', 'First Name', 'Last Name' ) );

    // una riga per ogni anagrafica che ha una mail
    foreach( $anagrafiche as $anagrafica ) {

        // mail con le notifiche, poi la più recentemente aggiornata, poi l'ultima inserita
        $mail = mysqlSelectValue(
            $cf['mysql']['connection'],
            'SELECT indirizzo FROM mail WHERE id_anagrafica = ? '.
            'ORDER BY se_notifiche = 1 DESC, timestamp_aggiornamento IS NULL, timestamp_aggiornamento DESC, id DESC LIMIT 1',
            array( array( 's' => $anagrafica['id'] ) )
        );

        // riga del CSV
        if( ! empty( $mail ) ) {
            if( ! empty( $anagrafica['nome'] ) && ! empty( $anagrafica['cognome'] ) ) {
                $csv[] = array( $mail, $anagrafica['nome'], $anagrafica['cognome'] );
            } else {
                $csv[] = array( $mail, '', $anagrafica['denominazione'] );
            }
        }

    }

    // output
    header( 'Content-Type: text/csv' );
    header( 'Content-Disposition: attachment; filename="esportazione contatti mail.csv"' );
    $fp = fopen( 'php://output', 'wb' );
    foreach( $csv as $riga ) {
        fputcsv( $fp, $riga, ',', '"', '\\' );
    }
    fclose( $fp );
