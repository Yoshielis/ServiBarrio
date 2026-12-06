<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Imagen.php';
Auth::exigirRol('admin');

$pdo = Database::get();
$aviso = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $rid = (int) ($_POST['id'] ?? 0);
    $decision = $_POST['decision'] ?? '';

    if (!in_array($decision, ['publicar', 'ocultar'], true)) {
        $error = 'Acción no válida.';
    } else {
        $estado = $decision === 'publicar' ? 'publicada' : 'oculta';
        $st = $pdo->prepare('UPDATE resenas SET estado = ? WHERE id = ?');
        $st->execute([$estado, $rid]);
        if ($st->rowCount() === 0) {
            $error = 'La reseña no existe.';
        } else {
            $aviso = $decision === 'publicar'
                ? 'Reseña publicada en el perfil del profesional.'
                : 'Reseña ocultada.';
        }
    }
}

$filtro = $_GET['estado'] ?? 'pendiente';
if (!in_array($filtro, ['pendiente', 'publicada', 'oculta', 'todas'], true)) {
    $filtro = 'pendiente';
}

$sql = 'SELECT r.*, u.nombre AS profesional, v.nombre AS vecino
          FROM resenas r
          JOIN profesionales p ON p.id = r.profesional_id
          JOIN usuarios u      ON u.id = p.usuario_id
          JOIN solicitudes s   ON s.id = r.solicitud_id
          JOIN usuarios v      ON v.id = s.usuario_id';
$params = [];
if ($filtro !== 'todas') {
    $sql .= ' WHERE r.estado = ?';
    $params[] = $filtro;
}
$sql .= ' ORDER BY r.creado_en DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$resenas = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reseñas · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Reseñas</h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

  <nav class="filtros-resenas" aria-label="Filtrar reseñas">
    <?php foreach (['pendiente' => 'Pendientes', 'publicada' => 'Publicadas', 'oculta' => 'Ocultas', 'todas' => 'Todas'] as $valor => $texto): ?>
      <a class="<?= $filtro === $valor ? 'activo' : '' ?>"
         href="resenas.php?estado=<?= urlencode($valor) ?>"><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if (!$resenas): ?>
    <p class="vacio">No hay reseñas en esta vista.</p>
  <?php else: ?>
    <?php foreach ($resenas as $r): ?>
      <article class="reclamo resena-admin">
        <h2>
          <?= str_repeat('★', (int) $r['calificacion']) ?><?= str_repeat('☆', 5 - (int) $r['calificacion']) ?>
          · <?= htmlspecialchars((string) $r['profesional'], ENT_QUOTES, 'UTF-8') ?>
        </h2>
        <p class="meta">
          De <?= htmlspecialchars((string) $r['vecino'], ENT_QUOTES, 'UTF-8') ?> ·
          <?= htmlspecialchars((string) $r['creado_en'], ENT_QUOTES, 'UTF-8') ?> ·
          estado: <strong><?= htmlspecialchars((string) $r['estado'], ENT_QUOTES, 'UTF-8') ?></strong>
        </p>
        <p><?= $r['comentario'] !== null && $r['comentario'] !== ''
              ? nl2br(htmlspecialchars((string) $r['comentario'], ENT_QUOTES, 'UTF-8'))
              : '<em>Sin comentario.</em>' ?></p>
        <?php if (!empty($r['imagen'])): ?>
          <?php
            $imagenResena = Imagen::url($r['imagen']);
            $srcResena = (preg_match('#^https?://#i', $imagenResena) || str_starts_with($imagenResena, '/'))
                ? $imagenResena
                : '../' . $imagenResena;
          ?>
          <p><img class="resena-imagen" src="<?= htmlspecialchars($srcResena, ENT_QUOTES, 'UTF-8') ?>"
                  alt="<?= htmlspecialchars((string) ($r['texto_alt'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" loading="lazy"></p>
        <?php endif; ?>
        <form method="post" class="acciones">
          <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <?php if ($r['estado'] !== 'publicada'): ?>
            <button class="btn" name="decision" value="publicar">Publicar</button>
          <?php endif; ?>
          <?php if ($r['estado'] !== 'oculta'): ?>
            <button class="btn secundario" name="decision" value="ocultar">Ocultar</button>
          <?php endif; ?>
        </form>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
</body>
</html>
