<?php
    require_once( "Lib/db.php" );
    require_once( "Lib/lib.php" );

    $flags[] = FILTER_NULL_ON_FAILURE;

    // Ler o token de ativação enviado por email.
    $token = filter_input( INPUT_GET, 'token', FILTER_UNSAFE_RAW, $flags);

    if ( $token == NULL ) {
        redirectToLastPage( "Token Inválido" );
    }

    // Confirmar que o token ainda existe numa conta por ativar.
    if ( !existUserField( "token", $token ) ) {
        redirectToLastPage( "Token inválido ou conta já ativada" );
    }

    dbConnect( ConfigFile );

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db( $GLOBALS['ligacao'], $dataBaseName );

    // Ativar a conta e limpar o token para impedir reutilização.
    $queryString = "UPDATE `$dataBaseName`.`users` " .
                   "SET `active`=1, `token`=NULL " .
                   "WHERE `token`=?";
    $stmt = mysqli_prepare($GLOBALS['ligacao'], $queryString);

    if ($stmt != false) {
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    dbDisconnect();

    redirectToPage( "formLogin.php", "Conta ativada", "A sua conta foi ativada. Já pode fazer login." );
?>
