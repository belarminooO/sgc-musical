<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");
    require_once("vars.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(array("administrador"), "Apenas administradores.");
    requireValidPost("adminDatabase.php");

    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        redirectToPage("adminDatabase.php", "Metodo invalido", "A configuracao da base de dados tem de ser enviada por POST.", 2);
    }

    $host = trim((string) filter_input(INPUT_POST, 'host', FILTER_UNSAFE_RAW));

    $port = filter_input(
        INPUT_POST,
        'port',
        FILTER_VALIDATE_INT,
        array("options" => array("min_range" => $min_port, "max_range" => $max_port))
    );

    $db = trim((string) filter_input(INPUT_POST, 'db', FILTER_UNSAFE_RAW));

    $username = trim((string) filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW));

    $password = trim((string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW));

    if (
        $host == "" || !preg_match($regex_config_text_pattern, $host) ||
        $db == "" || !preg_match($regex_config_text_pattern, $db) ||
        $username == "" || !preg_match($regex_config_text_pattern, $username)
    ) {
        redirectToPage("adminDatabase.php", "Dados invalidos", "Host, base de dados ou utilizador nao respeitam as regras do formulario.", 2);
    }

    if ($port === false || $port === NULL) {
        redirectToPage("adminDatabase.php", "Porto invalido", "O porto deve estar entre $min_port e $max_port.", 2);
    }

	    if ($password == "" || strlen($password) > $maxlength_config_password) {
	        redirectToPage("adminDatabase.php", "Password invalida", "A password da base de dados e obrigatoria e deve respeitar o tamanho maximo.", 2);
	    }

	    // O mesmo ficheiro XML consumido por Lib/db.php é regravado com os
	    // novos valores administrativos introduzidos no formulário.
	    $config = simplexml_load_file(ConfigFile);

    $config->DataBase[0]->host = $host;
    $config->DataBase[0]->port = $port;
    $config->DataBase[0]->db = $db;
    $config->DataBase[0]->username = $username;
    $config->DataBase[0]->password = $password;

    file_put_contents(ConfigFile, $config->asXML());

    header("Location: adminDatabase.php");
    exit();
?>
