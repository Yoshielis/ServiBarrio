<?php
declare(strict_types=1);
require_once __DIR__ . '/core/bootstrap.php';
Auth::iniciar();

$pdo = Database::get();

$q     = trim((string) ($_GET['q'] ?? ''));
$cat   = (int) ($_GET['categoria'] ?? 0);
$nivel = (string) ($_GET['nivel_min'] ?? '');

$sql = 'SELECT p.id, u.nombre, c.nombre AS categoria, p.zona, p.descripcion,
               p.nivel, p.anios_experiencia,
               ROUND(AVG(r.calificacion),1) AS calificacion, COUNT(r.id) AS resenas
          FROM profesionales p
          JOIN usuarios u     ON u.id = p.usuario_id
          JOIN categorias c   ON c.id = p.categoria_id
          LEFT JOIN resenas r ON r.profesional_id = p.id AND r.estado = \'publicada\'
         WHERE p.estado = \'publicado\' AND u.activo = 1 AND u.email_confirmado = 1
           AND p.categoria_id IS NOT NULL AND c.activa = 1';
$params = [];

if ($q !== '') {
    // Búsqueda aproximada: no exige palabra exacta. También sinónimos comunes en español.
    $terminos = servibarrio_terminos_busqueda($q);
    $grupos = [];
    foreach ($terminos as $termino) {
        $like = '%' . $termino . '%';
        $grupos[] = '(u.nombre LIKE ? OR p.descripcion LIKE ? OR p.zona LIKE ? OR c.nombre LIKE ? OR p.id IN (SELECT profesional_id FROM servicios WHERE activo = 1 AND (titulo LIKE ? OR descripcion LIKE ?)))';
        $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
    }
    $sql .= ' AND (' . implode(' OR ', $grupos) . ')';
}
if ($cat > 0) {
    $sql .= ' AND p.categoria_id = ?';
    $params[] = $cat;
}
if ($nivel !== '' && ctype_digit($nivel)) {
    $sql .= ' AND p.nivel >= ?';
    $params[] = (int) $nivel;
}
$sql .= ' GROUP BY p.id, u.nombre, c.nombre, p.zona, p.descripcion, p.nivel, p.anios_experiencia
          ORDER BY p.nivel DESC, calificacion DESC, u.nombre';

$st = $pdo->prepare($sql);
$st->execute($params);
$perfiles = $st->fetchAll();

$portafolios = [];
if ($perfiles) {
    $ids = array_column($perfiles, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stP = $pdo->prepare(
        "SELECT profesional_id, titulo, imagen, texto_alt
           FROM portafolio
          WHERE visible = 1 AND profesional_id IN ($in)
          ORDER BY creado_en DESC"
    );
    $stP->execute($ids);
    foreach ($stP->fetchAll() as $fila) {
        $portafolios[(int) $fila['profesional_id']][] = $fila;
    }
}

$categorias = $pdo->query(
    'SELECT id, nombre FROM categorias WHERE activa = 1 ORDER BY nombre'
)->fetchAll();

$niveles = [
    0 => 'Sin verificar',
    1 => 'Principiante',
    2 => 'Estudiante',
    3 => 'Técnico verificado',
    4 => 'Especialista',
];

$u = Auth::usuario();
$esProfesional = $u && $u['rol'] === 'profesional';

/** Devuelve término normalizado + sinónimos para búsqueda no exacta. */
function servibarrio_terminos_busqueda(string $q): array
{
    $norm = mb_strtolower(trim($q), 'UTF-8');
    $norm = strtr($norm, [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
        'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ü'=>'u','Ñ'=>'n',
    ]);

    $sinonimos = [
        'carpinteria' => ['carpinteria','carpintero','carpintera','madera','mueble','muebles','ebanisteria'],
        'carpintero' => ['carpinteria','carpintero','carpintera','madera','mueble','muebles','ebanisteria'],
        'carpintera' => ['carpinteria','carpintero','carpintera','madera','mueble','muebles','ebanisteria'],
        'ebanisteria' => ['carpinteria','carpintero','madera','mueble','ebanisteria'],
        'electricidad' => ['electricidad','electricista','electrica','tablero','tomacorriente','cableado'],
        'electricista' => ['electricidad','electricista','electrica','tablero','tomacorriente','cableado'],
        'plomeria' => ['plomeria','plomero','plomera','agua','fuga','tuberia'],
        'plomero' => ['plomeria','plomero','plomera','agua','fuga','tuberia'],
        'pintura' => ['pintura','pintor','pintora','pintar'],
        'pintor' => ['pintura','pintor','pintora','pintar'],
        'clases' => ['clases','clase','profesor','profesora','tutor','tutora','matematicas','programacion'],
        'clase' => ['clases','clase','profesor','profesora','tutor','tutora','matematicas','programacion'],
    ];

    $terminos = [$norm];
    $key = str_replace(' ', '', $norm);
    if (isset($sinonimos[$key])) {
        $terminos = array_merge($terminos, $sinonimos[$key]);
    } else {
        // También compara palabras individuales sin exigir coincidencia completa.
        foreach (preg_split('/\s+/', $norm) ?: [] as $palabra) {
            if ($palabra !== '') $terminos[] = $palabra;
            $k = str_replace(' ', '', $palabra);
            if (isset($sinonimos[$k])) $terminos = array_merge($terminos, $sinonimos[$k]);
        }
    }

    $terminos = array_values(array_unique(array_filter(array_map('trim', $terminos))));
    return array_slice($terminos, 0, 12);
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ServiBarrio · Servicios de confianza en tu comunidad</title>
  <meta name="description" content="Directorio de servicios de barrio en Panamá. Encuentra electricistas, plomeros, clases y más, con niveles de verificación claros.">
  <link rel="icon" href="<?= u('favicon.ico') ?>">

  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body class="home">

<?php if ($u): ?>
  <?php require __DIR__ . '/resources/partials/nav_role.php'; ?>
<?php else: ?>
<header class="header-index header-role" data-role="index">
  <a class="marca" href="<?= u('app/paginas/inicio.php') ?>">
    <img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44" loading="eager" decoding="async">
    <span>ServiBarrio</span>
    <?php if ($u && $u['rol'] === 'vecino'): ?><small class="role-badge role-badge-vecino">Vecino</small><?php endif; ?>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/resources/partials/back.php'; ?>
  <details class="nav-menu">
    <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
    <nav aria-label="Navegación del directorio">
      <?php if ($u): ?>
        <?php if ($u['rol'] === 'vecino'): ?>
          <small class="role-badge">Vecino</small>
          <a href="<?= u('app/solicitudes/mis-solicitudes.php') ?>">Mis solicitudes</a>
          <a href="<?= u('app/reclamos/mis-reclamos.php') ?>">Mis reclamos</a>
        <?php else: ?>
          <small class="role-badge">Admin</small>
          <a href="<?= u('app/admin/index.php') ?>">Panel admin</a>
        <?php endif; ?>
        <a href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
        <a class="btn-logout" href="<?= u('app/auth/logout.php') ?>">Cerrar sesión</a>
      <?php else: ?>
        <a href="<?= u('app/auth/login.php') ?>">Iniciar sesión</a>
        <a class="btn pequeno" href="<?= u('app/auth/registro.php') ?>">Crear cuenta</a>
      <?php endif; ?>
    </nav>
  </details>
  </div>
</header>
<?php endif; ?>

<main<?= $esProfesional ? ' class="directorio-profesional"' : '' ?>>
  <?php if ($u && $u['rol'] === 'admin'): ?>
    <nav class="admin-view-switch" aria-label="Vistas del administrador">
      <span class="admin-view-switch-label">Estás en el directorio público</span>
      <a class="btn secundario admin-view-current" href="<?= u('index.php') ?>" aria-current="page">Vista pública</a>
      <a class="btn" href="<?= u('app/admin/index.php') ?>">Panel de administración</a>
    </nav>
  <?php endif; ?>
  <?php if ($esProfesional): ?><div class="directorio-profesional-main"><?php endif; ?>
  <section class="hero">
    <h1>Encuentra a alguien de confianza en tu barrio</h1>
    <p>Electricistas, plomeros, clases y más. Cada perfil muestra qué tanto hemos comprobado.</p>
  </section>

  <details class="form-disclosure search-disclosure">
  <summary class="btn mini">Buscar / Filtrar</summary>
  <form class="busqueda" method="get" action="<?= u('index.php') ?>" role="search">
    <div>
      <label for="q">¿Qué necesitas?</label>
      <input type="search" id="q" name="q" value="<?= e($q) ?>"
             placeholder="Ej. tomacorrientes">
    </div>
    <div>
      <label for="categoria">Categoría</label>
      <select id="categoria" name="categoria">
        <option value="0">Todas las categorías</option>
        <?php foreach ($categorias as $c): ?>
          <option value="<?= (int) $c['id'] ?>"
            <?= $cat === (int) $c['id'] ? 'selected' : '' ?>>
            <?= e($c['nombre']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="nivel_min">Nivel</label>
      <select id="nivel_min" name="nivel_min">
        <option value="">Cualquier nivel</option>
        <option value="2" <?= $nivel === '2' ? 'selected' : '' ?>>Estudiante o más</option>
        <option value="3" <?= $nivel === '3' ? 'selected' : '' ?>>Verificados</option>
      </select>
    </div>
      <button class="btn" type="submit">Buscar</button>
    </form>
  </details>

  <section class="resultados">
    <p class="meta" style="color:var(--gris);font-size:.9rem;margin-bottom:.75rem">
      <?= count($perfiles) ?> <?= count($perfiles) === 1 ? 'profesional encontrado' : 'profesionales encontrados' ?>
    </p>

    <?php if (!$perfiles): ?>
      <div class="vacio">
        <p><strong>No encontramos perfiles con esos filtros.</strong></p>
        <p>Prueba con otra palabra, cambia la categoría o baja el nivel mínimo.</p>
        <a class="btn secundario" href="<?= u('index.php') ?>">Ver todos</a>
      </div>
    <?php else: ?>
      <ul class="lista-perfiles">
        <?php foreach ($perfiles as $p): ?>
          <?php
            $id     = (int) $p['id'];
            $nivelP = (int) $p['nivel'];
            $url    = u('app/perfiles/perfil_publico.php') . '?id=' . $id;
            $tieneResenas = (int) $p['resenas'] > 0;
          ?>
          <li class="tarjeta">
            <span class="nivel nivel-<?= $nivelP ?>">
              <?= e($niveles[$nivelP] ?? 'Sin verificar') ?>
            </span>

            <h3><a href="<?= e($url) ?>"><?= e($p['nombre']) ?></a></h3>

            <div class="meta">
              <span><?= e($p['categoria']) ?></span>
              <span><?= e($p['zona']) ?></span>
            </div>

            <p class="resumen"><?= e(mb_strimwidth((string) $p['descripcion'], 0, 140, '…')) ?></p>

            <?php $fotos = array_slice($portafolios[$id] ?? [], 0, 3); ?>
            <?php if ($fotos): ?>
              <div class="portafolio">
                <?php foreach ($fotos as $f): ?>
                  <figure>
                    <a class="image-zoom" href="<?= e(Imagen::url($f['imagen'])) ?>" data-lightbox data-caption="<?= e($f['titulo']) ?>"><img src="<?= e(Imagen::url($f['imagen'])) ?>" alt="<?= e($f['texto_alt']) ?>" loading="lazy"></a>
                    <figcaption><?= e($f['titulo']) ?></figcaption>
                  </figure>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div class="pie">
              <span>
                <?php if ($tieneResenas): ?>
                  <span class="estrellas" aria-hidden="true"><?= str_repeat('★', (int) round((float) $p['calificacion'])) ?></span>
                  <span class="oculto">Calificación <?= e((string) $p['calificacion']) ?> de 5.</span>
                  <?= e((string) $p['calificacion']) ?> · <?= (int) $p['resenas'] ?>
                  <?= (int) $p['resenas'] === 1 ? 'reseña' : 'reseñas' ?>
                <?php else: ?>
                  Sin reseñas
                <?php endif; ?>
                · <?= (int) $p['anios_experiencia'] ?> años
              </span>
              <a href="<?= e($url) ?>">Ver perfil</a>
            </div>
          </li>

        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <?php if ($esProfesional): ?>
  </div>
  <aside class="noticia-profesional" aria-labelledby="noticia-profesional-title">
    <p class="noticia-profesional-kicker">Novedad para profesionales</p>
    <h2 id="noticia-profesional-title">Destaca tus trabajos en el directorio</h2>
    <p>Los vecinos pueden consultar tu portafolio desde los resultados de búsqueda. Añade fotos y descripciones recientes para mostrar mejor tu experiencia.</p>
    <a class="btn" href="<?= u('app/perfiles/portafolio.php') ?>">Actualizar portafolio</a>
  </aside>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/resources/partials/lightbox.php'; ?>
<footer>
  <a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a> · <a href="<?= u('app/paginas/miembros.php') ?>">Miembros</a> · <a href="<?= u('app/paginas/terminos.php') ?>">Términos</a> · <a href="<?= u('app/paginas/privacidad.php') ?>">Privacidad</a>
  <p style="margin:.5rem 0 0">ServiBarrio · UTP Ingeniería Web</p>
</footer>

</body>
</html>
