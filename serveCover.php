<?php
require_once("Lib/lib.php");
require_once("Lib/db.php");

function sendCoverError($statusCode, $message)
{
    http_response_code($statusCode);
    header("Content-Type: text/plain; charset=utf-8");
    echo $message;
    exit();
}

function getCoverMimeType($absolutePath)
{
    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

    if ($fileInfo === false) {
        return "application/octet-stream";
    }

    $mimeType = finfo_file($fileInfo, $absolutePath);
    finfo_close($fileInfo);

    if (!is_string($mimeType) || $mimeType === "") {
        return "application/octet-stream";
    }

    return $mimeType;
}

startSessionIfNeeded();

// O serving da capa é reservado a pedidos GET porque o recurso é apenas lido.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendCoverError(405, "Metodo nao permitido.");
}

$songId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($songId === false || $songId === null || $songId <= 0) {
    sendCoverError(400, "Musica invalida.");
}

dbConnect(ConfigFile);
$db = $GLOBALS['configDataBase']->db;
mysqli_select_db($GLOBALS['ligacao'], $db);

// A base de dados fornece o caminho relativo da capa e a visibilidade da
// música, que será reaplicada antes de ler o ficheiro do disco.
$query =
    "SELECT `cover`, `visibility` " .
    "FROM `$db`.`songs` " .
    "WHERE `idSong`=? LIMIT 1";

$stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

if ($stmt === false) {
    dbDisconnect();
    sendCoverError(500, "Nao foi possivel preparar a consulta da capa.");
}

mysqli_stmt_bind_param($stmt, "i", $songId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $storedCoverPath, $visibility);

$song = false;

if (mysqli_stmt_fetch($stmt)) {
    $song = array(
        "cover" => $storedCoverPath,
        "visibility" => $visibility
    );
}

mysqli_stmt_close($stmt);
dbDisconnect();

if ($song === false || !is_string($song["cover"]) || $song["cover"] === "") {
    sendCoverError(404, "Capa nao encontrada.");
}

// A capa de uma música privada não é servida a convidados, mesmo que o URL
// do recurso seja conhecido diretamente.
if ($song["visibility"] === "private" && !isAuthenticated()) {
    sendCoverError(403, "Nao tem permissao para aceder a esta capa.");
}

$coverRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "covers");

if ($coverRoot === false) {
    sendCoverError(500, "A pasta de capas nao esta disponivel.");
}

$relativeCoverPath = str_replace("/", DIRECTORY_SEPARATOR, $song["cover"]);
$absolutePath = realpath(__DIR__ . DIRECTORY_SEPARATOR . $relativeCoverPath);

// A resolução com realpath impede que caminhos inesperados saiam da pasta
// autorizada de capas.
if ($absolutePath === false || strpos($absolutePath, $coverRoot . DIRECTORY_SEPARATOR) !== 0) {
    sendCoverError(404, "Capa nao encontrada.");
}

if (!is_file($absolutePath) || !is_readable($absolutePath)) {
    sendCoverError(404, "Capa nao encontrada.");
}

$mimeType = getCoverMimeType($absolutePath);
$fileSize = filesize($absolutePath);

if ($fileSize === false) {
    sendCoverError(500, "Nao foi possivel ler a capa.");
}

header("Content-Type: " . $mimeType);
header("Content-Length: " . $fileSize);
header("Content-Disposition: inline; filename=\"" . basename($absolutePath) . "\"");
header("Cache-Control: private, max-age=0, must-revalidate");
header("X-Content-Type-Options: nosniff");

// A resposta final devolve a capa já com o MIME real calculado a partir do
// ficheiro persistido no servidor.
readfile($absolutePath);
exit();
?>
