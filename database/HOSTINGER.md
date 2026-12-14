# Preparar la base de datos en Hostinger

**Toda la aplicación usa una única base de datos y una única conexión (`DB_NAME` en `.env`).** Catálogo, usuarios, mensajes, imágenes, cotizaciones de catálogo y cotizaciones mixtas son tablas dentro de esa misma base. Los archivos `migrate_*.sql` solo agregan tablas o columnas; no crean bases de datos nuevas. Al importarlos, selecciona siempre la misma base en phpMyAdmin.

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

## 3.1 Actualizar precios y referencia de cada cotización

Si la base ya contiene proyectos, importa una sola vez `migrate_quote_details_mysql.sql` desde phpMyAdmin. Agrega los precios de Propuesta 01 y 02 y la referencia breve; el precio anterior se copia como valor inicial en ambas propuestas. El estado actual queda sin precio. No vuelvas a ejecutar la migración después de agregar las columnas.

Al abrir la propuesta en el panel, puedes cambiar esos montos por separado. La referencia admite hasta 160 caracteres y aparece en la cotización en un máximo de dos líneas.

## 3.2 Cotizaciones de catálogo con varias propuestas

Importa una sola vez `migrate_catalog_quote_proposals_mysql.sql` en esa misma base configurada en `.env`. La migración crea la tabla `project_proposals` dentro de la base general y conserva las propuestas que ya estaban guardadas. No requiere una segunda base de datos. Después, en **Cotizaciones de catálogo**, elige Cocinas o Salas para crear y editar proyectos con dos o más propuestas, sus imágenes, precios y orden.

## 3.3 Cotizaciones mixtas

Importa una sola vez `migrate_mixed_quotes_mysql.sql` en la misma base general. Crea las tablas para cotizaciones mixtas y sus servicios; no se configura otra base. En el módulo **Cotizaciones de catálogo mixtas**, usa **Nueva cotización mixta** y **Agregar otro servicio** para reunir varios muebles.

## 3.4 Datos de clientes e imágenes de cotización

Después de las migraciones 3.1 y 3.3, importa una sola vez `migrate_quote_clients_and_mixed_media_mysql.sql` en la misma base. Agrega nombre y celular a las cotizaciones de catálogo y una tabla para guardar imágenes y propuestas adjuntas a una cotización mixta.

## 3.6 Imágenes y propuestas por servicio mixto

Después de 3.3 y 3.4, importa una sola vez `migrate_mixed_quote_service_proposals_mysql.sql` en la misma base. Agrega referencia y portada a cada servicio, más una tabla para sus propuestas e imágenes con precios. Las cotizaciones mixtas nuevas ya guardan cada servicio de forma independiente; el campo antiguo de cantidad queda en la tabla por compatibilidad, pero ya no aparece en el formulario.

## 3.5 Ajustes de servicios e identidad del sitio

Importa una sola vez `migrate_site_service_settings_mysql.sql` en la misma base general. Guarda la gama de colores, el logo, la dirección, condiciones y enlaces sociales. También agrega posición de fila y columna para categorías y orden configurable para servicios.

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

Para actualizar ese respaldo sin crear una base adicional, selecciona `u262272943_portfolio_db` en phpMyAdmin e importa una sola vez `hostinger_upgrade_existing_db_mysql.sql`. Este archivo agrega las columnas y tablas faltantes dentro de esa misma base y conserva los registros actuales. No importes además las migraciones individuales que contiene, porque duplicarías columnas. Haz una copia de seguridad antes de importar.

La configuración local `.env` ya apunta a `u262272943_portfolio_db` y al dominio `https://muebles.xn--ludeo-rta.com`. En Hostinger, configura esos mismos `DB_NAME` y `APP_URL` en el `.env` publicado; confirma `DB_HOST`, `DB_USER` y `DB_PASS` en hPanel.
