<?php

require_once( "db.php" );

function getBrowser() {
    $userBrowser = '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'];

    if (preg_match('/Trident/i', $userAgent)) {
        $userBrowser = "Internet Explorer";
    } elseif (preg_match('/MSIE/i', $userAgent)) {
        $userBrowser = "Internet Explorer";
    } elseif (preg_match('/Firefox/i', $userAgent)) {
        $userBrowser = "Mozilla Firefox";
    } elseif (preg_match('/Safari/i', $userAgent)) {
        $userBrowser = "Apple Safari";
    } elseif (preg_match('/Chrome/i', $userAgent)) {
        $userBrowser = "Google Chrome";
    } elseif (preg_match('/Opera/i', $userAgent)) {
        $userBrowser = "Opera";
    }

    if (preg_match('/Mobile/i', $userAgent)) {
        $userBrowser = "Mobile Device";
    }
    return $userBrowser;
}

function redirectToPage($url, $title, $message, $refreshTime = 5) {
    echo "<html>\n";
    echo "  <head>\n";
    echo "    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>\n";
    echo "    <meta http-equiv=\"REFRESH\" content=\"$refreshTime;url=$url\">\n";
    echo "    <title>$title</title>\n";
    echo "  </head>\n";
    echo "  <body>\n";
    echo "    <p>$message</p>";
    echo "    <p>You will be redirect in $refreshTime seconds.</p>";
    echo "  </body>\n";
    echo "</html>";
    die();
}

$DefaultRedirectMessage = <<<EOD
    <p>Invalid data!</p>
    <p>Please fill all the requiered fields (marked with *).</p>
EOD;

function redirectToLastPage($title, $message = NULL, $refreshTime = 5) {
    $referer = filter_input( INPUT_SERVER, 'HTTP_REFERER', FILTER_SANITIZE_URL, FILTER_NULL_ON_FAILURE);

    echo "<html>\n";
    echo "  <head>\n";
    echo "    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>\n";
    echo "    <meta http-equiv=\"REFRESH\" content=\"$refreshTime;url=$referer\">\n";
    echo "    <title>$title</title>\n";
    echo "  </head>\n";
    echo "  <body>\n";
    if ( $message != NULL ) {
        echo $message;
    }
    else {
        echo $GLOBALS['DefaultRedirectMessage'];
    }
    echo "    <p>You will be redirect to the last page in $refreshTime seconds.\n";
    echo "  </body>\n";
    echo "</html>";
    die();
}

function webAppName() {
    $uri = explode("/", $_SERVER['REQUEST_URI']);
    $n = count($uri);
    $webApp = "";
    for ($idx = 0; $idx < $n - 1; $idx++) {
        $webApp .= ($uri[$idx] . "/" );
    }
    return $webApp;
}

function isValid($userName, $password) {
    $userOk = -1;

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query =
        "SELECT * FROM `$dataBaseName`.`users` " .
        "WHERE `username`='$userName' AND `password`='$password' AND `active`='1'";
    $result = mysqli_query($GLOBALS['ligacao'], $query);

    if ( $result != false ) {
        $userData = mysqli_fetch_array($result);
        if ( $userData != false ) {
            $userOk = $userData['idUser'];
        }
    }
    mysqli_free_result($result);

    dbDisconnect();

    return $userOk;
}

function existUserField($field, $value) {
    $exists = false;

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query = "SELECT * FROM `$dataBaseName`.`users` WHERE `$field`='$value'";
    $result = mysqli_query($GLOBALS['ligacao'], $query);

    if ( $result != false && mysqli_num_rows($result) > 0 ) {
        $exists = true;
    }

    mysqli_free_result($result);
    dbDisconnect();

    return $exists;
}

function getRole($userId) {
    $role = "";

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query = "SELECT `role` FROM `$dataBaseName`.`users` WHERE `idUser`='$userId'";
    $result = mysqli_query($GLOBALS['ligacao'], $query);

    if ( $result != false ) {
        $userData = mysqli_fetch_array($result);
        if ( $userData != false ) {
            $role = $userData['role'];
        }
    }

    mysqli_free_result($result);
    dbDisconnect();

    return $role;
}

function getEmail($idUser) {
    $userEmail = "";

    dbConnect(ConfigFile);

    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query = "SELECT `email` FROM `$dataBaseName`.`users` WHERE `idUser`='$idUser'";
    $result = mysqli_query($GLOBALS['ligacao'], $query);

    if ( $result != false ) {
        $userData = mysqli_fetch_array($result);
        $userEmail = $userData['email'];
    }
    mysqli_free_result($result);

    dbDisconnect();

    return $userEmail;
}

function isAuthenticated() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    return isset($_SESSION['username']);
}

function requireAuthenticationForCurrentPage($message = "Precisa de iniciar sessão para aceder a este conteúdo privado.") {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION['username'])) {
        $uri = filter_input(INPUT_SERVER, 'REQUEST_URI', FILTER_SANITIZE_URL, FILTER_NULL_ON_FAILURE);

        if ($uri != NULL) {
            $_SESSION['locationAfterAuth'] = $uri;
        }

        redirectToPage("formLogin.php", "Autenticação necessária", $message, 2);
    }
}

?>
