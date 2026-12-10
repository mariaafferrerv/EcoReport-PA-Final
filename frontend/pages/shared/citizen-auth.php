<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login/login.php');
    exit;
}
require_once __DIR__ . '/../../../config/connection.php';
require_once __DIR__ . '/security.php';
if(!ecoSessionAccount($conexion)){ecoClearSession();header('Location: ../login/login.php');exit;}
$conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$citizenStmt = $conexion->prepare('SELECT id,nombre,correo,password_hash,rol,fecha_registro FROM usuarios WHERE id = ? LIMIT 1');
$citizenStmt->execute([(int)$_SESSION['user_id']]);
$citizen = $citizenStmt->fetch(PDO::FETCH_ASSOC);
if (!$citizen) {
    $_SESSION = [];
    header('Location: ../login/login.php');
    exit;
}
if ($citizen['rol'] !== 'usuario') {
    header('Location: ../admin/index.php');
    exit;
}
$_SESSION['user_name'] = $citizen['nombre'];
$_SESSION['user_role'] = 'usuario';
header('Cache-Control: no-store');
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
function citizenEscape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function citizenInput(array $source, string $key, bool $trim = true): string {
    if (!isset($source[$key]) || !is_string($source[$key])) return '';
    return $trim ? trim($source[$key]) : $source[$key];
}
