# Guía de uso y registro de pruebas

## 1. Qué es BookVerse

Una web para descubrir libros, guardarlos en listas de lectura, dejar reseñas y proponer libros
nuevos para el catálogo. Hay dos tipos de cuenta:

- **Lector:** la que se crea al registrarse. Puede usar el catálogo, sus listas, escribir reseñas y
  proponer libros.
- **Administrador:** solo hay una y viene en `schema.sql`. Revisa las propuestas y mantiene el
  catálogo. No se puede conseguir registrándose.

Sin cuenta se puede ver la portada, el catálogo y las fichas de los libros.

```mermaid
flowchart LR
    V((Visitante)) --> C[Ver catálogo y fichas]
    V --> R[Registrarse e iniciar sesión]
    L((Lector)) --> C
    L --> M[Mis listas]
    L --> E[Escribir reseñas]
    L --> P[Proponer un libro]
    A((Administrador)) --> MO[Aprobar, editar o rechazar propuestas]
    A --> PU[Editar o eliminar libros publicados]
    P -.queda pendiente.-> MO
```

## 2. Primeros pasos

Cómo instalarlo está en [`installation.md`](installation.md). Una vez abierto, la barra de arriba
lleva a Inicio, Catálogo, Proponer un libro y Mis listas, y a la derecha está el botón del modo
oscuro y el de iniciar o cerrar sesión. En el móvil todo eso se recoge en el botón de menú.

## 3. Crear una cuenta

En **Crear cuenta** se pide nombre (2 a 30 caracteres), correo (hasta 150), contraseña de 8 a 72
caracteres, repetirla y marcar la casilla de aceptación. Si falta algo, sale la lista de errores
encima del formulario sin enviarlo. Si todo está bien, vas al login con el aviso de que la cuenta
se ha creado.

## 4. Entrar y salir

En **Iniciar sesión** se escribe el correo y la contraseña. El lector va al catálogo (o a la
página que intentaba abrir) y el administrador, directamente al panel de moderación. Si algo no
cuadra sale siempre el mismo mensaje, «El correo electrónico o la contraseña no son correctos».
Para salir está **Cerrar sesión** en la barra.

Esto es lo que pasa por dentro al entrar y salir:

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario
    participant N as Navegador
    participant L as auth/login.php
    participant A as includes/auth.php
    participant BD as MariaDB (usuarios)

    U->>N: Abre Iniciar sesión
    N->>L: GET login.php
    L->>A: redirigirSiAutenticado()
    A-->>L: No hay sesión
    L-->>N: Formulario de acceso
    U->>N: Escribe correo y contraseña
    N->>N: form-validations.js comprueba los campos

    alt Falta algo o el correo no es válido
        N-->>U: Lista de errores, no se envía
    else Todo correcto
        N->>L: POST email + password
        L->>BD: SELECT por email (consulta preparada)
        BD-->>L: Fila del usuario o nada

        alt No existe o password_verify() falla
            L-->>N: «El correo electrónico o la contraseña no son correctos»
        else Datos correctos
            L->>A: iniciarSesionUsuario()
            A->>A: Regenera el id de sesión
            alt Es administrador
                L-->>N: Redirige a views/administration.php
            else Es lector
                L-->>N: Redirige a views/catalog.php o a la página que pedía
            end
        end
    end

    U->>N: Pulsa Cerrar sesión
    N->>A: GET auth/logout.php → cerrarSesionUsuario()
    A-->>N: Redirige al login con «Has cerrado sesión»
```

## 5. Catálogo

Están todos los libros publicados con su portada, género, autor, un resumen y las estrellas. Se
puede buscar por título y por autor y filtrar por género desde la columna de la izquierda; los
filtros se pueden combinar y «Quitar filtros» vuelve a mostrarlo todo. Al pulsar un libro suena un
pasar de página y se abre su ficha.

## 6. Ficha de un libro

Portada, autor, género, descripción, ISBN, la media de estrellas con el número de reseñas y las
reseñas de otros lectores. Con sesión iniciada además se puede:

- **Añadir a mi lista**, eligiendo antes si es «Por leer», «Leyendo» o «Leído».
- **Añadir reseña:** se abre una ventana para elegir de 1 a 5 estrellas y escribir la opinión
  (de 5 a 1000 caracteres). Solo se puede escribir una por libro; después el botón pasa a
  «Editar mi reseña» y aparece la opción de eliminarla.

## 7. Mis listas

Los libros guardados, separados en **Por leer**, **Leyendo ahora** y **Leídos**, con cuántos hay
en cada una. Arriba hay un buscador por título, género y autor. En cada libro:

- El desplegable cambia el estado y se guarda solo, sin pulsar nada más.
- **Quitar** lo saca de la lista (pide confirmación). El libro sigue en el catálogo.

## 8. Proponer un libro

Se rellena título (hasta 100 caracteres), autor (hasta 60), género, ISBN (hasta 20) y descripción
(hasta 1500), y opcionalmente una portada (JPG, PNG o WebP de hasta 2 MB). Al enviar, la propuesta queda **pendiente** y no aparece en el catálogo hasta que el
administrador la apruebe. Si el ISBN ya existe, avisa.

## 9. Panel del administrador

El administrador solo ve este panel. Tiene dos partes:

**Propuestas pendientes.** Cada propuesta muestra la portada si tiene, título, autor, ISBN,
género, quién la propuso y cuándo. Se puede:

- **Aprobar:** el libro pasa al catálogo.
- **Editar:** corregir datos o cambiar la portada antes de aprobarla.
- **Rechazar:** pide confirmación y la propuesta no se publica (se guarda como rechazada).

**Libros publicados.** Cada libro del catálogo con **Editar** y **Eliminar**. Eliminar pide
confirmación y borra también sus reseñas y las entradas en listas.

El número de propuestas pendientes se ve en el banner y en el menú lateral.

## 10. Registro de pruebas

Pruebas **ejecutadas** el 30 de noviembre de 2026 sobre `http://localhost/DWS1/BookVerse/`, con
XAMPP y los datos de `docs/sql/schema.sql`. Navegador: Chromium.
Cuentas usadas: `lector@bookverse.local` y `admin@bookverse.local`.

Las filas P-01 a P-14 y P-19 a P-30 se hicieron con la versión anterior de `schema.sql`, que tenía 21
libros; por eso hablan de 17 publicados. **P-15 a P-18 se repitieron el 1 de diciembre** tras
programar la moderación, con el `schema.sql` actual (4 libros) y dos propuestas reales hechas por el
lector. P-31 a P-33 son pruebas nuevas de ese mismo día.

Las capturas están en [`docs/img/tests/`](img/tests/), una por fila.

| ID | Flujo | Pasos | Resultado esperado | Resultado real | Estado | Captura |
| --- | --- | --- | --- | --- | --- | --- |
| P-01 | Portada | Abrir `/` | Redirige a `views/home.php` y carga el hero | `index.php` redirige; carga el hero con el vídeo reproduciéndose | OK | [ver](img/tests/P-01-home-desktop.jpg) |
| P-02 | Catálogo | Abrir `views/catalog.php` | Lista de libros publicados | 17 libros y 8 géneros, en tres columnas | OK | [ver](img/tests/P-02-catalog-desktop.jpg) |
| P-03 | Búsqueda | `catalog.php?q=drac` | Filtra por título o autor | Pasa de 17 a 1 libro; el término queda en la URL y aparece «Quitar filtros» | OK | [ver](img/tests/P-03-filtered-search.jpg) |
| P-04 | Login erróneo | Correo válido y contraseña incorrecta | Mensaje genérico | «El correo electrónico o la contraseña no son correctos». Conserva el correo y vacía la contraseña | OK | [ver](img/tests/P-04-login-error.jpg) |
| P-05 | Login del lector | `lector@bookverse.local` | Va al catálogo con su nombre en la barra | Redirige a `catalog.php`; la barra muestra «Hola, Lector de Prueba» y «Cerrar sesión» | OK | [ver](img/tests/P-05-reader-login.jpg) |
| P-06 | Control de acceso | Como lector, escribir a mano `views/administration.php` | Deniega el acceso | Redirige a `catalog.php` sin mostrar nada del panel | OK | [ver](img/tests/P-06-reader-denied-admin.jpg) |
| P-07 | Mis listas | Abrir `views/my-lists.php` con sesión | Listas agrupadas por estado | 4 libros: 1 por leer, 1 leyendo, 2 leídos, con cambiar estado y quitar | OK | [ver](img/tests/P-07-my-lists.jpg) |
| P-08 | Ficha del libro | `book.php?id=1` | Datos, media y reseñas | Media 4,5 sobre 2 reseñas, migas de pan, detalles e historial de reseñas | OK | [ver](img/tests/P-08-book-detail.jpg) |
| P-09 | Reseña vacía | Publicar sin texto | No deja enviar | El navegador bloquea el envío: «Completa este campo» | OK | [ver](img/tests/P-09-empty-review.jpg) |
| P-10 | Publicar reseña | Puntuación 5 y texto | Se guarda y recalcula la media | «Reseña guardada»; la media pasa de 4,5 a **4,7** y de 2 a 3 reseñas | OK | [ver](img/tests/P-10-review-published.jpg) |
| P-11 | Reseña duplicada | Volver a la ficha | No permite una segunda | El botón pasa a «Editar mi reseña» y aparece «Eliminar mi reseña» | OK | [ver](img/tests/P-10-review-published.jpg) |
| P-12 | Añadir a lista | Botón «Añadir a mi lista» | El libro entra en la lista | Como ya estaba: «Este libro ya está en tu lista de lecturas». Lo impide la clave primaria compuesta | OK | [ver](img/tests/P-12-book-already-listed.jpg) |
| P-13 | Cerrar sesión | `auth/logout.php` | Vuelve al login con aviso | `login.php?mensaje=sesion_cerrada` y «Has cerrado sesión» | OK | [ver](img/tests/P-13-logout.jpg) |
| P-14 | Login del administrador | `admin@bookverse.local` | Va directo a moderación | Redirige a `administration.php`; la barra solo muestra Inicio y Moderación | OK | [ver](img/tests/P-14-moderation-panel.jpg) |
| P-15 | Panel de moderación | Revisar la vista con dos propuestas enviadas por el lector | Pendientes y publicados desde la base de datos | 2 pendientes (Neuromante, con portada, y un manual de cocina) con quién las propuso y la fecha; contador «2» en el banner y en el menú lateral | OK | [ver](img/tests/P-15-moderation-pending.jpg) |
| P-16 | Aprobar propuesta | Pulsar «Aprobar» en Neuromante | Pasa a publicados | «Propuesta aprobada: el libro ya aparece en el catálogo». Queda 1 pendiente y Neuromante aparece primero en publicados | OK | [ver](img/tests/P-16-proposal-approved.jpg) |
| P-17 | Rechazar propuesta | Pulsar «Rechazar» en el manual de cocina y aceptar el aviso del navegador | Desaparece de pendientes y no se publica | Pide confirmación con `confirm()`; al aceptar, «Propuesta rechazada: no se publicará en el catálogo» y 0 pendientes. Al cancelar no cambia nada | OK | [ver](img/tests/P-17-proposal-rejected.jpg) |
| P-18 | Libros publicados | Ver la segunda lista del panel | Editar y eliminar | Los 5 publicados con su portada y los botones **Editar** y **Eliminar**; Eliminar también pide confirmación | OK | [ver](img/tests/P-18-published-books.jpg) |
| P-19 | Vídeo de la portada | Comprobar atributos y reproducción | Controles y sin sonido | 9 s, `controls`, `muted`, `loop`, `autoplay`; reproduciéndose al cargar | OK | — (comprobado por atributos) |
| P-20 | Audio ambiente | Comprobar atributos | Controles y sin autoarranque | `controls`, `preload="metadata"`, pausado al cargar | OK | — (comprobado por atributos) |
| P-21 | Tema claro / oscuro | Pulsar el conmutador y navegar | Cambia y se mantiene | Cambia sin recargar y se mantiene al ir a otra página | OK | [ver](img/tests/P-21-light-theme.jpg) |
| P-22 | Responsive · móvil 375 px | Portada, catálogo y ficha | Una columna y menú plegado | Menú en hamburguesa, una columna, botones a ancho completo, géneros como etiquetas | OK | [portada](img/tests/P-22a-mobile-home.jpg) · [catálogo](img/tests/P-22b-mobile-catalog.jpg) · [ficha](img/tests/P-22c-mobile-book.jpg) |
| P-23 | Responsive · tablet 768 px | Portada y catálogo | Dos columnas | Catálogo a dos columnas y géneros en línea; menú aún plegado | OK | [catálogo](img/tests/P-23a-tablet-catalog.jpg) · [portada](img/tests/P-23b-tablet-home.jpg) |
| P-24 | Responsive · escritorio | Catálogo y ficha | Tres columnas y barra lateral | Tres columnas, barra lateral de géneros y menú desplegado | OK | [ver](img/tests/P-02-catalog-desktop.jpg) |
| P-25 | Validación del login | Correo sin arroba y contraseña corta | Aviso antes de enviar | «El formato del correo electrónico no es válido.» en un aviso con `role="alert"` sobre el formulario, y el campo marcado | OK | [ver](img/tests/P-25-login-email-validation.jpg) |
| P-26 | Alta de libro · ISBN repetido | Rellenar el formulario con el ISBN de «Cien años de soledad» | Lo rechaza | «Ya existe un libro registrado con ese ISBN», con los datos conservados. Lo detecta el servidor, no el navegador | OK | [ver](img/tests/P-26-duplicate-isbn.jpg) |
| P-27 | Alta de libro · correcta | Mismo formulario con un ISBN libre | Queda pendiente y no se publica | Redirige a `catalog.php?mensaje=libro_pendiente` con «Tu libro está pendiente de verificación». El catálogo sigue con 17 libros | OK | [ver](img/tests/P-27-pending-book.jpg) |
| P-28 | Validación en cliente del alta | Enviar el formulario vacío | Mensajes propios del proyecto | Los cinco errores en un solo aviso con `role="alert"`: título, autor, género, ISBN y descripción. Antes el `required` del navegador se adelantaba; al quitarlo, valida `form-validations.js` | OK | [ver](img/tests/P-28-client-validation.jpg) |
| P-29 | Portadas en el catálogo | Buscar libros con imagen | Se ven las portadas reales | Orgullo y prejuicio, El sabueso y Cien años muestran su `.webp`; el resto sigue con la portada generada | OK | [ver](img/tests/P-29-catalog-covers.jpg) |
| P-30 | Portada en la ficha | Abrir `book.php?id=1` | Portada real | Se ve la cubierta de «Cien años de soledad» en lugar del SVG genérico | OK | [ver](img/tests/P-30-book-cover.jpg) |
| P-31 | Portada subida por el lector | Proponer «Neuromante» adjuntando una imagen WebP y aprobarlo | La portada se ve en el catálogo | Se guarda como `assets/img/uploads/<id>.webp` y aparece en el catálogo, en la ficha y en la miniatura del panel | OK | [ver](img/tests/P-31-uploaded-cover.jpg) |
| P-32 | Libro rechazado | Buscar el manual de cocina en el catálogo y abrir su ficha por URL | No aparece en ningún sitio público | No sale en el catálogo (5 libros) y su ficha dice «Este libro no existe o aún está pendiente de verificación» | OK | — |
| P-33 | Administrador en páginas de lector | Con sesión de administrador, abrir a mano `catalog.php`, `book.php?id=1` y `my-lists.php` | Vuelve a moderación | Las tres redirigen a `administration.php` | OK | — |

**Resumen: 33 OK.** Las dos pruebas que fallaban (P-16 y P-17) y la parcial (P-18) se corrigieron y se repitieron.

### Incidencias encontradas y cómo se resolvieron

| ID | Prueba | Gravedad | Descripción | Solución | Estado |
| --- | --- | --- | --- | --- | --- |
| INC-A | P-16, P-17 | **Alta** | Aprobar y Rechazar son `type="button"` sin formulario, y la lista de pendientes está escrita a mano en el HTML con el contador fijo en 3. El circuito de verificación de libros no se cierra | `obtenerLibrosPendientes()` y `moderarLibro()` en `includes/libros.php`; la lista sale de la base de datos y los botones son formularios POST. Comprobado en P-15 a P-17 | **Resuelta** |
| INC-B | P-18 | Media | La lista de publicados perdió el botón Editar, aunque `book-form.php?edit_id=` sigue funcionando | Enlace «Editar» en cada tarjeta de publicados. Comprobado en P-18 | **Resuelta** |
| INC-C | P-14 | Media | La documentación dice que el administrador solo ve moderación, pero puede abrir el catálogo y las fichas escribiendo la URL | `catalog.php` y `book.php` llaman a `verificarAccesoPaginaPublica()`. Comprobado en P-33 | **Resuelta** |

### Segundo navegador: Microsoft Edge

Las pruebas principales se repitieron el 1 de diciembre de 2026 en **Microsoft Edge 158** sobre
Windows 11, con el `schema.sql` actual y la cuenta `lector@bookverse.local`.

| ID | Flujo | Resultado en Edge | Estado | Captura |
| --- | --- | --- | --- | --- |
| E-01 | Portada, vídeo y audio | El vídeo arranca solo y silenciado (9 s) y el audio ambiente carga y suena (2 min 50 s), sin errores de reproducción | OK | [ver](img/tests/edge/E-01-home.jpg) |
| E-02 | Catálogo y filtro por género | 4 libros con su portada real; el filtro «Terror y suspense» deja solo Drácula y muestra «Quitar filtros» | OK | [ver](img/tests/edge/E-02-catalog.jpg) |
| E-03 | Validación del login en el navegador | Con «lector» como correo y sin contraseña aparecen «El formato del correo electrónico no es válido» y «La contraseña es obligatoria» sin enviar el formulario | OK | [ver](img/tests/edge/E-03-login-validation.jpg) |
| E-04 | Login, ficha y ventana de reseña | Tras entrar, la barra saluda a «Lector de Prueba»; la ficha muestra la portada y la ventana de reseña se abre con la reseña del lector para editarla | OK | [ver](img/tests/edge/E-04-review-modal.jpg) |
| E-05 | Mis listas y cambio de tema | 4 libros en sus listas; el botón cambia el tema y la cookie `bookverse_tema` guarda el nuevo valor | OK | [ver](img/tests/edge/E-05-my-lists-theme.jpg) |
| E-06 | Móvil (390 px) | El menú se pliega en hamburguesa, se abre con todos los enlaces y no hay scroll horizontal | OK | [ver](img/tests/edge/E-06-mobile-menu.jpg) |

El comportamiento en Edge coincide con el del primer navegador en todas las pruebas.

