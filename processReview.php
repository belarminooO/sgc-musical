<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    startSessionIfNeeded();
    requireAuthenticationForCurrentPage();

    $flags[] = FILTER_NULL_ON_FAILURE;

    $idSong = filter_input(INPUT_POST, 'idSong', FILTER_SANITIZE_NUMBER_INT, $flags);
    $rating = filter_input(INPUT_POST, 'rating', FILTER_SANITIZE_NUMBER_INT, $flags);
    $text = filter_input(INPUT_POST, 'text', FILTER_UNSAFE_RAW, $flags);
    $idUser = getAuthenticatedUserId();

    dbConnect(ConfigFile);
    $dataBaseName = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $dataBaseName);

    $query = "INSERT INTO `$dataBaseName`.`reviews` (`idUser`, `idSong`, `rating`, `text`) 
    VALUES ($idUser, $idSong, $rating, '$text')";
    mysqli_query($GLOBALS['ligacao'], $query);

    dbDisconnect();

    header("Location: songDetails.php?id=$idSong");
    exit();
?>