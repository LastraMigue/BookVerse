# Instalación

Cómo poner en marcha BookVerse desde cero en un ordenador con XAMPP.

## 1. Qué hace falta

- XAMPP con Apache 2.4, PHP 8.2 y MariaDB 10.4 (es lo que hemos usado; con MySQL 8 también va).
- Git.
- Internet, porque Bootstrap 5.3.3 y Bootstrap Icons 1.11.3 se cargan desde sus CDN.

## 2. Descargar el proyecto

Clónalo dentro de `htdocs` (`C:\xampp\htdocs` en Windows):

```bash
git clone https://github.com/LastraMigue/BookVerse.git BookVerse
cd BookVerse
```

La rama `main` es la versión entregada; `develop` es donde íbamos juntando el trabajo.

## 3. Arrancar XAMPP

En el panel de XAMPP pulsa **Start** en Apache y en MySQL. Si Apache no arranca suele ser porque el
puerto 80 está ocupado; se puede cambiar a 8080 en `httpd.conf` y añadir `:8080` a las direcciones.

## 4. Crear la base de datos

Importa `docs/sql/schema.sql`, que crea la base de datos `bookverse_db`, las tablas y unos datos de
prueba:

- **Con phpMyAdmin:** entra en `http://localhost/phpmyadmin` → Importar → elige `docs/sql/schema.sql`.
- **Por consola:** desde `C:\xampp\mysql\bin`, `mysql -u root -p < ruta\a\docs\sql\schema.sql`
  (en un XAMPP recién instalado `root` no tiene contraseña, basta con pulsar Intro).

Ojo: el script borra las tablas antes de crearlas, así que si lo vuelves a importar pierdes lo que
hubiera.

## 5. Configurar la conexión

Copia `config.example.php` como `config.php` en la raíz del proyecto y pon tus datos. Con XAMPP
tal cual viene sirve así:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'bookverse_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
```

`config.php` no se sube a Git. Si no existe, la aplicación usa estos mismos valores por defecto.
No hace falta configurar la ruta de la web: se calcula sola, esté en la carpeta que esté.

## 6. Abrir la web

`http://localhost/BookVerse/` (o el nombre de la carpeta donde lo hayas clonado). `index.php`
manda directamente a la portada.

## 7. Cuentas de prueba

| Tipo | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@bookverse.local` | `Admin1234!` |
| Lector | `lector@bookverse.local` | `Lector1234!` |

El administrador solo ve el panel de moderación. Registrándose no se puede conseguir una cuenta de
administrador.

## 8. Comprobar que todo va

Una vuelta rápida: la portada con el vídeo y el audio, el catálogo filtrando por género, la ficha
de un libro con sus reseñas, registrarse y entrar, escribir una reseña, añadir un libro a «Mis
listas» y cambiarle el estado, y proponer un libro. Después, con el administrador, aprobar esa
propuesta y ver que sale en el catálogo.

## 9. Si algo falla

| Problema | Qué mirar |
|---|---|
| `could not find driver` | Activa `extension=pdo_mysql` en `php.ini` y reinicia Apache |
| Error al conectar con la base de datos | Que MySQL esté arrancado y que se haya importado `schema.sql` |
| `Access denied for user 'root'` | `DB_USER` y `DB_PASS` en `config.php` |
| Página en blanco | El log de Apache: `xampp/apache/logs/error.log` |
| Salen caracteres raros en vez de tildes | Que `DB_CHARSET` sea `utf8mb4` |
| No se guardan las portadas subidas | Que exista la carpeta `assets/img/uploads/` y se pueda escribir en ella |
