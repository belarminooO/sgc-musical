<?php
    require_once( "Lib/lib.php" );
    require_once( "Lib/db.php" );
    require_once( "vars.php" );

    // É determinada a origem do pedido, mantendo compatibilidade com o
    // estilo de processamento usado nos exemplos da unidade curricular.
    $flags[] = FILTER_NULL_ON_FAILURE;
    $method = $_SERVER['REQUEST_METHOD'];

    // As credenciais só são aceites por POST, para não ficarem no endereço.
    if ( $method != 'POST' ) {
        header( "Location: formLogin.php" );
        exit();
    }

    $_INPUT_METHOD = INPUT_POST;

    // São lidos e validados os campos submetidos pelo formulário.
    $username = trim((string) filter_input($_INPUT_METHOD, 'username', FILTER_UNSAFE_RAW, $flags));
    $password = (string) filter_input($_INPUT_METHOD, 'password', FILTER_UNSAFE_RAW, $flags);
    $isValidUsername = preg_match($regex_username_pattern, $username);
    $isValidPassword = preg_match($regex_password_pattern, $password);

    if (
        $username === '' ||
        $password === '' ||
        !$isValidUsername ||
        !$isValidPassword
    ) {
        redirectToPage(
            "formLogin.php",
            "Dados invalidos",
            "O username ou a password nao respeitam as regras de validacao do formulario.",
            3
        );
    }

    // As credenciais são validadas na base de dados.
    $idUser = isValid($username, $password);

    if ( $idUser > 0 ) {
        startSessionIfNeeded();
        // Um novo id de sessão impede a reutilização de um id anterior.
        session_regenerate_id(true);
        $_SESSION['username'] = $username;
        $_SESSION['id'] = $idUser;
        $_SESSION['role'] = getRole($idUser);

        // Caso tenha sido pedida previamente uma página protegida, o
        // utilizador é reenviado para esse endereço após autenticação.
        if (isset($_SESSION['locationAfterAuth'])) {
            $nextUrl = $_SESSION['locationAfterAuth'];
            unset($_SESSION['locationAfterAuth']);
        } else {
            $nextUrl = "index.php";
        }
    } else {
        $nextUrl = "formLogin.php";
    }

    header( "Location: " . $nextUrl );
    exit();
?>
