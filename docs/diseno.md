# Diseño e interfaz

Documento de diseño de **BookVerse**: a quién va dirigida la aplicación, cómo se navega por ella y
qué decisiones de aspecto se han tomado.

---

## 1. Público objetivo

Personas aficionadas a la lectura que quieren llevar la cuenta de lo que leen y ver qué opinan
<<<<<<< HEAD
otras antes de empezar un libro. No se presupone ningún conocimiento técnico.
=======
otras personas de un libro antes de empezarlo. No se presupone ningún conocimiento técnico.
>>>>>>> 67b7356e9108c85e75e24c556348865238f91c9c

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

<<<<<<< HEAD
Navegación tradicional: enlaces y formularios GET/POST, con las páginas generadas por el servidor.
`index.php` redirige a la portada, así que la entrada es siempre la misma.
=======
La navegación es tradicional: enlaces y formularios GET/POST, con las páginas generadas por el servidor. No hay SPA ni carga parcial con `fetch()`.
>>>>>>> 67b7356e9108c85e75e24c556348865238f91c9c

`includes/navbar.php` se incluye en todas las páginas y cambia según quién tenga la sesión abierta:

| Sin sesión | Lector | Administrador |
|---|---|---|
| Inicio | Inicio | Inicio |
| Catálogo | Catálogo | Moderación |
| Proponer un libro | Proponer un libro | Cerrar sesión |
| Mis listas | Mis listas | |
| Iniciar sesión | Hola, *nombre* · Cerrar sesión | |

<<<<<<< HEAD
El administrador no ve el catálogo ni las listas: es una cuenta con una única función. Ocultar
enlaces no protege nada, el servidor lo comprueba en cada página.
=======
El administrador **solo** ve Moderación y Cerrar sesión: no es un usuario con permisos añadidos,
es una cuenta con una única función. Ocultar enlaces no es la protección: el servidor comprueba la sesión y el tipo de cuenta en cada página y redirige cuando no corresponde.
>>>>>>> 67b7356e9108c85e75e24c556348865238f91c9c

**Recorrido habitual:** Inicio → Catálogo → Ficha del libro → reseña o añadir a una lista. En
paralelo: Proponer un libro → queda pendiente → el administrador lo publica.

Tras cada formulario que guarda algo hay una redirección y un mensaje en la página de destino, para
que al recargar no se repita el envío.

---

## 3. Vistas

<<<<<<< HEAD
| Vista | Archivo | Hoja de estilo |
=======
Las vistas principales se bocetan primero en baja fidelidad (issue I3-1) y después se maquetan en alta fidelidad (issue I3-3), siempre en móvil y escritorio.

| Vista | Contenido | Captura |
>>>>>>> 67b7356e9108c85e75e24c556348865238f91c9c
|---|---|---|
| Inicio | `views/home.php` | `css/home.css`, `video-hero.css` |
| Catálogo | `views/catalog.php` | `css/catalog.css`, `gif.css` |
| Ficha del libro | `views/book.php` | `css/book.css` |
| Proponer un libro | `views/book-form.php` | `css/book-form.css` |
| Mis listas | `views/my-lists.php` | `css/my-lists.css` |
| Moderación | `views/administration.php` | `css/administration.css` |
| Acceso y registro | `auth/login.php`, `auth/register.php` | `css/create-account.css` |

Las vistas enlazan **una sola hoja**, `css/base.css`, que importa todas las demás y fija el fondo,
el color de texto y el `box-sizing`. Las transversales son `layout.css` (marco y rejilla),
`navigation-bar.css`, `logo-nav.css` y `library-navigation.css`.

Bootstrap 5.3.3 se carga desde CDN para la rejilla, la barra plegable y el modal de reseña; el CSS
propio pone encima la identidad del proyecto.

---

## 4. Decisiones de aspecto

- **Papel sobre fondo oscuro.** El fondo general es azul muy oscuro y el contenido vive dentro de
  un panel color papel con borde fino: parece una hoja apoyada sobre una mesa y separa bien el
  contenido del marco.
- **Portadas dibujadas con CSS.** Cada tarjeta pinta un rectángulo con el color de su género y
  encima el título y el autor. Así no hay que gestionar archivos subidos por los usuarios ni
  licencias de portadas, y el catálogo se ve uniforme.
- **Estrellas y número de reseñas juntos.** Se muestra la media junto al total, para que una sola
  reseña de 5 no se lea como un consenso.
- **Estados con color y texto.** Pendiente, publicado, rechazado; por leer, leyendo, leído. El
  color nunca es el único portador del significado.
- **Mensajes claros** de confirmación y error, con alertas de Bootstrap en la página de destino.
- **Jerarquía tipográfica sencilla:** un solo `h1` por página, `h2` para las secciones y una medida
  de línea cómoda.

---

## 5. Guía de estilo

### Colores

<<<<<<< HEAD
Paleta cálida de biblioteca —papeles claros y un dorado de acento— sobre fondo oscuro azulado.

| Uso | Color |
|---|---|
| Fondo general | `#151a27` |
| Barra de navegación | `#252b2e` |
| Papel / tarjetas | `#fffdf8` · `#fff8eb` |
| Fondo de página | `#eddfc7` · `#f5efe3` |
| Bordes y separadores | `#e8dfd0` · `#ddd3bf` |
| Texto principal | `#1d1b18` |
| Texto secundario | `#777267` |
| Acento y estrellas | `#c98e34` |
| Acento al pasar el ratón | `#a47121` |
| Peligro (borrar, rechazar) | `#914d42` |

El color de cada género se elige dentro de esta gama, comprobando el contraste frente al título.

### Tipografías

No se carga ninguna fuente externa: se usan pilas del sistema, que evitan una petición más y el
parpadeo al cargar.

| Uso | Familia |
|---|---|
| Titulares y marca | Palatino Linotype, Book Antiqua, Georgia, serif |
| Texto editorial | Georgia, Times New Roman, serif |
| Interfaz y formularios | Segoe UI, Arial, sans-serif |
=======
Paleta elegida y comprobada calculando el contraste de los colores de texto, acento y estrellas
frente a los fondos de cada tema.

| Uso | Variable CSS | Tema claro | Tema oscuro |
|---|---|---|---|
| Fondo | `--color-fondo` | `#f5efe3` | `#1b1714` |
| Superficie / tarjeta | `--color-superficie` | `#fffdf8` | `#29211b` |
| Texto principal | `--color-texto` | `#1d1b19` | `#f3e9dc` |
| Texto secundario | `--color-texto-suave` | `#6f6a60` | `#c2b19e` |
| Color de marca | `--color-principal` | `#26343a` | `#d6a34d` |
| Acento / foco | `--color-acento` | `#8e611e` | `#d6a34d` |
| Éxito | `--color-exito` | `#376244` | `#b6d9bb` |
| Error | `--color-error` | `#a83232` | `#ff9696` |
| Estrellas | `--color-estrella` | `#8e611e` | `#f2c230` |

El contraste mínimo de estos pares es **4,69:1 en el tema claro** y **6,93:1 en el tema oscuro**.
Ambos superan el mínimo AA de 4,5:1 para texto normal y el mínimo de 3:1 para elementos no textuales
([WCAG 2.2, criterios 1.4.3](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)
y [1.4.11](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html)).

Cada género tiene un color de portada en ambos temas. Los títulos usan `#1d1b19` sobre las cubiertas
claras y `#f3e9dc` sobre las oscuras.

| Género | Portada clara | Portada oscura |
|---|---|---|
| Ficción contemporánea | `#d8c5a2` | `#493b2c` |
| Ciencia ficción | `#b3ccd9` | `#263c49` |
| Fantasía | `#c7b4db` | `#3d2e4b` |
| Novela negra y policiaca | `#b9c0c2` | `#30383b` |
| Clásicos universales | `#e0c1a2` | `#4a3528` |
| Terror y suspense | `#d7aaa5` | `#4b2528` |
| Ensayo y divulgación | `#c3d4aa` | `#34422a` |
| Aventuras y juvenil | `#efd18a` | `#4c391c` |

El contraste mínimo entre cada portada y su texto es **8,33:1 en claro** y **8,93:1 en oscuro**,
superior al mínimo AA de 4,5:1 para texto normal.

### Tipografías

BookVerse utiliza una familia para los títulos y otra para el texto de lectura y la interfaz:

| Familia | Uso | Fuente | Licencia | Atribución | Carga |
|---|---|---|---|---|---|
| PT Serif | Títulos (h1–h3), texto de los logos SVG y citas | [Google Fonts: PT Serif](https://fonts.google.com/specimen/PT+Serif) | SIL Open Font License 1.1 (ParaType) | No necesita atribución visible; se conserva `OFL.txt` junto a las fuentes | Archivos locales en `assets/fonts/`, declarados con `@font-face` |
| PT Sans | Texto corrido, interfaz, formularios y botones | [Google Fonts: PT Sans](https://fonts.google.com/specimen/PT+Sans) | SIL Open Font License 1.1 (ParaType) | No necesita atribución visible; se conserva `OFL.txt` junto a las fuentes | Archivos locales en `assets/fonts/`, declarados con `@font-face` |
>>>>>>> 67b7356e9108c85e75e24c556348865238f91c9c

### Espaciado

Múltiplos de 4 px (4, 8, 12, 16, 24, 32, 48). El contenido se limita a 1200 px de ancho dentro del
marco.

### Componentes

Botón primario (dorado), secundario (contorno) y de peligro · Campos con etiqueta visible, foco
marcado y error debajo · Tarjeta de libro con portada, título, autor, género y estrellas ·
Estrellas de solo lectura y de formulario · Etiqueta de estado · Alertas de confirmación y error.

---

## 6. Responsive

Los paneles se montan con CSS Grid y Flexbox. Puntos de ruptura del proyecto:

| Anchura | Cambios |
|---|---|
| Hasta 992 px | La barra de navegación se pliega en menú |
| Hasta 980 px | El panel pierde la anchura mínima y se reducen los márgenes |
| Hasta 680 px | La cabecera del catálogo pasa de tres columnas a una |
| Hasta 520 px | Una sola columna y botones a ancho completo |

En escritorio el cuerpo es de dos columnas (barra lateral de unos 200 px más contenido); por debajo
de 680 px todo se apila.

Comprobación obligatoria en dos navegadores y en móvil, contrastando con los wireframes.

---

## 7. Accesibilidad

- Contraste mínimo AA entre texto y fondo.
- HTML semántico (`header`, `nav`, `main`, `section`) y un único `h1` por página.
- `aria-label` en la navegación y los buscadores, `role="search"` en los formularios de búsqueda y
  `role="alert"` en los mensajes.
- Cada campo con su `label`; cuando no se ve, `visually-hidden` en lugar de solo `placeholder`.
- Imágenes decorativas con `alt=""` y `aria-hidden`; las informativas con `alt` descriptivo.
- Foco visible en todo lo enfocable, nunca `outline: none` sin sustituto.
- Audio y vídeo con controles; el vídeo arranca silenciado.

---

<<<<<<< HEAD
=======
## 8. Accesibilidad

- Contraste AA en ambos temas.
- Foco visible en todo lo que se pueda enfocar (`:focus-visible`), nunca `outline: none` sin
  sustituto.
- HTML semántico: `header`, `nav`, `main`, `footer`, listas para las listas y encabezados en orden.
- Todas las imágenes con `alt`; las decorativas con `alt=""`.
- Formularios con `label` asociado a cada campo, no solo `placeholder`.
- El color no es nunca el único indicador: los estados llevan texto.
- Audio y vídeo con controles visibles.

---
>>>>>>> 67b7356e9108c85e75e24c556348865238f91c9c
