<?php
require_once "Lib/lib.php";
require_once "Lib/db.php";

startSessionIfNeeded();
requireAuthenticationForCurrentPage();
requireValidPost("subscriptions.php");

$idUser = getAuthenticatedUserId();

dbConnect(ConfigFile);

$dataBaseName = $GLOBALS["configDataBase"]->db;

mysqli_select_db($GLOBALS["ligacao"], $dataBaseName);

// O conjunto anterior de subscrições é limpo para que o formulário
// represente sempre o estado completo pretendido pelo utilizador.
$query =
    "DELETE FROM `$dataBaseName`.`users-subscriptions` " .
    "WHERE `idUser`=$idUser";

mysqli_query($GLOBALS["ligacao"], $query);

if (isset($_POST["categories"])) {
    // Cada categoria assinalada volta a ser inserida como subscrição
    // ativa para o utilizador autenticado.
    foreach ($_POST["categories"] as $idCategory) {
        $idCategory = intval($idCategory);
        $query =
            "INSERT INTO `$dataBaseName`.`users-subscriptions` (`idUser`, `idCategory`) " .
            "VALUES ($idUser, $idCategory)";
        mysqli_query($GLOBALS["ligacao"], $query);
    }
}

dbDisconnect();

header("Location: subscriptions.php");
exit();
?>
