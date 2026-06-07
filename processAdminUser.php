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
    FILTER_VALIDATE_INT
);

$role = filter_input(
    INPUT_POST,
    'role',
    FILTER_UNSAFE_RAW,
    $flags
);

$allowedActions = array("toggle", "delete", "setRole");
$allowedRoles = array("utilizador", "simpatizante", "administrador");

if (!in_array($action, $allowedActions, true)) {
    redirectToPage("adminUsers.php", "Acao invalida", "A acao indicada nao e permitida.", 2);
}

if ($idUser === false || $idUser === NULL || $idUser <= 0) {
    redirectToPage("adminUsers.php", "Utilizador invalido", "O utilizador indicado nao e valido.", 2);
}

if ($action == "setRole") {
    $role = trim((string) $role);

    if ($_SERVER['REQUEST_METHOD'] != 'POST' || !in_array($role, $allowedRoles, true)) {
        redirectToPage("adminUsers.php", "Papel invalido", "O papel escolhido nao e suportado.", 2);
    }
}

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
    $role = mysqli_real_escape_string($GLOBALS['ligacao'], $role);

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
