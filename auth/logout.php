<?php
// Carga la sesión y las funciones de acceso
require_once __DIR__ . '/../includes/auth.php';
// Vacía y destruye la sesión
cerrarSesionUsuario();

// Vuelve al login con el aviso de sesión cerrada
header('Location: login.php?mensaje=sesion_cerrada');
exit;
