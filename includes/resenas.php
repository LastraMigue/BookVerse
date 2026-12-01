<?php
// Reseñas: una por usuario y libro, solo sobre libros publicados.

// Necesita la conexión $pdo
require_once __DIR__ . '/conexion.php';

/**
 * Reseñas de un libro con el nombre de quien las escribió, de la más reciente a la más antigua.
 *
 * @param PDO $pdo
 * @param int $libroId
 * @return array Filas de reseñas sin escapar (ver escaparResenasParaVista()).
 */
function obtenerResenasPorLibro(PDO $pdo, int $libroId): array
{
    try {
        // Reseñas del libro unidas con el nombre de su autor, de la más nueva a la más antigua
        $sql = "SELECT r.id, r.libro_id, r.usuario_id, r.valoracion, r.texto, r.fecha, 
                       u.nombre AS usuario_nombre
                FROM resenas r
                INNER JOIN usuarios u ON r.usuario_id = u.id
                WHERE r.libro_id = :libro_id
                ORDER BY r.fecha DESC";

        // Prepara la consulta, le pasa el id y devuelve todas las filas
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':libro_id' => $libroId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Si falla, se apunta en el log y se devuelve la lista vacía
        error_log("Error al obtener reseñas del libro {$libroId}: " . $e->getMessage());
        return [];
    }
}

/**
 * Media de puntuaciones y número de reseñas de un libro. La media no se guarda en la
 * base de datos: se calcula cada vez con AVG para que nunca se quede desfasada.
 *
 * @param PDO $pdo
 * @param int $libroId
 * @return array ['total' => int, 'media' => float|null]
 */
function obtenerMediaValoracion(PDO $pdo, int $libroId): array
{
    try {
        // Cuenta las reseñas y calcula la media redondeada a un decimal
        $sql = "SELECT COUNT(*) AS total, 
                       ROUND(AVG(valoracion), 1) AS media 
                FROM resenas 
                WHERE libro_id = :libro_id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':libro_id' => $libroId]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        // Convierte los valores: total a número entero y media a decimal (o null si no hay reseñas)
        return [
            'total' => (int)($resultado['total'] ?? 0),
            'media' => $resultado['media'] !== null ? (float)$resultado['media'] : null
        ];
    } catch (PDOException $e) {
        error_log("Error al calcular media de libro {$libroId}: " . $e->getMessage());
        return ['total' => 0, 'media' => null];
    }
}

/**
 * Busca la reseña que un usuario ha escrito sobre un libro.
 *
 * @param PDO $pdo
 * @param int $libroId
 * @param int $usuarioId
 * @return array|null La reseña, o null si todavía no ha escrito ninguna.
 */
function obtenerResenaDeUsuario(PDO $pdo, int $libroId, int $usuarioId): ?array
{
    try {
        // Busca la reseña de este usuario en este libro
        $sql = "SELECT id, libro_id, usuario_id, valoracion, texto, fecha 
                FROM resenas 
                WHERE libro_id = :libro_id AND usuario_id = :usuario_id 
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':libro_id'   => $libroId,
            ':usuario_id' => $usuarioId
        ]);
        $resena = $stmt->fetch(PDO::FETCH_ASSOC);
        // fetch devuelve false si no hay: lo convertimos en null
        return $resena ?: null;
    } catch (PDOException $e) {
        error_log("Error al consultar reseña previa: " . $e->getMessage());
        return null;
    }
}

/**
 * Indica si un usuario ya ha escrito reseña de un libro.
 *
 * @param PDO $pdo
 * @param int $libroId
 * @param int $usuarioId
 * @return bool
 */
function usuarioYaReseno(PDO $pdo, int $libroId, int $usuarioId): bool
{
    // Si encuentra reseña, ya ha escrito una
    return obtenerResenaDeUsuario($pdo, $libroId, $usuarioId) !== null;
}

/**
 * Valida la puntuación (entera de 1 a 5) y el comentario de una reseña.
 *
 * @param mixed $valoracion Llega del formulario como texto.
 * @param mixed $texto
 * @return array ['valido' => bool, 'errores' => string[], 'valoracion' => int, 'texto' => string]
 */
function validarDatosResena($valoracion, $texto): array
{
    $errores = [];

    // La puntuación tiene que ser un número entero de 1 a 5
    $valInt = filter_var($valoracion, FILTER_VALIDATE_INT);
    if ($valInt === false || $valInt < 1 || $valInt > 5) {
        $errores[] = "La valoración debe ser un número entero entre 1 y 5 estrellas.";
    }

    // Quita espacios al principio y al final del comentario
    $textoLimpio = trim((string)$texto);
    // Comprueba que no esté vacío y que tenga de 5 a 1000 caracteres
    if ($textoLimpio === '') {
        $errores[] = "El comentario de la reseña es obligatorio.";
    } elseif (mb_strlen($textoLimpio) < 5) {
        $errores[] = "El comentario debe tener al menos 5 caracteres.";
    } elseif (mb_strlen($textoLimpio) > 1000) {
        $errores[] = "El comentario no puede superar los 1000 caracteres.";
    }

    // Devuelve si es válida, los errores y los datos ya limpios
    return [
        'valido'     => empty($errores),
        'errores'    => $errores,
        'valoracion' => (int)$valInt,
        'texto'      => $textoLimpio
    ];
}

/**
 * Guarda la reseña de un usuario: si ya tenía una para ese libro, la actualiza.
 * Solo admite libros publicados.
 *
 * @param PDO    $pdo
 * @param int    $libroId
 * @param int    $usuarioId
 * @param int    $valoracion
 * @param string $texto
 * @return array ['exito' => bool, 'mensaje' => string]
 */
function guardarOActualizarResena(PDO $pdo, int $libroId, int $usuarioId, int $valoracion, string $texto): array
{
    // Primero se vuelve a validar todo en el servidor
    $validacion = validarDatosResena($valoracion, $texto);
    // Si hay errores, se devuelven juntos en un solo mensaje
    if (!$validacion['valido']) {
        return [
            'exito'   => false,
            'mensaje' => implode(' ', $validacion['errores'])
        ];
    }

    try {
        // Solo se puede reseñar un libro publicado
        $stmtLibro = $pdo->prepare("SELECT id FROM libros WHERE id = :libro_id AND estado = 'publicado'");
        $stmtLibro->execute([':libro_id' => $libroId]);
        if (!$stmtLibro->fetch()) {
            return [
                'exito'   => false,
                'mensaje' => 'Solo se pueden enviar reseñas para libros publicados en el catálogo.'
            ];
        }

        // ¿El usuario ya tenía una reseña de este libro?
        $resenaExistente = obtenerResenaDeUsuario($pdo, $libroId, $usuarioId);

        // Si ya tenía, se actualiza su puntuación, texto y fecha
        if ($resenaExistente) {
            $sql = "UPDATE resenas 
                    SET valoracion = :valoracion, texto = :texto, fecha = CURRENT_TIMESTAMP 
                    WHERE libro_id = :libro_id AND usuario_id = :usuario_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':valoracion' => $validacion['valoracion'],
                ':texto'      => $validacion['texto'],
                ':libro_id'   => $libroId,
                ':usuario_id' => $usuarioId
            ]);

            return [
                'exito'   => true,
                'mensaje' => 'Reseña actualizada.'
            ];
        } else {
            // Si no tenía, se crea una nueva
            $sql = "INSERT INTO resenas (libro_id, usuario_id, valoracion, texto) 
                    VALUES (:libro_id, :usuario_id, :valoracion, :texto)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':libro_id'   => $libroId,
                ':usuario_id' => $usuarioId,
                ':valoracion' => $validacion['valoracion'],
                ':texto'      => $validacion['texto']
            ]);

            return [
                'exito'   => true,
                'mensaje' => 'Reseña publicada.'
            ];
        }
    } catch (PDOException $e) {
        // Si falla, se apunta en el log y se da un mensaje genérico
        error_log("Error al guardar/actualizar reseña: " . $e->getMessage());
        return [
            'exito'   => false,
            'mensaje' => 'Ocurrió un error en el servidor al procesar tu reseña.'
        ];
    }
}

/**
 * Borra una reseña solo si es del usuario de la sesión: el usuario_id va en el WHERE,
 * así que cambiar el id en la petición no permite borrar la de otro.
 *
 * @param PDO $pdo
 * @param int $resenaId
 * @param int $usuarioId
 * @return array ['exito' => bool, 'mensaje' => string]
 */
function eliminarResenaPropia(PDO $pdo, int $resenaId, int $usuarioId): array
{
    try {
        // El usuario va en el WHERE: nadie puede borrar la reseña de otro
        $sql = "DELETE FROM resenas WHERE id = :resena_id AND usuario_id = :usuario_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':resena_id'   => $resenaId,
            ':usuario_id' => $usuarioId
        ]);

        // Si se borró una fila, era suya
        if ($stmt->rowCount() > 0) {
            return [
                'exito'   => true,
                'mensaje' => 'Tu reseña ha sido eliminada correctamente.'
            ];
        }

        return [
            'exito'   => false,
            'mensaje' => 'No se encontró la reseña o no tienes permisos para eliminarla.'
        ];
    } catch (PDOException $e) {
        error_log("Error al eliminar reseña: " . $e->getMessage());
        return [
            'exito'   => false,
            'mensaje' => 'No se pudo eliminar la reseña por un error del servidor.'
        ];
    }
}

/**
 * Prepara las reseñas para imprimirlas: escapa los textos con htmlspecialchars y convierte
 * los ids a número. La vista las imprime tal cual, sin volver a escapar.
 *
 * @param array $resenas Filas de obtenerResenasPorLibro().
 * @return array Las mismas reseñas listas para el HTML.
 */
function escaparResenasParaVista(array $resenas): array
{
    // Aquí se van guardando las reseñas ya preparadas
    $escapadas = [];

    // Recorre cada reseña: los ids a número y los textos escapados
    foreach ($resenas as $r) {
        $escapadas[] = [
            'id'               => (int)$r['id'],
            'libro_id'         => (int)$r['libro_id'],
            'usuario_id'       => (int)$r['usuario_id'],
            'valoracion'       => (int)$r['valoracion'],
            'usuario_nombre'   => htmlspecialchars((string)($r['usuario_nombre'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'texto'            => htmlspecialchars((string)($r['texto'] ?? ''), ENT_QUOTES, 'UTF-8'),
            // nl2br convierte los saltos de línea del texto en <br>
            'texto_formateado' => nl2br(htmlspecialchars((string)($r['texto'] ?? ''), ENT_QUOTES, 'UTF-8')),
            'fecha'            => htmlspecialchars((string)($r['fecha'] ?? ''), ENT_QUOTES, 'UTF-8')
        ];
    }

    return $escapadas;
}

/**
 * Texto de la valoración media, por ejemplo «4,5 de 5 · 2 valoraciones».
 *
 * @param float|null $media
 * @param int        $total Número de reseñas.
 * @return string
 */
function renderizarTextoMedia(?float $media, int $total): string
{
    // Sin reseñas no hay media que enseñar
    if ($total === 0 || $media === null) {
        return "Sin valoraciones todavía";
    }
    // Singular o plural según el número de valoraciones
    $textoValoraciones = ($total === 1) ? "1 valoración" : "{$total} valoraciones";
    // Media con coma decimal, por ejemplo «4,5 de 5 · 2 valoraciones»
    return number_format($media, 1, ',', '.') . " de 5 · " . $textoValoraciones;
}

/**
 * Convierte la media en cinco estrellas redondeando, por ejemplo 3,6 da ★★★★☆.
 *
 * @param float|null $media
 * @return string Cinco caracteres entre ★ y ☆.
 */
function renderizarEstrellasVisuales(?float $media): string
{
    // Sin media: cinco estrellas vacías
    if ($media === null || $media <= 0) {
        return "☆☆☆☆☆";
    }
    // Estrellas llenas: la media redondeada
    $llenas = (int)round($media);
    $estrellas = '';

    // Recorre las 5 posiciones: llena hasta la media y vacía el resto
    for ($i = 1; $i <= 5; $i++) {
        $estrellas .= $i <= $llenas ? '★' : '☆';
    }

    return $estrellas;
}
