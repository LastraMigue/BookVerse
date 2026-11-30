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

Estado deducido **leyendo el código**, no ejecutando la aplicación: sirve como predicción y como
guía de qué mirar. Confirma cada fila al pasar las pruebas de verdad y añade la captura.

Nombres de archivo actualizados a los del proyecto (`auth/`, `views/`).

| ID | Flujo probado | Resultado esperado | Resultado real | Estado |
| --- | --- | --- | --- | --- | 
| P-01 | Registro con datos válidos | Cuenta creada, redirige a `login.php?registro=exito` | `register.php:74` redirige exactamente ahí tras el `INSERT` | OK | |
| P-02 | Registro con contraseña de 7 caracteres | Error «La contraseña debe tener al menos 8 caracteres» | Validado en servidor; además `minlength="8"` en el campo | OK | |
| P-03 | Registro con contraseñas que no coinciden | Error «Las contraseñas no coinciden» | Comparación en servidor antes del `INSERT` | OK | |
| P-04 | Registro con email ya existente | Error «Ya existe una cuenta registrada con este correo electrónico» | `SELECT` previo por email más clave única `uq_usuario_email` | OK | |
| P-05 | Registro con email mal formado | Error «El formato del correo electrónico no es válido» | `FILTER_VALIDATE_EMAIL` en servidor | OK | |
| P-06 | Registro sin marcar los términos | Error «Debes aceptar los términos para crear tu cuenta» | Comprobado en servidor; el campo es `required` | OK | |
| P-07 | Registro con nombre de 1 carácter | Error «El nombre debe tener entre 2 y 100 caracteres» | Validado con `mb_strlen` en servidor | OK | |
| P-08 | Login de lector con datos correctos | Sesión abierta, redirige a `views/catalog.php`, el navbar muestra su nombre | `login.php:46` redirige al catálogo; `navbar.php` imprime el nombre escapado | OK | |
| P-09 | Login con contraseña incorrecta | Error genérico de credenciales | `password_verify()` falla y se muestra el mensaje único | OK | |
| P-10 | Login con email inexistente | Mismo error genérico que P-09 | Mismo mensaje en ambas ramas: no revela si la cuenta existe | OK | |
| P-11 | Login de administrador (`es_admin` = 1) | Redirige a `views/administration.php` | `login.php:39` comprueba el rol antes que el `redirect` | OK | |
| P-12 | Login con `?redirect=administration.php` | Ignora el redirect y lleva al catálogo | `login.php:43` descarta cualquier `redirect` que contenga `administration.php` | OK | |
| P-13 | Cerrar sesión | Sesión destruida, vuelve a `login.php?mensaje=sesion_cerrada` | `logout.php` llama a `cerrarSesionUsuario()` (vacía sesión, caduca cookie, destruye) y redirige ahí | OK | |
| P-14 | Abrir `login.php` con sesión activa | Redirige según el rol, no muestra el formulario | `redirigirSiAutenticado()` al principio del archivo | OK | |
| P-15 | Abrir `views/administration.php` sin sesión | Redirige al login | `exigirAdmin()` en la línea 8 — **INC-01 resuelta** | OK | |
| P-16 | Abrir `views/administration.php` como lector | Deniega el acceso | `exigirAdmin()` redirige al catálogo — **INC-01 resuelta** | OK | |
| P-17 | Abrir `views/my-lists.php` sin sesión | Redirige al login con `?redirect=` | `exigirSesion()` al cargar y dentro del POST — **INC-02 resuelta** | OK | |
| P-18 | Buscar «Dune» desde el catálogo | Resultados filtrados por título | `catalog.php` lee `$_GET['q']` y `obtenerLibrosPublicados()` filtra con `LIKE` sobre título y autor — **INC-04 resuelta** | OK | |
| P-19 | Buscar desde el hero de inicio | Lleva al catálogo con el término aplicado | **Falla**: `home.php:27` envía por POST y `catalog.php` lee GET. El término se pierde — **INC-05 abierta** | KO | |
| P-20 | Pulsar un género en el catálogo | Filtra el catálogo por ese género | Cambiado respecto al borrador: ya no es un ancla, es `catalog.php?genero=<id>` y filtra en la consulta | OK | |
| P-21 | Pulsar una tarjeta del catálogo | Abre la ficha del libro correcto | `book.php?id=<id>`, ya no por ancla. Suena el pasar de página y navega 1,1 s después | OK | |
| P-22 | Enviar el formulario de propuesta completo | Propuesta guardada y visible en el panel | El `INSERT` funciona con estado `pendiente` (**INC-03 resuelta**), pero **no aparece en el panel**: la lista de pendientes es HTML fijo. Compruébalo en phpMyAdmin | Parcial | |
| P-23 | Enviar la propuesta sin título | El navegador bloquea el envío | El campo es `required`, pero el formulario lleva `novalidate`: lo bloquea `form-validations.js`, y si falla el JS lo rechaza el servidor | OK | |
| P-24 | Subir una portada en PDF | El selector solo admite JPG, PNG y WebP | `accept="image/jpeg,image/png,image/webp"` filtra el diálogo, pero **la imagen no se guarda**: no se procesa `$_FILES` ni hay columna para ella | Parcial | |
| P-25 | Pulsar Cancelar en el formulario | Vuelve atrás sin guardar | Enlace a `$urlVolver`, sin enviar el formulario | OK | |
| P-26 | Pulsar Aprobar en una propuesta | La propuesta pasa a publicados | **Falla**: botón `type="button"` sin formulario ni acción — **INC-06 abierta** | KO | |
| P-27 | Pulsar Rechazar en una propuesta | La propuesta desaparece de pendientes | **Falla**: mismo caso que P-26 — **INC-06 abierta** | KO | |
| P-28 | Pulsar Editar / Eliminar en un publicado | Abre la edición / borra el libro | Editar es un enlace a `book-form.php?edit_id=` (exige admin); Eliminar es un POST con confirmación que borra libro, reseñas y entradas en listas — **INC-06 resuelta en esta parte** | OK | |
| P-29 | Añadir un libro a una lista desde la ficha | El libro aparece en Mis listas | `book.php` procesa la acción `anadir_lista` y `lista.php` hace el `INSERT` — **INC-07 resuelta** | OK | |
| P-30 | Navbar con sesión y sin sesión | Menú correcto según el perfil | Cambiado respecto al borrador: **ya no hay menú «Ajustes»**. Sin sesión: Inicio · Catálogo · Proponer un libro · Mis listas · Iniciar sesión. Con sesión: lo mismo más «Hola, *nombre*» y Cerrar sesión. Administrador: Inicio · Moderación · Cerrar sesión | OK | |

**Resumen previsto:** 25 OK, 3 KO (P-19, P-26, P-27) y 2 parciales (P-22, P-24).

### Pruebas que convendría añadir

| ID | Flujo | Resultado esperado |
| --- | --- | --- |
| P-31 | Escribir una segunda reseña sobre el mismo libro | El formulario edita la existente, no crea otra (clave `uq_usuario_libro`) |
| P-32 | Enviar una reseña con valoración 0 o 9 manipulando el POST | La rechaza el servidor y, en último término, el `CHECK` de la tabla |
| P-33 | Borrar la reseña de otro usuario cambiando el id | No ocurre nada: el `usuario_id` de la sesión va en el `WHERE` |
| P-34 | Añadir dos veces el mismo libro a las listas | Lo impide la clave primaria compuesta |
| P-35 | Proponer un libro con un ISBN ya existente | Error «Ya existe un libro registrado con ese ISBN» |
| P-36 | Abrir `book.php?id=` de un libro pendiente | No se muestra: todas las consultas públicas filtran por `estado = 'publicado'` |
| P-37 | Enviar un POST a `administration.php` sin ser admin | Lo corta la segunda llamada a `exigirAdmin()` dentro del bloque POST |
