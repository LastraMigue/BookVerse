# Memoria técnica

Cómo está hecho BookVerse por dentro. Cada parte la ha escrito quien la programó:

- Arquitectura, datos, sesiones y seguridad: **Migue**
- Reseñas, búsqueda, listas y moderación: **Antonio**
- Cliente y servidor: **Manuel**
- JavaScript, herramientas y depuración: **Migue**

## 1. Arquitectura

Es una web "de las de siempre": el navegador pide una página, Apache se la pasa a PHP, PHP consulta
la base de datos y devuelve el HTML ya montado. No hay API ni `fetch()`, todo va con enlaces y
formularios (GET y POST).

```
Navegador ──petición──▶ Apache ──▶ PHP ──▶ MariaDB
    ▲                                │
    └──────── HTML + CSS + JS ───────┘
```

**Cómo se ejecuta el PHP.** En XAMPP, PHP va cargado como módulo de Apache. Cuando llega una
petición a un archivo `.php`, Apache no lo manda tal cual: se lo da al intérprete de PHP, que
ejecuta el script de arriba abajo (sesión, consultas, `if`, bucles…) y lo que sale con `echo` o
`<?= ?>` es el HTML que recibe el navegador. Por eso el usuario nunca ve el código PHP, solo el
resultado. Cada petición es independiente; lo que hay que recordar entre páginas (quién ha
entrado) va en la sesión.

**Por qué así y no todo en el navegador:** quién ha entrado y qué puede hacer se decide en el
servidor, donde nadie puede tocarlo. Además la aplicación es sobre todo consultar y rellenar
formularios, así que no hacía falta nada más complicado.

- **Ventajas:** es más sencillo, la seguridad está en un solo sitio y la web funciona aunque falle
  el JavaScript.
- **Inconvenientes:** cada acción recarga la página entera, y el servidor trabaja más porque monta
  todo el HTML. Para que se note menos, después de cada formulario redirigimos y mostramos un
  mensaje.

**Herramientas del servidor:** XAMPP con Apache, PHP 8.2 y MariaDB 10.4 (compatible con MySQL),
PDO para hablar con la base de datos porque permite consultas preparadas, y phpMyAdmin para
importar `schema.sql` y mirar los datos mientras probábamos.

### Carpetas

```
index.php            Redirige a views/home.php
config.example.php   Plantilla de la conexión (config.php no se sube a Git)
views/               Páginas: home, catalog, book, book-form, my-lists, administration
auth/                login, register, logout
includes/            Conexión, permisos, consultas y piezas comunes (navbar, banner, footer)
assets/              css, js, img, audio, video, media
docs/                Documentación y sql/schema.sql
```

Todas las páginas siguen el mismo orden: cargar `auth.php`, comprobar quién puede entrar,
procesar el formulario si lo hay, redirigir, leer los datos y pintar la página.

## 2. Ejemplo: qué pasa al enviar una reseña

1. `form-validations.js` comprueba que haya puntuación y que el texto tenga de 5 a 1000 caracteres.
   Si falta algo, avisa y no envía.
2. Llega el POST a `book.php`. `auth.php` recupera la sesión y abre la conexión.
3. PHP vuelve a validar los datos. Lo del navegador es comodidad; lo que cuenta es esto.
4. Se guarda la reseña. El usuario se saca de la sesión, nunca del formulario, así que nadie puede
   escribir en nombre de otro. La base de datos no deja dos reseñas del mismo usuario en un libro.
5. Se redirige otra vez a la ficha, para que al recargar no se envíe dos veces.
6. Se pinta la ficha con la reseña nueva y la media recalculada, con todo el texto escapado.

## 3. Datos

Cinco tablas: `usuarios`, `generos`, `libros`, `resenas` y `lista_lecturas`. El diagrama y las
reglas de cada una están en [`data-model.md`](data-model.md) y el script en
[`sql/schema.sql`](sql/schema.sql).

Un par de decisiones que tomamos:

- La **media de puntuaciones no se guarda**, se calcula con `AVG` cada vez. Si la guardáramos
  habría que actualizarla con cada reseña nueva, editada o borrada.
- Las reglas importantes están **en la propia base de datos** (correo e ISBN únicos, puntuación de
  1 a 5, estados permitidos), así que aunque alguien se salte el formulario no entran datos malos.
- Si se borra un libro o un usuario, se borran también sus reseñas y sus listas (`ON DELETE CASCADE`).

## 4. Sesiones y permisos

Todo el control de acceso está en `includes/auth.php`, que se carga al principio de cada página.
Las funciones principales:

- `exigirSesion()`: sin sesión, al login; si es el administrador, a moderación.
- `exigirAdmin()`: solo deja pasar al administrador.
- `verificarAccesoPaginaPublica()`: saca al administrador del catálogo y las fichas.
- `redirigirSiAutenticado()`: quien ya ha entrado no ve el login ni el registro.
- `iniciarSesionUsuario()` y `cerrarSesionUsuario()`: entrar y salir.
- `obtenerBaseUrl()`: calcula la ruta del proyecto, esté en la carpeta que esté. Así funciona igual
  en el ordenador de cada uno.

El administrador **solo modera**: no ve el catálogo, ni las listas, ni el formulario de proponer.
La cookie de sesión es `HttpOnly` (JavaScript no puede leerla) y `SameSite=Lax`.

## 5. Reseñas, búsqueda, listas y moderación

*(Antonio)*

**Reseñas** (`includes/resenas.php`). El mismo formulario sirve para escribir y para editar la
reseña. Al lado de la media enseñamos cuántas reseñas hay, para que un solo 5 no parezca la
opinión de todos. Para borrar una reseña se comprueba que sea del usuario de la sesión, así que
cambiando el id en la petición no se puede borrar la de otro.

**Búsqueda.** El catálogo y «Mis listas» filtran por título, autor y género, y se pueden combinar.
Van por GET, así que la búsqueda queda en la URL y se puede compartir. Solo se añaden a la consulta
los filtros que se han rellenado, siempre como parámetros:

```sql
SELECT l.id AS libro_id, l.titulo, l.autor, g.nombre AS genero, ll.estado, ll.fecha
FROM lista_lecturas ll
INNER JOIN libros l ON ll.libro_id = l.id
LEFT JOIN generos g ON l.genero_id = g.id
WHERE ll.usuario_id = :usuario_id
  AND l.titulo LIKE :busqueda
  AND l.genero_id = :genero_id
  AND l.autor LIKE :autor
ORDER BY ll.fecha DESC
```

La condición `ll.usuario_id = :usuario_id` va siempre, así que nunca se ven los libros de otra
persona.

**Listas de lectura** (`includes/lista.php` y `views/my-lists.php`). Los libros salen agrupados en
«Por leer», «Leyendo ahora» y «Leídos». Los contadores se calculan sobre la lista completa, así que
buscar algo no cambia los números. Cambiar el estado en el desplegable envía el formulario solo, y
«Quitar» pide confirmación y borra el libro de la lista (no del catálogo). Las dos acciones van por
POST, exigen sesión y solo tocan la fila de ese usuario.

**Propuestas y moderación.** Un libro propuesto siempre entra como `pendiente`, y eso lo pone el
servidor, no el formulario. En el panel, el administrador ve las propuestas con quién las hizo y
cuándo, y puede aprobarlas (pasan al catálogo), editarlas o rechazarlas (piden confirmación y
quedan como `rechazado`, sin borrarse). `moderarLibro()` solo cambia libros que siguen pendientes,
así que pulsar dos veces no hace nada raro.

**Portadas.** Al proponer un libro se puede subir una imagen. PHP comprueba que pese como mucho
2 MB y que sea de verdad JPG, PNG o WebP: lo mira con `finfo` en el contenido, no en el nombre,
así que un texto renombrado a `.png` no pasa. Se guarda en `assets/img/uploads/` con el id del
libro como nombre (por ejemplo `12.webp`), y si se borra el libro se borra también la imagen. Los
libros de ejemplo usan las portadas de `assets/img/covers/`, que se buscan por el título. Si un
libro no tiene imagen, se pinta una portada con CSS.

## 6. Cliente y servidor

*(Manuel)*

La idea es que **el navegador ayuda y el servidor decide**: el JavaScript avisa antes de enviar y
hace los efectos visuales, pero guardar datos, comprobar permisos y generar el HTML es cosa de PHP.
Todo lo que valida el navegador se vuelve a validar en el servidor, y si el JavaScript falla la web
sigue funcionando.

**Cómo se engancha el JavaScript al HTML.** Los scripts son archivos externos en `assets/js/`:

- `theme.js` va en el `<head>` **sin `defer`**, para que ponga el tema antes de pintar la página y
  no haya un parpadeo de blanco a oscuro.
- `form-validations.js` va en el `<head>` con **`type="module"`**. Un módulo se comporta como un
  script con `defer`: se descarga sin parar la página y se ejecuta cuando el HTML ya está leído.
  Él mismo importa `reglas.js`.
- `sonido-pag.js` solo hace falta en el catálogo; también es un módulo y va al final del `<body>`.
- Los tres esperan al evento `DOMContentLoaded` antes de buscar sus elementos.
- No hay `onclick` en el HTML. Los scripts buscan los elementos (`getElementById`,
  `querySelector`) y les añaden eventos con `addEventListener`. Para marcar formularios usamos
  atributos `data-*`: `data-confirm` pide confirmación antes de enviar y `data-autosave` envía el
  formulario al cambiar el desplegable.

Lo que hace cada script:

- `form-validations.js`: valida login, registro, propuesta y reseña, pide confirmación antes de
  borrar y guarda solo el estado en «Mis listas».
- `reglas.js`: las reglas de validación que usa el archivo anterior.
- `theme.js`: modo claro y oscuro, guardado en una cookie.
- `sonido-pag.js`: sonido de pasar página al abrir un libro del catálogo.

## 7. Seguridad

Lo principal que hemos tenido en cuenta:

- **Inyección SQL:** todas las consultas son preparadas, los datos van aparte del SQL.
- **XSS:** todo lo que escribe un usuario se imprime con `htmlspecialchars()`.
- **Contraseñas:** cifradas con `password_hash()` y comprobadas con `password_verify()`.
- **Login:** el mismo mensaje de error si falla el correo o la contraseña, para no dar pistas de qué
  cuentas existen. Al entrar se regenera el id de sesión.
- **Permisos:** cada página comprueba quién es el usuario al cargar y otra vez al recibir un
  formulario. El registro siempre crea lectores y el estado `pendiente` lo pone el servidor.
- **Redirecciones:** después del login solo se vuelve a páginas del propio proyecto.
- **Configuración:** `config.php` no se sube a Git; se sube `config.example.php`. Si falta,
  `conexion.php` usa los valores por defecto de XAMPP.
- **Errores:** van al log del servidor y al usuario le sale un mensaje genérico.

Antes de entregar repasamos todas las consultas, todo lo que se imprime y los permisos de cada
página. Encontramos un fallo: el administrador podía abrir el catálogo y, enviando el formulario de
una ficha, dejar reseñas. Lo arreglamos llamando a `verificarAccesoPaginaPublica()` en el catálogo
y en las fichas.

Cosas que se podrían mejorar y no nos ha dado tiempo: un token anti-CSRF en los formularios (ahora
nos apoyamos en `SameSite=Lax`), que cerrar sesión no sea un simple enlace y un límite de intentos
en el login.

## 8. JavaScript, herramientas y depuración

*(Migue)*

### Patrón módulo

Usamos los módulos de JavaScript (`import` y `export`). Lo que hay dentro de un módulo no se ve
desde fuera; solo sale lo que se exporta:

```js
// reglas.js
export const PATRON_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
export const Reglas = { obligatorio, longitud, maximo, patron };

// form-validations.js
import { Reglas, PATRON_EMAIL } from './reglas.js';
export class Validador { /* … */ }
```

En el HTML se cargan con `<script type="module">`. Así dos archivos con funciones que se llamen
igual no se pisan y no dejamos variables globales.

`theme.js` es la excepción a propósito: un módulo siempre espera a que se lea el HTML, y el tema
tiene que ponerse antes de pintar la página. Por eso es un script normal en el `<head>`.

### Patrón Singleton: el gestor del tema

`theme.js` define la clase `GestorTema`. Solo puede haber un gestor del tema por página, así que se
consigue con `GestorTema.getInstance()`, que la primera vez lo crea y después devuelve siempre el
mismo:

```js
static getInstance() {
  if (!GestorTema.instancia) {
    GestorTema.instancia = new GestorTema();
  }
  return GestorTema.instancia;
}
```

Sus métodos son `leerCookie()`, `guardarCookie()`, `aplicar()`, `actual()`, `cambiar()` y
`prepararBoton()`.

### El tema en una cookie

`theme.js` guarda el modo claro u oscuro en la cookie `bookverse_tema` durante un año. Es una
preferencia sin datos personales; la sesión y las contraseñas nunca van en cookies que lea JS.

- **Guardar:** `document.cookie = "bookverse_tema=dark; max-age=31536000; path=/; SameSite=Lax"`.
  `max-age` va en segundos, por eso convertimos los días con `Number(dias) * 24 * 60 * 60`.
- **Leer:** `document.cookie` devuelve todas las cookies juntas (`"a=1; b=2"`), así que las
  separamos con `split('; ')` y las recorremos con un bucle hasta encontrar la nuestra.
- Si no hay cookie o tiene un valor raro, se empieza en modo claro.

### El objeto `Validador`

Al principio el login y el formulario de libros repetían el mismo código para enseñar errores, así
que lo juntamos en una clase, `Validador`:

- **Propiedades:** `formulario`, `errores` (un array) y `cajaErrores`.
- **Métodos:** `validarCampo()` aplica una lista de reglas a un campo; `comprobar()` sirve para
  cosas de varios campos, como que coincidan las contraseñas; `mostrarErrores()` y
  `limpiarErrores()` pintan o esconden la lista (con `createElement` y `textContent`, nunca HTML en
  texto); y `alEnviar()` escucha el `submit` y llama a `preventDefault()` si hay errores.

Las reglas están en otro objeto, `Reglas` (`obligatorio`, `longitud`, `maximo` y `patron`), en
`reglas.js`. Funciona como una pequeña fábrica (patrón Factory): cada método crea y devuelve un
objeto regla con su comprobación y su mensaje, así no se repite el mismo código en cada formulario.
Por ejemplo, el correo:

```js
v.validarCampo(campos.email, [
  Reglas.obligatorio('El correo electrónico es obligatorio.'),
  Reglas.patron(PATRON_EMAIL, 'El formato del correo electrónico no es válido.'),
  Reglas.maximo(150, 'El correo electrónico no puede superar los 150 caracteres.')
]);
```

Los mensajes y los límites son los mismos que en PHP. El código está comentado con JSDoc.

### Límites de los campos

Cada campo tiene un máximo de caracteres para que un texto muy largo no rompa el diseño. El mismo
límite está en tres sitios: `maxlength` en el HTML (no deja escribir más), las reglas de
`form-validations.js` y la validación de PHP con `mb_strlen()`, que es la que cuenta.

| Formulario | Campo | Caracteres | Por qué |
|---|---|---|---|
| Registro | Nombre | 2 a 30 | Es lo que cabe en el saludo de la cabecera |
| Login y registro | Correo | hasta 150 | El tamaño de la columna en la base de datos |
| Login y registro | Contraseña | 8 a 72 | `password_hash()` con bcrypt solo usa los 72 primeros |
| Proponer libro | Título | hasta 100 | Cabe en la tarjeta del catálogo y en la ficha |
| Proponer libro | Autor | hasta 60 | Cabe en la tarjeta y en el panel de moderación |
| Proponer libro | ISBN | hasta 20 | Un ISBN-13 con guiones ocupa 17 |
| Proponer libro | Descripción | hasta 1500 | Unos párrafos de sinopsis |
| Reseña | Comentario | 5 a 1000 | Una opinión, no un artículo |
| Buscadores | Título y autor | hasta 100 | El título más largo que se puede guardar |

Además, el CSS parte las palabras muy largas sin espacios (`overflow-wrap: anywhere`), corta el
nombre del saludo con «…» y deja la descripción de las tarjetas del catálogo en tres líneas. Lo
probamos con todos los campos al máximo, en escritorio y en móvil, y ningún texto se sale.

### Herramientas

Visual Studio Code para programar, XAMPP y phpMyAdmin para ejecutarlo en local, las herramientas
de desarrollo de Chrome y Edge (F12) para probar y depurar, Git y GitHub para trabajar en equipo
con ramas e issues, y el validador del W3C para el CSS.

### Cómo hemos depurado

1. **Consola.** Escribiendo `Tema.actual()` se ve el tema activo y con `Tema.cambiar()` se cambia
   sin pulsar el botón. En la captura pasa de `'light'` a `'dark'`.

   ![Consola de Chrome con Tema.actual() y Tema.cambiar()](img/debugging/console.png)

2. **Punto de interrupción.** En *Sources* abrimos `form-validations.js` y marcamos la línea de
   `if (this.hayErrores())`. Al enviar el registro vacío la ejecución se para ahí y en *Scope* se
   ve el `Validador` con su array `errores` y los cuatro mensajes.

   ![Chrome parado en un punto de interrupción de form-validations.js](img/debugging/breakpoint.png)

3. **Cookie.** En *Application → Cookies* aparece `bookverse_tema` con el valor `dark`, caducidad
   de un año y `SameSite=Lax`. Al lado se ve la de sesión de PHP, `PHPSESSID`, marcada como
   `HttpOnly`.

   ![Pestaña Application de Chrome con la cookie bookverse_tema](img/debugging/cookie.png)

Además de esto, probamos a mano: registro y propuesta vacíos (salen todos los errores juntos),
datos demasiado largos, una portada en PDF, cancelar el aviso de «Quitar» y cambiar el estado en
«Mis listas». El registro completo de pruebas está en [`user-guide.md`](user-guide.md).
