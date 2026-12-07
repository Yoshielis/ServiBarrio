<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('profesional');

$u = Auth::usuario();
$pdo = Database::get();

$st = $pdo->prepare('SELECT * FROM profesionales WHERE usuario_id = ?');
$st->execute([$u['id']]);
$prof = $st->fetch();
if (!$prof) { http_response_code(404); require __DIR__ . '/../../resources/partials/404.php'; exit; }

$categorias = $pdo->query('SELECT id, nombre FROM categorias WHERE activa = 1 ORDER BY nombre')->fetchAll();
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $zona  = trim(postString('zona'));
    $desc  = trim(postString('descripcion'));
    $cat   = (int) ($_POST['categoria_id'] ?? 0);
    $anios = (int) ($_POST['anios_experiencia'] ?? 0);
    $acepta = !empty($_POST['acepta_solicitudes']) ? 1 : 0;

    $v = (new Validador())
        ->requerido('zona', $zona)
        ->maximo('zona', $zona, 120)
        ->requerido('descripcion', $desc)->minimo('descripcion', $desc, 40);
    if ($anios < 0 || $anios > 60) $errores['anios_experiencia'] = 'Valor fuera de rango.';
    $ids = array_column($categorias, 'id');
    if (!in_array($cat, array_map('intval', $ids), true)) $errores['categoria_id'] = 'Categoría inválida.';
    $errores += $v->errores();

    if (!$errores && ($prof['estado'] ?? '') === 'suspendido') {
        $errores['publicacion'] = 'Un administrador suspendió este perfil. Contacta con administración para reactivarlo.';
    }

    if (!$errores) {
        $pdo->prepare(
            'UPDATE profesionales
                SET categoria_id = ?, zona = ?, descripcion = ?, anios_experiencia = ?,
                    acepta_solicitudes = ?, estado = \'publicado\'
              WHERE usuario_id = ?'
        )->execute([$cat, $zona, $desc, $anios, $acepta, $u['id']]);
        header('Location: ' . u('app/perfiles/perfil_publicar.php') . '?guardado=1');
        exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi perfil profesional · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../resources/partials/nav_profesional.php'; ?>
<main class="panel">
  <h1>Mi perfil profesional</h1>

  <?php
    $stCuenta = $pdo->prepare('SELECT activo, email_confirmado, rol FROM usuarios WHERE id = ?');
    $stCuenta->execute([$u['id']]);
    $cuentaActiva = $stCuenta->fetch() ?: [];
    $categoriaIds = array_map('intval', array_column($categorias, 'id'));
    $publicacionPendiente = [];
    if (empty($cuentaActiva['activo'])) $publicacionPendiente[] = 'Tu cuenta está inactiva; contacta con administración.';
    if (empty($cuentaActiva['email_confirmado'])) $publicacionPendiente[] = 'Confirma tu correo.';
    if (($cuentaActiva['rol'] ?? '') !== 'profesional') $publicacionPendiente[] = 'Tu cuenta no tiene rol profesional.';
    if (($prof['estado'] ?? '') === 'suspendido') $publicacionPendiente[] = 'El perfil está suspendido por administración.';
    if (($prof['estado'] ?? '') !== 'publicado') $publicacionPendiente[] = 'Guarda y publica tu perfil.';
    if (!in_array((int) ($prof['categoria_id'] ?? 0), $categoriaIds, true)) $publicacionPendiente[] = 'Elige una categoría activa.';
    if (trim((string) ($prof['zona'] ?? '')) === '') $publicacionPendiente[] = 'Indica tu zona.';
    if (mb_strlen(trim((string) ($prof['descripcion'] ?? ''))) < 40) $publicacionPendiente[] = 'Completa la descripción con al menos 40 caracteres.';
    $publicacionPendiente = array_values(array_unique($publicacionPendiente));
  ?>
  <section class="tarjeta profile-publication-status" aria-labelledby="publication-status-title">
    <h2 id="publication-status-title">Visibilidad en el directorio</h2>
    <?php if ($publicacionPendiente): ?>
      <p>Tu perfil no aparece ahora por estos motivos:</p>
      <ul>
        <?php foreach ($publicacionPendiente as $motivo): ?><li><?= htmlspecialchars($motivo) ?></li><?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="exito">Tu perfil está visible. Si no lo ves, quita los filtros del directorio.</p>
    <?php endif; ?>
    <p class="tarjeta-nota">Cuando haya búsqueda, categoría o nivel mínimo activos, el directorio solo muestra coincidencias.</p>
    <?php if (($prof['estado'] ?? '') === 'publicado'): ?>
      <a class="btn secundario" href="<?= u('app/perfiles/perfil_publico.php') ?>?id=<?= (int) $prof['id'] ?>">Ver mi perfil público</a>
    <?php endif; ?>
  </section>
  <?php if (isset($_GET['guardado'])): ?><p class="exito">Perfil guardado y publicado.</p><?php endif; ?>
  <?php foreach ($errores as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

  <details class="form-disclosure">
    <summary class="btn mini">Editar perfil</summary>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <label>Categoría
      <select name="categoria_id">
        <?php foreach ($categorias as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (int) $prof['categoria_id']===(int)$c['id']?'selected':'' ?>>
            <?= htmlspecialchars($c['nombre']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Zona donde trabajas <input name="zona" value="<?= htmlspecialchars($prof['zona']) ?>" required></label>
    <label>Descripción
      <textarea name="descripcion" rows="6" required><?= htmlspecialchars($prof['descripcion']) ?></textarea>
    </label>
    <label>Años de experiencia
      <input name="anios_experiencia" type="number" min="0" max="60" value="<?= (int) $prof['anios_experiencia'] ?>">
    </label>
    <label class="check">
      <input type="checkbox" name="acepta_solicitudes" <?= $prof['acepta_solicitudes']?'checked':'' ?>>
      Estoy recibiendo solicitudes
    </label>
    <button class="btn">Guardar y publicar</button>
    </form>
  </details>

  <p class="nota">Tu nivel actual es <strong><?= (int) $prof['nivel'] ?></strong>.
    <a href="<?= u('app/solicitudes/ascenso_solicitar.php') ?>">Solicitar ascenso de nivel</a></p>
</main>
</body>
</html>
