<?php
// Conexión PDO a MySQL. Prepares nativos (sin emulación) para que los parámetros nunca se mezclen con el SQL.

// config.php puede estar en la raíz o en includes/.
// Ruta de config.php en la raíz del proyecto
$rutaConfigRaiz = dirname(__DIR__) . '/config.php';
// Ruta alternativa dentro de includes/
$rutaConfigIncludes = __DIR__ . '/config.php';

// Carga el que exista, empezando por la raíz
if (file_exists($rutaConfigRaiz)) {
    require_once $rutaConfigRaiz;
} elseif (file_exists($rutaConfigIncludes)) {
    require_once $rutaConfigIncludes;
}

// Valores por defecto de XAMPP si config.php no define alguno.
$dbHost    = defined('DB_HOST') ? DB_HOST : 'localhost';
$dbName    = defined('DB_NAME') ? DB_NAME : 'bookverse_db';
$dbUser    = defined('DB_USER') ? DB_USER : 'root';
$dbPass    = defined('DB_PASS') ? DB_PASS : '';
$dbCharset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';

// DSN: cadena que dice a PDO a qué servidor, base de datos y codificación conectarse
$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

// Opciones de la conexión
$opciones = [
    // Si una consulta falla, lanza una excepción en vez de devolver false
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    // Las filas se devuelven como arrays con el nombre de la columna
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Prepares nativos de MySQL: los datos nunca se mezclan con el SQL
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // Abre la conexión; $pdo queda disponible para todas las páginas
    $pdo = new PDO($dsn, $dbUser, $dbPass, $opciones);
} catch (PDOException $e) {
    // El detalle va al log; al usuario no se le muestran credenciales ni rutas.
    error_log("Error PDO en BookVerse: " . $e->getMessage());

    // Corta la página con un mensaje genérico
    die("Error al conectar con la base de datos. Por favor, asegúrese de haber importado 'docs/sql/schema.sql' y de que el servicio MySQL esté iniciado en XAMPP.");
}

/**
 * Devuelve la conexión PDO abierta al cargar este archivo.
 *
 * @return PDO
 */
function obtenerConexion(): PDO
{
    // $pdo se creó fuera de la función, así que se trae con global
    global $pdo;
    return $pdo;
}
