<?php
// Sesión, conexión y funciones de acceso
require_once __DIR__ . '/../includes/auth.php';

// Si ya ha entrado, no tiene sentido ver el login: a su página
redirigirSiAutenticado();

// Errores que se enseñarán encima del formulario
$errores = [];
// El correo escrito, para no tener que repetirlo si hay error
$email = '';
// Aviso verde (cuenta creada o sesión cerrada)
$mensajeExito = '';

// Mensajes que llegan por la URL desde el registro o el logout
if (isset($_GET['registro']) && $_GET['registro'] === 'exito') {
    $mensajeExito = "Cuenta creada. Ya puedes iniciar sesión.";
} elseif (isset($_GET['mensaje']) && $_GET['mensaje'] === 'sesion_cerrada') {
    $mensajeExito = "Has cerrado sesión.";
}

// Solo se procesa cuando se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lee los campos del formulario
    $email = trim((string)(filter_input(INPUT_POST, 'email') ?? ''));
    $password = (string)(filter_input(INPUT_POST, 'password') ?? '');
    // Página a la que quería ir antes de que le pidieran entrar
    $redirect = filter_input(INPUT_POST, 'redirect', FILTER_SANITIZE_URL);

    // Comprueba que estén rellenos y que el correo tenga buen formato
    if (empty($email) || empty($password)) {
        $errores[] = "Por favor, introduce tu correo electrónico y tu contraseña.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El formato del correo electrónico no es válido.";
    } else {
        try {
            // Busca el usuario por su correo
            $stmt = $pdo->prepare("SELECT id, nombre, email, password_hash, es_admin, fecha_registro
                                   FROM usuarios
                                   WHERE email = :email
                                   LIMIT 1");
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            // Existe y la contraseña coincide con el hash guardado
            if ($usuario && password_verify($password, $usuario['password_hash'])) {
                iniciarSesionUsuario($usuario);

                // El administrador va siempre a moderación
                if ((int)$usuario['es_admin'] === 1) {
                    header('Location: ../views/administration.php');
                    exit;
                }

                // El lector vuelve a la página que quería, si es del proyecto; si no, al catálogo
                if (!empty($redirect) && esRedireccionInterna($redirect) && strpos($redirect, 'administration.php') === false) {
                    header('Location: ' . $redirect);
                } else {
                    header('Location: ../views/catalog.php');
                }
                exit;
            } else {
                // Mismo mensaje para correo o contraseña mal: no damos pistas de qué cuentas existen
                $errores[] = "El correo electrónico o la contraseña no son correctos.";
            }
        } catch (PDOException $e) {
            error_log("Error en autenticación: " . $e->getMessage());
            $errores[] = "Ocurrió un error en el servidor. Inténtalo de nuevo más tarde.";
        }
    }
}

// redirect que llega por la URL, para mandarlo oculto en el formulario
$urlRedirect = filter_input(INPUT_GET, 'redirect', FILTER_SANITIZE_URL);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Inicia sesión en BookVerse y continúa organizando tus próximas lecturas.">
    <title>Iniciar sesión | BookVerse</title>
    <?php // Bootstrap, sus iconos y nuestros estilos ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css?v=<?= filemtime(__DIR__ . '/../assets/css/styles.css') ?>">
    <link rel="stylesheet" href="../assets/css/base/dark.css?v=<?= filemtime(__DIR__ . '/../assets/css/base/dark.css') ?>">
    <?php // El tema va primero, sin defer, para que no parpadee ?>
    <script src="../assets/js/theme.js?v=<?= filemtime(__DIR__ . '/../assets/js/theme.js') ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php // Validación del formulario en el navegador ?>
    <script type="module" src="../assets/js/form-validations.js?v=<?= filemtime(__DIR__ . '/../assets/js/form-validations.js') ?>"></script>
</head>
<body class="auth-page">
    <?php // Cabecera común ?>
    <?php include '../includes/navbar.php'; ?>

    <main class="auth-frame">
        <?php // Panel de bienvenida de la izquierda ?>
        <aside class="banner auth-welcome-panel">
            <div>
                <p class="eyebrow">BookVerse</p>
                <h1 class="page-title">Vuelve a tus listas de lectura.</h1>
                <p class="lead-text">Con tu cuenta puedes guardar libros en tus listas, escribir reseñas y proponer títulos nuevos.</p>
                <img src="../assets/img/logo.svg" alt="" aria-hidden="true">
            </div>
        </aside>

        <section class="auth-card" aria-labelledby="login-title">
            <a class="auth-back-link" href="../views/home.php">Volver al inicio</a>
            <h2 class="page-title" id="login-title">Inicia sesión</h2>
            <p class="lead-text">Usa el correo con el que te registraste.</p>

            <?php // Aviso verde, si lo hay ?>
            <?php if (!empty($mensajeExito)): ?>
                <div class="alert alert-success" role="alert">
                    <?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php // Lista de errores del servidor, si los hay ?>
            <?php if (!empty($errores)): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errores as $error): ?>
                            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php // novalidate: los avisos los da nuestro JavaScript, no el navegador ?>
            <form class="auth-form d-grid gap-2" action="login.php" method="post" novalidate>
                <?php // Campo oculto con la página a la que volver después de entrar ?>
                <?php if (!empty($urlRedirect)): ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($urlRedirect, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <?php // maxlength impide escribir más de lo que admite el servidor ?>
                <label class="form-label" for="email">Correo electrónico</label>
                <input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="150" placeholder="tu@correo.com" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>

                <label class="form-label" for="password">Contraseña</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" maxlength="72" placeholder="Escribe tu contraseña" required>

                <button class="btn btn-main" type="submit">Entrar</button>
            </form>
            <p class="register-link">¿Aún no tienes cuenta? <a href="register.php">Únete a BookVerse</a></p>
        </section>
    </main>
    <?php // Pie de página común ?>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
