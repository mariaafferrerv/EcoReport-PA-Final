<?php
declare(strict_types=1);
// Ejemplo anterior para instalaciones que aún usan config/database.php.
// Las instalaciones nuevas usan .env y config/connection.php.
$host = getenv('ECOREPORT_DB_HOST') ?: 'localhost';
$dbname = getenv('ECOREPORT_DB_NAME') ?: 'ecoreport';
$username = getenv('ECOREPORT_DB_USER') ?: 'root';
$password = getenv('ECOREPORT_DB_PASSWORD');
$password = $password === false ? '' : $password;
try {
    $conexion = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo conectar a la base de datos. Revisa MySQL y config/database.php.');
}
