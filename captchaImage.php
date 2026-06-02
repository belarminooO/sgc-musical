<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Gerar o código e guardá-lo em sessão para validação posterior.
    $captchaCode = substr(md5(uniqid(rand(), true)), 0, 6);
    $_SESSION['captcha'] = $captchaCode;

    $height = 40;
    $width = 120;
    $image = imagecreate($width, $height);

    $background = imagecolorallocate($image, 240, 240, 240);
    $textColor = imagecolorallocate($image, 0, 0, 150);
    $noiseColor = imagecolorallocate($image, 150, 150, 150);

    // Adicionar ruído simples para dificultar leitura automática.
    for($i=0; $i<150; $i++) {
        imagesetpixel($image, rand(0, $width), rand(0, $height), $noiseColor);
    }

    // Escrever o texto no centro aproximado da imagem.
    imagestring($image, 5, 30, 12, $captchaCode, $textColor);

    header('Content-Type: image/png');
    imagepng($image);
    imagedestroy($image);
?>
