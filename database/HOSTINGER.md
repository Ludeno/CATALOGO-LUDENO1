# Preparar la base de datos en Hostinger

**Toda la aplicación usa una única base de datos y una única conexión (`DB_NAME` en `.env`).** Catálogo, usuarios, mensajes, imágenes y cotizaciones son tablas dentro de esa misma base. Para actualizar una instalación MySQL existente, usa el archivo consolidado `hostinger_upgrade_existing_db_mysql.sql`; ya no se necesitan los antiguos archivos MySQL `migrate_*.sql`.

## 1. Usar una sola base de datos

En hPanel, usa una sola base MySQL para todo Lúdeno (catálogo, usuarios, cotizaciones, imágenes y mensajes). Si ya tienes una base, conserva esa y configura el proyecto para conectarse a ella. Solo crea una base si todavía no tienes ninguna. Copia el nombre, usuario y **host MySQL** que muestra Hostinger; no asumas que el host es `localhost`.

## 2. Importar los datos actuales

Abre phpMyAdmin desde hPanel, selecciona esa misma base y entra en **Importar**. Elige `portfolio_hostinger.sql` y ejecuta la importación. Este respaldo incluye las tablas y los registros actuales del catálogo. Importa únicamente si la base está vacía.

El archivo contiene datos privados del negocio y mensajes de clientes. Está excluido de Git; no lo publiques ni lo compartas fuera de la migración.

## 3. Configurar la conexión PHP

En la carpeta donde está `index.php` en Hostinger, crea un archivo llamado `.env` con estos campos y los valores de hPanel:

```env
DB_DRIVER=mysql
DB_HOST=HOST_MYSQL_DE_HOSTINGER
DB_PORT=3306
DB_NAME=NOMBRE_COMPLETO_DE_LA_BASE
DB_USER=USUARIO_DE_LA_BASE
DB_PASS=CONTRASENA_DE_LA_BASE
APP_NAME=Ludeno
APP_URL=https://TU-DOMINIO
LUDENO_WEBSITE_URL=https://TU-DOMINIO
LUDENO_FACEBOOK_URL=
LUDENO_TIKTOK_URL=
LUDENO_INSTAGRAM_URL=
LUDENO_YOUTUBE_URL=
```

No subas este `.env` a Git. El archivo `.htaccess` del proyecto bloquea su lectura desde el navegador.

## 3.1 Actualizar una base MySQL existente

Selecciona en phpMyAdmin la misma base que usa `.env` y ejecuta una sola vez `hostinger_upgrade_existing_db_mysql.sql`. Este archivo reúne los cambios de catálogo, cotizaciones mixtas, orden de categorías y servicios, ajustes visuales, enlaces públicos e imágenes. Conserva los registros existentes y no crea otra base de datos.

No ejecutes este archivo sobre una base vacía: importa allí el esquema de instalación correspondiente. Tampoco lo vuelvas a ejecutar después de completar la actualización; haz una copia de seguridad antes de aplicarlo.

Para PostgreSQL se conservan los archivos de migración individuales terminados en `_postgresql.sql`.

## 4. Persistencia de imágenes nuevas

Las imágenes que se suban desde el panel se guardan en la tabla MySQL `project_images`, y el proyecto conserva su identificador en la base de datos. Refrescar la página o actualizar los archivos del sitio no elimina esos bytes. La aplicación crea la tabla al guardar la primera imagen. Si el usuario MySQL no tiene permiso para crear tablas, importa `project_images_mysql.sql` desde phpMyAdmin antes de subir fotos.

Incluye `image.php` al publicar la nueva versión. Las fotos ya existentes que todavía usan rutas `assets/uploads/` continúan dependiendo de esos archivos, así que conserva esa carpeta durante las actualizaciones. El cambio solo afecta las imágenes subidas después de publicar esta versión; no vuelve a cargar ni modifica las fotos anteriores.

Incluye `project_images` en las copias de seguridad de la base de datos para conservar las imágenes nuevas al restaurar el catálogo.

La conexión general local del proyecto se llama `portfolio_db`, pero Hostinger asigna nombres con prefijo. En `.env`, `DB_NAME`, `DB_USER` y `DB_HOST` deben ser los valores exactos que muestra hPanel; no uses `portfolio_db` salvo que ese sea el nombre que Hostinger asignó.

Si tienes acceso SSH y una base nueva sin usuarios, crea el administrador con `php scripts/create_admin.php usuario "Nombre completo"`. No vuelvas a importar el SQL de instalación sobre una base existente: elimina y recrea tablas.

## 5. Subir las imágenes y archivos

Sube el proyecto a `public_html`, incluyendo `image.php`, `assets/uploads/`, `assets/images/`, `categoria.php`, `detail.php`, `admin/`, `config/` e `includes/`. Conserva `assets/uploads/` mientras haya proyectos con rutas antiguas guardadas en la base.

Al terminar, abre el dominio con HTTPS, comprueba el catálogo y entra al panel administrativo. Si aparece un error de conexión, compara `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS` con los datos de hPanel.

## Actualizar el respaldo adjunto de Hostinger

El respaldo compartido de `u262272943_portfolio_db` contiene `categories`, `messages`, `projects`, `project_images`, `site_settings` y `users`, pero todavía no contiene `project_proposals`, `mixed_quotes`, `mixed_quote_items`, `mixed_quote_media` ni `mixed_quote_item_proposals`. Tampoco tiene las columnas nuevas de precio, referencia y cliente en `projects`.

Para actualizar ese respaldo sin crear una base adicional, selecciona `u262272943_portfolio_db` en phpMyAdmin e importa una sola vez `hostinger_upgrade_existing_db_mysql.sql`. Este archivo agrega las columnas y tablas faltantes dentro de esa misma base y conserva los registros actuales. No combines esta actualización con archivos MySQL antiguos de migración, porque podrías duplicar columnas. Haz una copia de seguridad antes de importar.

La configuración local `.env` ya apunta a `u262272943_portfolio_db` y al dominio `https://muebles.xn--ludeo-rta.com`. En Hostinger, configura esos mismos `DB_NAME` y `APP_URL` en el `.env` publicado; confirma `DB_HOST`, `DB_USER` y `DB_PASS` en hPanel.
