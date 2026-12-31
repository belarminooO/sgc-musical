<!DOCTYPE html>
<html>

<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <title>Categorias</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");
    require_once("vars.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

	    dbConnect(ConfigFile);
	    $dataBaseName = $GLOBALS['configDataBase']->db;
	    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

	    // A administração de categorias trabalha sobre a lista completa de
	    // categorias primárias e secundárias já conhecidas pelo sistema.
	    $query = "SELECT `idCategory`, `nameCategory`, `typeCategory` FROM `$dataBaseName`.`categories` ORDER BY `typeCategory`, `nameCategory`";
    $resultQuery = mysqli_query($GLOBALS['ligacao'], $query);
    ?>

    <h1>Categorias</h1>

    <form action="processAdminCategory.php" method="post">
        <?php echo csrfField(); ?>
        <input
            type="text"
            name="name"
            placeholder="nova categoria"
            required
            pattern="<?php echo $regex_genre; ?>"
            maxlength="<?php echo $maxlength_genre; ?>"
            title="<?php echo $title_genre; ?>">
        <select name="type" required>
            <option value="primary">primary</option>
            <option value="secondary">secondary</option>
        </select>
        <input type="submit" value="Criar">
    </form>

    <table>
        <tr>
            <th>Nome</th>
            <th>Tipo</th>
            <th>Ação</th>
        </tr>

        <?php
        while ($record = mysqli_fetch_array($resultQuery)) {
            $id = $record['idCategory'];

            echo "<tr>";
            echo "<td>" . htmlspecialchars($record['nameCategory']) . "</td>";
            echo "<td>" . htmlspecialchars($record['typeCategory']) . "</td>";
            echo "<td>";
            echo "<form class='inline-form' action='processAdminCategory.php' method='post'>";
            echo csrfField();
            echo "<input type='hidden' name='action' value='delete'>";
            echo "<input type='hidden' name='idCategory' value='" . intval($id) . "'>";
            echo "<button type='submit' onclick=\"return confirm('Apagar esta categoria?');\">Apagar</button>";
            echo "</form>";
            echo "</td>";
            echo "</tr>";
        }

        mysqli_free_result($resultQuery);
        dbDisconnect();
        ?>
    </table>

    <br><a href="admin.php">Voltar</a>
</body>

</html>
