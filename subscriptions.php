<!DOCTYPE html>
<html>

<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <title>As minhas subscrições</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

	    startSessionIfNeeded();
	    requireAuthenticationForCurrentPage();

	    $idUser = getAuthenticatedUserId();

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;

    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

	    $subs = array();

	    // Primeiro são lidas as categorias já subscritas pelo utilizador para
	    // marcar os respetivos checkboxes no formulário.
	    $query =
        "SELECT `idCategory` FROM `$dataBaseName`.`users-subscriptions` " .
        "WHERE `idUser`=$idUser";

    $resultSubs = mysqli_query($GLOBALS['ligacao'], $query);

    while ($r = mysqli_fetch_array($resultSubs)) {
        $subs[$r['idCategory']] = true;
    }

	    mysqli_free_result($resultSubs);

	    // Depois são carregadas todas as categorias disponíveis para que o
	    // utilizador possa ajustar as subscrições num único pedido.
	    $query = "SELECT `idCategory`, `nameCategory` FROM `$dataBaseName`.`categories` " . "ORDER BY `nameCategory`";

    $resultQuery = mysqli_query($GLOBALS['ligacao'], $query);
    ?>

    <h1>As minhas subscrições</h1>
    <p>Recebe email quando for adicionado conteúdo nestas categorias.</p>

    <form action="processSubscriptions.php" method="post">
        <?php echo csrfField(); ?>
        <?php
        while ($record = mysqli_fetch_array($resultQuery)) {
            $id = $record['idCategory'];
            $checked = isset($subs[$id]) ? "checked" : "";

            echo "<p><input type='checkbox' name='categories[]' value='$id' $checked> " . $record['nameCategory'] . "</p>";
        }

        mysqli_free_result($resultQuery);
        dbDisconnect();
        ?>
        <input type="submit" value="Guardar">
    </form>

    <br>
    <a href="index.php">Voltar</a>
</body>

</html>
