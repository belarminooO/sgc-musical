<?php
   $regex_email = "^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\\.[a-zA-Z]{2,}$";
   $regex_username = "^[a-zA-Z0-9_]{3,15}$";
   $regex_password = "^(?=.*[A-Za-z])(?=.*\\d)[A-Za-z\\d]{8,72}$";
   $regex_captcha = "^[a-fA-F0-9]{6}$";
   $regex_song_text = "^[A-Za-zÀ-ÖØ-öø-ÿ0-9][A-Za-zÀ-ÖØ-öø-ÿ0-9 ,.'()!?&:_-]{0,254}$";
   $regex_genre = "^[A-Za-zÀ-ÖØ-öø-ÿ0-9][A-Za-zÀ-ÖØ-öø-ÿ0-9 /&_-]{0,99}$";
   $regex_secondary_categories = "^[A-Za-zÀ-ÖØ-öø-ÿ0-9 ,;._'()/-]{0,255}$";

   $regex_email_pattern = "~" . $regex_email . "~";
   $regex_username_pattern = "~" . $regex_username . "~";
   $regex_password_pattern = "~" . $regex_password . "~";
   $regex_captcha_pattern = "~" . $regex_captcha . "~";
   $regex_song_text_pattern = "~" . $regex_song_text . "~u";
   $regex_genre_pattern = "~" . $regex_genre . "~u";
   $regex_secondary_categories_pattern = "~" . $regex_secondary_categories . "~u";

   $field_required = "required";

   $title_username = "O username deve ter entre 3 e 15 caracteres alfanumericos ou underscore.";
   $title_email = "Introduza um endereco de email valido.";
   $title_password = "A password deve ter entre 8 e 72 caracteres e incluir pelo menos uma letra e um numero.";
   $title_captcha = "Introduza os 6 caracteres mostrados na imagem.";
   $title_song_text = "Use letras, numeros e sinais simples como espaco, virgula, ponto, parentesis ou hifen.";
   $title_genre = "Use letras, numeros, espacos, barra, hifen ou &.";
   $title_secondary_categories = "Separe varias categorias com virgulas. Use apenas letras, numeros e sinais simples.";

   $minlength_username = 3;
   $maxlength_username = 15;
   $maxlength_email = 255;
   $minlength_password = 8;
   $maxlength_password = 72;
   $minlength_captcha = 6;
   $maxlength_captcha = 6;
   $minlength_song_text = 1;
   $maxlength_song_text = 255;
   $minlength_genre = 1;
   $maxlength_genre = 100;
   $maxlength_secondary_categories = 255;
   $regex_config_text = "^[A-Za-z0-9._:/ -]{1,128}$";
   $regex_config_text_pattern = "~" . $regex_config_text . "~";

   $title_review_text = "Escreva um comentario entre 1 e 1000 caracteres.";
   $title_config_text = "Use letras, numeros, espacos e sinais simples como ponto, hifen, underscore, dois pontos ou barra.";

   $minlength_review_text = 1;
   $maxlength_review_text = 1000;
   $min_port = 1;
   $max_port = 65535;
   $min_timeout = 1;
   $max_timeout = 120;
   $maxlength_config_text = 128;
   $maxlength_config_password = 255;
?>
