# BookVerse — Club de lectura

Web para descubrir libros, guardarlos en listas de lectura, dejar reseñas y proponer libros nuevos,
que un moderador revisa antes de publicarlos.

Proyecto del primer trimestre de **DWC** (Desarrollo Web en Entorno Cliente), **DWS** (Desarrollo
Web en Entorno Servidor) y **DIW** (Diseño de Interfaces Web).

## Equipo

| Integrante | GitHub |
|---|---|
| **Migue** | [@LastraMigue](https://github.com/LastraMigue) |
| **Antonio** | [@aduarte418](https://github.com/aduarte418) |
| **Juanma** | [@juanma98117](https://github.com/juanma98117) |
| **Manuel** | [@manueljesusjimenezromero-web](https://github.com/manueljesusjimenezromero-web) |

## Documentación

Todo está en la carpeta `docs/`:

- [Instalación](docs/installation.md): cómo ponerlo en marcha con XAMPP y las cuentas de prueba.
- [Diseño](docs/design.md): público, navegación, wireframes y guía de estilo.
- [Memoria técnica](docs/technical-report.md): cómo está hecho y por qué.
- [Modelo de datos](docs/data-model.md): tablas, relaciones y diagrama. Script en [`docs/sql/schema.sql`](docs/sql/schema.sql).
- [Guía de uso y pruebas](docs/user-guide.md): cómo se usa y el registro de pruebas.
- [Inventario multimedia](docs/media-inventory.md): de dónde sale cada imagen, audio y vídeo, y sus licencias.
- [Prototipo en Figma](https://www.figma.com/make/UIoSnVJejjzYC8s7mosjer/Wireframes-deplataforma-lectora?code-node-id=0-6&p=f&t=iuisifShVjXlhJFW-0&fullscreen=1&previewroute=%2F%23header)

## Cómo hemos trabajado

Cada tarea tiene su issue en el tablero del proyecto y su rama `feature/…` sacada de `develop`.
Cuando está terminada se abre una pull request a `develop`, la revisa otro compañero y se fusiona.
`main` solo recibe lo que ya está probado. Los commits llevan prefijo: `feat:`, `fix:`, `docs:` o
`style:`.

## Carpetas

```text
BookVerse/
├── assets/          # css, js, img (logo, portadas), audio, video y media
├── auth/            # login, registro y logout
├── views/           # inicio, catálogo, ficha, proponer libro, mis listas y moderación
├── includes/        # conexión, permisos, consultas y piezas comunes (navbar, banner, footer)
├── docs/            # documentación, imágenes de la documentación y sql/schema.sql
├── index.php        # redirige a la portada
└── config.example.php
```
