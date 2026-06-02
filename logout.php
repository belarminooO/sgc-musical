<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Fechar a sessão atual.
    session_destroy();
?>
<!DOCTYPE html>
<html>
    <head>
        <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="refresh" content="2; URL=formLogin.php">
        <title>Logout</title>
        <link rel="stylesheet" href="styles.css">
    </head>
    <body>
        <div class="page-shell auth-shell">
            <section class="card message-card">
                <h2>Sessão terminada</h2>
                <p>Terminou a sessão com sucesso. Será redirecionado para a página de login.</p>
                <a class="button-secondary" href="formLogin.php">Ir já para o login</a>
            </section>
        </div>
    </body>
</html>
