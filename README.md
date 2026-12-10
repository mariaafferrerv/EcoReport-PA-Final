# EcoReport PA

Proyecto académico de Ingeniería de Software, FISC, UTP.

## Instalación o actualización
1. XAMPP: Apache, MySQL/MariaDB y PHP 8.1 o superior; extensiones pdo_mysql, mbstring, fileinfo y session.
2. Clona el proyecto en C:\xampp\htdocs\EcoReport.
3. **Instalación nueva:** importa `database/instalacion.sql` desde phpMyAdmin.
4. **Instalación existente:** respalda la base e importa únicamente `database/mejoras.sql`. Es no destructivo y puede repetirse.
5. Si falta `config/database.php`, copia el archivo de ejemplo con `Copy-Item .\config\database.example.php .\config\database.php`. No reemplaces la configuración de una instalación existente. No publiques credenciales reales. El ejemplo equivale al siguiente código.

```php
<?php
$host = getenv('ECOREPORT_DB_HOST') ?: 'localhost';
$dbname = getenv('ECOREPORT_DB_NAME') ?: 'ecoreport';
$username = getenv('ECOREPORT_DB_USER') ?: 'root';
$password = getenv('ECOREPORT_DB_PASSWORD');
$password = $password === false ? '' : $password;
$conexion = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4",$username,$password,[
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);
```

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

Conservar el nuevo repositorio privado, por las identificaciones académicas de Equipo. Copiar únicamente archivos de la versión final, sin .git, credenciales, exportaciones de la base ni fotos subidas. EcoReport se originó en el proyecto colaborativo de raulmedinaep y las mejoras de mariaafferrerv, con las contribuciones del equipo indicado en la aplicación. La base se instala con database/instalacion.sql; el config se crea a partir de config/database.example.php. La URL usa el nombre real de la carpeta dentro de htdocs.

Con Node.js, ejecutar `node tests/frontend.cjs` para verificar los componentes JavaScript con datos y DOM simulados. Los resultados registrados y los límites de las pruebas están en `tests/RESULTADOS.md`.
