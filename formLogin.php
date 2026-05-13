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
        <title>Login</title>
    </head>

    <body>
        <form action="processFormLogin.php" method="POST">
            <table>
                <tr>
                    <td>Username</td>
                    <td><input type="text" name="username" placeholder="Introduza o seu username"></td>
                </tr>
                <tr>
                    <td>Password</td>
                    <td><input type="password" name="password" placeholder="Introduza a sua password"></td>
                </tr>
            </table>

            <input type="submit" value="Login"> <input type="reset" value="Limpar">
        </form>

        <p><a href="formRegisto.php">Não tenho conta — registar</a></p>
    </body>
</html>
