<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Validador.php';
Auth::exigirRol('admin');

$pdo = Database::get();
$errores = [];
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $v = (new Validador())->requerido('nombre', $nombre)->minimo('nombre', $nombre, 3)
            ->maximo('nombre', $nombre, 80);
        $errores += $v->errores();
        if (!$errores) {
            try {
                $pdo->prepare('INSERT INTO categorias (nombre) VALUES (?)')->execute([$nombre]);
                $aviso = 'Categoría creada.';
            } catch (PDOException $e) {
                $errores['nombre'] = 'Esa categoría ya existe.';
            }
        }
    }

    if ($accion === 'alternar') {
        $cid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE categorias SET activa = 1 - activa WHERE id = ?')->execute([$cid]);
        $aviso = 'Estado de la categoría actualizado.';
    }
}

$q      = trim((string) ($_GET['q'] ?? ''));
$estado = (string) ($_GET['estado'] ?? '');
if (!in_array($estado, ['activa', 'inactiva'], true)) {
    $estado = '';
}

$where  = [];
$params = [];
if ($q !== '') {
    $where[] = 'c.nombre LIKE ?';
    $params[] = "%$q%";
}
if ($estado !== '') {
    $where[] = 'c.activa = ?';
    $params[] = $estado === 'activa' ? 1 : 0;
}

$sql = 'SELECT c.*, (SELECT COUNT(*) FROM profesionales p WHERE p.categoria_id = c.id) AS total
          FROM categorias c';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.activa DESC, c.nombre';
$st = $pdo->prepare($sql);
$st->execute($params);
$categorias = $st->fetchAll();

$totalCategorias = (int) $pdo->query('SELECT COUNT(*) FROM categorias')->fetchColumn();
$totalActivas    = (int) $pdo->query('SELECT COUNT(*) FROM categorias WHERE activa = 1')->fetchColumn();
$totalInactivas  = $totalCategorias - $totalActivas;

function urlCategorias(string $q, string $estado, array $cambios = []): string
{
    $valores = array_merge(['q' => $q, 'estado' => $estado], $cambios);
    $valores = array_filter($valores, static fn ($v) => $v !== '' && $v !== null);
    return 'categorias.php' . ($valores ? '?' . http_build_query($valores) : '');
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

$hayFiltros = $q !== '' || $estado !== '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Categorías · ServiBarrio</title>
  <meta name="theme-color" content="#e9a63c">
  <link rel="icon" href="../img/logo.webp">
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel" id="contenido">
  <p class="migas"><a href="index.php">Panel</a> › <span aria-current="page">Categorías</span></p>
  <div class="cabecera-seccion">
    <h1>Categorías</h1>
    <p class="resultado-conteo" style="margin:0"><?= count($categorias) ?> de <?= $totalCategorias ?></p>
  </div>

  <?php if ($aviso): ?><p class="alerta ok" role="status"><?= e($aviso) ?></p><?php endif; ?>
  <?php foreach ($errores as $mensaje): ?>
    <p class="alerta error" role="alert"><?= e($mensaje) ?></p>
  <?php endforeach; ?>

  <nav class="tabs-filtro" aria-label="Filtrar por estado">
    <a href="<?= e(urlCategorias($q, '')) ?>" <?= $estado === '' ? 'aria-current="page"' : '' ?>>
      Todas <span class="cuenta-chip"><?= $totalCategorias ?></span>
    </a>
    <a href="<?= e(urlCategorias($q, 'activa')) ?>" <?= $estado === 'activa' ? 'aria-current="page"' : '' ?>>
      Activas <span class="cuenta-chip"><?= $totalActivas ?></span>
    </a>
    <a href="<?= e(urlCategorias($q, 'inactiva')) ?>" <?= $estado === 'inactiva' ? 'aria-current="page"' : '' ?>>
      Inactivas <span class="cuenta-chip"><?= $totalInactivas ?></span>
    </a>
  </nav>

  <form method="get" class="filtros" role="search" aria-label="Buscar categorías">
    <div class="campo-filtro crece">
      <label for="q">Buscar</label>
      <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nombre de la categoría">
    </div>
    <div class="campo-filtro">
      <label for="estado">Estado</label>
      <select id="estado" name="estado">
        <option value="">Todas</option>
        <option value="activa" <?= $estado === 'activa' ? 'selected' : '' ?>>Activas</option>
        <option value="inactiva" <?= $estado === 'inactiva' ? 'selected' : '' ?>>Inactivas</option>
      </select>
    </div>
    <button class="btn" type="submit">Filtrar</button>
    <?php if ($hayFiltros): ?>
      <a class="btn secundario" href="categorias.php">Limpiar</a>
    <?php endif; ?>
  </form>

  <?php if (!$categorias): ?>
    <div class="vacio">
      <p><strong>No hay categorías con esos filtros.</strong></p>
      <a class="btn secundario" href="categorias.php">Ver todas</a>
    </div>
  <?php else: ?>
    <div class="tabla-scroll">
      <table class="tabla">
        <thead>
          <tr>
            <th scope="col">Categoría</th>
            <th scope="col">Profesionales</th>
            <th scope="col">Estado</th>
            <th scope="col"><span class="oculto">Acciones</span></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($categorias as $c): ?>
          <tr>
            <td><strong><?= e($c['nombre']) ?></strong></td>
            <td><?= (int) $c['total'] ?></td>
            <td>
              <span class="estado estado-<?= $c['activa'] ? 'activo' : 'inactivo' ?>">
                <?= $c['activa'] ? 'Activa' : 'Inactiva' ?>
              </span>
            </td>
            <td>
              <form method="post" class="inline">
                <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="btn mini <?= $c['activa'] ? 'secundario' : '' ?>"
                        name="accion" value="alternar">
                  <?= $c['activa'] ? 'Desactivar' : 'Activar' ?>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <section class="tarjeta" style="max-width:520px;margin-top:2rem">
    <h2 style="margin:0 0 .35rem;font-size:1.15rem">Nueva categoría</h2>
    <p class="tarjeta-nota">Se mostrará en el buscador de la portada en cuanto esté activa.</p>
    <form method="post" class="formulario">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="crear">
      <label for="nombre-categoria">Nombre de la categoría
        <input id="nombre-categoria" name="nombre" minlength="3" maxlength="80" required
               <?= isset($errores['nombre']) ? 'aria-invalid="true"' : '' ?>>
      </label>
      <button class="btn">Crear categoría</button>
    </form>
  </section>
</main>
</body>
</html>
