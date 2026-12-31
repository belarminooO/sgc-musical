<!DOCTYPE html>
<?php
require_once "Lib/lib.php";
require_once "Lib/db.php";
require_once "vars.php";

startSessionIfNeeded();
$canManageContents = canCurrentUserManageContents();

$songId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($songId === false || $songId === null || $songId <= 0) {
    redirectToPage(
        "index.php",
        "Música inválida",
        "A música pedida não existe.",
        2,
    );
}

dbConnect(ConfigFile);
$db = $GLOBALS["configDataBase"]->db;
mysqli_select_db($GLOBALS["ligacao"], $db);

$querySong =
    "SELECT s.idSong, s.title, s.album, s.year, s.cover, s.audio, s.description, s.visibility, s.createdAt, " .
    "a.name AS artist, g.name AS genre, u.username AS createdBy " .
    "FROM `songs` s " .
    "JOIN `artists` a ON s.idArtist = a.idArtist " .
    "JOIN `genres` g ON s.idGenre = g.idGenre " .
    "JOIN `users` u ON s.idUser = u.idUser " .
    "WHERE s.idSong = " .
    intval($songId) .
    " LIMIT 1";

$resultSong = mysqli_query($GLOBALS["ligacao"], $querySong);
$song = $resultSong !== false ? mysqli_fetch_assoc($resultSong) : false;

if ($song === false) {
    if ($resultSong !== false) {
        mysqli_free_result($resultSong);
    }

    dbDisconnect();
    redirectToPage(
        "index.php",
        "Música não encontrada",
        "Não foi possível encontrar a música pedida.",
        2,
    );
}

if ($song["visibility"] === "private" && !isAuthenticated()) {
    if ($resultSong !== false) {
        mysqli_free_result($resultSong);
    }

    dbDisconnect();
    requireAuthenticationForCurrentPage(
        "A música pedida é privada. Inicie sessão para a visualizar.",
    );
}

$queryCategories =
    "SELECT c.nameCategory " .
    "FROM `songs-categories` sc " .
    "JOIN `categories` c ON sc.idCategory = c.idCategory " .
    "WHERE sc.idSong = " .
    intval($songId) .
    " " .
    "ORDER BY c.nameCategory ASC";

$resultCategories = mysqli_query($GLOBALS["ligacao"], $queryCategories);
$categories = [];

if ($resultCategories !== false) {
    while ($category = mysqli_fetch_assoc($resultCategories)) {
        $categories[] = $category["nameCategory"];
    }
}

$queryMeta =
    "SELECT value " .
    "FROM `songs-meta` " .
    "WHERE idSong = " .
    intval($songId) .
    " " .
    "ORDER BY value ASC";

$resultMeta = mysqli_query($GLOBALS["ligacao"], $queryMeta);
$metaValues = [];

if ($resultMeta !== false) {
    while ($meta = mysqli_fetch_assoc($resultMeta)) {
        $metaValues[] = $meta["value"];
    }
}

$queryReviews =
    "SELECT r.rating, r.text, u.username " .
    "FROM `reviews` r " .
    "JOIN `users` u ON u.idUser = r.idUser " .
    "WHERE r.idSong = " .
    intval($songId) .
    " " .
    "ORDER BY r.created DESC";

$resultReviews = mysqli_query($GLOBALS["ligacao"], $queryReviews);
?>
<html>
<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($song["title"]); ?> - Detalhe</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="detail-page">
    <div class="page-shell">
        <div class="topbar">
            <div class="brand-block">
                <span class="brand-mark">SMI</span>
                <div class="brand-copy">
                    <strong>SMI</strong>
                    <small>Detalhe da música selecionada.</small>
                </div>
            </div>

            <div class="topbar-user">
                <div>
                    <strong><?php echo htmlspecialchars(
                        $song["title"],
                    ); ?></strong>
                    <small><?php echo htmlspecialchars(
                        $song["artist"],
                    ); ?> • <?php echo htmlspecialchars(
     $song["genre"],
 ); ?></small>
                </div>
                <span class="pill <?php echo $song["visibility"] === "private"
                    ? "private"
                    : ""; ?>">
                    <?php echo htmlspecialchars($song["visibility"]); ?>
                </span>
            </div>

            <nav>
                <a href="index.php">Voltar ao catálogo</a>
                <?php if (isset($_SESSION["username"])): ?>
                    <?php if ($canManageContents): ?>
                        <a href="formUploadSong.php">Novo conteúdo</a>
                        <a href="myContents.php">Meus conteúdos</a>
                    <?php endif; ?>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="formLogin.php">Login</a>
                <?php endif; ?>
            </nav>
        </div>

        <article class="card detail-layout">
            <div class="detail-media">
                <?php if (!empty($song["cover"])): ?>
                    <img
                        class="detail-cover"
                        src="serveCover.php?id=<?php echo urlencode(
                            $song["idSong"],
                        ); ?>"
                        alt="Capa de <?php echo htmlspecialchars(
                            $song["title"],
                        ); ?>">
                <?php else: ?>
                    <div class="card empty-state">
                        <p>Sem capa associada.</p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($song["audio"])): ?>
                    <audio controls preload="none">
                        <source src="serveAudio.php?id=<?php echo urlencode(
                            $song["idSong"],
                        ); ?>">
                        O seu browser não suporta reprodução de áudio HTML5.
                    </audio>
                <?php endif; ?>
            </div>

            <div class="detail-copy">
                <span class="detail-kicker"><?php echo htmlspecialchars(
                    $song["album"] ?: "Single",
                ); ?> • <?php echo htmlspecialchars(
     $song["year"] ?: "Ano n/d",
 ); ?></span>

                <div class="detail-headline">
                    <div>
                        <h2><?php echo htmlspecialchars($song["title"]); ?></h2>
                        <p><?php echo htmlspecialchars(
                            $song["artist"],
                        ); ?> • <?php echo htmlspecialchars(
     $song["genre"],
 ); ?></p>
                    </div>

                    <span class="pill <?php echo $song["visibility"] ===
                    "private"
                        ? "private"
                        : ""; ?>">
                        <?php echo htmlspecialchars($song["visibility"]); ?>
                    </span>
                </div>

                <section>
                    <dl>
                        <dt>Álbum</dt>
                        <dd><?php echo htmlspecialchars(
                            $song["album"] ?: "Sem álbum",
                        ); ?></dd>

                        <dt>Ano</dt>
                        <dd><?php echo htmlspecialchars(
                            $song["year"] ?: "Não indicado",
                        ); ?></dd>

                        <dt>Inserido por</dt>
                        <dd><?php echo htmlspecialchars(
                            $song["createdBy"],
                        ); ?></dd>

                        <dt>Data de criação</dt>
                        <dd><?php echo htmlspecialchars(
                            $song["createdAt"],
                        ); ?></dd>
                    </dl>
                </section>

                <section>
                    <h3>Descrição</h3>
                    <p><?php echo nl2br(
                        htmlspecialchars(
                            $song["description"] ?: "Sem descrição disponível.",
                        ),
                    ); ?></p>
                </section>

                <section>
                    <h3>Categorias</h3>
                    <?php if (count($categories) > 0): ?>
                        <ul>
                            <?php foreach ($categories as $categoryName): ?>
                                <li><?php echo htmlspecialchars(
                                    $categoryName,
                                ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p>Sem categorias associadas.</p>
                    <?php endif; ?>
                </section>

                <section>
                    <h3>Meta-informação</h3>
                    <?php if (count($metaValues) > 0): ?>
                        <ul>
                            <?php foreach ($metaValues as $metaValue): ?>
                                <li><?php echo htmlspecialchars(
                                    $metaValue,
                                ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p>Sem meta-informação adicional.</p>
                    <?php endif; ?>
                </section>

                <section>
                    <h3>Letra</h3>

                    <button type="button"
                        onclick='CarregarLetra(<?php echo json_encode(
                            $song["artist"],
                            JSON_HEX_APOS | JSON_HEX_QUOT,
                        ); ?>, <?php echo json_encode(
    $song["title"],
    JSON_HEX_APOS | JSON_HEX_QUOT,
); ?>)'>
                        Mostrar letra
                    </button>

                    <div id="lyrics"></div>
                </section>

                <section>
                    <h3>Avaliações</h3>

                    <?php
                    while ($rev = mysqli_fetch_array($resultReviews)) {
                        echo "<p><b>" .
                            htmlspecialchars($rev["username"]) .
                            "</b> (" .
                            intval($rev["rating"]) .
                            "/5)<br>" .
                            nl2br(htmlspecialchars($rev["text"])) .
                            "</p>";
                    }

                    mysqli_free_result($resultReviews);
                    ?>

                    <?php if (isAuthenticated()) { ?>
                        <form action="processReview.php" method="post">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="idSong" value="<?php echo intval(
                                $songId,
                            ); ?>">

                            <select name="rating" required>
                                <option value="5">5</option>
                                <option value="4">4</option>
                                <option value="3">3</option>
                                <option value="2">2</option>
                                <option value="1">1</option>
                            </select>

                            <input
                                type="text"
                                name="text"
                                required
                                minlength="<?php echo $minlength_review_text; ?>"
                                maxlength="<?php echo $maxlength_review_text; ?>"
                                title="<?php echo $title_review_text; ?>"
                                placeholder="Comentario">

                            <input type="submit" value="Avaliar">
                        </form>
                    <?php } ?>
                </section>

                <?php if (empty($song["audio"])): ?>
                    <section>
                        <h3>Áudio</h3>
                        <p>Esta música ainda não tem ficheiro de áudio associado.</p>
                    </section>
                <?php endif; ?>

                <a class="back-link" href="index.php">Voltar ao catálogo</a>
            </div>
        </article>
    </div>

    <?php
    if ($resultSong !== false) {
        mysqli_free_result($resultSong);
    }

    if ($resultCategories !== false) {
        mysqli_free_result($resultCategories);
    }

    if ($resultMeta !== false) {
        mysqli_free_result($resultMeta);
    }

    dbDisconnect();
    ?>
<script src="scripts/lyrics.js"></script>
</body>
</html>