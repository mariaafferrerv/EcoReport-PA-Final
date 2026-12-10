<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../../../config/connection.php';
require_once __DIR__ . '/../shared/security.php';
header('Cache-Control: no-store');
if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));
$error='';$success=false;
function rv(string $key):string{return is_string($_POST[$key]??null)?$_POST[$key]:'';}
function rh(string $value):string{return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $email=mb_strtolower(trim(rv('correo')));$code=strtolower(trim(rv('codigo')));$password=rv('password');
    if(!hash_equals((string)$_SESSION['csrf_token'],rv('csrf_token')))$error='El formulario venció.';
    elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<8||strlen($password)>72||$password!==rv('confirmar'))$error='Revisa el correo y las contraseñas (8 a 72 bytes).';
    elseif(!ecoLimit($conexion,'recuperar-ip','',30)||!ecoLimit($conexion,'recuperar',$email,5))$error='Demasiados intentos. Espera 15 minutos.';
    else {
        try{
            $success=ecoRecoverPassword($conexion,$email,$code,$password);
            if($success){ecoLimitClear($conexion,'recuperar',$email);ecoClearSession();}
            else $error='Código inválido o vencido. Solicita uno nuevo al administrador.';
        }catch(Throwable $e){error_log($e->getMessage());$error='No se pudo completar la recuperación.';}
    }
}
?>
<!doctype html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Recuperar contraseña | EcoReport PA</title><link rel="stylesheet" href="../../css/informacion.css?v=4"></head>
<body><main class="shell content"><div class="panel" style="max-width:560px;margin:auto"><h2>Recuperar contraseña</h2><p>Solicita un código de recuperación al administrador del proyecto. Tras verificar tu identidad, te entregará un código de un solo uso válido por 15 minutos. En el entorno local no se envían correos automáticos.</p>
<?php if($error!==''): ?><div class="account-alert error" role="alert"><?= rh($error) ?></div><?php endif; ?>
<?php if($success): ?><div class="account-alert success" role="status">Contraseña actualizada. Inicia sesión nuevamente.</div><?php else: ?>
<form method="post" class="account-form"><input type="hidden" name="csrf_token" value="<?= rh($_SESSION['csrf_token']) ?>"><label>Correo de tu cuenta<input name="correo" type="email" required maxlength="120" autocomplete="email"></label><label>Código de recuperación<input name="codigo" required minlength="32" maxlength="32" autocomplete="one-time-code"></label><label>Nueva contraseña<input name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label><label>Confirmar contraseña<input name="confirmar" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label><button type="submit" class="account-button">Restablecer contraseña</button></form><?php endif; ?><p><a class="text-link" href="login.php">← Volver al inicio de sesión</a></p></div></main></body></html>
