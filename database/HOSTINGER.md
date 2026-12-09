# Preparar la base de datos en Hostinger

## 1. Crear la base de datos

En hPanel, abre **Bases de datos → Administración** y crea una base de datos MySQL con su usuario y contraseña. Copia el nombre de la base, el usuario y el **host MySQL** que muestra Hostinger. Usa esos datos exactos; no asumas que el host es `localhost`.

## 2. Importar los datos actuales

Abre phpMyAdmin desde hPanel, selecciona la base nueva y entra en **Importar**. Elige `portfolio_hostinger.sql` y ejecuta la importación. Este respaldo incluye las tablas y los registros actuales del catálogo. Importa únicamente en una base nueva y vacía.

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
```

No subas este `.env` a Git. El archivo `.htaccess` del proyecto bloquea su lectura desde el navegador.

## 4. Subir las imágenes y archivos

Sube el proyecto a `public_html`, incluyendo `assets/uploads/`, `assets/images/`, `categoria.php`, `detail.php`, `admin/`, `config/` e `includes/`. Las imágenes de `assets/uploads/` deben conservar sus nombres porque los registros de la base hacen referencia a esas rutas.

Al terminar, abre el dominio con HTTPS, comprueba el catálogo y entra al panel administrativo. Si aparece un error de conexión, compara `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS` con los datos de hPanel.
