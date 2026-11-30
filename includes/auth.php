<?php
// Sesión y control de acceso. Se incluye al principio de todas las páginas.

if (session_status() === PHP_SESSION_NONE) {
    // SameSite=Lax: el navegador no envía la cookie en formularios POST de otras webs (CSRF).
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Ruta web de la raíz del proyecto (por ejemplo "/BookVerse"), calculada a partir de la página que se
// está ejecutando. No depende de config.php, así funciona en cualquier carpeta de cada compañero.
function obtenerBaseUrl(): string
{
    static $base = null;

    if ($base === null) {
        $raizProyecto = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $carpetaPagina = str_replace('\\', '/', realpath(dirname($_SERVER['SCRIPT_FILENAME'])));

        // Niveles entre la página y la raíz: 0 para index.php, 1 para views/ y auth/
        $relativa = trim(substr($carpetaPagina, strlen($raizProyecto)), '/');
        $niveles = $relativa === '' ? 0 : substr_count($relativa, '/') + 1;

        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'], $niveles + 1)), '/');
    }

    return $base;
}

// Solo rutas de este proyecto: "//otra-web.com" o "/\otra-web.com" saldrían fuera.
function esRedireccionInterna(string $url): bool
{
    $base = obtenerBaseUrl() . '/';

    return str_starts_with($url, $base)
        && !str_starts_with($url, '//')
        && !str_contains($url, '\\');
}

// Regenerar el ID al iniciar sesión evita la fijación de sesión.
function iniciarSesionUsuario(array $usuario): void
{
    session_regenerate_id(true);

    $_SESSION['usuario'] = [
        'id'             => (int)$usuario['id'],
        'nombre'         => (string)$usuario['nombre'],
        'email'          => (string)$usuario['email'],
        'es_admin'       => (int)$usuario['es_admin'] === 1,
        'fecha_registro' => (string)($usuario['fecha_registro'] ?? '')
    ];
}

function cerrarSesionUsuario(): void
{
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}

function obtenerUsuarioAutenticado(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function obtenerUsuarioIdSesion(): ?int
{
    $usuario = obtenerUsuarioAutenticado();
    return $usuario ? (int)$usuario['id'] : null;
}

function estaAutenticado(): bool
{
    return isset($_SESSION['usuario']) && is_array($_SESSION['usuario']) && !empty($_SESSION['usuario']['id']);
}

function esAdmin(): bool
{
    return estaAutenticado() && !empty($_SESSION['usuario']['es_admin']);
}

// El administrador no usa las páginas de lector, así que se le manda a moderación.
function exigirSesion(?string $urlRetorno = null): void
{
    $base = obtenerBaseUrl();

    if (!estaAutenticado()) {
        $param = $urlRetorno ? '?redirect=' . urlencode($urlRetorno) : '';
        header('Location: ' . $base . '/auth/login.php' . $param);
        exit;
    }

    if (esAdmin()) {
        header('Location: ' . $base . '/views/administration.php');
        exit;
    }
}

function exigirAdmin(): void
{
    $base = obtenerBaseUrl();

    if (!estaAutenticado()) {
        header('Location: ' . $base . '/auth/login.php');
        exit;
    }

    if (!esAdmin()) {
        header('Location: ' . $base . '/views/catalog.php');
        exit;
    }
}

// Para login y registro: quien ya tiene sesión no necesita verlos.
function redirigirSiAutenticado(): void
{
    $base = obtenerBaseUrl();

    if (estaAutenticado()) {
        if (esAdmin()) {
            header('Location: ' . $base . '/views/administration.php');
        } else {
            header('Location: ' . $base . '/views/catalog.php');
        }
        exit;
    }
}

// El administrador solo usa el panel de moderación.
function verificarAccesoPaginaPublica(): void
{
    $base = obtenerBaseUrl();

    if (esAdmin()) {
        header('Location: ' . $base . '/views/administration.php');
        exit;
    }
}
