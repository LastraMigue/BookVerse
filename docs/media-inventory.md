# Inventario multimedia

Todas las imágenes, audios y vídeos que usa la web: de dónde los sacamos, de quién son, con qué
licencia, en qué formato están y qué les hicimos. Los tamaños y pesos son los de los archivos
reales.

## 1. Imágenes

Las portadas se muestran en el catálogo, la ficha y las listas. **El pie de página de la web
acredita su procedencia**: dominio público de Wikimedia Commons para las portadas y licencia de
contenido de Pixabay para las fotografías, el audio y el vídeo.

La web encuentra cada portada por el título del libro («Cien años de soledad» →
`cien-anos-de-soledad.webp`), así que no hace falta guardarla en la base de datos.

| # | Archivo | Uso | Fuente | Autoría | Licencia | Atribución | Formato | Dimensiones | Peso | Modificaciones | Herramienta |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | `assets/img/hero-wood.webp` | Fondo decorativo del hero en `views/home.php` (`alt=""`, `aria-hidden`) | https://pixabay.com/es/photos/clásico-madera-textura-de-madera-1557993/ | AS_Photography | CC0 | No requiere | WebP | 1920 × 800 px | 127 KB | Recorte a 2,4:1, redimensión desde 3423 × 2282 px y conversión de PNG a WebP (calidad 80) | GIMP |
| 2 | `assets/img/covers/cien-anos-de-soledad.webp` | Portada del libro en el catálogo, la ficha y las listas | https://commons.wikimedia.org/wiki/File:Cien_años_de_soledad.png | Luis Rivera | Dominio público (PD-textlogo) | No requiere | WebP | 250 × 344 px | 8 KB | Conversión de PNG a WebP (calidad 85) | GIMP |
| 3 | `assets/img/covers/orgullo-y-prejuicio.webp` | Portada del libro en el catálogo, la ficha y las listas | https://commons.wikimedia.org/wiki/File:PrideAndPrejudiceTitlePage.jpg | Jane Austen (1775–1817) | Dominio público (autor fallecido hace más de 100 años) | No requiere; crédito recomendado: «Jane Austen, Public domain, via Wikimedia Commons» | WebP | 250 × 404 px | 20 KB | Conversión de JPG a WebP (calidad 85) | GIMP |
| 4 | `assets/img/covers/dracula.webp` | Portada del libro en el catálogo, la ficha y las listas | https://commons.wikimedia.org/wiki/File:Dracula-First-Edition-1897.jpg | Diseño anónimo; edición de Archibald Constable & Co. (1897) | Dominio público (publicado antes de 1930) | No requiere | WebP | 250 × 348 px | 20 KB | Conversión de JPG a WebP (calidad 85) | GIMP |
| 5 | `assets/img/covers/el-sabueso-de-los-baskerville.webp` | Imagen del libro en el catálogo, la ficha y las listas (ilustración interior de Sidney Paget) | https://commons.wikimedia.org/wiki/File:Houn-53_-_The_coal-black_Hound_(Hound_of_Baskervilles).jpg | Sidney Paget (1860–1908) | Dominio público (autor fallecido hace más de 100 años) | No requiere; crédito voluntario: «Sidney Paget, Public domain, via Wikimedia Commons» | WebP | 250 × 338 px | 24 KB | Redimensión desde 302 × 408 px y conversión de JPG a WebP (calidad 85) | GIMP |

---

## 2. Audio

| Archivo | Uso | Fuente | Autoría | Licencia | Atribución | Formato | Duración | Peso | Modificaciones | Herramienta |
|---|---|---|---|---|---|---|---|---|---|---|
| `assets/audio/sonidopaginacion.mp3` | Efecto de pasar página al pulsar una tarjeta del catálogo; se dispara desde `assets/js/sonido-pag.js` y está precargado en `views/catalog.php` | https://pixabay.com/es/music/late-page-flip-557810/ | sumaga123 | Licencia de contenido de Pixabay | No requiere | MP3 (256 kbps) | 1,6 s | 50 KB | Ninguna | Audacity |
| `assets/audio/sonidoambiente.mp3` | Música ambiente de la página de inicio, con `controls`, `loop` y `preload="metadata"` | *(pendiente de anotar)* | *(pendiente)* | *(pendiente)* | *(pendiente)* | MP3 (256 kbps) | 2 min 50 s | 5,3 MB | *(pendiente)* | *(pendiente)* |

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
| `assets/media/bookverse.gif` | Animación del libro abriéndose en el banner de las páginas interiores (`includes/banner.php`: catálogo, Mis listas, proponer un libro y moderación) | 12 imágenes fijas del libro, cada una con la página un poco más avanzada, generadas con IA | Elaboración propia del equipo con ayuda de IA | Recurso propio, uso libre dentro del proyecto | GIF animado, 640 × 480 px | 12 fotogramas en bucle | 99 KB | Primero se pidió a una herramienta de IA generativa la secuencia de 12 imágenes fijas del libro; después, la misma IA unió esas imágenes en orden en un GIF que se repite sin fin | Herramienta de IA generativa (imágenes y montaje del GIF) |

Se muestra a un máximo de 310 px de ancho (230 px por debajo de 680 px), así que los 640 × 480 del
archivo son más de lo necesario: regenerarlo a 620 px de ancho bajaría el peso sin que se note.

---

## 5. Iconos y recursos gráficos propios

| Archivo | Uso | Autoría | Licencia | Formato | Dimensiones | Peso |
|---|---|---|---|---|---|---|
| `assets/img/logo.svg` | Logotipo de la cabecera (`includes/navbar.php`) y del pie de página (`includes/footer.php`) | Manuel Jesús | Propio — uso exclusivo del proyecto | SVG | 310 × 316 px | 1,4 KB |
| `docs/img/diagrams/er-diagram.png` | Diagrama entidad-relación en la documentación | Elaboración propia del equipo | Propio | PNG | — | 83 KB |
| `docs/img/wireframes/mobile/` | 7 wireframes de la versión móvil (`frame1`–`frame5`, `frame7` y `frame8`) | Elaboración propia del equipo (Figma) | Propio | WebP | — | ~100 KB en total |
| `docs/img/wireframes/desktop/` | 8 wireframes de la versión escritorio (`frame1`–`frame5`, `frame7`, `frame8` y `frame9` con la paleta) | Elaboración propia del equipo (Figma) | Propio | WebP | — | ~140 KB en total |


---

## 6. Botón interactivo hecho en Figma

| Archivo | Uso | Autoría | Licencia | Formato | Dimensiones | Peso | Herramienta |
|---|---|---|---|---|---|---|---|
| `assets/media/add-to-list-button.svg` | Botón animado «Añadir a mi lista». Evidencia complementaria: no se usa en la web | Elaboración propia del equipo | Recurso propio, uso libre dentro del proyecto | SVG con CSS incrustado | 300 × 72 px (escalable) | 3,4 KB | **Figma** (diseño y exportación) + limpieza y animación a mano |
| `docs/img/figma/add-to-list-button.png` | Captura de los dos estados del botón en Figma | Elaboración propia del equipo | Recurso propio | PNG | — | 19 KB | Figma |

**Archivo de Figma:** «BookVerse — Botón Añadir a mi lista», con los dos estados sobre el mismo
lienzo: reposo y activo.

![Los dos estados del botón en Figma: arriba el de reposo, sobre fondo pizarra, con el libro cerrado y un signo más; abajo el activo, sobre fondo dorado, con el marcador dentro del libro y una marca de verificación](img/figma/add-to-list-button.png)

### Qué hace

En reposo: libro cerrado, signo más y etiqueta sobre fondo pizarra. Al pasar el ratón o al enfocar
con el teclado, el fondo pasa a dorado, la página del libro se abre, el marcador cae dentro y el
signo más se convierte en una marca de verificación.

### Código que genera Figma

Esto es lo que exporta Figma del estado de reposo, sin tocar nada (no se guarda como archivo: el
código completo es este):

```svg
<svg width="300" height="72" viewBox="0 0 300 72" fill="none" xmlns="http://www.w3.org/2000/svg">
<rect width="300" height="72" rx="14" fill="#3F3F43"/>
<path d="M55 17H25C23.3431 17 22 18.3431 22 20V54C22 55.6569 23.3431 57 25 57H55C56.6569 57 58 55.6569 58 54V20C58 18.3431 56.6569 17 55 17Z" fill="#FFFDF8" stroke-width="1.5" stroke="#1D1B18"/>
<path d="M29 21H56V53H29V21Z" fill="#FFFDF8" stroke-width="1.2" stroke="#1D1B18"/>
<path d="M28 17V57" stroke-width="1.6" stroke="#1D1B18"/>
<path d="M77 36H91" stroke-width="2.4" stroke-linecap="round" stroke="#FFFDF8"/>
<path d="M84 29V43" stroke-width="2.4" stroke-linecap="round" stroke="#FFFDF8"/>
<text fill="#FFFDF8" style="white-space: pre" xml:space="preserve" font-family="Inter" font-size="15" font-weight="600" letter-spacing="0em"><tspan x="108" y="41.4545">A&#xf1;adir a mi lista</tspan></text>
</svg>
```

Lectura línea a línea:

- `fill="none"` en el `<svg>`: valor por defecto de Figma, que luego cada forma sobrescribe. No hace falta.
- El `<rect>` es el fondo del botón, con el redondeo en `rx="14"`.
- Los tres `<path>` siguientes son el libro: tapa, página y lomo. Figma **convierte el rectángulo
  redondeado de la tapa en curvas** (`C23.3431 17 22 18.3431 22 20`): son los cuatro vértices
  redondeados escritos como curvas de Bézier, cuando bastaba con un `<rect rx="3">`.
- Los dos `<path>` cortos son el signo más. Figma **convierte las líneas en trazados**: `M77 36H91`
  es «muévete a (77,36) y traza una horizontal hasta x=91», es decir, la misma línea de antes.
- El `<text>` lleva `style="white-space: pre"`, `xml:space="preserve"` y `letter-spacing="0em"`,
  que son valores por defecto, y un `<tspan>` con coordenadas absolutas.

### Qué sobraba y qué se limpió

| Lo que exporta Figma | Qué se hizo | Por qué |
|---|---|---|
| Texto convertido a trazados | Se exportó desactivando esa opción | Con el texto vectorizado el archivo pasa de 864 B a **13,5 KB**, deja de ser texto seleccionable y no lo leen los lectores de pantalla |
| Coordenadas con seis decimales | Redondeadas a enteros | Ni se ven y alargan el archivo |
| Rectángulos y líneas como `<path>` | Devueltos a `<rect>` y `<line>` | Se lee y se edita mucho mejor |
| Colores fijos `#3F3F43`, `#C98E34` | Sustituidos por `var(--color-slate, #3f3f43)` | Así el botón cambia solo con el tema claro u oscuro del proyecto |
| `letter-spacing="0em"`, `fill="none"`, `xml:space` | Eliminados | Son valores por defecto |
| Sin título ni descripción | Añadidos `<title>`, `<desc>` y `aria-labelledby` | Figma no exporta nada accesible |
| Sin interacción | Añadido un `<style>` con `:hover`, `:focus-within` y `transition` | Figma exporta un dibujo quieto: la animación hay que escribirla |

### Cómo funciona el archivo final

- Todo el movimiento son `transition` de CSS dentro del propio SVG, **sin JavaScript**.
- Los estados se declaran una sola vez para `:hover` y `:focus-within`: funciona con ratón y con teclado.
- El marcador va dentro de un `clipPath` para que no asome fuera del libro.
- La marca de verificación se dibuja animando `stroke-dashoffset` de 28 a 0.
- `@media (prefers-reduced-motion: reduce)` deja solo el cambio de color.

### Cómo integrarlo

Tiene que ir **en línea** en el HTML o dentro de un `<object>`. Con `<img src="...svg">` se ve, pero
el navegador no le pasa los eventos y se queda en reposo. En línea, además, hereda las variables de
`assets/css/base/variables.css` y cambia con el tema.

---

## 7. Tipografías

No se carga ninguna fuente externa: se usan pilas del sistema, lo que evita una petición más y el
parpadeo de carga, y no hay licencia de terceros que gestionar.

| Uso | Pila declarada en CSS | Licencia |
|---|---|---|
| Titulares y marca | `'Palatino Linotype', 'Book Antiqua', Baskerville, Didot, Georgia, serif` | Fuentes del sistema; no se distribuyen con el proyecto |
| Texto editorial | `Georgia, 'Times New Roman', serif` | Fuentes del sistema; no se distribuyen con el proyecto |
| Interfaz y formularios | `'Segoe UI', Arial, sans-serif` | Fuentes del sistema; no se distribuyen con el proyecto |

Bootstrap 5.3.3 se carga desde `cdn.jsdelivr.net` (licencia MIT) para la rejilla y los componentes
base; no se redistribuye ningún archivo suyo en el repositorio.
Bootstrap Icons 1.11.3 también se carga desde `cdn.jsdelivr.net` (licencia MIT) para los iconos de
la luna y el sol del selector de tema; tampoco se redistribuyen archivos suyos.

---