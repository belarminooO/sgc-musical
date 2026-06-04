<?php
    $flags[] = FILTER_NULL_ON_FAILURE;

    $artist = filter_input(INPUT_GET, 'artist', FILTER_UNSAFE_RAW, $flags);
    $title = filter_input(INPUT_GET, 'title', FILTER_UNSAFE_RAW, $flags);

    if ($artist === null || $title === null) {
        exit();
    }

    $services = simplexml_load_file("services.xml");
    $uri = $services->Locations->ServiceLocation[0];

    include_once("CurlHelper.php");

    $uriWithArgs = $uri . "/" . rawurlencode($artist) . "/" . rawurlencode($title);

    echo CurlHelper::perform_http_request("GET", $uriWithArgs);
?>