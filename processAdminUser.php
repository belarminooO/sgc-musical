<?php
require_once("Lib/lib.php");
require_once("Lib/db.php");

startSessionIfNeeded();
requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $_INPUT_METHOD = INPUT_POST;
} else {
    $_INPUT_METHOD = INPUT_GET;
}

$flags[] = FILTER_NULL_ON_FAILURE;

$action = filter_input(
    $_INPUT_METHOD,
    'action',
    FILTER_UNSAFE_RAW,
    $flags
);

$idUser = filter_input(
    $_INPUT_METHOD,
    'idUser',
    FILTER_SANITIZE_NUMBER_INT,
    $flags
);

$role = filter_input(
    INPUT_POST,
    'role',
    FILTER_UNSAFE_RAW,
    $flags
);

dbConnect(ConfigFile);

$dataBaseName = $GLOBALS['configDataBase']->db;

mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

if ($action == 'toggle') {

    $query = "
        UPDATE `$dataBaseName`.`users`
        SET `active` = IF(`active` = 1, 0, 1)
        WHERE `idUser` = $idUser
    ";

    mysqli_query($GLOBALS['ligacao'], $query);

} else if ($action == 'delete') {

    $query = "
        DELETE FROM `$dataBaseName`.`users`
        WHERE `idUser` = $idUser
    ";

    mysqli_query($GLOBALS['ligacao'], $query);

} else {

    $query = "
        UPDATE `$dataBaseName`.`users`
        SET `role` = '$role'
        WHERE `idUser` = $idUser
    ";

    mysqli_query($GLOBALS['ligacao'], $query);
}

dbDisconnect();

header("Location: adminUsers.php");
exit();
?>