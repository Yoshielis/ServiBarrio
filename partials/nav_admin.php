<?php
$u = Auth::usuario();
$base = rtrim(Auth::baseUrl(), '/');
$actual = basename($_SERVER['SCRIPT_NAME'] ?? '');
if ($actual === 'ascenso_detalle.php') {
    $actual = 'ascensos.php';
}
$enlaces = [
    'index.php'      => 'Panel',
    'usuarios.php'   => 'Usuarios',
    'categorias.php' => 'Categorías',
    'ascensos.php'   => 'Ascensos',
    'reclamos.php'   => 'Reclamos',
    'resenas.php'    => 'Reseñas',
];
?>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<header class="cabecera">
  <a class="marca" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/index.php">
    ServiBarrio <span class="marca-sub">Admin</span>
  </a>
  <nav class="nav-publica" aria-label="Administración">
    <?php foreach ($enlaces as $archivo => $texto): ?>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/<?= $archivo ?>"
         <?= $actual === $archivo ? 'aria-current="page"' : '' ?>><?= $texto ?></a>
    <?php endforeach; ?>
    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/mi-cuenta.php">Mi cuenta</a>
    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/logout.php">Salir</a>
  </nav>
</header>
