<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('vecino');

$u = Auth::usuario();
$pdo = Database::get();

$st = $pdo->prepare(
    'SELECT s.*, u.nombre AS profesional, o.referencia, o.estado AS estado_pago
       FROM solicitudes s
       JOIN profesionales p ON p.id = s.profesional_id
       JOIN usuarios u      ON u.id = p.usuario_id
       LEFT JOIN ordenes_pago o ON o.solicitud_id = s.id
      WHERE s.usuario_id = ?
      ORDER BY s.creado_en DESC'
);
$st->execute([$u['id']]);
$solicitudes = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mis solicitudes · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<header class="cabecera header-mi-cuenta header-role" data-role="<?= htmlspecialchars($u['rol'], ENT_QUOTES, 'UTF-8') ?>">
  <a class="marca" href="<?= $u['rol'] === 'admin' ? u('app/admin/index.php') : u('app/paginas/inicio.php') ?>">
    <img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44" loading="eager" decoding="async">
    <span>ServiBarrio</span><small class="role-badge"><?= htmlspecialchars(ucfirst($u['rol']), ENT_QUOTES, 'UTF-8') ?></small>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/../../resources/partials/back.php'; ?>
    <details class="nav-menu">
      <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
      <nav class="nav-publica" aria-label="Mi cuenta">
        <a href="<?= u('index.php') ?>">Buscar</a>
        <a href="<?= u('app/solicitudes/mis-solicitudes.php') ?>">Mis solicitudes</a>
        <a href="<?= u('app/reclamos/mis-reclamos.php') ?>">Mis reclamos</a>
        <a href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
        <?php if ($u['rol'] === 'profesional'): ?><a href="<?= u('app/perfiles/mis-servicios.php') ?>">Mis servicios</a><a href="<?= u('app/perfiles/portafolio.php') ?>">Portafolio</a><?php endif; ?>
        <a class="btn-logout" href="<?= u('app/auth/logout.php') ?>">Cerrar sesión</a>
      </nav>
    </details>
  </div>
</header>
<main class="panel">
  <h1>Mis solicitudes</h1>
  <?php if (!$solicitudes): ?>
    <p class="vacio">Aún no has hecho solicitudes. <a href="<?= u('index.php') ?>">Busca un profesional</a>.</p>
  <?php else: ?>
    <table class="tabla">
      <thead><tr><th>Profesional</th><th>Descripción</th><th>Estado</th><th>Pago</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($solicitudes as $s): ?>
        <tr>
          <td><?= htmlspecialchars($s['profesional']) ?></td>
          <td><?= htmlspecialchars(mb_strimwidth($s['descripcion'], 0, 60, '…')) ?></td>
          <td><span class="estado estado-<?= $s['estado'] ?>"><?= $s['estado'] ?></span></td>
          <td><?= $s['estado_pago'] ? htmlspecialchars($s['estado_pago']) : '—' ?></td>
          <td><a href="<?= u('app/solicitudes/solicitud_detalle.php') ?>?id=<?= (int) $s['id'] ?>">Ver</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>
</body>
</html>
