<!DOCTYPE html>
<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");
    require_once("vars.php");

    startSessionIfNeeded();
    requireRoleForCurrentPage(
        array("simpatizante", "administrador"),
        "Apenas simpatizantes e administradores podem adicionar novos conteúdos."
    );

    dbConnect(ConfigFile);
    $db = $GLOBALS['configDataBase']->db;
    mysqli_select_db($GLOBALS['ligacao'], $db);

    // Ler as categorias já existentes para mostrar no formulário.
    $categories = array();
    $queryCategories =
        "SELECT `idCategory`, `nameCategory`, `typeCategory` " .
        "FROM `$db`.`categories` " .
        "ORDER BY `typeCategory` ASC, `nameCategory` ASC";
    $resultCategories = mysqli_query($GLOBALS['ligacao'], $queryCategories);

    if ($resultCategories !== false) {
        while ($row = mysqli_fetch_assoc($resultCategories)) {
            $categories[] = $row;
        }
    }

    $maxYear = intval(date('Y')) + 1;
?>
<html>
<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Conteúdo</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="page-shell">
        <header class="hero">
            <span class="hero-kicker">Publicação</span>
            <h1>Novo Conteúdo Musical</h1>
            <p>Formulário para adicionar uma nova música ao catálogo.</p>
            <div class="hero-badges">
                <span class="stat-chip">Áudio obrigatório</span>
                <span class="stat-chip">Capa opcional</span>
                <span class="stat-chip">Categorias e meta-info</span>
            </div>
        </header>

        <div class="topbar">
            <div class="brand-block">
                <span class="brand-mark">SMI</span>
                <div class="brand-copy">
                    <strong>SMI</strong>
                    <small>Adicionar novo conteúdo.</small>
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
            <h2>Carregar música</h2>
            <p class="section-copy">O áudio é obrigatório. A capa é opcional.</p>

            <form class="auth-form" action="processUploadSong.php" method="post" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <div class="form-grid two-columns">
                    <div class="form-field">
                        <label for="title">Título</label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            <?php echo $field_required; ?>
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
                            <?php echo $field_required; ?>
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
                            <?php echo $field_required; ?>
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
                            pattern="<?php echo $regex_song_text; ?>"
                            title="<?php echo $title_song_text; ?>"
                            maxlength="<?php echo $maxlength_song_text; ?>">
                    </div>

                    <div class="form-field">
                        <label for="year">Ano</label>
                        <input type="number" id="year" name="year" min="1900" max="<?php echo $maxYear; ?>">
                    </div>

                    <div class="form-field">
                        <label for="visibility">Visibilidade</label>
                        <select id="visibility" name="visibility" required>
                            <option value="public">Pública</option>
                            <option value="private">Privada</option>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="cover">Capa</label>
                        <input type="file" id="cover" name="cover" accept="image/*">
                        <p class="field-note">Tipos aceites: JPG, PNG, GIF ou WebP.</p>
                    </div>

                    <div class="form-field">
                        <label for="audio">Áudio</label>
                        <input type="file" id="audio" name="audio" accept="audio/*" required>
                        <p class="field-note">Tipos aceites: MP3, WAV, OGG ou FLAC.</p>
                    </div>
                </div>

                <div class="form-field">
                    <label for="description">Descrição</label>
                    <textarea id="description" name="description" class="textarea-large" maxlength="5000" placeholder="Descreva a música ou o contexto do conteúdo."></textarea>
                </div>

                <div class="form-field">
                    <label>Categorias existentes</label>
                    <?php if (count($categories) > 0): ?>
                        <div class="checkbox-grid">
                            <?php foreach ($categories as $category): ?>
                                <label class="checkbox-chip">
                                    <input type="checkbox" name="categories[]" value="<?php echo intval($category['idCategory']); ?>">
                                    <span>
                                        <?php echo htmlspecialchars($category['nameCategory']); ?>
                                        <small><?php echo htmlspecialchars($category['typeCategory']); ?></small>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="field-note">Ainda não existem categorias criadas.</p>
                    <?php endif; ?>
                </div>

                    <div class="form-field">
                        <label for="new_secondary_categories">Novas categorias secundárias</label>
                        <input
                        type="text"
                        id="new_secondary_categories"
                        name="new_secondary_categories"
                        pattern="<?php echo $regex_secondary_categories; ?>"
                        title="<?php echo $title_secondary_categories; ?>"
                        maxlength="<?php echo $maxlength_secondary_categories; ?>"
                        placeholder="Ex.: acústico, concerto, sessão ao vivo">
                    <p class="field-note">Separe várias categorias com vírgulas.</p>
                </div>

                <div class="form-field">
                    <label for="meta_values">Meta-informação</label>
                    <textarea
                        id="meta_values"
                        name="meta_values"
                        class="textarea-large"
                        maxlength="2000"
                        placeholder="Ex.: piano, instrumental, gravação caseira"></textarea>
                    <p class="field-note">Separe os valores com vírgulas ou quebras de linha.</p>
                </div>

                <div class="form-actions">
                    <input type="submit" value="Guardar conteúdo">
                    <a class="button-secondary" href="myContents.php">Cancelar</a>
                </div>
            </form>
        </section>
    </div>

    <?php
        if ($resultCategories !== false) {
            mysqli_free_result($resultCategories);
        }

        dbDisconnect();
    ?>
</body>
</html>
