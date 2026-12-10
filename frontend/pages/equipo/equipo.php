<?php
declare(strict_types=1);
$page = 'equipo';
$title = 'Equipo';
$eyebrow = 'Universidad Tecnológica de Panamá';
$heading = 'Conoce al equipo de EcoReport PA.';
$intro = 'Estudiantes de Ingeniería de Software de la Facultad de Ingeniería de Sistemas Computacionales (FISC), comprometidos con la tecnología y el cuidado ambiental.';
$members = [
    ['María Ferrer', 'mariaafferrerv', 'MF', '20-70-7664'],
    ['Raúl', 'raulmedinaep', 'R', '8-1021-948'],
    ['Ashley Hernández', 'Tamarindoo', 'AH', '8-1021-1342'],
    ['Benjamin Romero', 'BenjaminURL', 'BR', '8-1025-1530'],
    ['Gabriel Cedeño', 'gabriel-0716', 'GC', '8-965-564'],
];
ob_start();
?>
<section class="section">
    <div class="panel team-institution">
        <p class="about-kicker">Formación académica</p><h2>Universidad Tecnológica de Panamá</h2>
        <p>Facultad de Ingeniería de Sistemas Computacionales (FISC)</p><p><strong>Carrera:</strong> Ingeniería de Software</p>
    </div>
</section>
<section class="section">
    <p class="about-kicker">Nuestro equipo</p>
    <h2>Integrantes del proyecto</h2>
    <p>EcoReport PA es el resultado del trabajo colaborativo de cinco estudiantes.</p>
    <div class="grid about-three">
    <?php foreach ($members as [$name, $github, $initials, $studentId]): ?>
        <article class="card team-card">
            <div class="avatar" aria-hidden="true"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
            <h3><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></h3>
            <?php if ($studentId !== ''): ?><p class="team-id">Cédula: <?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <a class="handle text-link" href="https://github.com/<?= rawurlencode($github) ?>" target="_blank" rel="noopener noreferrer">GitHub · @<?= htmlspecialchars($github, ENT_QUOTES, 'UTF-8') ?> ↗</a>
        </article>
    <?php endforeach; ?>
    </div>
</section>
<div class="callout"><div><h2>Un proyecto para Panamá.</h2><p>Conoce el propósito de EcoReport y sus objetivos ambientales.</p></div><a href="../acerca/acerca.php" class="button">Acerca del proyecto →</a></div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../shared/info-layout.php';
