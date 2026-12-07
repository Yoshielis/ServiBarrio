<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirSesion();

$u = Auth::usuario();
$pdo = Database::get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $rid = (int) ($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'editar') {
        $motivo = trim($_POST['motivo'] ?? '');
        if (mb_strlen($motivo) >= 30) {
            $pdo->prepare('UPDATE reclamos SET motivo = ? WHERE id = ? AND usuario_id = ? AND estado IN (\'abierto\',\'en_revision\')')
                ->execute([$motivo, $rid, $u['id']]);
        }
    } elseif ($accion === 'eliminar') {
        $pdo->prepare('DELETE FROM reclamos WHERE id = ? AND usuario_id = ? AND estado IN (\'abierto\',\'en_revision\')')
            ->execute([$rid, $u['id']]);
    }
    header('Location: ' . u('app/reclamos/mis-reclamos.php'));
    exit;
}

$estado = $_GET['estado'] ?? 'todos';
$estados = ['todos', 'abierto', 'en_revision', 'resuelto', 'rechazado'];
if (!in_array($estado, $estados, true)) $estado = 'todos';

$sql = 'SELECT r.*, o.referencia, o.monto, o.estado AS estado_pago, o.solicitud_id, s.descripcion AS solicitud
          FROM reclamos r
          JOIN ordenes_pago o ON o.id = r.orden_id
          JOIN solicitudes s ON s.id = o.solicitud_id
         WHERE r.usuario_id = ?';
$params = [(int) $u['id']];
if ($estado !== 'todos') { $sql .= ' AND r.estado = ?'; $params[] = $estado; }
$sql .= ' ORDER BY r.creado_en DESC LIMIT 200';
$st = $pdo->prepare($sql);
$st->execute($params);
$reclamos = $st->fetchAll();

function rh(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mis reclamos · ServiBarrio</title><link rel="stylesheet" href="<?= u('resources/css/style.css') ?>"></head>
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
  <h1>Mis reclamos</h1>
  <p class="nota">Aquí ves estado, motivo, pago y <strong>resolución</strong>.</p>
  <form method="get" class="buscador">
    <label>Estado <select name="estado">
      <option value="todos">Todos</option><option value="abierto" <?= $estado==='abierto'?'selected':'' ?>>Abierto</option>
      <option value="en_revision" <?= $estado==='en_revision'?'selected':'' ?>>En revisión</option><option value="resuelto" <?= $estado==='resuelto'?'selected':'' ?>>Resuelto</option>
      <option value="rechazado" <?= $estado==='rechazado'?'selected':'' ?>>Rechazado</option>
    </select></label><button class="btn">Filtrar</button>
  </form>

  <?php if (!$reclamos): ?><p class="vacio">No tienes reclamos.</p><?php else: ?>
    <table class="tabla">
      <thead><tr><th>Reclamo</th><th>Solicitud / orden</th><th>Estado</th><th>Motivo</th><th>Resolución</th><th>Fecha</th></tr></thead>
      <tbody>
      <?php foreach ($reclamos as $r): ?>
        <tr>
          <td>#<?= (int)$r['id'] ?><br>$<?= number_format((float)$r['monto'],2) ?><br><?= rh($r['estado_pago']) ?></td>
          <td><a href="<?= u('app/solicitudes/solicitud_detalle.php') ?>?id=<?= (int)$r['solicitud_id'] ?>">Solicitud #<?= (int)$r['solicitud_id'] ?></a><br><?= rh($r['referencia']) ?><br><small><?= rh($r['solicitud']) ?></small></td>
          <td><?= rh($r['estado']) ?></td><td><?= nl2br(rh($r['motivo'])) ?></td>
          <td><strong><?= rh($r['resolucion'] ?? 'Aún no hay resolución.') ?></strong></td><td><?= rh($r['creado_en']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>
</body></html>
