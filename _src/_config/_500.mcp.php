<?php

    /**
     * server MCP ( Model Context Protocol )
     *
     * introduzione
     * ============
     * Ogni deploy può fare da server MCP: un client di intelligenza artificiale ( Claude Code, Claude Desktop ) si
     * collega a /api/mcp col token di un account e usa i tool del server con i permessi di quell'account. L'endpoint
     * è _src/_api/_mcp.php, il protocollo lo parla _src/_lib/_mcp.tools.php; la guida completa è il capitolo
     * _usr/_docs/_read/185.mcp.md del manuale sviluppatore.
     *
     * Qui si dichiarano i default: il server è spento in tutti gli ambienti, e lo si accende per ambiente dal file di
     * configurazione del progetto:
     *
     * ```yaml
     * mcp:
     *   profiles:
     *     DEV:
     *       attivo: true
     * ```
     *
     * entità esposte
     * --------------
     * I tool di lettura lavorano solo sulle entità elencate in $cf['mcp']['entita'], e per ciascuna con i permessi
     * dell'account che chiama, perché la lettura passa per la controller(). Lo standard espone solo tabelle di
     * riferimento senza dati personali; un progetto aggiunge le sue nel file di configurazione, e un'entità con dati
     * personali si aggiunge solo dopo averci pensato: quello che il tool legge finisce nel contesto del modello.
     *
     * ```yaml
     * mcp:
     *   entita:
     *     - "anagrafica"
     * ```
     *
     * Le entità elencate dal progetto si aggiungono a quelle dello standard: per toglierne una dello standard la si
     * toglie in un runlevel custom src/config/505.mcp.php.
     *
     */

    /**
     * definizione dei profili
     * =======================
     *
     *
     */

    // profili di funzionamento
    $cf['mcp']['profiles'][ DEVELOPEMENT ]      =
    $cf['mcp']['profiles'][ TESTING ]           =
    $cf['mcp']['profiles'][ PRODUCTION ]        = array(
        'attivo'                                    => false
    );

    /**
     * entità esposte
     * ==============
     *
     *
     */

    // entità leggibili dai tool di lettura
    $cf['mcp']['entita']                        = array(
        'comuni', 'provincie', 'regioni', 'stati', 'continenti', 'valute', 'lingue', 'iva', 'udm'
    );

    // righe massime restituite da una lettura
    $cf['mcp']['righe']                         = 50;

    /**
     * tool
     * ====
     * Ogni tool è dichiarato qui, con la descrizione per il modello e lo schema JSON degli argomenti, e si esegue nel
     * file _src/_inc/_mcp/_<nome>.php ( vedi _src/_lib/_mcp.utils.php ). Un modulo o un progetto aggiunge i suoi tool
     * allo stesso modo, nel proprio runlevel 500.
     *
     */

    // elenco delle entità esposte
    $cf['mcp']['tools']['entita']               = array(
        'description'                               => 'Elenca le entità ( tabelle ) che il server espone in lettura, '
                                                     . 'con i loro campi e con l\'indicazione se l\'account può leggerle.',
        'inputSchema'                               => array(
            'type'                                      => 'object',
            'properties'                                => (object) array()
        )
    );

    // elenco delle righe di un'entità
    $cf['mcp']['tools']['elenco']               = array(
        'description'                               => 'Legge le righe di un\'entità, a pagine, con ricerca libera, filtri '
                                                     . 'per campo e ordinamento. Restituisce le righe e il totale.',
        'inputSchema'                               => array(
            'type'                                      => 'object',
            'properties'                                => array(
                'entita'                                    => array( 'type' => 'string', 'description' => 'il nome dell\'entità, dal tool entita' ),
                'cerca'                                     => array( 'type' => 'string', 'description' => 'parole da cercare nell\'etichetta delle righe, almeno tre caratteri ciascuna' ),
                'filtri'                                    => array(
                    'type'                                      => 'object',
                    'description'                               => 'campo => valore per l\'uguaglianza, oppure campo => { operatore: valore } '
                                                                 . 'con operatore fra EQ, LK ( contiene ), GT, GE, LT, LE, NN ( non nullo, valore 1 ), NL ( nullo, valore 1 )'
                ),
                'ordina'                                    => array( 'type' => 'string', 'description' => 'il campo su cui ordinare' ),
                'verso'                                     => array( 'type' => 'string', 'enum' => array( 'ASC', 'DESC' ) ),
                'pagina'                                    => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'la pagina, da 0' ),
                'righe'                                     => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'le righe per pagina' )
            ),
            'required'                                  => array( 'entita' )
        )
    );

    // lettura di una riga
    $cf['mcp']['tools']['record']               = array(
        'description'                               => 'Legge una riga di un\'entità dato il suo id.',
        'inputSchema'                               => array(
            'type'                                      => 'object',
            'properties'                                => array(
                'entita'                                    => array( 'type' => 'string', 'description' => 'il nome dell\'entità, dal tool entita' ),
                'id'                                        => array( 'type' => array( 'integer', 'string' ), 'description' => 'l\'id della riga' )
            ),
            'required'                                  => array( 'entita', 'id' )
        )
    );
