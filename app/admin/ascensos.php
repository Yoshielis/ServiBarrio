<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$aviso = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $aid = (int) ($_POST['id'] ?? 0);
    $decision = postString('decision');
    $nota = trim(postString('nota'));

    if ($aid <= 0 || !in_array($decision, ['aprobado','rechazado'], true)) {
        $error = 'Decisión no válida.';
    } elseif ($decision === 'rechazado' && $nota === '') {
        $error = 'El motivo es obligatorio al rechazar.';
    } elseif (mb_strlen($nota) > 255) {
        $error = 'La nota no puede superar 255 caracteres.';
    } else {
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM ascensos WHERE id = ? AND estado = ? FOR UPDATE');
            $st->execute([$aid, 'pendiente']);
            $a = $st->fetch();

            if (!$a) {
                throw new RuntimeException('El ascenso no existe o ya fue revisado.');
            }

            $pdo->prepare(
                'UPDATE ascensos SET estado = ?, revisado_por = ?, revisado_en = NOW(), nota_admin = ? WHERE id = ?'
            )->execute([$decision, $u['id'], $nota, $aid]);

            if ($decision === 'aprobado') {
                $pdo->prepare('UPDATE profesionales SET nivel = ?, nivel_actualizado_en = ? WHERE id = ?')
                    ->execute([(int) $a['nivel_solicitado'], date('Y-m-d'), (int) $a['profesional_id']]);
            }
            Contacto::auditar((int) $u['id'], 'ascenso_' . $decision, 'ascenso ' . $aid);
            $pdo->commit();
            $aviso = 'Ascenso ' . $decision . '.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $error = $e->getMessage() === 'El ascenso no existe o ya fue revisado.'
                ? $e->getMessage()
                : 'No se pudo procesar el ascenso.';
        }
    }
}

$st = $pdo->query(
    'SELECT a.*, u.nombre, p.nivel AS nivel_actual FROM ascensos a
       JOIN profesionales p ON p.id = a.profesional_id
       JOIN usuarios u      ON u.id = p.usuario_id
      WHERE a.estado = \'pendiente\' ORDER BY a.creado_en'
);
$pendientes = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ascensos · ServiBarrio</title>
  <link rel="icon" href="<?= u('favicon.ico') ?>">

  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../resources/partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Ascensos pendientes</h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

  <?php if (!$pendientes): ?>
    <p class="vacio">No hay solicitudes de ascenso pendientes.</p>
  <?php else: ?>
    <ul class="lista-ascensos">
      <?php foreach ($pendientes as $a): ?>
        <li>
          <h2><?= htmlspecialchars($a['nombre']) ?></h2>
          <p>Nivel actual <?= (int) $a['nivel_actual'] ?> → solicita <?= (int) $a['nivel_solicitado'] ?></p>
          <p><?= nl2br(htmlspecialchars($a['justificacion'])) ?></p>
          <details class="form-disclosure">
            <summary class="btn mini">Revisar ascenso</summary>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <label>Nota <input name="nota" maxlength="255"></label>
              <button class="btn" name="decision" value="aprobado">Aprobar</button>
              <button class="btn secundario" name="decision" value="rechazado">Rechazar</button>
            </form>
          </details>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</main>
</body>
</html>
