<!DOCTYPE html>
<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");
    require_once("vars.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(
        array("simpatizante", "administrador"),
        "Apenas simpatizantes e administradores podem editar conteúdos."
    );

    $songId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($songId === false || $songId === null || $songId <= 0) {
        redirectToPage("myContents.php", "Música inválida", "A música pedida não existe.", 2);
    }

    $currentUserId = getAuthenticatedUserId();

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);

    $querySong =
        "SELECT s.idSong, s.title, s.album, s.year, s.description, s.visibility, " .
        "a.name AS artist, g.name AS genre " .
        "FROM `songs` s " .
        "JOIN `artists` a ON s.idArtist = a.idArtist " .
        "JOIN `genres` g ON s.idGenre = g.idGenre " .
        "WHERE s.idSong = " . intval($songId) . " AND s.idUser = " . intval($currentUserId) . " LIMIT 1";

    $resultSong = mysqli_query($GLOBALS['ligacao'], $querySong);
    $song = ($resultSong !== false) ? mysqli_fetch_assoc($resultSong) : false;

    // mysqli_fetch_assoc devolve null quando não há resultados.
    if (!$song) {
        dbDisconnect();
        redirectToPage("myContents.php", "Acesso negado", "Não tem permissão para editar esta música ou ela não existe.", 2);
    }
    
    $maxYear = intval(date('Y')) + 1;
?>
<html>
<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Conteúdo</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="page-shell">
        <header class="hero">
            <span class="hero-kicker">Publicação</span>
            <h1>Editar Conteúdo Musical</h1>
            <p>Altere os dados da música.</p>
        </header>

        <div class="topbar">
            <div class="brand-block">
                <span class="brand-mark">SMI</span>
                <div class="brand-copy">
                    <strong>SMI</strong>
                    <small>Editar conteúdo.</small>
                </div>
            </div>

            <div class="topbar-user">
                <div>
                    <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                    <small>Sessão com permissões de publicação.</small>
                </div>
                <span class="pill"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
            </div>

            <nav>
                <a href="index.php">Catálogo</a>
                <a href="myContents.php">Meus conteúdos</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>

        <section class="card content-card">
            <h2>Editar música</h2>

            <form class="auth-form" action="processEditSong.php" method="post">
                <?php echo csrfField(); ?>
                <input type="hidden" name="idSong" value="<?php echo intval($song['idSong']); ?>">
                <div class="form-grid two-columns">
                    <div class="form-field">
                        <label for="title">Título</label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="<?php echo htmlspecialchars($song['title']); ?>"
                            required
                            pattern="<?php echo $regex_song_text; ?>"
                            title="<?php echo $title_song_text; ?>"
                            minlength="<?php echo $minlength_song_text; ?>"
                            maxlength="<?php echo $maxlength_song_text; ?>">
                    </div>

                    <div class="form-field">
                        <label for="artist">Artista</label>
                        <input
                            type="text"
                            id="artist"
                            name="artist"
                            value="<?php echo htmlspecialchars($song['artist']); ?>"
                            required
                            pattern="<?php echo $regex_song_text; ?>"
                            title="<?php echo $title_song_text; ?>"
                            minlength="<?php echo $minlength_song_text; ?>"
                            maxlength="<?php echo $maxlength_song_text; ?>">
                    </div>

                    <div class="form-field">
                        <label for="genre">Género</label>
                        <input
                            type="text"
                            id="genre"
                            name="genre"
                            value="<?php echo htmlspecialchars($song['genre']); ?>"
                            required
                            pattern="<?php echo $regex_genre; ?>"
                            title="<?php echo $title_genre; ?>"
                            minlength="<?php echo $minlength_genre; ?>"
                            maxlength="<?php echo $maxlength_genre; ?>">
                    </div>

                    <div class="form-field">
                        <label for="album">Álbum</label>
                        <input
                            type="text"
                            id="album"
                            name="album"
                            value="<?php echo htmlspecialchars($song['album']); ?>"
                            pattern="<?php echo $regex_song_text; ?>"
                            title="<?php echo $title_song_text; ?>"
                            maxlength="<?php echo $maxlength_song_text; ?>">
                    </div>

                    <div class="form-field">
                        <label for="year">Ano</label>
                        <input type="number" id="year" name="year" min="1900" max="<?php echo $maxYear; ?>" value="<?php echo htmlspecialchars($song['year']); ?>">
                    </div>

                    <div class="form-field">
                        <label for="visibility">Visibilidade</label>
                        <select id="visibility" name="visibility" required>
                            <option value="public" <?php echo $song['visibility'] == 'public' ? 'selected' : ''; ?>>Pública</option>
                            <option value="private" <?php echo $song['visibility'] == 'private' ? 'selected' : ''; ?>>Privada</option>
                        </select>
                    </div>
                </div>

                <div class="form-field">
                    <label for="description">Descrição</label>
                    <textarea id="description" name="description" class="textarea-large" maxlength="5000"><?php echo htmlspecialchars($song['description']); ?></textarea>
                </div>

                <div class="form-actions">
                    <input type="submit" value="Guardar alterações">
                    <a class="button-secondary" href="myContents.php">Cancelar</a>
                </div>
            </form>
        </section>
    </div>
    
    <?php
        if ($resultSong !== false) {
            mysqli_free_result($resultSong);
        }
        dbDisconnect();
    ?>
</body>
</html>
