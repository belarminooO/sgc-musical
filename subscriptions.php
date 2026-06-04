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

    $query =
        "SELECT `idCategory` FROM `$dataBaseName`.`users-subscriptions` " .
        "WHERE `idUser`=$idUser";

    $resultSubs = mysqli_query($GLOBALS['ligacao'], $query);

    while ($r = mysqli_fetch_array($resultSubs)) {
        $subs[$r['idCategory']] = true;
    }

    mysqli_free_result($resultSubs);

    $query = "SELECT `idCategory`, `nameCategory` FROM `$dataBaseName`.`categories` " . "ORDER BY `nameCategory`";

    $resultQuery = mysqli_query($GLOBALS['ligacao'], $query);
    ?>

    <h1>As minhas subscrições</h1>
    <p>Recebe email quando for adicionado conteúdo nestas categorias.</p>

    <form action="processSubscriptions.php" method="post">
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