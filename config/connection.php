<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';
$envPath = dirname(__DIR__) . '/.env';
$localEnvPath = dirname(__DIR__) . '/.env.local';

try {
    // Compatibilidad con instalaciones anteriores, sin reemplazar su archivo local.
    if (!file_exists($envPath) && !file_exists($localEnvPath) && !ecoHasDbEnvironment() && is_file(__DIR__ . '/database.php')) {
        require __DIR__ . '/database.php';
    } else {
        $settings = ecoDbSettings($envPath, $localEnvPath);
        $dsn = 'mysql:host=' . $settings['ECOREPORT_DB_HOST']
            . ';port=' . $settings['ECOREPORT_DB_PORT']
            . ';dbname=' . $settings['ECOREPORT_DB_NAME'] . ';charset=utf8mb4';
        $conexion = new PDO($dsn, $settings['ECOREPORT_DB_USER'], $settings['ECOREPORT_DB_PASSWORD'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        unset($settings, $dsn);
    }
    if (!isset($conexion) || !$conexion instanceof PDO) {
        throw new RuntimeException('Conexión PDO no disponible.');
    }
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // No mostrar credenciales ni la cadena de conexión en errores HTTP.
    error_log('EcoReport: error de configuración o conexión a MySQL (' . get_class($e) . ').');
    http_response_code(500);
    exit('No se pudo conectar con la base de datos. Revisa MySQL y la configuración local de EcoReport.');
}
