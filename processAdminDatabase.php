<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

    $flags[] = FILTER_NULL_ON_FAILURE;

    $host = filter_input(
        INPUT_POST,
        'host',
        FILTER_UNSAFE_RAW,
        $flags
    );

    $port = filter_input(
        INPUT_POST,
        'port',
        FILTER_SANITIZE_NUMBER_INT,
        $flags
    );

    $db = filter_input(
        INPUT_POST,
        'db',
        FILTER_UNSAFE_RAW,
        $flags
    );

    $username = filter_input(
        INPUT_POST,
        'username',
        FILTER_UNSAFE_RAW,
        $flags
    );

    $password = filter_input(
        INPUT_POST,
        'password',
        FILTER_UNSAFE_RAW,
        $flags
    );

    $config = simplexml_load_file(ConfigFile);

    $config->DataBase[0]->host = $host;
    $config->DataBase[0]->port = $port;
    $config->DataBase[0]->db = $db;
    $config->DataBase[0]->username = $username;
    $config->DataBase[0]->password = $password;

    file_put_contents(ConfigFile, $config->asXML());

    header("Location: adminDatabase.php");
    exit();
?>