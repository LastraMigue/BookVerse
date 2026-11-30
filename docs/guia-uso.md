# BookVerse — Guía del usuario y registro de pruebas (borrador)
---

## 1. Qué es BookVerse

BookVerse es una web para descubrir libros, guardarlos en listas de lectura y proponer títulos nuevos al catálogo.

Hay dos perfiles:

| Perfil | Cómo se obtiene | Qué puede hacer |
| --- | --- | --- |
| Lector | Registrándose en la web (`es_admin` se fuerza a 0) | Navegar el catálogo, ver fichas, usar sus listas, proponer libros |
| Administrador | Marcando `es_admin` = 1 en la tabla `usuarios` | Todo lo anterior más el panel de moderación |

No se puede crear un administrador desde el formulario de registro: el `INSERT` de `CrearCuenta.php` escribe `es_admin = 0` de forma explícita.

**Estado del prototipo.** Lo único conectado a base de datos es el registro, el inicio de sesión y el cierre de sesión. El catálogo, las fichas de libro, Mis listas, el formulario de propuesta y el panel de administración son maquetas con datos de ejemplo: sus botones no guardan nada. Cada apartado lo indica.

---

## 2. Primeros pasos

1. Arranca Apache y MySQL en XAMPP y copia el proyecto en `htdocs`.
2. Copia `config.example.php` como `config.php` y pon las credenciales de tu MySQL local. `config.php` está ignorado por Git.
3. Importa la base de datos `bookverse_db` con la tabla `usuarios`.
4. Abre `http://localhost/<carpeta>/inicio.php`.

La barra superior (`navbar.php`) aparece en todas las páginas:

- **Inicio**, **Catálogo** y **Proponer un libro** llevan a esas secciones.
- El último menú se llama *Ajustes* cuando no hay sesión y muestra tu nombre cuando sí la hay. Dentro están Mis listas y, según el caso, Iniciar sesión y Crear cuenta, o Cerrar sesión.

---

## 3. Diagrama de uso

```mermaid
flowchart LR
    subgraph visitante[Visitante sin cuenta]
        V((Visitante))
    end
    subgraph lector[Lector registrado]
        L((Lector))
    end
    subgraph admin[Administrador]
        A((Administrador))
    end

    V --> CU1[Ver inicio]
    V --> CU2[Explorar catalogo]
    V --> CU3[Ver ficha de libro]
    V --> CU4[Crear cuenta]
    V --> CU5[Iniciar sesion]

    L --> CU2
    L --> CU3
    L --> CU6[Gestionar Mis listas]
    L --> CU7[Proponer un libro]
    L --> CU8[Cerrar sesion]

    A --> CU9[Revisar propuestas pendientes]
    A --> CU10[Aprobar o rechazar propuesta]
    A --> CU11[Editar libro publicado]
    A --> CU12[Eliminar libro publicado]

    CU4 -.-> CU5
    CU9 --> CU10
```

### Secuencia de inicio de sesión

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario
    participant N as Navegador
    participant L as IniciarSesion.php
    participant A as includes/auth.php
    participant BD as MySQL (usuarios)

    U->>N: Abre IniciarSesion.php
    N->>L: GET IniciarSesion.php
    L->>A: redirigirSiAutenticado()
    A-->>L: Sin sesión activa
    L-->>N: Formulario de acceso
    U->>N: Escribe correo y contraseña
    N->>L: POST email + password

    alt Campos vacíos o email mal formado
        L-->>N: Lista de errores de validación
    else Validación correcta
        L->>BD: SELECT por email (consulta preparada)
        BD-->>L: Fila del usuario o nada

        alt Usuario no existe o password_verify falla
            L-->>N: Error genérico de credenciales
        else Credenciales correctas
            L->>A: iniciarSesionUsuario()
            A->>A: Regenera el session_id
            A-->>L: Sesión abierta

            alt es_admin = 1
                L-->>N: Redirige a administracion.php
            else Lector
                L-->>N: Redirige a catalogo.php o al redirect válido
            end
        end
    end

    U->>N: Pulsa Cerrar sesión
    N->>A: GET logout.php
    A->>A: cerrarSesionUsuario()
    A-->>N: Redirige al login con aviso
```

### Flujo de autenticación

```mermaid
flowchart TD
    I[inicio.php] --> LOGIN[IniciarSesion.php]
    REG[CrearCuenta.php] -->|registro=exito| LOGIN
    LOGIN --> VAL{Credenciales correctas?}
    VAL -->|No| ERR[Mensaje genérico de error]
    ERR --> LOGIN
    VAL -->|Si| ROL{es_admin = 1?}
    ROL -->|Si| PANEL[administracion.php]
    ROL -->|No| RED{Hay parametro redirect?}
    RED -->|Si y no es admin| DEST[Pagina solicitada]
    RED -->|No| CAT[catalogo.php]
    PANEL --> OUT[logout.php]
    CAT --> OUT
    DEST --> OUT
    OUT -->|mensaje=sesion_cerrada| LOGIN
```

---

## 4. Crear una cuenta

En `CrearCuenta.php` rellenas cuatro campos y marcas la casilla final. Si ya tienes sesión abierta, la página te redirige y no te deja registrarte otra vez.

| Campo | Obligatorio | Regla |
| --- | --- | --- |
| Nombre | Sí | Entre 2 y 100 caracteres |
| Correo electrónico | Sí | Formato válido, máximo 150 caracteres, sin repetir uno ya registrado |
| Contraseña | Sí | Mínimo 8 caracteres |
| Confirma tu contraseña | Sí | Debe coincidir con la anterior |
| Casilla de términos | Sí | Hay que marcarla |

Si algo falla, la página se recarga con la lista de errores sobre el formulario y conserva el nombre y el correo; las contraseñas se vacían siempre.

Cuando el registro sale bien vas a `IniciarSesion.php` con el aviso «¡Tu cuenta ha sido creada con éxito!». La contraseña se guarda cifrada con BCRYPT.



---

## 5. Iniciar y cerrar sesión

En `IniciarSesion.php` escribes tu correo y tu contraseña y pulsas **Entrar en mi cuenta**.

Según quién entra, el destino cambia:

- **Administrador**: directamente a `administracion.php`.
- **Lector**: al catálogo, o a la página que intentabas abrir si llegaste con un parámetro `redirect`. Ese parámetro nunca puede apuntar al panel de administración.

Si los datos no son correctos verás un solo mensaje, «El correo electrónico o la contraseña no son correctos». Es intencionado: no distingue entre correo inexistente y contraseña errónea, para que nadie pueda averiguar qué cuentas existen.

Para salir, abre el menú con tu nombre y pulsa **Cerrar sesión**. Vuelves a la pantalla de acceso con el aviso «Has cerrado sesión correctamente».

---

## 6. Navegar por el catálogo

`catalogo.php` reúne la selección de libros. No hace falta cuenta para mirarlo.

- **Buscador** arriba a la derecha: título o autor. *(El formulario existe, pero todavía no filtra resultados.)*
- **Explora por género** en la columna izquierda: Fantasía, Terror, Romance, Misterio y Realismo mágico. Cada enlace baja hasta la tarjeta de ese género.
- **Cuadrícula de libros**: cinco tarjetas con portada, género, autor, una frase de resumen y la valoración de ejemplo.

Al pulsar una tarjeta se abre la ficha del libro. Debajo de los géneros hay un atajo a **Propón un título**.

---

## 7. Ver la ficha de un libro

`libro.php` muestra la ficha completa. Cada libro tiene su propio ancla, así que los enlaces del catálogo y de las listas dejan al lector en el libro correcto (por ejemplo `libro.php#dracula`).

En la ficha encuentras:

- Migas de pan para volver al catálogo o al género.
- Portada, género, autor y nota media.
- **Sinopsis** en dos párrafos, sin destripar el final.
- **Detalles del libro**: año de publicación, origen, idioma original y género.
- **Valoraciones** con el reparto de estrellas y dos reseñas de ejemplo.



---

## 8. Mis listas

`MisListas.php` es la biblioteca personal del lector. Se abre desde el menú de la barra superior.

| Lista | Para qué sirve | Libros de ejemplo |
| --- | --- | --- |
| Por leer | Títulos que esperan su turno | 3 |
| Leyendo ahora | Lo que tienes entre manos | 2 |
| Favoritos | Libros a los que quieres volver | 3 |

Arriba hay un resumen con el número de listas, de libros guardados y de lecturas en curso. La columna izquierda sirve para saltar a cada lista y cada libro enlaza con su ficha. El aviso del final y el botón **Encontrar libros** devuelven al catálogo.

---

## 9. Proponer un libro

`FormularioLibro.php` sirve para sugerir un título que no está en el catálogo. Se llega desde la barra superior o desde el aviso lateral del catálogo.

| Campo | Obligatorio | Detalle |
| --- | --- | --- |
| Título | Sí | Texto libre |
| Autor o autora | Sí | Texto libre |
| Género | Sí | Lista cerrada: fantasía, ciencia ficción, misterio, romance, aventura, novela histórica u otro |
| Año de publicación | No | Número entre 1 y 2026 |
| Sinopsis | Sí | Hasta 1.500 caracteres |
| Portada | No | Imagen JPG, PNG o WebP |

Al terminar se pulsa **Enviar propuesta**. **Cancelar** o la «×» de la esquina vuelven al catálogo sin guardar.

Conviene comprobar el título y el nombre del autor antes de enviar: así el administrador puede aprobar la propuesta sin corregirla.

---

## 10. Guía del administrador

El administrador tiene una página propia, `administracion.php`, y llega a ella en cuanto inicia sesión.

El panel se divide en dos listas, con un contador de pendientes arriba a la derecha.

### 10.1 Propuestas pendientes

Cada tarjeta muestra título, autor, ISBN, descripción, quién la propuso y la fecha. Dos acciones:

- **Aprobar**: el libro pasa al catálogo público.
- **Rechazar**: la propuesta se descarta.

Antes de decidir, revisa que título, autor e ISBN sean correctos y que la descripción no destripe la historia.

### 10.2 Libros publicados

La segunda lista recoge los libros que ya están en el catálogo:

- **Editar**: corregir los datos de la ficha.
- **Eliminar**: quitar el libro del catálogo.

---

## 11. Registro de pruebas

Pruebas **ejecutadas** el 30 de noviembre de 2026 sobre `http://localhost/DWS1/BookVerse/`, con
XAMPP y los datos de `docs/sql/schema.sql`. Navegador: el integrado de Claude (Chromium).
Cuentas usadas: `lector@bookverse.local` y `admin@bookverse.local`.

Las capturas están en [`docs/img/pruebas/`](img/pruebas/), una por fila.

| ID | Flujo | Pasos | Resultado esperado | Resultado real | Estado | Captura |
| --- | --- | --- | --- | --- | --- | --- |
| P-01 | Portada | Abrir `/` | Redirige a `views/home.php` y carga el hero | `index.php` redirige; carga el hero con el vídeo reproduciéndose | OK | [ver](img/pruebas/P-01-portada-escritorio.jpg) |
| P-02 | Catálogo | Abrir `views/catalog.php` | Lista de libros publicados | 17 libros y 8 géneros, en tres columnas | OK | [ver](img/pruebas/P-02-catalogo-escritorio.jpg) |
| P-03 | Búsqueda | `catalog.php?q=drac` | Filtra por título o autor | Pasa de 17 a 1 libro; el término queda en la URL y aparece «Quitar filtros» | OK | [ver](img/pruebas/P-03-busqueda-filtrada.jpg) |
| P-04 | Login erróneo | Correo válido y contraseña incorrecta | Mensaje genérico | «El correo electrónico o la contraseña no son correctos». Conserva el correo y vacía la contraseña | OK | [ver](img/pruebas/P-04-login-erroneo.jpg) |
| P-05 | Login del lector | `lector@bookverse.local` | Va al catálogo con su nombre en la barra | Redirige a `catalog.php`; la barra muestra «Hola, Lector de Prueba» y «Cerrar sesión» | OK | [ver](img/pruebas/P-05-login-lector.jpg) |
| P-06 | Control de acceso | Como lector, escribir a mano `views/administration.php` | Deniega el acceso | Redirige a `catalog.php` sin mostrar nada del panel | OK | [ver](img/pruebas/P-06-lector-sin-acceso-al-panel.jpg) |
| P-07 | Mis listas | Abrir `views/my-lists.php` con sesión | Listas agrupadas por estado | 4 libros: 1 por leer, 1 leyendo, 2 leídos, con cambiar estado y quitar | OK | [ver](img/pruebas/P-07-mis-listas.jpg) |
| P-08 | Ficha del libro | `book.php?id=1` | Datos, media y reseñas | Media 4,5 sobre 2 reseñas, migas de pan, detalles e historial de reseñas | OK | [ver](img/pruebas/P-08-ficha-libro.jpg) |
| P-09 | Reseña vacía | Publicar sin texto | No deja enviar | El navegador bloquea el envío: «Completa este campo» | OK | [ver](img/pruebas/P-09-resena-vacia.jpg) |
| P-10 | Publicar reseña | Puntuación 5 y texto | Se guarda y recalcula la media | «Reseña guardada»; la media pasa de 4,5 a **4,7** y de 2 a 3 reseñas | OK | [ver](img/pruebas/P-10-resena-publicada-media-4-7.jpg) |
| P-11 | Reseña duplicada | Volver a la ficha | No permite una segunda | El botón pasa a «Editar mi reseña» y aparece «Eliminar mi reseña» | OK | [ver](img/pruebas/P-10-resena-publicada-media-4-7.jpg) |
| P-12 | Añadir a lista | Botón «Añadir a mi lista» | El libro entra en la lista | Como ya estaba: «Este libro ya está en tu lista de lecturas». Lo impide la clave primaria compuesta | OK | [ver](img/pruebas/P-12-libro-ya-en-lista.jpg) |
| P-13 | Cerrar sesión | `auth/logout.php` | Vuelve al login con aviso | `login.php?mensaje=sesion_cerrada` y «Has cerrado sesión» | OK | [ver](img/pruebas/P-13-cierre-de-sesion.jpg) |
| P-14 | Login del administrador | `admin@bookverse.local` | Va directo a moderación | Redirige a `administration.php`; la barra solo muestra Inicio y Moderación | OK | [ver](img/pruebas/P-14-panel-moderacion.jpg) |
| P-15 | Panel de moderación | Revisar la vista | Pendientes y publicados | 3 pendientes y 17 publicados, con Aprobar, Editar y Rechazar en cada propuesta | OK | [ver](img/pruebas/P-14-panel-moderacion.jpg) |
| P-16 | Aprobar propuesta | Pulsar «Aprobar» en Neuromante | Pasa a publicados | **No ocurre nada.** El botón es `type="button"` sin formulario ni acción | **KO** | [ver](img/pruebas/P-16-aprobar-sin-efecto.jpg) |
| P-17 | Rechazar propuesta | Pulsar «Rechazar» | Desaparece de pendientes | **No ocurre nada.** Mismo caso que P-16 | **KO** | [ver](img/pruebas/P-16-aprobar-sin-efecto.jpg) |
| P-18 | Libros publicados | Ver la segunda lista del panel | Editar y eliminar | Solo hay botón **Eliminar**; el de Editar ya no está en esta lista | Parcial | [ver](img/pruebas/P-18-libros-publicados.jpg) |
| P-19 | Vídeo de la portada | Comprobar atributos y reproducción | Controles y sin sonido | 9 s, `controls`, `muted`, `loop`, `autoplay`; reproduciéndose al cargar | OK | — (comprobado por atributos) |
| P-20 | Audio ambiente | Comprobar atributos | Controles y sin autoarranque | `controls`, `preload="metadata"`, pausado al cargar | OK | — (comprobado por atributos) |
| P-21 | Tema claro / oscuro | Pulsar el conmutador y navegar | Cambia y se mantiene | Cambia sin recargar y se mantiene al ir a otra página | OK | [ver](img/pruebas/P-21-tema-claro.jpg) |
| P-22 | Responsive · móvil 375 px | Portada, catálogo y ficha | Una columna y menú plegado | Menú en hamburguesa, una columna, botones a ancho completo, géneros como etiquetas | OK | [portada](img/pruebas/P-22a-movil-portada.jpg) · [catálogo](img/pruebas/P-22b-movil-catalogo.jpg) · [ficha](img/pruebas/P-22c-movil-ficha.jpg) |
| P-23 | Responsive · tablet 768 px | Portada y catálogo | Dos columnas | Catálogo a dos columnas y géneros en línea; menú aún plegado | OK | [catálogo](img/pruebas/P-23a-tablet-catalogo.jpg) · [portada](img/pruebas/P-23b-tablet-portada.jpg) |
| P-24 | Responsive · escritorio | Catálogo y ficha | Tres columnas y barra lateral | Tres columnas, barra lateral de géneros y menú desplegado | OK | [ver](img/pruebas/P-02-catalogo-escritorio.jpg) |
| P-25 | Validación del login | Correo sin arroba y contraseña corta | Aviso antes de enviar | «El formato del correo electrónico no es válido.» en un aviso con `role="alert"` sobre el formulario, y el campo marcado | OK | [ver](img/pruebas/P-25-login-validacion-correo.jpg) |
| P-26 | Alta de libro · ISBN repetido | Rellenar el formulario con el ISBN de «Cien años de soledad» | Lo rechaza | «Ya existe un libro registrado con ese ISBN», con los datos conservados. Lo detecta el servidor, no el navegador | OK | [ver](img/pruebas/P-26-isbn-duplicado.jpg) |
| P-27 | Alta de libro · correcta | Mismo formulario con un ISBN libre | Queda pendiente y no se publica | Redirige a `catalog.php?mensaje=libro_pendiente` con «Tu libro está pendiente de verificación». El catálogo sigue con 17 libros | OK | [ver](img/pruebas/P-27-libro-pendiente.jpg) |
| P-28 | Validación en cliente del alta | Enviar el formulario vacío | Mensajes propios del proyecto | Los cinco errores en un solo aviso con `role="alert"`: título, autor, género, ISBN y descripción. Antes el `required` del navegador se adelantaba; al quitarlo, valida `form-validations.js` | OK | [ver](img/pruebas/P-28-validacion-propia.jpg) |
| P-29 | Portadas en el catálogo | Buscar libros con imagen | Se ven las portadas reales | Orgullo y prejuicio, El sabueso y Cien años muestran su `.webp`; el resto sigue con la portada generada | OK | [ver](img/pruebas/P-29-portadas-catalogo.jpg) |
| P-30 | Portada en la ficha | Abrir `book.php?id=1` | Portada real | Se ve la cubierta de «Cien años de soledad» en lugar del SVG genérico | OK | [ver](img/pruebas/P-30-portada-ficha.jpg) |

**Resumen: 27 OK, 2 KO y 1 parcial.**

### Incidencias abiertas tras estas pruebas

| ID | Prueba | Gravedad | Descripción | Propuesta |
| --- | --- | --- | --- | --- |
| INC-A | P-16, P-17 | **Alta** | Aprobar y Rechazar son `type="button"` sin formulario, y la lista de pendientes está escrita a mano en el HTML con el contador fijo en 3. El circuito de verificación de libros no se cierra | Crear `obtenerLibrosPendientes()`, pintar la lista desde la base de datos y convertir los botones en formularios POST con un `UPDATE` de `estado` |
| INC-B | P-18 | Media | La lista de publicados perdió el botón Editar, aunque `book-form.php?edit_id=` sigue funcionando | Devolver el enlace a la tarjeta |
| INC-C | P-14 | Media | La documentación dice que el administrador solo ve moderación, pero puede abrir el catálogo y las fichas escribiendo la URL | Decidir si es lo que se quiere; si no, llamar a `verificarAccesoPaginaPublica()` en esas vistas |


*(Pendiente: repetir P-01 a P-08 en un segundo navegador y guardar las capturas, como pide la entrega.)*

