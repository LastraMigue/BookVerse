# Instalación y despliegue

Puesta en marcha de **BookVerse** desde una copia limpia, en un equipo con XAMPP.

## 1. Requisitos

XAMPP 8.2 o superior (Apache 2.4, PHP 8.1 con `pdo_mysql` y `mbstring`, MariaDB 10.4 / MySQL 8.0),
Git 2.30 y un navegador actualizado. Hace falta internet: Bootstrap 5.3.3 se carga desde CDN.

## 2. Código

Clona dentro de `htdocs` (`C:\xampp\htdocs` en Windows, `/opt/lampp/htdocs` en Linux):

```bash
git clone <URL-DEL-REPOSITORIO> BookVerse
cd BookVerse
git checkout develop
```

`main` es la rama estable y entregable; `develop`, la de integración.

## 3. Arrancar los servicios

Panel de XAMPP → **Start** en Apache y MySQL, ambos en verde. Si Apache no arranca, el puerto 80
está ocupado: cámbialo a 8080 en `httpd.conf` y añade `:8080` a las URL de esta guía.

## 4. Base de datos

`docs/sql/schema.sql` crea `bookverse_db`, las cinco tablas con sus restricciones y los datos
ficticios de prueba.

- **phpMyAdmin:** `http://localhost/phpmyadmin` → Importar → `docs/sql/schema.sql`.
- **Consola:** `mysql -u root -p < docs\sql\schema.sql` desde `C:\xampp\mysql\bin` (en XAMPP recién
  instalado `root` no tiene contraseña: pulsa Intro).

> El script empieza con `DROP TABLE`: se puede reimportar, pero **borra los datos que hubiera**.

## 5. Conexión

Copia `config.example.php` como `config.php` en la raíz (Git lo ignora) y ajusta:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'bookverse_db');
define('DB_USER', 'root');
define('DB_PASS', '');          // vacía en XAMPP por defecto
define('DB_CHARSET', 'utf8mb4');
```

`conexion.php` lo busca en la raíz y, si no, en `includes/`.

> Si falta `config.php` la aplicación no avisa: conecta como `root` sin contraseña, lo que esconde
> el error.

## 6. Abrir

`http://localhost/BookVerse/` → `index.php` redirige a la portada.

## 7. Credenciales de prueba

Cuentas ficticias del `schema.sql`, cifradas con BCRYPT:

| Tipo | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@bookverse.local` | `Admin1234!` |
| Lector | `lector@bookverse.local` | `Lector1234!` |
| Lector | `clara@bookverse.local` | `Clara1234!` |
| Lector | `marcos@bookverse.local` | `Marcos1234!` |

El administrador solo ve moderación. No se consigue registrándose: el registro fija `es_admin` a 0.

## 8. Verificación

Sobre una copia limpia: carga la portada con vídeo y audio → el catálogo filtra por género y por
búsqueda → el detalle muestra media y reseñas → registro, login y logout → una reseña recalcula la
media y no admite duplicado → añadir, cambiar de estado y quitar un libro de las listas → una
propuesta queda pendiente → con el lector, `views/administration.php` redirige al catálogo y con el
administrador el catálogo redirige a moderación.

> Dos salvedades: el buscador de la **portada** no filtra (envía por POST y el catálogo lee
> `$_GET['q']`), y aprobar o rechazar propuestas aún no está conectado, así que el libro propuesto
> se publica a mano desde phpMyAdmin.

## 9. Problemas frecuentes

| Síntoma | Solución |
|---|---|
| `could not find driver` | Descomenta `extension=pdo_mysql` en `php.ini` y reinicia Apache |
| Error al conectar | Arranca MySQL e importa `schema.sql` |
| `Access denied for user 'root'` | Revisa `DB_USER` y `DB_PASS` en `config.php` |
| Página en blanco | Mira `xampp/apache/logs/error.log` |
| Apache no arranca | Puerto 80 ocupado: cámbialo a 8080 |
| Acentos como `Ã±` | Comprueba `utf8mb4` en `config.php` y el `<meta charset>` |
| Catálogo vacío | Los libros están pendientes: reimporta `schema.sql` |

## 10. Otro equipo

Mismo proceso: clonar, importar `schema.sql`, copiar `config.php` y repasar la sección 8. No hay
dependencias fuera de la carpeta ni archivos subidos por usuarios.
