# Lúdeno — Catálogo digital de muebles

Sistema web creado con PHP, MySQL, HTML, CSS y JavaScript para publicar catálogos de muebles personalizados. Está pensado para mostrar diseños de cocinas, salas, dormitorios, despensas y muebles para TV.

El sistema tiene dos tipos de acceso:

1. **Administrador:** una persona autorizada entra al panel privado y administra todo el catálogo.
2. **Visitantes o usuarios públicos:** solamente pueden visualizar el catálogo y los detalles de cada propuesta.

No existe un registro público de usuarios. Por eso los visitantes no pueden crear cuentas, ingresar al panel ni modificar información.

## 1. ¿Cómo funciona el sistema?

La portada pública (`index.php`) consulta los proyectos guardados en MySQL y los muestra como tarjetas de catálogo. Cada tarjeta puede abrir una página de detalle (`detail.php`) con:

- Nombre del proyecto.
- Ambiente, por ejemplo cocina o sala.
- Imagen del estado actual.
- Imagen de la propuesta 01.
- Imagen de la propuesta 02.
- Descripción.
- Materiales o tecnologías.
- Precio estimado en bolivianos.

El administrador utiliza el panel ubicado en la carpeta `admin/`. Desde allí puede crear, consultar, editar y eliminar propuestas.

## 2. Roles y permisos

## Enlace que puede ver el cliente

El cliente debe recibir únicamente el enlace público del catálogo, nunca el enlace de administración.

### En XAMPP, en tu computadora

```text
http://localhost/CATALOGO%20LUDENO1/
```

Ese enlace solamente funciona en la computadora donde está instalado XAMPP. Para que otra persona lo vea desde su propio teléfono o computadora, el proyecto debe publicarse en un hosting o servidor accesible desde internet.

### En un hosting o dominio

Cuando publiques el sistema, el cliente usará una dirección similar a:

```text
https://www.tudominio.com/
```

También puedes compartir directamente una propuesta específica:

```text
https://www.tudominio.com/detail.php?id=1
```

El administrador debe compartir `https://www.tudominio.com/` o el enlace de `detail.php`, nunca:

```text
https://www.tudominio.com/admin/login.php
```

Ese último enlace es privado y solo debe utilizarlo la persona administradora.

Después de agregar una propuesta, el sistema muestra el botón **Ver catálogo público**, que abre la vista que puede consultar el cliente.

### Administrador

El administrador es la única persona que tiene acceso al panel privado. Puede:

- Ver todos los proyectos registrados.
- Crear nuevas propuestas.
- Editar títulos, descripciones y categorías.
- Cambiar el ambiente del proyecto.
- Cambiar el precio y la moneda.
- Cambiar la imagen del estado actual.
- Cambiar las imágenes de propuesta 01 y propuesta 02.
- Modificar los materiales o acabados.
- Marcar un proyecto como destacado.
- Eliminar proyectos.
- Ver el catálogo público.
- Cerrar su sesión.

### Visitantes o usuarios públicos

Los usuarios que entran a la página principal no tienen permisos administrativos. Solamente pueden:

- Ver el catálogo.
- Filtrar proyectos por categoría.
- Abrir el detalle de una propuesta.
- Ver las imágenes y precios publicados.
- Enviar una consulta mediante el formulario de contacto.

No pueden:

- Ver el panel administrativo.
- Crear proyectos.
- Editar proyectos.
- Eliminar proyectos.
- Cambiar imágenes.
- Modificar precios.
- Ver ni modificar las credenciales del administrador.

## 3. Seguridad del panel administrativo

Las páginas privadas utilizan la función `require_login()` ubicada en `includes/auth.php`.

Cuando una persona intenta abrir una página del panel, el sistema revisa si existe una sesión activa:

```php
function require_login(): void
{
    if (empty($_SESSION['user'])) {
        redirect('login.php');
    }
}
```

Si no existe una sesión válida, la persona es enviada automáticamente al login. Por esta razón un visitante público no puede entrar directamente a `admin/index.php` ni a `admin/project_form.php`.

También se utilizan:

- Sesiones PHP para recordar al administrador autenticado.
- Contraseñas almacenadas mediante hash BCrypt.
- Consultas preparadas con PDO para evitar inyección SQL.
- Tokens CSRF para proteger formularios de creación, edición y eliminación.
- Escape HTML con `htmlspecialchars()` para evitar contenido malicioso en la vista.
- Confirmación JavaScript antes de eliminar una propuesta.

## 4. Acceso inicial del administrador

Panel de administración:

```text
http://localhost/CATALOGO%20LUDENO1/admin/login.php
```

Por seguridad, la instalación no crea una cuenta con una contraseña predeterminada. Después de importar las tablas, crea el primer administrador desde una terminal en la carpeta del proyecto:

```powershell
php scripts\create_admin.php ludeno "Nombre del administrador"
```

El script solicitará la contraseña sin guardarla en el historial del comando. Usa una contraseña única de al menos 12 caracteres. Luego inicia sesión en:

```text
http://localhost/CATALOGO%20LUDENO1/admin/login.php
```

### Cambiar contraseña desde el panel

Después de iniciar sesión, abre:

```text
http://localhost/CATALOGO%20LUDENO1/admin/change_password.php
```

La nueva contraseña debe tener como mínimo 12 caracteres. El sistema solicita la contraseña actual y la guarda usando un hash seguro.

## 5. Método CRUD

CRUD significa:

- **Create — Crear:** registrar una propuesta nueva.
- **Read — Consultar:** mostrar las propuestas existentes.
- **Update — Actualizar:** modificar una propuesta.
- **Delete — Eliminar:** borrar una propuesta.

## Administrar el acceso

El archivo `admin/login.php` no contiene usuarios ni contraseñas; consulta la tabla `users`. Crea cuentas nuevas mediante el script CLI:

```powershell
php scripts\create_admin.php nombre_usuario "Nombre completo"
```

Si ya instalaste una versión anterior, la cuenta que existe en tu base no se elimina ni se modifica al actualizar estos archivos. Inicia sesión y cambia esa contraseña inmediatamente en `admin/change_password.php`. No importes de nuevo el SQL de instalación sobre la base actual.

Archivos relacionados:

- `admin/login.php`: formulario e inicio de sesión.
- `config/config.php`: conexión con MySQL y sesiones.
- `includes/auth.php`: protección de las páginas privadas.
- `scripts/create_admin.php`: creación segura de una cuenta desde CLI.
- `database/portfolio_infinityfree.sql`: tablas y datos de ejemplo, sin contraseña de administrador predeterminada.
- `admin/change_password.php`: cambio de contraseña autenticado.

### Crear

Desde el panel, el administrador selecciona **Nueva propuesta**. El formulario se encuentra en:

```text
admin/project_form.php
```

Cuando no se envía un `id`, el archivo ejecuta un `INSERT` en la tabla `projects`.

### Consultar

El archivo `admin/index.php` obtiene los proyectos con una consulta SQL y los muestra en una tabla privada. La página pública `index.php` también consulta esos registros, pero los muestra como catálogo para los visitantes.

### Actualizar

Para editar una propuesta se utiliza el parámetro `id`:

```text
admin/project_form.php?id=1
```

El archivo `admin/project_form.php` carga el proyecto cuyo identificador corresponde y, al guardar, ejecuta un `UPDATE`.

### Eliminar

La eliminación se realiza desde `admin/project_delete.php`. Solamente acepta solicitudes `POST`, comprueba el token CSRF y elimina el proyecto seleccionado.

Antes de eliminar, el panel solicita confirmación:

```javascript
confirm('¿Eliminar este proyecto?')
```

## 6. Archivo `admin/project_form.php`

Este archivo sirve para crear y editar propuestas. Es uno de los archivos principales del CRUD.

### Campos disponibles

| Campo | Uso |
|---|---|
| `title` | Nombre visible de la propuesta. |
| `slug` | Identificador único del proyecto. |
| `room` | Ambiente, como cocina, sala o dormitorio. |
| `category_id` | Categoría relacionada. |
| `short_description` | Texto corto de la tarjeta. |
| `description` | Descripción completa del diseño. |
| `image_url` | Imagen del estado actual. |
| `proposal_one_url` | Imagen de la propuesta 01. |
| `proposal_two_url` | Imagen de la propuesta 02. |
| `technologies` | Materiales, acabados o tecnologías. |
| `price` | Precio estimado. |
| `price_current` | Precio opcional del estado actual; la cotización lo deja vacío por defecto. |
| `price_proposal_one` | Precio de la Propuesta 01. |
| `price_proposal_two` | Precio de la Propuesta 02. |
| `quote_reference` | Referencia breve que aparece bajo el precio, hasta 160 caracteres. |
| `currency` | Moneda, normalmente `Bs`. |
| `featured` | Indica si aparece como destacado. |

Las imágenes se guardan como URLs. El administrador puede reemplazarlas editando el proyecto y pegando nuevas direcciones de imagen.

## 7. Base de datos MySQL

La base de datos se llama:

```text
portfolio_db
```

El archivo de instalación se encuentra en:

[database/portfolio_infinityfree.sql](database/portfolio_infinityfree.sql)

> **Importante:** este archivo elimina y vuelve a crear las tablas. Impórtalo solo al instalar en una base de datos nueva o vacía; no lo vuelvas a importar sobre una base que ya contiene proyectos o mensajes.

Tras importar las tablas en una instalación nueva, crea una cuenta administrativa desde la terminal con `php scripts\create_admin.php usuario "Nombre completo"`. No se debe volver a importar el archivo para crear usuarios: eso borraría las tablas y datos existentes.

### Tablas

#### `users`

Guarda las cuentas autorizadas para entrar al panel administrativo.

#### `categories`

Guarda las categorías del catálogo, como cocinas, salas, dormitorios y muebles especiales.

#### `projects`

Guarda toda la información de cada propuesta: título, ambiente, imágenes, descripción, precio, categoría y estado destacado.

#### `messages`

Guarda los mensajes enviados desde el formulario público de contacto.

### Actualizar una base existente para precios por propuesta

Para una base MySQL ya instalada, ejecuta una sola vez [database/migrate_quote_details_mysql.sql](database/migrate_quote_details_mysql.sql). Para PostgreSQL, utiliza `database/migrate_quote_details_postgresql.sql`. La migración copia el precio anterior a las propuestas 01 y 02 como valor inicial y deja sin precio el estado actual.

Para instalaciones PostgreSQL, ejecuta también una sola vez `database/project_images_postgresql.sql` si la cuenta de base de datos no permite que la aplicación cree la tabla de imágenes automáticamente.

## 8. Instalación en XAMPP

1. Copia el proyecto en:

   ```text
   C:\xampp\htdocs\CATALOGO LUDENO1
   ```

2. Abre XAMPP.
3. Activa **Apache**.
4. Activa **MySQL**.
5. Abre `http://localhost/phpmyadmin`.
6. Selecciona **Importar**.
7. Importa el archivo `database/portfolio_infinityfree.sql`.
8. Crea el usuario administrador desde PowerShell en la carpeta del proyecto:

   ```powershell
   php scripts\create_admin.php ludeno "Nombre del administrador"
   ```

9. Comprueba la conexión en `.env` o `config/config.php`.
10. Abre el sitio:

   ```text
   http://localhost/CATALOGO%20LUDENO1/
   ```

## 9. Configuración de MySQL

La conexión se encuentra en `config/config.php`:

```php
const DB_HOST = '127.0.0.1';
const DB_NAME = 'portfolio_db';
const DB_USER = 'root';
const DB_PASS = '';
```

En la configuración predeterminada de XAMPP, el usuario es `root` y la contraseña está vacía. Si tu instalación tiene otra contraseña, modifica únicamente `DB_PASS`.

## Logo oficial

El catálogo utiliza el logo oficial de Lúdeno ubicado en:

```text
assets/images/logo-ludeno-oficial.png
```

La imagen aparece en la cabecera pública y en el panel administrativo sin fondo blanco. Para cambiarla, reemplaza ese archivo por otra imagen PNG conservando el mismo nombre. Se recomienda utilizar un logo PNG con transparencia y buena resolución.

## Conexión con InfinityFree mediante `.env`

El proyecto ya está preparado para leer las credenciales desde un archivo `.env`. Usa como plantilla [`.env.example`](.env.example).

En el servidor, crea una copia llamada exactamente `.env` en la carpeta principal del proyecto y completa los datos que aparecen en el panel de InfinityFree:

```env
DB_HOST=sqlXXX.infinityfree.com
DB_NAME=if0_XXXXXXXX_portfolio
DB_USER=if0_XXXXXXXX
DB_PASS=TU_CONTRASENA_DE_INFINITYFREE
APP_NAME=Ludeno Portfolio
```

Los valores reales se encuentran en InfinityFree en **Control Panel → MySQL Databases**. No uses `127.0.0.1` ni `localhost` para la base de datos de InfinityFree, salvo que el panel indique expresamente ese host.

El archivo `.env` está protegido por `.htaccess` y no debe compartirse ni subirse a un repositorio público.

### Importar la base de datos en InfinityFree

1. Crea la base de datos MySQL desde el panel de InfinityFree.
2. Abre phpMyAdmin usando el botón del panel de InfinityFree.
3. Selecciona la base de datos que acabas de crear.
4. Importa `database/portfolio_infinityfree.sql`.
5. Si InfinityFree rechaza `CREATE DATABASE` o `USE portfolio_db`, elimina esas dos instrucciones del archivo antes de importar, porque en hosting compartido la base ya fue creada con un nombre prefijado como `if0_XXXXXXXX_portfolio`.
6. Sube el proyecto y el archivo `.env` a `htdocs`.

### Errores comunes en InfinityFree

- **Access denied:** revisa las cinco variables del `.env`.
- **Unknown database:** utiliza el nombre completo que empieza por `if0_`.
- **Connection refused:** no uses `localhost`; utiliza el MySQL Hostname del panel.
- **El `.env` se muestra en el navegador:** revisa que `.htaccess` esté en la carpeta principal.

## Preparar la base de datos en Hostinger

Para importar la base de datos actual y configurar `.env` en Hostinger, sigue [database/HOSTINGER.md](database/HOSTINGER.md). El respaldo privado `database/portfolio_hostinger.sql` se genera desde la base MySQL local y está excluido de Git.

## 10. Estructura de carpetas

```text
CATALOGO LUDENO1/
├── admin/
│   ├── index.php              Panel privado del administrador
│   ├── login.php              Inicio de sesión
│   ├── logout.php             Cierre de sesión
│   ├── project_delete.php     Eliminación de proyectos
│   └── project_form.php       Crear y editar proyectos
├── assets/
│   ├── css/style.css          Diseño visual
│   └── js/app.js              Filtros del catálogo
├── config/
│   └── config.php             Conexión, sesiones y funciones comunes
├── database/
│   └── portfolio_infinityfree.sql  Base de datos y datos iniciales
├── includes/
│   ├── auth.php               Protección de rutas privadas
│   ├── footer.php             Pie de página
│   └── header.php             Cabecera común
├── contacto.php               Guarda mensajes de contacto
├── detail.php                 Detalle de una propuesta
├── index.php                  Catálogo público
└── README.md                  Manual del sistema
```

## 11. Flujo de uso

```text
Visitante abre index.php
        │
        ├── Ve el catálogo
        ├── Filtra por categoría
        ├── Abre detail.php
        └── Envía una consulta

Administrador abre admin/login.php
        │
        ├── Inicia sesión
        ├── Ve todos los proyectos
        ├── Crea una propuesta
        ├── Edita imágenes y precios
        ├── Elimina una propuesta
        └── Cierra sesión
```

## 12. Importante

El archivo SQL elimina y vuelve a crear las tablas cuando se importa. Esto es útil para una instalación limpia, pero puede borrar datos existentes. Antes de volver a importarlo en un sistema con información real, realiza una copia de seguridad de la base de datos.

## 13. Estado actual del proyecto y dónde está cada parte

Esta sección describe la versión actual del sistema y complementa las partes iniciales de este README, que se escribieron antes de agregar las cotizaciones nuevas.

### Una sola base general

La aplicación usa una sola conexión, configurada en `.env` y leída por `config/config.php`. En XAMPP, el nombre predeterminado es `portfolio_db`; en Hostinger, `DB_NAME` debe contener el nombre de la única base que se usará para todo el sitio. No se crea una base distinta para cada módulo.

Las tablas principales dentro de esa base son:

| Tabla | Qué guarda |
| --- | --- |
| `users` | Usuarios autorizados del administrador. |
| `categories` | Categorías del catálogo, su orden y posición por fila y columna. |
| `projects` | Servicios o proyectos, cliente, descripción, precios y orden de publicación. |
| `project_proposals` | Imágenes y precios de cada propuesta de un proyecto. |
| `project_images` | Bytes de las imágenes que se suben desde el administrador. |
| `messages` | Consultas enviadas desde el formulario público. |
| `mixed_quotes` | Datos del cliente y total de una cotización mixta. |
| `mixed_quote_items` | Productos, categorías, cantidades y precios de cada cotización mixta. |
| `mixed_quote_media` | Imágenes y propuestas adjuntas a una cotización mixta. |
| `site_settings` | Logo, gama de colores, dirección, condiciones y enlaces sociales del negocio. |

Los archivos `database/migrate_*_mysql.sql` actualizan tablas dentro de esa misma base MySQL. Los archivos terminados en `_postgresql.sql` son equivalentes para PostgreSQL; se usa la familia que corresponda al motor configurado. `portfolio_infinityfree.sql` es un esquema inicial para instalar en una base vacía: contiene `DROP TABLE`, así que no se debe importar sobre una base con información que se quiera conservar. `portfolio_hostinger.sql` es un respaldo SQL, no una segunda base activa.

### Carpetas y archivos importantes

| Ruta | Para qué sirve |
| --- | --- |
| `admin/` | Panel privado, formularios, cotizaciones, ajustes, acceso y eliminación. |
| `admin/module.php` | Muestra los módulos administrativos y los listados de cotizaciones. |
| `admin/catalog_quote_form.php` | Crea y edita cotizaciones de catálogo de Cocinas o Salas. |
| `admin/mixed_quote_form.php` | Combina varios productos de distintas categorías en una cotización mixta. |
| `admin/service_settings.php` | Configura logo, colores, redes, categorías y orden de categorías y servicios. |
| `config/config.php` | Lee `.env`, abre la conexión PDO y define funciones comunes. |
| `includes/` | Cabecera, pie de página, permisos y lectura de ajustes globales. |
| `includes/site_settings.php` | Define las gamas disponibles y lee los ajustes de `site_settings`. |
| `assets/css/` | Estilos del catálogo, panel y diseño adaptable. |
| `assets/js/` | Filtros, carruseles y comportamiento interactivo de formularios. |
| `assets/images/` | Logo inicial y recursos visuales del sitio. |
| `image.php` | Devuelve al navegador una imagen guardada en `project_images`. |
| `database/` | Esquemas iniciales, respaldos, migraciones y guía para Hostinger. |

### Panel de servicios

El administrador comparte el estilo de tarjetas rectangulares con borde azul y fondo degradado en sus paneles, formularios, tablas y controles. En **Actualizar servicios y categorías** puedes agregar o eliminar categorías. En **Editar servicios y su orden** puedes agregar muebles dentro de una categoría, editar o eliminar sus muebles y arrastrarlos desde los seis puntos para ordenarlos. También puedes cambiar el logo y la gama global, guardar dirección, condiciones y enlaces de WhatsApp, Facebook, TikTok, Instagram, YouTube y página web. Las categorías aparecen en el catálogo y en los selectores de cotización mixta.

Las cotizaciones de catálogo y mixtas guardan el nombre y celular del cliente. Una cotización de catálogo empieza con una propuesta y permite agregar hasta 12 desde el botón **Agregar más propuestas**. En una cotización mixta, cada servicio tiene su categoría, nombre, descripción breve, referencia, foto principal y propuestas con imagen y precio. El total de referencia suma el precio de la Propuesta 01 de cada servicio; la cantidad ya no se solicita. Para bases existentes, aplica `database/migrate_mixed_quote_service_proposals_mysql.sql` (o la variante PostgreSQL) una vez en la base general. La sección **Cotizaciones realizadas** reúne ambos tipos de registro.

Para desplegar esta versión en una base existente de Hostinger, conserva la misma base configurada en `.env` y sigue, una sola vez, las migraciones enumeradas en `database/HOSTINGER.md`. No vuelvas a importar un esquema inicial para actualizar una instalación existente.
