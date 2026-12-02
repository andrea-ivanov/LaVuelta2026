"use strict"

class Etapa {
    #xml;

    constructor() {
        this.#xml = null;

        const input = document.getElementById("archivoXML");
        if (input) {
            input.addEventListener("charge", this.cargarArchivo.bind(this));
        }
    }

    // Aquí se lee el archivo cargado por el usuario en local usando API File
    cargarArchivo(event) {
        const file = event.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        lector.onload = () => { // onload (asíncrono) se ejecuta cuando FileReader termina de leer el archivo
            this.#xml = $.parseXML(reader.result); // texto plano del XML
            this.procesarXML();
        };

        reader.readAsText(file);
    }


}