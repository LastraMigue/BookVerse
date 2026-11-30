# Memoria técnica

Cómo está hecho **BookVerse** por dentro: qué tecnologías usa, qué pasa cuando alguien pulsa un
botón, cómo se guardan los datos y cómo se protege la aplicación.

| Apartado | Responsable |
|---|---|
| 1–4 y 7 — Arquitectura, recorrido de una petición, datos, sesiones y seguridad | Migue (DWS) |
| 5 — Reseñas, búsqueda y verificación | Antonio |
| 6 — Cliente frente a servidor | Manuel (DWC) |

---

## 1. Arquitectura

BookVerse es una web tradicional: cada página la genera PHP en el servidor y el navegador recibe
HTML ya terminado. No hay API ni `fetch()`; todo funciona con enlaces y formularios.

```
Navegador ──petición──▶ Apache ──▶ PHP ──▶ MySQL
    ▲                                │
    └──────── HTML + CSS + JS ───────┘
```

**Por qué así:** quién ha iniciado sesión y qué puede hacer se decide en el servidor, donde el
usuario no puede tocarlo. La aplicación es sobre todo de consultar y rellenar formularios, así que
no necesita nada más complejo. El precio es que cada acción recarga la página; para que no se note
tanto, después de cada formulario se redirige y se muestra un mensaje.

### Carpetas

```
index.php            Redirige a views/home.php
config.example.php   Plantilla de la conexión (config.php no se sube a Git)
views/               home, catalog, book, book-form, my-lists, administration
auth/                login, register, logout
includes/            conexion, auth, libros, resenas, lista, navbar, banner, footer
css/                 styles.css importa el resto; base/dark.css es el modo oscuro
assets/              img, js, audio, video, media
docs/                documentación y sql/schema.sql
```

Todas las páginas siguen el mismo orden: cargar `auth.php` → comprobar quién puede entrar →
procesar el formulario si lo hay → redirigir → leer los datos → pintar la página. La cabecera
(`navbar.php`), el banner (`banner.php`) y el pie (`footer.php`) son piezas compartidas. Bootstrap
5.3.3 se carga desde CDN.

---

## 2. Qué pasa al enviar una reseña

Un ejemplo paso a paso, desde que el lector pulsa «Guardar reseña» en la ficha de un libro:

1. **El navegador comprueba el formulario.** `form-validations.js` mira que haya texto y
   puntuación; si falta algo, avisa y no envía nada.
2. **El servidor recibe el envío (POST).** `auth.php` recupera la sesión y abre la conexión con la
   base de datos.
3. **El servidor vuelve a comprobar los datos.** Lo que valida el navegador es para comodidad del
   usuario; lo que de verdad cuenta es la comprobación de PHP.
4. **Se guarda la reseña.** El usuario se toma de la sesión, nunca del formulario, así que nadie
   puede escribir una reseña en nombre de otro. La base de datos no deja tener dos reseñas del
   mismo usuario en el mismo libro.
5. **Se redirige a la ficha.** Así, si el usuario recarga la página, el formulario no se envía otra
   vez.
6. **Se pinta la ficha** con la reseña nueva y la media actualizada. Todo lo que escribió el
   usuario se muestra escapado, para que no se pueda colar código.

---

## 3. Datos

Hay cinco tablas. El diagrama y el script para crearlas están en
[`modelo-datos.md`](modelo-datos.md) y [`sql/schema.sql`](sql/schema.sql).

| Tabla | Qué guarda | Reglas importantes |
|---|---|---|
| `usuarios` | Cuentas de lectores y del administrador | El correo no se puede repetir; el registro nunca crea administradores |
| `generos` | Los géneros literarios | El nombre no se puede repetir |
| `libros` | Los libros propuestos | Estado `pendiente`, `publicado` o `rechazado`; el ISBN no se puede repetir |
| `resenas` | Puntuación y comentario de un lector | Puntuación entre 1 y 5; una sola reseña por lector y libro |
| `lista_lecturas` | Los libros que cada lector guarda | Estado «por leer», «leyendo» o «leído»; un libro no se puede guardar dos veces |

Algunas decisiones:

- **La media de puntuaciones no se guarda, se calcula** cada vez. Si se guardara, habría que
  actualizarla con cada reseña nueva, editada o borrada, y podría quedarse desfasada.
- **Las reglas están en la propia base de datos** (valores únicos, puntuación de 1 a 5, estados
  permitidos). Así, aunque alguien se salte el formulario, los datos incorrectos no entran.
- **Si se borra un libro o un usuario, se borran también sus reseñas y sus listas**, para que no
  queden datos sueltos.
- **En el catálogo, las fichas y las listas solo aparecen libros publicados.**

---

## 4. Sesiones y permisos

Todo el control de acceso está en `includes/auth.php`, que se carga al principio de cada página.
Así ninguna página depende de que alguien se acuerde de copiar la comprobación.

| Función | Para qué sirve |
|---|---|
| `obtenerBaseUrl()` | Calcula la ruta web del proyecto, sea cual sea la carpeta donde esté instalado |
| `iniciarSesionUsuario()` | Inicia la sesión y cambia su identificador para que no se pueda reutilizar uno anterior |
| `cerrarSesionUsuario()` | Borra la sesión por completo |
| `exigirSesion()` | Si no hay sesión, manda al login; si es el administrador, lo manda a moderación |
| `exigirAdmin()` | Solo deja pasar al administrador |
| `redirigirSiAutenticado()` | En login y registro: si ya hay sesión, no tiene sentido mostrarlos |
| `verificarAccesoPaginaPublica()` | En catálogo y fichas: el administrador vuelve a moderación |
| `esRedireccionInterna()` | Después del login solo se redirige a páginas del propio proyecto |

**El administrador solo modera.** No es un lector con permisos extra: no ve el catálogo, las
fichas, las listas ni el formulario de propuesta. Sí puede editar libros publicados y entrar en la
página de inicio.

La cookie de sesión no se puede leer desde JavaScript y el navegador no la envía en formularios que
vengan de otras webs.

---

## 5. Reseñas, búsqueda y verificación

*(Antonio)*

**Reseñas** (`includes/resenas.php`): el mismo formulario sirve para escribir una reseña o
editarla. Junto a la media se muestra cuántas reseñas hay, para que una sola puntuación de 5 no
parezca la opinión de todos. Para borrar una reseña se comprueba que sea del usuario que tiene la
sesión, así que cambiar un número en la petición no permite borrar la de otro.

**Búsqueda:** el catálogo y «Mis listas» filtran por título, autor y género, y se pueden combinar.
Los filtros van en la URL (GET), así que una búsqueda se puede guardar o compartir. Los datos de la
búsqueda nunca se pegan dentro de la consulta: se pasan aparte, como parámetros.

**Verificación de propuestas:** un libro propuesto siempre entra como `pendiente`; ese valor lo
pone el servidor, no el formulario. Antes de guardarlo se comprueba que estén todos los campos, que
el ISBN no exista ya y que el género sea válido. El administrador aprueba o rechaza las propuestas,
y puede editar o borrar los libros publicados.

---

## 6. Cliente frente a servidor

*(Manuel)*

La idea es sencilla: **el navegador ayuda, el servidor decide.**

| Tarea | Navegador (JavaScript) | Servidor (PHP) |
|---|---|---|
| Validar formularios | Avisa antes de enviar | Comprueba de verdad |
| Guardar datos y comprobar permisos | No | Sí |
| Efectos visuales y modo oscuro | Sí | No |
| Generar el HTML | No | Sí |

- `form-validations.js` — valida los formularios con expresiones regulares antes de enviarlos.
- `theme.js` — cambia entre modo claro y oscuro y recuerda la elección.
- `navbar-logo.js` — animación del logotipo.
- `sonido-pag.js` — sonido de pasar página al abrir un libro.

Todo lo que comprueba el navegador se vuelve a comprobar en el servidor. Si el JavaScript falla o
está desactivado, la aplicación sigue funcionando.

---

## 7. Seguridad

| Riesgo | Cómo se evita |
|---|---|
| Inyección SQL (meter órdenes en la base de datos a través de un formulario) | Todas las consultas son preparadas: los datos del usuario van aparte y nunca se mezclan con el SQL |
| XSS (colar código en la página a través de un texto) | Todo lo que escribe un usuario se muestra con `htmlspecialchars()` |
| Contraseñas robadas | Se guardan cifradas con `password_hash()`, nunca en claro |
| Averiguar qué correos tienen cuenta | El login da el mismo error si falla el correo o la contraseña |
| Reutilizar una sesión ajena | Al iniciar sesión se cambia el identificador de sesión |
| Robar la cookie de sesión | La cookie no es accesible desde JavaScript ni se envía desde otras webs |
| Entrar en páginas sin permiso | Cada página comprueba quién es el usuario al cargar y otra vez al recibir un formulario |
| Administrador usando funciones de lector | El catálogo y las fichas lo devuelven a moderación |
| Redirigir a otra web después del login | Solo se aceptan rutas del propio proyecto |
| Cambiar ids en la petición | Los ids se validan como números y el usuario siempre sale de la sesión |
| Hacerse administrador | El registro siempre crea lectores |
| Publicar un libro sin moderación | El estado `pendiente` lo pone el servidor |
| Datos fuera de rango | La base de datos rechaza puntuaciones o estados no permitidos |
| Enviar dos veces un formulario | Tras cada envío se redirige a otra página |
| Subir contraseñas al repositorio | `config.php` no se sube; solo `config.example.php` |
| Mostrar detalles internos al fallar | Los errores van al registro del servidor y el usuario ve un mensaje genérico |

La conexión con la base de datos (`conexion.php`) usa PDO con consultas preparadas reales del
motor. Si falta `config.php`, usa los valores por defecto de XAMPP para que el proyecto arranque en
una instalación nueva; en un servidor real `config.php` sería obligatorio.

### Auditoría de seguridad

Antes de la entrega se revisó todo el código buscando fallos.

| Qué se revisó | Resultado |
|---|---|
| Todas las consultas a la base de datos | Todas son preparadas. La única consulta directa es la lista de géneros, que es fija y no recibe datos del usuario |
| Todo lo que se imprime en las páginas | Todo pasa por `htmlspecialchars()` o se convierte a número. Escribir `<script>` en el buscador muestra el texto tal cual |
| El acceso a cada página | Moderación solo para el administrador; listas y propuestas solo con sesión; login y registro no se muestran con la sesión abierta |
| Cada formulario | El usuario sale siempre de la sesión, los ids se validan y las reseñas y listas solo admiten libros publicados |
| El script `schema.sql` | Se importa sin errores en una base de datos vacía y crea las mismas tablas que usa la aplicación. Las dos cuentas de prueba entran con las contraseñas de [`instalacion.md`](instalacion.md) |

**Fallo corregido:** la función que aparta al administrador de las páginas de lector existía, pero
ninguna página la usaba. El administrador podía abrir el catálogo y, enviando el formulario de una
ficha, publicar reseñas o guardar libros en una lista. Ahora el catálogo y las fichas la usan.

**Mejoras posibles** que quedan fuera del alcance del proyecto:

- Los formularios no llevan un token anti-CSRF. La configuración de la cookie ya impide que otra
  web envíe formularios con la sesión del usuario en los navegadores actuales, pero el token sería
  la protección completa.
- Cerrar sesión es un enlace normal: otra web podría cerrar la sesión de alguien, aunque no hacer
  nada en su nombre.
- No hay límite de intentos en el login.
