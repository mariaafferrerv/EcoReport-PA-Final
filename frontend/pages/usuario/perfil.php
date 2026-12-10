<?php
declare(strict_types=1);
require __DIR__ . '/../shared/citizen-auth.php';
$page = 'perfil';
$title = 'Mi perfil';
$eyebrow = 'Mi cuenta';
$heading = 'Configura tu perfil';
$intro = 'Administra tus datos personales y protege el acceso a tu cuenta.';
$error = '';
$success = $_SESSION['profile_flash'] ?? '';
unset($_SESSION['profile_flash']);
$name = (string)$citizen['nombre'];
$email = (string)$citizen['correo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = citizenInput($_POST, 'csrf_token');
    $action = citizenInput($_POST, 'accion');
    $current = citizenInput($_POST, 'actual', false);
    if (!hash_equals((string)$_SESSION['csrf_token'], $token)) {
        $error = 'El formulario venció. Recarga la página.';
    } elseif (!password_verify($current, (string)$citizen['password_hash'])) {
        $error = 'La contraseña actual no es correcta.';
    } elseif ($action === 'datos') {
        $name = citizenInput($_POST, 'nombre');
        $email = mb_strtolower(citizenInput($_POST, 'correo'));
        if ($name === '' || mb_strlen($name) > 100 || mb_strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Revisa el nombre y el correo electrónico.';
        } else {
            try {
                $check = $conexion->prepare('SELECT id FROM usuarios WHERE correo = ? AND id <> ? LIMIT 1');
                $check->execute([$email, (int)$citizen['id']]);
                if ($check->fetchColumn()) {
                    $error = 'Ya existe una cuenta con ese correo.';
                } else {
                    $stmt = $conexion->prepare("UPDATE usuarios SET nombre = ?, correo = ? WHERE id = ? AND rol = 'usuario'");
                    $stmt->execute([$name, $email, (int)$citizen['id']]);
                    $_SESSION['user_name'] = $name;
                    $_SESSION['profile_flash'] = 'Tus datos se actualizaron correctamente.';
                    header('Location: perfil.php', true, 303);
                    exit;
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = $e->getCode() === '23000' ? 'Ese correo ya está registrado.' : 'No se pudieron guardar los datos.';
            }
        }
    } elseif ($action === 'password') {
        $new = citizenInput($_POST, 'nueva', false);
        $confirm = citizenInput($_POST, 'confirmar', false);
        if (strlen($new) < 8 || strlen($new) > 72) {
            $error = 'La nueva contraseña debe tener entre 8 y 72 bytes.';
        } elseif ($new !== $confirm) {
            $error = 'Las contraseñas nuevas no coinciden.';
        } else {
            try {
                $conexion->beginTransaction();
                $stmt = $conexion->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ? AND rol = 'usuario'");
                $stmt->execute([password_hash($new, PASSWORD_DEFAULT), (int)$citizen['id']]);
                $stmt = $conexion->prepare('INSERT INTO seguridad_usuarios(usuario_id,version_sesion) VALUES(?,1) ON DUPLICATE KEY UPDATE version_sesion=version_sesion+1,codigo_recuperacion_hash=NULL,codigo_expira=NULL');
                $stmt->execute([(int)$citizen['id']]);
                $account = ecoSecurityUser($conexion,(int)$citizen['id']);
                $conexion->commit();
                $_SESSION['auth_version'] = (int)$account['version_sesion'];
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['profile_flash'] = 'Tu contraseña se actualizó correctamente.';
                header('Location: perfil.php', true, 303);
                exit;
            } catch (Throwable $e) {
                if($conexion->inTransaction()) $conexion->rollBack();
                error_log($e->getMessage());
                $error = 'No se pudo actualizar la contraseña.';
            }
        }
    } else {
        $error = 'La solicitud no es válida.';
    }
}
ob_start();
?>
<?php if ($error !== ''): ?><div class="account-alert error" role="alert"><?= citizenEscape($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="account-alert success" role="status"><?= citizenEscape($success) ?></div><?php endif; ?>
<div class="account-intro"><span class="account-symbol" aria-hidden="true">◎</span><div><h2><?= citizenEscape($citizen['nombre']) ?></h2><p>Cuenta ciudadana · Registro: <?= citizenEscape(substr((string)$citizen['fecha_registro'], 0, 10)) ?></p></div><a class="text-link" href="reportes.php">Ver mis reportes →</a></div>
<div class="grid account-grid">
    <section class="panel"><h2>Información personal</h2><p>Actualiza los datos de tu cuenta. Confirma tu contraseña actual para guardar.</p>
        <form class="account-form" method="post">
            <input type="hidden" name="accion" value="datos"><input type="hidden" name="csrf_token" value="<?= citizenEscape($_SESSION['csrf_token']) ?>">
            <label>Nombre completo<input name="nombre" maxlength="100" required value="<?= citizenEscape($name) ?>" autocomplete="name"></label>
            <label>Correo electrónico<input name="correo" type="email" maxlength="120" required value="<?= citizenEscape($email) ?>" autocomplete="email"></label>
            <label>Contraseña actual<input name="actual" type="password" required autocomplete="current-password"></label>
            <button class="account-button" type="submit">Guardar cambios</button>
        </form>
    </section>
    <section class="panel"><h2>Seguridad de la cuenta</h2><p>Utiliza una contraseña exclusiva para EcoReport y no la compartas.</p>
        <form class="account-form" method="post">
            <input type="hidden" name="accion" value="password"><input type="hidden" name="csrf_token" value="<?= citizenEscape($_SESSION['csrf_token']) ?>">
            <label>Contraseña actual<input type="password" name="actual" required autocomplete="current-password"></label>
            <label>Nueva contraseña<input type="password" name="nueva" minlength="8" maxlength="72" required autocomplete="new-password"></label>
            <label>Confirmar contraseña<input type="password" name="confirmar" minlength="8" maxlength="72" required autocomplete="new-password"></label>
            <button class="account-button" type="submit">Actualizar contraseña</button>
        </form>
    </section>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../shared/info-layout.php';
