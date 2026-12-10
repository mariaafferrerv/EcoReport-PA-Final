<?php
declare(strict_types=1);
function ecoSecurityUser(PDO $db,int $id): ?array {
    $stmt=$db->prepare('SELECT u.id,u.nombre,u.correo,u.rol,COALESCE(s.suspendido,0) suspendido,COALESCE(s.version_sesion,0) version_sesion FROM usuarios u LEFT JOIN seguridad_usuarios s ON s.usuario_id=u.id WHERE u.id=? LIMIT 1');
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
function ecoSessionIsValid(?array $account,int $version): bool {
    return $account!==null && (int)$account['suspendido']===0 && (int)$account['version_sesion']===$version;
}
function ecoSessionAccount(PDO $db): ?array {
    if(!isset($_SESSION['user_id'])) return null;
    $account=ecoSecurityUser($db,(int)$_SESSION['user_id']);
    if(!ecoSessionIsValid($account,(int)($_SESSION['auth_version']??0))) return null;
    return $account;
}
function ecoClearSession(): void {
    $_SESSION=[];
    if(session_status()===PHP_SESSION_ACTIVE) session_regenerate_id(true);
}
function ecoRefreshSession(PDO $db): void {
    if(!isset($_SESSION['user_id'])) return;
    $account=ecoSessionAccount($db);
    if(!$account){ecoClearSession();return;}
    $_SESSION['user_name']=$account['nombre'];
    $_SESSION['user_role']=$account['rol'];
}
function ecoLimitKey(string $purpose,string $subject): string {
    return hash('sha256',$purpose.'|'.($_SERVER['REMOTE_ADDR']??'local').'|'.$subject);
}
function ecoLimit(PDO $db,string $purpose,string $subject,int $max=5): bool {
    $key=ecoLimitKey($purpose,$subject);
    $stmt=$db->prepare('INSERT INTO limites_acceso(clave,intentos,vence) VALUES(?,1,DATE_ADD(NOW(),INTERVAL 15 MINUTE)) ON DUPLICATE KEY UPDATE intentos=IF(vence<=NOW(),1,LEAST(intentos+1,1000000)),vence=IF(vence<=NOW(),DATE_ADD(NOW(),INTERVAL 15 MINUTE),vence)');
    $stmt->execute([$key]);
    $stmt=$db->prepare('SELECT intentos FROM limites_acceso WHERE clave=?');
    $stmt->execute([$key]);
    return (int)$stmt->fetchColumn()<=$max;
}
function ecoLimitClear(PDO $db,string $purpose,string $subject): void {
    $stmt=$db->prepare('DELETE FROM limites_acceso WHERE clave=?');
    $stmt->execute([ecoLimitKey($purpose,$subject)]);
}
function ecoChangeCitizenSecurity(PDO $db,int $id,string $action,string $reason): ?string {
    $db->beginTransaction();
    try {
        $stmt=$db->prepare("SELECT id FROM usuarios WHERE id=? AND rol='usuario' FOR UPDATE");
        $stmt->execute([$id]);
        if(!$stmt->fetchColumn()) throw new RuntimeException('Solo se pueden gestionar cuentas ciudadanas.');
        $stmt=$db->prepare('INSERT IGNORE INTO seguridad_usuarios(usuario_id) VALUES(?)');
        $stmt->execute([$id]);
        $stmt=$db->prepare('SELECT suspendido FROM seguridad_usuarios WHERE usuario_id=? FOR UPDATE');
        $stmt->execute([$id]);
        $suspended=(bool)$stmt->fetchColumn();
        $code=null;
        if($action==='suspender' && !$suspended && $reason!=='' && mb_strlen($reason)<=500) {
            $stmt=$db->prepare('UPDATE seguridad_usuarios SET suspendido=1,motivo_suspension=?,suspendido_en=NOW(),version_sesion=version_sesion+1,codigo_recuperacion_hash=NULL,codigo_expira=NULL WHERE usuario_id=?');
            $stmt->execute([$reason,$id]);
        } elseif($action==='reactivar' && $suspended) {
            $stmt=$db->prepare('UPDATE seguridad_usuarios SET suspendido=0,motivo_suspension=NULL,suspendido_en=NULL,version_sesion=version_sesion+1 WHERE usuario_id=?');
            $stmt->execute([$id]);
        } elseif($action==='recuperar' && !$suspended) {
            $code=bin2hex(random_bytes(16));
            $stmt=$db->prepare('UPDATE seguridad_usuarios SET codigo_recuperacion_hash=?,codigo_expira=DATE_ADD(NOW(),INTERVAL 15 MINUTE) WHERE usuario_id=?');
            $stmt->execute([hash('sha256',$code),$id]);
        } else throw new RuntimeException('Acción no válida para el estado actual de la cuenta.');
        $db->commit();
        return $code;
    } catch(Throwable $e) {
        if($db->inTransaction())$db->rollBack();
        throw $e;
    }
}
function ecoRecoverPassword(PDO $db,string $email,string $code,string $password): bool {
    if(!preg_match('/^[a-f0-9]{32}$/D',$code)||strlen($password)<8||strlen($password)>72)return false;
    $db->beginTransaction();
    try {
        $stmt=$db->prepare("SELECT id FROM usuarios WHERE correo=? AND rol='usuario' FOR UPDATE");
        $stmt->execute([$email]);$id=$stmt->fetchColumn();
        if(!$id){$db->rollBack();return false;}
        $stmt=$db->prepare('SELECT suspendido,codigo_recuperacion_hash,(codigo_expira>NOW()) vigente FROM seguridad_usuarios WHERE usuario_id=? FOR UPDATE');
        $stmt->execute([$id]);$row=$stmt->fetch(PDO::FETCH_ASSOC);
        if(!$row||(int)$row['suspendido']||!(int)$row['vigente']||!is_string($row['codigo_recuperacion_hash'])||!hash_equals($row['codigo_recuperacion_hash'],hash('sha256',$code))){$db->rollBack();return false;}
        $stmt=$db->prepare("UPDATE usuarios SET password_hash=? WHERE id=? AND rol='usuario'");
        $stmt->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
        $stmt=$db->prepare('UPDATE seguridad_usuarios SET codigo_recuperacion_hash=NULL,codigo_expira=NULL,version_sesion=version_sesion+1 WHERE usuario_id=?');
        $stmt->execute([$id]);
        $db->commit();return true;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function ecoCanViewPhoto(array $report,?array $viewer): bool {
    return $report['estado']==='validado'||($viewer!==null&&($viewer['rol']==='admin'||(int)$viewer['id']===(int)$report['usuario_id']));
}
