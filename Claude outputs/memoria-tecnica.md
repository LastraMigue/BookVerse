# Memoria técnica

Cómo está construido **BookVerse**: arquitectura, recorrido de una petición, modelo de datos,
reparto cliente/servidor y seguridad.

| Apartado | Responsable |
|---|---|
| 1–4 y 7 — Arquitectura, petición, datos y seguridad | Integrante 1 (DWS) |
| 5 — Reseñas, búsqueda y verificación | Integrante 2 |
| 6 — Cliente frente a servidor | Integrante 4 (DWC) |

---

## 1. Arquitectura

Web tradicional servida por PHP: el navegador pide una URL, Apache la pasa a PHP, PHP consulta
MySQL con PDO y devuelve HTML completo. Navegación con enlaces y formularios GET/POST.

```
Navegador ──HTTP──▶ Apache ──▶ PHP 8 ──PDO──▶ MySQL
    ▲                            │
    └────── HTML + CSS + JS ─────┘
```

**Por qué:** el estado (sesión y rol) vive en el servidor y lo que se comprueba en el cliente no
protege nada; la aplicación es de contenido, no de interacción continua; y hay menos piezas que
defender. **Coste asumido:** cada acción recarga la página; se compensa con redirección y mensaje
tras cada formulario.

### Código

```
index.php            Redirige a views/home.php
config.example.php   Plantilla de credenciales (config.php va ignorado por Git)
views/               home, catalog, book, book-form, my-lists, administration
auth/                login, register, logout
includes/            conexion, auth, libros, resenas, lista, navbar
css/                 base.css (importa el resto) + una hoja por vista
assets/              img, js, audio, video, media
docs/                documentación y sql/schema.sql
```

No hay `header.php` ni `footer.php`: cada vista escribe su `<head>` y enlaza `css/base.css`. El
único include visual es `navbar.php`. Bootstrap 5.3.3 desde CDN.

Patrón en todas las páginas: incluir `auth.php` → control de acceso → procesar POST → redirigir →
consultar → pintar.

---

## 2. Recorrido de una petición

Un usuario con sesión envía una reseña desde `book.php`:

1. **POST** `book.php?id=12`. `form-validations.js` ya comprobó texto y valoración; si falla,
   `preventDefault()`.
2. **PHP incluye `auth.php`**, que arranca la sesión y carga `conexion.php` (`$pdo` listo).
3. **Se procesa el POST:** el id con `filter_input(..., FILTER_VALIDATE_INT)` y los campos con
   `validarDatosResena()`. La validación del cliente es comodidad, no seguridad.
4. **Se escribe** con consulta preparada (`guardarOActualizarResena`). El `usuario_id` sale de la
   sesión, nunca del formulario; la clave única `uq_usuario_libro` impide la duplicada.
5. **Redirección** `Location: book.php?id=12` + `exit` → POST-Redirect-GET.
6. **GET:** se leen libro, reseñas y media (`AVG`) y se imprime todo escapado con
   `htmlspecialchars($x, ENT_QUOTES, 'UTF-8')`.

La decisión de si esa persona puede escribir esa reseña ocurre donde el usuario no puede intervenir.

---

## 3. Modelo de datos

Cinco tablas InnoDB, `utf8mb4_unicode_ci`:

| Tabla | Restricciones que importan |
|---|---|
| `usuarios` | `email` único; `es_admin` nunca se activa desde el registro |
| `generos` | `nombre` único |
| `libros` | `ENUM('pendiente','publicado','rechazado')` por defecto `pendiente`; `isbn` único; FK con `RESTRICT` |
| `resenas` | `UNIQUE (usuario_id, libro_id)` y `CHECK (valoracion BETWEEN 1 AND 5)`; FK en cascada |
| `lista_lecturas` | PK compuesta `(usuario_id, libro_id)`; `ENUM('quiero_leer','leyendo','leido')` |

Decisiones a defender:

- **El estado es un `ENUM`, no una tabla:** tres valores fijos; el motor rechaza cualquier otro.
- **La media no se guarda,** se calcula con `AVG`: guardarla obligaría a recalcular en cada alta,
  edición y borrado, con riesgo de desincronizarse.
- **PK compuesta en la lista:** impide duplicar un libro, y lo impide la base de datos.
- **`CHECK` en la valoración:** aunque alguien envíe un 9 a mano, la fila se rechaza.
- **Solo publicados** salen en catálogo, detalle, reseñas y listas.

Diagrama: [`assets/img/diagrams/diagrama-er.png`](../assets/img/diagrams/diagrama-er.png) ·
Script: [`docs/sql/schema.sql`](sql/schema.sql).

---

## 4. Sesiones y control de acceso

Todo en `includes/auth.php`, incluido al principio de cada página, para que no dependa de que
alguien se acuerde de copiar la comprobación.

| Función | Qué hace |
|---|---|
| `obtenerBaseUrl()` | Ruta del proyecto comparando `DOCUMENT_ROOT` con la carpeta real |
| `iniciarSesionUsuario()` | `session_regenerate_id(true)` y guarda los datos mínimos |
| `cerrarSesionUsuario()` | Vacía la sesión, caduca la cookie y la destruye |
| `exigirSesion($url)` | Sin sesión → login con `?redirect=`; **si es admin → moderación** |
| `exigirAdmin()` | Sin sesión → login; sin privilegios → catálogo |
| `redirigirSiAutenticado()` | Para login y registro, si ya hay sesión |

**El administrador es una cuenta con una única función, no un usuario con permisos extra:** por eso
`exigirSesion()` lo expulsa a moderación y no ve catálogo, listas ni formulario.

Además: contraseñas con `password_hash()` / `password_verify()`; el `redirect` del login no puede
apuntar al panel; el `INSERT` del registro escribe `es_admin = 0`; y `administration.php` y
`my-lists.php` **repiten la comprobación dentro del bloque POST**, no solo al cargar.

---

## 5. Reseñas, búsqueda y verificación

*(Integrante 2)*

**Reseñas** (`includes/resenas.php`): listado con `JOIN` a `usuarios`; `guardarOActualizarResena()`
cubre alta y edición porque la clave única ya impide duplicados; `AVG` más número de reseñas, para
que un solo 5 no se lea como consenso; y `eliminarResenaPropia()` lleva el `usuario_id` de la
sesión en el `WHERE`, así que cambiar el id en la URL no toca la reseña de otro.

**Búsqueda** por GET, para que la URL se pueda compartir:

```sql
SELECT l.id, l.titulo, l.autor, l.genero_id, g.nombre AS genero_nombre
FROM libros l INNER JOIN generos g ON l.genero_id = g.id
WHERE l.estado = 'publicado'
  AND (l.titulo LIKE :busqueda OR l.autor LIKE :busqueda)
  AND l.genero_id = :genero_id
```

Los dos últimos `AND` solo se añaden si hay término o género: no se concatena nada del usuario,
solo se decide qué fragmentos de SQL fijo entran.

**Verificación:** `proponerLibro()` guarda con `'pendiente'` **escrito literal en el `INSERT`**,
nunca tomado del formulario, y `creado_por` de la sesión. `validarDatosLibro()` comprueba campos,
ISBN repetido y género existente. El administrador edita publicados con el mismo `book-form.php`
(`?edit_id=`, que exige admin) o los borra con confirmación.

> **Pendiente:** la lista de propuestas pendientes del panel es HTML fijo y los botones *Aprobar* y
> *Rechazar* son `type="button"`. Falta la consulta de pendientes y el `UPDATE` de estado.

---

## 6. Cliente frente a servidor

El cliente mejora la experiencia, el servidor decide.

| Tarea | Cliente | Servidor |
|---|---|---|
| Validar formularios | Avisa antes de enviar | Decide |
| Guardar datos y comprobar permisos | No | Sí |
| Efectos de interfaz | Sí | No |
| Generar HTML | No | Sí |

- `form-validations.js` — validación con expresiones regulares sobre `submit`; los formularios
  llevan `novalidate` para usar los mensajes del proyecto.
- `navbar-logo.js` — animación del logotipo.
- `sonido-pag.js` — sonido de pasar página antes de navegar.

Todo lo que valida el cliente se revalida en el servidor. `sonido-pag.js` marca bien el límite: si
falla, el enlace sigue siendo un enlace.

---

## 7. Seguridad

| Riesgo | Medida |
|---|---|
| Inyección SQL | Consultas preparadas con marcadores con nombre, sin concatenar datos del usuario |
| XSS | `htmlspecialchars($x, ENT_QUOTES, 'UTF-8')` en toda salida de usuario |
| Contraseñas | `password_hash()` / `password_verify()`, nunca en claro |
| Enumeración de cuentas | Un único mensaje de error en el login |
| Fijación de sesión | `session_regenerate_id(true)` |
| Páginas restringidas | `exigirSesion()` / `exigirAdmin()` al cargar **y** dentro del POST |
| Redirección abierta | El `redirect` no puede apuntar al panel |
| Manipulación de ids | `FILTER_VALIDATE_INT` y `usuario_id` de sesión en el `WHERE` |
| Escalada de privilegios | `es_admin` solo en `schema.sql`; el registro lo fija a 0 |
| Estado manipulado | `'pendiente'` literal en el `INSERT` |
| Datos fuera de rango | `CHECK` y `ENUM`: la base de datos es la última línea |
| Reenvío de formularios | POST-Redirect-GET |
| Credenciales | `config.php` ignorado por Git; se sube `config.example.php` |
| Fugas en errores | Excepciones PDO a `error_log()`, mensaje genérico al usuario |

`conexion.php` abre PDO con `ERRMODE_EXCEPTION`, `FETCH_ASSOC` y `EMULATE_PREPARES => false`, que
hace que prepare el motor y no una emulación de PHP.

> **A revisar:** si falta `config.php`, `conexion.php` cae en `root` sin contraseña en lugar de
> abortar.

---

## 8. Limitaciones conocidas

- Aprobar y rechazar propuestas no están conectados; la lista de pendientes es HTML fijo.
- No existe la vista «Mis libros»: quien propone no ve en qué estado está su envío.
- La portada no se guarda: hay campo de archivo pero no se procesa `$_FILES` ni hay columna para
  la imagen. Las portadas del catálogo se dibujan con CSS y los `.webp` de `assets/img/` no los
  usa ninguna vista.
- El buscador de la portada envía por POST y `catalog.php` lee `$_GET['q']`: el término se pierde.
- Un único administrador, sin roles intermedios.
- Sin API propia y sin tema claro/oscuro.
- Fuera de alcance: préstamos, mensajería y comentarios sobre reseñas.
