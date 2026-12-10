<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login/login.php');
    exit;
}
require_once __DIR__ . '/../../../config/connection.php';
require_once __DIR__ . '/../shared/security.php';
if(!ecoSessionAccount($conexion)){ecoClearSession();header('Location: ../login/login.php');exit;}
$conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
require_once __DIR__ . '/../shared/moderation.php';
$adminStmt = $conexion->prepare('SELECT nombre, rol FROM usuarios WHERE id = ? LIMIT 1');
$adminStmt->execute([(int)$_SESSION['user_id']]);
$admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
if (!$admin || $admin['rol'] !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado. Esta sección requiere una cuenta administradora.');
}
header('Cache-Control: no-store');
$_SESSION['user_role'] = 'admin';
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function inputString(array $source, string $key): string {
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}
function validDate(string $value): string {
    if ($value === '') return '';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : '';
}
function panelUrl(array $filters): string {
    $query = http_build_query(array_filter($filters, static fn($v) => $v !== '' && $v !== null));
    return 'index.php' . ($query !== '' ? '?' . $query : '');
}

$states = ['pendiente' => 'Pendientes', 'validado' => 'Aprobados', 'rechazado' => 'Rechazados', 'todos' => 'Todos los reportes'];
$stateLabels = ['pendiente' => 'Pendiente', 'validado' => 'Aprobado', 'rechazado' => 'Rechazado'];
$categories = ['basura' => 'Basura', 'aire' => 'Contaminación del aire', 'agua' => 'Contaminación del agua', 'otra' => 'Otras situaciones'];
$colors = ['basura' => '#8b5a2b', 'aire' => '#72c9e8', 'agua' => '#0757c8', 'otra' => '#8b5cf6'];

$state = inputString($_GET, 'estado');
if (!isset($states[$state])) $state = 'pendiente';
$category = inputString($_GET, 'categoria');
if (!isset($categories[$category])) $category = '';
$search = inputString($_GET, 'q');
if (strlen($search) > 400) $search = '';
$from = validDate(inputString($_GET, 'desde'));
$to = validDate(inputString($_GET, 'hasta'));
$invalidRange = $from !== '' && $to !== '' && $from > $to;
$page = max(1, (int)inputString($_GET, 'pagina'));
$filters = ['estado' => $state, 'categoria' => $category, 'q' => $search, 'desde' => $from, 'hasta' => $to];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = inputString($_POST, 'csrf_token');
    $action = inputString($_POST, 'accion');
    $reportId = filter_var(inputString($_POST, 'reporte_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $reason=inputString($_POST,'motivo');
    $flash=['kind'=>'error','message'=>'La solicitud no es válida.'];
    if(!hash_equals((string)$_SESSION['csrf_token'],$token)) {
        $flash['message']='El formulario venció. Recarga la página.';
    } elseif(!ecoModerationTransition($action,$reason)) {
        $flash['message']='Para rechazar o retirar, indica un motivo de hasta 500 caracteres.';
    } elseif($reportId) {
        try {
            if(ecoModerate($conexion,(int)$reportId,(int)$_SESSION['user_id'],$action,$reason)) {
                $messages=['aprobar'=>'aprobado y publicado en el mapa.','rechazar'=>'rechazado; el ciudadano puede consultar el motivo.','retirar'=>'retirado del mapa y devuelto a revisión.'];
                $flash=['kind'=>'success','message'=>'Reporte #'.$reportId.' '.$messages[$action]];
            } else $flash['message']='El estado del reporte cambió o no permite esta acción.';
        } catch(Throwable $ex) {
            error_log($ex->getMessage());
            $flash['message']='No se pudo guardar. Comprueba que hayas aplicado database/mejoras.sql.';
        }
    }
    $_SESSION['admin_flash'] = $flash;
    header('Location: ' . panelUrl($filters), true, 303);
    exit;
}

$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

$counts = ['pendiente' => 0, 'validado' => 0, 'rechazado' => 0];
foreach ($conexion->query('SELECT estado, COUNT(*) AS total FROM reportes GROUP BY estado')->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($counts[$row['estado']])) $counts[$row['estado']] = (int)$row['total'];
}
$total = array_sum($counts);
$stats = array_fill_keys(array_keys($categories), 0);
foreach ($conexion->query("SELECT categoria, COUNT(*) AS total FROM reportes WHERE estado = 'validado' GROUP BY categoria")->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($stats[$row['categoria']])) $stats[$row['categoria']] = (int)$row['total'];
}
$approvedTotal = array_sum($stats);
$months=[];
$today=new DateTimeImmutable('first day of this month');
for($i=5;$i>=0;$i--) $months[$today->modify('-'.$i.' months')->format('Y-m')]=array_fill_keys(array_keys($categories),0);
$monthStmt=$conexion->prepare("SELECT DATE_FORMAT(fecha,'%Y-%m') mes,categoria,COUNT(*) total FROM reportes WHERE fecha>=? GROUP BY DATE_FORMAT(fecha,'%Y-%m'),categoria");
$monthStmt->execute([array_key_first($months).'-01 00:00:00']);
foreach($monthStmt->fetchAll(PDO::FETCH_ASSOC) as $row) if(isset($months[$row['mes']][$row['categoria']])) $months[$row['mes']][$row['categoria']]=(int)$row['total'];
$monthMax=max(1,...array_map('array_sum',array_values($months)));

$where = [];
$args = [];
if ($state !== 'todos') { $where[] = 'r.estado = ?'; $args[] = $state; }
if ($category !== '') { $where[] = 'r.categoria = ?'; $args[] = $category; }
if ($search !== '') {
    $where[] = '(CAST(r.id AS CHAR) LIKE ? OR r.descripcion LIKE ? OR u.nombre LIKE ? OR u.correo LIKE ?)';
    $pattern = '%' . $search . '%';
    array_push($args, $pattern, $pattern, $pattern, $pattern);
}
if ($from !== '') { $where[] = 'r.fecha >= ?'; $args[] = $from . ' 00:00:00'; }
if ($to !== '') { $where[] = 'r.fecha < DATE_ADD(?, INTERVAL 1 DAY)'; $args[] = $to . ' 00:00:00'; }
$fromSql = ' FROM reportes r JOIN usuarios u ON u.id = r.usuario_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
$selectSql='SELECT r.id,r.categoria,r.descripcion,r.foto,r.lat,r.lng,r.estado,r.fecha,u.nombre AS usuario_nombre,u.correo,m.accion AS decision,m.motivo,m.fecha AS fecha_decision';
$reportFrom=' FROM reportes r JOIN usuarios u ON u.id=r.usuario_id LEFT JOIN moderacion_reportes m ON m.id=(SELECT MAX(mm.id) FROM moderacion_reportes mm WHERE mm.reporte_id=r.id)'.($where?' WHERE '.implode(' AND ',$where):'');
if(inputString($_GET,'exportar')==='csv') {
    if($invalidRange){http_response_code(400);exit('Rango inválido.');}
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="ecoreport-reportes.csv"');
    header('X-Content-Type-Options: nosniff');
    $csv=fopen('php://output','wb');
    fwrite($csv,"\xEF\xBB\xBF");
    fputcsv($csv,['ID','Categoría','Descripción','Latitud','Longitud','Estado','Fecha','Última decisión','Motivo','Fecha de revisión'],',','"','');
    $export=$conexion->prepare($selectSql.$reportFrom.' ORDER BY r.fecha DESC,r.id DESC');
    $export->execute($args);
    while($r=$export->fetch(PDO::FETCH_ASSOC)) fputcsv($csv,[$r['id'],ecoCsvCell($categories[$r['categoria']]??$r['categoria']),ecoCsvCell($r['descripcion']),(float)$r['lat'],(float)$r['lng'],ecoCsvCell($stateLabels[$r['estado']]??$r['estado']),$r['fecha'],ecoCsvCell($r['decision']??''),ecoCsvCell($r['motivo']??''),$r['fecha_decision']??''],',','"','');
    fclose($csv);exit;
}
$perPage = 10;
$matching = 0;
$reports = [];
$pages = 1;
if (!$invalidRange) {
    $countStmt = $conexion->prepare('SELECT COUNT(*)' . $fromSql);
    $countStmt->execute($args);
    $matching = (int)$countStmt->fetchColumn();
    $pages = max(1, (int)ceil($matching / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $listStmt=$conexion->prepare($selectSql.$reportFrom.' ORDER BY r.fecha DESC,r.id DESC LIMIT '.$perPage.' OFFSET '.$offset);
    $listStmt->execute($args);
    $reports = $listStmt->fetchAll(PDO::FETCH_ASSOC);
}

$activeFilters = $category !== '' || $search !== '' || $from !== '' || $to !== '';
$initials = strtoupper(substr((string)$admin['nombre'], 0, 1));
$cards = [
    ['todos', 'Reportes totales', $total, 'Todos los registros', 'neutral', '▤'],
    ['pendiente', 'Pendientes', $counts['pendiente'], 'Por revisar', 'pending', '◷'],
    ['validado', 'Aprobados', $counts['validado'], 'Visibles en el mapa', 'approved', '✓'],
    ['rechazado', 'Rechazados', $counts['rechazado'], 'No publicados', 'rejected', '×'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel de administración | EcoReport PA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/admin.css?v=4">
</head>
<body>
<a class="skip-link" href="#contenido">Ir al contenido</a>
<div class="admin-shell">
    <aside class="sidebar">
        <a class="brand" href="index.php">
            <img src="../../assets/imgs/logotipo.png" width="46" height="46" alt="">
            <span><strong>EcoReport <em>PA</em></strong><small>Administración</small></span>
        </a>
        <div class="sidebar-rule"></div>
        <nav aria-label="Navegación administrativa">
            <p class="nav-caption">GESTIÓN AMBIENTAL</p>
            <a class="nav-link <?= $state === 'todos' ? 'active' : '' ?>" href="?estado=todos"<?= $state === 'todos' ? ' aria-current="page"' : '' ?>><span aria-hidden="true">▤</span> Todos los reportes</a>
            <a class="nav-link <?= $state === 'pendiente' ? 'active' : '' ?>" href="?estado=pendiente"<?= $state === 'pendiente' ? ' aria-current="page"' : '' ?>><span aria-hidden="true">◷</span> Pendientes <b><?= $counts['pendiente'] ?></b></a>
            <a class="nav-link <?= $state === 'validado' ? 'active' : '' ?>" href="?estado=validado"<?= $state === 'validado' ? ' aria-current="page"' : '' ?>><span aria-hidden="true">✓</span> Aprobados</a>
            <a class="nav-link <?= $state === 'rechazado' ? 'active' : '' ?>" href="?estado=rechazado"<?= $state === 'rechazado' ? ' aria-current="page"' : '' ?>><span aria-hidden="true">×</span> Rechazados</a>
            <p class="nav-caption nav-secondary">GESTIÓN DE CUENTAS</p>
            <a class="nav-link" href="usuarios.php"><span aria-hidden="true">◉</span> Usuarios</a>
            <p class="nav-caption nav-secondary">CONSULTA</p>
            <a class="nav-link" href="#estadisticas"><span aria-hidden="true">▥</span> Estadísticas</a>
            <a class="nav-link" href="../index.php"><span aria-hidden="true">◎</span> Mapa ambiental <span class="nav-arrow" aria-hidden="true">↗</span></a>
        </nav>
        <div class="sidebar-account">
            <div class="account"><div class="avatar" aria-hidden="true">AD</div><div><strong><?= h($admin['nombre']) ?></strong><small>Administrador</small></div></div>
            <a class="logout" href="../login/logout.php"><span aria-hidden="true">↪</span> Cerrar sesión</a>
        </div>
    </aside>
    <main class="main" id="contenido">
        <header class="topbar"><span>Administración <span class="separator">/</span> Reportes</span><span class="role-badge"><span aria-hidden="true"></span> Acceso administrador</span></header>
        <div class="workspace">
            <div class="welcome">
                <div><p class="eyebrow">CENTRO DE CONTROL AMBIENTAL</p><h1>Gestión de reportes</h1><p>Supervisa las observaciones ciudadanas y controla su publicación.</p></div>
                <a class="outline-button" href="../index.php">Ver mapa ambiental <span aria-hidden="true">↗</span></a>
            </div>
            <?php if (is_array($flash)): ?>
                <div class="flash <?= ($flash['kind'] ?? '') === 'success' ? 'success' : 'error' ?>" role="status"><?= h($flash['message'] ?? '') ?></div>
            <?php endif; ?>
            <section class="kpi-grid" aria-label="Indicadores generales">
                <?php foreach ($cards as [$key, $label, $number, $detail, $theme, $symbol]): ?>
                    <a class="kpi <?= h($theme) ?><?= $state === $key ? ' selected' : '' ?>" href="<?= h(panelUrl(['estado' => $key])) ?>">
                        <div class="kpi-top"><span><?= h($label) ?></span><span class="kpi-icon" aria-hidden="true"><?= h($symbol) ?></span></div>
                        <strong><?= (int)$number ?></strong><small><?= h($detail) ?></small>
                    </a>
                <?php endforeach; ?>
            </section>

            <section class="panel stats" id="estadisticas" aria-labelledby="stats-title">
                <div class="panel-head">
                    <div><p class="eyebrow">PANORAMA AMBIENTAL</p><h2 id="stats-title">Contaminación reportada</h2><p>Distribución de los reportes aprobados por categoría.</p></div>
                    <span class="stats-total"><strong><?= $approvedTotal ?></strong> publicados</span>
                </div>
                <?php if ($approvedTotal === 0): ?><p class="stats-empty">Todavía no hay reportes aprobados. Las estadísticas se actualizarán cuando publiques el primero.</p><?php endif; ?>
                <div class="bar-grid">
                    <?php foreach ($categories as $key => $label): $pct = $approvedTotal ? round($stats[$key] * 100 / $approvedTotal, 1) : 0; ?>
                        <div class="bar-item">
                            <div class="bar-label"><span><i style="background:<?= h($colors[$key]) ?>" aria-hidden="true"></i><?= h($label) ?></span><strong><?= $stats[$key] ?> <small>(<?= h($pct) ?>%)</small></strong></div>
                            <div class="bar-track" aria-hidden="true"><div style="width:<?= h($pct) ?>%;background:<?= h($colors[$key]) ?>"></div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="panel monthly-panel" aria-labelledby="monthly-title">
                <div class="panel-head"><div><p class="eyebrow">EVOLUCIÓN DE LA PARTICIPACIÓN</p><h2 id="monthly-title">Reportes por mes y categoría</h2><p>Envíos registrados en los últimos seis meses, de todos los estados. No mide la resolución de incidentes.</p></div></div>
                <div class="month-chart"><?php foreach($months as $month=>$values): ?><div class="month-row"><strong><?= h($month) ?></strong><div class="month-track" aria-hidden="true"><?php foreach($values as $cat=>$value): if($value>0): ?><span style="width:<?= h(round($value*100/$monthMax,3)) ?>%;background:<?= h($colors[$cat]) ?>"></span><?php endif; endforeach; ?></div><span><?= array_sum($values) ?></span></div><?php endforeach; ?></div>
                <div class="user-table-wrap"><table class="user-table month-table"><thead><tr><th>Mes</th><?php foreach($categories as $label): ?><th><?= h($label) ?></th><?php endforeach; ?><th>Total</th></tr></thead><tbody><?php foreach($months as $month=>$values): ?><tr><td><?= h($month) ?></td><?php foreach($values as $value): ?><td><?= $value ?></td><?php endforeach; ?><td><?= array_sum($values) ?></td></tr><?php endforeach; ?></tbody></table></div>
            </section>
            <section class="panel reports-panel" id="reportes" aria-labelledby="reports-title">
                <div class="panel-head">
                    <div><p class="eyebrow">MODERACIÓN</p><h2 id="reports-title"><?= h($states[$state]) ?></h2><p>Consulta los detalles y las evidencias de cada reporte.</p></div>
                    <div class="panel-tools"><span class="results-badge"><?= $matching ?> <?= $matching === 1 ? 'resultado' : 'resultados' ?></span><?php if(!$invalidRange): ?><a class="outline-button" href="<?= h(panelUrl($filters+['exportar'=>'csv'])) ?>">Descargar CSV ↓</a><?php endif; ?></div>
                </div>
                <nav class="tabs" aria-label="Estado del reporte">
                    <?php foreach (['pendiente','validado','rechazado','todos'] as $key): ?>
                        <a class="<?= $state === $key ? 'active' : '' ?>" href="<?= h(panelUrl(array_replace($filters, ['estado' => $key]))) ?>"<?= $state === $key ? ' aria-current="page"' : '' ?>><?= h($key === 'todos' ? 'Todos' : $states[$key]) ?> <span><?= $key === 'todos' ? $total : $counts[$key] ?></span></a>
                    <?php endforeach; ?>
                </nav>
                <form class="filters" method="get" action="index.php">
                    <input type="hidden" name="estado" value="<?= h($state) ?>">
                    <label class="search-field">Buscar <input type="search" name="q" value="<?= h($search) ?>" maxlength="100" placeholder="ID, descripción o usuario"></label>
                    <label>Categoría <select name="categoria"><option value="">Todas</option><?php foreach ($categories as $key => $label): ?><option value="<?= h($key) ?>"<?= $category === $key ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
                    <label>Desde <input type="date" name="desde" value="<?= h($from) ?>"></label>
                    <label>Hasta <input type="date" name="hasta" value="<?= h($to) ?>"></label>
                    <div class="filter-actions"><button type="submit" class="primary-button">Filtrar</button><?php if ($activeFilters): ?><a href="<?= h(panelUrl(['estado' => $state])) ?>" class="clear-link">Limpiar</a><?php endif; ?></div>
                </form>
                <?php if ($invalidRange): ?>
                    <p class="flash error" role="alert">La fecha inicial no puede ser posterior a la fecha final.</p>
                <?php elseif (!$reports): ?>
                    <div class="empty"><div class="empty-icon" aria-hidden="true">✓</div><h3><?= $activeFilters ? 'No hay coincidencias' : ($state === 'pendiente' ? 'Estás al día' : 'No hay reportes en esta sección') ?></h3><p><?= $activeFilters ? 'Prueba otros filtros o limpia la búsqueda.' : ($state === 'pendiente' ? 'Los nuevos reportes aparecerán aquí para que puedas revisarlos.' : 'Los reportes aparecerán cuando exista actividad en este estado.') ?></p></div>
                <?php else: ?>
                    <div class="report-list">
                    <?php foreach ($reports as $r):
                        $reportState = (string)$r['estado'];
                        $reportCat = (string)$r['categoria'];
                        $photo = (string)$r['foto'];
                        $hasPhoto = preg_match('~^storage/reportes/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$~iD', $photo) && is_file(dirname(__DIR__, 2) . '/' . $photo);
                        $photoUrl = '../reports/foto.php?id=' . (int)$r['id'];
                        $mapUrl = '../index.php?' . http_build_query(['lat' => $r['lat'], 'lng' => $r['lng']]);
                    ?>
                        <article class="report">
                            <?php if ($hasPhoto): ?>
                                <a class="photo" href="<?= h($photoUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Ampliar fotografía del reporte <?= (int)$r['id'] ?>"><img src="<?= h($photoUrl) ?>" alt="Evidencia ambiental del reporte <?= (int)$r['id'] ?>" loading="lazy"><span>Ampliar imagen ↗</span></a>
                            <?php else: ?>
                                <div class="photo missing"><span>Sin imagen disponible</span></div>
                            <?php endif; ?>
                            <div class="report-body">
                                <div class="report-top"><div class="report-tags"><span class="report-id">#<?= (int)$r['id'] ?></span><span class="category-tag"><i style="background:<?= h($colors[$reportCat] ?? '#789') ?>" aria-hidden="true"></i><?= h($categories[$reportCat] ?? $reportCat) ?></span></div><span class="status status-<?= h($reportState) ?>"><?= h($stateLabels[$reportState] ?? $reportState) ?></span></div>
                                <h3><?= h($r['descripcion']) ?></h3>
                                <div class="report-meta"><div><small>Reportado por</small><strong><?= h($r['usuario_nombre']) ?></strong><span><?= h($r['correo']) ?></span></div><div><small>Fecha del reporte</small><strong><?= h($r['fecha']) ?></strong></div></div>
                                <?php if(!empty($r['decision'])): ?><p class="moderation-note"><strong>Última decisión:</strong> <?= h(['aprobar'=>'Aprobado','rechazar'=>'Rechazado','retirar'=>'Retirado para nueva revisión'][$r['decision']]??$r['decision']) ?> · <?= h($r['fecha_decision']) ?><?php if(!empty($r['motivo'])): ?><br><strong>Motivo:</strong> <?= h($r['motivo']) ?><?php endif; ?></p><?php endif; ?>
                                <div class="report-bottom">
                                    <a class="location-link" href="<?= h($mapUrl) ?>"><span aria-hidden="true">◎</span><span>Ver ubicación <small><?= h($r['lat']) ?>, <?= h($r['lng']) ?></small></span></a>
                                    <?php if($reportState==='pendiente'): ?>
                                        <div class="moderation">
                                            <form method="post" action="<?= h(panelUrl($filters)) ?>" data-confirm="¿Aprobar y publicar este reporte?">
                                                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="reporte_id" value="<?= (int)$r['id'] ?>"><button type="submit" class="approve-button" name="accion" value="aprobar">✓ Aprobar</button>
                                            </form>
                                            <details class="moderation-details"><summary class="reject-button">Rechazar</summary><form method="post" action="<?= h(panelUrl($filters)) ?>" data-confirm="¿Rechazar este reporte y comunicar el motivo?">
                                                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="reporte_id" value="<?= (int)$r['id'] ?>"><label>Motivo del rechazo<textarea name="motivo" required maxlength="500" rows="3" placeholder="Explica por qué no puede publicarse."></textarea></label><button class="reject-button" type="submit" name="accion" value="rechazar">Confirmar rechazo</button>
                                            </form></details>
                                        </div>
                                    <?php elseif($reportState==='validado'): ?>
                                        <details class="moderation-details"><summary class="reject-button">Retirar del mapa</summary><form method="post" action="<?= h(panelUrl($filters)) ?>" data-confirm="¿Retirar el reporte y devolverlo a revisión?">
                                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="reporte_id" value="<?= (int)$r['id'] ?>"><label>Motivo del retiro<textarea name="motivo" required maxlength="500" rows="3"></textarea></label><button class="reject-button" type="submit" name="accion" value="retirar">Confirmar retiro</button>
                                        </form></details>
                                    <?php else: ?><span class="reviewed">Revisión completada</span><?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    </div>
                    <?php if ($pages > 1): ?>
                        <nav class="pagination" aria-label="Páginas de resultados">
                            <?php if ($page > 1): ?><a href="<?= h(panelUrl($filters + ['pagina' => $page - 1])) ?>">← Anterior</a><?php endif; ?>
                            <span>Página <?= $page ?> de <?= $pages ?></span>
                            <?php if ($page < $pages): ?><a href="<?= h(panelUrl($filters + ['pagina' => $page + 1])) ?>">Siguiente →</a><?php endif; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
            <footer class="workspace-footer">EcoReport PA <span>·</span> Panel de gestión ambiental</footer>
        </div>
    </main>
</div>
<script src="../../js/admin-actions.js?v=1" defer></script>
</body>
</html>
