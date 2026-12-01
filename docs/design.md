# Diseño

Para quién es BookVerse, cómo se navega, cómo pasamos de los wireframes a la web y la guía de
estilo que hemos seguido.

- Prototipo en Figma: [Wireframes de la plataforma lectora](https://www.figma.com/make/UIoSnVJejjzYC8s7mosjer/Wireframes-deplataforma-lectora?code-node-id=0-6&p=f&t=iuisifShVjXlhJFW-0&fullscreen=1&previewroute=%2F%23header)
- Wireframes exportados: [`img/wireframes/desktop/`](img/wireframes/desktop/) y [`img/wireframes/mobile/`](img/wireframes/mobile/)

## 1. Público

Gente a la que le gusta leer y quiere apuntar lo que lee y ver qué opinan otros antes de empezar
un libro. No hace falta saber nada técnico.

- **Lector habitual:** guardar libros y escribir reseñas rápido, desde la propia ficha.
- **Lector ocasional:** descubrir qué leer, con el buscador y las estrellas a la vista.
- **Quien propone un libro:** un formulario corto y un mensaje claro al enviarlo.
- **Administrador:** un panel sencillo para aprobar o rechazar propuestas.

Pensamos que se usaría sobre todo desde el móvil para consultar y desde el ordenador para escribir
reseñas o moderar, por eso cada vista tiene wireframe en las dos anchuras.

## 2. Navegación

Todo va con enlaces y formularios normales y las páginas las genera el servidor. La barra de
navegación (`includes/navbar.php`) cambia según quién haya entrado:

| Sin sesión | Lector | Administrador |
|---|---|---|
| Inicio, Catálogo, Proponer un libro, Mis listas, Iniciar sesión | Lo mismo, con «Hola, *nombre*» y Cerrar sesión | Inicio, Moderación y Cerrar sesión |

El recorrido normal es Inicio → Catálogo → Ficha → reseña o añadir a la lista. Por otro lado,
Proponer un libro → queda pendiente → el administrador lo aprueba o lo rechaza. Después de cada
formulario se redirige y sale un mensaje, para que al recargar no se envíe dos veces.

## 3. Vistas y wireframes

Primero hicimos cada vista en Figma, en escritorio y en móvil, y luego la maquetamos.

| Vista | Archivo | Wireframes |
|---|---|---|
| Inicio | `views/home.php` | [escritorio](img/wireframes/desktop/frame1-home.webp) · [móvil](img/wireframes/mobile/frame1-home.webp) |
| Catálogo | `views/catalog.php` | [escritorio](img/wireframes/desktop/frame2-catalog.webp) · [móvil](img/wireframes/mobile/frame2-catalog.webp) |
| Ficha del libro | `views/book.php` | [escritorio](img/wireframes/desktop/frame3-book-detail.webp) · [móvil](img/wireframes/mobile/frame3-book-detail.webp) |
| Login y registro | `auth/login.php`, `auth/register.php` | [escritorio](img/wireframes/desktop/frame4-login.webp) · [móvil](img/wireframes/mobile/frame4-login.webp) |
| Proponer un libro | `views/book-form.php` | [escritorio](img/wireframes/desktop/frame5-book-form.webp) · [móvil](img/wireframes/mobile/frame5-book-form.webp) |
| Mis listas | `views/my-lists.php` | [escritorio](img/wireframes/desktop/frame7-my-lists.webp) · [móvil](img/wireframes/mobile/frame7-my-lists.webp) |
| Moderación | `views/administration.php` | [escritorio](img/wireframes/desktop/frame8-moderation.webp) · [móvil](img/wireframes/mobile/frame8-moderation.webp) |

### Del wireframe a la web

A la izquierda el wireframe y a la derecha cómo quedó. La estructura es la misma (cabecera, panel
con barra lateral y tarjetas); lo que cambia es sobre todo el acabado.

| Vista | Wireframe | Versión final |
|---|---|---|
| Inicio | <img src="img/wireframes/desktop/frame1-home.webp" alt="Wireframe de inicio" width="320"> | <img src="img/tests/P-01-home-desktop.jpg" alt="Inicio terminado" width="320"> |
| Catálogo | <img src="img/wireframes/desktop/frame2-catalog.webp" alt="Wireframe del catálogo" width="320"> | <img src="img/tests/P-02-catalog-desktop.jpg" alt="Catálogo terminado" width="320"> |
| Ficha del libro | <img src="img/wireframes/desktop/frame3-book-detail.webp" alt="Wireframe de la ficha" width="320"> | <img src="img/tests/P-08b-book-reviews.jpg" alt="Ficha terminada con reseñas" width="320"> |
| Escribir una reseña | — (no estaba en Figma) | <img src="img/tests/P-09a-review-modal.jpg" alt="Ventana para escribir una reseña" width="320"> |
| Login | <img src="img/wireframes/desktop/frame4-login.webp" alt="Wireframe del login" width="320"> | <img src="img/tests/P-04a-login-form.jpg" alt="Login terminado" width="320"> |
| Proponer un libro | <img src="img/wireframes/desktop/frame5-book-form.webp" alt="Wireframe del formulario" width="320"> | <img src="img/tests/P-26a-proposal-form.jpg" alt="Formulario terminado" width="320"> |
| Mis listas | <img src="img/wireframes/desktop/frame7-my-lists.webp" alt="Wireframe de Mis listas" width="320"> | <img src="img/tests/P-07-my-lists.jpg" alt="Mis listas terminada" width="320"> |
| Moderación | <img src="img/wireframes/desktop/frame8-moderation.webp" alt="Wireframe de moderación" width="320"> | <img src="img/tests/P-14-moderation-panel.jpg" alt="Panel de moderación terminado" width="320"> |

Lo que cambiamos respecto a Figma:

- Añadimos una **ventana para escribir la reseña** (un modal de Bootstrap); en Figma la ficha solo
  mostraba las reseñas.
- Donde había portadas de relleno ponemos la **portada real**, y si un libro no tiene, una portada
  hecha con CSS con su título y autor.
- Pusimos un **banner común** (título, texto y contadores) en las páginas interiores para que todas
  tengan la misma cabecera.
- Añadimos el **modo oscuro**, que no estaba en los wireframes.

## 4. Guía de estilo

### Colores

La paleta la sacamos de Figma:

<img src="img/wireframes/desktop/frame9-palette.webp" alt="Paleta de colores en Figma" width="640">

En el CSS todos los colores son variables, en `assets/css/base/variables.css`. El modo oscuro
(`assets/css/base/dark.css`) solo cambia el valor de esas variables.

| Para qué | Variable | Claro | Oscuro |
|---|---|---|---|
| Fondo de la página | `--bg-page` | `#f5efe3` | `#191714` |
| Paneles y tarjetas | `--bg-paper` | `#fffdf8` | `#221f1b` |
| Texto | `--color-text` | `#4f4a41` | `#dcd3c3` |
| Títulos | `--color-heading` | `#333a3a` | `#f3ebdd` |
| Enlaces | `--color-link` | `#835a1b` | `#e0b66d` |
| Cabecera y botón principal | `--color-slate` | `#3f3f43` | `#4a4e54` |
| Dorado (marca y estrellas) | `--color-gold` | `#c98e34` | `#c98e34` |
| Aprobar / éxito | `--color-success` | `#477451` | `#4a7d55` |
| Rechazar, eliminar / error | `--color-danger` | `#914d42` | `#a5503f` |

Comprobamos que el texto tenga buen contraste en los dos modos.

### Letra

No cargamos fuentes de fuera, usamos las del sistema:

- **Títulos:** Georgia (serif), para que tenga aire de libro.
- **Texto y formularios:** Segoe UI o la fuente del sistema, que se lee bien en pantalla.
- **Marca «BookVerse»:** Palatino en cursiva.

Los tamaños van de 12 px (el mínimo) a 24 px.

### Formas y componentes

Bordes redondeados de 8, 12 y 16 px y sombras suaves. Los componentes que se repiten:

- Botones: principal (`.btn-main`), dorado (`.btn-gold`), de línea (`.btn-line`), aprobar
  (`.btn-ok`) y peligro (`.btn-danger-solid`).
- Tarjeta de libro del catálogo (`.book-card`) y tarjeta del panel de moderación (`.moderation-card`).
- Cajas de la barra lateral (`.box`), etiquetas de estado (`.tag`) y alertas de Bootstrap.
- El banner de las páginas interiores (`includes/banner.php`).

Todos los botones y enlaces cambian al pasar el ratón y tienen un borde visible al llegar con el
teclado.

### Cómo está organizado el CSS

Cada página enlaza `assets/css/styles.css`, que importa el resto en este orden: `base/`
(variables y estilos generales), `layout/` (cabecera, panel y pie), `components/` (botones, cajas,
textos) y `pages/` (una hoja por vista). `dark.css` se enlaza aparte. Bootstrap 5.3.3 lo usamos para
la rejilla, el menú plegable y el modal, y encima va nuestro CSS.

## 5. Modo oscuro

Hay un botón de sol y luna en la cabecera. `theme.js` se carga antes que el resto para poner el
tema antes de que se vea la página. Si el usuario ya eligió uno, se usa ese (está guardado en una
cookie); si no, el del sistema.

## 6. Responsive

Usamos Grid y Flexbox con estos cortes:

- **Hasta 992 px:** el menú se pliega en el botón de hamburguesa.
- **Hasta 680 px:** la cabecera del catálogo pasa a una columna.
- **Hasta 600 px:** todo a una columna, botones a todo el ancho y el pie apilado.

En escritorio las páginas tienen barra lateral y contenido; en móvil todo va uno debajo de otro.
Las capturas de móvil y tableta están en el registro de pruebas de [`user-guide.md`](user-guide.md).

## 7. Accesibilidad

- Un solo `h1` por página y etiquetas como `header`, `nav`, `main` y `footer`.
- Todos los campos tienen su `label`.
- Las imágenes que solo decoran llevan `alt=""`; las demás, un texto que las describe.
- Los estados llevan texto, no solo color.
- El vídeo empieza en silencio y el audio y el vídeo tienen controles.
- Si el sistema pide menos movimiento (`prefers-reduced-motion`), quitamos las animaciones.

## 8. Validación del CSS

Pasamos las 17 hojas por el [validador del W3C](https://jigsaw.w3.org/css-validator/) con el perfil
CSS 3, una por una (en modo texto el validador no sigue los `@import`).

Al principio salieron **9 errores** en dos archivos: `dark.css` (5) y `home.css` (4). Eran
`fill`, `stroke` y parecidas, que usábamos en CSS para los iconos SVG del botón de tema y de la
lupa del buscador. Funcionan en los navegadores, pero son propiedades de SVG y el perfil CSS 3 no
las reconoce.

Lo arreglamos quitándolas del CSS y poniéndolas como atributos del propio SVG:

```html
<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
```

Con `stroke="currentColor"` el icono sigue cogiendo el color del botón, así que se ve igual y cambia
con el tema. Al volver a validar, **las 17 hojas dan 0 errores**.

Quedan 135 avisos, pero casi todos son el mismo: el validador dice que no puede comprobar las
variables CSS (`var(--…)`) porque se resuelven al cargar la página. Los de `styles.css` son porque
no revisa los `@import`.

| Archivo | Antes | Después |
|---|---|---|
| `base/dark.css` | [5 errores](img/validation/dark-css-before.jpg) | [0 errores](img/validation/dark-css-after.jpg) |
| `pages/home.css` | [4 errores](img/validation/home-css-before.jpg) | [0 errores](img/validation/home-css-after.jpg) |
| `base/variables.css` | [0 errores, 0 avisos](img/validation/variables-css-valid.jpg) | — |
