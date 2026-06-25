function GetXmlHttpObject() {
    // A função tenta primeiro a API moderna e mantém a compatibilidade
    // com navegadores antigos usados nas demonstrações da UC.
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
    // O pedido transporta artista e título para que o servidor construa a
    // chamada ao Web Service externo.
    var args = "artist=" + encodeURIComponent(artist) + "&title=" + encodeURIComponent(title);

    xmlHttp = GetXmlHttpObject();

    xmlHttp.open("GET", "getLyrics.php?" + args, true);

    // A resposta é tratada assincronamente para atualizar apenas a área da
    // letra, sem recarregar a página de detalhe.
    xmlHttp.onreadystatechange = CarregarLetraResposta;

    xmlHttp.send(null);
}

function CarregarLetraResposta() {
    if (xmlHttp.readyState === 4) {
        var data = JSON.parse(xmlHttp.responseText);

        // O serviço devolve JSON; quando existe a propriedade lyrics, o
        // texto é apresentado com quebras de linha convertidas em <br>.
        if (data.lyrics) {
            document.getElementById("lyrics").innerHTML = data.lyrics.replace(/\n/g, "<br>");
        } else {
            document.getElementById("lyrics").innerHTML = "Letra nao encontrada.";
        }
    }
}
