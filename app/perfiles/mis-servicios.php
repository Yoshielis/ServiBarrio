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
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $titulo = trim($_POST['titulo'] ?? '');
        $desc   = trim($_POST['descripcion'] ?? '');
        $precio = $_POST['precio'] ?? '';
        $v = (new Validador())
            ->requerido('titulo', $titulo)->minimo('titulo', $titulo, 5)
            ->maximo('titulo', $titulo, 120)
            ->maximo('descripcion', $desc, 1500);
        if (!is_numeric($precio) || (float) $precio < 0 || (float) $precio > 99999999.99) $errores['precio'] = 'Precio inválido: máximo 99 999 999.99.';
        $errores += $v->errores();
        if (!$errores) {
            $pdo->prepare('INSERT INTO servicios (profesional_id, titulo, descripcion, precio) VALUES (?,?,?,?)')
                ->execute([$profId, $titulo, $desc, (float) $precio]);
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
        $titulo = trim($_POST['titulo'] ?? '');
        $desc = trim($_POST['descripcion'] ?? '');
        $precio = $_POST['precio'] ?? '';
        if (mb_strlen($titulo) >= 5 && mb_strlen($titulo) <= 120 && mb_strlen($desc) <= 1500
            && is_numeric($precio) && (float) $precio >= 0 && (float) $precio <= 99999999.99) {
            $pdo->prepare('UPDATE servicios SET titulo = ?, descripcion = ?, precio = ? WHERE id = ? AND profesional_id = ?')
                ->execute([$titulo, $desc, (float) $precio, $sid, $profId]);
        } else {
            $errores['general'] = 'Datos no válidos. Título entre 5 y 120 caracteres y precio entre 0 y 99 999 999.99.';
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
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <section>
    <h2>Agregar servicio</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="crear">
      <label>Título <input name="titulo" required minlength="5" maxlength="120"></label>
      <label>Descripción <textarea name="descripcion" rows="3" maxlength="1500"></textarea></label>
      <label>Precio (USD) <input name="precio" inputmode="decimal" value="0.00" required></label>
      <button class="btn">Agregar</button>
    </form>
  </section>

  <section>
    <h2>Editar servicio</h2>
    <p class="nota">Completa título, descripción, precio e ID implícito de la fila. `POST accion=editar`. Para borrado definitivo usa `accion=eliminar`.</p>
    <?php foreach ($servicios as $s): ?>
      <form method="post" class="tarjeta formulario">
        <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
        <label>Título <input name="titulo" required minlength="5" maxlength="120" value="<?= htmlspecialchars($s['titulo']) ?>"></label>
        <label>Descripción <textarea name="descripcion" rows="2" maxlength="1500"><?= htmlspecialchars($s['descripcion'] ?? '') ?></textarea></label>
        <label>Precio USD <input name="precio" inputmode="decimal" required value="<?= number_format((float) $s['precio'],2,'.','') ?>"></label>
        <button class="btn">Guardar edición</button>
      </form>
    <?php endforeach; ?>
  </section>
</main>
</body>
</html>
