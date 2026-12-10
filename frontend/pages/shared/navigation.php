<?php
declare(strict_types=1);
// El layout establece $navBase ('', '../') y $navCurrent antes de incluir este componente.
$navLoggedIn = isset($_SESSION['user_id']);
$navAdmin = $navLoggedIn && ($_SESSION['user_role'] ?? '') === 'admin';
$navEscape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$navLinks = $navAdmin
    ? ['admin' => ['Panel de administración', 'admin/index.php'], 'inicio' => ['Mapa de reportes', 'index.php']]
    : ['inicio' => ['Mapa', 'index.php'], 'acerca' => ['Acerca de', 'acerca/acerca.php'], 'legal' => ['Legal', 'legal/legal.php'], 'equipo' => ['Equipo', 'equipo/equipo.php']];
$navAccountLinks = [
    'perfil' => ['Mi perfil', 'usuario/perfil.php', 'profile'],
    'mis-reportes' => ['Mis reportes', 'usuario/reportes.php', 'reports'],
    'mapa' => ['Mapa ambiental', 'index.php', 'map'],
];
$navName = trim((string)($_SESSION['user_name'] ?? ''));
?>
<nav class="eco-header__nav main-nav eco-navigation" aria-label="Navegación principal">
    <?php foreach ($navLinks as $navKey => [$navLabel, $navPath]): ?>
        <a class="eco-header__team eco-nav-link" href="<?= $navEscape($navBase . $navPath) ?>"<?= $navCurrent === $navKey ? ' aria-current="page"' : '' ?>><?= $navEscape($navLabel) ?></a>
    <?php endforeach; ?>
    <?php if (!$navLoggedIn): ?>
        <a class="eco-header__access nav-access eco-nav-access" href="<?= $navEscape($navBase . 'login/login.php') ?>">Acceder <span aria-hidden="true">→</span></a>
    <?php elseif ($navAdmin): ?>
        <a class="eco-header__access nav-access eco-nav-access" href="<?= $navEscape($navBase . 'login/logout.php') ?>">Cerrar sesión</a>
    <?php else: ?>
        <details class="account-menu" data-account-menu>
            <summary class="account-menu-trigger">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span>Mi perfil</span>
                <svg class="account-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="account-menu-panel">
                <div class="account-menu-heading">
                    <span class="account-menu-avatar" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg></span>
                    <div><strong><?= $navEscape($navName !== '' ? $navName : 'Mi cuenta') ?></strong><small>Cuenta ciudadana</small></div>
                </div>
                <div class="account-menu-links">
                    <?php foreach ($navAccountLinks as $accountKey => [$accountLabel, $accountPath, $accountIcon]): ?>
                        <a class="account-item" href="<?= $navEscape($navBase . $accountPath) ?>"<?= $navCurrent === $accountKey ? ' aria-current="page"' : '' ?>>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <?php if ($accountIcon === 'profile'): ?><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>
                                <?php elseif ($accountIcon === 'reports'): ?><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>
                                <?php else: ?><path d="M12 21s7-6.1 7-12a7 7 0 0 0-14 0c0 5.9 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/>
                                <?php endif; ?>
                            </svg>
                            <span><?= $navEscape($accountLabel) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="account-menu-bottom">
                    <a class="account-item account-logout" href="<?= $navEscape($navBase . 'login/logout.php') ?>">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17H5V7h5M10 12h11m-4-4 4 4-4 4"/></svg>
                        <span>Cerrar sesión</span>
                    </a>
                </div>
            </div>
        </details>
    <?php endif; ?>
</nav>
