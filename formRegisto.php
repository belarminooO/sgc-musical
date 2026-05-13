<!DOCTYPE html>
<?php
    require_once( "Lib/lib.php" );
?>
<html>
    <head>
        <meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
        <title>Registo de Utilizador</title>
    </head>
    <body>
        <form action="processFormRegisto.php" method="post">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
            <br>
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
            <br>
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
            <br>
            <label for="captcha">Código de Segurança:</label><br>
            <img src="captchaImage.php" alt="Captcha image"><br>
            <input type="text" id="captcha" name="captcha" required placeholder="Escreva o código acima">
            <br><br>
            <input type="submit" value="Registar">
            <input type="reset"  value="Limpar">
        </form>

        <p><a href="formLogin.php">Já tenho conta — fazer login</a></p>
    </body>
</html>
