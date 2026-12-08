# LÚDENO — XAMPP y Render

## 1. Copiar sin perder datos
Haz una copia de tu carpeta y exporta portfolio_db desde phpMyAdmin. Extrae este ZIP sobre tu proyecto, conservando .git y tu .env local. Si no tienes .env, copia .env.example a .env. El ejemplo usa MySQL de XAMPP. No vuelvas a importar portfolio.sql sobre tu base existente: contiene DROP TABLE.

## 2. GitHub
En PowerShell, dentro del proyecto:
```
git rm --cached --ignore-unmatch .env
git add .
git status
git commit -m "Preparar Ludeno para Render"
git push origin main
```
Verifica que no se incluyan copias de bases de datos con datos privados ni contraseñas. Si .env estuvo publicado, cambia las contraseñas: quitar el archivo no borra el historial. Usa un repositorio privado si contiene material de clientes.

## 3. Render Web Service
Docker, main, Ohio (misma región que la base), Root Directory vacío, Dockerfile Path ./Dockerfile, Compute Free $0. Comprueba también el precio de PostgreSQL por separado. Configura Environment Variables:
```
DB_DRIVER=pgsql
DB_HOST=HOSTNAME_INTERNO_DE_RENDER
DB_PORT=5432
DB_NAME=portfolio_db_hlav
DB_USER=ludeno_admin
DB_PASS=CONTRASENA_NUEVA_DE_RENDER
DB_SSLMODE=require
APP_NAME=Ludeno
ADMIN_USER=ludeno
ADMIN_PASSWORD=UNA_CONTRASENA_NUEVA_DE_AL_MENOS_12_CARACTERES
```
Copia los datos exactos desde el panel de la base. Si el hostname interno no admite TLS, revisa la configuración de conexión de Render antes de cambiar DB_SSLMODE. No publiques estos valores. El contenedor crea tablas y la cuenta inicial automáticamente al arrancar. No carga proyectos de demostración ni la contraseña 123. La cuenta inicial no se sobrescribe en reinicios posteriores.

## 4. Migrar los registros reales de XAMPP
El ZIP original no contiene los registros actuales de MySQL, solo SQL de ejemplo e imágenes. Inicia MySQL local. Comprueba `php -m`: necesitas pdo_mysql y pdo_pgsql; habilita extension=pdo_pgsql en el php.ini activo (php --ini) si falta. Mantén .env local con DB_DRIVER=mysql. En PowerShell:
```
$env:TARGET_DATABASE_URL = Read-Host 'Pega External Database URL de Render'
php scripts/migrate.php --import
Remove-Item Env:TARGET_DATABASE_URL
```
Este comando usa la conexión externa de Render, no la interna. Importa categorías, proyectos, mensajes e imágenes locales referenciadas; conserva la cuenta de administración nueva de Render (no migra usuarios). Requiere destino sin proyectos, mensajes ni imágenes. No ejecutar sobre una base con datos; si falla, revierte la transacción. Si las tablas tienen una estructura distinta al esquema base, puede requerir ajustes. Verifica que las imágenes estén en assets/uploads antes de ejecutar. Haz la importación antes de agregar proyectos en Render; no publiques datos privados sin autorización.

## 5. Verificar
Abre la URL del servicio y /admin/login.php. Entra con ADMIN_USER y ADMIN_PASSWORD. Comprueba listado, detalles, edición, carga de imagen y contacto. Las nuevas imágenes de Render se guardan en PostgreSQL, no en disco temporal. Se mantienen mientras exista la base; consumen su cuota y las imágenes antiguas reemplazadas no se eliminan automáticamente. Los archivos existentes de assets se incluyen en Docker.

La base gratuita de Render puede caducar; no es almacenamiento permanente. Conserva respaldos. No se ha ejecutado un despliegue real ni probado una conexión a tus servidores desde este entorno.
