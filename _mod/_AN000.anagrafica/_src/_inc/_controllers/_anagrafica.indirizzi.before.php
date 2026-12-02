<?php

    /**
     * controller before (pre query) per la tabella anagrafica_indirizzi
     *
     * Questa controller viene invocata prima di ogni scrittura sulla tabella anagrafica_indirizzi. Il suo unico compito
     * e' rimettere in coda di normalizzazione una riga il cui indirizzo e' cambiato: il task
     * _mod/_AN000.anagrafica/_src/_api/_task/_anagrafica.indirizzi.normalizzazione.php scrive in note_elaborazione
     * il motivo per cui non e' riuscito a normalizzare una riga, e da quel momento la salta. Quando l'operatore corregge
     * l'indirizzo dal form, note_elaborazione va azzerata perche' il task ci riprovi.
     *
     * Il valore si azzera solo se l'indirizzo cambia davvero ( o se la riga e' nuova ), e solo se chi scrive non sta gia'
     * valorizzando note_elaborazione: e' cosi' che il task stesso puo' marcare una riga senza che il controller lo annulli.
     *
     */

    // log
    logWrite( "controller before per $t/$a", 'controller' );

    // controllo azione corrente
    switch( strtoupper( $a ) ) {

        case METHOD_POST:
        case METHOD_PUT:
        case METHOD_REPLACE:
        case METHOD_UPDATE:

        // NOTA si interviene solo se si scrive l'indirizzo e non si scrive gia' note_elaborazione
        if( in_array( 'indirizzo', $ks ) && ! in_array( 'note_elaborazione', $ks ) ) {

            // indirizzo attualmente salvato, NULL per una riga nuova
            $indirizzoAttuale = ( ! empty( $vs['id']['s'] ) ) ? mysqlSelectValue(
                $c,
                'SELECT indirizzo FROM anagrafica_indirizzi WHERE id = ?',
                array( array( 's' => $vs['id']['s'] ) )
            ) : NULL;

            // se l'indirizzo cambia, la riga torna in coda di normalizzazione
            if( $indirizzoAttuale !== $vs['indirizzo']['s'] ) {
                $vs['note_elaborazione']['s'] = NULL;
                $ks[] = 'note_elaborazione';
            }

        }

        break;

    }
