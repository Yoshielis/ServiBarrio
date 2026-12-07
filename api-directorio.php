<?php
declare(strict_types=1);
require_once __DIR__ . '/core/bootstrap.php';

$pdo = Database::get();
$categorias = $pdo->query(
    'SELECT id, nombre FROM categorias WHERE parent_id IS NULL AND activa = 1 ORDER BY orden, nombre'
)->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Directorio vía API · ServiBarrio</title>
  <link rel="icon" href="<?= u('favicon.ico') ?>">

  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body class="landing legal-page">
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<?php if (Auth::usuario()): ?>
  <?php require __DIR__ . '/resources/partials/nav_role.php'; ?>
<?php else: ?>
<header class="landing-nav">
  <a class="landing-brand" href="<?= u('app/paginas/inicio.php') ?>">
    <img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44">
    <span>ServiBarrio</span>
  </a>
  <div class="header-acciones">
    <nav aria-label="Principal">
      <a href="<?= u('index.php') ?>">Directorio</a>
      <a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a>
    </nav>
  </div>
</header><?php endif; ?>

<main id="contenido" class="section">
  <h1>Directorio vía API</h1>
  <p>Encuentra profesionales de tu comunidad por nombre o categoría.</p>

  <details class="form-disclosure">
    <summary class="btn mini">Buscar / Filtrar</summary>
    <form id="form-buscar" class="busqueda" role="search">
    <label>Buscar <input type="search" name="q" placeholder="Electricista, plomería, clases…"></label>
    <label>Categoría
      <select name="categoria">
        <option value="">Todas las categorías</option>
        <?php foreach ($categorias as $categoria): ?>
          <option value="<?= (int) $categoria['id'] ?>"><?= e((string) $categoria['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
      <button class="btn" type="submit">Buscar</button>
    </form>
  </details>

  <ul id="resultados" class="resultados" aria-live="polite"></ul>
</main>

<footer class="landing-footer">
  <span>ServiBarrio</span>
  <nav><a href="<?= u('index.php') ?>">Directorio</a><a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a></nav>
</footer>

<script type="module" src="<?= u('resources/js/buscar.js') ?>"></script>
</body>
</html>
