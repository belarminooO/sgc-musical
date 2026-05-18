<!DOCTYPE html>
<?php
    require_once( "Lib/lib.php" );

    $flags[] = FILTER_NULL_ON_FAILURE;

    $serverName = filter_input( INPUT_SERVER, 'SERVER_NAME', FILTER_UNSAFE_RAW, $flags);

    $serverPort = 80;

    $name = webAppName();
?>
<html>
    <head>
        <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login</title>
        <link rel="stylesheet" href="styles.css">
    </head>

    <body>
        <div class="page-shell auth-shell">
            <header class="hero">
                <h1>Plataforma Musical</h1>
                <p>
                    Inicie sessão para aceder aos conteúdos privados e acompanhar a evolucao da plataforma.
                </p>
            </header>

            <div class="topbar">
                <div>
                    <strong>Acesso de utilizador</strong>
                    <span class="pill">Login</span>
                </div>

                <nav>
                    <a href="index.php">Catálogo</a>
                    <a href="formRegisto.php">Registar</a>
                </nav>
            </div>

            <section class="card auth-card">
                <h2>Login</h2>
                <p>Introduza as suas credenciais para entrar na plataforma.</p>

                <form class="auth-form" action="processFormLogin.php" method="POST">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="username">Username</label>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                placeholder="Introduza o seu username"
                                required>
                        </div>

                        <div class="form-field">
                            <label for="password">Password</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Introduza a sua password"
                                required>
                        </div>
                    </div>

                    <div class="form-actions">
                        <input type="submit" value="Login">
                        <input type="reset" value="Limpar">
                    </div>
                </form>

                <p class="auth-footer"><a href="formRegisto.php">Não tenho conta — registar</a></p>
            </section>
        </div>
    </body>
</html>
