<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('admin');

$pdo = Database::get();
$aviso = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $rid = (int) ($_POST['id'] ?? 0);
    $decision = postString('decision');

    if (!in_array($decision, ['publicar', 'ocultar'], true)) {
        $error = 'Acción no válida.';
    } else {
        $estado = $decision === 'publicar' ? 'publicada' : 'oculta';
        $st = $pdo->prepare('SELECT id FROM resenas WHERE id = ?');
        $st->execute([$rid]);
        if (!$st->fetchColumn()) {
            $error = 'La reseña no existe.';
        } else {
            $pdo->prepare('UPDATE resenas SET estado = ? WHERE id = ?')
                ->execute([$estado, $rid]);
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

$estadosResena = [
    'pendiente' => ['Pendiente', 'estado-pendiente'],
    'publicada' => ['Publicada', 'estado-publicada'],
    'oculta' => ['Oculta', 'estado-oculta'],
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reseñas · ServiBarrio</title>
  <link rel="icon" href="<?= u('favicon.ico') ?>">

  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>

<?php require __DIR__ . '/../../resources/partials/nav_admin.php'; ?>
<main class="panel admin-resenas">
  <div class="admin-resenas-heading">
    <div>
      <p class="admin-resenas-kicker">Administración</p>
      <h1>Moderación de reseñas</h1>
      <p class="admin-resenas-intro">Revisa las opiniones de la comunidad y decide cuáles aparecen en los perfiles profesionales.</p>
    </div>
  </div>

  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

  <nav class="filtros-resenas" aria-label="Filtrar reseñas">
    <?php foreach (['pendiente' => 'Pendientes', 'publicada' => 'Publicadas', 'oculta' => 'Ocultas', 'todas' => 'Todas'] as $valor => $texto): ?>
      <a class="<?= $filtro === $valor ? 'activo' : '' ?>"
         <?= $filtro === $valor ? 'aria-current="page"' : '' ?>
         href="<?= u('app/admin/resenas.php') ?>?estado=<?= urlencode($valor) ?>"><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if (!$resenas): ?>
    <p class="vacio">No hay reseñas en esta vista.</p>
  <?php else: ?>
    <section class="admin-resenas-list" aria-label="Reseñas para moderar">
    <?php foreach ($resenas as $r): ?>
      <article class="reclamo resena-admin">
        <?php
          $calificacion = max(0, min(5, (int) $r['calificacion']));
          $estadoResena = $estadosResena[(string) $r['estado']] ?? [(string) $r['estado'], ''];
        ?>
        <div class="resena-admin-heading">
          <div>
            <p class="resena-admin-kicker">Profesional</p>
            <h2><?= htmlspecialchars((string) $r['profesional'], ENT_QUOTES, 'UTF-8') ?></h2>
          </div>
          <div class="resena-admin-rating" aria-label="Calificación: <?= $calificacion ?> de 5">
            <span class="resena-admin-stars" aria-hidden="true"><?= str_repeat('★', $calificacion) ?><?= str_repeat('☆', 5 - $calificacion) ?></span>
            <strong><?= $calificacion ?>/5</strong>
          </div>
        </div>

        <div class="resena-admin-meta">
          <span>Vecino: <strong><?= htmlspecialchars((string) $r['vecino'], ENT_QUOTES, 'UTF-8') ?></strong></span>
          <time><?= htmlspecialchars(hora_db((string) ($r['creado_en'] ?? ''), 'd/m/Y H:i'), ENT_QUOTES, 'UTF-8') ?></time>
          <span class="estado <?= htmlspecialchars($estadoResena[1], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($estadoResena[0], ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <div class="resena-admin-comment"><?= $r['comentario'] !== null && $r['comentario'] !== ''
              ? nl2br(htmlspecialchars((string) $r['comentario'], ENT_QUOTES, 'UTF-8'))
              : '<em>Sin comentario.</em>' ?></div>
        <?php if (!empty($r['imagen'])): ?>
          <?php
            $imagenResena = Imagen::url($r['imagen']);
            $srcResena = (preg_match('#^https?://#i', $imagenResena) || str_starts_with($imagenResena, '/'))
                ? $imagenResena
                : '../' . $imagenResena;
          ?>
          <figure class="resena-admin-media">
            <img class="resena-imagen" src="<?= htmlspecialchars($srcResena, ENT_QUOTES, 'UTF-8') ?>"
                 alt="<?= htmlspecialchars((string) ($r['texto_alt'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
          </figure>
        <?php endif; ?>
        <details class="form-disclosure resena-form-disclosure">
          <summary class="btn mini">Acciones de reseña</summary>
          <form method="post" class="acciones resena-admin-actions">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <?php if ($r['estado'] !== 'publicada'): ?>
              <button class="btn" name="decision" value="publicar">Publicar</button>
            <?php endif; ?>
            <?php if ($r['estado'] !== 'oculta'): ?>
              <button class="btn secundario" name="decision" value="ocultar">Ocultar</button>
            <?php endif; ?>
          </form>
        </details>
      </article>
    <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
