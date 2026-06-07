<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");
    require_once("vars.php");

    startSessionIfNeeded();
    requireAuthenticationForCurrentPage();

    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        redirectToPage("index.php", "Metodo invalido", "A avaliacao tem de ser enviada por POST.", 2);
    }

    $idSong = filter_input(INPUT_POST, 'idSong', FILTER_VALIDATE_INT);
    $rating = filter_input(
        INPUT_POST,
        'rating',
        FILTER_VALIDATE_INT,
        array("options" => array("min_range" => 1, "max_range" => 5))
    );
    $text = trim((string) filter_input(INPUT_POST, 'text', FILTER_UNSAFE_RAW));
    $idUser = getAuthenticatedUserId();

    if ($idSong === false || $idSong === NULL || $idSong <= 0) {
        redirectToPage("index.php", "Musica invalida", "A musica avaliada nao existe.", 2);
    }

    if ($rating === false || $rating === NULL) {
        redirectToPage("songDetails.php?id=" . intval($idSong), "Rating invalido", "Escolha uma avaliacao entre 1 e 5.", 2);
    }

    if ($text == "" || strlen($text) < $minlength_review_text || strlen($text) > $maxlength_review_text) {
        redirectToPage("songDetails.php?id=" . intval($idSong), "Comentario invalido", $title_review_text, 2);
    }

    dbConnect(ConfigFile);
    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $idSong = intval($idSong);
    $rating = intval($rating);
    $idUser = intval($idUser);
    $text = mysqli_real_escape_string($GLOBALS['ligacao'], $text);

    $query = "SELECT `idSong` FROM `$dataBaseName`.`songs` WHERE `idSong`=$idSong LIMIT 1";
    $resultSong = mysqli_query($GLOBALS['ligacao'], $query);

    if ($resultSong == false || mysqli_num_rows($resultSong) == 0) {
        if ($resultSong != false) {
            mysqli_free_result($resultSong);
        }

        dbDisconnect();
        redirectToPage("index.php", "Musica invalida", "A musica avaliada nao existe.", 2);
    }

    mysqli_free_result($resultSong);

    $query = "INSERT INTO `$dataBaseName`.`reviews` (`idUser`, `idSong`, `rating`, `text`) " .
             "VALUES ($idUser, $idSong, $rating, '$text')";
    mysqli_query($GLOBALS['ligacao'], $query);

    dbDisconnect();

    header("Location: songDetails.php?id=" . intval($idSong));
    exit();
?>
