<!DOCTYPE html>
<?php
    require_once( "Lib/lib.php" );
    require_once( "vars.php" );
?>
<html>
    <head>
        <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Registo de Utilizador</title>
        <link rel="stylesheet" href="styles.css">
    </head>
    <body>
        <div class="page-shell auth-shell">
            <header class="hero">
                <span class="hero-kicker">Nova conta</span>
                <h1>Criar Conta</h1>
                <p>Preencha os dados pedidos para criar uma nova conta.</p>
                <div class="hero-badges">
                    <span class="stat-chip">Registo com validação</span>
                    <span class="stat-chip">Ativação por email</span>
                    <span class="stat-chip">Acesso ao catálogo</span>
                </div>
            </header>

            <div class="topbar">
                <div class="brand-block">
                    <span class="brand-mark">SMI</span>
                    <div class="brand-copy">
                        <strong>SMI</strong>
                        <small>Criação de conta de utilizador.</small>
                    </div>
                </div>

                <div class="topbar-user">
                    <div>
                        <strong>Novo utilizador</strong>
                        <small>Preencha os seus dados e confirme o código de segurança.</small>
                    </div>
                    <span class="pill">Registo</span>
                </div>

                <nav>
                    <a href="index.php">Catálogo</a>
                    <a href="formLogin.php">Login</a>
                </nav>
            </div>

            <section class="card auth-card">
                <h2>Registo de Utilizador</h2>
                <p>Preencha os dados abaixo e confirme o código de segurança.</p>

                <form class="auth-form" action="processFormRegisto.php" method="post">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="username">Username</label>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                <?php echo $field_required; ?>
                                pattern="<?php echo $regex_username; ?>"
                                title="<?php echo $title_username; ?>"
                                minlength="<?php echo $minlength_username; ?>"
                                maxlength="<?php echo $maxlength_username; ?>"
                                autocomplete="username">
                        </div>

                        <div class="form-field">
                            <label for="email">Email</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                <?php echo $field_required; ?>
                                pattern="<?php echo $regex_email; ?>"
                                title="<?php echo $title_email; ?>"
                                maxlength="<?php echo $maxlength_email; ?>"
                                autocomplete="email">
                        </div>

                        <div class="form-field">
                            <label for="password">Password</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                <?php echo $field_required; ?>
                                pattern="<?php echo $regex_password; ?>"
                                title="<?php echo $title_password; ?>"
                                minlength="<?php echo $minlength_password; ?>"
                                maxlength="<?php echo $maxlength_password; ?>"
                                autocomplete="new-password">
                        </div>

                        <div class="form-field">
                            <label for="captcha">Código de Segurança</label>
                            <div class="captcha-preview">
                                <img src="captchaImage.php" alt="Captcha image">
                            </div>
                            <input
                                type="text"
                                id="captcha"
                                name="captcha"
                                <?php echo $field_required; ?>
                                pattern="<?php echo $regex_captcha; ?>"
                                title="<?php echo $title_captcha; ?>"
                                minlength="<?php echo $minlength_captcha; ?>"
                                maxlength="<?php echo $maxlength_captcha; ?>"
                                placeholder="Escreva o código acima">
                        </div>
                    </div>

                    <div class="form-actions">
                        <input type="submit" value="Registar">
                        <input type="reset" value="Limpar">
                    </div>
                </form>

                <p class="auth-footer"><a href="formLogin.php">Já tenho conta — fazer login</a></p>
            </section>
        </div>
    </body>
</html>
