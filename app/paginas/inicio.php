<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

$roles = [
    [
        'icono' => 'resources/img/icons/sb-community.svg',
        'titulo' => 'Vecino',
        'texto' => 'Busca servicios, compara perfiles, solicita trabajo, sigue el estado, paga en modo simulado y deja reseña.',
        'accion' => 'Buscar profesionales',
        'url' => 'index.php',
    ],
    [
        'icono' => 'resources/img/icons/sb-tools.svg',
        'titulo' => 'Profesional',
        'texto' => 'Publica perfil, servicios y portafolio, recibe solicitudes, gestiona su trabajo y pide ascenso de verificación.',
        'accion' => 'Crear cuenta profesional',
        'url' => 'app/auth/registro.php',
    ],
    [
        'icono' => 'resources/img/icons/sb-shield.svg',
        'titulo' => 'Administrador',
        'texto' => 'Modera usuarios, categorías, ascensos, reseñas, reclamos y pagos; garantiza orden y responde a la comunidad.',
        'accion' => 'Conocer el equipo',
        'url' => 'app/paginas/miembros.php',
    ],
];

$features = [
    ['resources/img/icons/sb-search.svg', 'Búsqueda inteligente', 'Filtra por oficio, categoría, zona y nivel de verificación.'],
    ['resources/img/icons/sb-user.svg', 'Perfiles públicos', 'Nombre, zona, experiencia, servicios, portafolio y reseñas reales.'],
    ['resources/img/icons/sb-camera.svg', 'Portafolio visual', 'Profesionales y reseñas pueden añadir imágenes; texto alternativo incluido.'],
    ['resources/img/icons/sb-document.svg', 'Solicitud principio a fin', 'Solicitar, aceptar, definir monto, pago simulado, cerrar, reseña.'],
    ['resources/img/icons/sb-card.svg', 'Pagos simulados', 'Flujo de orden, retención, liberación, reembolso y comisión sin dinero real.'],
    ['resources/img/icons/sb-warning.svg', 'Reclamos', 'Abrir, revisar, liberar o reembolsar según las reglas del servicio.'],
    ['resources/img/icons/sb-lock.svg', 'Control de acceso', 'Roles, sesiones, protección contra acciones no autorizadas y protección de páginas.'],
    ['resources/img/icons/sb-grid.svg', 'API JSON', 'Crear, consultar, actualizar y desactivar información; autenticación por token.'],
    ['resources/img/icons/sb-database.svg', 'PHP + MySQL', 'Persistencia relacional, migraciones SQL, datos demo y PHP puro.'],
    ['resources/img/icons/sb-learn.svg', 'UWE', 'Requisitos, contenido, navegación, presentación y trazabilidad.'],
    ['resources/img/icons/sb-accessibility.svg', 'Accesible', 'Navegación semántica, foco visible, texto alternativo, movimiento reducido.'],
    ['resources/img/icons/sb-globe.svg', 'Portable', 'PHP puro, rutas `__DIR__`, configuración local, GitHub y XAMPP.'],
];

$flow = [
    ['01', 'Explorar', 'El vecino busca oficio, zona, categoría y nivel.'],
    ['02', 'Elegir', 'Compara servicios, experiencia, portafolio y reseñas.'],
    ['03', 'Solicitar', 'Escribe problema, dirección, fecha y método.'],
    ['04', 'Coordinar', 'El profesional acepta y define monto acordado.'],
    ['05', 'Pagar', 'Simula pago, retención, liberación o reembolso.'],
    ['06', 'Cerrar', 'Confirma trabajo; reseña o reclamo; revisión admin.'],
];

$faq = [
    [
        'q' => '¿ServiBarrio es una plataforma de pagos real?',
        'a' => 'No. Los pagos son simulados para demostración. No se cobra dinero real ni se sustituye una pasarela bancaria.',
    ],
    [
        'q' => '¿ServiBarrio contrata o garantiza profesionales?',
        'a' => 'No. ServiBarrio facilita contacto y muestra verificaciones informativas; las partes contratan entre sí. No garantiza calidad.',
    ],
    [
        'q' => '¿Qué significa verificado?',
        'a' => 'Indica controles del directorio, no que el trabajo sea perfecto. Reseñas, reclamos y reputación ayudan a evaluar.',
    ],
    [
        'q' => '¿Qué tecnología usa?',
        'a' => 'PHP puro, HTML5, CSS3, JavaScript, MySQL/MariaDB, API JSON propia, SQL, sesiones y PDO.',
    ],
    [
        'q' => '¿Puede usarse en GitHub?',
        'a' => 'Sí. Proyecto portable, sin build obligatorio, con README, SQL, migraciones, config ejemplo, secretos fuera de Git.',
    ],
    [
        'q' => '¿Cómo se protegen los datos?',
        'a' => 'Prepared statements, control de acceso, CSRF, sesiones, no direcciones exactas públicas, no cédula pública, config local.',
    ],
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ServiBarrio · Servicios verificados del barrio</title>
  <meta name="description" content="ServiBarrio es un directorio web PHP para encontrar, solicitar, coordinar, cerrar y reseñar servicios del barrio con profesionales verificados.">
  <meta name="theme-color" content="#2e1a0f">
  <link rel="icon" href="<?= u('favicon.ico') ?>">

  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/inicio.css') ?>">
</head>
<body class="landing">


<a class="skip-link" href="#contenido">Saltar al contenido</a>

<?php if (Auth::usuario()): ?>
  <?php require __DIR__ . '/../../resources/partials/nav_role.php'; ?>
<?php else: ?>
<header class="landing-nav">
  <a class="landing-brand" href="<?= u('app/paginas/inicio.php') ?>">
    <img class="brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>"
     alt="ServiBarrio"
     loading="eager"
     fetchpriority="high"
     decoding="async">
    <span>ServiBarrio</span>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/../../resources/partials/back.php'; ?>
  <details class="nav-menu">
    <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
    <nav aria-label="Navegación principal">
      <a href="#que-es">Qué es</a>
      <a href="#como-funciona">Cómo funciona</a>
      <a href="#funciones">Funciones</a>
      <a href="#tecnologia">Tecnología</a>
      <a href="<?= u('app/paginas/miembros.php') ?>">Miembros</a>
      <a href="<?= u('app/paginas/terminos.php') ?>">Términos</a>
      <a href="<?= u('app/paginas/privacidad.php') ?>">Privacidad</a>
      <span class="menu-actions"><a class="ghost" href="<?= u('app/auth/login.php') ?>">Entrar</a><a class="primary" href="<?= u('index.php') ?>">Explorar</a></span>
    </nav>
  </details>
  </div>
</header><?php endif; ?>

<main id="contenido">
  <section class="hero-landing" aria-labelledby="hero-title">
    <div class="hero-copy">
      <p class="eyebrow">PHP · UWE · Panamá · Proyecto semestral</p>
      <h1 id="hero-title">Tu barrio, con servicios <span>claros y verificados.</span></h1>
      <p class="hero-lead">
        ServiBarrio conecta vecinos y profesionales, ordena solicitudes, acompaña el pago simulado y cierra con reseñas. Sin ocultar qué se comprobó.
      </p>
      <div class="hero-actions">
        <a class="primary large" href="<?= u('index.php') ?>">Buscar profesionales</a>
        <a class="ghost large" href="#como-funciona">Ver proceso</a>
        <a class="ghost large" href="<?= u('app/paginas/miembros.php') ?>">Conocer 4 integrantes</a>
      </div>
      <ul class="hero-tags" aria-label="Pilares">
        <li>Sin dinero real</li>
        <li>Sin cédula pública</li>
        <li>No garantiza calidad</li>
        <li>PHP + API</li>
      </ul>
    </div>

    <aside class="hero-panel" aria-label="Resumen dinámico">
      <div class="orbit" aria-hidden="true">
        <img class="orbit-core orbit-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="">
        <span class="orbit-node node-1"><img src="<?= u('resources/img/icons/sb-community.svg') ?>" alt=""></span>
        <span class="orbit-node node-2"><img src="<?= u('resources/img/icons/sb-tools.svg') ?>" alt=""></span>
        <span class="orbit-node node-3"><img src="<?= u('resources/img/icons/sb-shield.svg') ?>" alt=""></span>
        <span class="orbit-node node-4"><img src="<?= u('resources/img/icons/sb-camera.svg') ?>" alt=""></span>
      </div>
      <div class="stat-grid">
        <article><strong data-counter="4">4</strong><span>Integrantes</span></article>
        <article><strong data-counter="3">3</strong><span>Roles</span></article>
        <article><strong data-counter="6">6</strong><span>Etapas</span></article>
        <article><strong data-counter="100">100</strong><span>% SQL local</span></article>
      </div>
    </aside>
  </section>

  <section class="marquee" aria-label="Temas del proyecto">
    <div class="marquee-track">
      <span>Servicios del barrio</span><span>UWE</span><span>PHP puro</span><span>MySQL/MariaDB</span><span>API JSON</span><span>Reseñas</span><span>Reclamos</span><span>Portafolio</span><span>Accesibilidad</span>
      <span aria-hidden="true">Servicios del barrio</span><span aria-hidden="true">UWE</span><span aria-hidden="true">PHP puro</span><span aria-hidden="true">MySQL/MariaDB</span><span aria-hidden="true">API JSON</span><span aria-hidden="true">Reseñas</span><span aria-hidden="true">Reclamos</span><span aria-hidden="true">Portafolio</span><span aria-hidden="true">Accesibilidad</span>
    </div>
  </section>

  <section id="que-es" class="section landing-section" data-reveal>
    <p class="eyebrow">Qué es</p>
    <h2>Un directorio que no se queda en “encuentra un contacto”.</h2>
    <div class="split-grid">
      <div class="prose">
        <p>
          <strong>ServiBarrio</strong> es una aplicación web semestral en PHP puro para un directorio de servicios de barrio en Panamá.
          No es una red social, ni empleador, ni pasarela bancaria real. Es un sistema para ordenar información, completar una tarea principio a fin y moderarla.
        </p>
        <p>
          Vecinos buscan, comparan, solicitan y evalúan. Profesionales muestran perfil, servicios, portafolio y disponibilidad. Admin modera. API permite integrar información.
        </p>
      </div>
      <ul class="check-list">
        <li>Contacto local, no mil peticiones por segundo.</li>
        <li>Nivel de verificación informativo, no garantía.</li>
        <li>No expone dirección exacta ni número de cédula.</li>
        <li>Reseñas tras cierre; reclamos; moderación.</li>
        <li>Pagos simulados; no sustituyen pasarela real.</li>
        <li>Proceso documentado con requisitos, UWE, DB, API y pruebas.</li>
      </ul>
    </div>
  </section>

  <section class="section role-section" data-reveal aria-labelledby="roles-title">
    <p class="eyebrow">Personas</p>
    <h2 id="roles-title">Una experiencia distinta para cada rol</h2>
    <div class="role-tabs" role="tablist" aria-label="Roles">
      <button type="button" role="tab" aria-selected="true" aria-controls="rol-vecino" id="tab-vecino" data-tab="rol-vecino">Vecino</button>
      <button type="button" role="tab" aria-selected="false" aria-controls="rol-profesional" id="tab-profesional" data-tab="rol-profesional">Profesional</button>
      <button type="button" role="tab" aria-selected="false" aria-controls="rol-admin" id="tab-admin" data-tab="rol-admin">Admin</button>
    </div>
    <?php foreach ($roles as $i => $rol): ?>
      <?php $roleId = ['rol-vecino', 'rol-profesional', 'rol-admin'][$i]; ?>
      <article id="<?= e($roleId) ?>" class="role-card" role="tabpanel" aria-labelledby="tab-<?= e(['vecino','profesional','admin'][$i]) ?>" <?= $i === 0 ? '' : 'hidden' ?>>
        <div class="role-icon" aria-hidden="true"><img src="<?= u($rol['icono']) ?>" alt=""></div>
        <h3><?= e($rol['titulo']) ?></h3>
        <p><?= e($rol['texto']) ?></p>
        <a class="primary" href="<?= u($rol['url']) ?>"><?= e($rol['accion']) ?></a>
      </article>
    <?php endforeach; ?>
  </section>

  <section id="como-funciona" class="section" data-reveal>
    <p class="eyebrow">Proceso principal</p>
    <h2>Principio a fin, con estados claros</h2>
    <ol class="flow">
      <?php foreach ($flow as $step): ?>
        <li data-reveal>
          <span class="flow-num"><?= e($step[0]) ?></span>
          <h3><?= e($step[1]) ?></h3>
          <p><?= e($step[2]) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <section id="funciones" class="section feature-section" data-reveal>
    <p class="eyebrow">Funciones</p>
    <h2>Todo lo que ya está pensado en el proyecto</h2>
    <div class="feature-grid">
      <?php foreach ($features as $f): ?>
        <article class="feature-card" data-reveal>
          <span class="feature-icon" aria-hidden="true"><img src="<?= u($f[0]) ?>" alt=""></span>
          <h3><?= e($f[1]) ?></h3>
          <p><?= e($f[2]) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="section faq" data-reveal aria-labelledby="faq-title">
    <p class="eyebrow">Preguntas</p>
    <h2 id="faq-title">Aclaraciones importantes</h2>
    <div class="faq-list">
      <?php foreach ($faq as $i => $item): ?>
        <details <?= $i === 0 ? 'open' : '' ?>>
          <summary><?= e($item['q']) ?></summary>
          <p><?= e($item['a']) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </section>

</main>

<footer class="landing-footer">
  <div>
    <strong>ServiBarrio</strong>
    <p>Directorio de servicios verificados del barrio. PHP puro · UTP Ingeniería Web · Proyecto Semestral.</p>
  </div>
  <nav aria-label="Legal y proyecto">
    <a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a>
    <a href="<?= u('index.php') ?>">Directorio</a>
    <a href="<?= u('app/paginas/miembros.php') ?>">Miembros</a>
    <a href="<?= u('app/paginas/terminos.php') ?>">Términos</a>
    <a href="<?= u('app/paginas/privacidad.php') ?>">Privacidad</a>
    <a href="<?= u('app/paginas/terminos.php') ?>">Legal</a>
    <a href="<?= u('api-directorio.php') ?>">Directorio vía API</a>
  </nav>
  <p class="footer-note">No dinero real. No garantía de calidad. No cédula ni dirección exacta pública. Ver términos/privacidad.</p>
</footer>

<script src="<?= u('resources/js/inicio.js') ?>" defer></script>
</body>
</html>
