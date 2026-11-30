# Diseño e interfaz

Documento de diseño de **Club de lectura**: a quién va dirigida la aplicación, cómo se navega por
ella, qué decisiones de presentación se han tomado y la guía de estilo (paleta, tipografías y
componentes) que después se traduce a CSS.

Responsable: **Integrante 3 — Interfaz y diseño (DIW)**.
Los wireframes y la maqueta de alta fidelidad viven en Figma; las exportaciones y capturas están en
[`assets/img/wireframes/`](../assets/img/wireframes/), separadas en `wireframes-movil/` y
`wireframes-pc/`. El diagrama entidad-relación está en
[`assets/img/diagrams/diagrama-er.png`](../assets/img/diagrams/diagrama-er.png).

- Enlace al Figma del equipo: [Wireframes de la plataforma lectora](https://www.figma.com/make/UIoSnVJejjzYC8s7mosjer/Wireframes-deplataforma-lectora?code-node-id=0-6&p=f&t=iuisifShVjXlhJFW-0&fullscreen=1&previewroute=%2F%23header)
- Documento de diseño exportado: [`docs/PDFs/desing document.pdf`](PDFs/desing%20document.pdf)

---

## 1. Público objetivo

Personas aficionadas a la lectura que quieren llevar la cuenta de lo que leen y ver qué opinan
otras de un libro antes de empezarlo. No se presupone ningún conocimiento técnico.

| Perfil | Qué busca | Qué implica para el diseño |
|---|---|---|
| Lector habitual | Añadir libros a su lista, cambiar estados y escribir reseñas rápido | Acciones a un clic desde el detalle; estados visibles sin entrar en menús |
| Lector ocasional | Descubrir qué leer: buscar, filtrar y mirar valoraciones | Buscador visible en el listado; estrellas y media legibles de un vistazo |
| Usuario que propone libros | Enviar un libro y saber en qué estado está su envío | Formulario de alta claro y página «Mis libros» con el estado de cada envío |
| Administrador | Revisar lo pendiente y publicarlo o rechazarlo | Página de moderación sin distracciones: dos listas y acciones explícitas |

**Contexto de uso:** sobre todo móvil para consultar y escritorio para escribir reseñas o moderar.
El diseño se trabaja en las dos anchuras desde el principio, no solo al final.

---

## 2. Navegación

La navegación es tradicional: enlaces y formularios GET/POST, con las páginas generadas por el
servidor. No hay SPA ni carga parcial con `fetch()`.

### Menú según el tipo de cuenta

El `nav.php` cambia según quién tenga la sesión abierta:

| Sin sesión | Usuario con sesión | Administrador |
|---|---|---|
| Catálogo | Catálogo | Moderación |
| Entrar | Mi lista de lecturas | Cerrar sesión |
| Registrarse | Mis libros | |
| | Añadir libro | |
| | Perfil | |
| | Cerrar sesión | |

El administrador **solo** ve Moderación y Cerrar sesión: no es un usuario con permisos añadidos,
es una cuenta con una única función. Ocultar enlaces no es la protección: el servidor comprueba la
sesión y el tipo de cuenta en cada página y redirige cuando no corresponde.

### Recorridos principales

```
Catálogo ──▶ Detalle del libro ──▶ Escribir reseña ──▶ Detalle (con la reseña publicada)
    │              │
    │              └──▶ Añadir a mi lista ──▶ Mi lista de lecturas (cambiar estado / quitar)
    │
    └──▶ Buscador y filtros ──▶ Catálogo filtrado

Añadir libro ──▶ Mis libros (pendiente) ──▶ [el administrador aprueba] ──▶ Catálogo

Login del administrador ──▶ Moderación ──▶ Aprobar / Rechazar / Editar / Borrar
```

Tras cada formulario que guarda algo hay una redirección, para que al recargar no se repita el
envío, y un mensaje de confirmación o de error en la página de destino.

---

## 3. Vistas y wireframes

Las vistas principales se bocetan primero en baja fidelidad (issue I3-1) y después se maquetan en
alta fidelidad (issue I3-3), siempre en móvil y escritorio.

| Vista | Archivo | Hoja de estilo | Contenido |
|---|---|---|---|
| Inicio | `views/home.php` | `assets/css/home.css` | Portada con imagen de fondo, presentación y accesos al catálogo |
| Listado / catálogo | `views/catalog.php` | `assets/css/catalog.css` | Buscador, filtros por género y autor, rejilla de tarjetas de libro |
| Detalle del libro | `views/book.php` | `assets/css/book.css` | Portada, datos, media de estrellas, botón de lista, reseñas y formulario |
| Formulario de libro | `views/book-form.php` | `assets/css/book-form.css` | Título, autor, ISBN, género y descripción |
| Mis listas de lectura | `views/my-lists.php` | `assets/css/my-lists.css` | Libros agrupados por estado, con cambiar estado y quitar |
| Moderación | `views/administration.php` | `assets/css/administration.css` | Lista de pendientes (aprobar / rechazar) y lista de publicados (editar / borrar) |
| Login | `auth/login.php` | `assets/css/create-account.css` | Correo, contraseña y enlace a registro |
| Registro | `auth/register.php` | `assets/css/create-account.css` | Nombre, correo, contraseña y confirmación |
| Cierre de sesión | `auth/logout.php` | — | Destruye la sesión y redirige al inicio |

Estilos transversales: `base.css` (reset, variables y tipografía), `layout.css` (rejilla y
estructura), `navigation-bar.css` (barra principal) y `library-navigation.css` (navegación dentro
de la biblioteca).

*(Los wireframes de cada vista están en `assets/img/wireframes/wireframes-movil/` y
`assets/img/wireframes/wireframes-pc/`.)*

### Plantilla reutilizable

Todas las vistas se montan sobre la misma plantilla, con includes de PHP coordinados con el
Integrante 1:

- `header.php` — `<head>`, hojas de estilo, conmutador de tema.
- `nav.php` — menú según el tipo de cuenta.
- `footer.php` — créditos y enlaces.

---

## 4. Decisiones de presentación de la información

- **Portadas como imagen optimizada.** Los libros de prueba tienen portada en `.webp` dentro de
  `assets/img/` (`cien-anos-de-soledad.webp`, `dracula.webp`,
  `el-sabueso-de-los-baskerville.webp`, `orgullo-y-prejuicio.webp`). El formato `.webp` reduce el
  peso sin pérdida visible y mantiene el catálogo uniforme. Los libros que no tengan imagen caen
  en una portada generada con CSS: rectángulo con el color del género y encima título y autor, de
  modo que no haya huecos ni dependencia de subir archivos.
- **Tarjetas en rejilla** para el listado: una columna en móvil, varias en escritorio. Cada tarjeta
  muestra portada, título, autor, género y media de estrellas.
- **Valoración con estrellas** de 1 a 5. En el detalle se muestra la media (calculada con `AVG`)
  junto al número de reseñas, para que una sola reseña de 5 no se lea como un consenso.
- **Estados con etiquetas de color** y, además, con texto: pendiente, publicado, rechazado; quiero
  leer, leyendo, leído. El color nunca es el único portador del significado.
- **Mensajes claros** de confirmación y de error, en la misma página de destino tras la
  redirección, con un estilo propio y diferenciado entre éxito y error.
- **Todo el texto que escriben los usuarios se escapa al mostrarlo.** Las decisiones de diseño no
  pueden dar por bueno un contenido sin escapar.
- **Jerarquía tipográfica** sencilla: un solo `h1` por página, `h2` para las secciones y texto base
  con una medida de línea cómoda (alrededor de 65 caracteres).

---

## 5. Guía de estilo

### Paleta cromática

*(Pendiente de decidir en el equipo — sección 12 del documento de organización, issue I3-2.
Requisito: contraste suficiente, comprobado con un medidor de contraste, mínimo AA.)*

| Uso | Variable CSS | Tema claro | Tema oscuro |
|---|---|---|---|
| Fondo | `--color-fondo` | *(pendiente)* | *(pendiente)* |
| Superficie / tarjeta | `--color-superficie` | *(pendiente)* | *(pendiente)* |
| Texto principal | `--color-texto` | *(pendiente)* | *(pendiente)* |
| Texto secundario | `--color-texto-suave` | *(pendiente)* | *(pendiente)* |
| Color de marca | `--color-principal` | *(pendiente)* | *(pendiente)* |
| Acento / foco | `--color-acento` | *(pendiente)* | *(pendiente)* |
| Éxito | `--color-exito` | *(pendiente)* | *(pendiente)* |
| Error | `--color-error` | *(pendiente)* | *(pendiente)* |
| Estrellas | `--color-estrella` | *(pendiente)* | *(pendiente)* |

Además, un color por género para las portadas generadas, elegido dentro de la misma paleta y con
contraste suficiente frente al texto del título.

### Tipografías

*(Pendiente — dos tipografías con licencia abierta, por ejemplo de Google Fonts: una para títulos y
otra para texto corrido.)*

| Uso | Familia | Pesos |
|---|---|---|
| Títulos | *(pendiente)* | *(pendiente)* |
| Texto | *(pendiente)* | *(pendiente)* |

### Espaciado y escala

Escala de espaciado basada en múltiplos de `0.25rem` (4, 8, 16, 24, 32, 48 px) en variables CSS,
para que los márgenes sean coherentes entre vistas.

### Componentes

- **Botones:** primario, secundario y de peligro (borrar). Estados de reposo, `:hover`, `:focus-visible`
  y activo, con transiciones sutiles.
- **Campos de formulario:** etiqueta siempre visible, estado de foco marcado y estado de error con
  mensaje debajo del campo.
- **Tarjeta de libro:** portada CSS, título, autor, género y estrellas.
- **Estrellas:** versión de solo lectura (media) y versión interactiva (formulario de reseña).
- **Etiqueta de estado:** fondo suave y texto.
- **Mensajes:** confirmación y error.

---

## 6. Responsive

Enfoque *mobile first*: los estilos base son los de móvil y los puntos de ruptura añaden columnas.

| Punto de ruptura | Anchura | Cambios |
|---|---|---|
| Móvil | hasta 575 px | Una columna; menú plegado; tarjetas a ancho completo |
| Tablet | 576–991 px | Dos columnas en el catálogo; filtros en línea |
| Escritorio | 992 px en adelante | Tres o cuatro columnas; menú desplegado; detalle a dos columnas |

Se usa **Bootstrap** para la rejilla y los componentes base, más un CSS propio externo con las
clases reutilizables del proyecto. SCSS es opcional: si se entrega, va junto con el CSS compilado.

Comprobación obligatoria en dos navegadores y en móvil, contrastando el resultado con los
wireframes de `assets/img/wireframes/` (issue del Sprint 3).

---

## 7. Tema claro y oscuro

Hay un conmutador de tema en la cabecera. La preferencia se guarda en una **cookie** (una
preferencia no sensible; nunca credenciales) y se aplica al cargar la página.

- Implementación: las variables CSS de color se redefinen bajo un atributo en `<html>`
  (por ejemplo `data-tema="oscuro"`), y el JavaScript solo cambia ese atributo y escribe la cookie.
- Los dos temas deben cumplir el contraste mínimo, no solo el claro.

---

## 8. Accesibilidad

- Contraste AA en ambos temas.
- Foco visible en todo lo que se pueda enfocar (`:focus-visible`), nunca `outline: none` sin
  sustituto.
- HTML semántico: `header`, `nav`, `main`, `footer`, listas para las listas y encabezados en orden.
- Todas las imágenes con `alt`; las decorativas con `alt=""`.
- Formularios con `label` asociado a cada campo, no solo `placeholder`.
- El color no es nunca el único indicador: los estados llevan texto.
- Audio y vídeo con controles visibles: `assets/media/sonidopaginacion.mp3` (sonido de paginación)
  y `assets/media/Videopresentacion.mp4` (vídeo de presentación), con sus fuentes y licencias
  registradas en [`multimedia.md`](multimedia.md).

---
