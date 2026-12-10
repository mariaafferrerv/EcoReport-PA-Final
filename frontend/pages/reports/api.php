<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/../../../config/connection.php';
    if (!isset($conexion) || !$conexion instanceof PDO) {
        throw new RuntimeException('Database connection unavailable');
    }
    $stmt = $conexion->query("SELECT id, categoria, descripcion, lat, lng, fecha FROM reportes WHERE estado = 'validado' ORDER BY fecha DESC");
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'No se pudieron cargar los reportes.']);
}