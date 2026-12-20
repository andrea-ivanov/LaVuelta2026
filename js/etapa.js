"use strict";

class Etapa {
    #xml;

    constructor() {
        this.#xml = null;

        const input = document.getElementById("archivoXML");
        if (input) {
            input.addEventListener("change", this.cargarArchivo.bind(this));
        }
    }

    // unso API file para leer el XML local
    cargarArchivo(event) {
        const file = event.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = () => {
            this.#xml = $.parseXML(reader.result); // XML en texto plano a navegable con JQuery
            this.procesarXML();
        };

        reader.readAsText(file);
    }

    procesarXML() {
        if (!this.#xml) return;

        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();
        // cargador KML
        const cargador = new CargadorKML("xml/etapa.kml");
        cargador.leerArchivoKML();
        this.limpiarSelector();
    }

    actualizarTitulo() {
        const $xml = $(this.#xml);
        const numero = $xml.find("numero").text();
        const salida = $xml.find("salida").text();
        const llegada = $xml.find("llegada").text();
        const fecha = $xml.find("fecha").text();

        $("main > h2").text(`Etapa ${numero}: ${salida} a ${llegada} (${fecha})`);
    }

    generarInformacionGeneral() {
        const $xml = $(this.#xml);
        const longitud = $xml.find("longitud").text() + " " + $xml.find("longitud").attr("unidad");
        const desnivel = $xml.find("desnivel").text() + " " + $xml.find("desnivel").attr("unidad");

        const $ganador = $xml.find("clasificacionEtapa clasificado[posicion='1']");
        const nombreGanador = $ganador.attr("nombre");
        const tiempoGanador = $ganador.attr("tiempo");

        const $coordSalida = $xml.find("coordenadasSalida");
        const salidaTxt = `Lat: ${$coordSalida.attr("latitud")}°, Lon: ${$coordSalida.attr("longitud")}°, Alt: ${$coordSalida.attr("altitud")} m`;

        const $coordLlegada = $xml.find("coordenadasLlegada");
        const llegadaTxt = `Lat: ${$coordLlegada.attr("latitud")}°, Lon: ${$coordLlegada.attr("longitud")}°, Alt: ${$coordLlegada.attr("altitud")} m`;

        const $section = $("<section></section>");
        $section.append($("<h3></h3>").text("Datos"));

        const $ulDatos = $("<ul></ul>");
        $ulDatos.append($("<li></li>").html(`<strong>Longitud:</strong> ${longitud}`));
        $ulDatos.append($("<li></li>").html(`<strong>Desnivel:</strong> ${desnivel}`));
        $ulDatos.append($("<li></li>").html(`<strong>Ganador:</strong> ${nombreGanador} (${tiempoGanador})`));
        $ulDatos.append($("<li></li>").html(`<strong>Coordenadas salida:</strong> ${salidaTxt}`));
        $ulDatos.append($("<li></li>").html(`<strong>Coordenadas meta:</strong> ${llegadaTxt}`));
        $section.append($ulDatos);

        $section.append($("<h4></h4>").text("Referencias"));
        const $ulRefs = $("<ul></ul>");
        $xml.find("referencias referencia").each(function () {
            const textoCompleto = $(this).text().trim();
            const indiceUrl = textoCompleto.indexOf("http");
            if (indiceUrl !== -1) {
                const nombreRef = textoCompleto.substring(0, indiceUrl).trim();
                const urlRef = textoCompleto.substring(indiceUrl).trim();
                const $enlace = $("<a></a>")
                    .attr("href", urlRef)
                    .attr("target", "_blank")
                    .text(nombreRef || urlRef);
                $ulRefs.append($("<li></li>").append($enlace));
            } else {
                $ulRefs.append($("<li></li>").text(textoCompleto));
            }
        });
        $section.append($ulRefs);

        $("main").append($section);
    }

    generarClasificaciones() {
        const $xml = $(this.#xml);
        const $section = $("<section></section>");
        $section.append($("<h3></h3>").text("Clasificaciones"));

        $section.append($("<h4></h4>").text("Clasificación de la etapa"));
        const $olEtapa = $("<ol></ol>");
        $xml.find("clasificacionEtapa clasificado").each(function () {
            $olEtapa.append($("<li></li>").text(`${$(this).attr("nombre")} - ${$(this).attr("tiempo")} (+${$(this).attr("diferencia")})`));
        });
        $section.append($olEtapa);

        $section.append($("<h4></h4>").text("Clasificación general"));
        const $olGeneral = $("<ol></ol>");
        $xml.find("clasificacionGeneral clasificadoGeneral").each(function () {
            $olGeneral.append($("<li></li>").text(`${$(this).attr("nombre")} - ${$(this).attr("tiempo")} (+${$(this).attr("diferencia")})`));
        });
        $section.append($olGeneral);

        $section.append($("<h4></h4>").text("Clasificación por equipos"));
        const $olEquipos = $("<ol></ol>");
        $xml.find("clasificacionEquipos equipo").each(function () {
            $olEquipos.append($("<li></li>").text(`${$(this).attr("nombre")} - ${$(this).attr("tiempo")} (+${$(this).attr("diferencia")})`));
        });
        $section.append($olEquipos);

        $("main").append($section);
    }

    generarMultimedia() {
        const $xml = $(this.#xml);
        const $section = $("<section></section>");
        $section.append($("<h3></h3>").text("Multimedia"));

        $xml.find("galeriaFotos foto").each(function () {
            $section.append($("<img>").attr("src", $(this).attr("ruta")).attr("alt", $(this).text().trim()));
        });

        $xml.find("galeriaVideos video").each(function () {
            const $video = $("<video controls></video>");
            $video.append($("<source>").attr("src", $(this).attr("ruta")).attr("type", "video/mp4"));
            $section.append($video);
        });

        $xml.find("galeriaSonidos sonido").each(function () {
            const $audio = $("<audio controls></audio>");
            $audio.append($("<source>").attr("src", $(this).attr("ruta")).attr("type", "audio/mpeg"));
            $section.append($audio);
        });

        $("main").append($section);
    }

    generarAltimetria() {
        const $section = $("<section></section>");
        $section.append($("<h3></h3>").text("Altimetría"));
        $section.append(
            $("<img>")
                .attr("src", "xml/altimetria.svg")
                .attr("alt", "Gráfico de altimetría de la etapa")
        );
        $("main").append($section);
    }

    limpiarSelector() {
        $("label[for='archivoXML']").remove();
        $("#archivoXML").remove();
    }
}

const etapa = new Etapa();

class CargadorKML {
    #ruta_kml;
    #xml;
    #puntos_kml;
    #salida;

    constructor(ruta) {
        this.#ruta_kml = ruta;
        this.#xml = null;
        this.#puntos_kml = [];
        this.#salida = null;
    }

    async leerArchivoKML() {
        try {
            const respuesta = await fetch(this.#ruta_kml);
            if (!respuesta.ok) {
                throw new Error("No se pudo cargar el archivo KML: " + respuesta.status);
            }
            const textoKML = await respuesta.text();
            const parser = new DOMParser();
            this.#xml = parser.parseFromString(textoKML, "text/xml");

            this.procesarArchivoXML();
            this.insertarCapaKML();
        } catch (error) {
            console.error("Error al leer el KML: ", error);
        }
    }

    procesarArchivoXML() {
        if (!this.#xml) return;

        // <coordinates> contiene toda la ruta
        const nodoCoords = this.#xml.querySelector("LineString coordinates");
        if (!nodoCoords) return;

        const listaTexto = nodoCoords.textContent.trim().split(/\s+/);

        this.#puntos_kml = listaTexto.map((par) => {
            const partes = par.split(",");
            const lon = parseFloat(partes[0]);
            const lat = parseFloat(partes[1]);
            return [lat, lon];  // kml guarda (longitud, latitud) pero Leaflet [latitud, longitud]
        })

        if (this.#puntos_kml.length > 0) {
            this.#salida = this.#puntos_kml[0];
        }
    }

    // crea el encabezado <h3>, el <div> del mapa y dibuja el marcador y la línea en Leaflet
    insertarCapaKML() {
        if (!this.#salida || this.#puntos_kml.length === 0) return;

        const $h3 = $("<h3></h3>").text("Mapa dinámico");
        const $divMapa = $("<div></div>");
        $("main").append($h3, $divMapa);

        const mapa = L.map($divMapa[0]).setView(this.#salida, 10);  // zoom 10

        // mapas base de OpenStreetMap
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(mapa);

        // marcador punto de salida
        L.marker(this.#salida)
            .addTo(mapa)
            .bindPopup("Salida: Alcossebre (Etapa 6)")
            .openPopup();

        // línea roja conectando todos los puntos
        const ruta = L.polyline(this.#puntos_kml, {
            color: "red",
            weight: 4
        }).addTo(mapa);

        // ajuste de encuadre
        mapa.fitBounds(ruta.getBounds());
    }
}