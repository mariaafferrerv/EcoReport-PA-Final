<?php
declare(strict_types=1);
// Ejecutar: C:\xampp\php\php.exe tests\verificar.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/frontend/pages', FilesystemIterator::SKIP_DOTS));
$failed = 0; $total = 0;
foreach ($files as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') continue;
    $total++;
    $command = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname());
    passthru($command, $status);
    if ($status !== 0) $failed++;
}
$required = ['frontend/pages/usuario/perfil.php','frontend/pages/usuario/reportes.php','frontend/pages/admin/usuarios.php','frontend/pages/reports/foto.php','frontend/storage/reportes/.htaccess','frontend/css/mapa.css','frontend/css/informacion.css','database/mejoras.sql','database/instalacion.sql','frontend/data/panama.geojson','frontend/pages/shared/security.php','frontend/pages/shared/moderation.php','tests/unitarias.php','tests/integracion.php'];
foreach ($required as $path) {
    if (!is_file($root . '/' . $path)) { echo "Falta: $path\n"; $failed++; }
}
foreach (['pdo_mysql','mbstring','fileinfo','session'] as $extension) {
    if (!extension_loaded($extension)) { echo "Extensión PHP faltante: $extension\n"; $failed++; }
}
if (!is_file($root . '/config/database.php')) { echo "Falta configuración local: config/database.php\n"; $failed++; }
if($failed===0){
    passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/unitarias.php'),$unitStatus);
    if($unitStatus!==0)$failed++;
}
echo "Archivos PHP revisados: $total. Errores: $failed.\n";
echo "Para probar Apache y MySQL ejecuta tests/integracion.php; revisa también tests/PRUEBAS.md.\n";
exit($failed === 0 ? 0 : 1);
