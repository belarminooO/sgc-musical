<!DOCTYPE html>
<html>

<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <title>Configuração de Email</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;

    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query = "SELECT * FROM `$dataBaseName`.`email-accounts` ORDER BY `id` DESC LIMIT 1";
    $resultQuery = mysqli_query($GLOBALS['ligacao'], $query);
    $record = mysqli_fetch_array($resultQuery);

    mysqli_free_result($resultQuery);

    dbDisconnect();
    ?>

    <h1>Configuração de Email / SMTP</h1>

    <form action="processAdminEmail.php" method="post">
        <input type="hidden" name="id" value="<?php echo $record['id']; ?>">

        <p>
            Servidor SMTP:
            <input type="text" name="smtpServer" value="<?php echo $record['smtpServer']; ?>">
        </p>

        <p>
            Porto:
            <input type="text" name="port" value="<?php echo $record['port']; ?>">
        </p>

        <p>
            SSL (1 ou 0):
            <input type="text" name="useSSL" value="<?php echo $record['useSSL']; ?>">
        </p>

        <p>
            Timeout:
            <input type="text" name="timeout" value="<?php echo $record['timeout']; ?>">
        </p>

        <p>
            Login:
            <input type="text" name="loginName" value="<?php echo $record['loginName']; ?>">
        </p>

        <p>
            Password:
            <input type="text" name="password" value="<?php echo $record['password']; ?>">
        </p>

        <p>
            Email:
            <input type="text" name="email" value="<?php echo $record['email']; ?>">
        </p>

        <p>
            Nome a mostrar:
            <input type="text" name="displayName" value="<?php echo $record['displayName']; ?>">
        </p>

        <p>
            Nome da conta:
            <input type="text" name="accountName" value="<?php echo $record['accountName']; ?>">
        </p>

        <p>
            <input type="submit" value="Guardar">
        </p>
    </form>

    <br>
    <a href="admin.php">Voltar</a>
</body>

</html>