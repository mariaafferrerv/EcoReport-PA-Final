<?php
declare(strict_types=1);
require __DIR__ . '/../shared/citizen-auth.php';
$page = 'mis-reportes';
$title = 'Mis reportes';
$eyebrow = 'Mi participación ambiental';
$heading = 'Mis reportes ambientales';
$intro = 'Consulta tus observaciones y conoce su estado de revisión. Un reporte aprobado no significa que el incidente esté resuelto.';
$labels = ['pendiente'=>'Pendiente', 'validado'=>'Aprobado', 'rechazado'=>'Rechazado'];
$cats = ['basura'=>'Basura', 'aire'=>'Aire', 'agua'=>'Agua', 'otra'=>'Otros'];
$counts = array_fill_keys(array_keys($labels), 0);
$stmt = $conexion->prepare('SELECT estado, COUNT(*) AS total FROM reportes WHERE usuario_id = ? GROUP BY estado');
$stmt->execute([(int)$citizen['id']]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) if (isset($counts[$row['estado']])) $counts[$row['estado']] = (int)$row['total'];
$filter = citizenInput($_GET, 'estado');
if (!isset($labels[$filter])) $filter = '';
$total = $filter === '' ? array_sum($counts) : $counts[$filter];
$perPage = 12;
$pages = max(1, (int)ceil($total / $perPage));
$currentPage = min($pages, max(1, (int)citizenInput($_GET, 'pagina')));
$offset = ($currentPage - 1) * $perPage;
$sql = 'SELECT r.id,r.categoria,r.descripcion,r.lat,r.lng,r.estado,r.fecha,m.accion AS decision,m.motivo,m.fecha AS fecha_decision FROM reportes r LEFT JOIN moderacion_reportes m ON m.id=(SELECT MAX(mm.id) FROM moderacion_reportes mm WHERE mm.reporte_id=r.id) WHERE r.usuario_id = ?';
$args = [(int)$citizen['id']];
if ($filter !== '') { $sql .= ' AND r.estado = ?'; $args[] = $filter; }
$stmt = $conexion->prepare($sql . ' ORDER BY r.fecha DESC,r.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
$stmt->execute($args);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
ob_start();
?>
<div class="citizen-kpis">
    <a class="card" href="reportes.php"<?= $filter === '' ? ' aria-current="page"' : '' ?>><small>Todos</small><strong><?= array_sum($counts) ?></strong></a>
    <?php foreach ($labels as $key=>$label): ?><a class="card" href="?estado=<?= citizenEscape($key) ?>"<?= $filter === $key ? ' aria-current="page"' : '' ?>><small><?= citizenEscape($label) ?></small><strong><?= $counts[$key] ?></strong></a><?php endforeach; ?>
</div>
<div class="account-intro"><div><h2><?= $filter === '' ? 'Historial de reportes' : citizenEscape($labels[$filter]) ?></h2><p><?= $total ?> <?= $total === 1 ? 'reporte' : 'reportes' ?></p></div><a class="button" href="../index.php#mapa-container">Crear reporte →</a></div>
<?php if (!$reports): ?><div class="panel citizen-empty"><h3>No hay reportes en esta sección</h3><p>Tus reportes se mostrarán aquí después de enviarlos.</p><a class="text-link" href="../index.php">Ir al mapa</a></div><?php endif; ?>
<div class="grid about-three">
<?php foreach ($reports as $r): ?>
    <article class="card citizen-report">
        <a href="../reports/foto.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener noreferrer"><img loading="lazy" src="../reports/foto.php?id=<?= (int)$r['id'] ?>" alt="Fotografía del reporte <?= (int)$r['id'] ?>"></a>
        <div class="citizen-report-body"><div class="citizen-report-head"><span>#<?= (int)$r['id'] ?> · <?= citizenEscape($cats[$r['categoria']] ?? $r['categoria']) ?></span><span class="citizen-state state-<?= citizenEscape($r['estado']) ?>"><?= citizenEscape($labels[$r['estado']] ?? $r['estado']) ?></span></div>
            <h3><?= citizenEscape($r['descripcion']) ?></h3><p><?= citizenEscape($r['fecha']) ?></p><p>Ubicación: <?= citizenEscape($r['lat']) ?>, <?= citizenEscape($r['lng']) ?></p>
            <?php if(!empty($r['motivo'])): ?><div class="citizen-review-note"><strong><?= $r['decision']==='retirar'?'Motivo del retiro temporal':'Motivo de rechazo' ?></strong><p><?= citizenEscape($r['motivo']) ?></p><small><?= citizenEscape($r['fecha_decision']) ?></small></div><?php endif; ?>
            <?php if ($r['estado'] === 'validado'): ?><a class="text-link" href="../index.php?<?= citizenEscape(http_build_query(['lat'=>$r['lat'],'lng'=>$r['lng']])) ?>">Ver en el mapa →</a><?php elseif ($r['estado'] === 'pendiente'): ?><p>En espera de revisión administrativa.</p><?php else: ?><p>No autorizado para su publicación.</p><?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</div>
<?php if ($pages > 1): ?><nav class="account-pagination" aria-label="Paginación de reportes"><?php if ($currentPage > 1): ?><a href="?<?= citizenEscape(http_build_query(['estado'=>$filter,'pagina'=>$currentPage-1])) ?>">← Anterior</a><?php endif; ?><span>Página <?= $currentPage ?> de <?= $pages ?></span><?php if ($currentPage < $pages): ?><a href="?<?= citizenEscape(http_build_query(['estado'=>$filter,'pagina'=>$currentPage+1])) ?>">Siguiente →</a><?php endif; ?></nav><?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../shared/info-layout.php';
