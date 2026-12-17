# Publicar o actualizar en Hostinger

El sitio completo utiliza **una sola base MySQL**. Los muebles, las cuentas, los mensajes, las imágenes y las cotizaciones son tablas de esa misma base.

## Configurar la conexión

En hPanel, abre la información de MySQL y anota el host, el nombre de la base y el usuario. En `public_html`, crea `.env` junto a `index.php`:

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

Usa los valores exactos que aparecen en hPanel. No subas `.env` a Git ni lo compartas.

## Actualizar una instalación existente

1. Haz un respaldo de la base desde phpMyAdmin.
2. Selecciona la misma base que aparece en `DB_NAME`.
3. Importa una sola vez `database/updates/mysql/hostinger_upgrade_existing_db_mysql.sql`.
4. Sube los archivos de la aplicación conservando sus carpetas. No reemplaces `.env` ni borres `assets/uploads/`.

No importes el esquema inicial sobre una base con información real ni ejecutes de nuevo una actualización que ya se aplicó.

## Restaurar una instalación en una base nueva

El proyecto ya no incluye un esquema SQL público de instalación limpia. Si necesitas restaurar el sistema, utiliza el respaldo privado vigente `database/backups/portfolio_hostinger.sql`, si está disponible, y luego aplica la actualización MySQL indicada arriba. Ese respaldo puede contener datos de clientes: guárdalo fuera de `public_html` y no lo compartas.

Si no tienes un respaldo completo y vigente, no uses el archivo de actualización sobre una base vacía; solicita o prepara una copia completa de la base antes de continuar. Después crea el usuario administrador desde una terminal con acceso PHP:

```sh
php scripts/create_admin.php ludeno "Nombre de la administradora"
```

Si el hosting no permite ejecutar scripts PHP desde consola, crea la cuenta con el método administrativo disponible para esa instalación.

## Imágenes y respaldos

- Conserva `assets/uploads/` al actualizar; puede contener imágenes antiguas a las que la base hace referencia.
- Las nuevas imágenes pueden guardarse en `project_images`; incluye esa tabla en tus respaldos.
- Los respaldos SQL que contienen datos reales deben guardarse fuera de `public_html` y no subirse al repositorio. El espacio local para ellos es `database/backups/`.

