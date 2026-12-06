<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Pago.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$aviso = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $rid = (int) ($_POST['id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $resolucion = trim($_POST['resolucion'] ?? '');

    $st = $pdo->prepare(
        'SELECT * FROM reclamos
          WHERE id = ? AND estado IN (?, ?)'
    );
    $st->execute([$rid, 'abierto', 'en_revision']);
    $r = $st->fetch();

    if (!$r) {
        $error = 'El reclamo no existe o ya fue cerrado.';
    } elseif ($resolucion === '') {
        $error = 'Escribe la resolución antes de guardar.';
    } elseif (!in_array($decision, ['reembolsar', 'liberar', 'revision'], true)) {
        $error = 'Decisión no válida.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($decision === 'reembolsar') {
                if (!Pago::reembolsar((int) $r['orden_id'], 'Reclamo #' . $rid . ': ' . $resolucion)) {
                    throw new RuntimeException('La orden no está retenida ni liberada; no se puede reembolsar.');
                }
                $pdo->prepare('UPDATE solicitudes SET estado = ? WHERE id = (SELECT solicitud_id FROM ordenes_pago WHERE id = ?)')
                    ->execute(['cancelada', (int) $r['orden_id']]);
                $pdo->prepare('UPDATE reclamos SET estado = ?, resolucion = ? WHERE id = ?')
                    ->execute(['resuelto', $resolucion, $rid]);
            } elseif ($decision === 'liberar') {
                if (!Pago::liberar((int) $r['orden_id'], (int) $u['id'])) {
                    throw new RuntimeException('La orden no está retenida; no se puede liberar el pago.');
                }
                $pdo->prepare('UPDATE reclamos SET estado = ?, resolucion = ? WHERE id = ?')
                    ->execute(['rechazado', $resolucion, $rid]);
            } else {
                $pdo->prepare('UPDATE reclamos SET estado = ?, resolucion = ? WHERE id = ?')
                    ->execute(['en_revision', $resolucion, $rid]);
            }

            $pdo->commit();
            $aviso = 'Reclamo actualizado.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'No se pudo procesar el reclamo: ' . $e->getMessage();
        }
    }
}

$st = $pdo->query(
    'SELECT r.*, u.nombre, o.referencia, o.monto, o.estado AS estado_pago
       FROM reclamos r
       JOIN usuarios u          ON u.id = r.usuario_id
       LEFT JOIN ordenes_pago o ON o.id = r.orden_id
      WHERE r.estado IN (\'abierto\',\'en_revision\')
      ORDER BY r.creado_en'
);
$reclamos = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reclamos · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<<<<<<< HEAD
<<<<<<< HEAD


=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Reclamos abiertos</h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

  <?php if (!$reclamos): ?>
    <p class="vacio">No hay reclamos pendientes.</p>
  <?php else: ?>
    <?php foreach ($reclamos as $r): ?>
      <article class="reclamo">
        <h2>Reclamo #<?= (int) $r['id'] ?> · <?= htmlspecialchars((string) $r['nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Orden <?= htmlspecialchars((string) ($r['referencia'] ?? 'sin orden'), ENT_QUOTES, 'UTF-8') ?> ·
           $<?= number_format((float) ($r['monto'] ?? 0), 2) ?> ·
           pago <?= htmlspecialchars((string) ($r['estado_pago'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= nl2br(htmlspecialchars((string) $r['motivo'], ENT_QUOTES, 'UTF-8')) ?></p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <label>Resolución <textarea name="resolucion" rows="3" required></textarea></label>
          <button class="btn" name="decision" value="reembolsar">Reembolsar al vecino</button>
          <button class="btn" name="decision" value="liberar">Liberar pago al profesional</button>
          <button class="btn secundario" name="decision" value="revision">Marcar en revisión</button>
        </form>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
</body>
</html>
