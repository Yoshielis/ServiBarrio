<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('admin');

$pdo = Database::get();
$errores = [];
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear' || $accion === 'editar') {
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $parentId = (int) ($_POST['parent_id'] ?? 0);
        $orden = (int) ($_POST['orden'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);

        $v = (new Validador())
            ->requerido('nombre', $nombre)->minimo('nombre', $nombre, 3)
            ->maximo('nombre', $nombre, 80)
            ->maximo('descripcion', $descripcion, 1000);
        $errores += $v->errores();
        if ($slug === '') {
            $slug = mb_strtolower(trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $nombre), '-'));
        }
        if ($slug === '') $errores['slug'] = 'Slug inválido.';
        if ($parentId === $id && $id > 0) $errores['parent_id'] = 'Una categoría no puede ser subcategoría de sí misma.';
        if ($parentId > 0) {
            $stParent = $pdo->prepare('SELECT id FROM categorias WHERE id = ?');
            $stParent->execute([$parentId]);
            if (!$stParent->fetchColumn()) $errores['parent_id'] = 'Categoría padre no válida.';
        }
        // Evita ciclos en la jerarquía (A padre de B y B padre de A).
        if ($parentId > 0 && $id > 0 && !isset($errores['parent_id'])) {
            $actual = $parentId;
            $vistos = [];
            while ($actual > 0 && !isset($vistos[$actual])) {
                if ($actual === $id) {
                    $errores['parent_id'] = 'La jerarquía no puede tener ciclos.';
                    break;
                }
                $vistos[$actual] = true;
                $stPadre = $pdo->prepare('SELECT parent_id FROM categorias WHERE id = ?');
                $stPadre->execute([$actual]);
                $actual = (int) ($stPadre->fetchColumn() ?: 0);
            }
        }

        if (!$errores) {
            try {
                if ($accion === 'editar' && $id > 0) {
                    $pdo->prepare('UPDATE categorias SET nombre = ?, slug = ?, descripcion = ?, parent_id = ?, orden = ? WHERE id = ?')
                        ->execute([$nombre, $slug, $descripcion, $parentId ?: null, $orden, $id]);
                    $aviso = 'Categoría actualizada.';
                } else {
                    $pdo->prepare('INSERT INTO categorias (nombre, slug, descripcion, parent_id, orden) VALUES (?,?,?,?,?)')
                        ->execute([$nombre, $slug, $descripcion, $parentId ?: null, $orden]);
                    $aviso = 'Categoría creada.';
                }
            } catch (PDOException $e) {
                $errores['nombre'] = 'Nombre o slug ya existe.';
            }
        }
    }

    if ($accion === 'alternar') {
        $cid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE categorias SET activa = 1 - activa WHERE id = ?')->execute([$cid]);
        $aviso = 'Estado de la categoría actualizado.';
    }

    if ($accion === 'eliminar') {
        $cid = (int) ($_POST['id'] ?? 0);
        // No se borra si hay profesionales; se mueven a sin categoría/subcategoría y se eliminan hijos sin profesionales.
        $pdo->prepare('UPDATE profesionales SET categoria_id = NULL WHERE categoria_id = ?')->execute([$cid]);
        $pdo->prepare('UPDATE categorias SET parent_id = NULL WHERE parent_id = ?')->execute([$cid]);
        $pdo->prepare('DELETE FROM categorias WHERE id = ?')->execute([$cid]);
        $aviso = 'Categoría eliminada.';
    }
}

$q = trim($_GET['q'] ?? '');
$estado = $_GET['estado'] ?? 'todas';
if (!in_array($estado, ['todas', 'activas', 'inactivas'], true)) $estado = 'todas';

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(c.nombre LIKE ? OR c.slug LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($estado !== 'todas') {
    $where[] = 'c.activa = ?';
    $params[] = $estado === 'activas' ? 1 : 0;
}

$sqlCategorias = 'SELECT c.*,
            (SELECT COUNT(*) FROM profesionales p WHERE p.categoria_id = c.id) AS total,
            (SELECT COUNT(*) FROM categorias sub WHERE sub.parent_id = c.id) AS subcategorias
       FROM categorias c';
if ($where) $sqlCategorias .= ' WHERE ' . implode(' AND ', $where);
$sqlCategorias .= ' ORDER BY c.parent_id IS NOT NULL, c.orden, c.nombre';
$stCategorias = $pdo->prepare($sqlCategorias);
$stCategorias->execute($params);
$categorias = $stCategorias->fetchAll();

$todasCategorias = $pdo->query(
    'SELECT id, nombre FROM categorias ORDER BY parent_id IS NOT NULL, orden, nombre'
)->fetchAll();

$conteos = ['todas' => 0, 'activas' => 0, 'inactivas' => 0];
foreach ($pdo->query('SELECT activa, COUNT(*) AS total FROM categorias GROUP BY activa')->fetchAll() as $fila) {
    $conteos[$fila['activa'] ? 'activas' : 'inactivas'] = (int) $fila['total'];
}
$conteos['todas'] = $conteos['activas'] + $conteos['inactivas'];

function ch(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Categorías · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../resources/partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Categorías y subcategorías</h1>
  <p class="nota">Clasifica profesionales por categoría principal y subcategoría. `profesionales.categoria_id` apunta a la categoría elegida.</p>
  <?php if ($aviso): ?><p class="exito"><?= ch($aviso) ?></p><?php endif; ?>
  <?php foreach ($errores as $e): ?><p class="error"><?= ch($e) ?></p><?php endforeach; ?>

  <p class="tarjeta-nota">
    <a class="chip" href="<?= u('app/admin/categorias.php') ?>">Todas <strong><?= $conteos['todas'] ?></strong></a>
    <a class="chip" href="<?= u('app/admin/categorias.php') ?>?estado=activas">Activas <strong><?= $conteos['activas'] ?></strong></a>
    <a class="chip" href="<?= u('app/admin/categorias.php') ?>?estado=inactivas">Inactivas <strong><?= $conteos['inactivas'] ?></strong></a>
  </p>

  <form method="get" class="buscador">
    <input type="search" name="q" value="<?= ch($q) ?>" placeholder="Nombre o slug">
    <label>Estado
      <select name="estado">
        <option value="todas" <?= $estado === 'todas' ? 'selected' : '' ?>>Todas</option>
        <option value="activas" <?= $estado === 'activas' ? 'selected' : '' ?>>Activas</option>
        <option value="inactivas" <?= $estado === 'inactivas' ? 'selected' : '' ?>>Inactivas</option>
      </select>
    </label>
    <button class="btn">Filtrar</button>
    <a class="btn secundario" href="<?= u('app/admin/categorias.php') ?>">Limpiar</a>
  </form>
  <p class="meta"><?= count($categorias) ?> <?= count($categorias) === 1 ? 'categoría coincide' : 'categorías coinciden' ?> con los filtros actuales.</p>

  <table class="tabla">
    <thead><tr><th>Nombre</th><th>Slug</th><th>Padre</th><th>Subcategorías</th><th>Profesionales</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php foreach ($categorias as $c): ?>
      <tr>
        <td><strong><?= ch($c['nombre']) ?></strong><small><?= ch($c['descripcion'] ?? '') ?></small></td>
        <td><code><?= ch($c['slug'] ?? '') ?></code></td>
        <td><?= (int) ($c['parent_id'] ?? 0) ?: 'Principal' ?></td>
        <td><?= (int) $c['subcategorias'] ?></td>
        <td><?= (int) $c['total'] ?></td>
        <td><?= $c['activa'] ? 'Activa' : 'Inactiva' ?></td>
        <td class="admin-actions">
          <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="btn mini" name="accion" value="alternar"><?= $c['activa'] ? 'Desactivar' : 'Activar' ?></button>
            <button class="btn mini peligro" name="accion" value="eliminar" onclick="return confirm('¿Eliminar categoría?');">Eliminar</button>
          </form>
        </td>
      </tr>
      <tr class="edit-row">
        <td colspan="7">
          <details class="category-editor">
            <summary class="btn mini">Editar categoría</summary>
            <form method="post" class="formulario">
              <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
              <input type="hidden" name="accion" value="editar">
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <label>Nombre <input name="nombre" required minlength="3" value="<?= ch($c['nombre']) ?>"></label>
              <label>Slug <input name="slug" value="<?= ch($c['slug'] ?? '') ?>"></label>
              <label>Descripción <input name="descripcion" value="<?= ch($c['descripcion'] ?? '') ?>"></label>
              <label>Categoría padre
                <select name="parent_id">
                  <option value="0">Principal</option>
                  <?php foreach ($todasCategorias as $p): if ((int)$p['id'] === (int)$c['id']) continue; ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int)($c['parent_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= ch($p['nombre']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Orden <input type="number" name="orden" value="<?= (int) ($c['orden'] ?? 0) ?>"></label>
              <button class="btn mini">Guardar edición</button>
            </form>
          </details>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <section class="tarjeta category-form-wrap">
    <details class="category-editor">
      <summary class="btn">Crear categoría o subcategoría</summary>
      <form method="post" class="formulario">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="crear">
      <label>Nombre <input name="nombre" required></label>
      <label>Slug <input name="slug" placeholder="carpinteria"></label>
      <label>Descripción <input name="descripcion"></label>
      <label>Categoría padre
        <select name="parent_id">
          <option value="0">Principal</option>
          <?php foreach ($todasCategorias as $p): ?><option value="<?= (int) $p['id'] ?>"><?= ch($p['nombre']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Orden <input type="number" name="orden" value="0"></label>
        <button class="btn">Crear</button>
      </form>
    </details>
  </section>
</main>
</body>
</html>
