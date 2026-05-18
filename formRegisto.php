<!DOCTYPE html>
<?php
    require_once( "Lib/lib.php" );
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
                <h1>Registo na Plataforma</h1>
                <p>
                    Crie a sua conta para interagir com o catálogo e preparar o acesso às funcionalidades futuras.
                </p>
            </header>

            <div class="topbar">
                <div>
                    <strong>Novo utilizador</strong>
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
                            <input type="text" id="username" name="username" required>
                        </div>

                        <div class="form-field">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required>
                        </div>

                        <div class="form-field">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required>
                        </div>

                        <div class="form-field">
                            <label for="captcha">Código de Segurança</label>
                            <div class="captcha-preview">
                                <img src="captchaImage.php" alt="Captcha image">
                            </div>
                            <input type="text" id="captcha" name="captcha" required placeholder="Escreva o código acima">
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
