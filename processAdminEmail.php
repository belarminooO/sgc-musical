<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

    $flags[] = FILTER_NULL_ON_FAILURE;

    $id = filter_input(
        INPUT_POST,
        'id',
        FILTER_SANITIZE_NUMBER_INT,
        $flags
    );

    $smtpServer = filter_input(
        INPUT_POST,
        'smtpServer',
        FILTER_UNSAFE_RAW,
        $flags
    );

    $port = filter_input(
        INPUT_POST,
        'port',
        FILTER_SANITIZE_NUMBER_INT,
        $flags
    );

    $useSSL = filter_input(
        INPUT_POST,
        'useSSL',
        FILTER_SANITIZE_NUMBER_INT,
        $flags
    );

    $timeout = filter_input(
        INPUT_POST,
        'timeout',
        FILTER_SANITIZE_NUMBER_INT,
        $flags
    );

    $loginName = filter_input(
        INPUT_POST,
        'loginName',
        FILTER_UNSAFE_RAW,
        $flags
    );

    $password = filter_input(
        INPUT_POST,
        'password',
        FILTER_UNSAFE_RAW,
        $flags
    );

    $email = filter_input(
        INPUT_POST,
        'email',
        FILTER_SANITIZE_EMAIL,
        $flags
    );

    $displayName = filter_input(
        INPUT_POST,
        'displayName',
        FILTER_UNSAFE_RAW,
        $flags
    );

    $accountName = filter_input(
        INPUT_POST,
        'accountName',
        FILTER_UNSAFE_RAW,
        $flags
    );

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;

    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query =
        "UPDATE `$dataBaseName`.`email-accounts` SET " .
        "`accountName`='$accountName', `smtpServer`='$smtpServer', `port`=$port, " .
        "`useSSL`=$useSSL, `timeout`=$timeout, `loginName`='$loginName', " .
        "`password`='$password', `email`='$email', `displayName`='$displayName' " .
        "WHERE `id`=$id";

    mysqli_query($GLOBALS['ligacao'], $query);

    dbDisconnect();

    header("Location: adminEmail.php");
    exit();
?>