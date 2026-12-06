<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $uid = (int) ($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    if ($uid && $uid !== (int) $u['id']) {
        $existe = $pdo->prepare('SELECT id, rol FROM usuarios WHERE id = ?');
        $existe->execute([$uid]);
        $objetivo = $existe->fetch();

        if (!$objetivo) {
            $aviso = 'El usuario ya no existe.';
        } elseif ($accion === 'desactivar') {
            $pdo->prepare('UPDATE usuarios SET activo = 0 WHERE id = ?')->execute([$uid]);
            Contacto::auditar($uid, 'desactivado_por_admin', 'admin ' . $u['id']);
            $aviso = 'Usuario desactivado.';
        } elseif ($accion === 'reactivar') {
            $pdo->prepare('UPDATE usuarios SET activo = 1 WHERE id = ?')->execute([$uid]);
            Contacto::auditar($uid, 'reactivado_por_admin', 'admin ' . $u['id']);
            $aviso = 'Usuario reactivado.';
        } elseif ($accion === 'eliminar') {
            // El historial (solicitudes, pagos, reseñas) se borra en cascada:
            // por eso solo se elimina si el admin lo confirma y nunca a otro admin.
            if ($objetivo['rol'] === 'admin') {
                $aviso = 'No se puede eliminar a otro administrador; desactívalo si es necesario.';
            } else {
                try {
                    $pdo->prepare('DELETE FROM usuarios WHERE id = ? AND rol <> \'admin\'')->execute([$uid]);
                    Contacto::auditar((int) $u['id'], 'usuario_eliminado_por_admin', 'id ' . $uid);
                    $aviso = 'Usuario eliminado junto con su historial.';
                } catch (PDOException $e) {
                    $aviso = 'No se pudo eliminar: el usuario tiene registros que lo impiden. Desactívalo en su lugar.';
                }
            }
        } elseif ($accion === 'rol') {
            $nuevoRol = $_POST['nuevo_rol'] ?? '';
            if (in_array($nuevoRol, ['vecino', 'profesional', 'admin'], true)
                && $nuevoRol !== $objetivo['rol']) {
                try {
                    $pdo->beginTransaction();
                    $pdo->prepare('UPDATE usuarios SET rol = ? WHERE id = ?')->execute([$nuevoRol, $uid]);

                    if ($nuevoRol === 'profesional') {
                        // Crea el perfil si no existe para que el usuario pueda completarlo.
                        $pdo->prepare(
                            "INSERT INTO profesionales (usuario_id, categoria_id, zona, descripcion, anios_experiencia, nivel, estado)
                             VALUES (?, 1, 'Por definir', 'Perfil en construcción.', 0, 0, 'retirado')
                             ON DUPLICATE KEY UPDATE estado = 'retirado', acepta_solicitudes = 0"
                        )->execute([$uid]);
                    } else {
                        // Conserva el historial: solo retira el perfil profesional.
                        $pdo->prepare(
                            "UPDATE profesionales SET estado = 'retirado', acepta_solicitudes = 0 WHERE usuario_id = ?"
                        )->execute([$uid]);
                    }

                    $pdo->commit();
                    Contacto::auditar((int) $u['id'], 'rol_cambiado_por_admin', $uid . ' -> ' . $nuevoRol);
                    $aviso = 'Rol actualizado.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) { $pdo->rollBack(); }
                    $aviso = 'No se pudo cambiar el rol. Inténtalo de nuevo.';
                }
            }
        }
    } else {
        $aviso = 'No puedes cambiar tu propia cuenta desde aquí.';
    }
}

$q = trim($_GET['q'] ?? '');
$rol = $_GET['rol'] ?? 'todos';
$roles = ['todos', 'vecino', 'profesional', 'admin'];
if (!in_array($rol, $roles, true)) $rol = 'todos';

$estado = $_GET['estado'] ?? 'todos';
if (!in_array($estado, ['todos', 'activos', 'inactivos'], true)) $estado = 'todos';

$confirmado = $_GET['confirmado'] ?? 'todos';
if (!in_array($confirmado, ['todos', 'si', 'no'], true)) $confirmado = 'todos';

$sql = 'SELECT id, nombre, email, telefono, rol, email_confirmado, activo, creado_en FROM usuarios';
$params = [];
$where = [];
if ($q !== '') {
    $where[] = '(nombre LIKE ? OR email LIKE ? OR telefono LIKE ?)';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($rol !== 'todos') {
    $where[] = 'rol = ?';
    $params[] = $rol;
}
if ($estado !== 'todos') {
    $where[] = 'activo = ?';
    $params[] = $estado === 'activos' ? 1 : 0;
}
if ($confirmado !== 'todos') {
    $where[] = 'email_confirmado = ?';
    $params[] = $confirmado === 'si' ? 1 : 0;
}
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY rol ASC, id DESC LIMIT 500';
$st = $pdo->prepare($sql);
$st->execute($params);
$usuarios = $st->fetchAll();

// Conteos por rol y estado para los filtros del panel.
$stats = ['vecino' => 0, 'profesional' => 0, 'admin' => 0];
foreach ($pdo->query('SELECT rol, COUNT(*) AS total FROM usuarios GROUP BY rol')->fetchAll() as $row) {
    $stats[$row['rol']] = (int) $row['total'];
}

$statsEstado = ['activos' => 0, 'inactivos' => 0, 'confirmados' => 0];
foreach ($pdo->query('SELECT activo, email_confirmado, COUNT(*) AS total FROM usuarios GROUP BY activo, email_confirmado')->fetchAll() as $row) {
    $statsEstado[$row['activo'] ? 'activos' : 'inactivos'] += (int) $row['total'];
    if ($row['email_confirmado']) $statsEstado['confirmados'] += (int) $row['total'];
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Usuarios · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../resources/partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Usuarios</h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>

  <section class="tarjeta" aria-labelledby="seccion-usuarios">
    <h2 id="seccion-usuarios">Usuarios y roles</h2>
    <p class="tarjeta-nota">
      <span class="chip">Vecino <strong><?= $stats['vecino'] ?></strong></span>
      <span class="chip">Profesional <strong><?= $stats['profesional'] ?></strong></span>
      <span class="chip">Admin <strong><?= $stats['admin'] ?></strong></span>
      <span class="chip">Activos <strong><?= $statsEstado['activos'] ?></strong></span>
      <span class="chip">Inactivos <strong><?= $statsEstado['inactivos'] ?></strong></span>
      <span class="chip">Correo confirmado <strong><?= $statsEstado['confirmados'] ?></strong></span>
    </p>

    <form method="get" class="buscador">
      <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Nombre, correo o teléfono">
      <label>Rol
        <select name="rol">
          <option value="todos" <?= $rol === 'todos' ? 'selected' : '' ?>>Todos los roles</option>
          <option value="vecino" <?= $rol === 'vecino' ? 'selected' : '' ?>>Vecino</option>
          <option value="profesional" <?= $rol === 'profesional' ? 'selected' : '' ?>>Profesional</option>
          <option value="admin" <?= $rol === 'admin' ? 'selected' : '' ?>>Administrador</option>
        </select>
      </label>
      <label>Estado
        <select name="estado">
          <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
          <option value="activos" <?= $estado === 'activos' ? 'selected' : '' ?>>Activos</option>
          <option value="inactivos" <?= $estado === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
        </select>
      </label>
      <label>Correo
        <select name="confirmado">
          <option value="todos" <?= $confirmado === 'todos' ? 'selected' : '' ?>>Todos</option>
          <option value="si" <?= $confirmado === 'si' ? 'selected' : '' ?>>Confirmado</option>
          <option value="no" <?= $confirmado === 'no' ? 'selected' : '' ?>>Sin confirmar</option>
        </select>
      </label>
      <button class="btn">Buscar</button>
      <a class="btn secundario" href="<?= u('app/admin/usuarios.php') ?>">Limpiar</a>
    </form>
    <p class="meta"><?= count($usuarios) ?> <?= count($usuarios) === 1 ? 'usuario coincide' : 'usuarios coinciden' ?> con los filtros actuales.</p>
  </section>

  <table class="tabla">
    <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Confirmado</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($usuarios as $x): ?>
      <tr>
        <td>
          <strong><?= htmlspecialchars($x['nombre']) ?></strong>
          <small>ID <?= (int) $x['id'] ?> · <?= htmlspecialchars($x['telefono'] ?? 'Sin teléfono') ?></small>
          <small>Creado <?= htmlspecialchars(date('d/m/Y', strtotime($x['creado_en']))) ?></small>
        </td>
        <td><?= htmlspecialchars($x['email']) ?></td>
        <td><?= htmlspecialchars($x['rol']) ?></td>
        <td><?= $x['email_confirmado'] ? 'Sí' : 'No' ?></td>
        <td><?= $x['activo'] ? 'Activo' : 'Inactivo' ?></td>
        <td class="admin-actions">
          <?php if ((int) $x['id'] === (int) $u['id']): ?>
            <span class="meta">Tu cuenta</span>
          <?php else: ?>
          <form method="post" class="acciones-admin">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
            <button class="btn mini" name="accion" value="<?= $x['activo'] ? 'desactivar' : 'reactivar' ?>">
              <?= $x['activo'] ? 'Desactivar' : 'Reactivar' ?>
            </button>
            <label class="sr-only" for="rol-<?= (int) $x['id'] ?>">Nuevo rol</label>
            <select id="rol-<?= (int) $x['id'] ?>" name="nuevo_rol">
              <?php foreach (['vecino', 'profesional', 'admin'] as $r): ?>
                <option value="<?= $r ?>" <?= $x['rol'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn mini secundario" name="accion" value="rol">Cambiar rol</button>
            <button class="btn mini peligro" name="accion" value="eliminar"
                    onclick="return confirm('¿Eliminar este usuario y todo su historial? No se puede deshacer.');">Eliminar</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</main>
</body>
</html>
