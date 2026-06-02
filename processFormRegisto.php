<?php
    require_once( "Lib/lib.php" );
    require_once( "Lib/db.php" );
    require_once( "vars.php" );
    require_once( "Lib/phpMailer/src/PHPMailer.php" );
    require_once( "Lib/phpMailer/src/Exception.php" );
    require_once( "Lib/phpMailer/src/SMTP.php" );

    startSessionIfNeeded();

    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\SMTP;

    $flags[] = FILTER_NULL_ON_FAILURE;
    $method = filter_input( INPUT_SERVER, 'REQUEST_METHOD', FILTER_UNSAFE_RAW, $flags);

    if ( $method=='POST') {
        $_INPUT_METHOD = INPUT_POST;
    } else {
        redirectToLastPage("Método Inválido");
    }

    // O CAPTCHA é validado em primeiro lugar, evitando o processamento de
    // dados quando o pedido não cumpre a verificação base de segurança.
    $captcha = trim((string) filter_input($_INPUT_METHOD, 'captcha', FILTER_UNSAFE_RAW, $flags));

    if ($captcha == NULL || !preg_match($regex_captcha_pattern, $captcha)) {
        redirectToLastPage("Código Captcha Inválido", "O código de segurança não respeita o formato esperado.");
    }

    if ($_SESSION['captcha'] == NULL || $captcha !== $_SESSION['captcha']) {
        redirectToLastPage("Código Captcha Inválido", "O código de segurança introduzido está incorreto.");
    }

    // São lidos os dados submetidos pelo formulário.
    $username = trim((string) filter_input($_INPUT_METHOD, 'username', FILTER_UNSAFE_RAW, $flags));
    $password = (string) filter_input($_INPUT_METHOD, 'password', FILTER_UNSAFE_RAW, $flags);
    $email    = trim((string) filter_input($_INPUT_METHOD, 'email', FILTER_UNSAFE_RAW, $flags));
    
    $isValidUsername = preg_match($regex_username_pattern, $username);
    $isValidPassword = preg_match($regex_password_pattern, $password);
    $isValidEmail = preg_match($regex_email_pattern, $email);

    if ($username === '' || $password === '' || $email === '') {
        redirectToLastPage("Campos em falta", "Preencha todos os campos obrigatórios");
    } else if (
        !$isValidUsername ||
        !$isValidPassword ||
        !$isValidEmail
    ) {
        redirectToLastPage(
            "Dados invalidos",
            "Username, email ou password nao respeitam as regras de validacao definidas no formulario."
        );
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirectToLastPage("Email inválido", "O email introduzido não é válido");
    } else if (existUserField("username", $username)) {
        redirectToLastPage("Username já existe", "Esse username já está registado");
    } else if (existUserField("email", $email)) {
        redirectToLastPage("Email já existe", "Esse email já está registado");
    }

    // É gerado o token de ativação e a password é protegida com hash
    // antes de ser persistida.
    $token = md5(uniqid(rand(), true));
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    if ($passwordHash === false) {
        redirectToLastPage("Erro interno", "Nao foi possivel proteger a password antes de guardar o registo.");
    }

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);

    $queryString =
        "INSERT INTO `$db`.`users` (`username`, `password`, `email`, `role`, `active`, `token`) " .
        "VALUES (?, ?, ?, ?, 0, ?)";
    $stmt = mysqli_prepare($GLOBALS['ligacao'], $queryString);

    if ($stmt === false) {
        dbDisconnect();
        redirectToLastPage("Erro interno", "Nao foi possivel preparar o registo do utilizador.");
    }

    $role = "utilizador";
    mysqli_stmt_bind_param($stmt, "sssss", $username, $passwordHash, $email, $role, $token);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        dbDisconnect();
        redirectToLastPage("Erro interno", "Nao foi possivel guardar o registo do utilizador.");
    }

    mysqli_stmt_close($stmt);

    dbDisconnect();

    // O link de ativação é construído a partir do URL atual da aplicação.
    $link = getAppBaseUrl() . "ativarConta.php?token=" . $token;

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);
    $queryResult = mysqli_query($GLOBALS['ligacao'], "SELECT * FROM `$db`.`email-accounts` ORDER BY id DESC LIMIT 1");
    $record = false;

    if ($queryResult != false) {
        $record = mysqli_fetch_array($queryResult);
        mysqli_free_result($queryResult);
    }

    dbDisconnect();

    if ($record == false) {
        redirectToLastPage("Erro de configuração", "Nao existe uma conta de email configurada para enviar a ativacao.");
    }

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
