## 11. Registro de pruebas

Estado deducido **leyendo el código**, no ejecutando la aplicación: sirve como predicción y como
guía de qué mirar. Confirma cada fila al pasar las pruebas de verdad y añade la captura.

Nombres de archivo actualizados a los del proyecto (`auth/`, `views/`).

| ID | Flujo probado | Resultado esperado | Resultado real (por código) | Estado | Captura |
| --- | --- | --- | --- | --- | --- |
| P-01 | Registro con datos válidos | Cuenta creada, redirige a `login.php?registro=exito` | `register.php:74` redirige exactamente ahí tras el `INSERT` | OK | |
| P-02 | Registro con contraseña de 7 caracteres | Error «La contraseña debe tener al menos 8 caracteres» | Validado en servidor; además `minlength="8"` en el campo | OK | |
| P-03 | Registro con contraseñas que no coinciden | Error «Las contraseñas no coinciden» | Comparación en servidor antes del `INSERT` | OK | |
| P-04 | Registro con email ya existente | Error «Ya existe una cuenta registrada con este correo electrónico» | `SELECT` previo por email más clave única `uq_usuario_email` | OK | |
| P-05 | Registro con email mal formado | Error «El formato del correo electrónico no es válido» | `FILTER_VALIDATE_EMAIL` en servidor | OK | |
| P-06 | Registro sin marcar los términos | Error «Debes aceptar los términos para crear tu cuenta» | Comprobado en servidor; el campo es `required` | OK | |
| P-07 | Registro con nombre de 1 carácter | Error «El nombre debe tener entre 2 y 100 caracteres» | Validado con `mb_strlen` en servidor | OK | |
| P-08 | Login de lector con datos correctos | Sesión abierta, redirige a `views/catalog.php`, el navbar muestra su nombre | `login.php:46` redirige al catálogo; `navbar.php` imprime el nombre escapado | OK | |
| P-09 | Login con contraseña incorrecta | Error genérico de credenciales | `password_verify()` falla y se muestra el mensaje único | OK | |
| P-10 | Login con email inexistente | Mismo error genérico que P-09 | Mismo mensaje en ambas ramas: no revela si la cuenta existe | OK | |
| P-11 | Login de administrador (`es_admin` = 1) | Redirige a `views/administration.php` | `login.php:39` comprueba el rol antes que el `redirect` | OK | |
| P-12 | Login con `?redirect=administration.php` | Ignora el redirect y lleva al catálogo | `login.php:43` descarta cualquier `redirect` que contenga `administration.php` | OK | |
| P-13 | Cerrar sesión | Sesión destruida, vuelve a `login.php?mensaje=sesion_cerrada` | `logout.php` llama a `cerrarSesionUsuario()` (vacía sesión, caduca cookie, destruye) y redirige ahí | OK | |
| P-14 | Abrir `login.php` con sesión activa | Redirige según el rol, no muestra el formulario | `redirigirSiAutenticado()` al principio del archivo | OK | |
| P-15 | Abrir `views/administration.php` sin sesión | Redirige al login | `exigirAdmin()` en la línea 8 — **INC-01 resuelta** | OK | |
| P-16 | Abrir `views/administration.php` como lector | Deniega el acceso | `exigirAdmin()` redirige al catálogo — **INC-01 resuelta** | OK | |
| P-17 | Abrir `views/my-lists.php` sin sesión | Redirige al login con `?redirect=` | `exigirSesion()` al cargar y dentro del POST — **INC-02 resuelta** | OK | |
| P-18 | Buscar «Dune» desde el catálogo | Resultados filtrados por título | `catalog.php` lee `$_GET['q']` y `obtenerLibrosPublicados()` filtra con `LIKE` sobre título y autor — **INC-04 resuelta** | OK | |
| P-19 | Buscar desde el hero de inicio | Lleva al catálogo con el término aplicado | **Falla**: `home.php:27` envía por POST y `catalog.php` lee GET. El término se pierde — **INC-05 abierta** | KO | |
| P-20 | Pulsar un género en el catálogo | Filtra el catálogo por ese género | Cambiado respecto al borrador: ya no es un ancla, es `catalog.php?genero=<id>` y filtra en la consulta | OK | |
| P-21 | Pulsar una tarjeta del catálogo | Abre la ficha del libro correcto | `book.php?id=<id>`, ya no por ancla. Suena el pasar de página y navega 1,1 s después | OK | |
| P-22 | Enviar el formulario de propuesta completo | Propuesta guardada y visible en el panel | El `INSERT` funciona con estado `pendiente` (**INC-03 resuelta**), pero **no aparece en el panel**: la lista de pendientes es HTML fijo. Compruébalo en phpMyAdmin | Parcial | |
| P-23 | Enviar la propuesta sin título | El navegador bloquea el envío | El campo es `required`, pero el formulario lleva `novalidate`: lo bloquea `form-validations.js`, y si falla el JS lo rechaza el servidor | OK | |
| P-24 | Subir una portada en PDF | El selector solo admite JPG, PNG y WebP | `accept="image/jpeg,image/png,image/webp"` filtra el diálogo, pero **la imagen no se guarda**: no se procesa `$_FILES` ni hay columna para ella | Parcial | |
| P-25 | Pulsar Cancelar en el formulario | Vuelve atrás sin guardar | Enlace a `$urlVolver`, sin enviar el formulario | OK | |
| P-26 | Pulsar Aprobar en una propuesta | La propuesta pasa a publicados | **Falla**: botón `type="button"` sin formulario ni acción — **INC-06 abierta** | KO | |
| P-27 | Pulsar Rechazar en una propuesta | La propuesta desaparece de pendientes | **Falla**: mismo caso que P-26 — **INC-06 abierta** | KO | |
| P-28 | Pulsar Editar / Eliminar en un publicado | Abre la edición / borra el libro | Editar es un enlace a `book-form.php?edit_id=` (exige admin); Eliminar es un POST con confirmación que borra libro, reseñas y entradas en listas — **INC-06 resuelta en esta parte** | OK | |
| P-29 | Añadir un libro a una lista desde la ficha | El libro aparece en Mis listas | `book.php` procesa la acción `anadir_lista` y `lista.php` hace el `INSERT` — **INC-07 resuelta** | OK | |
| P-30 | Navbar con sesión y sin sesión | Menú correcto según el perfil | Cambiado respecto al borrador: **ya no hay menú «Ajustes»**. Sin sesión: Inicio · Catálogo · Proponer un libro · Mis listas · Iniciar sesión. Con sesión: lo mismo más «Hola, *nombre*» y Cerrar sesión. Administrador: Inicio · Moderación · Cerrar sesión | OK | |

**Resumen previsto:** 25 OK, 3 KO (P-19, P-26, P-27) y 2 parciales (P-22, P-24).

### Pruebas que convendría añadir

| ID | Flujo | Resultado esperado |
| --- | --- | --- |
| P-31 | Escribir una segunda reseña sobre el mismo libro | El formulario edita la existente, no crea otra (clave `uq_usuario_libro`) |
| P-32 | Enviar una reseña con valoración 0 o 9 manipulando el POST | La rechaza el servidor y, en último término, el `CHECK` de la tabla |
| P-33 | Borrar la reseña de otro usuario cambiando el id | No ocurre nada: el `usuario_id` de la sesión va en el `WHERE` |
| P-34 | Añadir dos veces el mismo libro a las listas | Lo impide la clave primaria compuesta |
| P-35 | Proponer un libro con un ISBN ya existente | Error «Ya existe un libro registrado con ese ISBN» |
| P-36 | Abrir `book.php?id=` de un libro pendiente | No se muestra: todas las consultas públicas filtran por `estado = 'publicado'` |
| P-37 | Enviar un POST a `administration.php` sin ser admin | Lo corta la segunda llamada a `exigirAdmin()` dentro del bloque POST |
