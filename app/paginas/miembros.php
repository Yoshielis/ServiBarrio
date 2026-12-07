<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';


$miembros = [
    [
        'id' => 1,
        'nombre' => 'Onassis Alvarez',
        'rol' => 'Tester y Lider',
        'inicial' => 'OA',
        'color' => '#5a1d6a',
        'imagen' => 'resources/img/miembros/Onii.jpeg',
        'alt' => 'Onassis Alvarez',
        'ubicacion' => 'Mañanitas, Panamá',
        'bio' => 'Programador en linux, analista de sistemas y Auditorias',
        'responsabilidades' => ['Análisis y alcance', 'Testing', 'Trazabilidad'],
        'email' => '',
        'github' => '',

    ],
    [
        'id' => 2,
        'nombre' => 'Josephine Martínez',
        'rol' => 'estratega de contenido, UX y developer',
        'inicial' => 'JM',
        'color' => '#0d9e92',
        'imagen' => 'resources/img/miembros/yosh.jpg',
        'alt' => 'Josephine Martínez',
        'ubicacion' => 'Don Bosco, veranillo, Panamá',
        'bio' => 'Diseñadora de experiencia de usuario, desarrolladora web y estratega de contenido.',
        'responsabilidades' => ['Backend PHP', 'QA', 'Base de datos'],
        'email' => 'josemartsaa@gmail.com',
        'github' => 'https://github.com/Yoshielis',
    ],
    [
        'id' => 3,
        'nombre' => 'Kahil Reyna',
        'rol' => 'desarrollador backend',
        'inicial' => 'KR',
        'color' => '#930000',
        'imagen' => 'resources/img/miembros/integrante-3.svg',
        'alt' => 'Kahil Reyna',
        'ubicacion' => 'Chorrera, Panamá',
        'bio' => 'Ingeniero enfocado en diseñar software intuitivo y accesibles para usuarios',
        'responsabilidades' => ['Backend PHP', 'Autenticación', 'UX accesible'],
        'email' => '',
        'github' => '',
    ],
    [
        'id' => 4,
        'nombre' => 'Gabriela Suazo',
        'rol' => 'desarrollador frontend',
        'inicial' => 'GS',
        'color' => '#1f2fa8',
        'imagen' => 'resources/img/miembros/Gabi.jpeg',
        'alt' => 'Gabriela Suazo',
        'ubicacion' => 'San Miguelito, Panamá',
        'bio' => 'Dedicada al detalle y al estilo en cada proyecto para aportar elegancia y credebilidad.',
        'responsabilidades' => ['Frontend', 'UX', 'QA'],
        'email' => '',
        'github' => '',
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
  <link rel="icon" href="<?= u('favicon.ico') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/inicio.css') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/miembros.css') ?>">
</head>
<body class="landing members-page">


<a class="skip-link" href="#contenido">Saltar al contenido</a>
<?php if (Auth::usuario()): ?>
  <?php require __DIR__ . '/../../resources/partials/nav_role.php'; ?>
<?php else: ?>
<header class="landing-nav">
  <a class="landing-brand" href="<?= u('app/paginas/inicio.php') ?>"><img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44"><span>ServiBarrio</span></a>
  <div class="header-acciones">
    <?php require __DIR__ . '/../../resources/partials/back.php'; ?>
    <nav><a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a><a href="<?= u('index.php') ?>">Directorio</a><a href="#equipo">Equipo</a><a href="<?= u('app/paginas/terminos.php') ?>">Términos</a><a href="<?= u('app/paginas/privacidad.php') ?>">Privacidad</a></nav>
  </div>
</header><?php endif; ?>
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
          <p class="member-location"> <?= e($m['ubicacion']) ?></p>
          <p class="member-bio"><?= e($m['bio']) ?></p>

          <section class="member-block">
            <h3>Responsabilidades</h3>
            <ul class="tag-list"><?php foreach ($m['responsabilidades'] as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ul>
          </section>

          <div class="member-links">
            <?php if ($m['email'] !== ''): ?><a href="mailto:<?= e($m['email']) ?>">Correo</a><?php endif; ?>
            <?php if ($m['github'] !== ''): ?><a href="<?= e($m['github']) ?>" rel="noopener noreferrer">GitHub</a><?php endif; ?>
            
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
