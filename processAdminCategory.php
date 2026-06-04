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

    $action = filter_input($_INPUT_METHOD, 'action', FILTER_UNSAFE_RAW, $flags);

    dbConnect(ConfigFile);
    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    if ($action == 'delete') {
        $idCategory = filter_input(
            $_INPUT_METHOD,
            'idCategory',
            FILTER_SANITIZE_NUMBER_INT,
            $flags
        );
        $query = "DELETE FROM `$dataBaseName`.`categories` WHERE `idCategory`=$idCategory";
        mysqli_query($GLOBALS['ligacao'], $query);
    } else {
        $name = filter_input(INPUT_POST, 'name', FILTER_UNSAFE_RAW, $flags);
        $type = filter_input(INPUT_POST, 'type', FILTER_UNSAFE_RAW, $flags);
        $idUser = getAuthenticatedUserId();

        $query = "INSERT INTO `$dataBaseName`.`categories` (`nameCategory`, `typeCategory`, `idUser`) VALUES ('$name', '$type', $idUser)";
        mysqli_query($GLOBALS['ligacao'], $query);
    }

    dbDisconnect();

    header("Location: adminCategories.php");
    exit();
?>