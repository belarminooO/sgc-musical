<?php
/*
 * Ficheiro de apoio à ligação MySQL
 */

define(
    "ConfigFile",
    $_SERVER["CONTEXT_DOCUMENT_ROOT"] . DIRECTORY_SEPARATOR .
    "Config" . DIRECTORY_SEPARATOR .
    ".htconfig.xml"
);

$ligacao;
$configDataBase;

function loadConfigurationDataBase($configFile) {
    global $configDataBase;

    // A configuração é lida apenas uma vez e reutilizada nos pedidos seguintes.
    if ($configDataBase == NULL) {
        $aux = simplexml_load_file($configFile)
                or die("Can't read data base configuration file ($configFile).");

        $configDataBase = $aux->DataBase[0];
    }
}

function dbConnect($configFile, $setCharSet = true) {
    global $configDataBase;
    global $ligacao;

    loadConfigurationDataBase($configFile);

    $host = strval($configDataBase->host);
    $port = intval($configDataBase->port);
    $username = strval($configDataBase->username);
    $password = strval($configDataBase->password);

    $hostFQN = "$host:$port";

    // É estabelecida a ligação ao servidor MySQL.
    $ligacao = mysqli_connect($hostFQN, $username, $password)
            or die("Could not connect to data base server ($hostFQN)");

    // O conjunto de caracteres UTF-8 é aplicado para preservar acentuação.
    if ($setCharSet == true) {
        mysqli_set_charset($ligacao, 'utf8');
    }
}

function dbDisconnect() {
    global $ligacao;

    // A ligação é encerrada no final do pedido.
    mysqli_close($ligacao);
}

function dbGetLastError() {
    global $ligacao;
    
    $errorMsg = mysqli_error($ligacao);
    $errorCode = mysqli_errno($ligacao);

    return "[$errorCode] $errorMsg";
}
?>
