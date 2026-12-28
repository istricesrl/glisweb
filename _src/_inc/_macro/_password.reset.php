<?php

    /**
     * 
     * 
     * 
     * TODO documentare
     * 
     */


    // TODO gestire il recaptcha in arrivo (vedi ad es. form login)

    // recupero spento per il sito o per il deploy ( $cf['auth']['password']['recupero']['attivo'], _200.auth.php ):
    // si scarta la richiesta, compreso il token, prima che arrivi ai rami qui sotto
    if( empty( $cf['auth']['password']['recupero']['attivo'] ) ) {
        unset( $_REQUEST['__pwreset__'], $_REQUEST['tk'] );
        $_REQUEST['__pwreset__']['__err__']['testo'] = array(
            'it-IT' => 'il recupero della password non è attivo',
            'en-GB' => 'password recovery is not enabled'
        );
    }

    // ho ricevuto l'indirizzo e-mail
    if( isset( $_REQUEST['__pwreset__']['email'] ) ) {

        // cerco la mail nel database associata a un account attivo
        $account = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT account.* FROM account INNER JOIN mail ON mail.id = account.id_mail WHERE mail.indirizzo = ?',
            array( array( 's' => $_REQUEST['__pwreset__']['email'] ) )
        );

        // se è tutto ok, invio la mail
        if( ! empty( $account ) ) {

            // creo il token: all'utente va il token, sul database passwordResetTokenStored() ( _cryptography.tools.php )
            $tk = passwordResetTokenCreate();

            // se non è settata una pagina di ritorno, la imposto a default
            $pg = ( isset( $_REQUEST['pg'] ) ) ? $_REQUEST['pg'] : 'password.reset';

            // debug
            // echo $tk;

            // aggiorno il token sul database
            mysqlQuery(
                $cf['mysql']['connection'],
                'UPDATE account SET token = ? WHERE id = ?',
                array( array( 's' => passwordResetTokenStored( $tk ) ), array( 's' => $account['id'] ) )
            );

            // invio la mail con il link e il token
            $invio = queueMailFromTemplate(
                $cf['mysql']['connection'],
                $cf['mail']['tpl'][ 'DEFAULT_REIMPOSTAZIONE_PASSWORD'],
                array( 'dt' => array( 'tk' => $tk, 'pg' => $pg ), 'ct' => $ct ),
                strtotime( '+1 minutes' ),
                array( $_REQUEST['__pwreset__']['email'] => $_REQUEST['__pwreset__']['email'] ),
                $cf['localization']['language']['ietf']
            );

            // se la mail è partita, imposto il flag per il modulo
            if( $invio ) {
                $_REQUEST['__pwreset__']['__tk_sent__']['testo'] = array(
                    'it-IT' => 'abbiamo inviato una mail per completare la procedura alla casella indicata',
                    'en-GB' => 'we have sent an email to complete the procedure to the indicated mailbox'
                );
            } else {
                $_REQUEST['__pwreset__']['__err__']['testo'] = array(
                    'it-IT' => 'abbiamo rilevato un problema nella generazione della mail di conferma',
                    'en-GB' => 'we have detected a problem in generating the confirmation email'
                );
            }

        } else {

            // messaggio
            $_REQUEST['__pwreset__']['__err__']['testo'] = array(
                'it-IT' => 'la mail inserita non corrisponde ad alcun account valido',
                'en-GB' => 'the entered email does not correspond to any valid account'
            );

        }

    } elseif( ! isset( $_REQUEST['__pwreset__']['password'] ) && isset( $_REQUEST['tk'] ) ) {

        // verifico che il token sia valido
        $account = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT account.* FROM account WHERE account.token = ?',
            array( array( 's' => passwordResetTokenStored( $_REQUEST['tk'] ) ) )
        );

        // se il token è valido
        if( ! empty( $account ) ) {

            // imposto il flag per il modulo
            $_REQUEST['__pwreset__']['__tk_ok__'] = true;

        } else {

            // messaggio
            $_REQUEST['__pwreset__']['__err__']['testo'] = array(
                'it-IT' => 'il token non è valido',
                'en-GB' => 'the token is not valid'
            );

        }

    } elseif( isset( $_REQUEST['__pwreset__']['password'] ) && isset( $_REQUEST['tk'] ) ) {

        // debug
        // echo 'cambio password';

        // verifico che il token sia valido
        $account = mysqlSelectRow(
            $cf['mysql']['connection'],
            'SELECT account.* FROM account WHERE account.token = ?',
            array( array( 's' => passwordResetTokenStored( $_REQUEST['tk'] ) ) )
        );

        // se il token è valido
        if( ! empty( $account ) ) {

            // aggiorno la password sul database
            mysqlQuery(
                $cf['mysql']['connection'],
                'UPDATE account SET password = ?, token = NULL, timestamp_cambio_password = unix_timestamp() WHERE id = ?',
                array( array( 's' => passwordHash( $_REQUEST['__pwreset__']['password'] ) ), array( 's' => $account['id'] ) )
            );

            // imposto il flag per il modulo
            $_REQUEST['__pwreset__']['__ok__']['testo'] = array(
                'it-IT' => 'password reimpostata con successo',
                'en-GB' => 'password successfully reset'
            );

        } else {

            // messaggio
            $_REQUEST['__pwreset__']['__err__']['testo'] = array(
                'it-IT' => 'errore nel cambio password',
                'en-GB' => 'error in changing password'
            );

        }

    }
