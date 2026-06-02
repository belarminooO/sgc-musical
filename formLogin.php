<!DOCTYPE html>
<?php
    require_once( "Lib/lib.php" );
    require_once( "vars.php" );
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
                <span class="hero-kicker">Acesso à plataforma</span>
                <h1>Entrar na Plataforma</h1>
                <p>Inicie sessão para aceder ao catálogo privado e à sua área pessoal.</p>
                <div class="hero-badges">
                    <span class="stat-chip">Faixas públicas e privadas</span>
                    <span class="stat-chip">Gestão de conteúdos</span>
                    <span class="stat-chip">Área pessoal</span>
                </div>
            </header>

            <div class="topbar">
                <div class="brand-block">
                    <span class="brand-mark">SMI</span>
                    <div class="brand-copy">
                        <strong>SMI</strong>
                        <small>Entrada na plataforma musical.</small>
                    </div>
                </div>

                <div class="topbar-user">
                    <div>
                        <strong>Acesso de utilizador</strong>
                        <small>Use as suas credenciais para continuar.</small>
                    </div>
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
                                <?php echo $field_required; ?>
                                pattern="<?php echo $regex_username; ?>"
                                title="<?php echo $title_username; ?>"
                                minlength="<?php echo $minlength_username; ?>"
                                maxlength="<?php echo $maxlength_username; ?>"
                                autocomplete="username">
                        </div>

                        <div class="form-field">
                            <label for="password">Password</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Introduza a sua password"
                                <?php echo $field_required; ?>
                                pattern="<?php echo $regex_password; ?>"
                                title="<?php echo $title_password; ?>"
                                minlength="<?php echo $minlength_password; ?>"
                                maxlength="<?php echo $maxlength_password; ?>"
                                autocomplete="current-password">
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
