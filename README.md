# EcoReport PA

Proyecto académico de Ingeniería de Software, FISC, UTP.

## Instalación o actualización
1. XAMPP: Apache, MySQL/MariaDB y PHP 8.1 o superior; extensiones pdo_mysql, mbstring, fileinfo y session.
2. Clona el proyecto en C:\xampp\htdocs\EcoReport.
3. **Instalación nueva:** importa `database/instalacion.sql` desde phpMyAdmin.
4. **Instalación existente:** respalda la base e importa únicamente `database/mejoras.sql`. Es no destructivo y puede repetirse.
5. El repositorio incluye el archivo .env funcional, con los valores compartidos de XAMPP local. No es necesario copiar ningún archivo de ejemplo:

~~~dotenv
ECOREPORT_DB_HOST=localhost
ECOREPORT_DB_PORT=3306
ECOREPORT_DB_NAME=ecoreport
ECOREPORT_DB_USER=root
ECOREPORT_DB_PASSWORD=
~~~

Si tu instalación utiliza otros valores, crea un archivo .env.local junto a .env e incluye solo las variables que necesites cambiar. .env.local está excluido por .gitignore. Nunca escribas contraseñas reales ni datos privados en el .env versionado. El orden de prioridad es: variables de entorno del servidor, .env.local, .env compartido y valores predeterminados de XAMPP. El lector PHP admite comentarios, valores vacíos y valores entre comillas simples o dobles (sin expansión ni secuencias de escape).

Si ya tenías un .env privado de una versión anterior, antes de actualizar guarda su contenido en .env.local. No reemplaces un .env.local existente sin conservar sus ajustes. En ausencia de ambos archivos dotenv y de variables del servidor, se respeta config/database.php local si existe. Las instalaciones nuevas no necesitan crear database.php.

Apache debe respetar los archivos .htaccess de la raíz y config/ para impedir descargar .env, .env.local y acceder directamente a la configuración. Comprueba que http://localhost/EcoReport-PA-Final/.env devuelva 403 (o 404 si el servidor oculta el archivo). Si se sirve con 200, corrige Apache antes de usar datos sensibles.

6. Permite escritura en `frontend/storage/reportes` y comprueba que Apache aplique su .htaccess. Las fotos se sirven mediante `frontend/pages/reports/foto.php`, no por URL directa.

## Acceso
- Mapa: http://localhost/EcoReport/frontend/pages/index.php
- Registro e inicio de sesión: http://localhost/EcoReport/frontend/pages/login/login.php
- Administración: http://localhost/EcoReport/frontend/pages/admin/index.php

Registra una cuenta independiente y asigna el rol administrador mediante phpMyAdmin, usando el correo de esa cuenta:
```sql
UPDATE usuarios SET rol='admin' WHERE correo='admin@ejemplo.test';
```
Cierra sesión y vuelve a entrar. Los ciudadanos acceden a Mis reportes y los administradores a su panel.

## Funcionalidades
- Perfil y reportes privados, filtros por validación, mapa de reportes aprobados con filtros de fechas y categorías.
- Moderación: aprobar, rechazar con motivo, retirar publicaciones para nueva revisión; historial de decisiones en moderacion_reportes.
- Estadísticas por estado, categoría y últimos seis meses. Exportación CSV filtrada sin correos.
- Directorio administrativo, información institucional, ODS y preguntas frecuentes.
- Contorno terrestre aproximado: fuente y licencia en frontend/data/FUENTE.md.

## Alcance
Aprobar permite publicar, no significa resolver el incidente. El seguimiento de atención y la comunicación con autoridades son mejoras futuras.

## Pruebas
Ejecuta desde PowerShell, dentro del proyecto:
```powershell
& "C:\xampp\php\php.exe" .\tests\verificar.php
```
Sigue tests/PRUEBAS.md. Las pruebas funcionales necesitan tu Apache y MySQL activos.

## Seguridad de cuentas

Los administradores pueden suspender o reactivar exclusivamente cuentas ciudadanas. Las sesiones de una cuenta suspendida o con contraseña recuperada dejan de ser válidas. El acceso limita intentos por dirección y correo durante 15 minutos. Para recuperar una contraseña en el entorno local, el administrador verifica la identidad del titular, genera un código de un solo uso desde Usuarios y lo entrega de forma privada. El código caduca a los 15 minutos; no hay envío por correo electrónico. No se permite recuperar cuentas administrativas por ese mecanismo.

### Pruebas HTTP de integración local

Con Apache y MySQL activos, PHP cURL habilitado, respaldo de la base y `database/mejoras.sql` aplicado, ejecuta:

```powershell
& "C:\xampp\php\php.exe" .\tests\integracion.php
```

El script crea registros sintéticos, comprueba el acceso a fotos, la autorización, la moderación y la recuperación de cuentas, y elimina únicamente sus propios registros. Los casos restantes del plan se prueban manualmente. La revisión de fotografías previamente versionadas en GitHub y la aprobación de privacidad institucional siguen pendientes para un despliegue público.

## Entrega independiente

Conservar el nuevo repositorio privado, por las identificaciones académicas de Equipo. Copiar únicamente archivos de la versión final, sin .git, credenciales, exportaciones de la base ni fotos subidas. EcoReport se originó en el proyecto colaborativo de raulmedinaep y las mejoras de mariaafferrerv, con las contribuciones del equipo indicado en la aplicación. La base se instala con database/instalacion.sql; el .env compartido contiene exclusivamente los valores predeterminados de XAMPP; los ajustes privados se guardan en .env.local. La URL usa el nombre real de la carpeta dentro de htdocs.

Con Node.js, ejecutar `node tests/frontend.cjs` para verificar los componentes JavaScript con datos y DOM simulados. Los resultados registrados y los límites de las pruebas están en `tests/RESULTADOS.md`.

## Pruebas de configuración

Ejecutar `php tests/entorno.php` para revisar el lector .env con valores sintéticos, precedencia, contraseñas vacías y validación de datos. El verificador general incluye estas pruebas. Comprobar por HTTP que .env y .env.local no son accesibles, y luego iniciar sesión en la aplicación. Las pruebas de PHP no sustituyen la comprobación de Apache/MySQL.
