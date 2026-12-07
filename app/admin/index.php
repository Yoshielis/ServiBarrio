<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('admin');

$pdo = Database::get();
$stats = [
    'usuarios'      => (int) $pdo->query('SELECT COUNT(*) FROM usuarios WHERE activo = 1')->fetchColumn(),
    'profesionales' => (int) $pdo->query("SELECT COUNT(*) FROM profesionales WHERE estado = 'publicado'")->fetchColumn(),
    'categorias'    => (int) $pdo->query('SELECT COUNT(*) FROM categorias WHERE activa = 1')->fetchColumn(),
    'solicitudes'   => (int) $pdo->query('SELECT COUNT(*) FROM solicitudes')->fetchColumn(),
    'retenido'      => (float) $pdo->query("SELECT COALESCE(SUM(monto),0) FROM ordenes_pago WHERE estado = 'retenido'")->fetchColumn(),
    'ascensos'      => (int) $pdo->query("SELECT COUNT(*) FROM ascensos WHERE estado = 'pendiente'")->fetchColumn(),
    'reclamos'      => (int) $pdo->query("SELECT COUNT(*) FROM reclamos WHERE estado = 'abierto'")->fetchColumn(),
    'resenas'       => (int) $pdo->query("SELECT COUNT(*) FROM resenas WHERE estado = 'pendiente'")->fetchColumn(),
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../resources/partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Panel administrativo</h1>
  <p class="admin-dashboard-intro">Resumen de actividad y accesos a las funciones de administración.</p>

  <section class="admin-dashboard-grid" aria-label="Funciones de administración">
    <article class="admin-dashboard-card">
      <div>
        <p class="admin-dashboard-label">Gestión de cuentas</p>
        <h2>Usuarios</h2>
        <strong class="admin-dashboard-count"><?= number_format($stats['usuarios']) ?></strong>
        <p class="admin-dashboard-description">usuarios activos</p>
        <p class="admin-dashboard-note"><?= number_format($stats['profesionales']) ?> perfiles profesionales publicados</p>
      </div>
      <a class="admin-dashboard-link" href="<?= u('app/admin/usuarios.php') ?>">Administrar usuarios <span aria-hidden="true">→</span></a>
    </article>

    <article class="admin-dashboard-card">
      <div>
        <p class="admin-dashboard-label">Organización del directorio</p>
        <h2>Categorías</h2>
        <strong class="admin-dashboard-count"><?= number_format($stats['categorias']) ?></strong>
        <p class="admin-dashboard-description">categorías activas</p>
      </div>
      <a class="admin-dashboard-link" href="<?= u('app/admin/categorias.php') ?>">Administrar categorías <span aria-hidden="true">→</span></a>
    </article>

    <article class="admin-dashboard-card">
      <div>
        <p class="admin-dashboard-label">Niveles profesionales</p>
        <h2>Ascensos</h2>
        <strong class="admin-dashboard-count"><?= number_format($stats['ascensos']) ?></strong>
        <p class="admin-dashboard-description">solicitudes pendientes</p>
      </div>
      <a class="admin-dashboard-link" href="<?= u('app/admin/ascensos.php') ?>">Revisar ascensos <span aria-hidden="true">→</span></a>
    </article>

    <article class="admin-dashboard-card">
      <div>
        <p class="admin-dashboard-label">Atención de casos</p>
        <h2>Reclamos</h2>
        <strong class="admin-dashboard-count"><?= number_format($stats['reclamos']) ?></strong>
        <p class="admin-dashboard-description">reclamos abiertos</p>
      </div>
      <a class="admin-dashboard-link" href="<?= u('app/admin/reclamos.php') ?>">Gestionar reclamos <span aria-hidden="true">→</span></a>
    </article>

    <article class="admin-dashboard-card">
      <div>
        <p class="admin-dashboard-label">Calidad del servicio</p>
        <h2>Reseñas</h2>
        <strong class="admin-dashboard-count"><?= number_format($stats['resenas']) ?></strong>
        <p class="admin-dashboard-description">reseñas por moderar</p>
      </div>
      <a class="admin-dashboard-link" href="<?= u('app/admin/resenas.php') ?>">Moderar reseñas <span aria-hidden="true">→</span></a>
    </article>
  </section>

  <section class="admin-dashboard-summary" aria-label="Resumen del sistema">
    <article><span>Solicitudes registradas</span><strong><?= number_format($stats['solicitudes']) ?></strong></article>
    <article><span>Pagos retenidos</span><strong>$<?= number_format($stats['retenido'], 2) ?></strong></article>
  </section>
</main>
</body>
</html>
