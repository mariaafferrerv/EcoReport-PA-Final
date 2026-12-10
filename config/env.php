<?php
declare(strict_types=1);

/**
 * Lector dotenv local sin dependencias: una asignación por línea.
 * No ejecuta código, no expande variables y no altera el entorno del proceso.
 */
function ecoReadEnv(string $path): array
{
    if (!file_exists($path)) return [];
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException('Archivo .env no legible.');
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) throw new RuntimeException('No se pudo leer .env.');
    $values = [];
    foreach ($lines as $index => $line) {
        if ($index === 0 && str_starts_with($line, "\xEF\xBB\xBF")) {
            $line = substr($line, 3);
        }
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (!preg_match('/^([A-Za-z_][A-Za-z0-9_]*)[ \t]*=(.*)$/D', $line, $match)) {
            throw new RuntimeException('Asignación .env inválida en línea ' . ($index + 1));
        }
        $key = $match[1];
        $raw = trim($match[2]);
        if (array_key_exists($key, $values)) {
            throw new RuntimeException('Variable duplicada en .env, línea ' . ($index + 1));
        }
        if ($raw !== '' && ($raw[0] === '"' || $raw[0] === "'")) {
            $quote = $raw[0];
            $end = strpos($raw, $quote, 1);
            if ($end === false || !preg_match('/^(?:[ \t]*|[ \t]+#.*)$/D', substr($raw, $end + 1))) {
                throw new RuntimeException('Valor entre comillas inválido en .env, línea ' . ($index + 1));
            }
            $value = substr($raw, 1, $end - 1);
        } else {
            // Los comentarios al final se separan del valor con espacios.
            $value = trim(preg_replace('/[ \t]+#.*$/D', '', $match[2]) ?? '');
        }
        $values[$key] = $value;
    }
    return $values;
}

function ecoDbDefaults(): array
{
    return [
        'ECOREPORT_DB_HOST' => 'localhost',
        'ECOREPORT_DB_PORT' => '3306',
        'ECOREPORT_DB_NAME' => 'ecoreport',
        'ECOREPORT_DB_USER' => 'root',
        'ECOREPORT_DB_PASSWORD' => '',
    ];
}

function ecoHasDbEnvironment(): bool
{
    foreach (ecoDbDefaults() as $key => $unused) {
        if (getenv($key) !== false) return true;
    }
    return false;
}

/** Variables del servidor > .env.local > .env > valores de XAMPP. */
function ecoDbSettings(string $path, ?string $localPath = null): array
{
    $fromFile = ecoReadEnv($path);
    if ($localPath !== null) {
        $fromFile = array_replace($fromFile, ecoReadEnv($localPath));
    }
    $settings = ecoDbDefaults();
    foreach ($settings as $key => $default) {
        $external = getenv($key);
        $settings[$key] = $external !== false ? $external : ($fromFile[$key] ?? $default);
    }
    foreach (['ECOREPORT_DB_HOST', 'ECOREPORT_DB_NAME', 'ECOREPORT_DB_USER'] as $key) {
        if ($settings[$key] === '' || preg_match('/[\x00-\x1f;]/', $settings[$key])) {
            throw new RuntimeException('Configuración de base de datos inválida: ' . $key);
        }
    }
    $port = filter_var($settings['ECOREPORT_DB_PORT'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535]
    ]);
    if ($port === false) throw new RuntimeException('Puerto de base de datos inválido.');
    $settings['ECOREPORT_DB_PORT'] = (string)$port;
    return $settings;
}
