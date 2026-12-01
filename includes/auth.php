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

/**
 * Calcula la ruta web de la raíz del proyecto, por ejemplo "/BookVerse".
 * Se saca de la página que se está ejecutando y no de config.php, así funciona igual
 * en la carpeta de cada compañero. Se calcula una vez por petición y se guarda.
 *
 * @return string Ruta sin barra final, o cadena vacía si el proyecto está en la raíz del servidor.
 */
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

/**
 * Comprueba que una URL de redirección apunte dentro del proyecto.
 * Evita que un enlace como login.php?redirect=//otra-web.com mande al usuario fuera.
 *
 * @param string $url Ruta recibida en el parámetro redirect.
 * @return bool true si es una ruta del propio proyecto.
 */
function esRedireccionInterna(string $url): bool
{
    $base = obtenerBaseUrl() . '/';

    return str_starts_with($url, $base)
        && !str_starts_with($url, '//')
        && !str_contains($url, '\\');
}

/**
 * Guarda en la sesión los datos mínimos del usuario que acaba de entrar.
 * Antes cambia el identificador de sesión para evitar la fijación de sesión.
 *
 * @param array $usuario Fila de la tabla usuarios (id, nombre, email, es_admin, fecha_registro).
 * @return void
 */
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

/**
 * Cierra la sesión por completo: vacía los datos, caduca la cookie y destruye la sesión.
 *
 * @return void
 */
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

/**
 * Devuelve los datos del usuario con sesión iniciada.
 *
 * @return array|null Datos guardados en iniciarSesionUsuario(), o null si nadie ha entrado.
 */
function obtenerUsuarioAutenticado(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/**
 * Devuelve el id del usuario con sesión iniciada.
 *
 * @return int|null Id del usuario, o null si no hay sesión.
 */
function obtenerUsuarioIdSesion(): ?int
{
    $usuario = obtenerUsuarioAutenticado();
    return $usuario ? (int)$usuario['id'] : null;
}

/**
 * Indica si hay un usuario con sesión iniciada.
 *
 * @return bool
 */
function estaAutenticado(): bool
{
    return isset($_SESSION['usuario']) && is_array($_SESSION['usuario']) && !empty($_SESSION['usuario']['id']);
}

/**
 * Indica si el usuario con sesión es el administrador.
 *
 * @return bool false también cuando no hay sesión.
 */
function esAdmin(): bool
{
    return estaAutenticado() && !empty($_SESSION['usuario']['es_admin']);
}

/**
 * Protege las páginas de lector. Sin sesión manda al login (recordando a dónde quería ir);
 * si entra el administrador, lo devuelve a moderación porque no usa estas páginas.
 * Si redirige, corta la ejecución con exit.
 *
 * @param string|null $urlRetorno Página a la que volver después de iniciar sesión.
 * @return void
 */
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

/**
 * Protege el panel de moderación: sin sesión manda al login y a un lector, al catálogo.
 * Si redirige, corta la ejecución con exit.
 *
 * @return void
 */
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

/**
 * Para login y registro: quien ya tiene sesión no necesita verlos y se le manda a su página.
 *
 * @return void
 */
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

/**
 * Saca al administrador de las páginas de lector (catálogo y ficha) y lo lleva a moderación.
 * Los visitantes y los lectores pasan sin cambios.
 *
 * @return void
 */
function verificarAccesoPaginaPublica(): void
{
    $base = obtenerBaseUrl();

    if (esAdmin()) {
        header('Location: ' . $base . '/views/administration.php');
        exit;
    }
}
