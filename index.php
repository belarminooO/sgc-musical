<!DOCTYPE html>
<?php
    require_once("Lib/lib.php");
    require_once("Lib/db.php");

    @session_start();
?>
<html>
<head>
    <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
    <title>SMI - Plataforma Musical</title>
</head>
<body>
    <h1>Plataforma de Reviews Musicais</h1>

    <nav>
        <?php if (isset($_SESSION['username'])): ?>
            Bem-vindo, <?php echo htmlspecialchars($_SESSION['username']); ?>
            (<?php echo htmlspecialchars($_SESSION['role']); ?>)
            &nbsp;|&nbsp;
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="formLogin.php">Login</a>
            &nbsp;|&nbsp;
            <a href="formRegisto.php">Registar</a>
        <?php endif; ?>
    </nav>

    <hr>

    <h2>Catálogo de Músicas</h2>

    <?php
        dbConnect(ConfigFile);
        $db = $GLOBALS['configDataBase']->db;
        mysqli_select_db($GLOBALS['ligacao'], $db);

        $query = "SELECT s.id, s.title, s.album, s.year, a.name AS artist, g.name AS genre
                  FROM `songs` s
                  JOIN `artists` a ON s.artist_id = a.id
                  JOIN `genres`  g ON s.genre_id  = g.id
                  ORDER BY s.title ASC";

        $result = mysqli_query($GLOBALS['ligacao'], $query);

        if ($result && mysqli_num_rows($result) > 0):
    ?>
    <table border="1" cellpadding="8">
        <tr>
            <th>Título</th>
            <th>Artista</th>
            <th>Álbum</th>
            <th>Ano</th>
            <th>Género</th>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['title']); ?></td>
            <td><?php echo htmlspecialchars($row['artist']); ?></td>
            <td><?php echo htmlspecialchars($row['album']); ?></td>
            <td><?php echo htmlspecialchars($row['year']); ?></td>
            <td><?php echo htmlspecialchars($row['genre']); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
        <p>Ainda não existem músicas no catálogo.</p>
    <?php endif; ?>

    <?php
        if (isset($result)) mysqli_free_result($result);
        dbDisconnect();
    ?>
</body>
</html>
