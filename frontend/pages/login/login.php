<?php
declare(strict_types=1);
session_start();
$rutaMapa = '../index.php';
$rutaAdmin = '../admin/index.php';
$rutaUsuario = '../usuario/reportes.php';


$error = '';
$activeTab = 'login';

try {
    require_once __DIR__ . '/../../../config/connection.php';

    if (!isset($conexion) || !$conexion instanceof PDO) {
        throw new RuntimeException('No se encontró la conexión PDO $conexion.');
    }

    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    require_once __DIR__ . '/../shared/security.php';
    ecoRefreshSession($conexion);
    if($_SERVER['REQUEST_METHOD']==='GET' && isset($_SESSION['user_id'])){
        header('Location: '.(($_SESSION['user_role']??'')==='admin'?$rutaAdmin:$rutaUsuario));exit;
    }
} catch (Throwable $e) {
    unset($conexion);
    http_response_code(500);
    $error = 'No se pudo conectar con la base de datos. Revisa la configuración de XAMPP.';
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conexion)) {
    $activeTab = ($_POST['action'] ?? '') === 'register' ? 'register' : 'login';
    $token = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
    } elseif ($activeTab === 'register') {
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $correo = mb_strtolower(trim((string)($_POST['correo'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirmar = (string)($_POST['confirm_password'] ?? '');

        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $error = 'Escribe tu nombre (máximo 100 caracteres).';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) {
            $error = 'Escribe un correo electrónico válido.';
        } elseif (strlen($password) < 8 || strlen($password)>72) {
            $error = 'La contraseña debe tener entre 8 y 72 bytes.';
        } elseif ($password !== $confirmar) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            $consulta = $conexion->prepare(
                'SELECT id FROM usuarios WHERE correo = ? LIMIT 1'
            );
            $consulta->execute([$correo]);

            if ($consulta->fetch()) {
                $error = 'Ya existe una cuenta con ese correo.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // No se envía rol; MySQL asigna el valor predeterminado "usuario".
                $insertar = $conexion->prepare(
                    'INSERT INTO usuarios (nombre, correo, password_hash)
                     VALUES (?, ?, ?)'
                );
                $insertar->execute([$nombre, $correo, $hash]);

                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$conexion->lastInsertId();
                $_SESSION['user_name'] = $nombre;
                $_SESSION['user_role'] = 'usuario';
                $_SESSION['auth_version'] = 0;
                $_SESSION['user_permissions'] = permisosDeRol($conexion, 'usuario');

                header('Location: ' . $rutaUsuario);
                exit;
            }
        }
    } else {
        $correo = mb_strtolower(trim((string)($_POST['correo'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Ingresa tu correo y contraseña.';
        } elseif (!ecoLimit($conexion,'login-ip','',30) || !ecoLimit($conexion,'login',$correo,5)) {
            $error = 'Demasiados intentos. Inténtalo de nuevo en 15 minutos.';
        } else {
            $consulta = $conexion->prepare(
                'SELECT u.id,u.nombre,u.correo,u.password_hash,u.rol,COALESCE(s.suspendido,0) suspendido,COALESCE(s.version_sesion,0) version_sesion
                 FROM usuarios u LEFT JOIN seguridad_usuarios s ON s.usuario_id=u.id
                 WHERE u.correo = ?
                 LIMIT 1'
            );
            $consulta->execute([$correo]);
            $usuario = $consulta->fetch();

            if (!$usuario || !password_verify($password, $usuario['password_hash']) || (int)$usuario['suspendido']===1) {
                $error = 'El correo o la contraseña no son correctos.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$usuario['id'];
                $_SESSION['user_name'] = $usuario['nombre'];
                $_SESSION['user_role'] = $usuario['rol'];
                $_SESSION['auth_version'] = (int)$usuario['version_sesion'];
                ecoLimitClear($conexion,'login',$correo);
                $_SESSION['user_permissions'] = permisosDeRol($conexion, $usuario['rol']);

                header('Location: ' . ($usuario['rol'] === 'admin' ? $rutaAdmin : $rutaUsuario));
                exit;
            }
        }
    }
}

function permisosDeRol(PDO $conexion, string $rol): array
{
    $consulta = $conexion->prepare(
        'SELECT p.codigo
         FROM rol_permisos rp
         INNER JOIN permisos p ON p.id = rp.permiso_id
         WHERE rp.rol = ?'
    );
    $consulta->execute([$rol]);

    return array_column($consulta->fetchAll(), 'codigo');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#143c31">
    <title>Acceder | EcoReport PA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../css/auth.css">
</head>
<body>
<main class="shell">
    <section class="visual" aria-label="EcoReport PA">
        <img
            class="visual-logo"
            src="../../assets/imgs/logotipo.png"
            alt="Logotipo de EcoReport PA"
        >

        <div class="brand">
            <span class="brand-mark">⌁</span>
            <span>EcoReport <span class="brand-pa">PA</span></span>
        </div>

        <div class="visual-content">
            <div class="eyebrow">Cuidar nuestro entorno empieza aquí</div>
            <h1>Una comunidad que protege lo que ama.</h1>
            <p>
                Reporta situaciones ambientales, consulta su validación y ayuda
                a construir un Panamá más limpio y sostenible.
            </p>
            <div class="visual-foot">
                <span>✳</span>
                Participación ciudadana para un futuro mejor
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="mobile-brand">
            <span class="brand-mark">⌁</span>
            <span>EcoReport PA</span>
        </div>

        <h2 id="form-title"><?= $activeTab === 'register' ? 'Únete a EcoReport PA' : 'Te damos la bienvenida' ?></h2>
        <p class="sub" id="form-subtitle"><?= $activeTab === 'register' ? 'Crea tu cuenta y participa en el cuidado ambiental.' : 'Ingresa a tu cuenta para continuar.' ?></p>

        <div class="tabs" role="tablist" aria-label="Acceso a la cuenta">
            <button
                class="tab<?= $activeTab === 'login' ? ' active' : '' ?>"
                type="button"
                data-tab="login"
                role="tab"
                aria-selected="<?= $activeTab === 'login' ? 'true' : 'false' ?>">
                Iniciar sesión
            </button>
            <button
                class="tab<?= $activeTab === 'register' ? ' active' : '' ?>"
                type="button"
                data-tab="register"
                role="tab"
                aria-selected="<?= $activeTab === 'register' ? 'true' : 'false' ?>">
                Crear cuenta
            </button>
        </div>

        <?php if ($error !== ''): ?>
            <div class="message error" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form id="login-form" class="auth-form<?= $activeTab === 'login' ? ' active' : '' ?>" method="post" autocomplete="on"<?= $activeTab === 'register' ? ' hidden' : '' ?>>
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="field">
                <label for="login-email">Correo electrónico</label>
                <input id="login-email" name="correo" type="email" maxlength="120"
                       autocomplete="email" placeholder="nombre@correo.com" required>
            </div>

            <div class="field">
                <label for="login-password">Contraseña</label>
                <input id="login-password" name="password" type="password"
                       autocomplete="current-password" placeholder="Tu contraseña" required>
            </div>

            <button class="submit" type="submit">Iniciar sesión</button>
            <p style="margin:12px 0 0"><a href="recuperar.php">¿Olvidaste tu contraseña?</a></p>
        </form>

        <form id="register-form" class="auth-form<?= $activeTab === 'register' ? ' active' : '' ?>" method="post" autocomplete="on"<?= $activeTab === 'login' ? ' hidden' : '' ?>>
            <input type="hidden" name="action" value="register">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="field">
                <label for="register-name">Nombre completo</label>
                <input id="register-name" name="nombre" type="text" maxlength="100"
                       autocomplete="name" placeholder="¿Cómo te llamas?" required>
            </div>

            <div class="field">
                <label for="register-email">Correo electrónico</label>
                <input id="register-email" name="correo" type="email" maxlength="120"
                       autocomplete="email" placeholder="nombre@correo.com" required>
            </div>

            <div class="field">
                <label for="register-password">Contraseña</label>
                <input id="register-password" name="password" type="password" minlength="8"
                       autocomplete="new-password" placeholder="Al menos 8 caracteres" required>
            </div>

            <div class="field">
                <label for="confirm-password">Confirmar contraseña</label>
                <input id="confirm-password" name="confirm_password" type="password" minlength="8"
                       autocomplete="new-password" placeholder="Escríbela nuevamente" required>
            </div>

            <p class="hint">Tu contraseña debe tener al menos 8 caracteres.</p>
            <button class="submit" type="submit">Crear mi cuenta</button>
            <p class="terms">
                Al crear tu cuenta aceptas utilizar EcoReport PA de forma responsable.
            </p>
        </form>

        <a class="back" href="<?= htmlspecialchars($rutaMapa, ENT_QUOTES, 'UTF-8') ?>">
            ← Volver al mapa
        </a>
    </section>
</main>

<script src="../../js/auth.js" defer></script>
</body>
</html>