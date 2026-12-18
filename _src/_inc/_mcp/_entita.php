<?php

    /**
     * tool MCP entita
     *
     * elenca le entità esposte in lettura ( $cf['mcp']['entita'] ), con i campi della loro vista e con l'indicazione
     * se l'account che chiama può leggerle; viene incluso da mcpEsegui() ( _src/_lib/_mcp.utils.php )
     *
     * @file
     *
     */

    // entità esposte
    $risultato = array();
    foreach( $cf['mcp']['entita'] as $t ) {
        $risultato[] = array(
            'entita'    => $t,
            'lettura'   => getAclPermission( $t, METHOD_GET ),
            'campi'     => mcpColonne( $t )
        );
    }
