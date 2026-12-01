<?php
// Listas de lectura de cada usuario: quiero_leer, leyendo o leido.

// Necesita la conexión $pdo
require_once __DIR__ . '/conexion.php';

/**
 * Libros que ha guardado un usuario, con su estado de lectura.
 * Los filtros son opcionales; la condición del usuario va siempre, así que nunca se ven
 * las listas de otra persona.
 *
 * @param PDO         $pdo
 * @param int         $usuarioId Usuario de la sesión.
 * @param string|null $busqueda  Texto a buscar en el título.
 * @param int|null    $generoId
 * @param string|null $autor     Texto a buscar en el autor.
 * @return array Filas con libro_id, titulo, autor, genero, estado y fecha.
 */
function obtenerListaUsuario(PDO $pdo, int $usuarioId, ?string $busqueda = null, ?int $generoId = null, ?string $autor = null): array
{
    try {
        // Libros de la lista del usuario, con su título, autor, género, estado y fecha
        $sql = "SELECT l.id AS libro_id, l.titulo, l.autor, g.nombre AS genero, ll.estado, ll.fecha
                FROM lista_lecturas ll
                INNER JOIN libros l ON ll.libro_id = l.id
                LEFT JOIN generos g ON l.genero_id = g.id
                WHERE ll.usuario_id = :usuario_id";

        // Parámetros que se enlazan a la consulta preparada
        $params = [':usuario_id' => $usuarioId];

        // Filtro por título: solo si se ha escrito algo
        if ($busqueda !== null && trim($busqueda) !== '') {
            $sql .= " AND l.titulo LIKE :busqueda";
            $params[':busqueda'] = '%' . trim($busqueda) . '%';
        }

        // Filtro por género: solo si se ha elegido uno
        if ($generoId !== null && $generoId > 0) {
            $sql .= " AND l.genero_id = :genero_id";
            $params[':genero_id'] = $generoId;
        }

        // Filtro por autor: solo si se ha escrito algo
        if ($autor !== null && trim($autor) !== '') {
            $sql .= " AND l.autor LIKE :autor";
            $params[':autor'] = '%' . trim($autor) . '%';
        }

        // Los añadidos más recientemente, primero
        $sql .= " ORDER BY ll.fecha DESC";

        // Prepara la consulta, le pasa los valores y devuelve todas las filas
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Si falla, se apunta en el log y se devuelve la lista vacía
        error_log("Error al obtener lista de lecturas: " . $e->getMessage());
        return [];
    }
}

/**
 * Añade un libro a la lista del usuario, comprobando antes que exista y que no esté ya.
 *
 * @param PDO    $pdo
 * @param int    $usuarioId
 * @param int    $libroId
 * @param string $estado quiero_leer, leyendo o leido.
 * @return array ['exito' => bool, 'mensaje' => string]
 */
function anadirLibroLista(PDO $pdo, int $usuarioId, int $libroId, string $estado = 'quiero_leer'): array
{
    // Solo se aceptan los tres estados que existen
    $estadosValidos = ['quiero_leer', 'leyendo', 'leido'];
    if (!in_array($estado, $estadosValidos, true)) {
        return ['exito' => false, 'mensaje' => 'Elige un estado de lectura válido.'];
    }

    try {
        // Comprueba que el libro siga existiendo
        $checkLibro = $pdo->prepare("SELECT id FROM libros WHERE id = :libro_id");
        $checkLibro->execute([':libro_id' => $libroId]);
        if (!$checkLibro->fetch()) {
            return ['exito' => false, 'mensaje' => 'Ese libro ya no está en el catálogo.'];
        }

        // Comprueba que no esté ya en la lista
        $checkDuplicado = $pdo->prepare("SELECT 1 FROM lista_lecturas WHERE usuario_id = :usuario_id AND libro_id = :libro_id");
        $checkDuplicado->execute([':usuario_id' => $usuarioId, ':libro_id' => $libroId]);
        if ($checkDuplicado->fetch()) {
            return ['exito' => false, 'mensaje' => 'Este libro ya está en tu lista de lecturas.'];
        }

        // Lo guarda en la lista con el estado elegido
        $sql = "INSERT INTO lista_lecturas (usuario_id, libro_id, estado) VALUES (:usuario_id, :libro_id, :estado)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':usuario_id' => $usuarioId,
            ':libro_id'   => $libroId,
            ':estado'     => $estado
        ]);

        return ['exito' => true, 'mensaje' => 'Libro añadido correctamente a tu lista.'];
    } catch (PDOException $e) {
        error_log("Error al añadir libro: " . $e->getMessage());
        return ['exito' => false, 'mensaje' => 'No se pudo añadir el libro a la lista.'];
    }
}

/**
 * Cambia el estado de lectura de un libro de la lista.
 * El usuario va en el WHERE: solo se puede tocar la lista propia.
 *
 * @param PDO    $pdo
 * @param int    $usuarioId
 * @param int    $libroId
 * @param string $nuevoEstado quiero_leer, leyendo o leido.
 * @return array ['exito' => bool, 'mensaje' => string]
 */
function editarEstadoLibro(PDO $pdo, int $usuarioId, int $libroId, string $nuevoEstado): array
{
    // Solo se aceptan los tres estados que existen
    $estadosValidos = ['quiero_leer', 'leyendo', 'leido'];
    if (!in_array($nuevoEstado, $estadosValidos, true)) {
        return ['exito' => false, 'mensaje' => 'Elige un estado de lectura válido.'];
    }

    try {
        // El usuario va en el WHERE: solo se cambia su propia lista
        $sql = "UPDATE lista_lecturas SET estado = :estado WHERE usuario_id = :usuario_id AND libro_id = :libro_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':estado'     => $nuevoEstado,
            ':usuario_id' => $usuarioId,
            ':libro_id'   => $libroId
        ]);

        // rowCount() dice cuántas filas se cambiaron
        if ($stmt->rowCount() > 0) {
            return ['exito' => true, 'mensaje' => 'Estado actualizado correctamente.'];
        }

        return ['exito' => false, 'mensaje' => 'No se encontró el libro en tu lista o el estado ya era el seleccionado.'];
    } catch (PDOException $e) {
        error_log("Error al actualizar estado: " . $e->getMessage());
        return ['exito' => false, 'mensaje' => 'No se pudo actualizar el estado del libro.'];
    }
}

/**
 * Quita un libro de la lista del usuario. El libro sigue en el catálogo.
 *
 * @param PDO $pdo
 * @param int $usuarioId
 * @param int $libroId
 * @return array ['exito' => bool, 'mensaje' => string]
 */
function eliminarLibroLista(PDO $pdo, int $usuarioId, int $libroId): array
{
    try {
        // Borra solo la entrada de este usuario y este libro
        $sql = "DELETE FROM lista_lecturas WHERE usuario_id = :usuario_id AND libro_id = :libro_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':usuario_id' => $usuarioId,
            ':libro_id'   => $libroId
        ]);

        // Si no se borró ninguna fila, el libro no estaba en la lista
        if ($stmt->rowCount() > 0) {
            return ['exito' => true, 'mensaje' => 'Libro eliminado de tu lista correctamente.'];
        }

        return ['exito' => false, 'mensaje' => 'El libro no se encontraba en tu lista.'];
    } catch (PDOException $e) {
        error_log("Error al eliminar libro: " . $e->getMessage());
        return ['exito' => false, 'mensaje' => 'No se pudo eliminar el libro de la lista.'];
    }
}
