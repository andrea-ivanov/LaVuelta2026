<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Declaración de atributos de la clase */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        /* Inicialización de los atributos de la clase */
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        $conexion = null;
        try {
            $sql = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            if (!$conexion->multi_query($sql)) {
                throw new Exception("Error al crear la base de datos: " . $conexion->error);
            }
            // libero conexión -> consumo resultados pendientes
            while ($conexion->more_results() && $conexion->next_result()) {
            }

            return "Base de datos '{$this->database}' creada correctamente.";
        } catch (Exception $e) {
            return "Error en crearBaseDatos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $conexion = null;
        try {
            $sql = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            if (!$conexion->multi_query($sql)) {
                throw new Exception("Error al borrar la base de datos: " . $conexion->error);
            }
            while ($conexion->more_results() && $conexion->next_result()) {
            }

            return "Base de datos '{$this->database}' borrada correctamente.";
        } catch (Exception $e) {
            return "Error en borrarBaseDatos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }
    
    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;
        try {
            $sql = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            if (!$conexion->multi_query($sql)) {
                throw new Exception("Error al inicializar la base de datos: " . $conexion->error);
            }
            while ($conexion->more_results() && $conexion->next_result()) {
            }

            return "Base de datos '{$this->database}' reinicializada correctamente.";
        } catch (Exception $e) {
            return "Error en inicializarBaseDatos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                // reactivación claves foraneas
                $conexion->query("SET FOREIGN_KEY_CHECKS = 1;");
                $conexion->close();
            }
        }
    }
    
    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $conexion = null;
        $stmt = null;
        $archivo = null;
        try {
            $rutaCSV = __DIR__ . "/etapas.csv";
            if (!file_exists($rutaCSV)) {
                throw new Exception("No se encuentra el archivo '$rutaCSV'.");
            }

            // script SQL y conexión a base de datos
            $sql = $this->leerScriptSQL("insertarEtapa.sql");
            $conexion = $this->conectarBaseDatos();
            $stmt = $conexion->prepare($sql);

            $archivo = fopen($rutaCSV, "r");
            if ($archivo === false) {
                throw new Exception("No se pudo abrir '$rutaCSV'.");
            }
            fgetcsv($archivo, 0, ";", '"', "");

            $insertadas = 0;
            while (($fila = fgetcsv($archivo, 0, ";", '"', "")) !== false) {
                if (count($fila) < 5) {
                    continue;
                }
                $etapa      = (int) trim($fila[0]);
                $fecha      = trim($fila[1]);
                $salida     = trim($fila[2]);
                $llegada    = trim($fila[3]);
                $kilometros = (float) str_replace([" km", ","], ["", "."], trim($fila[4]));

                // i = int, s = string, d = double
                $stmt->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);
                $stmt->execute();
                $insertadas++;
            }

            return "Se han cargado $insertadas etapas desde etapas.csv.";
        } catch (Exception $e) {
            return "Error en cargarCSV: " . $e->getMessage();
        } finally {
            if ($archivo !== null && $archivo !== false) {
                fclose($archivo);
            }
            if ($stmt !== null) {
                $stmt->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $conexion = null;
        $stmtEquipo = null;
        $stmtCorredor = null;
        try {
            $rutaJSON = __DIR__ . "/../js/lavuelta.json";
            if (!file_exists($rutaJSON)) {
                throw new Exception("No se encuentra el archivo '$rutaJSON'.");
            }

            $contenido = file_get_contents($rutaJSON);
            $datos = json_decode($contenido, true);
            if ($datos === null || !isset($datos['equipos'])) {
                throw new Exception("Error al decodificar el archivo JSON.");
            }

            $sqlEquipo   = $this->leerScriptSQL("insertarEquipo.sql");
            $sqlCorredor = $this->leerScriptSQL("insertarCorredor.sql");

            $conexion     = $this->conectarBaseDatos();
            $stmtEquipo   = $conexion->prepare($sqlEquipo);
            $stmtCorredor = $conexion->prepare($sqlCorredor);

            $idEquipo = 1;
            $totalEquipos = 0;
            $totalCorredores = 0;

            foreach ($datos['equipos'] as $equipo) {
                $codigoUci    = trim($equipo['codigo_uci']);
                $nombreEquipo = trim($equipo['nombre']);

                // IDs secuenciales
                $stmtEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $stmtEquipo->execute();
                $totalEquipos++;

                foreach ($equipo['corredores'] as $corredor) {
                    $dorsal       = (int) $corredor['dorsal'];
                    $nombre       = trim($corredor['nombre'] . " " . $corredor['apellidos']);
                    // codigos con 3 caracteres
                    $nacionalidad = trim($corredor['nacionalidad_codigo']);

                    $stmtCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);
                    $stmtCorredor->execute();
                    $totalCorredores++;
                }

                $idEquipo++;
            }

            return "Se han cargado $totalEquipos equipos y $totalCorredores corredores desde lavuelta.json.";
        } catch (Exception $e) {
            return "Error en cargarJSON: " . $e->getMessage();
        } finally {
            if ($stmtCorredor !== null) {
                $stmtCorredor->close();
            }
            if ($stmtEquipo !== null) {
                $stmtEquipo->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $conexion = null;
        $stmt = null;
        try {
            $rutaXML = __DIR__ . "/abandonos.xml";
            if (!file_exists($rutaXML)) {
                throw new Exception("No se encuentra el archivo '$rutaXML'.");
            }

            $contenido = file_get_contents($rutaXML);
            $xml = new SimpleXMLElement($contenido);

            $sql = $this->leerScriptSQL("insertarAbandono.sql");
            $conexion = $this->conectarBaseDatos();
            $stmt = $conexion->prepare($sql);

            $insertados = 0;
            foreach ($xml->etapa as $etapaNodo) {
                $numEtapa = (int) $etapaNodo['numero'];
                foreach ($etapaNodo->abandono as $abandonoNodo) {
                    $dorsal = (int) $abandonoNodo['dorsal'];
                    $motivo = trim((string) $abandonoNodo);

                    $stmt->bind_param("iis", $dorsal, $numEtapa, $motivo);
                    $stmt->execute();
                    $insertados++;
                }
            }

            return "Se han cargado $insertados abandonos desde abandonos.xml.";
        } catch (Exception $e) {
            return "Error en cargarXML: " . $e->getMessage();
        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la información de la etapa 21 desde el fichero etapa21.csv y la devuelve */
            $archivo = null;
            $corredores = [];
            try {
                $rutaCSV = __DIR__ . "/etapa21.csv";
                if (!file_exists($rutaCSV)) {
                    throw new Exception("No se encuentra el archivo '$rutaCSV'.");
                }
                $archivo = fopen($rutaCSV, "r");
                if ($archivo === false) {
                    throw new Exception("No se pudo abrir '$rutaCSV'.");
                }
                // Saltamos la cabecera del CSV
                fgetcsv($archivo, 0, ";", '"', "");

                while (($fila = fgetcsv($archivo, 0, ";", '"', "")) !== false) {
                    if (count($fila) < 8) {
                        continue;
                    }
                    $corredores[] = new Corredor(
                        trim($fila[0]),
                        trim($fila[1]),
                        trim($fila[2]),
                        trim($fila[3]),
                        trim($fila[4]),
                        trim($fila[5]),
                        trim($fila[6]),
                        trim($fila[7])
                    );
                }
                return $corredores;
            } finally {
                if ($archivo !== null && $archivo !== false) {
                    fclose($archivo);
                }
            }
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }
    
    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        // evito timeout
        set_time_limit(0);

        $conexion = null;
        $stmt = null;
        try {
            $conexion = $this->conectarBaseDatos();

            // vacio tabla clasificacion_etapa
            $sqlVaciar = $this->leerScriptSQL("vaciarClasificacionEtapa.sql");
            $conexion->query($sqlVaciar);

            $sqlInsertar = $this->leerScriptSQL("insertarClasificacionEtapa.sql");
            $stmt = $conexion->prepare($sqlInsertar);

            $totalRegistros = 0;
            for ($num = 1; $num <= $etapa; $num++) {
                $corredores = $this->descargarDatosEtapa($num);
                foreach ($corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    // sin datos -> scraper devuelve 0 = los salto
                    if ($dorsal <= 0) {
                        continue;
                    }
                    $posicion = (int) $corredor->puesto;
                    $tiempo   = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonif    = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penal    = $this->tiempoEnSegundos($corredor->penalizacion);

                    $stmt->bind_param("iiiiii", $num, $dorsal, $posicion, $tiempo, $bonif, $penal);
                    $stmt->execute();
                    $totalRegistros++;
                }
            }

            return "Se han cargado $totalRegistros registros de clasificación hasta la etapa $etapa.";
        } catch (Exception $e) {
            return "Error en obtenerClasificacionEtapas: " . $e->getMessage();
        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }
    
    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();

            $sqlUltima = $this->leerScriptSQL("consultarUltimaEtapa.sql");
            $resultado = $conexion->query($sqlUltima);
            $fila = $resultado->fetch_assoc();
            $etapaActual = (int) ($fila['ultima'] ?? 0);

            if ($etapaActual === 0) {
                return [
                    'etapaActual' => 0,
                    'infoEtapa'   => '',
                    'etapa'       => [],
                    'general'     => [],
                    'equipos'     => []
                ];
            }

            return [
                'etapaActual' => $etapaActual,
                'infoEtapa'   => $this->obtenerInfoEtapa($conexion, $etapaActual),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion, $etapaActual),
                'general'     => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                'equipos'     => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
            ];
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $stmt = null;
        try {
            $sql = $this->leerScriptSQL("consultarInfoEtapa.sql");
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("i", $etapa);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $fila = $resultado->fetch_assoc();

            if (!$fila) {
                return "";
            }

            // Convertimos la fecha de MySQL (YYYY-MM-DD) al formato dd/mm/aaaa
            $fechaFormateada = date("d/m/Y", strtotime($fila['fecha']));
            return "{$fila['salida']} > {$fila['llegada']} - {$fechaFormateada}";
        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
        }
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $stmt = null;
        try {
            $sql = $this->leerScriptSQL("consultarClasificacionEtapa.sql");
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("i", $etapa);
            $stmt->execute();
            $resultado = $stmt->get_result();

            $clasificacion = [];
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => (int) $fila['posicion'],
                    'dorsal'       => (int) $fila['dorsal'],
                    'ciclista'     => $fila['ciclista'],
                    'nacionalidad' => $fila['nacionalidad'],
                    'equipo'       => $fila['equipo'],
                    'tiempo'       => $fila['tiempo']
                ];
            }

            return $clasificacion;
        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
        }
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $stmt = null;
        try {
            $sql = $this->leerScriptSQL("consultarClasificacionGeneral.sql");
            $stmt = $conexion->prepare($sql);
            
            $stmt->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $stmt->execute();
            $resultado = $stmt->get_result();

            $clasificacion = [];
            $posicion = 1;
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => $posicion++,
                    'dorsal'       => (int) $fila['dorsal'],
                    'ciclista'     => $fila['ciclista'],
                    'nacionalidad' => $fila['nacionalidad'],
                    'equipo'       => $fila['equipo'],
                    'tiempo'       => $fila['tiempo_total']
                ];
            }

            return $clasificacion;
        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
        }
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $stmt = null;
        try {
            $sql = $this->leerScriptSQL("consultarClasificacionEquipos.sql");
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("i", $hastaEtapa);
            $stmt->execute();
            $resultado = $stmt->get_result();

            $tiemposPorEquipoEtapa = [];
            $infoEquipos = [];

            while ($fila = $resultado->fetch_assoc()) {
                $idEquipo = (int) $fila['id_equipo'];
                $numEtapa = (int) $fila['etapa'];

                if (!isset($infoEquipos[$idEquipo])) {
                    $infoEquipos[$idEquipo] = [
                        'codigo_uci' => $fila['codigo_uci'],
                        'equipo'     => $fila['equipo']
                    ];
                }

                $tiemposPorEquipoEtapa[$idEquipo][$numEtapa][] = (int) $fila['tiempo_segundos'];
            }

            // suma de 3 mejores tiempos de cada etapa para cada equipo
            $totales = [];
            foreach ($tiemposPorEquipoEtapa as $idEquipo => $etapas) {
                $totalSegundos = 0;
                foreach ($etapas as $tiempos) {
                    $tresMejores = array_slice($tiempos, 0, 3);
                    $totalSegundos += array_sum($tresMejores);
                }

                $totales[] = [
                    'codigo_uci'     => $infoEquipos[$idEquipo]['codigo_uci'],
                    'equipo'         => $infoEquipos[$idEquipo]['equipo'],
                    'total_segundos' => $totalSegundos
                ];
            }

            usort($totales, fn($a, $b) => $a['total_segundos'] <=> $b['total_segundos']);

            // HH:MM:SS
            $clasificacion = [];
            $posicion = 1;
            foreach ($totales as $item) {
                $seg = $item['total_segundos'];
                $horas = intdiv($seg, 3600);
                $mins  = intdiv($seg % 3600, 60);
                $segs  = $seg % 60;

                $clasificacion[] = [
                    'posicion'   => $posicion++,
                    'codigo_uci' => $item['codigo_uci'],
                    'equipo'     => $item['equipo'],
                    'tiempo'     => sprintf("%02d:%02d:%02d", $horas, $mins, $segs)
                ];
            }

            return $clasificacion;
        } finally {
            if ($stmt !== null) {
                $stmt->close();
            }
        }
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
