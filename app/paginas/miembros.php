<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

/**
 * Cuatro integrantes. Los datos que faltan quedan marcados como pendientes;
 * no se inventan correos, cédulas ni fotos.
 */
$miembros = [
    [
        'id' => 1,
        'nombre' => 'Integrante 1',
        'rol' => 'Rol por definir',
        'inicial' => 'I1',
        'color' => '#2e1a0f',
        'imagen' => 'resources/img/miembros/integrante-1.svg',
        'alt' => 'Foto pendiente de Integrante 1',
        'ubicacion' => 'Por definir',
        'bio' => 'Añade aquí tu presentación, formación, experiencia, enfoque de trabajo y responsabilidad en ServiBarrio.',
        'responsabilidades' => ['Análisis y alcance', 'UWE', 'Trazabilidad'],
        'contribucion' => 'Contribución por documentar: requisitos, casos de uso, evidencia, prueba.',
        'evidencia' => ['docs/uwe.md', 'docs/diagramas', 'docs/trazabilidad.md'],
        'decisiones' => 'Por documentar.',
        'email' => '',
        'github' => '',
        'sustentacion' => 'Explicar qué revisó, qué implementó y qué prueba valida.',
    ],
    [
        'id' => 2,
        'nombre' => 'Integrante 2',
        'rol' => 'Rol por definir',
        'inicial' => 'I2',
        'color' => '#4a2c1a',
        'imagen' => 'resources/img/miembros/integrante-2.svg',
        'alt' => 'Foto pendiente de Integrante 2',
        'ubicacion' => 'Por definir',
        'bio' => 'Añade aquí tu presentación, formación, experiencia, enfoque de trabajo y responsabilidad en ServiBarrio.',
        'responsabilidades' => ['Backend PHP', 'PDO', 'Autenticación'],
        'contribucion' => 'Contribución por documentar: PHP, roles, sesiones, CSRF, API.',
        'evidencia' => ['core/src', 'core/api/index.php', 'docs/api.md'],
        'decisiones' => 'Por documentar.',
        'email' => '',
        'github' => '',
        'sustentacion' => 'Explicar backend, control acceso y errores.',
    ],
    [
        'id' => 3,
        'nombre' => 'Kahil Reyna',
        'rol' => 'Backend PHP · ascensos y archivos',
        'inicial' => 'KR',
        'color' => '#7a4f33',
        'imagen' => 'resources/img/miembros/kahil-reyna.jpg',
        'alt' => 'Kahil Reyna, integrante del equipo ServiBarrio',
        'ubicacion' => 'Panamá',
        'bio' => 'Integrante del equipo. Trabajé el ascenso de nivel con sus documentos, el bloqueo de inicio de sesión por intentos fallidos y las validaciones de correo y teléfono en la cuenta.',
        'responsabilidades' => ['Backend PHP', 'Ascensos y archivos', 'Validaciones'],
        'contribucion' => 'Implementé app/solicitudes/ascenso_solicitar.php, app/admin/ascenso_detalle.php, core/src/Adjunto.php y el bloqueo por intentos en app/auth/login.php.',
        'evidencia' => ['app/solicitudes/ascenso_solicitar.php', 'app/admin/ascenso_detalle.php', 'core/src/Adjunto.php'],
        'decisiones' => 'Separé la revisión del ascenso en una página de detalle para no duplicar la validación del nivel y para guardar el motivo del rechazo.',
        'email' => '',
        'github' => '',
        'sustentacion' => 'Explicar el flujo del ascenso (transacción, archivos y auditoría), el bloqueo de login y las pruebas 5 a 11.',
    ],
    [
        'id' => 4,
        'nombre' => 'Integrante 4',
        'rol' => 'Rol por definir',
        'inicial' => 'I4',
        'color' => '#a8321f',
        'imagen' => 'resources/img/miembros/integrante-4.svg',
        'alt' => 'Foto pendiente de Integrante 4',
        'ubicacion' => 'Por definir',
        'bio' => 'Añade aquí tu presentación, formación, experiencia, enfoque de trabajo y responsabilidad en ServiBarrio.',
        'responsabilidades' => ['Base de datos', 'SQL', 'QA'],
        'contribucion' => 'Contribución por documentar: SQL, migraciones, seeds, pruebas, evidencia.',
        'evidencia' => ['database/servibarrio.sql', 'docs/pruebas.md', 'docs/diagramas/03-modelo-contenido-der.png'],
        'decisiones' => 'Por documentar.',
        'email' => '',
        'github' => '',
        'sustentacion' => 'Explicar BD, CRUD, pagos, reclamos, pruebas.',
    ],
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Miembros · ServiBarrio</title>
  <meta name="description" content="Conoce a los 4 integrantes de ServiBarrio, sus roles, responsabilidades, contribuciones y evidencia.">
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/inicio.css') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/miembros.css') ?>">
</head>
<body class="landing members-page">


<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="landing-nav">
  <a class="landing-brand" href="<?= u('app/paginas/inicio.php') ?>"><img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44"><span>ServiBarrio</span></a>
  <div class="header-acciones">
    <?php require __DIR__ . '/../../resources/partials/back.php'; ?>
    <nav><a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a><a href="<?= u('index.php') ?>">Directorio</a><a href="#equipo">Equipo</a><a href="<?= u('app/paginas/terminos.php') ?>">Términos</a><a href="<?= u('app/paginas/privacidad.php') ?>">Privacidad</a></nav>
  </div>
</header>
<main id="contenido">
  <section class="members-hero">
    <p class="eyebrow">Proyecto semestral · 4 integrantes</p>
    <h1>Equipo ServiBarrio</h1>
    <p>Cuatro integrantes, una sola aplicación. Conoce responsabilidades, contribuciones, evidencia y sustentación. Datos pendientes no se inventan.</p>
    <div class="member-kpis" data-reveal>
      <article><strong>4</strong><span>Integrantes</span></article>
      <article><strong>UWE</strong><span>Modelado</span></article>
      <article><strong>PHP</strong><span>Backend</span></article>
      <article><strong>SQL</strong><span>Persistencia</span></article>
      <article><strong>API</strong><span>JSON</span></article>
      <article><strong>QA</strong><span>Pruebas</span></article>
    </div>
  </section>

  <section id="equipo" class="members-grid" aria-label="Los 4 integrantes">
    <?php foreach ($miembros as $m): ?>
      <article class="member-card" data-reveal id="miembro-<?= (int) $m['id'] ?>">
        <div class="member-photo">
          <img src="<?= u($m['imagen']) ?>" alt="<?= e($m['alt']) ?>" loading="lazy" decoding="async">
          <span class="member-number" aria-hidden="true"><?= e($m['inicial']) ?></span>
        </div>
        <div class="member-body">
          <p class="member-role"><?= e($m['rol']) ?></p>
          <h2><?= e($m['nombre']) ?></h2>
          <p class="member-location">📍 <?= e($m['ubicacion']) ?></p>
          <p class="member-bio"><?= e($m['bio']) ?></p>

          <section class="member-block">
            <h3>Responsabilidades</h3>
            <ul class="tag-list"><?php foreach ($m['responsabilidades'] as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ul>
          </section>

          <section class="member-block">
            <h3>Contribución</h3>
            <p><?= e($m['contribucion']) ?></p>
          </section>

          <section class="member-block">
            <h3>Evidencia / enlaces</h3>
            <ul class="evidence-list"><?php foreach ($m['evidencia'] as $ev): ?><li><code><?= e($ev) ?></code></li><?php endforeach; ?></ul>
          </section>

          <section class="member-block">
            <h3>Decisiones</h3>
            <p><?= e($m['decisiones']) ?></p>
          </section>

          <section class="member-block">
            <h3>Sustentación individual</h3>
            <p><?= e($m['sustentacion']) ?></p>
          </section>

          <div class="member-links">
            <?php if ($m['email'] !== ''): ?><a href="mailto:<?= e($m['email']) ?>">Correo</a><?php endif; ?>
            <?php if ($m['github'] !== ''): ?><a href="<?= e($m['github']) ?>" rel="noopener noreferrer">GitHub</a><?php endif; ?>
            <span class="pending">Sin datos sensibles · completar datos reales</span>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <section class="section team-process" data-reveal>
    <p class="eyebrow">Trabajo conjunto</p>
    <h2>Cómo se reparte responsabilidad sin perder trazabilidad</h2>
    <div class="team-process-grid">
      <article><strong>Análisis</strong><span>Requisitos, actores, casos, alcance, riesgos.</span></article>
      <article><strong>UWE</strong><span>Contenido, navegación, presentación, trazabilidad.</span></article>
      <article><strong>Implementación</strong><span>PHP, PDO, SQL, API, CSS, JS, seguridad.</span></article>
      <article><strong>QA</strong><span>Pruebas, evidencia, limitaciones, sustentación.</span></article>
    </div>
  </section>
</main>
<footer class="landing-footer"><span>ServiBarrio</span><nav><a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a><a href="<?= u('app/paginas/terminos.php') ?>">Términos</a><a href="<?= u('app/paginas/privacidad.php') ?>">Privacidad</a></nav></footer>
<script src="<?= u('resources/js/inicio.js') ?>" defer></script>
</body>
</html>
