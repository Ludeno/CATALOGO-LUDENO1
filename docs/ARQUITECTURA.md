# Arquitectura de Lúdeno

## Capas y responsabilidades

```text
Navegador del cliente
  ├── index.php / categoria.php / detail.php
  │     └── catálogo público
  ├── enlaces /q/... y /p/...
  │     └── .htaccess → vista pública de cotización
  └── admin/...
        └── formularios y módulos privados
              ├── includes/auth.php
              ├── includes/site_settings.php
              └── config/config.php → PDO → una base MySQL

assets/css + assets/js  → presentación e interacción
assets/images           → logos y recursos incluidos
assets/uploads          → fotos existentes subidas como archivos
project_images          → fotos almacenadas en la base de datos
image.php / media.php   → entrega de imágenes guardadas en la base
```

## Organización

- **Raíz:** puntos de entrada web públicos y configuración del servidor. Se mantienen aquí para conservar las URL actuales y permitir que XAMPP o `public_html` sirvan el sitio sin cambios adicionales.
- **`admin/`:** páginas protegidas del panel. `partials/` contiene piezas compartidas de la interfaz administrativa.
- **`includes/`:** autenticación, estructura común del sitio, ajustes de marca y enlaces de cotización reutilizados por las páginas.
- **`config/`:** carga de variables de entorno, conexión PDO, sesión y funciones generales.
- **`assets/`:** CSS, JavaScript, logos e imágenes locales. `uploads/` contiene contenido que debe conservarse al desplegar.
- **`database/updates/mysql/`:** actualización consolidada y SQL auxiliar para MySQL.
- **`database/backups/`:** respaldos privados; están excluidos de Git.
- **`scripts/`:** tareas administrativas que se ejecutan desde consola.
- **`docs/`:** instrucciones de arquitectura y despliegue.

## Una conexión de datos

`config/config.php` crea la conexión mediante PDO usando `DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` del archivo `.env`. Los módulos no abren bases separadas: comparten esa conexión y cada módulo trabaja con sus propias tablas.

## Flujo de una solicitud

1. Apache recibe la URL en uno de los puntos de entrada PHP.
2. La página carga la configuración y los componentes que necesita.
3. Las páginas administrativas llaman a `require_login()` antes de mostrar o modificar datos privados.
4. El código consulta o actualiza MySQL con PDO y consultas preparadas.
5. La respuesta HTML usa los estilos e interacciones compartidas de `assets/`.

## Reglas para mantener el orden

- Mantener las URL públicas existentes; si se mueve un punto de entrada, dejar una ruta compatible y actualizar sus referencias antes de publicar.
- No guardar credenciales ni respaldos de clientes en archivos versionados.
- No importar un SQL de instalación sobre una base con datos reales.
- Conservar `assets/uploads/` al actualizar archivos del sitio.
- Aplicar los cambios de base de datos desde `database/updates/` solo cuando corresponda al motor usado.
