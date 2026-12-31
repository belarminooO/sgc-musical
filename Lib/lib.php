<?php

require_once("db.php");

/*
 * Apresenta uma página intermédia com uma mensagem informativa e com
 * redirecionamento automático para o endereço indicado.
 */
function redirectToPage($url, $title, $message, $refreshTime = 5) {
    echo "<html>\n";
    echo "  <head>\n";
    echo "    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>\n";
    echo "    <meta http-equiv=\"REFRESH\" content=\"$refreshTime;url=$url\">\n";
    echo "    <title>$title</title>\n";
    echo "  </head>\n";
    echo "  <body>\n";
    echo "    <p>$message</p>\n";
    echo "    <p>Será redirecionado dentro de $refreshTime segundos.</p>\n";
    echo "  </body>\n";
    echo "</html>";
    exit();
}

$DefaultRedirectMessage = <<<EOD
    <p>Dados inválidos.</p>
    <p>Preencha os campos obrigatórios e volte a tentar.</p>
EOD;

/*
 * Reencaminha o utilizador para a página anterior, apresentando uma
 * mensagem simples antes do redirecionamento automático.
 */
function redirectToLastPage($title, $message = NULL, $refreshTime = 5) {
    $referer = filter_input(INPUT_SERVER, 'HTTP_REFERER', FILTER_SANITIZE_URL, FILTER_NULL_ON_FAILURE);

    if ($referer == NULL || $referer == "") {
        $referer = "index.php";
    }

    echo "<html>\n";
    echo "  <head>\n";
    echo "    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>\n";
    echo "    <meta http-equiv=\"REFRESH\" content=\"$refreshTime;url=$referer\">\n";
    echo "    <title>$title</title>\n";
    echo "  </head>\n";
    echo "  <body>\n";

    if ($message != NULL) {
        echo "    <p>$message</p>\n";
    } else {
        echo $GLOBALS['DefaultRedirectMessage'];
    }

    echo "    <p>Será redirecionado para a página anterior dentro de $refreshTime segundos.</p>\n";
    echo "  </body>\n";
    echo "</html>";
    exit();
}

/*
 * Determina o URL base da aplicação a partir do pedido corrente, de
 * forma a evitar a utilização de endereços fixos no código.
 */
function getAppBaseUrl() {
    $scheme = "http";

    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != "" && $_SERVER['HTTPS'] != "off") {
        $scheme = "https";
    }

    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['SCRIPT_NAME']);

    if ($path == DIRECTORY_SEPARATOR || $path == ".") {
        $path = "";
    }

    $path = str_replace("\\", "/", $path);

    if ($path != "" && substr($path, -1) != "/") {
        $path .= "/";
    }

    return $scheme . "://" . $host . $path;
}

/*
 * Inicia a sessão apenas quando esta ainda não se encontra ativa.
 */
function startSessionIfNeeded() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

/*
 * Valida as credenciais de autenticação. É mantida compatibilidade com
 * passwords antigas em texto simples, procedendo-se à respetiva
 * atualização para hash no primeiro login bem sucedido.
 */
function isValid($userName, $password) {
    $userOk = -1;
    $userIdToUpgrade = -1;
    $passwordToUpgrade = "";

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query =
        "SELECT `idUser`, `password` " .
        "FROM `$dataBaseName`.`users` " .
        "WHERE `username`=? AND `active`=1 LIMIT 1";

    $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

    if ($stmt != false) {
        mysqli_stmt_bind_param($stmt, "s", $userName);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $idUser, $storedPassword);

        if (mysqli_stmt_fetch($stmt)) {
            $isPasswordValid = password_verify($password, $storedPassword);
            $mustUpgradePassword = false;

            if (!$isPasswordValid && $storedPassword === $password) {
                $isPasswordValid = true;
                $mustUpgradePassword = true;
            }

            if ($isPasswordValid) {
                $userOk = $idUser;

                if (!$mustUpgradePassword && password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
                    $mustUpgradePassword = true;
                }

                if ($mustUpgradePassword) {
                    $userIdToUpgrade = $idUser;
                    $passwordToUpgrade = $password;
                }
            }
        }

        mysqli_stmt_close($stmt);
    }

    if ($userIdToUpgrade > 0 && $passwordToUpgrade != "") {
        $newPasswordHash = password_hash($passwordToUpgrade, PASSWORD_DEFAULT);

        if ($newPasswordHash !== false) {
            $updateQuery =
                "UPDATE `$dataBaseName`.`users` " .
                "SET `password`=? " .
                "WHERE `idUser`=? LIMIT 1";

            $updateStmt = mysqli_prepare($GLOBALS['ligacao'], $updateQuery);

            if ($updateStmt != false) {
                mysqli_stmt_bind_param($updateStmt, "si", $newPasswordHash, $userIdToUpgrade);
                mysqli_stmt_execute($updateStmt);
                mysqli_stmt_close($updateStmt);
            }
        }
    }

    dbDisconnect();

    return $userOk;
}

/*
 * Verifica se já existe um utilizador com um determinado valor num dos
 * campos autorizados. A lista de campos permitidos é controlada de
 * forma explícita.
 */
function existUserField($field, $value) {
    $exists = false;
    $allowedFields = array("username", "email", "token");

    if (!in_array($field, $allowedFields, true)) {
        return false;
    }

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query =
        "SELECT 1 " .
        "FROM `$dataBaseName`.`users` " .
        "WHERE `$field`=? LIMIT 1";

    $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

    if ($stmt != false) {
        mysqli_stmt_bind_param($stmt, "s", $value);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $exists = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
    }

    dbDisconnect();

    return $exists;
}

/*
 * Obtém o papel associado a um utilizador.
 */
function getRole($userId) {
    $role = "";

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query =
        "SELECT `role` " .
        "FROM `$dataBaseName`.`users` " .
        "WHERE `idUser`=? LIMIT 1";

    $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

    if ($stmt != false) {
        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $userRole);

        if (mysqli_stmt_fetch($stmt)) {
            $role = $userRole;
        }

        mysqli_stmt_close($stmt);
    }

    dbDisconnect();

    return $role;
}

/*
 * Obtém o endereço de correio eletrónico associado a um utilizador.
 */
function getEmail($idUser) {
    $userEmail = "";

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query =
        "SELECT `email` " .
        "FROM `$dataBaseName`.`users` " .
        "WHERE `idUser`=? LIMIT 1";

    $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

    if ($stmt != false) {
        mysqli_stmt_bind_param($stmt, "i", $idUser);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $email);

        if (mysqli_stmt_fetch($stmt)) {
            $userEmail = $email;
        }

        mysqli_stmt_close($stmt);
    }

    dbDisconnect();

    return $userEmail;
}

/*
 * Devolve o token CSRF da sessão. Este valor confirma que um formulário
 * foi enviado a partir das páginas da aplicação e não de outro site.
 */
function getCsrfToken() {
    startSessionIfNeeded();

    if (!isset($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrfToken'];
}

/*
 * Campo escondido a incluir nos formulários enviados por POST.
 */
function csrfField() {
    return "<input type='hidden' name='csrfToken' value='" . getCsrfToken() . "'>";
}

/*
 * Compara o token recebido com o token guardado em sessão.
 */
function isCsrfTokenValid($token) {
    return is_string($token) && hash_equals(getCsrfToken(), $token);
}

/*
 * Garante que o pedido foi feito por POST e com um token CSRF válido.
 */
function requireValidPost($backPage = "index.php") {
    $token = isset($_POST['csrfToken']) ? $_POST['csrfToken'] : null;

    if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isCsrfTokenValid($token)) {
        redirectToPage($backPage, "Pedido inválido", "O formulário expirou. Volte a tentar.", 2);
    }
}

/*
 * Indica se existe uma sessão autenticada.
 */
function isAuthenticated() {
    startSessionIfNeeded();
    return isset($_SESSION['username']);
}

/*
 * Garante que a página corrente apenas é apresentada a utilizadores
 * autenticados. Caso não exista sessão, o endereço pretendido é
 * guardado para posterior redirecionamento após o login.
 */
function requireAuthenticationForCurrentPage($message = "Precisa de iniciar sessão para aceder a este conteúdo privado.") {
    startSessionIfNeeded();

    if (!isset($_SESSION['username'])) {
        $uri = filter_input(INPUT_SERVER, 'REQUEST_URI', FILTER_SANITIZE_URL, FILTER_NULL_ON_FAILURE);

        if ($uri != NULL && $uri != "") {
            $_SESSION['locationAfterAuth'] = $uri;
        }

        redirectToPage("formLogin.php", "Autenticação necessária", $message, 2);
    }
}

/*
 * Lê o identificador do utilizador armazenado em sessão.
 */
function getAuthenticatedUserId() {
    startSessionIfNeeded();

    if (isset($_SESSION['id'])) {
        return intval($_SESSION['id']);
    }

    return 0;
}

/*
 * Lê o papel do utilizador armazenado em sessão.
 */
function getAuthenticatedUserRole() {
    startSessionIfNeeded();

    if (isset($_SESSION['role'])) {
        return $_SESSION['role'];
    }

    return "";
}

/*
 * Verifica se o utilizador possui um dos papéis indicados.
 */
function userHasRole($roles) {
    if (!is_array($roles)) {
        $roles = array($roles);
    }

    return in_array(getAuthenticatedUserRole(), $roles, true);
}

/*
 * Indica se o utilizador corrente pode gerir conteúdos.
 */
function canCurrentUserManageContents() {
    return userHasRole(array("simpatizante", "administrador"));
}

/*
 * Garante que a página corrente apenas é apresentada a utilizadores com
 * o papel apropriado.
 */
function requireRoleForCurrentPage($roles, $message = "Nao tem permissao para aceder a esta pagina.") {
    requireAuthenticationForCurrentPage();

    if (!userHasRole($roles)) {
        redirectToPage("index.php", "Acesso restrito", $message, 2);
    }
}
function notificarNovoConteudo($tituloSong, $categoriaIds)
{
    if (count($categoriaIds) == 0) {
        return;
    }

    require_once(__DIR__ . "/phpMailer/src/PHPMailer.php");
    require_once(__DIR__ . "/phpMailer/src/Exception.php");
    require_once(__DIR__ . "/phpMailer/src/SMTP.php");

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;

    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query = "SELECT * FROM `$dataBaseName`.`email-accounts` ORDER BY `id` DESC LIMIT 1";

    $resultQuery = mysqli_query($GLOBALS['ligacao'], $query);

    $record = mysqli_fetch_array($resultQuery);

    mysqli_free_result($resultQuery);

    // Sem conta SMTP configurada não há notificações para enviar.
    if (!$record) {
        dbDisconnect();
        return;
    }

    $lista = implode(",", $categoriaIds);

    $query = "SELECT DISTINCT u.`email`, u.`username` " .
        "FROM `$dataBaseName`.`users-subscriptions` s " .
        "JOIN `$dataBaseName`.`users` u ON u.`idUser` = s.`idUser` " .
        "WHERE s.`idCategory` IN ($lista) AND u.`active` = 1";

    $resultDest = mysqli_query($GLOBALS['ligacao'], $query);

    $mail = new PHPMailer\PHPMailer\PHPMailer;

    $mail->isSMTP();
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    $mail->Host = $record['smtpServer'];
    $mail->Port = intval($record['port']);
    $mail->SMTPAuth = true;
    $mail->Username = $record['loginName'];
    $mail->Password = $record['password'];
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($record['email'], $record['displayName']);

    while ($dest = mysqli_fetch_array($resultDest)) {
        $mail->clearAddresses();
        $mail->addAddress($dest['email'], $dest['username']);
        $mail->Subject = "Novo conteudo: $tituloSong";
        $mail->Body = "Ola " . $dest['username'] . ",\n\nFoi adicionado:\n$tituloSong";
        $mail->send();
    }

    mysqli_free_result($resultDest);

    dbDisconnect();
}

?>
