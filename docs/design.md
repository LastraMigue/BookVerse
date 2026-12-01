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

La paleta parte de Figma y está implementada principalmente como variables CSS en
`assets/css/base/variables.css`. `assets/css/base/dark.css` redefine esos tokens para el tema oscuro
y añade ajustes puntuales para algunos componentes y para Bootstrap.

<img src="img/wireframes/desktop/frame9-palette.webp" alt="Paleta de colores en Figma" width="640">

En el CSS todos los colores son variables, en `assets/css/base/variables.css`. El modo oscuro
(`assets/css/base/dark.css`) solo cambia el valor de esas variables.

| Para qué | Variable | Claro | Oscuro |
|---|---|---|---|
| Fondo de la página | `--bg-page` | `#f5efe3` | `#191714` |
| Paneles y tarjetas | `--bg-paper` | `#fffdf8` | `#221f1b` |
| Superficie suave | `--bg-soft` | `#f8f3e9` | `#2a2621` |
| Texto | `--color-text` | `#4f4a41` | `#dcd3c3` |
| Texto secundario | `--color-text-muted` | `#6b665b` | `#aaa190` |
| Títulos | `--color-heading` | `#333a3a` | `#f3ebdd` |
| Enlaces | `--color-link` | `#835a1b` | `#e0b66d` |
| Botón principal | `--color-slate` | `#3f3f43` | `#4a4e54` |
| Dorado (marca y estrellas) | `--color-gold` | `#c98e34` | `#c98e34` |
| Aprobar / éxito | `--color-success` | `#477451` | `#4a7d55` |
| Rechazar, eliminar / error | `--color-danger` | `#914d42` | `#a5503f` |

La mayoría de colores compartidos usan estas variables; algunos componentes conservan valores
locales para estados concretos. Los textos y fondos principales se revisan en ambos temas para
mantener el contraste.

### Letra

No cargamos fuentes de texto externas; usamos las fuentes del sistema:

- **Títulos:** Georgia, con Times New Roman y serif como alternativas.
- **Texto y formularios:** Segoe UI, system-ui o Arial.
- **Marca «BookVerse»:** Palatino en cursiva y negrita.

La escala común va de 12 a 24 px (`--text-xs` a `--text-2xl`). Los títulos de página y el titular
del inicio usan tamaños fluidos con `clamp()` y pueden superar esa escala.

### Formas y componentes

Bordes redondeados de 8, 12 y 16 px (`--radius-sm`, `--radius`, `--radius-lg`), además de formas
circulares o tipo píldora en componentes concretos. Se usan sombras suaves en paneles y estados
hover. Los componentes que se repiten:

- Botones: principal (`.btn-main`), dorado (`.btn-gold`), de línea (`.btn-line`), fantasma
  (`.btn-ghost`), aprobar (`.btn-ok`) y variables (`.btn-danger-line`,
  `.btn-danger-solid`).
- Tarjeta de libro del catálogo (`.book-card`) y tarjeta del panel de moderación (`.moderation-card`).
- Cajas de la barra lateral (`.box`), etiquetas de estado (`.tag`) y alertas de Bootstrap.
- El banner de las páginas interiores (`includes/banner.php`).

Los botones y componentes interactivos principales tienen estados hover y/o `:focus-visible` para
que se puedan localizar con el teclado.

### Cómo está organizado el CSS

Cada página carga Bootstrap 5.3.3 y después `assets/css/styles.css`, que importa los estilos en este
orden: `base/` (variables y reglas generales), `layout/` (cabecera, panel y pie), `components/`
(tipografía, botones y cajas) y `pages/` (estilos de cada vista). `base/dark.css` se carga aparte,
después de la hoja principal. Bootstrap aporta la rejilla y componentes como el menú plegable y el
modal; Bootstrap Icons se carga desde CDN para los iconos de sol y luna.

## 5. Modo oscuro

Hay un botón con iconos Bootstrap de sol y luna en la cabecera. `theme.js` se carga antes que el
resto para aplicar `data-theme` antes de que se vea la página. Si el usuario ya eligió un tema, se
recupera de una cookie; si no, se usa la preferencia del sistema. `dark.css` combina la redefinición
de variables con ajustes específicos para la cabecera, campos y componentes de Bootstrap.

## 6. Responsive

Usamos Grid y Flexbox con breakpoints específicos por componente, no un único corte para toda la
web:

- **Hasta 991,98 px:** la navegación se pliega en el botón de menú.
- **Hasta 980 px:** la cuadrícula del catálogo pasa de tres columnas a dos; hasta 420 px pasa a una.
- **Hasta 860 px:** el panel adapta la disposición de la barra lateral y el contenido.
- **Hasta 760 px:** se ajusta la vista de autenticación.
- **Hasta 680 px:** se compacta la cabecera.
- **Hasta 600 px:** el banner interior y algunas estructuras, como el pie, se apilan.

En pantallas estrechas los componentes reducen columnas o se apilan según su función. Las capturas
de móvil y tableta están en el registro de pruebas de [`user-guide.md`](user-guide.md).

## 7. Accesibilidad

- Un solo `h1` por página y etiquetas como `header`, `nav`, `main` y `footer`.
- Todos los campos tienen su `label`.
- Las imágenes que solo decoran llevan `alt=""`; las demás, un texto que las describe.
- Los estados llevan texto, no solo color.
- El vídeo empieza en silencio y el audio y el vídeo tienen controles.
- `:focus-visible` hace visibles los focos de teclado en botones, navegación y tarjetas.
- `prefers-reduced-motion` desactiva el movimiento hover de las tarjetas del catálogo.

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
