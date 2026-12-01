<?php
// Conexión PDO a MySQL. Prepares nativos (sin emulación) para que los parámetros nunca se mezclen con el SQL.

// config.php puede estar en la raíz o en includes/.
$rutaConfigRaiz = dirname(__DIR__) . '/config.php';
$rutaConfigIncludes = __DIR__ . '/config.php';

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

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $opciones);
} catch (PDOException $e) {
    // El detalle va al log; al usuario no se le muestran credenciales ni rutas.
    error_log("Error PDO en BookVerse: " . $e->getMessage());

    die("Error al conectar con la base de datos. Por favor, asegúrese de haber importado 'docs/sql/schema.sql' y de que el servicio MySQL esté iniciado en XAMPP.");
}

/**
 * Devuelve la conexión PDO abierta al cargar este archivo.
 *
 * @return PDO
 */
function obtenerConexion(): PDO
{
    global $pdo;
    return $pdo;
}
