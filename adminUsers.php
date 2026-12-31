<!DOCTYPE html>
<html>

<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <title>Utilizadores</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>

    <?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    startSessionIfNeeded();

    requireRoleForCurrentPage(
        array("administrador"),
        "Apenas administradores podem gerir utilizadores."
    );

	    dbConnect(ConfigFile);

	    $db = $GLOBALS['configDataBase']->db;
	    mysqli_select_db($GLOBALS['ligacao'], $db);

	    // A listagem administrativa mostra a identidade, o papel e o estado
	    // de ativação de todas as contas existentes no sistema.
	    $query = "SELECT `idUser`,`username`,`email`,`role`,`active`
          FROM `$db`.`users` ORDER BY `username`";

    $result = mysqli_query($GLOBALS['ligacao'], $query);
    ?>

    <h1>Utilizadores</h1>

    <table>

        <thead>
            <tr>
                <th>Utilizador</th>
                <th>Email</th>
                <th>Papel</th>
                <th>Ativo</th>
                <th>Ações</th>
            </tr>
        </thead>

	        <?php
	        while ($u = mysqli_fetch_array($result)) {
	            $id = $u['idUser'];

	            // Cada linha permite atualizar o papel diretamente e expõe as
	            // restantes ações administrativas sobre a conta.
	            echo "<tr>";

            echo "<td>" . htmlspecialchars($u['username']) . "</td>";
            echo "<td>" . htmlspecialchars($u['email']) . "</td>";

            echo "<td>";
            echo "<form action='processAdminUser.php' method='post'>";
            echo csrfField();
            echo "<input type='hidden' name='action' value='setRole'>";
            echo "<input type='hidden' name='idUser' value='$id'>";
            echo "<select name='role' required>";

            echo "<option value='utilizador'" . ($u['role'] == 'utilizador' ? " selected" : "") . ">utilizador</option>";
            echo "<option value='simpatizante'" . ($u['role'] == 'simpatizante' ? " selected" : "") . ">simpatizante</option>";
            echo "<option value='administrador'" . ($u['role'] == 'administrador' ? " selected" : "") . ">administrador</option>";

            echo "</select>";
            echo "<input type='submit' value='Guardar'>";
            echo "</form>";
            echo "</td>";

            echo "<td>" . ($u['active'] ? "sim" : "não") . "</td>";

            echo "<td>";

            // O administrador não pode desativar nem apagar a própria conta.
            if ($id != getAuthenticatedUserId()) {
                echo "<form class='inline-form' action='processAdminUser.php' method='post'>";
                echo csrfField();
                echo "<input type='hidden' name='idUser' value='$id'>";
                echo "<button type='submit' name='action' value='toggle'>Ativar/Desativar</button> ";
                echo "<button type='submit' name='action' value='delete' onclick=\"return confirm('Apagar este utilizador?');\">Apagar</button>";
                echo "</form>";
            }

            echo "</td>";

            echo "</tr>";
        }
        ?>

    </table>

    <br>

    <a href="admin.php">Voltar</a>

    <?php
    mysqli_free_result($result);
    dbDisconnect();
    ?>

</body>

</html>
