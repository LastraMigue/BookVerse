# Diseño e interfaz

Documento de diseño de **BookVerse**: a quién va dirigida la aplicación, cómo se navega por ella y
qué decisiones de aspecto se han tomado.

- **Prototipo en Figma:** [Wireframes de la plataforma lectora](https://www.figma.com/make/UIoSnVJejjzYC8s7mosjer/Wireframes-deplataforma-lectora?code-node-id=0-6&p=f&t=iuisifShVjXlhJFW-0&fullscreen=1&previewroute=%2F%23header)
- **Wireframes exportados:** [`docs/img/wireframes/wireframes-movil/`](img/wireframes/wireframes-movil/) y [`wireframes-pc/`](img/wireframes/wireframes-pc/)
- **Documento de diseño (PDF):** [`docs/PDFs/design document.pdf`](PDFs/design%20document.pdf)

---

## 1. Público objetivo

Personas aficionadas a la lectura que quieren llevar la cuenta de lo que leen y ver qué opinan
otras antes de empezar un libro. No se presupone ningún conocimiento técnico.

| Perfil | Qué busca | Qué implica para el diseño |
|---|---|---|
| Lector habitual | Guardar libros y escribir reseñas rápido | Acciones a un clic desde la ficha; el estado de cada libro visible sin abrir menús |
| Lector ocasional | Descubrir qué leer | Buscador en la portada y en el catálogo; estrellas legibles de un vistazo |
| Quien propone libros | Sugerir un título que falta | Formulario corto y mensaje claro al enviarlo |
| Administrador | Revisar y publicar propuestas | Panel sin distracciones: listas y acciones explícitas |

**Contexto de uso:** sobre todo móvil para consultar, escritorio para escribir reseñas o moderar.
Por eso cada vista tiene wireframe en las dos anchuras.

---

## 2. Navegación

Navegación tradicional: enlaces y formularios GET/POST, con las páginas generadas por el servidor.
No hay SPA ni carga parcial con `fetch()`. `index.php` redirige a la portada, así que la entrada es
siempre la misma.

`includes/navbar.php` se incluye en todas las páginas y cambia según quién tenga la sesión abierta:

| Sin sesión | Lector | Administrador |
|---|---|---|
| Inicio | Inicio | Inicio |
| Catálogo | Catálogo | Moderación |
| Proponer un libro | Proponer un libro | Cerrar sesión |
| Mis listas | Mis listas | |
| Iniciar sesión | Hola, *nombre* · Cerrar sesión | |

El administrador no ve el catálogo ni las listas: no es un usuario con permisos añadidos, es una
cuenta con una única función. Ocultar enlaces no es la protección: el servidor comprueba la sesión y
el tipo de cuenta en cada página y redirige cuando no corresponde.

**Recorrido habitual:** Inicio → Catálogo → Ficha del libro → reseña o añadir a una lista. En
paralelo: Proponer un libro → queda pendiente → el administrador lo publica.

Tras cada formulario que guarda algo hay una redirección y un mensaje en la página de destino, para
que al recargar no se repita el envío.

---

## 3. Vistas

Cada vista se bocetó primero en Figma, en móvil y en escritorio, y después se maquetó.

| Vista | Archivo | Hoja de estilo | Wireframe |
|---|---|---|---|
| Inicio | `views/home.php` | `css/pages/home.css` | `frame1-Inicio.webp` |
| Catálogo | `views/catalog.php` | `css/pages/catalog.css` | `frame2-catalogo.webp` |
| Ficha del libro | `views/book.php` | `css/pages/book.css` | `frame3-DetalleLibro.webp` |
| Proponer un libro | `views/book-form.php` | `css/pages/book-form.css` | `frame5-formulario.webp` |
| Mis listas | `views/my-lists.php` | `css/pages/lists.css` | `frame7-lista.webp` |
| Moderación | `views/administration.php` | `css/pages/admin.css` | `frame8-administrador.webp` |
| Acceso y registro | `auth/login.php`, `auth/register.php` | `css/pages/auth.css` | `frame4-login.webp` |

### Organización del CSS

Las vistas enlazan **dos hojas**: `css/styles.css`, que importa todo lo demás, y `css/base/dark.css`,
que se enlaza aparte para que el tema oscuro nunca llegue de caché. Ambas con `filemtime()` como
número de versión.

`styles.css` va de lo general a lo concreto:

| Carpeta | Contenido |
|---|---|
| `base/` | `variables.css` (sistema de diseño) y `base.css` (reset y ajustes de Bootstrap) |
| `layout/` | `header.css`, `panel.css` y `footer.css` |
| `components/` | `typography.css`, `buttons.css` y `boxes.css` |
| `pages/` | Una hoja por vista |

Bootstrap 5.3.3 se carga desde CDN para la rejilla, la barra plegable y el modal de reseña; el CSS
propio pone encima la identidad del proyecto.

---

## 4. Decisiones de aspecto

- **Papel sobre fondo cálido.** El contenido vive dentro de un panel color papel con borde fino y
  sombra suave: parece una hoja apoyada sobre una mesa y separa bien el contenido del marco.
- **Portada real cuando existe, dibujada cuando no.** Los libros que tienen imagen la muestran; el
  resto pinta un rectángulo con el color de su género y encima el título y el autor, de modo que el
  catálogo nunca queda con huecos.
  La imagen no se guarda en la base de datos: `obtenerPortadaLibro()` convierte el título en un
  nombre de archivo («Drácula» → `dracula.webp`) y la usa si existe en `assets/img/`. Añadir una
  portada nueva es dejar el archivo ahí con ese nombre, sin tocar el SQL ni el código.
  Todas las portadas son de dominio público; el pie de página lo acredita y el detalle está en
  [`multimedia.md`](multimedia.md).
- **Estrellas y número de reseñas juntos.** Se muestra la media junto al total, para que una sola
  reseña de 5 no se lea como un consenso.
- **Estados con color y texto.** Pendiente, publicado, rechazado; por leer, leyendo, leído. El color
  nunca es el único portador del significado.
- **Mensajes claros** de confirmación y error, con alertas de Bootstrap en la página de destino.
- **Jerarquía tipográfica sencilla:** un solo `h1` por página, `h2` para las secciones y una medida
  de línea cómoda.

---

## 5. Guía de estilo

### Sistema de variables

Todo el color, la letra y la forma salen de `css/base/variables.css`. El tema oscuro
(`css/base/dark.css`) se limita casi por completo a redefinir esas mismas variables bajo
`[data-theme="dark"]`, así que añadir un color nuevo al proyecto es declararlo una vez en cada tema.

| Uso | Variable | Tema claro | Tema oscuro |
|---|---|---|---|
| Fondo de página | `--bg-page` | `#f5efe3` | `#191714` |
| Papel / tarjetas | `--bg-paper` | `#fffdf8` | `#221f1b` |
| Superficie suave | `--bg-soft` | `#f8f3e9` | `#2a2621` |
| Texto principal | `--color-text` | `#4f4a41` | `#dcd3c3` |
| Titulares | `--color-heading` | `#333a3a` | `#f3ebdd` |
| Texto secundario | `--color-text-muted` | `#6b665b` | `#aaa190` |
| Enlaces | `--color-link` | `#835a1b` | `#e0b66d` |
| Acción principal | `--color-slate` | `#3f3f43` | `#4a4e54` |
| Acento y estrellas | `--color-gold` | `#c98e34` | `#c98e34` |
| Éxito | `--color-success` | `#477451` | `#4a7d55` |
| Peligro | `--color-danger` | `#914d42` | `#a5503f` |
| Bordes | `--border` | `#ddd3bf` | `#4a4238` |

El modo oscuro también redefine las variables de Bootstrap (`--bs-body-bg`, `--bs-border-color`…),
para que el modal, las alertas y los campos no se queden con su gris por defecto.

El color de cada género para las portadas se elige dentro de esta misma gama, comprobando el
contraste frente al texto del título.

### Tipografías

No se carga ninguna fuente externa: se usan pilas del sistema, declaradas también como variables.
Evitan una petición más y el parpadeo al cargar, y no hay licencia de terceros que gestionar.

| Variable | Pila | Uso |
|---|---|---|
| `--font-heading` | Georgia, "Times New Roman", serif | Titulares y marca |
| `--font-body` | "Segoe UI", system-ui, Arial, sans-serif | Texto, interfaz y formularios |

La escala de tamaños va de `--text-xs` (12 px, el mínimo del proyecto) a `--text-2xl` (24 px).

### Espaciado y forma

Espaciado en múltiplos de 4 px. Los radios y las sombras también son variables: `--radius-sm` (8 px),
`--radius` (12 px), `--radius-lg` (16 px), más `--shadow-panel` y `--shadow-hover`, que cambian de
opacidad en el tema oscuro.

### Componentes

Botón principal (pizarra), de línea y de peligro · Campos con etiqueta visible, foco marcado y error
debajo · Tarjeta de libro con portada, título, autor, género y estrellas · Estrellas de solo lectura
y de formulario · Etiqueta de estado · Alertas de confirmación y error.

---

## 6. Tema claro y oscuro

Hay un conmutador en la cabecera. `assets/js/theme.js` se carga en el `<head>` **sin `defer`**, para
aplicar el tema antes de pintar y que no haya parpadeo.

El orden de decisión es: lo que el usuario eligió antes; si no hay nada guardado, el tema del
sistema (`prefers-color-scheme`). La elección se guarda y el script escribe `data-theme` y
`data-bs-theme` en `<html>`, de modo que Bootstrap cambia con el resto.

Los dos temas cumplen el contraste mínimo, no solo el claro.

---

## 7. Responsive

Los paneles se montan con CSS Grid y Flexbox. Puntos de ruptura del proyecto:

| Anchura | Cambios |
|---|---|
| Hasta 991,98 px | La barra de navegación se pliega en menú |
| Hasta 980 px | El panel pierde la anchura mínima y se reducen los márgenes |
| Hasta 860 px y 760 px | Ajustes de la portada y de la ficha |
| Hasta 680 px | La cabecera del catálogo pasa de tres columnas a una |
| Hasta 600 px | Rejillas a una columna y botones a ancho completo |
| Hasta 420 px | Últimos ajustes de tipografía y separación |

En escritorio el cuerpo es de dos columnas (barra lateral más contenido); por debajo de 600 px todo
se apila.

Comprobación obligatoria en dos navegadores y en móvil, contrastando con los wireframes.

---

## 8. Accesibilidad

- Contraste mínimo AA **en los dos temas**, no solo en el claro.
- HTML semántico (`header`, `nav`, `main`, `section`, `footer`), listas para las listas y
  encabezados en orden, con un único `h1` por página.
- `aria-label` en la navegación y los buscadores, `role="search"` en los formularios de búsqueda y
  `role="alert"` en los mensajes.
- Cada campo con su `label`; cuando no se ve, `visually-hidden` en lugar de solo `placeholder`.
- Imágenes decorativas con `alt=""` y `aria-hidden`; las informativas con `alt` descriptivo.
- Foco visible en todo lo enfocable (`:focus-visible`), nunca `outline: none` sin sustituto.
- El color no es nunca el único indicador: los estados llevan texto.
- Audio y vídeo con controles visibles; el vídeo arranca silenciado.
- Se respeta `prefers-reduced-motion` para quien tenga desactivadas las animaciones.


---

## 9. Validación CSS (W3C)

Las 17 hojas de `css/` se pasaron por el [validador del W3C](https://jigsaw.w3.org/css-validator/)
el **30 de noviembre de 2026**, perfil **CSS 3**, medio `all` y avisos activados. Cada archivo se
envió por separado, porque en entrada directa el validador no sigue los `@import` de `styles.css`.

| Archivo | Errores | Avisos |
|---|---:|---:|
| `base/variables.css` | 0 | 0 |
| `base/base.css` | 0 | 9 |
| `base/dark.css` | **5** | 1 |
| `components/boxes.css` | 0 | 12 |
| `components/buttons.css` | 0 | 1 |
| `components/typography.css` | 0 | 7 |
| `layout/footer.css` | 0 | 4 |
| `layout/header.css` | 0 | 10 |
| `layout/panel.css` | 0 | 19 |
| `pages/admin.css` | 0 | 1 |
| `pages/auth.css` | 0 | 7 |
| `pages/book-form.css` | 0 | 12 |
| `pages/book.css` | 0 | 16 |
| `pages/catalog.css` | 0 | 13 |
| `pages/home.css` | **4** | 4 |
| `pages/lists.css` | 0 | 4 |
| `styles.css` | 0 | 15 |
| **Total** | **9** | **135** |

### Errores encontrados

Los nueve errores son el mismo caso repetido: **propiedades de presentación de SVG usadas como
propiedades CSS**.

| Archivo | Líneas | Selector | Propiedades |
|---|---|---|---|
| `base/dark.css` | 108–112 | `.theme-toggle svg` | `fill`, `stroke`, `stroke-width`, `stroke-linecap`, `stroke-linejoin` |
| `pages/home.css` | 89–92 | `.hero-search-button svg` | `fill`, `stroke`, `stroke-width`, `stroke-linecap` |

El validador responde «La propiedad *fill* no existe». No es un error del código: `fill` y `stroke`
son propiedades CSS válidas **dentro de SVG**, definidas en la especificación de SVG y no en la de
CSS 3. El perfil CSS 3 del validador no las incluye, así que las marca como desconocidas aunque
todos los navegadores las apliquen correctamente.

Las tres salidas posibles, para decidirlo en equipo:

1. **Justificarlo y dejarlo como está.** Es lo habitual cuando se da estilo a iconos SVG en línea.
2. **Pasar esos valores a atributos del propio SVG** (`fill="none" stroke="currentColor"` en el
   marcado). El validador deja de verlos, pero se pierde el cambio automático de color entre temas,
   que es justo lo que resuelve `currentColor` desde CSS.
3. **Validar con el perfil SVG** en lugar de CSS 3, que sí reconoce esas propiedades.

Decisión tomada: **opción 1**, documentada aquí. El estilo de los iconos tiene que cambiar con el
tema claro u oscuro, y moverlo al marcado obligaría a duplicarlo en cada SVG.

### Avisos

De los 135 avisos, prácticamente todos son el mismo:

> «Due to their dynamic nature, CSS variables are currently not statically checked»

El validador avisa de que no puede comprobar el valor de una `var()` porque se resuelve en tiempo de
ejecución. Es inevitable en un proyecto construido sobre variables CSS y no indica ningún fallo.

Los 15 avisos de `styles.css` son de otro tipo: «Las hojas de estilo importadas no se comprueban en
los modos de entrada directa y carga de archivo», uno por cada `@import`. Por eso cada hoja se
validó por separado.

### Capturas

| Archivo validado | Resultado | Captura |
|---|---|---|
| `base/dark.css` | 5 errores (propiedades SVG) y 1 aviso | [ver](img/validacion/validacion-base-dark.jpg) |
| `pages/home.css` | 4 errores (propiedades SVG) y 4 avisos | [ver](img/validacion/validacion-pages-home.jpg) |
| `base/variables.css` | Sin errores ni avisos | [ver](img/validacion/validacion-base-variables-sin-errores.jpg) |

Las dos primeras muestran el mismo caso repetido, el de `fill` y `stroke` sobre SVG en línea. La
tercera se incluye como contraste: un archivo del proyecto que el validador da por CSS 3 válido.


---

