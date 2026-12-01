# Modelo de datos

La base de datos se llama `bookverse_db` y tiene cinco tablas. Usamos InnoDB (para poder tener
claves foráneas y transacciones) y `utf8mb4`, para que las tildes y las eñes se guarden bien.
El script para crearla está en [`sql/schema.sql`](sql/schema.sql).

![Diagrama entidad-relación de BookVerse](img/diagrams/er-diagram.png)

## Tablas

### `usuarios`

Las cuentas de los lectores y la del administrador.

| Campo | Tipo | Notas |
|---|---|---|
| `id` | INT | Clave primaria |
| `nombre` | VARCHAR(100) | |
| `email` | VARCHAR(150) | Único, no puede haber dos cuentas con el mismo correo |
| `password_hash` | VARCHAR(255) | La contraseña cifrada con `password_hash()`, nunca en claro |
| `es_admin` | TINYINT(1) | 0 = lector, 1 = administrador |
| `fecha_registro` | TIMESTAMP | Se pone sola al registrarse |

El registro siempre crea lectores (`es_admin = 0`). La cuenta de administrador solo viene en
`schema.sql`.

### `generos`

| Campo | Tipo | Notas |
|---|---|---|
| `id` | INT | Clave primaria |
| `nombre` | VARCHAR(80) | Único |

### `libros` (entidad principal)

| Campo | Tipo | Notas |
|---|---|---|
| `id` | INT | Clave primaria |
| `titulo` | VARCHAR(255) | |
| `autor` | VARCHAR(150) | |
| `isbn` | VARCHAR(20) | Único |
| `descripcion` | TEXT | |
| `genero_id` | INT | Clave foránea a `generos` |
| `creado_por` | INT | Clave foránea a `usuarios`: quién lo propuso |
| `estado` | ENUM | `pendiente`, `publicado` o `rechazado`. Por defecto `pendiente` |
| `fecha_envio` | TIMESTAMP | Cuándo se propuso |

Un libro propuesto entra como `pendiente` y solo el administrador lo pasa a `publicado` o
`rechazado`. En el catálogo, las fichas, las reseñas y las listas solo aparecen los publicados.
No se puede borrar un género ni un usuario que tenga libros.

### `resenas` (entidad relacionada)

| Campo | Tipo | Notas |
|---|---|---|
| `id` | INT | Clave primaria |
| `libro_id` | INT | Clave foránea a `libros` |
| `usuario_id` | INT | Clave foránea a `usuarios` |
| `valoracion` | TINYINT | De 1 a 5, con un `CHECK` en la propia tabla |
| `texto` | TEXT | |
| `fecha` | TIMESTAMP | Cuándo se escribió o se editó por última vez |

Hay una clave única `(usuario_id, libro_id)`: cada usuario solo puede escribir una reseña por
libro. La media no se guarda; se calcula con `AVG(valoracion)` al mostrar el libro.

### `lista_lecturas`

La relación entre usuarios y libros que han guardado (muchos a muchos).

| Campo | Tipo | Notas |
|---|---|---|
| `usuario_id` | INT | Clave primaria compuesta y foránea a `usuarios` |
| `libro_id` | INT | Clave primaria compuesta y foránea a `libros` |
| `estado` | ENUM | `quiero_leer`, `leyendo` o `leido` |
| `fecha` | TIMESTAMP | Se actualiza sola al cambiar el estado |

La clave primaria `(usuario_id, libro_id)` impide guardar el mismo libro dos veces.

## Relaciones

| Relación | Tipo | Si se borra el «uno» |
|---|---|---|
| `generos` → `libros` | 1 a N | No se deja borrar el género si tiene libros |
| `usuarios` → `libros` | 1 a N | No se deja borrar el usuario si ha propuesto libros |
| `libros` → `resenas` | 1 a N | Se borran sus reseñas (`CASCADE`) |
| `usuarios` → `resenas` | 1 a N | Se borran sus reseñas (`CASCADE`) |
| `usuarios` ↔ `libros` a través de `lista_lecturas` | N a M | Se borran las entradas de la lista (`CASCADE`) |

## Datos de prueba

`schema.sql` trae 2 usuarios (administrador y lector), 8 géneros, 4 libros publicados con su
portada, 3 reseñas y 4 libros en la lista del lector. Las contraseñas están en
[`installation.md`](installation.md).
