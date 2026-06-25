<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");
    require_once("vars.php");

    startSessionIfNeeded();

    // A operação é reservada aos perfis com permissões de publicação.
    requireRoleForCurrentPage(
        array("simpatizante", "administrador"),
        "Apenas simpatizantes e administradores podem adicionar novos conteúdos."
    );

    function redirectToUploadForm($title, $message, $refreshTime = 3) {
        redirectToPage("formUploadSong.php", $title, $message, $refreshTime);
    }

    function redirectToContentsPage($status, $title, $message, $refreshTime = 2) {
        redirectToPage("myContents.php?status=" . urlencode($status), $title, $message, $refreshTime);
    }

    /*
    *Divide texto delimitado e remove duplicados
    *
     * Recebe uma cadeia de texto com valores separados por vírgulas,
     * ponto e vírgula ou mudanças de linha, devolvendo uma lista simples
     * sem duplicados.
     */
    function parseDelimitedValues($rawValue) {
        $items = preg_split('/[\r\n,;]+/', $rawValue);
        $values = array();
        $valuesLower = array();

        foreach ($items as $item) {
            $item = trim((string) $item);

            if ($item == "") {
                continue;
            }

            $itemLower = strtolower($item);

            if (in_array($itemLower, $valuesLower)) {
                continue;
            }

            $values[] = $item;
            $valuesLower[] = $itemLower;
        }

        return $values;
    }

    //Cria a pasta de uploads, se ainda não existir
    function ensureUploadDirectory($absoluteDirectory) {
        if (!is_dir($absoluteDirectory)) {
            return mkdir($absoluteDirectory, 0755, true);
        }

        return is_writable($absoluteDirectory);
    }


    //Traduz códigos de erro nativos do PHP para mensagens legíveis.
    function getUploadErrorMessage($errorCode) {
        $messages = array(
            UPLOAD_ERR_INI_SIZE => "O ficheiro excede o limite permitido pelo servidor.",
            UPLOAD_ERR_FORM_SIZE => "O ficheiro excede o limite definido no formulário.",
            UPLOAD_ERR_PARTIAL => "O ficheiro foi enviado apenas parcialmente.",
            UPLOAD_ERR_NO_FILE => "Nenhum ficheiro foi enviado.",
            UPLOAD_ERR_NO_TMP_DIR => "A pasta temporária de upload não está disponível.",
            UPLOAD_ERR_CANT_WRITE => "Não foi possível escrever o ficheiro no disco.",
            UPLOAD_ERR_EXTENSION => "O upload foi interrompido por uma extensão do PHP."
        );

        if (isset($messages[$errorCode])) {
            return $messages[$errorCode];
        }

        return "Ocorreu um erro inesperado no upload.";
    }

    /*
     * Valida MIME type, gera nome único e moveo ficheiro
     *
     * Guarda um ficheiro enviado e devolve os respetivos caminhos absoluto
     * e relativo. Quando o ficheiro é opcional e não foi submetido,
     * devolve um resultado válido sem caminho associado.
     */
    function saveUploadedFile($fileData, $absoluteDirectory, $relativeDirectory, $allowedMimeTypes, $filePrefix, $required) {
        $result = array(
            "ok" => false,
            "message" => "",
            "absolutePath" => NULL,
            "relativePath" => NULL
        );

        if (!isset($fileData['error']) || $fileData['error'] == UPLOAD_ERR_NO_FILE) {
            if ($required) {
                $result["message"] = "O ficheiro de " . $filePrefix . " é obrigatório.";
                return $result;
            }

            $result["ok"] = true;
            return $result;
        }

        if ($fileData['error'] != UPLOAD_ERR_OK) {
            $result["message"] = getUploadErrorMessage($fileData['error']);
            return $result;
        }

        if (!is_uploaded_file($fileData['tmp_name'])) {
            $result["message"] = "O upload recebido para " . $filePrefix . " é inválido.";
            return $result;
        }

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($fileInfo, $fileData['tmp_name']);
        finfo_close($fileInfo);

        if (!isset($allowedMimeTypes[$mimeType])) {
            $result["message"] = "O ficheiro enviado para " . $filePrefix . " não tem um formato suportado.";
            return $result;
        }

        $extension = $allowedMimeTypes[$mimeType];
        $fileName = $filePrefix . "-" . date("YmdHis") . "-" . md5(uniqid((string) rand(), true)) . "." . $extension;

        $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $fileName;
        $relativePath = $relativeDirectory . "/" . $fileName;

        if (!move_uploaded_file($fileData['tmp_name'], $absolutePath)) {
            $result["message"] = "Não foi possível guardar o ficheiro de " . $filePrefix . " no servidor.";
            return $result;
        }

        $result["ok"] = true;
        $result["absolutePath"] = $absolutePath;
        $result["relativePath"] = $relativePath;

        return $result;
    }

    //Verifica se a categoria enviada já existe.
    function getExistingCategoryId($db, $categoryId) {
        $query = "SELECT `idCategory` FROM `$db`.`categories` WHERE `idCategory`=? LIMIT 1";
        $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);
        $resultId = 0;

        if ($stmt != false) {
            mysqli_stmt_bind_param($stmt, "i", $categoryId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $storedCategoryId);

            if (mysqli_stmt_fetch($stmt)) {
                $resultId = intval($storedCategoryId);
            }

            mysqli_stmt_close($stmt);
        }

        return $resultId;
    }

    // Procura ou cria artistas e géneros.
    function getOrCreateNamedEntityId($db, $tableName, $idField, $nameField, $value) {
        $query = "SELECT `$idField` FROM `$db`.`$tableName` WHERE `$nameField`=? LIMIT 1";
        $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

        if ($stmt == false) {
            return 0;
        }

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

        if ($insertStmt == false) {
            return 0;
        }

        mysqli_stmt_bind_param($insertStmt, "s", $value);

        if (!mysqli_stmt_execute($insertStmt)) {
            mysqli_stmt_close($insertStmt);
            return 0;
        }

        $insertedId = intval(mysqli_insert_id($GLOBALS['ligacao']));
        mysqli_stmt_close($insertStmt);

        return $insertedId;
    }

    // Procura ou cria categorias secundárias
    function getOrCreateSecondaryCategoryId($db, $categoryName, $userId) {
        $query = "SELECT `idCategory` FROM `$db`.`categories` WHERE `nameCategory`=? LIMIT 1";
        $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

        if ($stmt == false) {
            return 0;
        }

        mysqli_stmt_bind_param($stmt, "s", $categoryName);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $existingId);

        if (mysqli_stmt_fetch($stmt)) {
            mysqli_stmt_close($stmt);
            return intval($existingId);
        }

        mysqli_stmt_close($stmt);

        $typeCategory = "secondary";
        $insertQuery =
            "INSERT INTO `$db`.`categories` (`nameCategory`, `typeCategory`, `idUser`) " .
            "VALUES (?, ?, ?)";

        $insertStmt = mysqli_prepare($GLOBALS['ligacao'], $insertQuery);

        if ($insertStmt == false) {
            return 0;
        }

        mysqli_stmt_bind_param($insertStmt, "ssi", $categoryName, $typeCategory, $userId);

        if (!mysqli_stmt_execute($insertStmt)) {
            mysqli_stmt_close($insertStmt);
            return 0;
        }

        $newCategoryId = intval(mysqli_insert_id($GLOBALS['ligacao']));
        mysqli_stmt_close($insertStmt);

        return $newCategoryId;
    }


    // Liga uma categoria a uma música.
    function attachCategoryToSong($db, $songId, $categoryId) {
        $query =
            "INSERT IGNORE INTO `$db`.`songs-categories` (`idSong`, `idCategory`) " .
            "VALUES (?, ?)";

        $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

        if ($stmt == false) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, "ii", $songId, $categoryId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $ok;
    }


    // Insere meta-informação para uma música.
    function attachMetaValueToSong($db, $songId, $metaValue) {
        $query =
            "INSERT INTO `$db`.`songs-meta` (`idSong`, `value`) " .
            "VALUES (?, ?)";

        $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);

        if ($stmt == false) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, "is", $songId, $metaValue);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $ok;
    }

    //Apaga ficheiros guardados quando ocorre erro posterior
    function removeUploadedFiles($storedCover, $storedAudio) {
        if ($storedCover != NULL && file_exists($storedCover["absolutePath"])) {
            unlink($storedCover["absolutePath"]);
        }

        if ($storedAudio != NULL && file_exists($storedAudio["absolutePath"])) {
            unlink($storedAudio["absolutePath"]);
        }
    }

    $flags[] = FILTER_NULL_ON_FAILURE;
    $method = filter_input(INPUT_SERVER, 'REQUEST_METHOD', FILTER_UNSAFE_RAW, $flags);

    if ($method != 'POST') {
        redirectToUploadForm("Método inválido", "O formulário de upload tem de ser enviado por POST.");
    }

    // São lidos os dados submetidos pelo formulário.
    $title = trim((string) filter_input(INPUT_POST, 'title', FILTER_UNSAFE_RAW, $flags));
    $artist = trim((string) filter_input(INPUT_POST, 'artist', FILTER_UNSAFE_RAW, $flags));
    $genre = trim((string) filter_input(INPUT_POST, 'genre', FILTER_UNSAFE_RAW, $flags));
    $album = trim((string) filter_input(INPUT_POST, 'album', FILTER_UNSAFE_RAW, $flags));
    $year = trim((string) filter_input(INPUT_POST, 'year', FILTER_UNSAFE_RAW, $flags));
    $description = trim((string) filter_input(INPUT_POST, 'description', FILTER_UNSAFE_RAW, $flags));
    $visibility = trim((string) filter_input(INPUT_POST, 'visibility', FILTER_UNSAFE_RAW, $flags));
    $newSecondaryCategories = trim((string) filter_input(INPUT_POST, 'new_secondary_categories', FILTER_UNSAFE_RAW, $flags));
    $metaValuesRaw = trim((string) filter_input(INPUT_POST, 'meta_values', FILTER_UNSAFE_RAW, $flags));

    $selectedCategoryIds = array();

    if (isset($_POST['categories']) && is_array($_POST['categories'])) {
        $selectedCategoryIds = array_values(array_unique(array_filter(array_map('intval', $_POST['categories']))));
    }

    $secondaryCategories = parseDelimitedValues($newSecondaryCategories);
    $metaValues = parseDelimitedValues($metaValuesRaw);

    $currentUserId = getAuthenticatedUserId();
    $maxYear = intval(date('Y')) + 1;

    // São validados os campos principais do conteúdo a inserir.
    if ($title == "" || $artist == "" || $genre == "") {
        redirectToUploadForm("Campos em falta", "Título, artista e género são obrigatórios.");
    }

    if (
        !preg_match($regex_song_text_pattern, $title) ||
        !preg_match($regex_song_text_pattern, $artist) ||
        !preg_match($regex_genre_pattern, $genre)
    ) {
        redirectToUploadForm("Dados inválidos", "Título, artista ou género não respeitam as regras de validação do formulário.");
    }

    if (strlen($title) > 255 || strlen($artist) > 255 || strlen($genre) > 100) {
        redirectToUploadForm("Dados inválidos", "Título, artista ou género ultrapassam o tamanho permitido.");
    }

    if ($album != "" && !preg_match($regex_song_text_pattern, $album)) {
        redirectToUploadForm("Dados inválidos", "O álbum não respeita as regras de validação do formulário.");
    }

    if ($album != "" && strlen($album) > 255) {
        redirectToUploadForm("Dados inválidos", "O álbum ultrapassa o tamanho permitido.");
    }

    if ($description != "" && strlen($description) > 5000) {
        redirectToUploadForm("Dados inválidos", "A descrição é demasiado longa.");
    }

    if (!in_array($visibility, array("public", "private"), true)) {
        redirectToUploadForm("Dados inválidos", "A visibilidade indicada não é suportada.");
    }

    if ($year != "") {
        if (!ctype_digit($year) || intval($year) < 1900 || intval($year) > $maxYear) {
            redirectToUploadForm("Ano inválido", "O ano deve estar entre 1900 e " . $maxYear . ".");
        }
    }

    if ($newSecondaryCategories != "" && !preg_match($regex_secondary_categories_pattern, $newSecondaryCategories)) {
        redirectToUploadForm("Dados inválidos", "As novas categorias secundárias não respeitam as regras de validação do formulário.");
    }

    foreach ($secondaryCategories as $categoryName) {
        if (strlen($categoryName) > 100) {
            redirectToUploadForm("Dados inválidos", "Existe uma categoria secundária com nome demasiado longo.");
        }
    }

    foreach ($metaValues as $metaValue) {
        if (strlen($metaValue) > 255) {
            redirectToUploadForm("Dados inválidos", "Existe um valor de meta-informação demasiado longo.");
        }
    }

    // São preparadas as pastas de destino dos uploads.
    $projectRoot = __DIR__;
    $coverDirectoryAbsolute = $projectRoot . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "covers";
    $audioDirectoryAbsolute = $projectRoot . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "audio";

    if (!ensureUploadDirectory($coverDirectoryAbsolute) || !ensureUploadDirectory($audioDirectoryAbsolute)) {
        redirectToUploadForm("Erro interno", "As pastas de armazenamento não estão disponíveis para receber uploads.");
    }

    $allowedCoverMimeTypes = array(
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/gif" => "gif",
        "image/webp" => "webp"
    );

    $allowedAudioMimeTypes = array(
        "audio/mpeg" => "mp3",
        "audio/wav" => "wav",
        "audio/x-wav" => "wav",
        "audio/ogg" => "ogg",
        "audio/flac" => "flac",
        "audio/x-flac" => "flac"
    );

    // São guardados os ficheiros enviados pelo utilizador.
    $storedCover = saveUploadedFile(
        isset($_FILES["cover"]) ? $_FILES["cover"] : array(),
        $coverDirectoryAbsolute,
        "uploads/covers",
        $allowedCoverMimeTypes,
        "cover",
        false
    );

    if ($storedCover["ok"] == false) {
        redirectToUploadForm("Erro no upload", $storedCover["message"]);
    }

    $storedAudio = saveUploadedFile(
        isset($_FILES["audio"]) ? $_FILES["audio"] : array(),
        $audioDirectoryAbsolute,
        "uploads/audio",
        $allowedAudioMimeTypes,
        "audio",
        true
    );

    if ($storedAudio["ok"] == false) {
        removeUploadedFiles($storedCover, NULL);
        redirectToUploadForm("Erro no upload", $storedAudio["message"]);
    }

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);
    mysqli_begin_transaction($GLOBALS['ligacao']);

    // É garantida a existência do artista e do género na base de dados.
    $artistId = getOrCreateNamedEntityId($db, "artists", "idArtist", "name", $artist);
    $genreId = getOrCreateNamedEntityId($db, "genres", "idGenre", "name", $genre);

    if ($artistId <= 0 || $genreId <= 0) {
        mysqli_rollback($GLOBALS['ligacao']);
        dbDisconnect();
        removeUploadedFiles($storedCover, $storedAudio);
        redirectToUploadForm("Erro interno", "Não foi possível preparar os dados do artista ou do género.");
    }

    $songInsert =
        "INSERT INTO `$db`.`songs` " .
        "(`idUser`, `title`, `idArtist`, `idGenre`, `album`, `year`, `cover`, `audio`, `description`, `visibility`) " .
        "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $songStmt = mysqli_prepare($GLOBALS['ligacao'], $songInsert);

    if ($songStmt == false) {
        mysqli_rollback($GLOBALS['ligacao']);
        dbDisconnect();
        removeUploadedFiles($storedCover, $storedAudio);
        redirectToUploadForm("Erro interno", "Não foi possível preparar a inserção da música.");
    }

    $albumValue = $album != "" ? $album : NULL;
    $yearValue = $year != "" ? $year : NULL;
    $coverValue = $storedCover["relativePath"] != NULL ? $storedCover["relativePath"] : NULL;
    $audioValue = $storedAudio["relativePath"] != NULL ? $storedAudio["relativePath"] : NULL;
    $descriptionValue = $description != "" ? $description : NULL;

    mysqli_stmt_bind_param(
        $songStmt,
        "isiissssss",
        $currentUserId,
        $title,
        $artistId,
        $genreId,
        $albumValue,
        $yearValue,
        $coverValue,
        $audioValue,
        $descriptionValue,
        $visibility
    );

    if (!mysqli_stmt_execute($songStmt)) {
        mysqli_stmt_close($songStmt);
        mysqli_rollback($GLOBALS['ligacao']);
        dbDisconnect();
        removeUploadedFiles($storedCover, $storedAudio);
        redirectToUploadForm("Erro interno", "Não foi possível guardar a música na base de dados.");
    }

    $songId = intval(mysqli_insert_id($GLOBALS['ligacao']));
    mysqli_stmt_close($songStmt);

    // São associadas as categorias previamente existentes.
    foreach ($selectedCategoryIds as $categoryId) {
        $existingCategoryId = getExistingCategoryId($db, $categoryId);

        if ($existingCategoryId > 0) {
            if (!attachCategoryToSong($db, $songId, $existingCategoryId)) {
                mysqli_rollback($GLOBALS['ligacao']);
                dbDisconnect();
                removeUploadedFiles($storedCover, $storedAudio);
                redirectToUploadForm("Erro interno", "Falhou a associação entre conteúdo e categoria.");
            }
        }
    }

    // São criadas categorias secundárias adicionais, quando necessário.
    foreach ($secondaryCategories as $categoryName) {
        $secondaryCategoryId = getOrCreateSecondaryCategoryId($db, $categoryName, $currentUserId);

        if ($secondaryCategoryId <= 0) {
            mysqli_rollback($GLOBALS['ligacao']);
            dbDisconnect();
            removeUploadedFiles($storedCover, $storedAudio);
            redirectToUploadForm("Erro interno", "Não foi possível guardar uma categoria secundária.");
        }

        if (!attachCategoryToSong($db, $songId, $secondaryCategoryId)) {
            mysqli_rollback($GLOBALS['ligacao']);
            dbDisconnect();
            removeUploadedFiles($storedCover, $storedAudio);
            redirectToUploadForm("Erro interno", "Falhou a associação entre conteúdo e categoria.");
        }
    }

    // A meta-informação livre é registada e associada à música.
    foreach ($metaValues as $metaValue) {
        if (!attachMetaValueToSong($db, $songId, $metaValue)) {
            mysqli_rollback($GLOBALS['ligacao']);
            dbDisconnect();
            removeUploadedFiles($storedCover, $storedAudio);
            redirectToUploadForm("Erro interno", "Falhou a gravação da meta-informação.");
        }
    }

    mysqli_commit($GLOBALS['ligacao']);
    dbDisconnect();
    notificarNovoConteudo($title, $selectedCategoryIds);

    redirectToContentsPage(
        "uploaded",
        "Conteúdo guardado",
        "A música foi adicionada com sucesso e já está disponível na sua área de conteúdos."
    );
?>
