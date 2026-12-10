<?php
session_start();
if(isset($_SESSION['user_id'])){
    require_once __DIR__ . '/../../config/connection.php';
    require_once __DIR__ . '/shared/security.php';
    ecoRefreshSession($conexion);
}
$nombreUsuario = $_SESSION['user_name'] ?? '';
$estaAutenticado = isset($_SESSION['user_id']);
$rolUsuario = $_SESSION['user_role'] ?? '';
$esAdmin = $estaAutenticado && $rolUsuario === 'admin';
$rutaFrontend = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
if ($rutaFrontend === '') { $rutaFrontend = '/'; }
if (!isset($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$flashReporte = $_SESSION['flash_reporte'] ?? null;
unset($_SESSION['flash_reporte']);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>EcoReport PA | Mapa ambiental</title>

    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <!-- Fuente Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        /* =====================================
           CONFIGURACIÓN GENERAL
        ===================================== */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f4f8f5;
            overflow-x: hidden;
        }


        /* =====================================
           ENCABEZADO PRINCIPAL
        ===================================== */

        .eco-header {
            position: relative;
            z-index: 1000;

            width: 100%;
            min-height: 82px;
            padding: 10px 55px;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;

            background: rgba(79, 163, 101, 0.76);

            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);

            border-bottom: 1px solid rgba(255, 255, 255, 0.18);

            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.16);

            overflow: visible;
        }


        /* =====================================
           BRILLO ANIMADO DEL ENCABEZADO
        ===================================== */

        .eco-header::after {
            content: "";

            position: absolute;
            top: -100%;
            left: -35%;

            width: 25%;
            height: 300%;

            background: linear-gradient(
                90deg,
                transparent,
                rgba(255, 255, 255, 0.17),
                transparent
            );

            transform: rotate(25deg);
            pointer-events: none;

            animation: header-shine 8s ease-in-out infinite;
        }

        @keyframes header-shine {
            0%, 65% {
                left: -35%;
            }

            100% {
                left: 125%;
            }
        }


        /* =====================================
           IDENTIDAD Y LOGOTIPO
        ===================================== */

        .eco-header__brand {
            display: flex;
            align-items: center;
            gap: 13px;

            min-width: 0;
            flex: 1;

            position: relative;
            z-index: 2;
        }

        .eco-header__logo {
            width: 55px;
            height: 55px;

            object-fit: contain;
            flex-shrink: 0;

            filter: drop-shadow(0 3px 5px rgba(0, 0, 0, 0.30));

            transition: transform 0.3s ease;
        }

        .eco-header__logo:hover {
            transform: scale(1.12);
        }


        /* =====================================
           NOMBRE ECORREPORT PA
        ===================================== */

        .eco-header__identity {
            display: flex;
            flex-direction: column;
            gap: 4px;

            min-width: 0;
        }

        .eco-header__name {
            display: inline-block;
            width: fit-content;

            color: #ffffff;

            font-size: 21px;
            font-weight: 800;
            letter-spacing: -0.7px;

            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);

            transition: transform 0.3s ease;
            transform-origin: left center;
        }

        .eco-header__name:hover {
            transform: scale(1.07);
        }

        .eco-header__name .pa {
            color: #205B35;
        }


        /* =====================================
           EFECTO TYPING
        ===================================== */

        .eco-header__tagline {
            display: flex;
            align-items: center;

            min-height: 19px;

            color: #ffffff;

            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.1px;
        }

        #typing-text {
            display: inline-block;
            white-space: nowrap;
        }

        #typing-cursor {
            display: inline-block;

            width: 2px;
            height: 14px;

            margin-left: 3px;

            background: #ffffff;

            animation: cursor-blink 0.75s steps(2, start) infinite;
        }

        @keyframes cursor-blink {
            to {
                visibility: hidden;
            }
        }


        /* =====================================
           NAVEGACIÓN
        ===================================== */

        .eco-header__nav {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 32px;

            flex: 0 0 auto;
            flex-shrink: 0;

            position: relative;
            z-index: 3;
        }


        /* =====================================
           ENLACES DEL ENCABEZADO
        ===================================== */

        .eco-header__about,
        .eco-header__legal,
        .eco-header__team {

            display: inline-block;

            color: #ffffff;

            font-size: 16px;
            font-weight: 700;

            text-decoration: none;
            white-space: nowrap;

            transition: opacity 0.25s ease;
        }

        .eco-header__about:hover,
        .eco-header__legal:hover,
        .eco-header__team:hover {
            opacity: 0.75;
        }


        /* =====================================
           BOTÓN ACCEDER
        ===================================== */

        .eco-header__access {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;

            flex-shrink: 0;

            padding: 12px 25px;

            border-radius: 50px;
            border: 2px solid #F4D35E;

            background: #193A4B;
            color: #F4D35E;

            font-family: inherit;
            font-size: 14px;
            font-weight: 800;

            text-decoration: none;
            white-space: nowrap;

            box-shadow: none;

            transition:
                transform 0.3s ease,
                background 0.3s ease,
                color 0.3s ease;
        }

        .eco-header__access:hover {
            transform: scale(1.07);

            background: #F4D35E;
            color: #193A4B;

            box-shadow: none;
        }

        .eco-header__access svg {
            width: 16px;
            height: 16px;

            transition: transform 0.3s ease;
        }

        .eco-header__access:hover svg {
            transform: translateX(3px);
        }


        /* =====================================
           MAPA
        ===================================== */

        #mapa-container {
            width: 100%;
            height: calc(100vh - 82px);
        }

        #mapa {
            width: 100%;
            height: 100%;
        }


        /* =====================================
           FOOTER PRINCIPAL
        ===================================== */

        .eco-footer {
            position: relative;

            width: 100%;

            background: linear-gradient(
                135deg,
                #142B43 0%,
                #1B3853 55%,
                #203F5C 100%
            );

            color: #ffffff;

            padding: 48px 55px 22px;

            overflow: hidden;
        }

        .eco-footer__content {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;

            gap: 70px;

            max-width: 1400px;
            margin: 0 auto;

            padding-bottom: 38px;
        }


        /* =====================================
           IDENTIDAD DEL FOOTER
        ===================================== */

        .eco-footer__brand {
            display: flex;
            flex-direction: column;

            max-width: 380px;
            gap: 15px;
        }

        .eco-footer__brand-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .eco-footer__logo {
            width: 48px;
            height: 48px;

            object-fit: contain;

            filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.3));
        }

        .eco-footer__name {
            color: #ffffff;

            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .eco-footer__name span {
            color: #55C58A;
        }

        .eco-footer__description {
            color: #C1D0DD;

            font-size: 13px;
            font-weight: 400;
            line-height: 1.8;

            max-width: 350px;
        }


        /* =====================================
           COLUMNAS DEL FOOTER
        ===================================== */

        .eco-footer__links {
            display: flex;
            gap: 75px;
        }

        .eco-footer__column {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .eco-footer__heading {
            color: #ffffff;

            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.7px;

            text-transform: uppercase;

            margin-bottom: 4px;
        }

        .eco-footer__link {
            display: inline-block;

            color: #C1D0DD;

            font-size: 13px;
            font-weight: 500;

            text-decoration: none;

            transition:
                color 0.25s ease,
                transform 0.25s ease;
        }

        .eco-footer__link:hover {
            color: #65D49A;
            transform: translateX(5px);
        }


        /* =====================================
           REDES SOCIALES VERTICALES
        ===================================== */

        .eco-footer__socials {
            display: flex;
            flex-direction: column;
            gap: 13px;
        }

        .eco-footer__social-link {
            display: flex;
            align-items: center;
            gap: 11px;

            width: fit-content;

            color: #C1D0DD;

            font-size: 13px;
            font-weight: 500;

            text-decoration: none;

            transition:
                color 0.25s ease,
                transform 0.25s ease;
        }

        .eco-footer__social-link:hover {
            color: #65D49A;
            transform: translateX(5px);
        }

        .eco-footer__social-icon {
            width: 19px;
            height: 19px;

            display: flex;
            align-items: center;
            justify-content: center;

            color: #ffffff;

            transition:
                color 0.25s ease,
                transform 0.25s ease;
        }

        .eco-footer__social-icon svg {
            width: 19px;
            height: 19px;

            fill: currentColor;
        }

        .eco-footer__social-link:hover .eco-footer__social-icon {
            color: #65D49A;
            transform: scale(1.15);
        }


        /* =====================================
           PARTE INFERIOR DEL FOOTER
        ===================================== */

        .eco-footer__bottom {
            max-width: 1400px;
            margin: 0 auto;

            padding-top: 20px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 20px;

            border-top: 1px solid rgba(255, 255, 255, 0.13);
        }

        .eco-footer__copyright {
            color: #9FB2C3;

            font-size: 11px;
            font-weight: 500;
        }

        .eco-footer__country {
            display: flex;
            align-items: center;
            gap: 7px;

            color: #C1D0DD;

            font-size: 11px;
            font-weight: 600;
        }

        .eco-footer__country span {
            color: #65D49A;
        }


        /* =====================================
           MOVIMIENTO REDUCIDO
        ===================================== */

        @media (prefers-reduced-motion: reduce) {

            .eco-header::after,
            #typing-cursor {
                animation: none;
            }

            .eco-header__logo,
            .eco-header__name,
            .eco-header__about,
            .eco-header__legal,
            .eco-header__team,
            .eco-header__access,
            .eco-footer__link,
            .eco-footer__social-link,
            .eco-footer__social-icon {
                transition: none;
            }
        }
    .report-location-icon{background:transparent!important;border:0!important}.report-marker{width:26px;height:26px;border:3px solid #fff;border-radius:50%;box-shadow:0 2px 9px #0006;position:relative}.report-marker:before,.report-marker:after{content:"";position:absolute;inset:-7px;border:2px solid currentColor;border-radius:50%;animation:report-pulse 2s ease-out infinite;pointer-events:none}.report-marker:after{animation-delay:1s}@keyframes report-pulse{0%{transform:scale(.65);opacity:.9}100%{transform:scale(2.5);opacity:0}}.report-basura{background:#8b5a2b;color:#8b5a2b}.report-aire{background:#72c9e8;color:#72c9e8}.report-agua{background:#0757c8;color:#0757c8}.report-otra{background:#8b5cf6;color:#8b5cf6}.leaflet-control-reportar{border:0;border-radius:10px;background:#f4d35e;color:#193a4b;padding:12px 16px;font:800 14px Inter,sans-serif;box-shadow:0 4px 14px #0004;cursor:pointer}.report-modal{position:fixed;inset:0;z-index:5000;background:#10251db8;display:none;place-items:center;padding:18px}.report-modal.is-open{display:grid}.report-dialog{width:min(520px,100%);max-height:92vh;overflow:auto;background:#fff;border-radius:18px;padding:26px;box-shadow:0 20px 60px #0004}.report-close{float:right;border:0;background:#edf1ee;border-radius:50%;width:32px;height:32px;font-size:22px;cursor:pointer}.report-dialog h2{margin:0 0 8px;color:#173f30}.report-dialog p{color:#64756b;line-height:1.5}.report-dialog label{display:block;margin:13px 0 6px;font-size:13px;font-weight:700;color:#34483c}.report-dialog input,.report-dialog select,.report-dialog textarea{width:100%;padding:11px;border:1px solid #dce5df;border-radius:9px;font:14px Inter,sans-serif}.report-dialog textarea{min-height:110px;resize:vertical}.report-coords{padding:10px;border-radius:8px;background:#f2f6f3;color:#60736a;font-size:12px}.report-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:18px}.report-actions button{border:0;border-radius:9px;padding:11px 16px;font-weight:700;cursor:pointer}.report-cancel{background:#edf1ee;color:#41534a}.report-send{background:#1d654b;color:white}.report-auth-actions{display:flex;gap:10px;margin-top:20px}.report-auth-actions a,.report-auth-actions button{padding:11px 15px;border:0;border-radius:9px;font-weight:700;text-decoration:none;cursor:pointer}.report-login-link{background:#1d654b;color:#fff}.report-toast{position:fixed;z-index:6000;top:100px;left:50%;transform:translateX(-50%);max-width:min(560px,92vw);padding:14px 20px;border-radius:12px;background:#fff;box-shadow:0 8px 28px #0003;color:#18352a}.report-toast.error{border-left:5px solid #bf4540}.report-toast.ok{border-left:5px solid #278354}
</style>
    <link rel="stylesheet" href="../css/mapa.css?v=8">
    <link rel="stylesheet" href="../css/navigation.css?v=2">

</head>


<body>

    <!-- =====================================
         ENCABEZADO
    ===================================== -->

    <header class="eco-header">

        <div class="eco-header__brand">

            <img
                src="../assets/imgs/logotipo.png"
                alt="Logotipo EcoReport PA"
                class="eco-header__logo"
            >

            <div class="eco-header__identity">

                <span class="eco-header__name">
                    EcoReport <span class="pa">PA</span>
                </span>

                <div class="eco-header__tagline">
                    <?php if ($esAdmin): ?>Área de administración<?php endif; ?>
                    <span id="typing-text"<?= $esAdmin ? ' hidden' : '' ?>></span>
                    <span id="typing-cursor"<?= $esAdmin ? ' hidden' : '' ?>></span>
                </div>

            </div>

        </div>
        <!-- NAVEGACIÓN PRINCIPAL -->
<?php
$navBase = '';
$navCurrent = 'inicio';
require __DIR__ . '/shared/navigation.php';
?>
    </header>


    <!-- =====================================
         CONTENIDO PRINCIPAL
    ===================================== -->

    <main id="inicio" class="map-workspace">
        <section id="mapa-container" aria-labelledby="mapa-title">
            <div class="map-intro">
                <div>
                    <p class="map-eyebrow"><span aria-hidden="true"></span> <?= $esAdmin ? 'ADMINISTRACIÓN' : 'PARTICIPACIÓN CIUDADANA' ?></p>
                    <h1 id="mapa-title"><?= $esAdmin ? 'Mapa de reportes ambientales' : 'Mapa ambiental de Panamá' ?></h1>
                    <p class="map-intro-text"><?= $esAdmin ? 'Consulta la distribución de los reportes aprobados y las ubicaciones seleccionadas desde el panel.' : 'Explora los reportes de tu comunidad y ayuda a proteger nuestro entorno.' ?></p>
                </div>
                <?php if ($esAdmin): ?>
                    <a class="map-about" href="admin/index.php">← Volver al panel de administración</a>
                <?php else: ?>
                    <a class="map-about" href="acerca/acerca.php">¿Cómo funciona? <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            </div>
            <div class="map-grid">
                <div class="map-card">
                    <div class="map-toolbar">
                        <div class="map-toolbar-title"><span class="map-live-dot" aria-hidden="true"></span> Reportes ambientales</div>
                        <span class="map-toolbar-caption">Reportes aprobados</span>
                    </div>
                    <div id="mapa" aria-label="Mapa interactivo de reportes ambientales en Panamá"></div>
                    <div class="map-caption">Utiliza los controles para acercarte, alejarte o consultar tu ubicación.</div>
                </div>
                <aside class="map-sidebar" aria-label="Guía y categorías de reportes">
                    <?php if ($estaAutenticado && $rolUsuario === 'admin'): ?>
                        <div class="map-panel">
                            <p class="map-panel-kicker">ADMINISTRACIÓN</p>
                            <h2>Gestiona los reportes</h2>
                            <p>Revisa las situaciones ambientales enviadas por la ciudadanía y decide cuáles se publican en el mapa.</p>
                            <a class="map-action" href="admin/index.php">Ver reportes pendientes <span aria-hidden="true">→</span></a>
                        </div>
                    <?php else: ?>
                        <div class="map-panel">
                            <p class="map-panel-kicker">HAZ LA DIFERENCIA</p>
                            <h2>Crea un reporte</h2>
                            <p>¿Observaste un problema ambiental? Compártelo con tu comunidad.</p>
                            <ol class="map-steps">
                                <li><span>1</span><div><strong>Ubica el problema</strong><small>Selecciona un punto en el mapa.</small></div></li>
                                <li><span>2</span><div><strong>Describe lo ocurrido</strong><small>Indica la categoría y adjunta una fotografía.</small></div></li>
                                <li><span>3</span><div><strong>Envía a revisión</strong><small>El reporte se publica tras su aprobación.</small></div></li>
                            </ol>
                            <p class="map-selection" id="map-selection-status" role="status">Aún no has seleccionado una ubicación.</p>
                            <button type="button" class="map-action" id="map-report-action">Crear reporte <span aria-hidden="true">→</span></button>
                        </div>
                    <?php endif; ?>
                    <div class="map-panel map-filter-panel">
                        <h2>Filtrar reportes</h2>
                        <form id="map-filters" class="map-filter-form">
                            <label>Categoría<select id="map-filter-category" name="categoria"><option value="">Todas</option><option value="basura">Basura</option><option value="aire">Aire</option><option value="agua">Agua</option><option value="otra">Otros</option></select></label>
                            <label>Desde<input type="date" id="map-filter-from" name="desde"></label>
                            <label>Hasta<input type="date" id="map-filter-to" name="hasta"></label>
                            <div class="map-filter-actions"><button type="submit">Aplicar</button><button type="reset">Limpiar</button></div>
                            <p id="map-filter-status" role="status">Cargando reportes…</p>
                        </form>
                    </div>
                    <div class="map-panel map-legend">
                        <h2>Tipos de reportes</h2>
                        <p>Los colores identifican cada categoría en el mapa.</p>
                        <ul>
                            <li><span class="map-swatch map-swatch--basura"></span> Basura</li>
                            <li><span class="map-swatch map-swatch--aire"></span> Contaminación del aire</li>
                            <li><span class="map-swatch map-swatch--agua"></span> Contaminación del agua</li>
                            <li><span class="map-swatch map-swatch--otra"></span> Otras situaciones</li>
                        </ul>
                    </div>
                </aside>
            </div>
        </section>
    </main>


    <!-- =====================================
         FOOTER
    ===================================== -->

    <?php if ($esAdmin): ?>
    <footer class="map-admin-footer">
        <span>EcoReport PA · Administración</span>
        <a href="admin/index.php">Panel de administración</a>
        <a href="login/logout.php">Cerrar sesión</a>
    </footer>
    <?php else: ?>
    <footer class="eco-footer">

        <div class="eco-footer__content">

            <!-- IDENTIDAD DEL PROYECTO -->

            <div class="eco-footer__brand">

                <div class="eco-footer__brand-title">

                    <img
                        src="../assets/imgs/logotipo.png"
                        alt="EcoReport PA"
                        class="eco-footer__logo"
                    >

                    <div class="eco-footer__name">
                        EcoReport <span>PA</span>
                    </div>

                </div>

                <p class="eco-footer__description">
                    Una plataforma orientada a fomentar la participación
                    ciudadana y el cuidado del ambiente mediante el reporte
                    y seguimiento de situaciones ambientales.
                </p>

            </div>


            <!-- NAVEGACIÓN -->

            <div class="eco-footer__links">

                <div class="eco-footer__column">

                    <h3 class="eco-footer__heading">
                        Navegación
                    </h3>

                    <a href="acerca/acerca.php" class="eco-footer__link">
                        Acerca de
                    </a>

                    <a href="legal/legal.php" class="eco-footer__link">
                        Legal
                    </a>

                    <a href="equipo/equipo.php" class="eco-footer__link">
                        Equipo
                    </a>

                </div>


                <div class="eco-footer__column">

                    <h3 class="eco-footer__heading">
                        Plataforma
                    </h3>

                    <a href="#inicio" class="eco-footer__link">
                        Inicio
                    </a>

                    <a href="#mapa-container" class="eco-footer__link">
                        Mapa ambiental
                    </a>

                    <?php if ($estaAutenticado): ?>
                    <a href="usuario/perfil.php" class="eco-footer__link">Mi perfil</a>
                    <a href="usuario/reportes.php" class="eco-footer__link">Mis reportes</a>
                    <?php else: ?>
                    <a href="login/login.php" class="eco-footer__link">Acceder</a>
                    <?php endif; ?>

                </div>

            </div>


            <div class="eco-footer__column"><h3 class="eco-footer__heading">Ayuda</h3><a class="eco-footer__link" href="acerca/acerca.php#faq">Preguntas frecuentes</a><a class="eco-footer__link" href="acerca/acerca.php#alcance">Alcance del proyecto</a></div>
        </div>

        <!-- DERECHOS DE AUTOR -->

        <div class="eco-footer__bottom">

            <p class="eco-footer__copyright">
                © 2026 EcoReport PA. Todos los derechos reservados.
            </p>

            <p class="eco-footer__country">
                <span>●</span> Panamá
            </p>

        </div>

    </footer>
    <?php endif; ?>


    <!-- =====================================
         LIBRERÍAS Y ARCHIVOS JAVASCRIPT
    ===================================== -->

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

        <script>
        window.ECOREPORT_CONFIG = {
            loggedIn: <?= $estaAutenticado ? 'true' : 'false' ?>,
            role: <?= json_encode($rolUsuario) ?>,
            userName: <?= json_encode($nombreUsuario, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>,
            csrfToken: <?= json_encode($_SESSION['csrf_token']) ?>,
            frontendPath: <?= json_encode($rutaFrontend) ?>,
            flash: <?= json_encode($flashReporte, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>
        };
    </script>
    <script src="../js/map.js?v=9"></script>


    <!-- =====================================
         ANIMACIÓN TYPING
    ===================================== -->

    <script>

        const typingElement = document.getElementById("typing-text");

        const phrases = [
            "Plataforma para reportar",
            "Plataforma para cuidar",
            "Plataforma para proteger el ambiente"
        ];

        let phraseIndex = 0;
        let characterIndex = 0;
        let deleting = false;

        const typingSpeed = 75;
        const deletingSpeed = 35;

        const pauseAfterTyping = 1800;
        const pauseAfterDeleting = 350;

        function typeEffect() {

            const currentPhrase = phrases[phraseIndex];

            if (!deleting) {

                characterIndex++;

                typingElement.textContent =
                    currentPhrase.substring(0, characterIndex);

                if (characterIndex === currentPhrase.length) {

                    deleting = true;

                    setTimeout(typeEffect, pauseAfterTyping);
                    return;
                }

                setTimeout(typeEffect, typingSpeed);

            } else {

                characterIndex--;

                typingElement.textContent =
                    currentPhrase.substring(0, characterIndex);

                if (characterIndex === 0) {

                    deleting = false;

                    phraseIndex =
                        (phraseIndex + 1) % phrases.length;

                    setTimeout(typeEffect, pauseAfterDeleting);
                    return;
                }

                setTimeout(typeEffect, deletingSpeed);
            }
        }

        typeEffect();

    </script>
    <script src="../js/navigation.js?v=1" defer></script>
</body>

</html>
