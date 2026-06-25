<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");
    require_once("vars.php");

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
	        // A remoção atua sobre uma categoria concreta identificada pelo id.
	        $idCategory = filter_input(
            $_INPUT_METHOD,
            'idCategory',
            FILTER_VALIDATE_INT
        );

        if ($idCategory === false || $idCategory === NULL || $idCategory <= 0) {
            dbDisconnect();
            redirectToPage("adminCategories.php", "Categoria invalida", "A categoria pedida nao existe.", 2);
        }

        $idCategory = intval($idCategory);
	        $query = "DELETE FROM `$dataBaseName`.`categories` WHERE `idCategory`=$idCategory";
	        mysqli_query($GLOBALS['ligacao'], $query);
	    } else {
	        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            dbDisconnect();
            redirectToPage("adminCategories.php", "Metodo invalido", "A criacao de categorias tem de ser feita por POST.", 2);
        }

	        $name = trim((string) filter_input(INPUT_POST, 'name', FILTER_UNSAFE_RAW, $flags));
	        $type = trim((string) filter_input(INPUT_POST, 'type', FILTER_UNSAFE_RAW, $flags));
	        $idUser = getAuthenticatedUserId();

	        // A criação valida nome e tipo antes de persistir a nova categoria
	        // como registo administrado pela conta autenticada.
	        if ($name == "" || !preg_match($regex_genre_pattern, $name)) {
            dbDisconnect();
            redirectToPage("adminCategories.php", "Categoria invalida", "O nome da categoria nao respeita as regras do formulario.", 2);
        }

        if (!in_array($type, array("primary", "secondary"), true)) {
            dbDisconnect();
            redirectToPage("adminCategories.php", "Tipo invalido", "O tipo de categoria indicado nao e suportado.", 2);
        }

        $name = mysqli_real_escape_string($GLOBALS['ligacao'], $name);
        $type = mysqli_real_escape_string($GLOBALS['ligacao'], $type);
        $idUser = intval($idUser);

        $query = "INSERT INTO `$dataBaseName`.`categories` (`nameCategory`, `typeCategory`, `idUser`) " .
                 "VALUES ('$name', '$type', $idUser)";
        mysqli_query($GLOBALS['ligacao'], $query);
    }

    dbDisconnect();

    header("Location: adminCategories.php");
    exit();
?>
