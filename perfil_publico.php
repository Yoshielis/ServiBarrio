<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Imagen.php';
Auth::iniciar();

$pdo = Database::get();
$id  = (int) ($_GET['id'] ?? 0);

$st = $pdo->prepare(
    'SELECT p.*, u.nombre, c.nombre AS categoria
       FROM profesionales p
       JOIN usuarios u   ON u.id = p.usuario_id
       JOIN categorias c ON c.id = p.categoria_id
      WHERE p.id = ? AND p.estado = "publicado" AND u.activo = 1 AND u.email_confirmado = 1
      LIMIT 1'
);
$st->execute([$id]);
$p = $st->fetch();

if (!$p) {
    http_response_code(404);
    $titulo = 'Perfil no encontrado';
    require __DIR__ . '/partials/404.php';
    exit;
}

$stServ = $pdo->prepare(
    'SELECT id, titulo, descripcion, precio
       FROM servicios WHERE profesional_id = ? AND activo = 1 ORDER BY precio'
);
$stServ->execute([$id]);
$servicios = $stServ->fetchAll();

$stPort = $pdo->prepare(
    'SELECT titulo, descripcion, imagen, texto_alt
       FROM portafolio WHERE profesional_id = ? AND visible = 1
      ORDER BY creado_en DESC'
);
$stPort->execute([$id]);
$portafolio = $stPort->fetchAll();

$stRes = $pdo->prepare(
    'SELECT r.calificacion, r.comentario, r.creado_en, r.imagen, r.texto_alt, u.nombre AS autor
       FROM resenas r
       JOIN solicitudes s ON s.id = r.solicitud_id
       JOIN usuarios u ON u.id = s.usuario_id
      WHERE r.profesional_id = ? AND r.estado = "publicada"
      ORDER BY r.creado_en DESC'
);
$stRes->execute([$id]);
$resenas = $stRes->fetchAll();

$promedio = $resenas
    ? round(array_sum(array_column($resenas, 'calificacion')) / count($resenas), 1)
    : null;

$niveles = [0=>'Sin verificar',1=>'Principiante',2=>'Estudiante',3=>'Técnico verificado',4=>'Especialista'];
$nivel   = (int) $p['nivel'];
$u       = Auth::usuario();

function e(?string $s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($p['nombre']) ?> · ServiBarrio</title>
  <meta name="description" content="<?= e(mb_strimwidth((string) $p['descripcion'], 0, 150, '…')) ?>">
  <meta name="theme-color" content="#e9a63c">
  <link rel="icon" href="img/logo.webp">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php require __DIR__ . '/partials/cabecera.php'; ?>

<main id="contenido">
  <p class="migas">
    <a href="index.php">Inicio</a> › <a href="index.php?categoria=<?= (int) $p['categoria_id'] ?>"><?= e($p['categoria']) ?></a>
    › <span aria-current="page"><?= e($p['nombre']) ?></span>
  </p>

  <section class="perfil-cabecera">
    <div class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['nombre'], 0, 1))) ?></div>
    <div class="perfil-datos">
      <span class="nivel nivel-<?= $nivel ?>"><?= e($niveles[$nivel] ?? 'Sin verificar') ?></span>
      <h1><?= e($p['nombre']) ?></h1>
      <p class="perfil-meta">
        <?= e($p['categoria']) ?> · <?= e($p['zona']) ?> · <?= (int) $p['anios_experiencia'] ?> años de experiencia
      </p>
      <p class="perfil-meta" style="margin:0">
        <?php if ($promedio): ?>
          <span class="estrellas" aria-hidden="true"><?= str_repeat('★', (int) round((float) $promedio)) ?></span>
          <span class="oculto">Calificación <?= e((string) $promedio) ?> de 5.</span>
          <strong><?= e((string) $promedio) ?></strong> · <?= count($resenas) ?> <?= count($resenas) === 1 ? 'reseña' : 'reseñas' ?>
        <?php else: ?>
          Todavía sin reseñas
        <?php endif; ?>
      </p>
    </div>
    <div class="acciones" style="margin-inline-start:auto">
      <?php if ($u && (int) $u['id'] === (int) $p['usuario_id']): ?>
        <a class="btn secundario" href="perfil_publicar.php">Editar mi perfil</a>
      <?php elseif ($u && $u['rol'] === 'vecino'): ?>
        <a class="btn" href="solicitud-crear.php?profesional=<?= $id ?>">Solicitar servicio</a>
      <?php else: ?>
        <a class="btn" href="login.php?volver=<?= urlencode('perfil_publico.php?id=' . $id) ?>">
          Inicia sesión para solicitar
        </a>
      <?php endif; ?>
    </div>
  </section>

  <section class="tarjeta" style="margin-bottom:1.5rem">
    <h2 style="margin:0 0 .5rem;font-size:1.15rem">Sobre el servicio</h2>
    <p style="margin:0"><?= nl2br(e($p['descripcion'])) ?></p>
  </section>

  <section aria-labelledby="titulo-portafolio">
    <div class="cabecera-seccion">
      <h2 id="titulo-portafolio">Portafolio</h2>
      <?php if ($portafolio): ?><span class="texto-suave"><?= count($portafolio) ?> trabajos</span><?php endif; ?>
    </div>
    <?php if (!$portafolio): ?>
      <div class="vacio">Este profesional todavía no agregó trabajos al portafolio.</div>
    <?php else: ?>
      <ul class="lista-perfiles portafolio-grid">
        <?php foreach ($portafolio as $item): ?>
          <li class="tarjeta">
            <?php if (!empty($item['imagen'])): ?>
              <img src="<?= e(Imagen::url($item['imagen'])) ?>"
                   alt="<?= e($item['texto_alt'] ?? $item['titulo']) ?>" loading="lazy">
            <?php endif; ?>
            <h3><?= e($item['titulo']) ?></h3>
            <p class="resumen"><?= e($item['descripcion'] ?? '') ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section aria-labelledby="titulo-servicios">
    <div class="cabecera-seccion">
      <h2 id="titulo-servicios">Servicios</h2>
      <?php if ($servicios): ?><span class="texto-suave"><?= count($servicios) ?> disponibles</span><?php endif; ?>
    </div>
    <?php if (!$servicios): ?>
      <div class="vacio">Este profesional todavía no publicó servicios.</div>
    <?php else: ?>
      <ul class="lista-perfiles">
        <?php foreach ($servicios as $s): ?>
          <li class="tarjeta">
            <h3><?= e($s['titulo']) ?></h3>
            <p class="resumen"><?= e($s['descripcion']) ?></p>
            <div class="pie">
              <strong style="color:var(--tinta);font-size:1.1rem;font-variant-numeric:tabular-nums">
                $<?= number_format((float) $s['precio'], 2) ?>
              </strong>
              <?php if ($u && $u['rol'] === 'vecino'): ?>
                <a class="btn pequeno" href="solicitud-crear.php?profesional=<?= $id ?>">Solicitar</a>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section aria-labelledby="titulo-resenas">
    <div class="cabecera-seccion">
      <h2 id="titulo-resenas">Reseñas publicadas</h2>
      <?php if ($promedio): ?>
        <span class="texto-suave"><?= e((string) $promedio) ?> de 5 · <?= count($resenas) ?> en total</span>
      <?php endif; ?>
    </div>
    <?php if (!$resenas): ?>
      <div class="vacio">Todavía no tiene reseñas publicadas.</div>
    <?php else: ?>
      <ul class="lista-perfiles">
        <?php foreach ($resenas as $r): ?>
          <li class="tarjeta resena">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:.5rem;align-items:center">
              <strong><?= e($r['autor']) ?></strong>
              <span class="estrellas" aria-label="<?= (int) $r['calificacion'] ?> de 5 estrellas">
                <?= str_repeat('★', (int) $r['calificacion']) ?><?= str_repeat('☆', 5 - (int) $r['calificacion']) ?>
              </span>
            </div>
            <p class="resumen" style="-webkit-line-clamp:initial;line-clamp:initial"><?= nl2br(e($r['comentario'])) ?></p>
            <?php if (!empty($r['imagen'])): ?>
              <img src="<?= e(Imagen::url($r['imagen'])) ?>"
                   alt="<?= e($r['texto_alt'] ?? 'Imagen de la reseña') ?>" loading="lazy">
            <?php endif; ?>
            <div class="pie"><span><?= e(date('d/m/Y', strtotime($r['creado_en']))) ?></span></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</main>

<?php require __DIR__ . '/partials/pie.php'; ?>

</body>
</html>
