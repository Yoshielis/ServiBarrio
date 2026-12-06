<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$stats = [
    'usuarios'      => (int) $pdo->query('SELECT COUNT(*) FROM usuarios WHERE activo = 1')->fetchColumn(),
    'profesionales' => (int) $pdo->query('SELECT COUNT(*) FROM profesionales WHERE estado = "publicado"')->fetchColumn(),
    'solicitudes'   => (int) $pdo->query('SELECT COUNT(*) FROM solicitudes')->fetchColumn(),
    'retenido'      => (float) $pdo->query('SELECT COALESCE(SUM(monto),0) FROM ordenes_pago WHERE estado = "retenido"')->fetchColumn(),
    'ascensos'      => (int) $pdo->query('SELECT COUNT(*) FROM ascensos WHERE estado = "pendiente"')->fetchColumn(),
    'reclamos'      => (int) $pdo->query('SELECT COUNT(*) FROM reclamos WHERE estado = "abierto"')->fetchColumn(),
    'resenas'       => (int) $pdo->query('SELECT COUNT(*) FROM resenas WHERE estado = "pendiente"')->fetchColumn(),
    'pendientes'    => (int) $pdo->query('SELECT COUNT(*) FROM usuarios WHERE email_confirmado = 0')->fetchColumn(),
];
$totalPendientes = $stats['ascensos'] + $stats['reclamos'] + $stats['resenas'];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel · ServiBarrio</title>
  <meta name="theme-color" content="#e9a63c">
  <link rel="icon" href="../img/logo.webp">
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel" id="contenido">
  <p class="migas"><span aria-current="page">Panel</span></p>
  <h1>Panel administrativo</h1>
  <p>Resumen del directorio y de lo que espera revisión. Hola, <?= htmlspecialchars($u['nombre']) ?>.</p>

  <?php if ($totalPendientes > 0): ?>
    <p class="alerta aviso">
      Tienes <strong><?= $totalPendientes ?></strong>
      <?= $totalPendientes === 1 ? 'elemento pendiente' : 'elementos pendientes' ?> de revisión.
    </p>
  <?php else: ?>
    <p class="alerta ok">Todo al día: no hay revisiones pendientes.</p>
  <?php endif; ?>

  <h2>Revisión pendiente</h2>
  <ul class="metricas">
    <li>
      <a href="ascensos.php">
        <strong><?= $stats['ascensos'] ?></strong>
        Ascensos sin revisar
      </a>
    </li>
    <li>
      <a href="reclamos.php">
        <strong><?= $stats['reclamos'] ?></strong>
        Reclamos abiertos
      </a>
    </li>
    <li>
      <a href="resenas.php">
        <strong><?= $stats['resenas'] ?></strong>
        Reseñas por moderar
      </a>
    </li>
    <li>
      <a href="usuarios.php?confirmado=no">
        <strong><?= $stats['pendientes'] ?></strong>
        Correos sin confirmar
      </a>
    </li>
  </ul>

  <h2>El directorio</h2>
  <ul class="metricas">
    <li>
      <a href="usuarios.php">
        <strong><?= $stats['usuarios'] ?></strong>
        Usuarios activos
      </a>
    </li>
    <li>
      <a href="../index.php">
        <strong><?= $stats['profesionales'] ?></strong>
        Perfiles publicados
      </a>
    </li>
    <li>
      <a href="categorias.php">
        <strong><?php
          $totalCategorias = (int) $pdo->query('SELECT COUNT(*) FROM categorias WHERE activa = 1')->fetchColumn();
          echo $totalCategorias;
        ?></strong>
        Categorías activas
      </a>
    </li>
    <li>
      <a href="usuarios.php">
        <strong><?= $stats['solicitudes'] ?></strong>
        Solicitudes creadas
      </a>
    </li>
    <li>
      <a href="reclamos.php">
        <strong>$<?= number_format($stats['retenido'], 2) ?></strong>
        Retenido en pagos
      </a>
    </li>
  </ul>
</main>
</body>
</html>
