<?php
    require_once( "Lib/db.php" );
    require_once( "Lib/lib.php" );

    $flags[] = FILTER_NULL_ON_FAILURE;

    $token = filter_input( INPUT_GET, 'token', FILTER_UNSAFE_RAW, $flags);

    if ( $token == NULL ) {
        redirectToLastPage( "Token Inválido" );
    }

    if ( !existUserField( "token", $token ) ) {
        redirectToLastPage( "Token inválido ou conta já ativada" );
    }

    dbConnect( ConfigFile );

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db( $GLOBALS['ligacao'], $dataBaseName );

    $queryString = "UPDATE `$dataBaseName`.`users` " .
                   "SET `active`=1, `token`=NULL " .
                   "WHERE `token`='$token'";
    mysqli_query( $GLOBALS['ligacao'], $queryString );

    dbDisconnect();

    redirectToPage( "formLogin.php", "Conta ativada", "A sua conta foi ativada. Já pode fazer login." );
?>
