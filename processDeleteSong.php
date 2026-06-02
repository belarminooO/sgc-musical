<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    function redirectToContentsPage($status, $title, $message, $refreshTime = 2) {
        redirectToPage("myContents.php?status=" . urlencode($status), $title, $message, $refreshTime);
    }

    startSessionIfNeeded();

    // A operação é reservada aos perfis com permissões de gestão.
    requireRoleForCurrentPage(
        array("simpatizante", "administrador"),
        "Apenas simpatizantes e administradores podem remover conteúdos."
    );

    $flags[] = FILTER_NULL_ON_FAILURE;
    $method = filter_input(INPUT_SERVER, 'REQUEST_METHOD', FILTER_UNSAFE_RAW, $flags);

    if ($method != 'POST') {
        redirectToContentsPage("invalid_request", "Método inválido", "A remoção de conteúdos tem de ser feita por POST.");
    }

    $songId = filter_input(INPUT_POST, 'idSong', FILTER_VALIDATE_INT);

    if ($songId === false || $songId === NULL || $songId <= 0) {
        redirectToContentsPage("invalid_song", "Conteúdo inválido", "O conteúdo pedido para remoção não existe.");
    }

    $currentUserId = getAuthenticatedUserId();
    $currentUserRole = getAuthenticatedUserRole();

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);

    // É lido o registo da música, obtendo-se o proprietário e os
    // ficheiros associados ao conteúdo.
    $query =
        "SELECT `idSong`, `idUser`, `cover`, `audio` " .
        "FROM `$db`.`songs` " .
        "WHERE `idSong`=? LIMIT 1";

    $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

    if ($stmt == false) {
        dbDisconnect();
        redirectToContentsPage("delete_error", "Erro interno", "Não foi possível preparar a consulta do conteúdo.");
    }

    mysqli_stmt_bind_param($stmt, "i", $songId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $storedSongId, $storedUserId, $storedCover, $storedAudio);

    $song = false;

    if (mysqli_stmt_fetch($stmt)) {
        $song = array(
            "idSong" => $storedSongId,
            "idUser" => $storedUserId,
            "cover" => $storedCover,
            "audio" => $storedAudio
        );
    }

    mysqli_stmt_close($stmt);

    if ($song == false) {
        dbDisconnect();
        redirectToContentsPage("not_found", "Conteúdo inexistente", "Não foi encontrado o conteúdo pedido para remoção.");
    }

    if ($currentUserRole != "administrador" && intval($song["idUser"]) != $currentUserId) {
        dbDisconnect();
        redirectToContentsPage("forbidden", "Acesso restrito", "Só pode remover conteúdos enviados por si.");
    }

    mysqli_begin_transaction($GLOBALS['ligacao']);

    // São removidos, em primeiro lugar, os dados dependentes e, de
    // seguida, o conteúdo principal.
    $ok = true;
    $errorMessage = "";

    $deleteReviews = mysqli_prepare($GLOBALS['ligacao'], "DELETE FROM `$db`.`reviews` WHERE `idSong`=?");

    if ($deleteReviews != false) {
        mysqli_stmt_bind_param($deleteReviews, "i", $songId);
        mysqli_stmt_execute($deleteReviews);
        mysqli_stmt_close($deleteReviews);
    }

    $deleteSong = mysqli_prepare($GLOBALS['ligacao'], "DELETE FROM `$db`.`songs` WHERE `idSong`=? LIMIT 1");

    if ($deleteSong == false) {
        $ok = false;
        $errorMessage = "Não foi possível preparar a remoção do conteúdo.";
    } else {
        mysqli_stmt_bind_param($deleteSong, "i", $songId);

        if (!mysqli_stmt_execute($deleteSong)) {
            $ok = false;
            $errorMessage = "Não foi possível remover o conteúdo selecionado.";
        }

        mysqli_stmt_close($deleteSong);
    }

    if ($ok == false) {
        mysqli_rollback($GLOBALS['ligacao']);
        dbDisconnect();
        redirectToContentsPage("delete_error", "Erro ao remover", $errorMessage);
    }

    mysqli_commit($GLOBALS['ligacao']);
    dbDisconnect();

    // Após a remoção na base de dados, são igualmente apagados os
    // ficheiros locais associados ao conteúdo.
    foreach (array($song["cover"], $song["audio"]) as $storedPath) {
        if (!is_string($storedPath) || strpos($storedPath, "uploads/") !== 0) {
            continue;
        }

        $absolutePath = __DIR__ . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, $storedPath);

        if (file_exists($absolutePath)) {
            unlink($absolutePath);
        }
    }

    redirectToContentsPage("deleted", "Conteúdo removido", "O conteúdo foi removido com sucesso.");
?>
