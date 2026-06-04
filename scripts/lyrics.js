function GetXmlHttpObject() {
    try {
        return new XMLHttpRequest();
    } catch (e) {
    }

    try {
        return new ActiveXObject("Microsoft.XMLHTTP");
    } catch (e) {
    }

    alert("XMLHttpRequest not supported");
    return null;
}

var xmlHttp;

function CarregarLetra(artist, title) {
    var args = "artist=" + encodeURIComponent(artist) + "&title=" + encodeURIComponent(title);

    xmlHttp = GetXmlHttpObject();

    xmlHttp.open("GET", "getLyrics.php?" + args, true);

    xmlHttp.onreadystatechange = CarregarLetraResposta;

    xmlHttp.send(null);
}

function CarregarLetraResposta() {
    if (xmlHttp.readyState === 4) {
        var data = JSON.parse(xmlHttp.responseText);

        if (data.lyrics) {
            document.getElementById("lyrics").innerHTML = data.lyrics.replace(/\n/g, "<br>");
        } else {
            document.getElementById("lyrics").innerHTML = "Letra nao encontrada.";
        }
    }
}