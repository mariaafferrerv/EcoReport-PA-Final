<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../shared/geo.php';

function volverCon(string $tipo, string $mensaje): never
{
    $_SESSION['flash_reporte'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    header('Location: ../index.php#mapa-container');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
if (!isset($_SESSION['user_id'])) {
    volverCon('error', 'Inicia sesión para enviar un reporte.');
}
if (($_SESSION['user_role'] ?? '') !== 'usuario') {
    volverCon('error', 'Esta cuenta no puede enviar reportes ciudadanos.');
}
if (empty($_SESSION['csrf_token']) || !is_string($_POST['csrf_token'] ?? null) || !hash_equals((string)$_SESSION['csrf_token'], $_POST['csrf_token'])) {
    volverCon('error', 'El formulario venció. Recarga la página e inténtalo de nuevo.');
}

$categoria = (string)($_POST['categoria'] ?? '');
$descripcion = trim((string)($_POST['descripcion'] ?? ''));
$lat = filter_var($_POST['lat'] ?? null, FILTER_VALIDATE_FLOAT);
$lng = filter_var($_POST['lng'] ?? null, FILTER_VALIDATE_FLOAT);
$categorias = ['basura', 'aire', 'agua', 'otra'];

if (!in_array($categoria, $categorias, true) || $descripcion === '' || mb_strlen($descripcion) > 5000 || $lat === false || $lng === false || $lat < 7 || $lat > 9.8 || $lng < -83.1 || $lng > -77.1) {
    volverCon('error', 'Revisa la categoría, descripción y ubicación seleccionada en Panamá.');
}

try {
    if(!ecoInsidePanama((float)$lat,(float)$lng)) volverCon('error','Selecciona un punto dentro del territorio terrestre de Panamá.');
} catch(Throwable $e) {
    error_log($e->getMessage());
    volverCon('error','La delimitación geográfica no está disponible.');
}
$foto = $_FILES['foto'] ?? null;
if (!$foto || $foto['error'] !== UPLOAD_ERR_OK || $foto['size'] > 5 * 1024 * 1024) {
    volverCon('error', 'Adjunta una foto válida de hasta 5 MB.');
}
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($foto['tmp_name']);
$extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($extensiones[$mime]) || @getimagesize($foto['tmp_name']) === false) {
    volverCon('error', 'La foto debe ser JPG, PNG o WEBP.');
}

try {
    require_once __DIR__ . '/../../../config/connection.php';
    require_once __DIR__ . '/../shared/security.php';
    if(!ecoSessionAccount($conexion)){ecoClearSession();volverCon('error','Tu sesión ya no está activa.');}
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $verifica = $conexion->prepare("SELECT u.rol, EXISTS(SELECT 1 FROM rol_permisos rp JOIN permisos p ON p.id=rp.permiso_id WHERE rp.rol=u.rol AND p.codigo='crear_reporte') AS puede_reportar FROM usuarios u WHERE u.id=?");
    $verifica->execute([(int)$_SESSION['user_id']]);
    $acceso = $verifica->fetch(PDO::FETCH_ASSOC);
    if (!$acceso || $acceso['rol'] !== 'usuario' || !(bool)$acceso['puede_reportar']) {
        volverCon('error', 'El rol de usuario no tiene habilitado crear reportes.');
    }

    $directorio = dirname(__DIR__, 2) . '/storage/reportes';
    if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear la carpeta para las fotos.');
    }
    $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $extensiones[$mime];
    if (!move_uploaded_file($foto['tmp_name'], $directorio . '/' . $nombreArchivo)) {
        throw new RuntimeException('No se pudo guardar la foto.');
    }

    $rutaFoto = 'storage/reportes/' . $nombreArchivo;
    try {
        $insertar = $conexion->prepare('INSERT INTO reportes (usuario_id,categoria,descripcion,foto,lat,lng) VALUES (?,?,?,?,?,?)');
        $insertar->execute([(int)$_SESSION['user_id'], $categoria, $descripcion, $rutaFoto, $lat, $lng]);
    } catch (Throwable $e) {
        @unlink($directorio . '/' . $nombreArchivo);
        throw $e;
    }
    volverCon('ok', 'Reporte enviado. Quedó pendiente de revisión por un administrador.');
} catch (Throwable $e) {
    error_log('EcoReport create report: ' . $e->getMessage());
    volverCon('error', 'No se pudo guardar el reporte. Comprueba que la base de datos esté disponible.');
}
