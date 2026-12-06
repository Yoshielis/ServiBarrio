<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Validador.php';
Auth::exigirSesion();

$u = Auth::usuario();
$pdo = Database::get();
$sid = (int) ($_GET['solicitud'] ?? $_POST['solicitud'] ?? 0);

$st = $pdo->prepare(
<<<<<<< HEAD
<<<<<<< HEAD
    'SELECT s.id, s.usuario_id, s.estado, o.id AS orden_id, o.estado AS estado_pago
       FROM solicitudes s
=======
    'SELECT s.id, s.usuario_id, o.id AS orden_id FROM solicitudes s
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
    'SELECT s.id, s.usuario_id, o.id AS orden_id FROM solicitudes s
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
       LEFT JOIN ordenes_pago o ON o.solicitud_id = s.id
      WHERE s.id = ?'
);
$st->execute([$sid]);
$s = $st->fetch();
if (!$s || ((int) $s['usuario_id'] !== (int) $u['id'] && $u['rol'] !== 'admin')) {
    http_response_code(403); require __DIR__ . '/partials/403.php'; exit;
}

$errores = [];
$aviso = '';
<<<<<<< HEAD
<<<<<<< HEAD
$motivo = trim($_POST['motivo'] ?? '');

// Un reclamo requiere pago simulado retenido o ya liberado.
$pagoReclamable = !empty($s['orden_id']) && in_array($s['estado_pago'] ?? '', ['retenido', 'liberado'], true);
$duplicado = false;
if ($pagoReclamable && !empty($s['orden_id'])) {
    $stDup = $pdo->prepare(
        'SELECT id FROM reclamos
          WHERE orden_id = ? AND estado IN (?, ?)
          ORDER BY id DESC LIMIT 1'
    );
    $stDup->execute([(int) $s['orden_id'], 'abierto', 'en_revision']);
    $duplicado = (bool) $stDup->fetchColumn();
}

if (!$pagoReclamable) {
    $errores[] = 'Todavía no hay un pago reclamable. Necesitas una orden retenida o liberada; si no hay orden de pago, no se puede abrir reclamo.';
}
if ($duplicado) {
    $errores[] = 'Ya existe un reclamo abierto o en revisión para esta orden. Un administrador debe resolverlo antes de abrir otro.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);

    $v = (new Validador())->requerido('motivo', $motivo)->minimo('motivo', $motivo, 30);
    $errores = array_merge($errores, array_values($v->errores()));
    if (mb_strlen($motivo) > 2000) {
        $errores[] = 'El motivo no puede superar 2000 caracteres.';
    }

    if (!$errores && $pagoReclamable && !$duplicado) {
        try {
            $pdo->prepare('INSERT INTO reclamos (orden_id, usuario_id, motivo) VALUES (?,?,?)')
                ->execute([(int) $s['orden_id'], $u['id'], $motivo]);
            $aviso = 'Reclamo registrado. Un administrador lo revisará antes de liberar o reembolsar el pago.';
            $motivo = '';
        } catch (PDOException $e) {
            $errores[] = 'No se pudo registrar el reclamo. Verifica que no exista otro abierto o en revisión.';
        }
=======
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $motivo = trim($_POST['motivo'] ?? '');
    $v = (new Validador())->requerido('motivo', $motivo)->minimo('motivo', $motivo, 30);
    $errores += $v->errores();

    if (!$errores) {
        $pdo->prepare('INSERT INTO reclamos (orden_id, usuario_id, motivo) VALUES (?,?,?)')
            ->execute([(int) $s['orden_id'], $u['id'], $motivo]);
        $aviso = 'Reclamo registrado. Un administrador lo revisará antes de liberar el pago.';
<<<<<<< HEAD
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Abrir reclamo · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<<<<<<< HEAD
<<<<<<< HEAD

<div class="auth-topbar"><?php require __DIR__ . '/partials/back.php'; ?></div>

<main class="panel">
  <h1>Abrir reclamo · Solicitud #<?= (int) $sid ?></h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>
  <?php foreach ($errores as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

  <?php if ($pagoReclamable && !$duplicado): ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="solicitud" value="<?= (int) $sid ?>">
      <label>Explica qué ocurrió
        <textarea name="motivo" rows="6" required minlength="30" maxlength="2000"><?= htmlspecialchars($motivo, ENT_QUOTES, 'UTF-8') ?></textarea>
      </label>
      <p class="nota">Mínimo 30 caracteres. Describe hecho, fecha, lo acordado, daño/no entrega, y qué pides. No incluyas datos sensibles.</p>
      <button class="btn">Enviar reclamo</button>
    </form>
  <?php else: ?>
    <p class="nota">No se puede abrir formulario. Necesita una orden `retenida` o `liberada`, sin reclamo abierto/en revisión.</p>
  <?php endif; ?>

  <p><a class="btn secundario" href="solicitud_detalle.php?id=<?= (int) $sid ?>">Volver a la solicitud</a></p>
=======
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
<main class="panel">
  <h1>Abrir reclamo · Solicitud #<?= $sid ?></h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>
  <?php foreach ($errores as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <input type="hidden" name="solicitud" value="<?= $sid ?>">
    <label>Explica qué ocurrió
      <textarea name="motivo" rows="6" required></textarea>
    </label>
    <button class="btn">Enviar reclamo</button>
  </form>
<<<<<<< HEAD
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
</main>
</body>
</html>
