<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

Auth::exigirRol('profesional');
$u = Auth::usuario();
$pdo = Database::get();

$st = $pdo->prepare('SELECT id FROM profesionales WHERE usuario_id = ?');
$st->execute([$u['id']]);
$profesionalId = (int) $st->fetchColumn();
if ($profesionalId === 0) {
    http_response_code(404);
    require __DIR__ . '/../../resources/partials/404.php';
    exit;
}

$errores = [];
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? 'crear';
    $id = (int) ($_POST['id'] ?? 0);

    if ($accion === 'eliminar' && $id > 0) {
        $pdo->prepare('DELETE FROM portafolio WHERE id = ? AND profesional_id = ?')->execute([$id, $profesionalId]);
        $aviso = 'Entrada eliminada.';
    } else {
        $titulo = trim($_POST['titulo'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $textoAlt = trim($_POST['texto_alt'] ?? '');
        $imagenUrl = trim($_POST['imagen_url'] ?? '');

        $v = (new Validador())
            ->requerido('titulo', $titulo)->minimo('titulo', $titulo, 3)
            ->maximo('titulo', $titulo, 120)
            ->maximo('descripcion', $descripcion, 1500)
            ->maximo('texto_alt', $textoAlt, 160);
        $errores = $v->errores();

        $imagenSubida = null;
        try {
            if (isset($_FILES['imagen'])) {
                $imagenSubida = Imagen::guardar($_FILES['imagen'], 'portafolio');
            }
        } catch (RuntimeException $e) {
            $errores['imagen'] = $e->getMessage();
        }

        $imagenUrlNormalizada = Imagen::normalizar($imagenUrl);
        if ($imagenUrl !== '' && $imagenUrlNormalizada === null && !isset($errores['imagen'])) {
            $errores['imagen'] = 'URL de imagen no válida.';
        }

        if (!$errores) {
            if ($textoAlt === '') $textoAlt = $titulo;

            if ($accion === 'editar' && $id > 0) {
                $nuevaImagen = $imagenSubida ?? $imagenUrlNormalizada; // null conserva la imagen actual.
                if ($nuevaImagen === null) {
                    $pdo->prepare('UPDATE portafolio SET titulo = ?, descripcion = ?, texto_alt = ? WHERE id = ? AND profesional_id = ?')
                        ->execute([$titulo, $descripcion, $textoAlt, $id, $profesionalId]);
                } else {
                    $pdo->prepare('UPDATE portafolio SET titulo = ?, descripcion = ?, imagen = ?, texto_alt = ? WHERE id = ? AND profesional_id = ?')
                        ->execute([$titulo, $descripcion, $nuevaImagen, $textoAlt, $id, $profesionalId]);
                }
                $aviso = 'Entrada de portafolio actualizada.';
            } else {
                $imagen = $imagenSubida ?? $imagenUrlNormalizada;
                $pdo->prepare(
                    'INSERT INTO portafolio (profesional_id, titulo, descripcion, imagen, texto_alt, visible, solicitud_id)
                     VALUES (?, ?, ?, ?, ?, 1, NULL)'
                )->execute([$profesionalId, $titulo, $descripcion, $imagen, $textoAlt]);
                $aviso = 'Entrada del portafolio agregada.';
            }
        }
    }
}

$items = $pdo->prepare(
    'SELECT id, titulo, descripcion, imagen, texto_alt
       FROM portafolio WHERE profesional_id = ? AND visible = 1
      ORDER BY creado_en DESC'
);
$items->execute([$profesionalId]);
$portafolio = $items->fetchAll();

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Portafolio · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../resources/partials/nav_profesional.php'; ?>
<main class="panel">
  <h1>Portafolio</h1>
  <p class="nota">Agrega trabajos y fotos. JPG/PNG/WebP/GIF máx. 5 MB o URL https. Editar no borra imagen si no subes una nueva.</p>
  <?php if ($aviso): ?><p class="exito"><?= e($aviso) ?></p><?php endif; ?>
  <?php foreach ($errores as $e): ?><p class="error"><?= e($e) ?></p><?php endforeach; ?>

  <section class="tarjeta">
    <h2>Agregar</h2>
    <form method="post" enctype="multipart/form-data" class="formulario">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="crear">
      <label>Título <input name="titulo" required minlength="3" maxlength="120"></label>
      <label>Descripción <textarea name="descripcion" rows="3" maxlength="1500"></textarea></label>
      <label>Subir imagen <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp,image/gif"></label>
      <label>O URL https <input type="url" name="imagen_url"></label>
      <label>Texto alternativo <input name="texto_alt" maxlength="160"></label>
      <button class="btn">Agregar</button>
    </form>
  </section>

  <h2>Mi portafolio</h2>
  <?php if (!$portafolio): ?><p class="vacio">Todavía no hay trabajos.</p><?php else: ?>
    <ul class="lista-perfiles portafolio-grid">
      <?php foreach ($portafolio as $item): ?>
        <li class="tarjeta">
          <?php if (!empty($item['imagen'])): ?>
            <a class="image-zoom" href="<?= e(Imagen::url($item['imagen'])) ?>" data-lightbox data-caption="<?= e($item['titulo']) ?>">
              <img src="<?= e(Imagen::url($item['imagen'])) ?>" alt="<?= e($item['texto_alt'] ?? $item['titulo']) ?>" loading="lazy">
            </a>
          <?php endif; ?>
          <h3><?= e($item['titulo']) ?></h3>
          <p class="resumen"><?= e($item['descripcion'] ?? '') ?></p>

          <form method="post" enctype="multipart/form-data" class="formulario">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="accion" value="editar">
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <label>Título <input name="titulo" required minlength="3" maxlength="120" value="<?= e($item['titulo']) ?>"></label>
            <label>Descripción <textarea name="descripcion" rows="2" maxlength="1500"><?= e($item['descripcion'] ?? '') ?></textarea></label>
            <label>Nueva imagen <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp,image/gif"></label>
            <label>O URL https <input type="url" name="imagen_url"></label>
            <label>Texto alternativo <input name="texto_alt" maxlength="160" value="<?= e($item['texto_alt'] ?? $item['titulo']) ?>"></label>
            <button class="btn mini">Guardar</button>
          </form>

          <form method="post" onsubmit="return confirm('¿Eliminar entrada?');">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="accion" value="eliminar">
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button class="btn mini peligro">Eliminar</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../../resources/partials/lightbox.php'; ?>
</body>
</html>
