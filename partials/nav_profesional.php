<?php
$u = Auth::usuario();
$actual = basename($_SERVER['SCRIPT_NAME'] ?? '');
$enlaces = [
    'index.php'              => 'Buscar',
    'bandeja_solicitudes.php'=> 'Solicitudes',
    'mis-servicios.php'      => 'Mis servicios',
    'perfil_publicar.php'    => 'Mi perfil',
    'portafolio.php'         => 'Portafolio',
    'ascenso_solicitar.php'  => 'Ascenso',
    'mi-cuenta.php'          => 'Mi cuenta',
];
?>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<header class="cabecera">
  <a class="marca" href="index.php">ServiBarrio</a>
  <nav class="nav-publica" aria-label="Profesional">
    <?php foreach ($enlaces as $archivo => $texto): ?>
      <a href="<?= $archivo ?>" <?= $actual === $archivo ? 'aria-current="page"' : '' ?>><?= $texto ?></a>
    <?php endforeach; ?>
    <a href="logout.php">Salir</a>
  </nav>
</header>
