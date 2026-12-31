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
    require_once("vars.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");

	    dbConnect(ConfigFile);

	    $dataBaseName = $GLOBALS['configDataBase']->db;

	    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

	    // É usada a configuração SMTP mais recente para preencher o formulário
	    // administrativo com os valores atualmente ativos.
	    $query = "SELECT * FROM `$dataBaseName`.`email-accounts` ORDER BY `id` DESC LIMIT 1";
    $resultQuery = mysqli_query($GLOBALS['ligacao'], $query);
    $record = mysqli_fetch_array($resultQuery);

    mysqli_free_result($resultQuery);

    dbDisconnect();

    // A primeira conta é criada pelo ficheiro sql/seed-admin-smtp.sql.
    if (!$record) {
        redirectToPage("admin.php", "Configuração em falta", "Ainda não existe nenhuma conta SMTP na base de dados.", 3);
    }
    ?>

    <h1>Configuração de Email / SMTP</h1>

    <form action="processAdminEmail.php" method="post">
        <?php echo csrfField(); ?>
        <input type="hidden" name="id" value="<?php echo intval($record['id']); ?>">

        <p>
            Servidor SMTP:
            <input
                type="text"
                name="smtpServer"
                value="<?php echo htmlspecialchars($record['smtpServer']); ?>"
                required
                pattern="<?php echo $regex_config_text; ?>"
                maxlength="<?php echo $maxlength_config_text; ?>"
                title="<?php echo $title_config_text; ?>">
        </p>

        <p>
            Porto:
            <input type="number" name="port" value="<?php echo intval($record['port']); ?>" required min="<?php echo $min_port; ?>" max="<?php echo $max_port; ?>">
        </p>

        <p>
            SSL (1 ou 0):
            <input type="number" name="useSSL" value="<?php echo intval($record['useSSL']); ?>" required min="0" max="1">
        </p>

        <p>
            Timeout:
            <input type="number" name="timeout" value="<?php echo intval($record['timeout']); ?>" required min="<?php echo $min_timeout; ?>" max="<?php echo $max_timeout; ?>">
        </p>

        <p>
            Login:
            <input type="text" name="loginName" value="<?php echo htmlspecialchars($record['loginName']); ?>" required maxlength="<?php echo $maxlength_config_text; ?>">
        </p>

        <p>
            Password:
            <input type="text" name="password" value="<?php echo htmlspecialchars($record['password']); ?>" required maxlength="<?php echo $maxlength_config_text; ?>">
        </p>

        <p>
            Email:
            <input
                type="email"
                name="email"
                value="<?php echo htmlspecialchars($record['email']); ?>"
                required
                pattern="<?php echo $regex_email; ?>"
                maxlength="<?php echo $maxlength_email; ?>"
                title="<?php echo $title_email; ?>">
        </p>

        <p>
            Nome a mostrar:
            <input type="text" name="displayName" value="<?php echo htmlspecialchars($record['displayName']); ?>" required maxlength="<?php echo $maxlength_config_text; ?>">
        </p>

        <p>
            Nome da conta:
            <input type="text" name="accountName" value="<?php echo htmlspecialchars($record['accountName']); ?>" required maxlength="32">
        </p>

        <p>
            <input type="submit" value="Guardar">
        </p>
    </form>

    <br>
    <a href="admin.php">Voltar</a>
</body>

</html>
