	<?php
	    $flags[] = FILTER_NULL_ON_FAILURE;

	    // O pedido AJAX fornece artista e título, que são os argumentos
	    // necessários para consultar o Web Service de letras.
	    $artist = filter_input(INPUT_GET, 'artist', FILTER_UNSAFE_RAW, $flags);
	    $title = filter_input(INPUT_GET, 'title', FILTER_UNSAFE_RAW, $flags);

	    if ($artist === null || $title === null) {
	        exit();
	    }

	    // O endpoint externo é lido do ficheiro de configuração para manter o
	    // serviço desacoplado do código da página.
	    $services = simplexml_load_file("services.xml");
	    $uri = $services->Locations->ServiceLocation[0];

	    include_once("CurlHelper.php");

	    // O PHP atua como proxy simples entre o browser e a API externa,
	    // devolvendo ao cliente a resposta JSON recebida.
	    $uriWithArgs = $uri . "/" . rawurlencode($artist) . "/" . rawurlencode($title);

    echo CurlHelper::perform_http_request("GET", $uriWithArgs);
?>
