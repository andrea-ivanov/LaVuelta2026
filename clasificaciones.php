<?php
declare(strict_types=1);
require_once 'php/controladorClasificaciones.php';
$controlador = new ControladorClasificaciones();
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>

<html lang="es">

<head>
    <!-- Datos que describen el documento -->
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Clasificaciones</title>

    <meta name="author" content="Andrea Ivanov" />
    <meta name="description" content="Documento clasificaciones.html del proyecto LaVuelta2026" />

    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <!--Enlace a las hojas de estilo-->
    <link rel="stylesheet" type="text/css" href="estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="estilo/layout.css" />

    <link rel="icon" href="multimedia/favicon.ico" />

    <script src="js/menu.js" defer></script>
    <script src="js/buscador.js" defer></script>
</head>

<body>
    <!-- contenido de clasificaciones.html  -->
    <header>
        <h1>
            <a href="index.html" title="Pagina principal">LaVuelta2026</a>
        </h1>
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
        <nav>
            <a href="index.html" title="Pagina principal">Inicio</a>
            <a href="ciclista.html" title="Información del ciclista 131 - Markel Beloki ">Ciclista</a>
            <a href="equipo.html"
                title="Información del equipo del ciclista seleccionado - EF EDUCATION - EASYPOST">Equipo</a>
            <a href="etapa.html" title="Etapa 6 de la vuelta ciclista 2026">Etapa</a>
            <a href="meteorologia.html" title="Meteorologia de la etapa">Meteorología</a>
            <a href="clasificaciones.php" title="Clasificaciones La Vuelta 2026"
                aria-current="page">Clasificaciones</a>
            <a href="juegos.html" title="Página de juegos">Juegos</a>
            <a href="ayuda.html" title="Sección de ayuda">Ayuda</a>
        </nav>
    </header>

    <!-- Herramientas -->
    <div>
        <search aria-label="Buscador">
            <label for="busqueda">
                <img src="multimedia/buscador.png" alt="icono lupa" width="16" height="16" />
            </label>
            <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar..." />
        </search>

        <a href="php/admin.php" title="Zona privada de administración">
            <img src="multimedia/admin.png" alt="icono admin" width="16" height="16" />
            Admin
        </a>
    </div>

    <nav aria-label="migas">
        <ol>
            <li><a href="index.html" title="Pagina principal">Inicio</a></li>
            <li>>></li>
            <li>Clasificaciones</li>
        </ol>
    </nav>

    <main>

        <?= $contenidoMain ?>

    </main>
    <footer>
        <p>Andrea Ivanov</p>
        <address>
            <a href="mailto:UO294530@uniovi.es">UO294530@uniovi.es</a>
        </address>
    </footer>
</body>



</html>