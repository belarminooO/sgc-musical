<!DOCTYPE html>
<html>

<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <title>Administração</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

	    startSessionIfNeeded();
	    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

	    // O painel resume o estado administrativo mínimo, começando pelo total
	    // de utilizadores atualmente registados.
	    dbConnect(ConfigFile);
    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query = "SELECT COUNT(*) AS total FROM `$dataBaseName`.`users`";
    $resultQuery = mysqli_query($GLOBALS['ligacao'], $query);
    $record = mysqli_fetch_array($resultQuery);
    $totalUsers = $record['total'];
    mysqli_free_result($resultQuery);

    dbDisconnect();

    ?>
    <h1>Painel de administração</h1>
    <p>Utilizadores registados: <?php echo $totalUsers; ?></p>
    <ul>
        <li><a href="adminUsers.php">Gerir utilizadores</a></li>
        <li><a href="adminCategories.php">Gerir categorias</a></li>
        <li><a href="adminEmail.php">Configurar email / SMTP</a></li>
        <li><a href="adminDatabase.php">Configurar base de dados</a></li>
    </ul>
    <br><a href="index.php">Voltar ao catálogo</a>
</body>

</html>
