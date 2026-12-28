<?php

    /**
     * esportazione CSV della rubrica degli indirizzi
     *
     * Esporta in CSV gli indirizzi delle anagrafiche, una riga per ogni collegamento fra anagrafica e indirizzo,
     * ordinati per denominazione, cognome e nome; con __categoria__ si esportano solo le anagrafiche di quella
     * categoria. Gli indirizzi senza comune o con un comune senza provincia restano fuori.
     *
     * parametro        | dettagli
     * -----------------|--------------------------------------------------------------------------------------------
     * __categoria__    | ID della categoria di anagrafica da esportare, facoltativo
     *
     * colonna          | dettagli
     * -----------------|--------------------------------------------------------------------------------------------
     * contatto         | denominazione, cognome e nome dell'anagrafica
     * tipologia        | tipologia dell'indirizzo per quell'anagrafica, vuota se non indicata
     * indirizzo        | via, civico e cap dell'indirizzo, in tre colonne
     * comune           | nome del comune e sigla della provincia, in due colonne
     * latitudine       | coordinate dell'indirizzo, in due colonne con la longitudine
     *
     * NOTA il file ha una query sua e non passa da controller(), quindi l'ACL per tabella non lo protegge: serve il
     * privilegio GESTIONE_ANAGRAFICA, non la sola autenticazione come in _default.csv.php. Fino al 15/09/2026 il
     * controllo era un if( true ) mai completato, e su un deploy reale la rubrica intera, minori compresi, si
     * scaricava da anonimo senza nessun parametro. Il nome del file scaricato è rimasto quello del gemello
     * _anagrafica.csv.php.
     *
     * @file
     *
     */

    // inclusione del framework
    require '../../_config.php';

    // verifica dei privilegi
    checkTaskPrivilege( 'GESTIONE_ANAGRAFICA' );

    // filtro per categoria
    $join = '';
    $where = '';
    $params = array();
    if( ! empty( $_REQUEST['__categoria__'] ) ) {
        $join = 'LEFT JOIN anagrafica_categorie ON anagrafica_categorie.id_anagrafica = anagrafica.id ';
        $where = 'WHERE anagrafica_categorie.id_categoria = ? ';
        $params[] = array( 's' => $_REQUEST['__categoria__'] );
    }

    // indirizzi da esportare
    $indirizzi = mysqlQuery(
        $cf['mysql']['connection'],
        'SELECT concat_ws( " ", anagrafica.denominazione, anagrafica.cognome, anagrafica.nome ) AS contatto, '.
        'tipologie_indirizzi.nome AS tipologia, indirizzi.indirizzo, indirizzi.civico, indirizzi.cap, '.
        'comuni.nome AS comune, provincie.sigla AS provincia, indirizzi.latitudine, indirizzi.longitudine '.
        'FROM indirizzi '.
        'INNER JOIN anagrafica_indirizzi ON anagrafica_indirizzi.id_indirizzo = indirizzi.id '.
        'INNER JOIN anagrafica ON anagrafica.id = anagrafica_indirizzi.id_anagrafica '.
        'INNER JOIN comuni ON comuni.id = indirizzi.id_comune '.
        'INNER JOIN provincie ON provincie.id = comuni.id_provincia '.
        'LEFT JOIN tipologie_indirizzi ON tipologie_indirizzi.id = anagrafica_indirizzi.id_tipologia '.
        $join.$where.
        'ORDER BY anagrafica.denominazione, anagrafica.cognome, anagrafica.nome',
        $params
    );

    // se non ci sono indirizzi non c'è niente da esportare
    if( empty( $indirizzi ) ) {
        buildText( 'nessun risultato per la ricerca effettuata' );
    }

    // intestazione del CSV
    $csv = array( array( 'contatto', 'tipologia', 'indirizzo', 'civico', 'cap', 'comune', 'provincia', 'latitudine', 'longitudine' ) );

    // una riga per ogni indirizzo, con le colonne nell'ordine della SELECT
    foreach( $indirizzi as $indirizzo ) {
        $csv[] = array_values( $indirizzo );
    }

    // output
    header( 'Content-Type: text/csv' );
    header( 'Content-Disposition: attachment; filename="esportazione contatti mail.csv"' );
    $fp = fopen( 'php://output', 'wb' );
    foreach( $csv as $riga ) {
        fputcsv( $fp, $riga, ',', '"', '\\' );
    }
    fclose( $fp );
