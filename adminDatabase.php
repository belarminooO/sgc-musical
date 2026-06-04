<!DOCTYPE html>
<html>

<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <title>Configuração da Base de Dados</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

    $config = simplexml_load_file(ConfigFile);

    $dataBase = $config->DataBase[0];
    ?>

    <h1>Configuração da Base de Dados</h1>

    <form action="processAdminDatabase.php" method="post">
        <p>
            Host:
            <input type="text" name="host" value="<?php echo $dataBase->host; ?>">
        </p>

        <p>
            Porto:
            <input type="text" name="port" value="<?php echo $dataBase->port; ?>">
        </p>

        <p>
            Base de dados:
            <input type="text" name="db" value="<?php echo $dataBase->db; ?>">
        </p>

        <p>
            Utilizador:
            <input type="text" name="username" value="<?php echo $dataBase->username; ?>">
        </p>

        <p>
            Password:
            <input type="text" name="password" value="<?php echo $dataBase->password; ?>">
        </p>

        <p>
            <input type="submit" value="Guardar">
        </p>
    </form>

    <br>
    <a href="admin.php">Voltar</a>
</body>

</html>