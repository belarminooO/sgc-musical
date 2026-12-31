<?php
require_once("Lib/lib.php");
require_once("Lib/db.php");

startSessionIfNeeded();
requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

requireValidPost("adminUsers.php");

$_INPUT_METHOD = INPUT_POST;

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

// O processamento recebe a ação desejada e valida explicitamente o conjunto
// permitido para evitar operações administrativas inesperadas.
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

// Evita que o administrador fique sem acesso à sua própria conta.
if ($idUser == getAuthenticatedUserId()) {
    redirectToPage("adminUsers.php", "Acao invalida", "Nao pode alterar a sua propria conta.", 2);
}

dbConnect(ConfigFile);

$dataBaseName = $GLOBALS['configDataBase']->db;

mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

if ($action == 'toggle') {
    // A ativação alterna o campo active sem alterar o resto do registo.
    $query = "
        UPDATE `$dataBaseName`.`users`
        SET `active` = IF(`active` = 1, 0, 1)
        WHERE `idUser` = $idUser
    ";

    mysqli_query($GLOBALS['ligacao'], $query);

} else if ($action == 'delete') {
    // A remoção elimina a conta pedida da tabela de utilizadores.
    $query = "
        DELETE FROM `$dataBaseName`.`users`
        WHERE `idUser` = $idUser
    ";

    // As chaves estrangeiras impedem apagar contas com músicas, reviews ou
    // categorias. Nesse caso o administrador é avisado.
    try {
        $deleted = mysqli_query($GLOBALS['ligacao'], $query);
    } catch (mysqli_sql_exception $e) {
        $deleted = false;
    }

    if ($deleted == false) {
        dbDisconnect();
        redirectToPage("adminUsers.php", "Conta com conteudos", "Esta conta tem conteudos associados. Desative-a em vez de a apagar.", 3);
    }

} else {
    // A alteração de papel reclassifica a conta dentro dos três perfis
    // funcionais usados pela aplicação.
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
