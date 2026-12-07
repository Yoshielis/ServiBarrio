<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('vecino');

$u = Auth::usuario();
$pdo = Database::get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $rid = (int) ($_POST['id'] ?? 0);
    $accion = postString('accion');
    if ($accion === 'editar') {
        $motivo = trim(postString('motivo'));
        if (mb_strlen($motivo) >= 30 && mb_strlen($motivo) <= 2000) {
            // Solo puede corregir si administración no ha empezado revisión.
            $pdo->prepare('UPDATE reclamos SET motivo = ? WHERE id = ? AND usuario_id = ? AND estado = \'abierto\'')
                ->execute([$motivo, $rid, $u['id']]);
        }
    } elseif ($accion === 'eliminar') {
        // No se retira un reclamo que administración ya está revisando.
        $pdo->prepare('DELETE FROM reclamos WHERE id = ? AND usuario_id = ? AND estado = \'abierto\'')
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
<?php require __DIR__ . '/../../resources/partials/nav_vecino.php'; ?>
<main class="panel">
  <h1>Mis reclamos</h1>
  <p class="nota">Aquí ves estado, motivo, pago y <strong>resolución</strong>.</p>
  <details class="form-disclosure">
    <summary class="btn mini">Filtrar reclamos</summary>
    <form method="get" class="buscador">
      <label>Estado <select name="estado">
        <option value="todos">Todos</option><option value="abierto" <?= $estado==='abierto'?'selected':'' ?>>Abierto</option>
        <option value="en_revision" <?= $estado==='en_revision'?'selected':'' ?>>En revisión</option><option value="resuelto" <?= $estado==='resuelto'?'selected':'' ?>>Resuelto</option>
        <option value="rechazado" <?= $estado==='rechazado'?'selected':'' ?>>Rechazado</option>
      </select></label><button class="btn">Filtrar</button>
    </form>
  </details>

  <?php if (!$reclamos): ?><p class="vacio">No tienes reclamos.</p><?php else: ?>
    <table class="tabla">
      <thead><tr><th>Reclamo</th><th>Solicitud / orden</th><th>Estado</th><th>Motivo</th><th>Resolución</th><th>Fecha</th></tr></thead>
      <tbody>
      <?php foreach ($reclamos as $r): ?>
        <tr>
          <td>#<?= (int)$r['id'] ?><br>$<?= number_format((float)$r['monto'],2) ?><br><?= rh($r['estado_pago']) ?></td>
          <td><a href="<?= u('app/solicitudes/solicitud_detalle.php') ?>?id=<?= (int)$r['solicitud_id'] ?>">Solicitud #<?= (int)$r['solicitud_id'] ?></a><br><?= rh($r['referencia']) ?><br><small><?= rh($r['solicitud']) ?></small></td>
          <td><?= rh($r['estado']) ?></td><td><?= nl2br(rh($r['motivo'])) ?></td>
          <td><strong><?= rh($r['resolucion'] ?? 'Aún no hay resolución.') ?></strong></td><td><?= rh(hora_db((string) ($r['creado_en'] ?? ''), 'd/m/Y H:i')) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>
</body></html>
