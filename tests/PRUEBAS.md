# Pruebas integrales de EcoReport PA

Usar una base local de pruebas con una cuenta ciudadana A, una ciudadana B y una administradora. No usar datos o fotos personales reales. No reiniciar la base de datos existente. No registrar contraseñas en el repositorio.

Ejecutar desde la raíz: `C:\xampp\php\php.exe tests\verificar.php`. Registrar el resultado de cada caso (Aprobado, Fallido, No ejecutado). El documento es un plan de pruebas, no una certificación de que ya pasaron.

| ID | Prueba | Resultado esperado |
|---|---|---|
| P01 | Abrir mapa, Acerca de, Legal, Equipo sin sesión | Todas cargan y los enlaces funcionan. |
| P02 | Registrar A y repetir el correo | Se crea una cuenta de rol usuario, se abre Mis reportes y se rechaza el duplicado. |
| P03 | Iniciar sesión con contraseña errónea y correcta | Se rechaza la incorrecta; la correcta abre Mis reportes. |
| P04 | Abrir perfil sin sesión | Redirige al inicio de sesión. |
| P05 | Cambiar nombre y correo de A con contraseña actual | Se guardan y el nuevo correo permite iniciar sesión. |
| P06 | Cambiar correo a uno de B o con contraseña incorrecta | No se modifican datos. |
| P07 | Cambiar contraseña con confirmación incorrecta y correcta | Rechaza la incorrecta; la nueva funciona y la anterior no. |
| P08 | Enviar un reporte con foto de prueba | Se crea pendiente; aparece en Mis reportes de A, no en el mapa público. |
| P09 | Iniciar sesión como B y consultar Mis reportes | Solo aparecen sus propios registros. |
| P10 | Acceder a foto.php?id=ID de un reporte pendiente desde B y sin sesión | HTTP 404; A y admin pueden consultar la imagen. |
| P11 | Abrir URL directa frontend/storage/reportes/archivo.jpg | Apache deniega el acceso (403); si no, revisar AllowOverride. |
| P12 | Enviar archivo inválido, mayor de 5 MB o sin descripción | No se crea reporte. |
| P13 | Iniciar sesión como admin | Redirige al panel; no muestra Acerca de, Legal ni Equipo. |
| P14 | Abrir admin/index.php y admin/usuarios.php desde A | HTTP 403. |
| P15 | Aprobar un reporte pendiente | Se muestra como aprobado en el historial de admin y en Mis reportes; aparece en el mapa y su foto es pública por foto.php. |
| P16 | Rechazar otro reporte pendiente con motivo | No aparece en el mapa; su estado es Rechazado, el motivo aparece en Mis reportes y la foto permanece restringida. |
| P17 | Repetir moderación sobre reporte revisado o alterar token CSRF | No se altera su estado. |
| P18 | Aplicar filtros del mapa por categoría, fecha inclusiva, sin coincidencias y limpiar | Los marcadores y contador coinciden; rango invertido muestra aviso. |
| P19 | Buscar reportes administrativos por texto, estado, categoría y fechas | Resultados coherentes; estadísticas se actualizan. |
| P20 | Buscar y filtrar usuarios por rol | Nombre, correo, registro, rol y conteo correctos; no aparecen hashes. |
| P21 | Ver un reporte aprobado desde Mis reportes y una ubicación desde admin | El mapa centra el punto solicitado. |
| P22 | Revisar a 375 px de ancho y con navegación de teclado | No hay desbordamiento que impida operar; foco y controles visibles. |
| P23 | Cerrar sesión y acceder a Mis reportes o administración | Se solicita autenticación. |
| P24 | Revisar Git con git status después de subir una foto nueva | La nueva imagen y config/database.php local no se añaden al repositorio. |
| P25 | Abrir el menú Mi perfil en Mapa, Acerca de, Legal, Equipo, Perfil y Mis reportes | Las opciones personales están en el desplegable; los cuatro enlaces públicos permanecen visibles y en el mismo orden. |
| P26 | Abrir y cerrar Mi perfil con clic, teclado, Escape y clic fuera, en escritorio y celular | El menú se abre, mantiene el foco accesible, no queda recortado y permite navegar o cerrar sesión. |
| P27 | Rechazar o retirar sin motivo | El servidor rechaza la acción. |
| P28 | Retirar reporte aprobado con motivo | Vuelve a Pendiente, desaparece del mapa y su foto deja de ser pública; el propietario ve el motivo. |
| P29 | Reaprobar un reporte retirado | Regresa al mapa y conserva sus decisiones anteriores en moderacion_reportes. |
| P30 | Cancelar confirmación de moderación | No se envía el formulario. |
| P31 | Exportar CSV filtrado con texto que comienza por = | Solo resultados filtrados, sin correos; texto protegido contra fórmulas. |
| P32 | Revisar estadísticas mensuales | Coinciden con MySQL; meses sin datos muestran cero. |
| P33 | Seleccionar puntos dentro y fuera del contorno, incluido POST directo | Se rechazan puntos externos también en el servidor. |

| P34 | Suspender cuenta ciudadana con motivo | Pierde acceso autenticado y no puede reportar. |
| P35 | Reactivar cuenta ciudadana | Permite iniciar sesión de nuevo; no restaura sesiones previas. |
| P36 | Intentar suspender o recuperar una cuenta administradora | La acción se rechaza en servidor. |
| P37 | Generar código tras verificar identidad y restablecer contraseña | Código de un solo uso, caduca a los 15 minutos. |
| P38 | Probar código incorrecto, vencido y reutilizado | No modifica la contraseña. |
| P39 | Realizar más de cinco intentos de acceso por cuenta y dirección | Se bloquean temporalmente los intentos. |
| P40 | Abrir fotos pendientes y rechazadas por URL directa y por ID | Apache bloquea URL directa; el endpoint restringe propietarios y admin. |
| P41 | Revisar el pie de página y preguntas frecuentes | No quedan enlaces sociales vacíos. |

## Automatización

- `php tests/verificar.php`: sintaxis y pruebas unitarias de geometría, moderación, CSV, permisos y sesiones.
- `php tests/integracion.php`: requiere Apache, MySQL, PHP cURL, config/database.php y database/mejoras.sql. Crea tres cuentas y un reporte sintéticos de nombres aleatorios, comprueba HTTP, fotos, moderación y seguridad, y elimina únicamente sus datos al finalizar. Ejecutar en una instalación local de pruebas, con respaldo previo. No prueba automáticamente todos los casos manuales ni sustituye la revisión visual.

## Límites conocidos
La resolución de incidentes está fuera de alcance. El contorno geográfico es una referencia terrestre de Thematic Mapping vía mledoze/countries; no es cartografía oficial ni marítima. Las fotografías que ya estaban versionadas requieren revisión separada antes de una publicación pública. La política de privacidad requiere definir responsable y canal institucional antes de publicar.

## Configuración mediante .env

| ID | Prueba | Resultado esperado |
|---|---|---|
| P42 | Clonar el proyecto e iniciar sesión con MySQL activo | Se utiliza el .env compartido sin copiar plantillas. |
| P43 | Solicitar .env y .env.local por HTTP | Apache devuelve 403 o 404, nunca el contenido. |
| P44 | Verificar Git con .env.local presente | El archivo privado está ignorado; solo se comparte el .env con valores locales sin secretos. |
| P45 | Ejecutar tests/entorno.php | Las pruebas sintéticas del lector y de precedencia son satisfactorias. |
