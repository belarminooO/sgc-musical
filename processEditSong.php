<?php
require_once("Lib/lib.php");
require_once("Lib/db.php");
require_once("vars.php");

startSessionIfNeeded();
requireRoleForCurrentPage(
    array("simpatizante", "administrador"),
    "Apenas simpatizantes e administradores podem editar conteúdos."
);
requireValidPost("myContents.php");

function getOrCreateNamedEntityId($db, $tableName, $idField, $nameField, $value)
{
    $query = "SELECT `$idField` FROM `$db`.`$tableName` WHERE `$nameField`=? LIMIT 1";
    $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);
    if ($stmt == false)
        return 0;
    mysqli_stmt_bind_param($stmt, "s", $value);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $existingId);
    if (mysqli_stmt_fetch($stmt)) {
        mysqli_stmt_close($stmt);
        return intval($existingId);
    }
    mysqli_stmt_close($stmt);
    $insertQuery = "INSERT INTO `$db`.`$tableName` (`$nameField`) VALUES (?)";
    $insertStmt = mysqli_prepare($GLOBALS['ligacao'], $insertQuery);
    if ($insertStmt == false)
        return 0;
    mysqli_stmt_bind_param($insertStmt, "s", $value);
    if (!mysqli_stmt_execute($insertStmt)) {
        mysqli_stmt_close($insertStmt);
        return 0;
    }
    $insertedId = intval(mysqli_insert_id($GLOBALS['ligacao']));
    mysqli_stmt_close($insertStmt);
    return $insertedId;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    redirectToPage("myContents.php", "Método inválido", "O formulário tem de ser enviado por POST.", 3);
}

$idSong = filter_input(INPUT_POST, 'idSong', FILTER_VALIDATE_INT);
$title = trim((string) filter_input(INPUT_POST, 'title', FILTER_UNSAFE_RAW));
$artist = trim((string) filter_input(INPUT_POST, 'artist', FILTER_UNSAFE_RAW));
$genre = trim((string) filter_input(INPUT_POST, 'genre', FILTER_UNSAFE_RAW));
$album = trim((string) filter_input(INPUT_POST, 'album', FILTER_UNSAFE_RAW));
$year = trim((string) filter_input(INPUT_POST, 'year', FILTER_UNSAFE_RAW));
$description = trim((string) filter_input(INPUT_POST, 'description', FILTER_UNSAFE_RAW));
$visibility = trim((string) filter_input(INPUT_POST, 'visibility', FILTER_UNSAFE_RAW));
$maxYear = intval(date('Y')) + 1;

if (!$idSong || $title == "" || $artist == "" || $genre == "") {
    redirectToPage("myContents.php", "Campos em falta", "Título, artista e género são obrigatórios.", 3);
}

if (
    !preg_match($regex_song_text_pattern, $title) ||
    !preg_match($regex_song_text_pattern, $artist) ||
    !preg_match($regex_genre_pattern, $genre)
) {
    redirectToPage("myContents.php", "Dados invalidos", "Titulo, artista ou genero nao respeitam as regras do formulario.", 3);
}

if (strlen($title) > $maxlength_song_text || strlen($artist) > $maxlength_song_text || strlen($genre) > $maxlength_genre) {
    redirectToPage("myContents.php", "Dados invalidos", "Titulo, artista ou genero ultrapassam o tamanho permitido.", 3);
}

if ($album != "" && (!preg_match($regex_song_text_pattern, $album) || strlen($album) > $maxlength_song_text)) {
    redirectToPage("myContents.php", "Album invalido", "O album nao respeita as regras do formulario.", 3);
}

if ($description != "" && strlen($description) > 5000) {
    redirectToPage("myContents.php", "Descricao invalida", "A descricao e demasiado longa.", 3);
}

if (!in_array($visibility, array("public", "private"), true)) {
    redirectToPage("myContents.php", "Visibilidade invalida", "A visibilidade indicada nao e suportada.", 3);
}

if ($year != "" && (!ctype_digit($year) || intval($year) < 1900 || intval($year) > $maxYear)) {
    redirectToPage("myContents.php", "Ano invalido", "O ano deve estar entre 1900 e " . $maxYear . ".", 3);
}

$currentUserId = getAuthenticatedUserId();

dbConnect(ConfigFile);
$db = $GLOBALS['configDataBase']->db;
mysqli_select_db($GLOBALS['ligacao'], $db);

$checkQuery = "SELECT idSong FROM `$db`.`songs` WHERE idSong=? AND idUser=? LIMIT 1";
$checkStmt = mysqli_prepare($GLOBALS['ligacao'], $checkQuery);
mysqli_stmt_bind_param($checkStmt, "ii", $idSong, $currentUserId);
mysqli_stmt_execute($checkStmt);
mysqli_stmt_store_result($checkStmt);
if (mysqli_stmt_num_rows($checkStmt) == 0) {
    mysqli_stmt_close($checkStmt);
    dbDisconnect();
    redirectToPage("myContents.php", "Acesso negado", "Não tem permissão para editar esta música.", 3);
}
mysqli_stmt_close($checkStmt);

mysqli_begin_transaction($GLOBALS['ligacao']);

$artistId = getOrCreateNamedEntityId($db, "artists", "idArtist", "name", $artist);
$genreId = getOrCreateNamedEntityId($db, "genres", "idGenre", "name", $genre);

$updateQuery = "UPDATE `$db`.`songs` SET title=?, idArtist=?, idGenre=?, album=?, year=?, description=?, visibility=? WHERE idSong=?";
$stmt = mysqli_prepare($GLOBALS['ligacao'], $updateQuery);

$albumValue = $album != "" ? $album : NULL;
$yearValue = $year != "" ? $year : NULL;
$descriptionValue = $description != "" ? $description : NULL;

mysqli_stmt_bind_param($stmt, "siisissi", $title, $artistId, $genreId, $albumValue, $yearValue, $descriptionValue, $visibility, $idSong);

if (mysqli_stmt_execute($stmt)) {
    mysqli_commit($GLOBALS['ligacao']);
    $msg = "A música foi atualizada com sucesso.";
} else {
    mysqli_rollback($GLOBALS['ligacao']);
    $msg = "Ocorreu um erro ao atualizar a música.";
}

mysqli_stmt_close($stmt);
dbDisconnect();

redirectToPage("myContents.php?status=uploaded", "Edição concluída", $msg, 2);
?>