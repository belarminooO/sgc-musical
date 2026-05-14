<?php
    ini_set('display_errors', 'On');
    error_reporting(E_ALL);

    @session_start();

    require_once( "Lib/lib.php" );
    require_once( "Lib/db.php" );
    require_once( "Lib/phpMailer/src/PHPMailer.php" );
    require_once( "Lib/phpMailer/src/Exception.php" );
    require_once( "Lib/phpMailer/src/SMTP.php" );

    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\SMTP;

    $flags[] = FILTER_NULL_ON_FAILURE;

    $method = filter_input( INPUT_SERVER, 'REQUEST_METHOD', FILTER_UNSAFE_RAW, $flags);

    if ( $method=='POST') {
        $_INPUT_METHOD = INPUT_POST;
    } elseif ( $method=='GET') {
        redirectToLastPage("Método Inválido");
    }

    $captcha = filter_input( $_INPUT_METHOD, 'captcha', FILTER_UNSAFE_RAW, $flags);

    if ($captcha == NULL || $_SESSION['captcha'] == NULL || $captcha !== $_SESSION['captcha']) {
        redirectToLastPage("Código Captcha Inválido", "O código de segurança introduzido está incorreto.");
    }

    $username = filter_input( $_INPUT_METHOD, 'username', FILTER_UNSAFE_RAW, $flags);
    $password = filter_input( $_INPUT_METHOD, 'password', FILTER_UNSAFE_RAW, $flags);
    $email    = filter_input( $_INPUT_METHOD, 'email', FILTER_SANITIZE_EMAIL, $flags);

    if ($username == NULL || $password == NULL || $email == NULL) {
        redirectToLastPage("Campos em falta", "Preencha todos os campos obrigatórios");
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirectToLastPage("Email inválido", "O email introduzido não é válido");
    } else if (existUserField("username", $username)) {
        redirectToLastPage("Username já existe", "Esse username já está registado");
    } else if (existUserField("email", $email)) {
        redirectToLastPage("Email já existe", "Esse email já está registado");
    }

    $token = md5(uniqid(rand(), true));

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);

    $queryString =
        "INSERT INTO `$db`.`users` (`username`, `password`, `email`, `role`, `active`, `token`) " .
        "VALUES ('$username', '$password', '$email', 'utilizador', 0, '$token')";

    mysqli_query($GLOBALS['ligacao'], $queryString);

    dbDisconnect();

    $serverName = filter_input( INPUT_SERVER, 'SERVER_NAME', FILTER_UNSAFE_RAW, $flags);
    $serverPort = 80;
    $name = webAppName();
    $baseUrl = "http://" . $serverName . ":" . $serverPort;
    $baseNextUrl = $baseUrl . $name;

    $link = $baseNextUrl . "ativarConta.php?token=" . $token;

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);
    $queryResult = mysqli_query($GLOBALS['ligacao'], "SELECT * FROM `$db`.`email-accounts` ORDER BY id DESC LIMIT 1");
    $record = mysqli_fetch_array($queryResult);
    mysqli_free_result($queryResult);
    dbDisconnect();

    $mail = new PHPMailer;
    $mail->isSMTP();
    $mail->SMTPDebug = SMTP::DEBUG_OFF;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Host = $record['smtpServer'];
    $mail->Port = intval($record['port']);
    $mail->SMTPAuth = true;
    $mail->Username = $record['loginName'];
    $mail->Password = $record['password'];
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';
    $mail->setFrom($record['email'], $record['displayName']);
    $mail->addReplyTo($record['email'], $record['displayName']);
    $mail->addAddress($email, $username);
    $mail->Subject = "Confirmação de registo";
    $mail->Body = "Olá $username,\n\nAtive a sua conta:\n\n$link";

    if (!$mail->send()) {
        redirectToLastPage("Erro ao enviar e-mail", $mail->ErrorInfo);
    }

    redirectToPage("formLogin.php", "Registo concluído", "Foi enviado um e-mail para $email. Confirme antes de fazer login.", 5);
?>
