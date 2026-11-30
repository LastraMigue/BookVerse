# Guía de uso

Manual de **BookVerse** para lectores y para el administrador.

## 1. Perfiles

| Perfil | Cómo se obtiene | Qué puede hacer |
|---|---|---|
| Lector | Registrándose en la web | Catálogo, fichas, reseñas, listas de lectura y proponer libros |
| Administrador | Con `es_admin` = 1 en la tabla `usuarios` | Solo el panel de moderación |

El administrador **no es un lector con permisos extra**: al entrar va directo a moderación y el
resto de páginas lo devuelven allí. No se puede crear uno desde el registro, que fija `es_admin` a 0.

## 2. La barra superior

`includes/navbar.php` aparece en todas las páginas y cambia según la sesión:

- **Sin sesión o lector:** Inicio · Catálogo · Proponer un libro · Mis listas.
- **Administrador:** Inicio · Moderación.
- A la derecha, *Iniciar sesión* o bien tu nombre y *Cerrar sesión*.

## 3. Crear una cuenta

En `auth/register.php`, cuatro campos y la casilla de términos:

| Campo | Regla |
|---|---|
| Nombre | Entre 2 y 100 caracteres |
| Correo | Formato válido, máximo 150, sin repetir uno registrado |
| Contraseña | Mínimo 8 caracteres |
| Confirmación | Debe coincidir |
| Términos | Hay que marcarla |

Si algo falla, la página se recarga con la lista de errores y conserva nombre y correo; las
contraseñas se vacían siempre. La contraseña se guarda cifrada con BCRYPT.

## 4. Entrar y salir

En `auth/login.php`, correo y contraseña. El administrador va a moderación; el lector, al catálogo
o a la página que intentaba abrir (ese `redirect` nunca puede apuntar al panel).

Si los datos no son correctos verás un único mensaje, el mismo para correo inexistente y para
contraseña errónea: es intencionado, para que nadie averigüe qué cuentas existen.

## 5. Catálogo

`views/catalog.php` es público. Muestra solo los libros **publicados**.

- **Buscador** en la cabecera: filtra por título o autor y deja el término en la URL, así que el
  resultado se puede compartir.
- **Filtro por género** en la columna izquierda.
- **Tarjetas** con portada, título, autor, género y valoración media.

Al pulsar una tarjeta suena el pasar de página y se abre la ficha.

## 6. Ficha del libro

`views/book.php?id=` muestra los datos, la media de estrellas con el número de reseñas y la lista
de reseñas. Con sesión iniciada puedes:

- **Añadir el libro a tus listas**, eligiendo estado.
- **Escribir una reseña** con valoración de 1 a 5 y texto. Solo una por libro: si ya tienes una, el
  formulario la edita.
- **Borrar tu reseña**, con confirmación. Solo la tuya: el id de usuario va en la consulta, así que
  cambiar el id de la URL no sirve.

## 7. Mis listas

`views/my-lists.php` requiere sesión. Agrupa tus libros en tres estados: **por leer**, **leyendo
ahora** y **leídos**, con un resumen de cuántos hay en cada uno.

Desde cada libro puedes **cambiar su estado** o **quitarlo** de la lista (con confirmación). Un
mismo libro no puede estar dos veces.

## 8. Proponer un libro

`views/book-form.php` requiere sesión.

| Campo | Obligatorio | Regla |
|---|---|---|
| Título | Sí | Máximo 255 caracteres |
| Autor o autora | Sí | Máximo 150 |
| Género | Sí | Lista cerrada, cargada de la base de datos |
| ISBN | Sí | Máximo 20, no puede estar repetido |
| Descripción | Sí | Hasta 1.500 caracteres |
| Portada | No | JPG, PNG o WebP |

Al enviar, el libro queda **pendiente** y no aparece en el catálogo hasta que el administrador lo
publique. Conviene revisar título, autor e ISBN antes de enviar.

> La imagen de portada todavía no se guarda: el campo existe pero el servidor no la procesa.

## 9. Panel del administrador

`views/administration.php`, accesible solo con `es_admin` = 1. Dos listas:

- **Propuestas pendientes**, con los datos de cada envío y los botones Aprobar y Rechazar.
- **Libros publicados**, con **Editar** (reutiliza el formulario de alta) y **Eliminar** (con
  confirmación; borra también las reseñas y las entradas en listas de ese libro).

Cada acción vuelve a comprobar en el servidor que quien la pide es el administrador.

> Estado actual: la lista de pendientes es de ejemplo y los botones Aprobar y Rechazar todavía no
> están conectados. Para publicar un libro propuesto hay que cambiar su `estado` desde phpMyAdmin.

## 10. Lo que falta

| Asunto | Detalle |
|---|---|
| Aprobar y rechazar | Los botones del panel no hacen nada; la lista de pendientes es fija |
| «Mis libros» | No existe: quien propone un libro no ve en qué estado está su envío |
| Portada | No se guarda ni se muestra; las del catálogo se dibujan con CSS |
| Buscador de la portada | Envía por POST y el catálogo lee GET: el término se pierde |
| Año de publicación | No se pide en el formulario |
