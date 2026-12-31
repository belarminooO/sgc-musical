<?php
/*
 * Testes sem base de dados: php tests/securityTest.php
 */

$_SERVER["CONTEXT_DOCUMENT_ROOT"] = __DIR__;
$_SERVER["SCRIPT_NAME"] = "/sgc/index.php";
$_SERVER["HTTP_HOST"] = "localhost";

ob_start();
$root = dirname(__DIR__);
chdir($root);
require_once("$root/Lib/lib.php");
require("$root/vars.php");

$results = array();

function check($name, $condition) {
    global $results;
    $results[$name] = $condition;
}

// Token CSRF
$token = getCsrfToken();
check("o token tem 64 caracteres", strlen($token) == 64);
check("o token mantem-se na sessao", $token === getCsrfToken());
check("token certo aceite", isCsrfTokenValid($token));
check("token errado recusado", !isCsrfTokenValid("abc"));
check("token em falta recusado", !isCsrfTokenValid(null));
check("token em array recusado", !isCsrfTokenValid(array($token)));
check("campo do formulario", strpos(csrfField(), $token) !== false);

// Papeis
$_SESSION['role'] = "utilizador";
check("utilizador nao gere conteudos", !canCurrentUserManageContents());
$_SESSION['role'] = "simpatizante";
check("simpatizante gere conteudos", canCurrentUserManageContents());
check("simpatizante nao e administrador", !userHasRole("administrador"));

// Endereco da aplicacao
check("url base", getAppBaseUrl() == "http://localhost/sgc/");

// Validacao dos formularios
check("username valido", preg_match($regex_username_pattern, "belarmino") === 1);
check("username com html recusado", preg_match($regex_username_pattern, "<b>x</b>") === 0);

// Todos os formularios POST autenticados levam o token e os destinos verificam-no
foreach (glob("$root/process*.php") as $file) {
    $name = basename($file);
    if ($name == "processFormLogin.php" || $name == "processFormRegisto.php") {
        continue;
    }
    check("$name verifica o token", strpos(file_get_contents($file), "requireValidPost(") !== false);
}

foreach (glob("$root/*.php") as $file) {
    $html = file_get_contents($file);
    $name = basename($file);
    if ($name == "formLogin.php" || $name == "formRegisto.php") {
        continue;
    }
    $forms = preg_match_all("/<form[^>]*method=[\"']post/i", $html);
    check("$name envia o token", $forms == substr_count($html, "csrfField()"));
    check("$name nao altera dados por GET", preg_match("/href=[\"']process/", $html) === 0);
}

// O hash guardado nao pode servir de password
$hash = password_hash("Teste-123", PASSWORD_DEFAULT);
check("password certa aceite", isPasswordCorrect("Teste-123", $hash));
check("password errada recusada", !isPasswordCorrect("teste-123", $hash));
check("hash guardado recusado como password", !isPasswordCorrect($hash, $hash));
check("texto simples guardado recusado", !isPasswordCorrect("PASSWORD_HASH", "PASSWORD_HASH"));

ob_end_clean();
$failed = 0;

foreach ($results as $name => $ok) {
    if (!$ok) {
        echo "FALHOU - $name\n";
        $failed++;
    }
}

echo (count($results) - $failed) . " de " . count($results) . " testes passaram\n";
exit($failed > 0 ? 1 : 0);
