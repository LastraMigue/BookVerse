# Inventario multimedia

Registro de todos los recursos multimedia de **BookVerse — Club de lectura**: de dónde sale cada
uno, quién lo hizo, con qué licencia se usa, cómo hay que atribuirlo, en qué formato está y qué se
le ha hecho.

Los datos técnicos (dimensiones, duración y peso) están comprobados sobre los archivos reales del
repositorio.

---

## 1. Imágenes

| # | Archivo | Uso | Fuente | Autoría | Licencia | Atribución | Formato | Dimensiones | Peso | Modificaciones | Herramienta |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | `assets/img/madera-hero.webp` | Fondo decorativo del hero en `views/home.php` (`alt=""`, `aria-hidden`) | https://pixabay.com/es/photos/clásico-madera-textura-de-madera-1557993/ | AS_Photography | CC0 | No requiere | WebP | 1920 × 800 px | 127 KB | Recorte a 2,4:1, redimensión desde 3423 × 2282 px y conversión de PNG a WebP (calidad 80) | GIMP |
| 2 | `assets/img/cien-anos-de-soledad.webp` | Portada prevista para el libro; **sin usar todavía** | https://commons.wikimedia.org/wiki/File:Cien_años_de_soledad.png | Luis Rivera | Dominio público (PD-textlogo) | No requiere | WebP | 250 × 344 px | 8 KB | Conversión de PNG a WebP (calidad 85) | GIMP |
| 3 | `assets/img/orgullo-y-prejuicio.webp` | Portada prevista para el libro; **sin usar todavía** | https://commons.wikimedia.org/wiki/File:PrideAndPrejudiceTitlePage.jpg | Jane Austen (1775–1817) | Dominio público (autor fallecido hace más de 100 años) | No requiere; crédito recomendado: «Jane Austen, Public domain, via Wikimedia Commons» | WebP | 250 × 404 px | 20 KB | Conversión de JPG a WebP (calidad 85) | GIMP |
| 4 | `assets/img/dracula.webp` | Portada prevista para el libro; **sin usar todavía** | https://commons.wikimedia.org/wiki/File:Dracula-First-Edition-1897.jpg | Diseño anónimo; edición de Archibald Constable & Co. (1897) | Dominio público (publicado antes de 1930) | No requiere | WebP | 250 × 348 px | 20 KB | Conversión de JPG a WebP (calidad 85) | GIMP |
| 5 | `assets/img/el-sabueso-de-los-baskerville.webp` | Imagen prevista para el libro (ilustración interior de Sidney Paget); **sin usar todavía** | https://commons.wikimedia.org/wiki/File:Houn-53_-_The_coal-black_Hound_(Hound_of_Baskervilles).jpg | Sidney Paget (1860–1908) | Dominio público (autor fallecido hace más de 100 años) | No requiere; crédito voluntario: «Sidney Paget, Public domain, via Wikimedia Commons» | WebP | 250 × 338 px | 24 KB | Redimensión desde 302 × 408 px y conversión de JPG a WebP (calidad 85) | GIMP |

> **Atención:** las cuatro portadas `.webp` (filas 2 a 5) **no las enlaza ninguna vista**. Las
> tarjetas del catálogo y la ficha dibujan la portada con CSS a partir del género, y la tabla
> `libros` no tiene columna para la imagen. Quedan inventariadas porque están en el repositorio y
> son las que se usarán cuando se implemente la portada, pero hoy son recursos huérfanos.

---

## 2. Audio

| Archivo | Uso | Fuente | Autoría | Licencia | Atribución | Formato | Duración | Peso | Modificaciones | Herramienta |
|---|---|---|---|---|---|---|---|---|---|---|
| `assets/audio/sonidopaginacion.mp3` | Efecto de pasar página al pulsar una tarjeta del catálogo; se dispara desde `assets/js/sonido-pag.js` y está precargado en `views/catalog.php` | https://pixabay.com/es/music/late-page-flip-557810/ | sumaga123 | Licencia de contenido de Pixabay | No requiere | MP3 (256 kbps) | 1,6 s | 50 KB | Ninguna | Audacity |
| `assets/audio/sonidoambiente.mp3` | Música ambiente de la página de inicio, con `controls`, `loop` y `preload="metadata"` | *(pendiente de anotar)* | *(pendiente)* | *(pendiente)* | *(pendiente)* | MP3 (256 kbps) | 2 min 50 s | 5,3 MB | *(pendiente)* | *(pendiente)* |

> **Atención:** `sonidoambiente.mp3` pesa 5,3 MB, más que todo el resto del proyecto junto, y
> todavía no tiene fuente ni licencia anotadas. Recodificar a 128 kbps mono lo dejaría en torno a
> 1,3 MB sin pérdida apreciable para una pista de fondo.

---

## 3. Vídeo

| Archivo | Uso | Fuente | Autoría | Licencia | Atribución | Formato | Duración | Resolución | Peso | Modificaciones | Herramienta |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `assets/video/Videopresentacion.mp4` | Vídeo de presentación del club en la página de inicio, con `controls`, `autoplay`, `muted`, `loop` y `playsinline` | https://pixabay.com/es/videos/libro-abierto-libro-naturaleza-329698/ | samsabt | Licencia de contenido de Pixabay | No requiere | MP4 (H.264, 25 fps, ~1046 kbps) | 9 s | 1280 × 720 | 1,12 MB | Recorte a 9 s, reescalado a 720p, degradado oscuro, rótulo y fundidos | CapCut |

El vídeo arranca solo pero **siempre silenciado** (`muted`), que es la condición para que los
navegadores lo permitan y para no sorprender a quien entra.

---

## 4. Animación

| Archivo | Uso | Imágenes de origen | Autoría | Licencia | Formato | Fotogramas | Peso | Cómo se hizo | Herramienta |
|---|---|---|---|---|---|---|---|---|---|
| `assets/media/bookverse.gif` | Animación de lectura en la presentación del catálogo (`views/catalog.php`), a la derecha del titular | Ninguna: no se parte de fotografías ni de recursos de terceros, el dibujo se genera por código | Elaboración propia del equipo (asistida por IA) | Recurso propio, uso libre dentro del proyecto | GIF animado, 640 × 480 px | 12 fotogramas en bucle | 99 KB | Libro dibujado con formas geométricas y animado fotograma a fotograma: en cada uno la página avanza un poco y el libro se balancea. Después se unen los 12 en un GIF que se repite sin fin | Python con la librería Pillow |

Se muestra a un máximo de 310 px de ancho (230 px por debajo de 680 px), así que los 640 × 480 del
archivo son más de lo necesario: regenerarlo a 620 px de ancho bajaría el peso sin que se note.

---

## 5. Iconos y recursos gráficos propios

| Archivo | Uso | Autoría | Licencia | Formato | Dimensiones | Peso |
|---|---|---|---|---|---|---|
| `assets/img/bv_1_libro_cerra.svg` | Logotipo de la cabecera (`includes/navbar.php`) y primer fotograma de la animación del logo | Manuel Jesús | Propio — uso exclusivo del proyecto | SVG | 310 × 316 px | 1,4 KB |
| `assets/img/diagrams/diagrama-er.png` | Diagrama entidad-relación en la documentación | Elaboración propia del equipo | Propio | PNG | — | 83 KB |
| `assets/img/wireframes/wireframes-movil/` | 8 wireframes de la versión móvil (`frame1`–`frame8`) | Elaboración propia del equipo (Figma) | Propio | WebP y PNG | — | ~180 KB en total |
| `assets/img/wireframes/wireframes-pc/` | 9 wireframes de la versión escritorio (`frame1`–`frame9`, incluido el de paleta) | Elaboración propia del equipo (Figma) | Propio | WebP | — | ~140 KB en total |

> **Atención:** `views/book.php`, `views/my-lists.php` y `assets/js/navbar-logo.js` enlazan a
> `bv_1_libro_cerrado.svg` (con *d*), pero el archivo se llama `bv_1_libro_cerra.svg`. Esas tres
> imágenes no cargan. Además, `navbar-logo.js` espera los fotogramas del libro entreabierto y
> abierto, que tampoco existen todavía en `assets/img/`.

---

## 6. Tipografías

No se carga ninguna fuente externa: se usan pilas del sistema, lo que evita una petición más y el
parpadeo de carga, y no hay licencia de terceros que gestionar.

| Uso | Pila declarada en CSS | Licencia |
|---|---|---|
| Titulares y marca | `'Palatino Linotype', 'Book Antiqua', Baskerville, Didot, Georgia, serif` | Fuentes del sistema; no se distribuyen con el proyecto |
| Texto editorial | `Georgia, 'Times New Roman', serif` | Fuentes del sistema; no se distribuyen con el proyecto |
| Interfaz y formularios | `'Segoe UI', Arial, sans-serif` | Fuentes del sistema; no se distribuyen con el proyecto |

Bootstrap 5.3.3 se carga desde `cdn.jsdelivr.net` (licencia MIT) para la rejilla y los componentes
base; no se redistribuye ningún archivo suyo en el repositorio.

---