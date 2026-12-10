<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login/login.php'); exit; }
require_once __DIR__ . '/../../../config/connection.php';
require_once __DIR__ . '/../shared/security.php';
if(!ecoSessionAccount($conexion)){ecoClearSession();header('Location: ../login/login.php');exit;}
$check = $conexion->prepare('SELECT nombre,rol FROM usuarios WHERE id = ? LIMIT 1');
$check->execute([(int)$_SESSION['user_id']]);
$admin = $check->fetch(PDO::FETCH_ASSOC);
if (!$admin || $admin['rol'] !== 'admin') { http_response_code(403); exit('Acceso denegado.'); }
header('Cache-Control: no-store');
if(empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
if($_SERVER['REQUEST_METHOD']==='POST'){
    $token=is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'';
    $action=is_string($_POST['accion']??null)?$_POST['accion']:'';
    $reason=is_string($_POST['motivo']??null)?trim($_POST['motivo']):'';
    $target=filter_var($_POST['usuario_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $message=['kind'=>'error','message'=>'Solicitud no válida.'];
    if($target&&hash_equals((string)$_SESSION['csrf_token'],$token)){
        try{
            $code=ecoChangeCitizenSecurity($conexion,(int)$target,$action,$reason);
            $message=['kind'=>'success','message'=>['suspender'=>'Cuenta suspendida.','reactivar'=>'Cuenta reactivada.','recuperar'=>'Código generado. Entrégalo únicamente al titular tras verificar su identidad. Caduca en 15 minutos.'][$action]];
            if($code!==null)$message['code']=$code;
        }catch(Throwable $e){error_log($e->getMessage());$message['message']='No se pudo realizar la acción. Comprueba el estado de la cuenta y el motivo.';}
    }
    $_SESSION['users_flash']=$message;
    header('Location: usuarios.php',true,303);exit;
}
$flash=$_SESSION['users_flash']??null;unset($_SESSION['users_flash']);
function uh($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function uq(string $key): string { return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : ''; }
$q = uq('q'); if (strlen($q) > 400) $q = '';
$role = uq('rol'); if (!in_array($role, ['usuario','admin'], true)) $role = '';
$counts = ['usuario'=>0,'admin'=>0];
foreach ($conexion->query('SELECT rol,COUNT(*) total FROM usuarios GROUP BY rol')->fetchAll(PDO::FETCH_ASSOC) as $row) if (isset($counts[$row['rol']])) $counts[$row['rol']] = (int)$row['total'];
$where=[]; $params=[];
if ($role !== '') { $where[]='u.rol = ?'; $params[]=$role; }
if ($q !== '') { $where[]='(u.nombre LIKE ? OR u.correo LIKE ? OR CAST(u.id AS CHAR) LIKE ?)'; $match='%'.$q.'%'; array_push($params,$match,$match,$match); }
$condition=$where?' WHERE '.implode(' AND ',$where):'';
$stmt=$conexion->prepare('SELECT COUNT(*) FROM usuarios u'.$condition); $stmt->execute($params);
$total=(int)$stmt->fetchColumn(); $per=15; $pages=max(1,(int)ceil($total/$per)); $current=min($pages,max(1,(int)uq('pagina'))); $offset=($current-1)*$per;
$stmt=$conexion->prepare('SELECT u.id,u.nombre,u.correo,u.rol,u.fecha_registro,COALESCE((SELECT s.suspendido FROM seguridad_usuarios s WHERE s.usuario_id=u.id),0) AS suspendido,(SELECT COUNT(*) FROM reportes r WHERE r.usuario_id=u.id) AS reportes FROM usuarios u'.$condition.' ORDER BY u.fecha_registro DESC,u.id DESC LIMIT '.$per.' OFFSET '.$offset);
$stmt->execute($params); $users=$stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Usuarios | EcoReport PA</title><link rel="stylesheet" href="../../css/admin.css?v=4"></head>
<body><a class="skip-link" href="#contenido">Ir al contenido</a><div class="admin-shell">
<aside class="sidebar">
    <a class="brand" href="index.php"><img src="../../assets/imgs/logotipo.png" width="46" height="46" alt=""><span><strong>EcoReport <em>PA</em></strong><small>Administración</small></span></a>
    <div class="sidebar-rule"></div><nav aria-label="Navegación administrativa"><p class="nav-caption">GESTIÓN AMBIENTAL</p>
    <a class="nav-link" href="index.php?estado=todos">▤ Todos los reportes</a><a class="nav-link" href="index.php?estado=pendiente">◷ Pendientes</a><a class="nav-link" href="index.php?estado=validado">✓ Aprobados</a><a class="nav-link" href="index.php?estado=rechazado">× Rechazados</a>
    <p class="nav-caption nav-secondary">GESTIÓN DE CUENTAS</p><a class="nav-link active" href="usuarios.php" aria-current="page">◉ Usuarios</a>
    <p class="nav-caption nav-secondary">CONSULTA</p><a class="nav-link" href="index.php#estadisticas">▥ Estadísticas</a><a class="nav-link" href="../index.php">◎ Mapa ambiental</a></nav>
    <div class="sidebar-account"><div class="account"><div class="avatar" aria-hidden="true">AD</div><div><strong><?= uh($admin['nombre']) ?></strong><small>Administrador</small></div></div><a class="logout" href="../login/logout.php">↪ Cerrar sesión</a></div>
</aside>
<main class="main" id="contenido"><header class="topbar"><span>Administración / Usuarios</span><span class="role-badge">Acceso administrador</span></header>
<div class="workspace"><div class="welcome"><div><p class="eyebrow">GESTIÓN DE CUENTAS</p><h1>Usuarios registrados</h1><p>Consulta los participantes, sus roles y su actividad de reporte.</p></div><a class="outline-button" href="index.php">Volver a reportes →</a></div>
<div class="kpi-grid user-kpis"><a class="kpi neutral" href="usuarios.php"><span class="kpi-top">Total de cuentas</span><strong><?= array_sum($counts) ?></strong><small>Todas las cuentas</small></a><a class="kpi approved" href="?rol=usuario"><span class="kpi-top">Ciudadanos</span><strong><?= $counts['usuario'] ?></strong><small>Usuarios registrados</small></a><a class="kpi pending" href="?rol=admin"><span class="kpi-top">Administradores</span><strong><?= $counts['admin'] ?></strong><small>Cuentas de gestión</small></a></div>
<?php if(is_array($flash)): ?><div class="flash <?= uh($flash['kind']) ?>" role="status"><?= uh($flash['message']) ?><?php if(isset($flash['code'])): ?><p><strong>Código de un solo uso:</strong> <code><?= uh($flash['code']) ?></code></p><?php endif; ?></div><?php endif; ?>
<section class="panel"><div class="panel-head"><div><h2>Directorio de usuarios</h2><p>Consulta, suspende o reactiva cuentas ciudadanas. Los códigos de recuperación se entregan únicamente tras verificar la identidad.</p></div><span class="results-badge"><?= $total ?> resultados</span></div>
<form method="get" class="filters user-filters"><label>Buscar<input name="q" maxlength="100" type="search" placeholder="Nombre, correo o ID" value="<?= uh($q) ?>"></label><label>Rol<select name="rol"><option value="">Todos</option><option value="usuario"<?= $role==='usuario'?' selected':'' ?>>Ciudadano</option><option value="admin"<?= $role==='admin'?' selected':'' ?>>Administrador</option></select></label><div class="filter-actions"><button class="primary-button" type="submit">Filtrar</button><a class="clear-link" href="usuarios.php">Limpiar</a></div></form>
<?php if (!$users): ?><div class="empty"><h3>No hay coincidencias</h3><p>Modifica los filtros de búsqueda.</p></div><?php else: ?>
<div class="user-table-wrap"><table class="user-table"><thead><tr><th>ID</th><th>Nombre</th><th>Correo</th><th>Rol</th><th>Registro</th><th>Reportes</th><th>Estado y acciones</th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr><td>#<?= (int)$u['id'] ?></td><td><strong><?= uh($u['nombre']) ?></strong></td><td><?= uh($u['correo']) ?></td><td><span class="status <?= $u['rol']==='admin'?'status-pendiente':'status-validado' ?>"><?= $u['rol']==='admin'?'Administrador':'Ciudadano' ?></span></td><td><?= uh($u['fecha_registro']) ?></td><td><?= (int)$u['reportes'] ?></td><td><span class="status <?= (int)$u['suspendido']?'status-rechazado':'status-validado' ?>"><?= (int)$u['suspendido']?'Suspendido':'Activo' ?></span>
<?php if($u['rol']==='usuario'): ?><div class="user-actions">
    <?php if((int)$u['suspendido']): ?><form method="post" data-confirm="¿Reactivar esta cuenta?"><input type="hidden" name="csrf_token" value="<?= uh($_SESSION['csrf_token']) ?>"><input type="hidden" name="usuario_id" value="<?= (int)$u['id'] ?>"><button class="approve-button" name="accion" value="reactivar">Reactivar</button></form>
    <?php else: ?><details class="moderation-details"><summary class="reject-button">Suspender</summary><form method="post" data-confirm="¿Suspender la cuenta y cerrar sus sesiones?"><input type="hidden" name="csrf_token" value="<?= uh($_SESSION['csrf_token']) ?>"><input type="hidden" name="usuario_id" value="<?= (int)$u['id'] ?>"><label>Motivo<textarea name="motivo" required maxlength="500" rows="3"></textarea></label><button class="reject-button" name="accion" value="suspender">Confirmar</button></form></details>
    <form method="post" data-confirm="Genera el código solo si verificaste la identidad del titular. ¿Continuar?"><input type="hidden" name="csrf_token" value="<?= uh($_SESSION['csrf_token']) ?>"><input type="hidden" name="usuario_id" value="<?= (int)$u['id'] ?>"><button class="outline-button" name="accion" value="recuperar">Código de recuperación</button></form><?php endif; ?>
</div><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php if ($pages>1): ?><nav class="pagination" aria-label="Páginas"><?php if($current>1): ?><a href="?<?= uh(http_build_query(['q'=>$q,'rol'=>$role,'pagina'=>$current-1])) ?>">← Anterior</a><?php endif; ?><span>Página <?= $current ?> de <?= $pages ?></span><?php if($current<$pages): ?><a href="?<?= uh(http_build_query(['q'=>$q,'rol'=>$role,'pagina'=>$current+1])) ?>">Siguiente →</a><?php endif; ?></nav><?php endif; ?>
</section><footer class="workspace-footer">EcoReport PA · Panel de gestión ambiental</footer></div></main></div><script src="../../js/admin-actions.js?v=1" defer></script></body></html>
