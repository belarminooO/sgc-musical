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
    require_once("vars.php");

	    startSessionIfNeeded();
	    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

	    // A configuração técnica é lida diretamente do XML usado pela camada
	    // de ligação MySQL da aplicação.
	    $config = simplexml_load_file(ConfigFile);

    $dataBase = $config->DataBase[0];
    ?>

    <h1>Configuração da Base de Dados</h1>

    <form action="processAdminDatabase.php" method="post">
        <?php echo csrfField(); ?>
        <p>
            Host:
            <input
                type="text"
                name="host"
                value="<?php echo htmlspecialchars($dataBase->host); ?>"
                required
                pattern="<?php echo $regex_config_text; ?>"
                maxlength="<?php echo $maxlength_config_text; ?>"
                title="<?php echo $title_config_text; ?>">
        </p>

        <p>
            Porto:
            <input type="number" name="port" value="<?php echo intval($dataBase->port); ?>" required min="<?php echo $min_port; ?>" max="<?php echo $max_port; ?>">
        </p>

        <p>
            Base de dados:
            <input
                type="text"
                name="db"
                value="<?php echo htmlspecialchars($dataBase->db); ?>"
                required
                pattern="<?php echo $regex_config_text; ?>"
                maxlength="<?php echo $maxlength_config_text; ?>"
                title="<?php echo $title_config_text; ?>">
        </p>

        <p>
            Utilizador:
            <input
                type="text"
                name="username"
                value="<?php echo htmlspecialchars($dataBase->username); ?>"
                required
                pattern="<?php echo $regex_config_text; ?>"
                maxlength="<?php echo $maxlength_config_text; ?>"
                title="<?php echo $title_config_text; ?>">
        </p>

        <p>
            Password:
            <input type="text" name="password" value="<?php echo htmlspecialchars($dataBase->password); ?>" required maxlength="<?php echo $maxlength_config_password; ?>">
        </p>

        <p>
            <input type="submit" value="Guardar">
        </p>
    </form>

    <br>
    <a href="admin.php">Voltar</a>
</body>

</html>
