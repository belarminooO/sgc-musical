<!DOCTYPE html>
<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(
        array("simpatizante", "administrador"),
        "Apenas simpatizantes e administradores podem gerir conteúdos enviados."
    );

    $currentUserId = getAuthenticatedUserId();
    // É lido o estado devolvido após operações de upload ou remoção.
    $status = trim((string) filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW));
    $statusMessage = NULL;
    $statusClass = "alert-info";

    if ($status === 'uploaded') {
        $statusMessage = "O novo conteúdo foi adicionado com sucesso.";
        $statusClass = "alert-success";
    } elseif ($status === 'deleted') {
        $statusMessage = "O conteúdo foi removido com sucesso.";
        $statusClass = "alert-success";
    } elseif ($status === 'invalid_request') {
        $statusMessage = "A remoção tem de ser feita através do botão Apagar.";
        $statusClass = "alert-error";
    } elseif ($status === 'invalid_song' || $status === 'not_found') {
        $statusMessage = "O conteúdo pedido não foi encontrado.";
        $statusClass = "alert-error";
    } elseif ($status === 'forbidden') {
        $statusMessage = "Só pode remover conteúdos enviados por si.";
        $statusClass = "alert-error";
    } elseif ($status === 'delete_error') {
        $statusMessage = "Ocorreu um erro ao remover o conteúdo. Tente novamente.";
        $statusClass = "alert-error";
    }

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);

    // São obtidos os conteúdos pertencentes ao utilizador autenticado.
    $query =
        "SELECT s.idSong, s.title, s.album, s.year, s.visibility, s.cover, s.audio, s.createdAt, " .
        "a.name AS artist, g.name AS genre, " .
        "COALESCE(categoryData.categoryNames, '') AS categoryNames, " .
        "COALESCE(metaData.metaValues, '') AS metaValues " .
        "FROM `$db`.`songs` s " .
        "JOIN `$db`.`artists` a ON s.idArtist = a.idArtist " .
        "JOIN `$db`.`genres` g ON s.idGenre = g.idGenre " .
        "LEFT JOIN (" .
        "    SELECT sc.idSong, GROUP_CONCAT(DISTINCT c.nameCategory ORDER BY c.nameCategory SEPARATOR ', ') AS categoryNames " .
        "    FROM `$db`.`songs-categories` sc " .
        "    JOIN `$db`.`categories` c ON sc.idCategory = c.idCategory " .
        "    GROUP BY sc.idSong" .
        ") AS categoryData ON categoryData.idSong = s.idSong " .
        "LEFT JOIN (" .
        "    SELECT sm.idSong, GROUP_CONCAT(DISTINCT sm.value ORDER BY sm.value SEPARATOR ', ') AS metaValues " .
        "    FROM `$db`.`songs-meta` sm " .
        "    GROUP BY sm.idSong" .
        ") AS metaData ON metaData.idSong = s.idSong " .
        "WHERE s.idUser = ? " .
        "ORDER BY s.createdAt DESC, s.title ASC";
    $stmt = mysqli_prepare($GLOBALS['ligacao'], $query);
    $songs = array();

    if ($stmt !== false) {
        mysqli_stmt_bind_param($stmt, "i", $currentUserId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result(
            $stmt,
            $idSong,
            $title,
            $album,
            $year,
            $visibility,
            $cover,
            $audio,
            $createdAt,
            $artist,
            $genre,
            $categoryNames,
            $metaValues
        );

        while (mysqli_stmt_fetch($stmt)) {
            $songs[] = array(
                'idSong' => $idSong,
                'title' => $title,
                'album' => $album,
                'year' => $year,
                'visibility' => $visibility,
                'cover' => $cover,
                'audio' => $audio,
                'createdAt' => $createdAt,
                'artist' => $artist,
                'genre' => $genre,
                'categoryNames' => $categoryNames,
                'metaValues' => $metaValues,
            );
        }

        mysqli_stmt_close($stmt);
    }
?>
<html>
<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Conteúdos</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="library-page">
    <div class="page-shell">
        <header class="hero">
            <span class="hero-kicker">Área de autor</span>
            <h1>Meus Conteúdos</h1>
            <p>Área para consultar, apagar e acompanhar os conteúdos enviados pela sua conta.</p>
            <div class="hero-badges">
                <span class="stat-chip"><?php echo count($songs); ?> conteúdos nesta área</span>
                <span class="stat-chip">Gestão privada e pública</span>
                <span class="stat-chip">Detalhe por música</span>
            </div>
        </header>

        <div class="topbar">
            <div class="brand-block">
                <span class="brand-mark">SMI</span>
                <div class="brand-copy">
                    <strong>SMI</strong>
                    <small>Gestão dos seus conteúdos.</small>
                </div>
            </div>

            <div class="topbar-user">
                <div>
                    <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                    <small>Conteúdos associados à sua conta.</small>
                </div>
                <span class="pill"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
            </div>

            <nav>
                <a href="index.php">Catálogo</a>
                <a href="formUploadSong.php">Novo conteúdo</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>

        <?php if ($statusMessage !== NULL): ?>
            <div class="alert <?php echo htmlspecialchars($statusClass); ?>">
                <?php echo htmlspecialchars($statusMessage); ?>
            </div>
        <?php endif; ?>

        <section class="card">
            <div class="section-header">
                <div>
                    <h2>Conteúdos enviados</h2>
                    <p class="section-copy">Total de conteúdos nesta área: <?php echo count($songs); ?>.</p>
                </div>
                <a class="button-secondary" href="formUploadSong.php">Adicionar nova música</a>
            </div>

            <?php if (count($songs) > 0): ?>
                <div class="song-grid">
                    <?php foreach ($songs as $song): ?>
                        <article class="card song-card">
                            <?php if (!empty($song['cover'])): ?>
                                <img
                                    class="song-cover"
                                    src="serveCover.php?id=<?php echo urlencode($song['idSong']); ?>"
                                    alt="Capa de <?php echo htmlspecialchars($song['title']); ?>">
                            <?php endif; ?>

                            <div>
                                <h3><?php echo htmlspecialchars($song['title']); ?></h3>
                                <p><?php echo htmlspecialchars($song['artist']); ?> • <?php echo htmlspecialchars($song['genre']); ?></p>
                            </div>

                            <div class="status-row">
                                <span class="pill <?php echo ($song['visibility'] === 'private') ? 'private' : ''; ?>">
                                    <?php echo htmlspecialchars($song['visibility']); ?>
                                </span>

                                <?php if (!empty($song['audio'])): ?>
                                    <span class="pill">Áudio carregado</span>
                                <?php endif; ?>
                            </div>

                            <dl>
                                <dt>Álbum</dt>
                                <dd><?php echo htmlspecialchars($song['album'] ?: 'Sem álbum'); ?></dd>

                                <dt>Ano</dt>
                                <dd><?php echo htmlspecialchars($song['year'] ?: 'Não indicado'); ?></dd>

                                <dt>Criado em</dt>
                                <dd><?php echo htmlspecialchars($song['createdAt']); ?></dd>

                                <dt>Categorias</dt>
                                <dd><?php echo htmlspecialchars($song['categoryNames'] !== '' ? $song['categoryNames'] : 'Sem categorias associadas'); ?></dd>

                                <dt>Meta-informação</dt>
                                <dd><?php echo htmlspecialchars($song['metaValues'] !== '' ? $song['metaValues'] : 'Sem meta-informação adicional'); ?></dd>
                            </dl>

                            <div class="song-actions">
                                <a class="card-link" href="songDetails.php?id=<?php echo urlencode($song['idSong']); ?>">Ver detalhe</a>
                                <a class="card-link" href="formEditSong.php?id=<?php echo urlencode($song['idSong']); ?>">Editar</a>
                                <form class="inline-form" action="processDeleteSong.php" method="post">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="idSong" value="<?php echo intval($song['idSong']); ?>">
                                    <button type="submit" class="button-danger" onclick="return confirm('Pretende remover este conteúdo?');">
                                        Apagar
                                    </button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h2>Ainda sem conteúdos</h2>
                    <p>Quando adicionar a primeira música, ela ficará disponível nesta área.</p>
                    <p><a href="formUploadSong.php">Adicionar conteúdo agora</a></p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <?php dbDisconnect(); ?>
</body>
</html>
