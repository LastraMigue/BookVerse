<?php
require_once __DIR__ . '/../includes/auth.php';

redirigirSiAutenticado();

$errores = [];
$nombre = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim((string)(filter_input(INPUT_POST, 'nombre') ?? ''));
    $email = trim((string)(filter_input(INPUT_POST, 'email') ?? ''));
    $password = (string)(filter_input(INPUT_POST, 'password') ?? '');
    $confirmPassword = (string)(filter_input(INPUT_POST, 'confirm_password') ?? '');
    $terms = filter_input(INPUT_POST, 'terms') !== null;

    if (empty($nombre)) {
        $errores[] = "Por favor, introduce tu nombre.";
    } elseif (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 30) {
        $errores[] = "El nombre debe tener entre 2 y 30 caracteres.";
    }

    if (empty($email)) {
        $errores[] = "El correo electrónico es obligatorio.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El formato del correo electrónico no es válido.";
    } elseif (mb_strlen($email) > 150) {
        $errores[] = "El correo electrónico no puede superar los 150 caracteres.";
    }

    if (empty($password)) {
        $errores[] = "La contraseña es obligatoria.";
    } elseif (mb_strlen($password) < 8) {
        $errores[] = "La contraseña debe tener al menos 8 caracteres.";
    } elseif (strlen($password) > 72) {
        $errores[] = "La contraseña no puede superar los 72 caracteres.";
    }

    if ($password !== $confirmPassword) {
        $errores[] = "Las contraseñas no coinciden.";
    }

    if (!$terms) {
        $errores[] = "Debes aceptar que guardemos tu nombre y tu correo para crear la cuenta.";
    }

    if (empty($errores)) {
        try {
            $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email LIMIT 1");
            $stmtCheck->execute([':email' => $email]);
            if ($stmtCheck->fetch()) {
                $errores[] = "Ya existe una cuenta registrada con este correo electrónico.";
            }
        } catch (PDOException $e) {
            error_log("Error al verificar email duplicado: " . $e->getMessage());
            $errores[] = "Error temporal del servidor. Inténtalo más tarde.";
        }
    }

    if (empty($errores)) {
        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // SEGURIDAD: es_admin forzado a 0 siempre
            $sql = "INSERT INTO usuarios (nombre, email, password_hash, es_admin, fecha_registro)
                    VALUES (:nombre, :email, :password_hash, 0, CURRENT_TIMESTAMP)";

            $stmtInsert = $pdo->prepare($sql);
            $stmtInsert->execute([
                ':nombre'        => $nombre,
                ':email'         => $email,
                ':password_hash' => $passwordHash
            ]);

            header('Location: login.php?registro=exito');
            exit;
        } catch (PDOException $e) {
            error_log("Error al registrar usuario: " . $e->getMessage());
            $errores[] = "No se pudo crear la cuenta debido a un error del servidor.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Crea tu cuenta en BookVerse para guardar libros y organizar tus lecturas.">
    <title>Crear cuenta | BookVerse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css?v=<?= filemtime(__DIR__ . '/../assets/css/styles.css') ?>">
    <link rel="stylesheet" href="../assets/css/base/dark.css?v=<?= filemtime(__DIR__ . '/../assets/css/base/dark.css') ?>">
    <script src="../assets/js/theme.js?v=<?= filemtime(__DIR__ . '/../assets/js/theme.js') ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module" src="../assets/js/form-validations.js?v=<?= filemtime(__DIR__ . '/../assets/js/form-validations.js') ?>"></script>
</head>
<body class="auth-page">
    <?php include '../includes/navbar.php'; ?>

    <main class="auth-frame register-frame">
        <aside class="banner auth-welcome-panel">
            <div>
                <p class="eyebrow">BookVerse</p>
                <h1 class="page-title">Guarda tus lecturas y propón libros nuevos.</h1>
                <p class="lead-text">Con una cuenta puedes tener listas de lectura, escribir reseñas y enviar propuestas al moderador.</p>
                <img src="../assets/img/logo.svg" alt="" aria-hidden="true">
            </div>
        </aside>

        <section class="auth-card" aria-labelledby="register-title">
            <a class="auth-back-link" href="../views/home.php">Volver al inicio</a>
            <h2 class="page-title" id="register-title">Crea tu cuenta</h2>
            <p class="lead-text">Solo necesitas tu nombre, un correo y una contraseña de al menos 8 caracteres.</p>

            <?php if (!empty($errores)): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errores as $error): ?>
                            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="auth-form d-grid gap-2" action="register.php" method="post" novalidate>
                <label class="form-label" for="name">Nombre</label>
                <input class="form-control" id="name" name="nombre" type="text" autocomplete="name" minlength="2" maxlength="30" placeholder="Tu nombre" value="<?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?>" required>

                <label class="form-label" for="email">Correo electrónico</label>
                <input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="150" placeholder="tu@correo.com" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>

                <label class="form-label" for="password">Contraseña</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Al menos 8 caracteres" required>

                <label class="form-label" for="password-confirm">Confirma tu contraseña</label>
                <input class="form-control" id="password-confirm" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Repite tu contraseña" required>

                <label class="consent-option" for="terms">
                    <input class="form-check-input" id="terms" type="checkbox" name="terms" required>
                    <span>Acepto que BookVerse guarde mi nombre y mi correo para gestionar mi cuenta.</span>
                </label>
                <button class="btn btn-main" type="submit">Crear cuenta</button>
            </form>
            <p class="register-link">¿Ya tienes una cuenta? <a href="login.php">Inicia sesión</a></p>
        </section>
    </main>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
