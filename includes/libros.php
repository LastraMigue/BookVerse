<?php
// Consultas y validación de libros: catálogo público, propuestas y edición por el administrador.

// Necesita la conexión $pdo
require_once __DIR__ . '/conexion.php';

// Portadas subidas desde el formulario: assets/img/uploads/<id del libro>.<extensión>.
// Se nombran por id porque no cambia al editar el título y no se repite entre libros.
// Carpeta donde se guardan las portadas subidas
const CARPETA_PORTADAS = __DIR__ . '/../assets/img/uploads';
// Tipos de imagen admitidos y la extensión con la que se guarda cada uno
const PORTADA_TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
// Peso máximo de la portada: 2 MB en bytes
const PORTADA_PESO_MAXIMO = 2 * 1024 * 1024;

/**
 * Busca la imagen de portada de un libro.
 * Primero mira si se subió una desde el formulario (assets/img/uploads/<id>.<ext>);
 * si no, busca en assets/img/covers/ el título convertido a nombre de archivo:
 * «Cien años de soledad» -> cien-anos-de-soledad.webp.
 *
 * @param string|null $titulo  Título del libro.
 * @param int|null    $libroId Id del libro, para buscar la portada subida.
 * @return string|null Ruta dentro de assets/img/, o null si el libro no tiene imagen.
 */
function obtenerPortadaLibro(?string $titulo, ?int $libroId = null): ?string
{
    // 1) ¿Hay una portada subida con el id del libro? Se prueba cada extensión
    if ($libroId !== null) {
        foreach (PORTADA_TIPOS as $extension) {
            if (is_file(CARPETA_PORTADAS . "/{$libroId}.{$extension}")) {
                return "uploads/{$libroId}.{$extension}";
            }
        }
    }

    // Sin título no se puede buscar portada
    if ($titulo === null || trim($titulo) === '') {
        return null;
    }

    // Minúsculas, sin tildes, espacios por guiones y fuera los signos de puntuación
    $slug = mb_strtolower(trim($titulo), 'UTF-8');
    $slug = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ', 'à', 'è', 'ì', 'ò', 'ù', 'ç'],
                        ['a', 'e', 'i', 'o', 'u', 'u', 'n', 'a', 'e', 'i', 'o', 'u', 'c'], $slug);
    $slug = str_replace(' ', '-', $slug);
    $slug = str_replace(['.', ',', ':', ';', '¿', '?', '¡', '!', "'", '"', '(', ')'], '', $slug);

    // 2) Portada de covers/ con el título convertido, solo si el archivo existe
    $archivo = 'covers/' . $slug . '.webp';
    return is_file(dirname(__DIR__) . '/assets/img/' . $archivo) ? $archivo : null;
}

/**
 * Comprueba la imagen enviada en el campo «portada» antes de guardar nada.
 * El tipo se mira en el contenido del archivo con mime_content_type(), no en la extensión,
 * para que un texto renombrado a .png no cuele. La portada es opcional.
 *
 * @param array|null $archivo Entrada de $_FILES['portada'].
 * @return array ['hay' => bool, 'error' => string|null, 'extension' => string|null]
 */
function validarPortadaSubida(?array $archivo): array
{
    // No se ha elegido archivo: no es un error, la portada es opcional
    if ($archivo === null || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['hay' => false, 'error' => null, 'extension' => null];
    }

    // Demasiado grande, según PHP o según nuestro límite de 2 MB
    if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE
        || $archivo['size'] > PORTADA_PESO_MAXIMO) {
        return ['hay' => true, 'error' => 'La portada no puede superar los 2 MB.', 'extension' => null];
    }

    // Fallo al subir, o el archivo no llegó por un formulario
    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        return ['hay' => true, 'error' => 'No se pudo recibir la portada. Inténtalo de nuevo.', 'extension' => null];
    }

    // Tipo real del archivo, leído de su contenido
    $tipo = mime_content_type($archivo['tmp_name']);
    if (!isset(PORTADA_TIPOS[$tipo])) {
        return ['hay' => true, 'error' => 'La portada debe ser una imagen JPG, PNG o WebP.', 'extension' => null];
    }

    // Todo bien: devuelve la extensión con la que se guardará
    return ['hay' => true, 'error' => null, 'extension' => PORTADA_TIPOS[$tipo]];
}

/**
 * Guarda la portada ya validada con el id del libro como nombre y borra la anterior.
 *
 * @param array  $archivo   Entrada de $_FILES['portada'].
 * @param int    $libroId   Id del libro.
 * @param string $extension jpg, png o webp, la que devolvió validarPortadaSubida().
 * @return bool true si se pudo mover el archivo a su carpeta.
 */
function guardarPortadaLibro(array $archivo, int $libroId, string $extension): bool
{
    // Crea la carpeta de portadas si no existe
    if (!is_dir(CARPETA_PORTADAS) && !mkdir(CARPETA_PORTADAS, 0755, true)) {
        error_log("No se pudo crear la carpeta de portadas");
        return false;
    }

    // Borra la portada anterior del libro, tenga la extensión que tenga
    borrarPortadaLibro($libroId);

    // Mueve el archivo temporal a su sitio, con el id del libro como nombre
    if (!move_uploaded_file($archivo['tmp_name'], CARPETA_PORTADAS . "/{$libroId}.{$extension}")) {
        error_log("No se pudo guardar la portada del libro {$libroId}");
        return false;
    }

    return true;
}

/**
 * Borra la portada subida de un libro, tenga la extensión que tenga.
 *
 * @param int $libroId
 * @return void
 */
function borrarPortadaLibro(int $libroId): void
{
    // Prueba cada extensión y borra el archivo si existe
    foreach (PORTADA_TIPOS as $extension) {
        $ruta = CARPETA_PORTADAS . "/{$libroId}.{$extension}";
        if (is_file($ruta)) {
            unlink($ruta);
        }
    }
}

/**
 * Lista todos los géneros ordenados por nombre, para filtros y desplegables.
 *
 * @param PDO $pdo
 * @return array Filas con id y nombre; vacío si falla la consulta.
 */
function obtenerGeneros(PDO $pdo): array
{
    try {
        // Todos los géneros por orden alfabético
        $sql = "SELECT id, nombre FROM generos ORDER BY nombre ASC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener géneros: " . $e->getMessage());
        return [];
    }
}

/**
 * Comprueba que un género exista antes de guardarlo en un libro.
 *
 * @param PDO $pdo
 * @param int $generoId
 * @return bool
 */
function existeGenero(PDO $pdo, int $generoId): bool
{
    try {
        // Busca el género por su id
        $stmt = $pdo->prepare("SELECT 1 FROM generos WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $generoId]);
        // fetchColumn devuelve el 1 si lo encuentra, o false si no
        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error al comprobar género {$generoId}: " . $e->getMessage());
        return false;
    }
}

/**
 * Comprueba si ya hay un libro con ese ISBN.
 * Al editar se excluye el propio libro, para que no choque consigo mismo.
 *
 * @param PDO      $pdo
 * @param string   $isbn
 * @param int|null $excluirLibroId Id del libro que se está editando.
 * @return bool
 */
function existeIsbn(PDO $pdo, string $isbn, ?int $excluirLibroId = null): bool
{
    try {
        // Al editar, el propio libro no cuenta como repetido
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

/**
 * Valida los datos de un libro igual que el formulario del navegador, pero aquí es lo que cuenta.
 * Comprueba campos vacíos, longitudes, ISBN repetido y que el género exista.
 *
 * @param PDO      $pdo
 * @param string   $titulo
 * @param string   $autor
 * @param string   $isbn
 * @param mixed    $generoId       Llega del formulario como texto.
 * @param string   $descripcion
 * @param int|null $excluirLibroId Id del libro al editar, para el control del ISBN.
 * @return array ['valido' => bool, 'errores' => string[]] más los datos ya limpios.
 */
function validarDatosLibro(PDO $pdo, string $titulo, string $autor, string $isbn, $generoId, string $descripcion, ?int $excluirLibroId = null): array
{
    // Lista de errores que se va rellenando
    $errores = [];

    // Quita los espacios del principio y del final de cada campo
    $tituloLimpio = trim($titulo);
    $autorLimpio = trim($autor);
    $isbnLimpio = trim($isbn);
    $descripcionLimpia = trim($descripcion);
    // El género llega como texto: se convierte a número entero (false si no lo es)
    $generoInt = filter_var($generoId, FILTER_VALIDATE_INT);

    // Título: obligatorio y como mucho 100 caracteres
    if ($tituloLimpio === '') {
        $errores[] = "El título del libro es obligatorio.";
    } elseif (mb_strlen($tituloLimpio) > 100) {
        $errores[] = "El título no puede superar los 100 caracteres.";
    }

    // Autor: obligatorio y como mucho 60 caracteres
    if ($autorLimpio === '') {
        $errores[] = "El autor o autora es obligatorio.";
    } elseif (mb_strlen($autorLimpio) > 60) {
        $errores[] = "El nombre del autor no puede superar los 60 caracteres.";
    }

    // ISBN: obligatorio, como mucho 20 y que no esté repetido
    if ($isbnLimpio === '') {
        $errores[] = "El ISBN es obligatorio.";
    } elseif (mb_strlen($isbnLimpio) > 20) {
        $errores[] = "El ISBN no puede superar los 20 caracteres.";
    } elseif (existeIsbn($pdo, $isbnLimpio, $excluirLibroId)) {
        $errores[] = "Ya existe un libro registrado con ese ISBN.";
    }

    // Género: un número válido que exista en la tabla
    if ($generoInt === false || $generoInt <= 0 || !existeGenero($pdo, (int)$generoInt)) {
        $errores[] = "Debes seleccionar un género válido.";
    }

    // Descripción: obligatoria y como mucho 1500 caracteres
    if ($descripcionLimpia === '') {
        $errores[] = "La descripción del libro es obligatoria.";
    } elseif (mb_strlen($descripcionLimpia) > 1500) {
        $errores[] = "La descripción no puede superar los 1500 caracteres.";
    }

    // Devuelve si es válido, los errores y los datos ya limpios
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

/**
 * Guarda la propuesta de un lector. Siempre entra como «pendiente»: ese valor lo pone
 * el servidor y nunca se toma del formulario.
 *
 * @param PDO   $pdo
 * @param array $datos     titulo, autor, isbn, genero_id y descripcion.
 * @param int   $usuarioId Usuario de la sesión que propone el libro.
 * @return array ['exito' => bool, 'errores' => string[], 'libro_id' => int si se guardó]
 */
function proponerLibro(PDO $pdo, array $datos, int $usuarioId): array
{
    // Valida los datos del formulario en el servidor
    $validacion = validarDatosLibro(
        $pdo,
        (string)($datos['titulo'] ?? ''),
        (string)($datos['autor'] ?? ''),
        (string)($datos['isbn'] ?? ''),
        $datos['genero_id'] ?? 0,
        (string)($datos['descripcion'] ?? '')
    );

    // Si hay errores, no se guarda nada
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

        // Prepara el INSERT y le pasa los datos ya limpios
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':titulo'      => $validacion['titulo'],
            ':autor'       => $validacion['autor'],
            ':isbn'        => $validacion['isbn'],
            ':descripcion' => $validacion['descripcion'],
            ':genero_id'   => $validacion['genero_id'],
            ':creado_por'  => $usuarioId
        ]);

        // Devuelve el id del libro nuevo, para guardar su portada
        return [
            'exito'    => true,
            'errores'  => [],
            'libro_id' => (int)$pdo->lastInsertId()
        ];
    } catch (PDOException $e) {
        error_log("Error al proponer libro: " . $e->getMessage());
        return [
            'exito'   => false,
            'errores' => ["No se pudo guardar la propuesta debido a un error del servidor."]
        ];
    }
}

/**
 * Libros publicados con su media y su número de reseñas en una sola consulta.
 * Los filtros son opcionales y solo se añaden al SQL los que vienen rellenos.
 *
 * @param PDO         $pdo
 * @param string|null $busqueda Texto a buscar en el título.
 * @param int|null    $generoId
 * @param string|null $autor    Texto a buscar en el autor.
 * @return array Filas de libros; vacío si no hay resultados o falla la consulta.
 */
function obtenerLibrosPublicados(PDO $pdo, ?string $busqueda = null, ?int $generoId = null, ?string $autor = null): array
{
    try {
        // Libros publicados con su género, su media y su número de reseñas
        $sql = "SELECT l.id, l.titulo, l.autor, l.isbn, l.descripcion, l.genero_id, l.fecha_envio,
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

        // Parámetros que se enlazan a la consulta preparada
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

        // Los propuestos más recientemente, primero
        $sql .= " ORDER BY l.fecha_envio DESC, l.id DESC";

        // Prepara la consulta, le pasa los filtros y devuelve todas las filas
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener libros publicados: " . $e->getMessage());
        return [];
    }
}

/**
 * Devuelve un libro solo si está publicado: los pendientes y rechazados no tienen ficha pública.
 *
 * @param PDO $pdo
 * @param int $libroId
 * @return array|null Datos del libro con el nombre del género, o null.
 */
function obtenerLibroPublicadoPorId(PDO $pdo, int $libroId): ?array
{
    try {
        // El libro con su género, solo si está publicado
        $sql = "SELECT l.id, l.titulo, l.autor, l.isbn, l.descripcion, l.genero_id, l.fecha_envio,
                       g.nombre AS genero_nombre
                FROM libros l
                INNER JOIN generos g ON l.genero_id = g.id
                WHERE l.id = :id AND l.estado = 'publicado'
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $libroId]);
        $libro = $stmt->fetch(PDO::FETCH_ASSOC);

        // fetch devuelve false si no lo encuentra: lo convertimos en null
        return $libro ?: null;
    } catch (PDOException $e) {
        error_log("Error al obtener detalle del libro {$libroId}: " . $e->getMessage());
        return null;
    }
}


/**
 * Devuelve un libro que el administrador puede editar: pendiente o publicado.
 *
 * @param PDO $pdo
 * @param int $libroId
 * @return array|null Datos del libro con su estado, o null.
 */
function obtenerLibroEditable(PDO $pdo, int $libroId): ?array
{
    try {
        // Solo se pueden editar libros pendientes o publicados, no los rechazados
        $stmt = $pdo->prepare("SELECT id, titulo, autor, isbn, descripcion, genero_id, estado
                               FROM libros
                               WHERE id = :id AND estado IN ('pendiente', 'publicado')
                               LIMIT 1");
        $stmt->execute([':id' => $libroId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log("Error al obtener el libro {$libroId} para editar: " . $e->getMessage());
        return null;
    }
}

/**
 * Guarda los cambios del administrador en un libro pendiente o publicado.
 * Vuelve a validar todo, igual que al proponer.
 *
 * @param PDO   $pdo
 * @param int   $libroId
 * @param array $datos titulo, autor, isbn, genero_id y descripcion.
 * @return array ['exito' => bool, 'errores' => string[]]
 */
function actualizarLibro(PDO $pdo, int $libroId, array $datos): array
{
    // Comprueba que el libro exista y se pueda editar
    $libroExistente = obtenerLibroEditable($pdo, $libroId);
    if ($libroExistente === null) {
        return [
            'exito'   => false,
            'errores' => ["El libro que intentas editar no existe."]
        ];
    }

    // Vuelve a validar; el último dato excluye al propio libro del control del ISBN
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
        // Guarda los cambios en el libro
        $sql = "UPDATE libros
                SET titulo = :titulo,
                    autor = :autor,
                    isbn = :isbn,
                    descripcion = :descripcion,
                    genero_id = :genero_id
                WHERE id = :id AND estado IN ('pendiente', 'publicado')";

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

/**
 * Borra un libro con sus reseñas y sus entradas en listas, todo en una transacción:
 * o se borra todo o no se borra nada. Si sale bien, borra también su portada subida.
 *
 * @param PDO $pdo
 * @param int $libroId
 * @return array ['exito' => bool, 'mensaje' => string]
 */
function eliminarLibroCompleto(PDO $pdo, int $libroId): array
{
    try {
        // Empieza una transacción: o se borra todo o nada
        $pdo->beginTransaction();

        // 1) Las reseñas del libro
        $stmtResenas = $pdo->prepare("DELETE FROM resenas WHERE libro_id = :id");
        $stmtResenas->execute([':id' => $libroId]);

        // 2) Sus entradas en las listas de lectura
        $stmtListas = $pdo->prepare("DELETE FROM lista_lecturas WHERE libro_id = :id");
        $stmtListas->execute([':id' => $libroId]);

        // 3) El propio libro
        $stmtLibro = $pdo->prepare("DELETE FROM libros WHERE id = :id");
        $stmtLibro->execute([':id' => $libroId]);

        // Si no existía, se deshace todo
        if ($stmtLibro->rowCount() === 0) {
            $pdo->rollBack();
            return [
                'exito'   => false,
                'mensaje' => 'El libro no existe o ya fue eliminado.'
            ];
        }

        // Confirma los tres borrados y después borra la portada del disco
        $pdo->commit();
        borrarPortadaLibro($libroId);

        return [
            'exito'   => true,
            'mensaje' => 'Libro eliminado correctamente junto con sus reseñas y listas.'
        ];
    } catch (PDOException $e) {
        // Si algo falla a mitad, se deshace lo que se hubiera borrado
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

/**
 * Propuestas que esperan moderación, de la más antigua a la más reciente,
 * con el nombre de quien la propuso y el del género.
 *
 * @param PDO $pdo
 * @return array Filas de libros pendientes; vacío si no hay ninguno.
 */
function obtenerLibrosPendientes(PDO $pdo): array
{
    try {
        // Propuestas pendientes con su género y quién las propuso, la más antigua primero
        $sql = "SELECT l.id, l.titulo, l.autor, l.isbn, l.fecha_envio,
                       g.nombre AS genero_nombre, u.nombre AS propuesto_por
                FROM libros l
                INNER JOIN generos g ON l.genero_id = g.id
                INNER JOIN usuarios u ON l.creado_por = u.id
                WHERE l.estado = 'pendiente'
                ORDER BY l.fecha_envio ASC, l.id ASC";

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener propuestas pendientes: " . $e->getMessage());
        return [];
    }
}

/**
 * Aprueba o rechaza una propuesta. Aprobar la publica; rechazar la deja como «rechazado»
 * sin borrarla, para que quede constancia. Solo cambia libros que siguen pendientes,
 * así que pulsar dos veces no tiene efecto.
 *
 * @param PDO    $pdo
 * @param int    $libroId
 * @param string $decision 'aprobar' o 'rechazar'.
 * @return array ['exito' => bool, 'mensaje' => string]
 */
function moderarLibro(PDO $pdo, int $libroId, string $decision): array
{
    // Cada decisión se traduce al estado que se guarda
    $estados = ['aprobar' => 'publicado', 'rechazar' => 'rechazado'];
    if (!isset($estados[$decision])) {
        return ['exito' => false, 'mensaje' => 'Acción de moderación no válida.'];
    }

    try {
        // Solo cambia el libro si sigue pendiente
        $stmt = $pdo->prepare("UPDATE libros SET estado = :estado WHERE id = :id AND estado = 'pendiente'");
        $stmt->execute([':estado' => $estados[$decision], ':id' => $libroId]);

        // Si no cambió ninguna fila, ya estaba moderado
        if ($stmt->rowCount() === 0) {
            return ['exito' => false, 'mensaje' => 'Esa propuesta ya no está pendiente.'];
        }

        return ['exito' => true, 'mensaje' => ''];
    } catch (PDOException $e) {
        error_log("Error al moderar el libro {$libroId}: " . $e->getMessage());
        return ['exito' => false, 'mensaje' => 'No se pudo guardar la decisión por un error del servidor.'];
    }
}
