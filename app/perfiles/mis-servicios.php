<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('profesional');

$u = Auth::usuario();
$pdo = Database::get();
$st = $pdo->prepare('SELECT id FROM profesionales WHERE usuario_id = ?');
$st->execute([$u['id']]);
$profId = (int) $st->fetchColumn();
if (!$profId) { header('Location: ' . u('app/perfiles/perfil_publicar.php')); exit; }

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = postString('accion');

    if ($accion === 'crear') {
        $titulo = trim(postString('titulo'));
        $desc   = trim(postString('descripcion'));
        $precioStr = trim(postString('precio'));
        $v = (new Validador())->requerido('titulo', $titulo)->minimo('titulo', $titulo, 5);
        if (mb_strlen($titulo) > 120) $errores['titulo'] = 'No puede superar 120 caracteres.';
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $precioStr)) {
            $errores['precio'] = 'Precio inválido. Usa máximo 2 decimales.';
        } else {
            $precio = round((float) $precioStr, 2);
            if ($precio < 0 || $precio > 99999999.99) $errores['precio'] = 'Precio fuera de rango.';
        }
        $errores += $v->errores();
        if (!$errores) {
            $pdo->prepare('INSERT INTO servicios (profesional_id, titulo, descripcion, precio) VALUES (?,?,?,?)')
                ->execute([$profId, $titulo, $desc, $precio]);
        }
    }

    if ($accion === 'desactivar') {
        $sid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE servicios SET activo = 0 WHERE id = ? AND profesional_id = ?')
            ->execute([$sid, $profId]);
    }

    if ($accion === 'reactivar') {
        $sid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE servicios SET activo = 1 WHERE id = ? AND profesional_id = ?')
            ->execute([$sid, $profId]);
    }

    if ($accion === 'editar') {
        $sid = (int) ($_POST['id'] ?? 0);
        $titulo = trim(postString('titulo'));
        $desc = trim(postString('descripcion'));
        $precioStr = trim(postString('precio'));
        if ($sid <= 0 || mb_strlen($titulo) < 5 || mb_strlen($titulo) > 120) {
            $errores['general'] = 'Datos no válidos. Título mínimo 5 y máximo 120.';
        } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $precioStr)) {
            $errores['general'] = 'Datos no válidos. Precio con máximo 2 decimales.';
        } else {
            $precio = round((float) $precioStr, 2);
            if ($precio < 0 || $precio > 99999999.99) {
                $errores['general'] = 'Datos no válidos. Precio fuera de rango.';
            } else {
                $pdo->prepare('UPDATE servicios SET titulo = ?, descripcion = ?, precio = ? WHERE id = ? AND profesional_id = ?')
                    ->execute([$titulo, $desc, $precio, $sid, $profId]);
            }
        }
    }

    if ($accion === 'eliminar') {
        $sid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM servicios WHERE id = ? AND profesional_id = ?')->execute([$sid, $profId]);
    }
}

$st = $pdo->prepare('SELECT * FROM servicios WHERE profesional_id = ? ORDER BY activo DESC, id DESC');
$st->execute([$profId]);
$servicios = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mis servicios · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../resources/partials/nav_profesional.php'; ?>
<main class="panel">
  <h1>Mis servicios</h1>
  <?php foreach ($errores as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

  <table class="tabla">
    <thead><tr><th>Título</th><th>Precio</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($servicios as $s): ?>
      <tr>
        <td><?= htmlspecialchars($s['titulo']) ?></td>
        <td>$<?= number_format((float) $s['precio'], 2) ?></td>
        <td><?= $s['activo'] ? 'Activo' : 'Desactivado' ?></td>
        <td class="admin-actions">
          <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <button class="btn mini" name="accion" value="<?= $s['activo'] ? 'desactivar' : 'reactivar' ?>">
              <?= $s['activo'] ? 'Desactivar' : 'Reactivar' ?>
            </button>
            <button class="btn mini peligro" name="accion" value="eliminar" onclick="return confirm('¿Eliminar servicio?');">Eliminar</button>
          </form>

          <details class="service-edit" name="servicio-editar">
            <summary class="btn mini service-edit-trigger"><span aria-hidden="true">✎</span> Editar</summary>
            <form method="post" class="formulario service-edit-form">
              <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
              <input type="hidden" name="accion" value="editar">
              <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
              <label>Título <input name="titulo" required minlength="5" maxlength="120" value="<?= htmlspecialchars($s['titulo']) ?>"></label>
              <label>Descripción <textarea name="descripcion" rows="2"><?= htmlspecialchars($s['descripcion'] ?? '') ?></textarea></label>
              <label>Precio USD <input name="precio" inputmode="decimal" required value="<?= number_format((float) $s['precio'],2,'.','') ?>"></label>
              <button class="btn mini service-edit-save"><span aria-hidden="true">✓</span> Guardar</button>
            </form>
          </details>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <details class="form-disclosure">
    <summary class="btn mini">Agregar servicio</summary>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="crear">
      <label>Título <input name="titulo" required minlength="5" maxlength="120"></label>
      <label>Descripción <textarea name="descripcion" rows="3"></textarea></label>
      <label>Precio (USD) <input name="precio" inputmode="decimal" value="0.00" required></label>
      <button class="btn">Agregar</button>
    </form>
  </details>
</main>
</body>
</html>

