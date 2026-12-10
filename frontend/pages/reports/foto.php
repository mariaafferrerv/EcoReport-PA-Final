<?php
declare(strict_types=1);
session_start();
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if (!$id) { http_response_code(404); exit; }
require_once __DIR__ . '/../../../config/connection.php';
$stmt = $conexion->prepare('SELECT foto,estado,usuario_id FROM reportes WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$report) { http_response_code(404); exit; }
require_once __DIR__ . '/../shared/security.php';
$viewer = isset($_SESSION['user_id']) ? ecoSessionAccount($conexion) : null;
$allowed = ecoCanViewPhoto($report,$viewer);
if (!$allowed) { http_response_code(404); exit; }
$relative = (string)$report['foto'];
if (!preg_match('~^storage/reportes/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$~iD', $relative)) { http_response_code(404); exit; }
$file = dirname(__DIR__, 2) . '/' . $relative;
if (is_link($file) || !is_file($file) || !is_readable($file)) { http_response_code(404); exit; }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) { http_response_code(404); exit; }
session_write_close();
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
readfile($file);
