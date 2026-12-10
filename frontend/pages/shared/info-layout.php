<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if(isset($_SESSION['user_id'])){
    require_once __DIR__ . '/../../../config/connection.php';
    require_once __DIR__ . '/security.php';
    ecoRefreshSession($conexion);
}
$authenticated = isset($_SESSION['user_id']);
$isAdmin = $authenticated && ($_SESSION['user_role'] ?? '') === 'admin';
if ($isAdmin) {
    header('Location: ../admin/index.php');
    exit;
}
$links = [
    'inicio' => ['Mapa', '../index.php'],
    'acerca' => ['Acerca de', '../acerca/acerca.php'],
    'legal' => ['Legal', '../legal/legal.php'],
    'equipo' => ['Equipo', '../equipo/equipo.php'],
];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($title) ?> | EcoReport PA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/informacion.css?v=3">
    <link rel="stylesheet" href="../../css/navigation.css?v=2">
</head>
<body>
<a class="skip-link" href="#contenido">Ir al contenido</a>
<header class="eco-header info-header">
    <div class="header-inner">
        <a href="../index.php" class="brand">
            <img src="../../assets/imgs/logotipo.png" alt="" width="55" height="55">
            <span><strong>EcoReport <em>PA</em></strong><small>Participación ciudadana y ambiente</small></span>
        </a>
        <?php
        $navBase = '../';
        $navCurrent = $page;
        require __DIR__ . '/navigation.php';
        ?>
    </div>
</header>
<main id="contenido">
    <section class="hero" aria-labelledby="page-title">
        <div class="shell hero-inner">
            <nav class="breadcrumb" aria-label="Ruta de navegación"><a href="../index.php">Inicio</a><span aria-hidden="true"> / </span><span aria-current="page"><?= $escape($title) ?></span></nav>
            <p class="eyebrow"><?= $escape($eyebrow) ?></p>
            <h1 id="page-title"><?= $escape($heading) ?></h1>
            <p class="hero-intro"><?= $escape($intro) ?></p>
        </div>
    </section>
    <div class="shell content">
        <?= $content /* HTML estático definido en las páginas de información. */ ?>
        <div class="back-row"><a class="text-link" href="../index.php">← Volver al mapa ambiental</a></div>
    </div>
</main>
<footer class="eco-footer">
    <div class="shell footer-grid">
        <div class="footer-brand">
            <a class="brand" href="../index.php"><img src="../../assets/imgs/logotipo.png" alt="" width="48" height="48"><span><strong>EcoReport <em>PA</em></strong></span></a>
            <p>Una plataforma orientada a fomentar la participación ciudadana y el cuidado del ambiente en Panamá.</p>
        </div>
        <nav aria-label="Navegación del pie de página">
            <h2>Navegación</h2>
            <?php foreach ($links as [$label, $href]): ?>
                <a href="<?= $escape($href) ?>"><?= $escape($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <nav aria-label="Plataforma">
            <h2>Plataforma</h2>
            <a href="../index.php#mapa-container">Mapa ambiental</a>
            <?php if ($isAdmin): ?><a href="../admin/index.php">Últimos reportes</a><?php endif; ?>
            <?php if ($authenticated): ?>
                <a href="../usuario/perfil.php">Mi perfil</a>
                <a href="../usuario/reportes.php">Mis reportes</a>
                <a href="../login/logout.php">Cerrar sesión</a>
            <?php else: ?><a href="../login/login.php">Acceder</a><?php endif; ?>
        </nav>
    </div>
    <div class="shell footer-bottom"><span>© <?= date('Y') ?> EcoReport PA</span><span><span class="country-dot" aria-hidden="true"></span> Panamá</span></div>
</footer>
<script src="../../js/navigation.js?v=1" defer></script>
</body>
</html>
