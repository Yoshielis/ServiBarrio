<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('profesional');

$u = Auth::usuario();
$pdo = Database::get();

$st = $pdo->prepare('SELECT id FROM profesionales WHERE usuario_id = ?');
$st->execute([$u['id']]);
$profId = (int) $st->fetchColumn();
if (!$profId) { header('Location: ' . u('app/perfiles/perfil_publicar.php')); exit; }

$filtro = $_GET['estado'] ?? 'pendiente';
$validos = ['pendiente','aceptada','completada','cancelada','todas'];
if (!in_array($filtro, $validos, true)) $filtro = 'pendiente';

$sql = 'SELECT s.*, u.nombre AS vecino FROM solicitudes s
          JOIN usuarios u ON u.id = s.usuario_id
         WHERE s.profesional_id = ?';
$params = [$profId];
if ($filtro !== 'todas') { $sql .= ' AND s.estado = ?'; $params[] = $filtro; }
$sql .= ' ORDER BY s.creado_en DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$solicitudes = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Bandeja · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../resources/partials/nav_profesional.php'; ?>
<main class="panel">
  <h1>Bandeja de solicitudes</h1>
  <nav class="filtros bandeja-filtros" aria-label="Filtrar solicitudes por estado">
    <?php foreach (['pendiente'=>'Pendientes','aceptada'=>'Aceptadas','completada'=>'Completadas','cancelada'=>'Canceladas','todas'=>'Todas'] as $k=>$lbl): ?>
      <a href="?estado=<?= $k ?>" class="<?= $filtro===$k?'activo':'' ?>" <?= $filtro===$k?'aria-current="page"':'' ?>><?= $lbl ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if (!$solicitudes): ?>
    <p class="vacio">No hay solicitudes en esta vista.</p>
  <?php else: ?>
    <ul class="lista-solicitudes bandeja-lista">
      <?php foreach ($solicitudes as $s): ?>
        <li>
          <a class="solicitud-card" href="<?= u('app/solicitudes/solicitud_detalle.php') ?>?id=<?= (int) $s['id'] ?>">
            <div class="solicitud-card-head">
              <div>
                <p class="solicitud-card-label">Solicitud #<?= (int) $s['id'] ?></p>
                <h2><?= htmlspecialchars($s['vecino'], ENT_QUOTES, 'UTF-8') ?></h2>
              </div>
              <span class="estado estado-<?= htmlspecialchars($s['estado'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucfirst($s['estado']), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <p class="solicitud-card-description"><?= htmlspecialchars(mb_strimwidth($s['descripcion'], 0, 180, '…'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="solicitud-card-footer">
              <small>Enviada el <?= htmlspecialchars(hora_db((string) ($s['creado_en'] ?? ''), 'd/m/Y H:i'), ENT_QUOTES, 'UTF-8') ?></small>
              <span class="solicitud-card-action">Ver solicitud <span aria-hidden="true">→</span></span>
            </div>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</main>
</body>
</html>
