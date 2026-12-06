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
if ($o['estado'] !== 'pendiente') {
    header('Location: solicitud_detalle.php?id=' . (int) $o['solicitud_id']);
    exit;
}

<<<<<<< HEAD
<<<<<<< HEAD
// Iniciar el cobro cambia el estado de la orden: solo por POST con CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $destino = Pago::iniciarCobro((int) $o['id']);
    header('Location: ' . $destino);
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar pago · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth">
<div class="auth-topbar"><?php require __DIR__ . '/partials/back.php'; ?></div>
<a class="auth-brand sb-brand" href="inicio.php"><img class="sb-brand-logo" src="img/icons/logo_servibarrio.png" alt="" width="44" height="44"><span>ServiBarrio</span></a>

<main class="caja-auth">
  <h1>Continuar con el pago</h1>
  <p>Orden <strong><?= htmlspecialchars($o['referencia']) ?></strong></p>
  <p>Monto: <strong>$<?= number_format((float) $o['monto'], 2) ?></strong></p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <button class="btn">Continuar</button>
    <a class="btn secundario" href="solicitud_detalle.php?id=<?= (int) $o['solicitud_id'] ?>">Volver</a>
  </form>
</main>
</body>
</html>
=======
$destino = Pago::iniciarCobro((int) $o['id']);
header('Location: ' . $destino);
exit;
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
$destino = Pago::iniciarCobro((int) $o['id']);
header('Location: ' . $destino);
exit;
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
