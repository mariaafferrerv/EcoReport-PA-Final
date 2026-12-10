<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/env.php';

$ok = 0;
$failed = 0;
function envCheck(bool $condition, string $label): void {
    global $ok, $failed;
    if ($condition) $ok++; else $failed++;
    echo ($condition ? 'OK ' : 'FALLO ') . $label . PHP_EOL;
}
$old = [];
foreach (ecoDbDefaults() as $key => $unused) {
    $old[$key] = getenv($key);
    putenv($key);
}
$tmp = tempnam(sys_get_temp_dir(), 'eco_env_');
if ($tmp === false) exit(1);
$local = $tmp . '.local';
try {
    file_put_contents($tmp, "\xEF\xBB\xBF" . "# Configuración sintética\r\n"
        . "ECOREPORT_DB_HOST=127.0.0.1\r\nECOREPORT_DB_PORT=3307\r\n"
        . "ECOREPORT_DB_NAME=eco_prueba # comentario\r\nECOREPORT_DB_USER=prueba\r\n"
        . "ECOREPORT_DB_PASSWORD=\"a=b # valor literal\"\r\n");
    $parsed = ecoReadEnv($tmp);
    envCheck($parsed['ECOREPORT_DB_HOST'] === '127.0.0.1', 'Lectura de archivo con BOM y CRLF');
    envCheck($parsed['ECOREPORT_DB_NAME'] === 'eco_prueba', 'Comentario al final de línea');
    envCheck($parsed['ECOREPORT_DB_PASSWORD'] === 'a=b # valor literal', 'Valor citado con espacios, igual y numeral');
    envCheck(ecoDbSettings($tmp)['ECOREPORT_DB_PORT'] === '3307', 'Puerto personalizado');
    putenv('ECOREPORT_DB_HOST=localhost');
    envCheck(ecoDbSettings($tmp)['ECOREPORT_DB_HOST'] === 'localhost', 'Entorno del servidor prevalece sobre .env');
    putenv('ECOREPORT_DB_PASSWORD=');
    envCheck(ecoDbSettings($tmp)['ECOREPORT_DB_PASSWORD'] === '', 'Contraseña vacía explícita prevalece');
    putenv('ECOREPORT_DB_HOST'); putenv('ECOREPORT_DB_PASSWORD');
    file_put_contents($tmp, "ECOREPORT_DB_PASSWORD=\n");
    envCheck(ecoDbSettings($tmp)['ECOREPORT_DB_PASSWORD'] === '', 'Contraseña vacía en .env');
    envCheck(ecoDbSettings($tmp)['ECOREPORT_DB_NAME'] === 'ecoreport', 'Valores locales predeterminados');
    file_put_contents($tmp, "ECOREPORT_DB_PASSWORD='pa\$\$#abc=def'\n");
    envCheck(ecoDbSettings($tmp)['ECOREPORT_DB_PASSWORD'] === 'pa$$#abc=def', 'Comillas simples sin expansión de variables');
    foreach ([
        ['ECOREPORT_DB_PORT=70000', 'Puerto fuera de rango rechazado'],
        ["ECOREPORT_DB_NAME=\n", 'Nombre de base vacío rechazado'],
        ["ECOREPORT_DB_USER=uno\nECOREPORT_DB_USER=dos", 'Variable duplicada rechazada'],
        ['ECOREPORT_DB_PASSWORD="sin cierre', 'Comillas sin cierre rechazadas'],
        ['NO_ES_ASIGNACION', 'Línea inválida rechazada'],
    ] as [$input, $label]) {
        file_put_contents($tmp, $input);
        $rejected = false;
        try { ecoDbSettings($tmp); } catch (RuntimeException $e) { $rejected = true; }
        envCheck($rejected, $label);
    }
    file_put_contents($tmp, "ECOREPORT_DB_HOST=localhost\nECOREPORT_DB_NAME=ecoreport\nECOREPORT_DB_PASSWORD=\n");
    file_put_contents($local, "ECOREPORT_DB_PORT=3307\nECOREPORT_DB_PASSWORD='clave-sintetica'\n");
    $merged = ecoDbSettings($tmp, $local);
    envCheck($merged['ECOREPORT_DB_PASSWORD'] === 'clave-sintetica', 'El archivo local prevalece sobre .env compartido');
    envCheck($merged['ECOREPORT_DB_NAME'] === 'ecoreport' && $merged['ECOREPORT_DB_PORT'] === '3307', 'Se combinan configuraciones compartida y local');
    putenv('ECOREPORT_DB_PORT=3308');
    envCheck(ecoDbSettings($tmp, $local)['ECOREPORT_DB_PORT'] === '3308', 'El entorno prevalece sobre los dos archivos');
    putenv('ECOREPORT_DB_PORT');
    unlink($local);
    envCheck(ecoDbSettings($tmp, $local)['ECOREPORT_DB_PORT'] === '3306', 'Archivo local opcional');
    unlink($tmp);
    envCheck(ecoDbSettings($tmp) === ecoDbDefaults(), 'Sin archivo usa valores predeterminados');
} finally {
    if (is_file($tmp)) unlink($tmp);
    if (is_file($local)) unlink($local);
    foreach ($old as $key => $value) putenv($value === false ? $key : $key . '=' . $value);
}
echo "Entorno: $ok correctas, $failed fallidas." . PHP_EOL;
exit($failed ? 1 : 0);
