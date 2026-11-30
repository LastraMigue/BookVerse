<?php
// Consultas y validación de libros: catálogo público, propuestas y edición por el administrador.

require_once __DIR__ . '/conexion.php';

function obtenerGeneros(PDO $pdo): array
{
    try {
        $sql = "SELECT id, nombre FROM generos ORDER BY nombre ASC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener géneros: " . $e->getMessage());
        return [];
    }
}

function existeGenero(PDO $pdo, int $generoId): bool
{
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM generos WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $generoId]);
        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error al comprobar género {$generoId}: " . $e->getMessage());
        return false;
    }
}

// Al editar se excluye el propio libro para que no choque con su ISBN.
function existeIsbn(PDO $pdo, string $isbn, ?int $excluirLibroId = null): bool
{
    try {
        if ($excluirLibroId !== null) {
            $stmt = $pdo->prepare("SELECT 1 FROM libros WHERE isbn = :isbn AND id != :id LIMIT 1");
            $stmt->execute([':isbn' => $isbn, ':id' => $excluirLibroId]);
        } else {
            $stmt = $pdo->prepare("SELECT 1 FROM libros WHERE isbn = :isbn LIMIT 1");
            $stmt->execute([':isbn' => $isbn]);
        }
        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error al comprobar ISBN {$isbn}: " . $e->getMessage());
        return false;
    }
}

// La validación del navegador se puede saltar; esta es la que cuenta.
function validarDatosLibro(PDO $pdo, string $titulo, string $autor, string $isbn, $generoId, string $descripcion, ?int $excluirLibroId = null): array
{
    $errores = [];

    $tituloLimpio = trim($titulo);
    $autorLimpio = trim($autor);
    $isbnLimpio = trim($isbn);
    $descripcionLimpia = trim($descripcion);
    $generoInt = filter_var($generoId, FILTER_VALIDATE_INT);

    if ($tituloLimpio === '') {
        $errores[] = "El título del libro es obligatorio.";
    } elseif (mb_strlen($tituloLimpio) > 255) {
        $errores[] = "El título no puede superar los 255 caracteres.";
    }

    if ($autorLimpio === '') {
        $errores[] = "El autor o autora es obligatorio.";
    } elseif (mb_strlen($autorLimpio) > 150) {
        $errores[] = "El nombre del autor no puede superar los 150 caracteres.";
    }

    if ($isbnLimpio === '') {
        $errores[] = "El ISBN es obligatorio.";
    } elseif (mb_strlen($isbnLimpio) > 20) {
        $errores[] = "El ISBN no puede superar los 20 caracteres.";
    } elseif (existeIsbn($pdo, $isbnLimpio, $excluirLibroId)) {
        $errores[] = "Ya existe un libro registrado con ese ISBN.";
    }

    if ($generoInt === false || $generoInt <= 0 || !existeGenero($pdo, (int)$generoInt)) {
        $errores[] = "Debes seleccionar un género válido.";
    }

    if ($descripcionLimpia === '') {
        $errores[] = "La descripción del libro es obligatoria.";
    }

    return [
        'valido'      => empty($errores),
        'errores'     => $errores,
        'titulo'      => $tituloLimpio,
        'autor'       => $autorLimpio,
        'isbn'        => $isbnLimpio,
        'genero_id'   => (int)$generoInt,
        'descripcion' => $descripcionLimpia
    ];
}

// Toda propuesta entra como pendiente hasta que la apruebe un moderador.
function proponerLibro(PDO $pdo, array $datos, int $usuarioId): array
{
    $validacion = validarDatosLibro(
        $pdo,
        (string)($datos['titulo'] ?? ''),
        (string)($datos['autor'] ?? ''),
        (string)($datos['isbn'] ?? ''),
        $datos['genero_id'] ?? 0,
        (string)($datos['descripcion'] ?? '')
    );

    if (!$validacion['valido']) {
        return [
            'exito'   => false,
            'errores' => $validacion['errores']
        ];
    }

    try {
        // El estado se fija aquí, nunca desde el formulario.
        $sql = "INSERT INTO libros (titulo, autor, isbn, descripcion, genero_id, creado_por, estado)
                VALUES (:titulo, :autor, :isbn, :descripcion, :genero_id, :creado_por, 'pendiente')";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':titulo'      => $validacion['titulo'],
            ':autor'       => $validacion['autor'],
            ':isbn'        => $validacion['isbn'],
            ':descripcion' => $validacion['descripcion'],
            ':genero_id'   => $validacion['genero_id'],
            ':creado_por'  => $usuarioId
        ]);

        return [
            'exito'   => true,
            'errores' => []
        ];
    } catch (PDOException $e) {
        error_log("Error al proponer libro: " . $e->getMessage());
        return [
            'exito'   => false,
            'errores' => ["No se pudo guardar la propuesta debido a un error del servidor."]
        ];
    }
}

// Solo libros publicados, con su media y número de reseñas en la misma consulta.
function obtenerLibrosPublicados(PDO $pdo, ?string $busqueda = null, ?int $generoId = null, ?string $autor = null): array
{
    try {
        $sql = "SELECT l.id, l.titulo, l.autor, l.isbn, l.descripcion, l.portada, l.genero_id, l.fecha_envio,
                       g.nombre AS genero_nombre,
                       r.media AS media_valoracion,
                       COALESCE(r.total, 0) AS total_resenas
                FROM libros l
                INNER JOIN generos g ON l.genero_id = g.id
                LEFT JOIN (
                    SELECT libro_id, ROUND(AVG(valoracion), 1) AS media, COUNT(*) AS total
                    FROM resenas
                    GROUP BY libro_id
                ) r ON r.libro_id = l.id
                WHERE l.estado = 'publicado'";

        $params = [];

        // Filtros opcionales: título, género y autor; solo se aplican los que vienen rellenos
        if ($busqueda !== null && trim($busqueda) !== '') {
            $sql .= " AND l.titulo LIKE :busqueda";
            $params[':busqueda'] = '%' . trim($busqueda) . '%';
        }

        if ($generoId !== null && $generoId > 0) {
            $sql .= " AND l.genero_id = :genero_id";
            $params[':genero_id'] = $generoId;
        }

        if ($autor !== null && trim($autor) !== '') {
            $sql .= " AND l.autor LIKE :autor";
            $params[':autor'] = '%' . trim($autor) . '%';
        }

        $sql .= " ORDER BY l.fecha_envio DESC, l.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener libros publicados: " . $e->getMessage());
        return [];
    }
}

function obtenerLibroPublicadoPorId(PDO $pdo, int $libroId): ?array
{
    try {
        $sql = "SELECT l.id, l.titulo, l.autor, l.isbn, l.descripcion, l.portada, l.genero_id, l.fecha_envio,
                       g.nombre AS genero_nombre
                FROM libros l
                INNER JOIN generos g ON l.genero_id = g.id
                WHERE l.id = :id AND l.estado = 'publicado'
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $libroId]);
        $libro = $stmt->fetch(PDO::FETCH_ASSOC);

        return $libro ?: null;
    } catch (PDOException $e) {
        error_log("Error al obtener detalle del libro {$libroId}: " . $e->getMessage());
        return null;
    }
}


function actualizarLibroPublicado(PDO $pdo, int $libroId, array $datos): array
{
    $libroExistente = obtenerLibroPublicadoPorId($pdo, $libroId);
    if ($libroExistente === null) {
        return [
            'exito'   => false,
            'errores' => ["El libro publicado que intentas editar no existe."]
        ];
    }

    $validacion = validarDatosLibro(
        $pdo,
        (string)($datos['titulo'] ?? ''),
        (string)($datos['autor'] ?? ''),
        (string)($datos['isbn'] ?? ''),
        $datos['genero_id'] ?? 0,
        (string)($datos['descripcion'] ?? ''),
        $libroId
    );

    if (!$validacion['valido']) {
        return [
            'exito'   => false,
            'errores' => $validacion['errores']
        ];
    }

    try {
        $sql = "UPDATE libros
                SET titulo = :titulo,
                    autor = :autor,
                    isbn = :isbn,
                    descripcion = :descripcion,
                    genero_id = :genero_id
                WHERE id = :id AND estado = 'publicado'";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':titulo'      => $validacion['titulo'],
            ':autor'       => $validacion['autor'],
            ':isbn'        => $validacion['isbn'],
            ':descripcion' => $validacion['descripcion'],
            ':genero_id'   => $validacion['genero_id'],
            ':id'          => $libroId
        ]);

        return [
            'exito'   => true,
            'errores' => []
        ];
    } catch (PDOException $e) {
        error_log("Error al actualizar libro {$libroId}: " . $e->getMessage());
        return [
            'exito'   => false,
            'errores' => ["No se pudieron guardar los cambios debido a un error del servidor."]
        ];
    }
}

// Borra primero reseñas y entradas de listas; la transacción evita dejar datos a medias.
function eliminarLibroCompleto(PDO $pdo, int $libroId): array
{
    try {
        $pdo->beginTransaction();

        $stmtResenas = $pdo->prepare("DELETE FROM resenas WHERE libro_id = :id");
        $stmtResenas->execute([':id' => $libroId]);

        $stmtListas = $pdo->prepare("DELETE FROM lista_lecturas WHERE libro_id = :id");
        $stmtListas->execute([':id' => $libroId]);

        $stmtLibro = $pdo->prepare("DELETE FROM libros WHERE id = :id");
        $stmtLibro->execute([':id' => $libroId]);

        if ($stmtLibro->rowCount() === 0) {
            $pdo->rollBack();
            return [
                'exito'   => false,
                'mensaje' => 'El libro no existe o ya fue eliminado.'
            ];
        }

        $pdo->commit();
        return [
            'exito'   => true,
            'mensaje' => 'Libro eliminado correctamente junto con sus reseñas y listas.'
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Error al eliminar libro {$libroId}: " . $e->getMessage());
        return [
            'exito'   => false,
            'mensaje' => 'No se pudo eliminar el libro debido a un error del servidor.'
        ];
    }
}
