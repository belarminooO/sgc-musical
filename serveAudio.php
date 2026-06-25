<?php
require_once("Lib/lib.php");
require_once("Lib/db.php");

function sendAudioError($statusCode, $message)
{
    http_response_code($statusCode);
    header("Content-Type: text/plain; charset=utf-8");
    echo $message;
    exit();
}

function getAudioMimeType($absolutePath)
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

function streamAudioFile($absolutePath)
{
    $fileSize = filesize($absolutePath);

    if ($fileSize === false) {
        sendAudioError(500, "Nao foi possivel ler o ficheiro de audio.");
    }

    $mimeType = getAudioMimeType($absolutePath);
    $start = 0;
    $end = $fileSize - 1;

    header("Content-Type: " . $mimeType);
    header("Accept-Ranges: bytes");
    header("Content-Disposition: inline; filename=\"" . basename($absolutePath) . "\"");
    header("X-Content-Type-Options: nosniff");
    header("Cache-Control: private, max-age=0, must-revalidate");

    $rangeHeader = isset($_SERVER['HTTP_RANGE']) ? trim((string) $_SERVER['HTTP_RANGE']) : "";

    if ($rangeHeader !== "" && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $matches)) {
        if ($matches[1] === "" && $matches[2] === "") {
            sendAudioError(416, "Pedido de range invalido.");
        }

        if ($matches[1] === "") {
            $suffixLength = intval($matches[2]);

            if ($suffixLength <= 0) {
                sendAudioError(416, "Pedido de range invalido.");
            }

            $start = max(0, $fileSize - $suffixLength);
        } else {
            $start = intval($matches[1]);
        }

        if ($matches[2] !== "") {
            $end = intval($matches[2]);
        }

        if ($start > $end || $start >= $fileSize) {
            header("Content-Range: bytes */" . $fileSize);
            sendAudioError(416, "Pedido de range fora dos limites.");
        }

        $end = min($end, $fileSize - 1);
        $contentLength = $end - $start + 1;

        http_response_code(206);
        header("Content-Length: " . $contentLength);
        header("Content-Range: bytes " . $start . "-" . $end . "/" . $fileSize);
    } else {
        header("Content-Length: " . $fileSize);
    }

    $handle = fopen($absolutePath, "rb");

    if ($handle === false) {
        sendAudioError(500, "Nao foi possivel abrir o ficheiro de audio.");
    }

    if ($start > 0) {
        fseek($handle, $start);
    }

    $bytesRemaining = $end - $start + 1;
    $chunkSize = 8192;

    while (!feof($handle) && $bytesRemaining > 0) {
        $readLength = min($chunkSize, $bytesRemaining);
        $buffer = fread($handle, $readLength);

        if ($buffer === false) {
            break;
        }

        echo $buffer;
        flush();
        $bytesRemaining -= strlen($buffer);
    }

    fclose($handle);
    exit();
}

startSessionIfNeeded();

// Tal como nas capas, o áudio é exposto como recurso apenas de leitura.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendAudioError(405, "Metodo nao permitido.");
}

$songId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($songId === false || $songId === null || $songId <= 0) {
    sendAudioError(400, "Musica invalida.");
}

dbConnect(ConfigFile);
$db = $GLOBALS['configDataBase']->db;
mysqli_select_db($GLOBALS['ligacao'], $db);

// A tabela songs indica que ficheiro de áudio pertence à música e se essa
// música é pública ou privada.
$query =
    "SELECT `audio`, `visibility` " .
    "FROM `$db`.`songs` " .
    "WHERE `idSong`=? LIMIT 1";

$stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

if ($stmt === false) {
    dbDisconnect();
    sendAudioError(500, "Nao foi possivel preparar a consulta do audio.");
}

mysqli_stmt_bind_param($stmt, "i", $songId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $storedAudioPath, $visibility);

$song = false;

if (mysqli_stmt_fetch($stmt)) {
    $song = array(
        "audio" => $storedAudioPath,
        "visibility" => $visibility
    );
}

mysqli_stmt_close($stmt);
dbDisconnect();

if ($song === false || !is_string($song["audio"]) || $song["audio"] === "") {
    sendAudioError(404, "Audio nao encontrado.");
}

// A regra de privacidade é verificada novamente no momento de servir o
// ficheiro, não apenas quando a página HTML foi construída.
if ($song["visibility"] === "private" && !isAuthenticated()) {
    sendAudioError(403, "Nao tem permissao para aceder a este audio.");
}

$audioRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "audio");

if ($audioRoot === false) {
    sendAudioError(500, "A pasta de audio nao esta disponivel.");
}

$relativeAudioPath = str_replace("/", DIRECTORY_SEPARATOR, $song["audio"]);
$absolutePath = realpath(__DIR__ . DIRECTORY_SEPARATOR . $relativeAudioPath);

// O caminho resolvido tem de permanecer dentro da pasta de áudio para evitar
// acessos a ficheiros externos ao diretório de uploads.
if ($absolutePath === false || strpos($absolutePath, $audioRoot . DIRECTORY_SEPARATOR) !== 0) {
    sendAudioError(404, "Audio nao encontrado.");
}

if (!is_file($absolutePath) || !is_readable($absolutePath)) {
    sendAudioError(404, "Audio nao encontrado.");
}

// O envio do áudio suporta pedidos parciais para que o player HTML5 possa
// avançar no ficheiro sem descarregar o conteúdo inteiro.
streamAudioFile($absolutePath);
?>
