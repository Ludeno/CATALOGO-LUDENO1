# Lúdeno · Catálogo y cotizaciones

Aplicación web para presentar muebles a medida, crear cotizaciones para clientes y administrar el catálogo de Lúdeno. Está construida con PHP, MySQL, HTML, CSS y JavaScript, sin dependencias de Composer.

## Qué permite hacer

- Publicar muebles organizados por categorías y ver sus propuestas de diseño.
- Crear cotizaciones de catálogo para un cliente, con varias imágenes y precios.
- Crear cotizaciones mixtas con muebles de distintas categorías y compartirlas mediante un enlace público.
- Consultar y eliminar cotizaciones realizadas.
- Administrar categorías, muebles y su orden, además del logo, colores y datos de contacto.
- Mostrar imágenes guardadas como archivos en `assets/uploads/` o dentro de la base MySQL.

## Estructura del proyecto

Las páginas públicas permanecen en la raíz porque XAMPP y el hosting las sirven directamente desde allí. Los módulos y recursos compartidos están separados por función.

```text
CATALOGO LUDENO1/
├── admin/                    Panel, formularios y cotizaciones
│   └── partials/             Componentes del panel
├── assets/
│   ├── css/                  Estilos del sitio y del administrador
│   ├── images/               Logos y recursos gráficos
│   ├── js/                   Interacciones del catálogo y formularios
│   └── uploads/              Imágenes subidas; conservar al actualizar
├── config/                   Conexión, sesiones y funciones comunes
├── database/
│   ├── updates/
│   │   └── mysql/             Actualizaciones para MySQL y Hostinger
│   └── backups/               Respaldos locales privados, excluidos de Git
├── docs/
│   ├── ARQUITECTURA.md       Capas y reglas para mantener el proyecto ordenado
│   └── hosting/HOSTINGER.md  Guía de publicación en Hostinger
├── includes/                 Cabecera, pie, autenticación y ajustes globales
├── scripts/                  Herramientas administrativas de consola
├── index.php                 Inicio y catálogo público
├── detail.php                Detalle de una propuesta
├── categoria.php             Propuestas de una categoría
├── image.php                 Entrega imágenes guardadas en la base
├── media.php                 Entrega medios públicos de cotizaciones
├── contacto.php              Formulario público de contacto
├── .env.example              Plantilla de configuración sin credenciales
└── README.md                 Esta guía
```

El mapa de capas, el flujo de solicitudes y las reglas para mantener esta organización están en [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md).

### Archivos principales

| Archivo | Función |
| --- | --- |
| `admin/module.php` | Entrada a los módulos y listados del administrador. |
| `admin/catalog_quote_form.php` | Crear o editar una cotización de catálogo. |
| `admin/mixed_quote_form.php` | Crear o editar una cotización con varios muebles. |
| `admin/mixed_quote_view.php` | Vista pública que recibe el cliente para una cotización mixta. |
| `admin/service_settings.php` | Categorías, orden, logo, colores y datos del negocio. |
| `config/config.php` | Lee `.env`, abre la conexión PDO y configura sesiones. |
| `includes/auth.php` | Controla el acceso a las páginas privadas. |
| `includes/site_settings.php` | Ajustes visuales y datos globales de Lúdeno. |
| `scripts/create_admin.php` | Crear una cuenta administradora desde la consola. |

## Ejecutar en XAMPP

1. Coloca la carpeta en `C:\xampp\htdocs\CATALOGO LUDENO1`.
2. Inicia Apache y MySQL desde el panel de XAMPP.
3. Crea o selecciona la base MySQL que usará la aplicación.
4. Copia `.env.example` como `.env` y completa `DB_NAME`, `DB_USER` y `DB_PASS` según tu configuración local.
5. Usa la base general existente. Este repositorio no incluye un SQL de instalación inicial para una base vacía; conserva e importa un respaldo vigente de tu propia base para restaurar el sistema.
6. Abre el sitio en `http://localhost/CATALOGO%20LUDENO1/`.
7. Crea la cuenta administradora desde PowerShell, en la carpeta del proyecto:

   ```powershell
   php scripts\create_admin.php ludeno "Nombre de la administradora"
   ```

   El script solicita la contraseña de forma interactiva.

Para actualizar una base existente, conserva sus datos y sigue las indicaciones de [la guía de Hostinger](docs/hosting/HOSTINGER.md). No importes un respaldo sobre una base con datos que quieras conservar.

## Base de datos

El sistema utiliza **una sola base general** configurada mediante `DB_NAME` en `.env`. Los módulos son tablas dentro de esa conexión; no necesitan bases separadas.

| Tablas | Contenido |
| --- | --- |
| `users` | Cuentas del administrador. |
| `categories` | Categorías y posición en el catálogo. |
| `projects`, `project_proposals` | Muebles, imágenes, descripciones y propuestas con precios. |
| `project_images` | Imágenes guardadas en la base de datos. |
| `mixed_quotes`, `mixed_quote_items`, `mixed_quote_item_proposals`, `mixed_quote_media` | Clientes y contenido de cotizaciones mixtas. |
| `messages` | Mensajes del formulario de contacto. |
| `site_settings` | Logo, paleta de colores, redes sociales y datos del negocio. |

Los archivos de base están agrupados por tarea:

- `database/updates/mysql/`: actualización consolidada para MySQL y Hostinger.
- `database/backups/`: espacio para respaldos privados. No subirlos al repositorio ni publicarlos.

## Configuración y datos privados

- `.env` contiene las credenciales locales; `.env.example` es solo una plantilla.
- No compartas ni publiques `.env`, contraseñas, respaldos SQL con datos reales o mensajes de clientes.
- `assets/uploads/` contiene imágenes existentes como archivos. Haz una copia y consérvala al desplegar una actualización.
- En Hostinger configura su host MySQL, usuario, contraseña, nombre de base y URL en `.env`. La guía está en `docs/hosting/HOSTINGER.md`.
- En este entorno local, el tiempo de sesión está configurado temporalmente en **10 minutos para probar el vencimiento**. Ajusta `$sessionLifetime` en `config/config.php` al terminar la prueba.

## Publicación

Sube los archivos de la aplicación conservando las rutas de carpetas. Incluye `admin/`, `assets/`, `config/`, `includes/` y los PHP de la raíz; conserva `assets/uploads/` y el `.htaccess`. En el hosting, coloca `.env` en la raíz junto a `index.php`. La base de datos debe importarse o actualizarse por separado desde phpMyAdmin siguiendo la guía de despliegue.
