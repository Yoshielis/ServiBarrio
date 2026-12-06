<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Pago.php';
Auth::exigirRol('vecino');

$u = Auth::usuario();
$pdo = Database::get();
$ref = trim($_GET['orden'] ?? '');

$st = $pdo->prepare(
    'SELECT o.*, s.usuario_id FROM ordenes_pago o
       JOIN solicitudes s ON s.id = o.solicitud_id
      WHERE o.referencia = ?'
);
$st->execute([$ref]);
$o = $st->fetch();
if (!$o || (int) $o['usuario_id'] !== (int) $u['id']) {
    http_response_code(404); require __DIR__ . '/partials/404.php'; exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $resultado = $_POST['resultado'] ?? 'aprobado';

<<<<<<< HEAD
<<<<<<< HEAD
    if ($resultado === 'aprobado') {
        $pdo->beginTransaction();
        try {
            // SELECT ... FOR UPDATE + WHERE estado evita doble submit.
            // Vuelve a leer dentro de la transacción.
            $lock = $pdo->prepare('SELECT id FROM ordenes_pago WHERE id = ? AND estado = ? FOR UPDATE');
            $lock->execute([$o['id'], 'pendiente']);
            $aunPendiente = (bool) $lock->fetchColumn();

            if ($aunPendiente) {
                $pdo->prepare('UPDATE ordenes_pago SET estado = ?, retenido_en = NOW() WHERE id = ? AND estado = ?')
                    ->execute(['retenido', $o['id'], 'pendiente']);
                $pdo->prepare('INSERT INTO movimientos_pago (orden_id, tipo, monto, nota) VALUES (?, ?, ?, ?)')
                    ->execute([$o['id'], 'retencion', $o['monto'], 'Simulación de pasarela aprobada']);
            }
            // Si ya estaba retenido, no se inserta segundo movimiento ni se cancela.
=======
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
    if ($resultado === 'aprobado' && $o['estado'] === 'pendiente') {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE ordenes_pago SET estado = ?, retenido_en = NOW() WHERE id = ?')
                ->execute(['retenido', $o['id']]);
            $pdo->prepare('INSERT INTO movimientos_pago (orden_id, tipo, monto, nota) VALUES (?, ?, ?, ?)')
                ->execute([$o['id'], 'retencion', $o['monto'], 'Simulación de pasarela aprobada']);
<<<<<<< HEAD
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        header('Location: solicitud_detalle.php?id=' . (int) $o['solicitud_id'] . '&pago=ok');
<<<<<<< HEAD
<<<<<<< HEAD
    } elseif ($resultado === 'rechazado') {
        // Rechazo solo aplica a pendiente; no cancela una orden retenida.
        $pdo->prepare('UPDATE ordenes_pago SET estado = ? WHERE id = ? AND estado = ?')
            ->execute(['cancelado', $o['id'], 'pendiente']);
        header('Location: solicitud_detalle.php?id=' . (int) $o['solicitud_id'] . '&pago=fallido');
    } else {
        http_response_code(400);
        exit('Resultado de pago no válido.');
=======
    } else {
        $pdo->prepare('UPDATE ordenes_pago SET estado = ? WHERE id = ?')->execute(['cancelado', $o['id']]);
        header('Location: solicitud_detalle.php?id=' . (int) $o['solicitud_id'] . '&pago=fallido');
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
    } else {
        $pdo->prepare('UPDATE ordenes_pago SET estado = ? WHERE id = ?')->execute(['cancelado', $o['id']]);
        header('Location: solicitud_detalle.php?id=' . (int) $o['solicitud_id'] . '&pago=fallido');
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
    }
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pago · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth">
<<<<<<< HEAD
<<<<<<< HEAD
<div class="auth-topbar"><?php require __DIR__ . '/partials/back.php'; ?></div>
<a class="auth-brand sb-brand" href="inicio.php"><img class="sb-brand-logo" src="img/icons/logo_servibarrio.png" alt="" width="44" height="44"><span>ServiBarrio</span></a>


=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
<main class="caja-auth">
  <h1>Pago en modo prueba</h1>
  <p>Orden <strong><?= htmlspecialchars($o['referencia']) ?></strong></p>
  <p>Monto: <strong>$<?= number_format((float) $o['monto'], 2) ?></strong> ·
     Comisión: $<?= number_format((float) $o['comision'], 2) ?></p>
  <p class="nota">Esta pantalla simula la pasarela. No se cobra dinero real.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <button class="btn" name="resultado" value="aprobado">Simular pago aprobado</button>
    <button class="btn secundario" name="resultado" value="rechazado">Simular pago rechazado</button>
  </form>
</main>
</body>
</html>
