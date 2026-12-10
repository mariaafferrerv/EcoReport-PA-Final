<?php
declare(strict_types=1);
$page = 'acerca';
$title = 'Acerca de';
$eyebrow = 'Nuestro propósito · Agenda 2030';
$heading = 'Cuidar Panamá comienza con participar.';
$intro = 'EcoReport PA transforma las observaciones de la ciudadanía en información ambiental georreferenciada. Una iniciativa académica que une tecnología, conciencia ambiental y participación comunitaria para construir un futuro más sostenible.';
ob_start();
?>
<div class="about-page">
    <nav class="about-nav" aria-label="Contenido de Acerca de">
        <span>Explora el proyecto</span>
        <a href="#proyecto">El proyecto</a>
        <a href="#objetivos">Objetivos</a>
        <a href="#funcionamiento">Cómo funciona</a>
        <a href="#alcance">Alcance</a>
        <a href="#ods">Agenda 2030 y ODS</a>
        <a href="#impacto">Impacto</a>
        <a href="#faq">Preguntas frecuentes</a>
    </nav>

    <section class="section about-overview" id="proyecto" aria-labelledby="proyecto-title">
        <div>
            <p class="about-kicker">01 · Conoce la iniciativa</p>
            <h2 id="proyecto-title">¿Qué es EcoReport PA?</h2>
            <p>EcoReport PA es una plataforma web de carácter académico diseñada para facilitar el reporte y la visualización de situaciones que afectan el ambiente en Panamá. Surge de la necesidad de contar con un espacio donde las personas puedan compartir observaciones ambientales de manera estructurada, accesible y vinculada a una ubicación geográfica.</p>
            <p>Desde un celular o una computadora, la ciudadanía puede seleccionar un punto en un mapa interactivo, identificar el tipo de problema, describir lo ocurrido y adjuntar una fotografía. Los reportes pasan por una revisión administrativa antes de publicarse en el mapa.</p>
            <p>Más que recopilar información, buscamos fomentar una cultura de responsabilidad ambiental: que los ciudadanos puedan reconocer los problemas de su entorno, comprender su importancia y participar en la construcción de comunidades más conscientes.</p>
        </div>
        <aside class="about-highlight">
            <span class="about-highlight-label">Nuestra propuesta</span>
            <h3>Observar. Reportar. Visibilizar.</h3>
            <p>Unir la evidencia ciudadana con herramientas digitales para que los problemas ambientales no pasen inadvertidos.</p>
            <div class="about-facts">
                <div><strong>Panamá</strong><span>Ámbito geográfico</span></div>
                <div><strong>4 categorías</strong><span>En la versión actual</span></div>
                <div><strong>5 ODS</strong><span>Objetivos vinculados</span></div>
            </div>
        </aside>
    </section>

    <section class="section" aria-labelledby="problema-title">
        <p class="about-kicker">02 · Nuestra motivación</p>
        <h2 id="problema-title">¿Qué problema buscamos abordar?</h2>
        <p>La acumulación de residuos, los posibles vertidos contaminantes, las emisiones visibles y el deterioro de los espacios naturales son situaciones que pueden afectar la calidad de vida y el equilibrio de los ecosistemas. Muchas observaciones quedan dispersas en conversaciones, fotografías o publicaciones que no permiten identificar con facilidad dónde ocurrió el problema.</p>
        <div class="grid about-three">
            <article class="card"><span class="about-card-label">Información dispersa</span><h3>Falta de contexto</h3><p>Una fotografía sin descripción ni ubicación precisa dificulta comprender la situación. EcoReport reúne estos datos en un mismo registro.</p></article>
            <article class="card"><span class="about-card-label">Visibilidad limitada</span><h3>Problemas poco conocidos</h3><p>El mapa facilita reconocer la distribución de los reportes aprobados y conocer situaciones ambientales en distintos lugares de Panamá.</p></article>
            <article class="card"><span class="about-card-label">Participación ciudadana</span><h3>Necesidad de actuar responsablemente</h3><p>Una herramienta sencilla puede facilitar que más personas se involucren, compartan información útil y desarrollen hábitos de cuidado ambiental.</p></article>
        </div>
    </section>

    <section class="section" id="objetivos" aria-labelledby="objetivos-title">
        <p class="about-kicker">03 · Hacia dónde vamos</p>
        <h2 id="objetivos-title">Misión, visión y objetivos</h2>
        <div class="grid">
            <article class="card about-purpose"><span class="about-card-label">Misión</span><h3>Facilitar la participación ambiental</h3><p>Ofrecer un espacio digital sencillo y accesible que permita documentar, organizar y visibilizar situaciones ambientales mediante reportes georreferenciados, promoviendo la responsabilidad de la ciudadanía con su entorno.</p></article>
            <article class="card about-purpose"><span class="about-card-label">Visión</span><h3>Una comunidad más informada y comprometida</h3><p>Aspiramos a que EcoReport PA se convierta en una herramienta de referencia para la participación ambiental en Panamá y, a futuro, facilite iniciativas de educación, investigación y colaboración con organizaciones e instituciones interesadas.</p></article>
        </div>
        <div class="panel about-objectives">
            <h3>Objetivo general</h3>
            <p>Desarrollar una plataforma digital que permita registrar, revisar y visualizar reportes ambientales de manera georreferenciada, con el fin de fortalecer la participación ciudadana y la conciencia sobre el cuidado del ambiente.</p>
            <h3>Objetivos específicos</h3>
            <ul class="about-checks">
                <li>Facilitar el registro de situaciones ambientales mediante categorías, fotografías, descripciones y coordenadas.</li>
                <li>Organizar los reportes en un mapa interactivo para facilitar su consulta y reconocer su distribución geográfica.</li>
                <li>Incorporar una revisión administrativa previa a la publicación de los reportes.</li>
                <li>Promover la educación y la sensibilización ambiental en relación con la Agenda 2030.</li>
                <li>Generar información que, con una evaluación adecuada, pueda apoyar futuras acciones comunitarias e investigaciones ambientales.</li>
            </ul>
        </div>
    </section>

    <section class="section" id="funcionamiento" aria-labelledby="funcionamiento-title">
        <p class="about-kicker">04 · Participa en EcoReport</p>
        <h2 id="funcionamiento-title">¿Cómo funciona la plataforma?</h2>
        <p>El proceso está diseñado para convertir una observación en un reporte organizado y revisable, sin exigir conocimientos técnicos especializados.</p>
        <div class="grid grid-four">
            <article class="card"><span class="step">01 · Ubica</span><h3>Selecciona un punto</h3><p>Abre el mapa ambiental y marca el lugar donde observaste la situación. Puedes orientarte con los controles del mapa.</p></article>
            <article class="card"><span class="step">02 · Reporta</span><h3>Describe lo ocurrido</h3><p>Inicia sesión, selecciona una categoría, escribe una descripción objetiva y adjunta una fotografía JPG, PNG o WEBP de hasta 5 MB.</p></article>
            <article class="card"><span class="step">03 · Revisión</span><h3>Envía a revisión</h3><p>El reporte queda pendiente. Una cuenta administradora revisa su contenido y puede aprobarlo o rechazarlo.</p></article>
            <article class="card"><span class="step">04 · Consulta</span><h3>Explora el mapa</h3><p>Los reportes aprobados se muestran públicamente mediante marcadores de colores. La administración puede consultar conteos por categoría.</p></article>
        </div>
        <h3 class="about-subheading">Situaciones que puedes reportar</h3>
        <div class="grid grid-four">
            <article class="card"><span class="category-dot basura" aria-hidden="true"></span><h3>Basura</h3><p>Residuos acumulados, vertederos informales y disposición inadecuada de desechos.</p></article>
            <article class="card"><span class="category-dot aire" aria-hidden="true"></span><h3>Aire</h3><p>Humo, quema de residuos y otros indicios visibles de contaminación atmosférica.</p></article>
            <article class="card"><span class="category-dot agua" aria-hidden="true"></span><h3>Agua</h3><p>Posibles vertidos, residuos o señales de contaminación en ríos, quebradas y otros cuerpos de agua.</p></article>
            <article class="card"><span class="category-dot otra" aria-hidden="true"></span><h3>Otros</h3><p>Posibles daños a la vegetación, deterioro de áreas verdes y demás situaciones ambientales.</p></article>
        </div>
    </section>

    <section class="section" id="alcance" aria-labelledby="alcance-title">
        <p class="about-kicker">Alcance de la versión actual</p>
        <h2 id="alcance-title">¿Hasta dónde llega EcoReport PA?</h2>
        <div class="grid">
            <article class="panel"><h3>Dentro del alcance</h3><ul class="about-checks"><li>Registro y autenticación de ciudadanos y administradores.</li><li>Reportes georreferenciados con categoría, descripción y fotografía.</li><li>Consulta de los reportes propios y su estado de validación.</li><li>Revisión administrativa y publicación de los reportes aprobados en el mapa.</li><li>Consulta y filtros de reportes, estadísticas de moderación y consulta, suspensión y reactivación de cuentas ciudadanas.</li><li>Información educativa sobre el ambiente y los ODS.</li></ul></article>
            <article class="panel"><h3>Fuera del alcance</h3><ul><li>Atención directa, reparación o resolución de incidentes ambientales.</li><li>Seguimiento del estado de atención por parte de autoridades, municipios u otras entidades.</li><li>Verificación técnica de contaminación, sanciones y denuncias oficiales.</li><li>Comunicación automática con instituciones, alertas de emergencia y medición de impacto ambiental real.</li></ul><p><strong>Un reporte aprobado no es un problema resuelto:</strong> la aprobación únicamente autoriza la publicación de una observación en el mapa.</p></article>
        </div>
        <div class="panel about-objectives"><h3>Mejoras futuras</h3><p>Una siguiente versión podría incorporar seguimiento de incidentes atendidos, evidencias del antes y después, indicadores de resolución, notificaciones y colaboración con autoridades y organizaciones ambientales. Estas funcionalidades requieren acuerdos, responsables de verificación y desarrollo adicional; no forman parte de la versión actual.</p></div>
    </section>

    <section class="section about-ods" id="ods" aria-labelledby="ods-title">
        <div class="ods-intro">
            <p class="about-kicker">05 · Nuestro compromiso con la Agenda 2030</p>
            <h2 id="ods-title">Objetivos de Desarrollo Sostenible</h2>
            <p>En 2015, los Estados miembros de las Naciones Unidas adoptaron la Agenda 2030, un marco de 17 Objetivos de Desarrollo Sostenible (ODS) para afrontar retos sociales, económicos y ambientales. EcoReport PA orienta su propuesta hacia cinco de estos objetivos, mediante la información ambiental, la sensibilización y la participación ciudadana.</p>
            <p>Los ODS 11 y 12 tienen una relación especialmente estrecha con los reportes urbanos y de residuos. Los ODS 6, 13 y 15 complementan el alcance del proyecto en materia de agua, conciencia climática y conservación de ecosistemas.</p>
            <a class="text-link" href="https://www.un.org/sustainabledevelopment/es/sustainable-development-goals/" target="_blank" rel="noopener noreferrer">Conocer los 17 ODS en Naciones Unidas <span aria-hidden="true">↗</span></a>
        </div>
        <div class="ods-jump" role="group" aria-label="Ir a un objetivo de desarrollo sostenible">
            <a class="ods-chip ods-11" href="#ods-11"><strong>11</strong><span>Comunidades</span></a>
            <a class="ods-chip ods-12" href="#ods-12"><strong>12</strong><span>Consumo</span></a>
            <a class="ods-chip ods-6" href="#ods-6"><strong>6</strong><span>Agua</span></a>
            <a class="ods-chip ods-13" href="#ods-13"><strong>13</strong><span>Clima</span></a>
            <a class="ods-chip ods-15" href="#ods-15"><strong>15</strong><span>Ecosistemas</span></a>
        </div>

        <article class="ods-card ods-11" id="ods-11" aria-labelledby="ods-11-title">
            <header class="ods-card-header"><div class="ods-number" aria-hidden="true"><small>ODS</small><strong>11</strong></div><div><span class="ods-relation">Vinculación principal</span><h3 id="ods-11-title">ODS 11 · Ciudades y comunidades sostenibles</h3><p>Entornos urbanos inclusivos, seguros, resilientes y sostenibles.</p></div></header>
            <div class="ods-card-body">
                <div class="ods-target"><strong>Meta 11.6</strong><p>Disminuir el impacto ambiental de las ciudades, especialmente en lo relacionado con la calidad del aire y la gestión de los desechos.</p></div>
                <h4>¿Cómo contribuye EcoReport PA?</h4>
                <p>La plataforma permite identificar y visualizar problemas urbanos como acumulaciones de basura, humo y posibles daños en espacios públicos. Al incorporar fotografías, descripciones y coordenadas, facilita una lectura territorial de las observaciones ciudadanas y aporta información que podría orientar iniciativas de limpieza, prevención y sensibilización.</p>
                <div class="ods-example"><strong>Ejemplo de aplicación</strong><p>Una persona encuentra residuos acumulados en un parque o cerca de una vía pública. Registra el punto y la evidencia; si el reporte se aprueba, otras personas pueden conocer la situación a través del mapa.</p></div>
                <p class="ods-metric"><strong>Indicador de seguimiento propuesto:</strong> número de reportes aprobados sobre basura y aire, y distribución de sus ubicaciones. No equivale a una medición oficial de calidad del aire ni de residuos municipales.</p>
                <a class="ods-source" href="https://sdgs.un.org/goals/goal11" target="_blank" rel="noopener noreferrer">Consultar metas del ODS 11 en la ONU ↗</a>
            </div>
        </article>

        <article class="ods-card ods-12" id="ods-12" aria-labelledby="ods-12-title">
            <header class="ods-card-header"><div class="ods-number" aria-hidden="true"><small>ODS</small><strong>12</strong></div><div><span class="ods-relation">Vinculación principal</span><h3 id="ods-12-title">ODS 12 · Producción y consumo responsables</h3><p>Impulsar prácticas de consumo y gestión de recursos más sostenibles.</p></div></header>
            <div class="ods-card-body">
                <div class="ods-target"><strong>Metas 12.5 y 12.8</strong><p>Prevenir y reducir los residuos, fomentar su reutilización y reciclaje, y favorecer el acceso a información que impulse estilos de vida sostenibles.</p></div>
                <h4>¿Cómo contribuye EcoReport PA?</h4>
                <p>Al visibilizar lugares con desechos acumulados o mal dispuestos, el proyecto ayuda a reconocer las consecuencias de los hábitos de consumo y disposición de residuos. Esta información puede apoyar campañas educativas sobre separación de materiales, reducción de plásticos de un solo uso y uso responsable de los recursos.</p>
                <div class="ods-example"><strong>Ejemplo de aplicación</strong><p>Un ciudadano documenta un punto donde se acumulan envases plásticos. El reporte aprobado permite identificar el lugar y puede servir como referencia para una actividad comunitaria de sensibilización.</p></div>
                <p class="ods-metric"><strong>Indicador de seguimiento propuesto:</strong> cantidad y proporción de reportes aprobados de basura. El sistema no pesa los residuos ni comprueba que hayan sido reciclados o retirados.</p>
                <a class="ods-source" href="https://sdgs.un.org/goals/goal12" target="_blank" rel="noopener noreferrer">Consultar metas del ODS 12 en la ONU ↗</a>
            </div>
        </article>

        <article class="ods-card ods-6" id="ods-6" aria-labelledby="ods-6-title">
            <header class="ods-card-header"><div class="ods-number" aria-hidden="true"><small>ODS</small><strong>6</strong></div><div><span class="ods-relation">Vinculación complementaria</span><h3 id="ods-6-title">ODS 6 · Agua limpia y saneamiento</h3><p>Proteger el agua y promover una gestión sostenible de este recurso.</p></div></header>
            <div class="ods-card-body">
                <div class="ods-target"><strong>Metas 6.3 y 6.b</strong><p>Mejorar la calidad del agua reduciendo las fuentes de contaminación y fortalecer la participación de las comunidades locales en la gestión del agua y el saneamiento.</p></div>
                <h4>¿Cómo contribuye EcoReport PA?</h4>
                <p>La categoría de agua permite documentar posibles vertidos, residuos en ríos, obstrucciones y otros indicios de contaminación. La información georreferenciada aporta evidencia inicial para conocer situaciones que podrían requerir una inspección especializada. También invita a las comunidades a reconocer la importancia de cuidar las fuentes de agua.</p>
                <div class="ods-example"><strong>Ejemplo de aplicación</strong><p>Una persona observa basura y un posible vertido en una quebrada. Registra una fotografía desde un lugar seguro, indica la ubicación y describe lo observado sin afirmar que el agua está contaminada químicamente.</p></div>
                <p class="ods-metric"><strong>Indicador de seguimiento propuesto:</strong> cantidad de reportes aprobados de agua y puntos geográficos registrados. La confirmación de contaminación requiere análisis técnicos; EcoReport no realiza pruebas de laboratorio.</p>
                <a class="ods-source" href="https://sdgs.un.org/goals/goal6" target="_blank" rel="noopener noreferrer">Consultar metas del ODS 6 en la ONU ↗</a>
            </div>
        </article>

        <article class="ods-card ods-13" id="ods-13" aria-labelledby="ods-13-title">
            <header class="ods-card-header"><div class="ods-number" aria-hidden="true"><small>ODS</small><strong>13</strong></div><div><span class="ods-relation">Contribución educativa e indirecta</span><h3 id="ods-13-title">ODS 13 · Acción por el clima</h3><p>Fomentar la conciencia y la acción frente al cambio climático.</p></div></header>
            <div class="ods-card-body">
                <div class="ods-target"><strong>Meta 13.3</strong><p>Fortalecer la educación, la sensibilización y las capacidades para enfrentar los efectos del cambio climático y promover la mitigación y la adaptación.</p></div>
                <h4>¿Cómo contribuye EcoReport PA?</h4>
                <p>La plataforma puede favorecer conversaciones sobre prácticas que afectan al ambiente y que, en determinados casos, también se relacionan con el clima, como la quema abierta de residuos o la pérdida de cobertura vegetal. La sección educativa del proyecto permite explicar esa relación y promover hábitos de prevención, sin confundir la contaminación del aire con las emisiones de gases de efecto invernadero.</p>
                <div class="ods-example"><strong>Ejemplo de aplicación</strong><p>Un usuario observa la quema de residuos y la documenta bajo la categoría de aire. La información puede utilizarse para orientar una actividad educativa sobre alternativas a la quema y sus posibles impactos ambientales y climáticos.</p></div>
                <p class="ods-metric"><strong>Indicador de seguimiento propuesto:</strong> número de actividades o materiales de sensibilización climática desarrollados a partir de la información del proyecto. Requiere un registro adicional; EcoReport no calcula emisiones ni reducciones de carbono.</p>
                <a class="ods-source" href="https://sdgs.un.org/goals/goal13" target="_blank" rel="noopener noreferrer">Consultar metas del ODS 13 en la ONU ↗</a>
            </div>
        </article>

        <article class="ods-card ods-15" id="ods-15" aria-labelledby="ods-15-title">
            <header class="ods-card-header"><div class="ods-number" aria-hidden="true"><small>ODS</small><strong>15</strong></div><div><span class="ods-relation">Vinculación complementaria</span><h3 id="ods-15-title">ODS 15 · Vida de ecosistemas terrestres</h3><p>Favorecer el cuidado de los bosques, los suelos y la biodiversidad.</p></div></header>
            <div class="ods-card-body">
                <div class="ods-target"><strong>Metas 15.1 y 15.2</strong><p>Proteger y recuperar los ecosistemas terrestres y de agua dulce, favorecer la gestión sostenible de los bosques y detener la deforestación.</p></div>
                <h4>¿Cómo contribuye EcoReport PA?</h4>
                <p>La plataforma permite registrar observaciones relacionadas con el deterioro de áreas verdes, posibles afectaciones a la vegetación o daños a espacios naturales utilizando la categoría «Otros». Visibilizar estas situaciones puede facilitar actividades de educación ambiental y apoyar la identificación inicial de zonas que merecen evaluación por personas o entidades competentes.</p>
                <div class="ods-example"><strong>Ejemplo de aplicación</strong><p>Una persona observa una aparente afectación de vegetación en un área natural. Registra la situación desde un lugar autorizado, sin atribuir ilegalidad ni identificar públicamente a terceros sin evidencia suficiente.</p></div>
                <p class="ods-metric"><strong>Indicador de seguimiento propuesto:</strong> número de reportes revisados relacionados con afectaciones a ecosistemas. Su cálculo exige clasificar manualmente los casos de «Otros» o incorporar en el futuro una categoría específica.</p>
                <a class="ods-source" href="https://sdgs.un.org/goals/goal15" target="_blank" rel="noopener noreferrer">Consultar metas del ODS 15 en la ONU ↗</a>
            </div>
        </article>
        <div class="ods-scope"><strong>Nuestro alcance frente a los ODS</strong><p>EcoReport PA busca contribuir a estas metas, no certifica su cumplimiento. Los registros ciudadanos constituyen observaciones y los indicadores propuestos son propios del proyecto, distintos de los indicadores oficiales de Naciones Unidas. El impacto ambiental real dependerá de acciones posteriores y de la evaluación de sus resultados.</p></div>
    </section>

    <section class="section" id="impacto" aria-labelledby="impacto-title">
        <p class="about-kicker">06 · Impacto y evolución</p>
        <h2 id="impacto-title">¿Cómo evaluaremos nuestra contribución?</h2>
        <p>Para conocer el alcance del proyecto, es importante distinguir la participación en la plataforma de los cambios ambientales que ocurran en el territorio. Proponemos medir la actividad del sistema y, en una etapa posterior, evaluar acciones realizadas a partir de sus reportes.</p>
        <div class="grid about-three">
            <article class="card"><span class="about-card-label">Participación</span><h3>Ciudadanía involucrada</h3><p>Usuarios registrados, cantidad de reportes enviados y participación por período.</p></article>
            <article class="card"><span class="about-card-label">Gestión</span><h3>Reportes organizados</h3><p>Reportes aprobados, pendientes y rechazados; distribución de categorías y ubicaciones.</p></article>
            <article class="card"><span class="about-card-label">Impacto futuro</span><h3>Acciones ambientales</h3><p>Actividades educativas, casos con seguimiento documentado y colaboraciones que podrían surgir de la plataforma.</p></article>
        </div>
        <p class="about-small-print">La administración ya dispone de un conteo de reportes aprobados por categoría. Los demás indicadores se plantean como métricas futuras o cálculos a partir de los datos disponibles; no se presentan como resultados obtenidos.</p>
        <h3 class="about-subheading">Proyección a futuro</h3>
        <p>EcoReport PA aspira a evolucionar mediante mejoras de accesibilidad, categorías ambientales más específicas, herramientas de seguimiento y posibles colaboraciones con comunidades, organizaciones e instituciones. Estas iniciativas requerirán validación, acuerdos y desarrollo adicional.</p>
    </section>

    <section class="section" id="faq" aria-labelledby="faq-title">
        <p class="about-kicker">Ayuda para la ciudadanía</p><h2 id="faq-title">Preguntas frecuentes</h2>
        <div class="faq-list">
            <details class="panel"><summary>¿Quién puede crear reportes?</summary><p>Una persona con cuenta ciudadana puede seleccionar una ubicación dentro del territorio terrestre de Panamá y adjuntar evidencia.</p></details>
            <details class="panel"><summary>¿Qué fotografías puedo enviar?</summary><p>Imágenes propias o autorizadas en JPG, PNG o WEBP de hasta 5 MB. Evita datos personales innecesarios.</p></details>
            <details class="panel"><summary>¿Cuándo aparece mi reporte en el mapa?</summary><p>Cuando un administrador aprueba su publicación. En Mis reportes puedes consultar la validación y, si corresponde, el motivo de rechazo o retiro.</p></details>
            <details class="panel"><summary>¿Aprobado significa que el incidente se resolvió?</summary><p>No. EcoReport valida la publicación; no verifica ni realiza la atención de incidentes.</p></details>
            <details class="panel"><summary>¿Por qué no puedo reportar en cualquier ubicación?</summary><p>Se utiliza un contorno terrestre de referencia de Panamá. No es una delimitación oficial marítima o catastral.</p></details>
            <details class="panel"><summary>¿Cómo modifico mis datos?</summary><p>Abre Mi perfil y confirma tu contraseña actual al guardar cambios.</p></details>
        </div>
    </section>
    <div class="callout"><div><h2>El cambio comienza en nuestro entorno.</h2><p>Explora el mapa y comparte observaciones responsables. EcoReport PA no sustituye a los canales oficiales de denuncia ni garantiza la atención de un caso.</p></div><a class="button" href="../index.php#mapa-container">Explorar el mapa <span aria-hidden="true">→</span></a></div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../shared/info-layout.php';
