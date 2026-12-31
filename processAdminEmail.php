<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");
    require_once("vars.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");
    requireValidPost("adminEmail.php");

    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        redirectToPage("adminEmail.php", "Metodo invalido", "A configuracao de email tem de ser enviada por POST.", 2);
    }

    $id = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    $smtpServer = trim((string) filter_input(INPUT_POST, 'smtpServer', FILTER_UNSAFE_RAW));

    $port = filter_input(
        INPUT_POST,
        'port',
        FILTER_VALIDATE_INT,
        array("options" => array("min_range" => $min_port, "max_range" => $max_port))
    );

    $useSSL = filter_input(
        INPUT_POST,
        'useSSL',
        FILTER_VALIDATE_INT,
        array("options" => array("min_range" => 0, "max_range" => 1))
    );

    $timeout = filter_input(
        INPUT_POST,
        'timeout',
        FILTER_VALIDATE_INT,
        array("options" => array("min_range" => $min_timeout, "max_range" => $max_timeout))
    );

    $loginName = trim((string) filter_input(INPUT_POST, 'loginName', FILTER_UNSAFE_RAW));

    $password = trim((string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW));

    $email = trim((string) filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));

    $displayName = trim((string) filter_input(INPUT_POST, 'displayName', FILTER_UNSAFE_RAW));

    $accountName = trim((string) filter_input(INPUT_POST, 'accountName', FILTER_UNSAFE_RAW));

    if ($id === false || $id === NULL || $id <= 0) {
        redirectToPage("adminEmail.php", "Conta invalida", "A conta SMTP indicada nao e valida.", 2);
    }

    if ($smtpServer == "" || !preg_match($regex_config_text_pattern, $smtpServer)) {
        redirectToPage("adminEmail.php", "Servidor invalido", "O servidor SMTP nao respeita as regras do formulario.", 2);
    }

    if ($port === false || $port === NULL || $useSSL === false || $useSSL === NULL || $timeout === false || $timeout === NULL) {
        redirectToPage("adminEmail.php", "Configuracao invalida", "Porto, SSL ou timeout fora dos limites permitidos.", 2);
    }

    if (
        $loginName == "" || strlen($loginName) > $maxlength_config_text ||
        $password == "" || strlen($password) > $maxlength_config_text ||
        $displayName == "" || strlen($displayName) > $maxlength_config_text ||
        $accountName == "" || strlen($accountName) > 32
    ) {
        redirectToPage("adminEmail.php", "Dados invalidos", "Existem campos obrigatorios vazios ou demasiado longos.", 2);
    }

	    if (!preg_match($regex_email_pattern, $email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
	        redirectToPage("adminEmail.php", "Email invalido", "O email indicado nao e valido.", 2);
	    }

	    // A configuração SMTP é persistida em base de dados para ser
	    // reutilizada no registo de contas e nas notificações de conteúdo.
	    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;

    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $id = intval($id);
    $port = intval($port);
    $useSSL = intval($useSSL);
    $timeout = intval($timeout);
    $accountName = mysqli_real_escape_string($GLOBALS['ligacao'], $accountName);
    $smtpServer = mysqli_real_escape_string($GLOBALS['ligacao'], $smtpServer);
    $loginName = mysqli_real_escape_string($GLOBALS['ligacao'], $loginName);
    $password = mysqli_real_escape_string($GLOBALS['ligacao'], $password);
    $email = mysqli_real_escape_string($GLOBALS['ligacao'], $email);
    $displayName = mysqli_real_escape_string($GLOBALS['ligacao'], $displayName);

    $query =
        "UPDATE `$dataBaseName`.`email-accounts` SET " .
        "`accountName`='$accountName', `smtpServer`='$smtpServer', `port`=$port, " .
        "`useSSL`=$useSSL, `timeout`=$timeout, `loginName`='$loginName', " .
        "`password`='$password', `email`='$email', `displayName`='$displayName' " .
        "WHERE `id`=$id";

    mysqli_query($GLOBALS['ligacao'], $query);

    dbDisconnect();

    header("Location: adminEmail.php");
    exit();
?>
