<?php
// Plantilla de configuración de la base de datos para BookVerse.
// Instrucciones:
// 1. Copia este archivo como 'config.php' en la raíz del proyecto.
// 2. Modifica los parámetros con las credenciales de tu servidor MySQL local.
// 3. 'config.php' está ignorado por Git para no exponer credenciales.

define('DB_HOST', 'localhost');
define('DB_NAME', 'bookverse_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// La ruta web del proyecto (BASE_URL) ya no se configura: se calcula sola en includes/auth.php.
