<!DOCTYPE html>
<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    startSessionIfNeeded();

    // É lido o termo de pesquisa recebido por GET.
    $search = trim((string) filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW));
    $isAuthenticatedUser = isAuthenticated();
    $canManageContents = canCurrentUserManageContents();

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);

    // É preparado o filtro textual a aplicar na consulta.
    $escapedSearch = mysqli_real_escape_string($GLOBALS['ligacao'], $search);
    $searchCondition = "";

    if ($escapedSearch !== "") {
        $likeSearch = "'%" . $escapedSearch . "%'";
        $searchCondition =
            " AND (" .
            "s.title LIKE $likeSearch " .
            "OR a.name LIKE $likeSearch " .
            "OR g.name LIKE $likeSearch " .
            "OR COALESCE(s.album, '') LIKE $likeSearch " .
            "OR COALESCE(s.description, '') LIKE $likeSearch " .
            "OR COALESCE(categoryData.categoryNames, '') LIKE $likeSearch " .
            "OR COALESCE(metaData.metaValues, '') LIKE $likeSearch" .
            ")";
    }

    // Utilizadores não autenticados visualizam apenas conteúdos públicos.
    $visibilityCondition = "";
    if (!$isAuthenticatedUser) {
        $visibilityCondition = " AND s.visibility = 'public'";
    }

    // É executada a consulta principal do catálogo, incluindo informação
    // complementar sobre artista, género, categorias e meta-informação.
    $query =
        "SELECT s.idSong, s.title, s.album, s.year, s.visibility, s.cover, s.audio, s.description, " .
        "a.name AS artist, g.name AS genre, " .
        "COALESCE(categoryData.categoryNames, '') AS categoryNames, " .
        "COALESCE(metaData.metaValues, '') AS metaValues " .
        "FROM `songs` s " .
        "JOIN `artists` a ON s.idArtist = a.idArtist " .
        "JOIN `genres` g ON s.idGenre = g.idGenre " .
        "LEFT JOIN (" .
        "    SELECT sc.idSong, GROUP_CONCAT(c.nameCategory ORDER BY c.nameCategory SEPARATOR ', ') AS categoryNames " .
        "    FROM `songs-categories` sc " .
        "    JOIN `categories` c ON sc.idCategory = c.idCategory " .
        "    GROUP BY sc.idSong" .
        ") AS categoryData ON categoryData.idSong = s.idSong " .
        "LEFT JOIN (" .
        "    SELECT sm.idSong, GROUP_CONCAT(sm.value ORDER BY sm.value SEPARATOR ', ') AS metaValues " .
        "    FROM `songs-meta` sm " .
        "    GROUP BY sm.idSong" .
        ") AS metaData ON metaData.idSong = s.idSong " .
        "WHERE 1=1" .
        $visibilityCondition .
        $searchCondition .
        " ORDER BY s.createdAt DESC, s.title ASC";

    $result = mysqli_query($GLOBALS['ligacao'], $query);
    $totalSongs = ($result !== false) ? mysqli_num_rows($result) : 0;
?>
<html>
<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMI - Plataforma Musical</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="catalog-page">
    <div class="page-shell">
        <header class="hero">
            <span class="hero-kicker">SGC Musical</span>
            <h1>Plataforma Musical</h1>
            <p>Catálogo de músicas com pesquisa, detalhe e controlo de visibilidade.</p>
            <div class="hero-badges">
                <span class="stat-chip"><?php echo $totalSongs; ?> faixas no catálogo</span>
                <span class="stat-chip"><?php echo $isAuthenticatedUser ? 'Modo autenticado' : 'Modo convidado'; ?></span>
                <span class="stat-chip"><?php echo $isAuthenticatedUser ? 'Públicas e privadas' : 'Só faixas públicas'; ?></span>
            </div>
        </header>

        <div class="topbar">
            <div class="brand-block">
                <span class="brand-mark">SMI</span>
                <div class="brand-copy">
                    <strong>SMI</strong>
                    <small>Catálogo, detalhe e gestão de conteúdos.</small>
                </div>
            </div>

            <div class="topbar-user">
                <?php if (isset($_SESSION['username'])): ?>
                    <div>
                        <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                        <small>Sessão iniciada.</small>
                    </div>
                    <span class="pill"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
                <?php else: ?>
                    <div>
                        <strong>Modo convidado</strong>
                        <small>Apenas conteúdos públicos visíveis.</small>
                    </div>
                    <span class="pill">Público</span>
                <?php endif; ?>
            </div>

            <nav>
                <a href="index.php">Catálogo</a>
                <?php if (isset($_SESSION['username'])): ?>
                    <?php if ($canManageContents): ?>
                        <a href="formUploadSong.php">Novo conteúdo</a>
                        <a href="myContents.php">Meus conteúdos</a>
                    <?php endif; ?>

                    <?php if (userHasRole("administrador")): ?>
                        <a href="admin.php">Administração</a>
                    <?php endif; ?>

                    
                    <a href="subscriptions.php">Subscrições</a> 
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="formLogin.php">Login</a>
                    <a href="formRegisto.php">Registar</a>
                <?php endif; ?>
            </nav>
        </div>

        <section class="card">
            <form class="search-form" action="index.php" method="get">
                <input
                    type="search"
                    name="q"
                    placeholder="Pesquisar por título, artista, género, categoria ou meta-informação"
                    value="<?php echo htmlspecialchars($search); ?>">
                <input type="submit" value="Pesquisar">
                <a class="button-secondary" href="index.php">Limpar</a>
            </form>

            <p class="results-meta">
                <?php if ($isAuthenticatedUser): ?>
                    Está a visualizar conteúdos públicos e privados.
                <?php else: ?>
                    Está a visualizar apenas conteúdos públicos.
                <?php endif; ?>
                Resultados encontrados: <?php echo $totalSongs; ?>.
            </p>

            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <div class="song-grid">
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <article class="card song-card">
                            <?php if (!empty($row['cover'])): ?>
                                <img
                                    class="song-cover"
                                    src="serveCover.php?id=<?php echo urlencode($row['idSong']); ?>"
                                    alt="Capa de <?php echo htmlspecialchars($row['title']); ?>">
                            <?php endif; ?>

                            <div class="song-copy">
                                <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                                <p><?php echo htmlspecialchars($row['artist']); ?> • <?php echo htmlspecialchars($row['genre']); ?></p>
                                <p class="song-summary">
                                    <?php echo htmlspecialchars($row['album'] ?: 'Single'); ?> •
                                    <?php echo htmlspecialchars($row['year'] ?: 'Ano n/d'); ?>
                                </p>
                            </div>

                            <div class="status-row">
                                <span class="pill <?php echo ($row['visibility'] === 'private') ? 'private' : ''; ?>">
                                    <?php echo htmlspecialchars($row['visibility']); ?>
                                </span>
                            </div>

                            <a class="card-link" href="songDetails.php?id=<?php echo urlencode($row['idSong']); ?>">Ver detalhe</a>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h2>Sem resultados</h2>
                    <p>Não existem músicas que correspondam aos filtros atuais.</p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <?php
        if (isset($result) && $result !== false) {
            mysqli_free_result($result);
        }

        dbDisconnect();
    ?>
</body>
</html>
