<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Contacto.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$aviso = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $uid = (int) ($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    if ($uid && $uid !== (int) $u['id']) {
        if ($accion === 'desactivar') {
            $pdo->prepare('UPDATE usuarios SET activo = 0 WHERE id = ?')->execute([$uid]);
            Contacto::auditar($uid, 'desactivado_por_admin', 'admin ' . $u['id']);
            $aviso = 'Usuario desactivado.';
        } elseif ($accion === 'reactivar') {
            $pdo->prepare('UPDATE usuarios SET activo = 1 WHERE id = ?')->execute([$uid]);
            Contacto::auditar($uid, 'reactivado_por_admin', 'admin ' . $u['id']);
            $aviso = 'Usuario reactivado.';
        } else {
            $error = 'Acción no válida.';
        }
    } else {
        $error = 'No puedes desactivar tu propia cuenta.';
    }
}

$q          = trim((string) ($_GET['q'] ?? ''));
$rol        = (string) ($_GET['rol'] ?? '');
$estado     = (string) ($_GET['estado'] ?? '');
$confirmado = (string) ($_GET['confirmado'] ?? '');

$rolesValidos    = ['vecino', 'profesional', 'admin'];
$estadosValidos  = ['activo', 'inactivo'];
$confirmaValidos = ['si', 'no'];
if (!in_array($rol, $rolesValidos, true)) {
    $rol = '';
}
if (!in_array($estado, $estadosValidos, true)) {
    $estado = '';
}
if (!in_array($confirmado, $confirmaValidos, true)) {
    $confirmado = '';
}

$where  = [];
$params = [];
if ($q !== '') {
    $where[] = '(nombre LIKE ? OR email LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($rol !== '') {
    $where[] = 'rol = ?';
    $params[] = $rol;
}
if ($estado !== '') {
    $where[] = 'activo = ?';
    $params[] = $estado === 'activo' ? 1 : 0;
}
if ($confirmado !== '') {
    $where[] = 'email_confirmado = ?';
    $params[] = $confirmado === 'si' ? 1 : 0;
}

$sql = 'SELECT id, nombre, email, telefono, rol, email_confirmado, activo, creado_en FROM usuarios';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY FIELD(rol, "admin", "profesional", "vecino"), id DESC LIMIT 200';
$st = $pdo->prepare($sql);
$st->execute($params);
$usuarios = $st->fetchAll();

$conteoRoles = ['vecino' => 0, 'profesional' => 0, 'admin' => 0];
foreach ($pdo->query('SELECT rol, COUNT(*) AS total FROM usuarios GROUP BY rol') as $fila) {
    $conteoRoles[$fila['rol']] = (int) $fila['total'];
}
$totalUsuarios = array_sum($conteoRoles);
$totalActivos  = (int) $pdo->query('SELECT COUNT(*) FROM usuarios WHERE activo = 1')->fetchColumn();
$totalPendientes = (int) $pdo->query('SELECT COUNT(*) FROM usuarios WHERE email_confirmado = 0')->fetchColumn();

function urlUsuarios(string $q, string $rol, string $estado, string $confirmado, array $cambios = []): string
{
    $valores = array_merge(
        ['q' => $q, 'rol' => $rol, 'estado' => $estado, 'confirmado' => $confirmado],
        $cambios
    );
    $valores = array_filter($valores, static fn ($v) => $v !== '' && $v !== null);
    return 'usuarios.php' . ($valores ? '?' . http_build_query($valores) : '');
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

$nombresRol = ['vecino' => 'Vecino', 'profesional' => 'Profesional', 'admin' => 'Admin'];
$hayFiltros = $q !== '' || $rol !== '' || $estado !== '' || $confirmado !== '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Usuarios · ServiBarrio</title>
  <meta name="theme-color" content="#e9a63c">
  <link rel="icon" href="../img/logo.webp">
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel" id="contenido">
  <div class="cabecera-seccion">
    <div>
      <p class="migas"><a href="index.php">Panel</a> › <span aria-current="page">Usuarios</span></p>
      <h1>Usuarios</h1>
    </div>
    <p class="resultado-conteo" style="margin:0">
      <?= count($usuarios) ?> de <?= $totalUsuarios ?> cuentas
    </p>
  </div>

  <?php if ($aviso): ?><p class="alerta ok" role="status"><?= e($aviso) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="alerta error" role="alert"><?= e($error) ?></p><?php endif; ?>

  <nav class="tabs-filtro" aria-label="Filtrar por rol">
    <a href="<?= e(urlUsuarios($q, '', $estado, $confirmado)) ?>"
       <?= $rol === '' ? 'aria-current="page"' : '' ?>>
      Todos <span class="cuenta-chip"><?= $totalUsuarios ?></span>
    </a>
    <a href="<?= e(urlUsuarios($q, 'admin', $estado, $confirmado)) ?>"
       <?= $rol === 'admin' ? 'aria-current="page"' : '' ?>>
      Administradores <span class="cuenta-chip"><?= $conteoRoles['admin'] ?></span>
    </a>
    <a href="<?= e(urlUsuarios($q, 'profesional', $estado, $confirmado)) ?>"
       <?= $rol === 'profesional' ? 'aria-current="page"' : '' ?>>
      Profesionales <span class="cuenta-chip"><?= $conteoRoles['profesional'] ?></span>
    </a>
    <a href="<?= e(urlUsuarios($q, 'vecino', $estado, $confirmado)) ?>"
       <?= $rol === 'vecino' ? 'aria-current="page"' : '' ?>>
      Vecinos <span class="cuenta-chip"><?= $conteoRoles['vecino'] ?></span>
    </a>
  </nav>

  <form method="get" class="filtros" role="search" aria-label="Buscar usuarios">
    <div class="campo-filtro crece">
      <label for="q">Buscar</label>
      <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nombre o correo">
    </div>
    <div class="campo-filtro">
      <label for="rol">Rol</label>
      <select id="rol" name="rol">
        <option value="">Todos</option>
        <?php foreach ($nombresRol as $clave => $texto): ?>
          <option value="<?= $clave ?>" <?= $rol === $clave ? 'selected' : '' ?>><?= $texto ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="campo-filtro">
      <label for="estado">Estado</label>
      <select id="estado" name="estado">
        <option value="">Todos</option>
        <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activos (<?= $totalActivos ?>)</option>
        <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivos</option>
      </select>
    </div>
    <div class="campo-filtro">
      <label for="confirmado">Correo</label>
      <select id="confirmado" name="confirmado">
        <option value="">Todos</option>
        <option value="si" <?= $confirmado === 'si' ? 'selected' : '' ?>>Confirmado</option>
        <option value="no" <?= $confirmado === 'no' ? 'selected' : '' ?>>Sin confirmar (<?= $totalPendientes ?>)</option>
      </select>
    </div>
    <button class="btn" type="submit">Filtrar</button>
    <?php if ($hayFiltros): ?>
      <a class="btn secundario" href="usuarios.php">Limpiar</a>
    <?php endif; ?>
  </form>

  <?php if (!$usuarios): ?>
    <div class="vacio">
      <p><strong>No hay usuarios con esos filtros.</strong></p>
      <p>Prueba otra búsqueda o cambia el rol seleccionado.</p>
      <a class="btn secundario" href="usuarios.php">Ver todos</a>
    </div>
  <?php else: ?>
    <div class="tabla-scroll">
      <table class="tabla">
        <thead>
          <tr>
            <th scope="col">Usuario</th>
            <th scope="col">Rol</th>
            <th scope="col">Correo</th>
            <th scope="col">Estado</th>
            <th scope="col">Alta</th>
            <th scope="col"><span class="oculto">Acciones</span></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($usuarios as $x): ?>
          <tr>
            <td>
              <div class="celda-usuario">
                <span class="avatar-mini" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($x['nombre'], 0, 1))) ?></span>
                <span class="datos">
                  <strong><?= e($x['nombre']) ?></strong>
                  <small><?= e($x['telefono'] ?: 'Sin teléfono') ?></small>
                </span>
              </div>
            </td>
            <td><span class="rol rol-<?= e($x['rol']) ?>"><?= e($nombresRol[$x['rol']] ?? ucfirst($x['rol'])) ?></span></td>
            <td>
              <?= e($x['email']) ?><br>
              <span class="estado estado-<?= $x['email_confirmado'] ? 'aprobado' : 'pendiente' ?>">
                <?= $x['email_confirmado'] ? 'Confirmado' : 'Sin confirmar' ?>
              </span>
            </td>
            <td>
              <span class="estado estado-<?= $x['activo'] ? 'activo' : 'inactivo' ?>">
                <?= $x['activo'] ? 'Activo' : 'Inactivo' ?>
              </span>
            </td>
            <td><?= e(date('d/m/Y', strtotime($x['creado_en']))) ?></td>
            <td>
              <?php if ((int) $x['id'] === (int) $u['id']): ?>
                <span class="tenue">Tu cuenta</span>
              <?php else: ?>
                <form method="post" class="inline">
                  <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
                  <input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
                  <button class="btn mini <?= $x['activo'] ? 'peligro' : 'secundario' ?>"
                          name="accion" value="<?= $x['activo'] ? 'desactivar' : 'reactivar' ?>">
                    <?= $x['activo'] ? 'Desactivar' : 'Reactivar' ?>
                  </button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>
</body>
</html>
